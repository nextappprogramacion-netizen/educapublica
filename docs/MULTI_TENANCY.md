# Diseño de Arquitectura Multi-institucional (Multi-Tenancy) — EDUCA

Este documento define el diseño técnico para evolucionar **EDUCA** de una instalación *single-tenant* a una plataforma **multiinstitucional** sobre PostgreSQL compartido, garantizando aislamiento estricto de datos, migración sin pérdida de registros y una ruta de crecimiento hacia bases de datos dedicadas para colegios grandes.

---

## 1. Modelo Elegido: PostgreSQL Compartido + `institution_id` + `institution_user`

Se adopta un modelo **Shared Database / Shared Schema** con columna discriminadora obligatoria `institution_id` (FK → `institutions.id`, `NOT NULL`, indexada) en las **21 tablas operativas**:

- **Gestión Institucional (10)**: `school_years`, `educational_levels`, `grades`, `school_shifts`, `classrooms`, `school_calendars`, `school_calendar_events`, `teachers`, `teacher_import_batches`, `institutional_audits`.
- **Estudiantes (4)**: `students`, `student_enrollments`, `student_status_logs`, `student_import_batches`.
- **Identificación QR (2)**: `student_qr_codes`, `qr_issuance_batches`.
- **Asistencia y Registro (5)**: `attendance_gates`, `attendance_events`, `attendance_event_adjustments`, `attendance_incidents`, `attendance_justifications`.

### Tabla Pivote `institution_user`
En lugar de atar un usuario a un único colegio mediante una columna rígida en `users`, se incorpora la tabla pivote `institution_user`:

| Columna | Tipo | Propósito |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | Identificador de membresía |
| `institution_id` | `foreignId` (FK `institutions.id`) | Institución educativa |
| `user_id` | `foreignId` (FK `users.id`) | Usuario perteneciente a la institución |
| `role` | `string` (`director`, `teacher`, `assistant`, `guardian`, `student`, `pending`) | Rol del usuario **dentro de esa institución** |
| `permissions` | `jsonb` (nullable) | Permisos granulares adicionales en esa institución |
| `is_active` | `boolean` (default `true`) | Permite suspender el acceso en un colegio sin borrar la cuenta |
| `is_default` | `boolean` (default `false`) | Institución predeterminada al iniciar sesión |
| `timestamps` | `timestamp` | Auditoría de alta y cambios |

- **Restricción única**: `UNIQUE (institution_id, user_id)`.
- **Alcance global**: Un `super_admin` se identifica a nivel de plataforma (p. ej. `users.is_super_admin = true`) y puede operar sobre cualquier institución seleccionando el contexto activo, mientras que un padre (`guardian`) o docente (`teacher`) puede tener membresías en más de un colegio sin mezclar datos.

---

## 2. Contexto Institucional Obligatorio (`TenantContext`)

Se reemplaza el singleton actual `Institution::current()` (`app/Modules/InstitutionalManagement/Models/Institution.php`) por un servicio con alcance por solicitud (*scoped singleton* en el contenedor de Laravel): **`TenantContext`**.

### Resolución del Contexto
1. **Peticiones Web (Inertia)**:
   - Middleware `ResolveInstitutionContext` después de `auth` y `verified`.
   - Determina `institution_id` desde: (a) la sesión activa `session('active_institution_id')` validada contra `institution_user` (o permitida si es `super_admin`), o (b) la membresía `is_default = true` (o única membresía activa del usuario).
   - Si el usuario no tiene ninguna institución activa asignada (p. ej. cuenta `pending`), bloquea el acceso a rutas operativas (HTTP `403` o pantalla de espera).
2. **Peticiones API (`/api/v1/*`)**:
   - Cabecera explícita `X-Institution-Id` (o token Sanctum vinculado a una institución), validando pertenencia en `institution_user`.
3. **Consola / Tareas Programadas / Colas**:
   - No existe contexto implícito global. Los comandos y Jobs deben recibir `institution_id` explícitamente y ejecutar su lógica dentro de `TenantContext::runFor($institution, fn () => ...)`.
4. **Regla *Fail-Closed***:
   - Si una consulta sobre un modelo multi-tenant se ejecuta sin contexto institucional resuelto (fuera de una excepción explícita de `super_admin`), debe lanzar una excepción (`MissingTenantContextException`) en lugar de devolver registros de otros colegios.

---

## 3. Estrategia de Aislamiento en 5 Capas

### 3.1. Consultas Eloquent (*Global Scope* + Trait `BelongsToInstitution`)
- Todos los modelos de las 21 tablas operativas incorporan el trait `BelongsToInstitution`:
  - Aplica un *Global Scope* automático: `WHERE <tabla>.institution_id = TenantContext::id()`.
  - En el evento `creating`, asigna automáticamente `institution_id = TenantContext::id()`.
  - En el evento `updating`, impide mutar `institution_id` una vez creado el registro.
  - Expone la relación `institution(): BelongsTo`.

### 3.2. Relaciones, Route Model Binding y Validaciones
- **Route Model Binding**: Al existir el *Global Scope*, cualquier parámetro de ruta (`{student}`, `{classroom}`, `{teacher}`, `{schoolYear}`, `{gate}`, `{event}`, `{incident}`, `{justification}`, `{batch}`) devuelve `404` automáticamente si pertenece a otra institución.
- **Integridad de Relaciones Cruzadas**: En *Form Requests* y *Actions*, toda regla `exists:` y `unique:` debe incluir `->where('institution_id', TenantContext::id())` para impedir, por ejemplo, matricular un estudiante del Colegio A en un aula del Colegio B o escanear un QR del Colegio A en una puerta del Colegio B.
- **Policies**: Cada *Policy* verifica además el alcance del rol dentro de la institución (`director` total en su I.E., `teacher` solo aulas/cursos asignados, `guardian` solo hijos vinculados, `student` solo registro propio).

### 3.3. Aislamiento de Archivos y Almacenamiento
Los discos `local` (privado) y `public` deben particionar toda ruta por institución:
- Logos institucionales: `public/institutions/{institution_id}/logo/...`
- Fotos de estudiantes y docentes: `private/institutions/{institution_id}/photos/...`
- Códigos QR (SVG/PNG): `private/institutions/{institution_id}/qr-codes/{token_hash}.svg`
- Documentos de justificaciones: `private/institutions/{institution_id}/justifications/...`
- Importaciones Excel y reportes temporales: `private/institutions/{institution_id}/imports/...`

Toda descarga privada debe pasar por controlador con autorización de *Policy* y verificación de `institution_id`.

### 3.4. Trabajos en Cola, Comandos Programados y Caché
- **Jobs en cola**: Cada Job almacena `public int $institutionId` en su payload y restaura el contexto mediante un middleware de Job (`RestoreTenantContext`) antes de ejecutar `handle()`.
- **Comandos programados** (p. ej. `ClosePendingDeparturesCommand`): Iteran sobre `Institution::where('is_active', true)->cursor()` y ejecutan cada iteración dentro de `TenantContext::runFor($institution, ...)`.
- **Caché**: Todas las claves de caché institucionales deben incluir el prefijo `inst:{institution_id}:` para evitar colisiones entre colegios.

### 3.5. Restricciones Únicas (`UNIQUE`) por Institución
En PostgreSQL, las restricciones únicas operativas deben pasar de globales a compuestas con `institution_id` (incluyendo los índices parciales):

| Tabla | Restricción Única Multi-institucional |
| :--- | :--- |
| `school_years` | `(institution_id, name)` y parcial `(institution_id) WHERE is_active = true` |
| `educational_levels` | `(institution_id, code)` |
| `grades` | `(institution_id, educational_level_id, name)` |
| `school_shifts` | `(institution_id, code)` |
| `classrooms` | `(institution_id, school_year_id, educational_level_id, grade_id, school_shift_id, section)` y sus índices parciales |
| `school_calendars` | Parcial `(institution_id, school_year_id) WHERE is_active = true` |
| `students` | `(institution_id, code)` y parcial `(institution_id, document_type, document_number) WHERE document_number IS NOT NULL` |
| `teachers` | `(institution_id, code)`, `(institution_id, document_number)`, `(institution_id, email)` y parciales de tutoría |
| `attendance_gates` | `(institution_id, code)` |

*(Se mantienen globales: `users.email`, `student_qr_codes.token_hash`, `attendance_events.client_event_id` y `failed_jobs.uuid`).*

---

## 4. Plan de Migración Gradual sin Pérdida de Datos

Para migrar la base de datos existente de EDUCA sin tiempo muerto prolongado ni pérdida de registros:

1. **Paso 1 — Esquema aditivo (sin bloqueo destructivo)**:
   - Crear tabla `institution_user` y agregar `is_super_admin` (default `false`) en `users`.
   - Agregar `institution_id` como **nullable** (con índice y FK a `institutions.id`) en las 21 tablas operativas.
2. **Paso 2 — Backfill determinista de datos existentes**:
   - Identificar la institución activa actual (`$defaultInstitutionId = institutions.id` donde `is_active = true`).
   - Poblar `institution_id = $defaultInstitutionId` en lotes (*chunks*) sobre las 21 tablas operativas para todos los registros donde `institution_id IS NULL`.
   - Crear las membresías iniciales en `institution_user` para los usuarios actuales (conservando roles vigentes y marcando `is_default = true`).
   - Verificar que el conteo de registros con `institution_id IS NULL` sea `0` en las 21 tablas.
3. **Paso 3 — Endurecimiento de integridad (`NOT NULL` + `UNIQUE` compuestos)**:
   - Cambiar `institution_id` a `NOT NULL` en las 21 tablas.
   - Reemplazar los índices `UNIQUE` globales antiguos por los nuevos índices compuestos con `institution_id` (en PostgreSQL, usando `CREATE UNIQUE INDEX CONCURRENTLY` cuando aplique en producción).
4. **Paso 4 — Activación de `TenantContext` y *Global Scopes***:
   - Desplegar `TenantContext`, el middleware `ResolveInstitutionContext`, el trait `BelongsToInstitution` y los 11 archivos que hoy llaman a `Institution::current()`.
   - Reubicar o soportar lectura retrocompatible de rutas de archivos existentes antes de migrar físicamente a `institutions/{institution_id}/...`.
5. **Paso 5 — Validación de aislamiento automatizada**:
   - Ejecutar batería de pruebas Pest con **2 instituciones simultáneas** (Colegio A y Colegio B) verificando que ningún endpoint, búsqueda, exportación Excel, escaneo QR, reporte PDF ni Job pueda leer o mutar datos del otro colegio.

---

## 5. Escalabilidad Futura: Bases de Datos Independientes para Colegios Grandes

El diseño propuesto prepara el camino para un **modelo híbrido (*Shared DB + Dedicated DB*)** sin reescribir la lógica de negocio:

- **Metadatos de enrutamiento en `institutions`**: Agregar en el futuro `db_mode` (`shared` | `dedicated`) y `db_connection_key` (referencia a una configuración segura de conexión PostgreSQL, nunca credenciales en texto plano en la tabla).
- **Resolución transparente en `TenantContext`**: Al activar una institución con `db_mode = 'dedicated'`, `TenantContext` cambia dinámicamente la conexión por defecto de los modelos operativos (`DB::setDefaultConnection(...)` o método `getConnectionName()` en `BelongsToInstitution`), manteniendo la tabla `institutions`, `users` e `institution_user` en la base central de control.
- **Conservación de `institution_id`**: Incluso en una base dedicada, mantener `institution_id` en las 21 tablas permite reutilizar el 100 % de las migraciones, *Global Scopes*, *Policies*, exportaciones y respaldos portables, facilitando mover un colegio de la base compartida a una base dedicada (o viceversa) mediante exportación filtrada por `institution_id`.
