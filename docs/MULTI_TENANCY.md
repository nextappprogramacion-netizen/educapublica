# Diseño de Arquitectura Multi-institucional (Multi-Tenancy) — EDUCA

Este documento define el diseño técnico para evolucionar **EDUCA** de una instalación _single-tenant_ a una plataforma **multiinstitucional** sobre PostgreSQL compartido, garantizando aislamiento estricto de datos, migración sin pérdida de registros y una ruta de crecimiento hacia bases de datos dedicadas para colegios grandes.

---

## 1. Modelo Elegido: PostgreSQL Compartido + `institution_id` + `institution_user`

Se adopta un modelo **Shared Database / Shared Schema** con columna discriminadora obligatoria `institution_id` (FK → `institutions.id`, `NOT NULL`, indexada) en las **21 tablas operativas**:

- **Gestión Institucional (10)**: `school_years`, `educational_levels`, `grades`, `school_shifts`, `classrooms`, `school_calendars`, `school_calendar_events`, `teachers`, `teacher_import_batches`, `institutional_audits`.
- **Estudiantes (4)**: `students`, `student_enrollments`, `student_status_logs`, `student_import_batches`.
- **Identificación QR (2)**: `student_qr_codes`, `qr_issuance_batches`.
- **Asistencia y Registro (5)**: `attendance_gates`, `attendance_events`, `attendance_event_adjustments`, `attendance_incidents`, `attendance_justifications`.

### Tabla Pivote `institution_user`

En lugar de atar un usuario a un único colegio mediante una columna rígida en `users`, se incorpora la tabla pivote `institution_user`:

| Columna          | Tipo                                                                            | Propósito                                                      |
| :--------------- | :------------------------------------------------------------------------------ | :------------------------------------------------------------- |
| `id`             | `bigIncrements`                                                                 | Identificador de membresía                                     |
| `institution_id` | `foreignId` (FK `institutions.id`)                                              | Institución educativa                                          |
| `user_id`        | `foreignId` (FK `users.id`)                                                     | Usuario perteneciente a la institución                         |
| `role`           | `string` (`director`, `teacher`, `assistant`, `guardian`, `student`, `pending`) | Rol del usuario **dentro de esa institución**                  |
| `permissions`    | `jsonb` (nullable)                                                              | Permisos granulares adicionales en esa institución             |
| `is_active`      | `boolean` (default `true`)                                                      | Permite suspender el acceso en un colegio sin borrar la cuenta |
| `is_default`     | `boolean` (default `false`)                                                     | Institución predeterminada al iniciar sesión                   |
| `timestamps`     | `timestamp`                                                                     | Auditoría de alta y cambios                                    |

- **Restricción única**: `UNIQUE (institution_id, user_id)`.
- **Alcance global**: Un `super_admin` se identifica a nivel de plataforma (p. ej. `users.is_super_admin = true`) y puede operar sobre cualquier institución seleccionando el contexto activo, mientras que un padre (`guardian`) o docente (`teacher`) puede tener membresías en más de un colegio sin mezclar datos.

---

## 2. Contexto Institucional Obligatorio (`TenantContext`)

Se reemplaza el singleton actual `Institution::current()` (`app/Modules/InstitutionalManagement/Models/Institution.php`) por un servicio con alcance por solicitud (_scoped singleton_ en el contenedor de Laravel): **`TenantContext`**.

### Resolución del Contexto

1. **Peticiones Web (Inertia)**:
    - Middleware `ResolveInstitutionContext` después de `auth` y `verified`.
    - Determina `institution_id` desde: (a) la sesión activa `session('active_institution_id')` validada contra `institution_user` (o permitida si es `super_admin`), o (b) la membresía `is_default = true` (o única membresía activa del usuario).
    - Si el usuario no tiene ninguna institución activa asignada (p. ej. cuenta `pending`), bloquea el acceso a rutas operativas (HTTP `403` o pantalla de espera).
2. **Peticiones API (`/api/v1/*`)**:
    - Cabecera explícita `X-Institution-Id` (o token Sanctum vinculado a una institución), validando pertenencia en `institution_user`.
3. **Consola / Tareas Programadas / Colas**:
    - No existe contexto implícito global. Los comandos y Jobs deben recibir `institution_id` explícitamente y ejecutar su lógica dentro de `TenantContext::runFor($institution, fn () => ...)`.
4. **Regla _Fail-Closed_**:
    - Si una consulta sobre un modelo multi-tenant se ejecuta sin contexto institucional resuelto (fuera de una excepción explícita de `super_admin`), debe lanzar una excepción (`MissingTenantContextException`) en lugar de devolver registros de otros colegios.

---

## 3. Estrategia de Aislamiento en 5 Capas

### 3.1. Consultas Eloquent (_Global Scope_ + Trait `BelongsToInstitution`)

- Todos los modelos de las 21 tablas operativas incorporan el trait `BelongsToInstitution`:
    - Aplica un _Global Scope_ automático: `WHERE <tabla>.institution_id = TenantContext::id()`.
    - En el evento `creating`, asigna automáticamente `institution_id = TenantContext::id()`.
    - En el evento `updating`, impide mutar `institution_id` una vez creado el registro.
    - Expone la relación `institution(): BelongsTo`.

### 3.2. Relaciones, Route Model Binding y Validaciones

- **Route Model Binding**: Al existir el _Global Scope_, cualquier parámetro de ruta (`{student}`, `{classroom}`, `{teacher}`, `{schoolYear}`, `{gate}`, `{event}`, `{incident}`, `{justification}`, `{batch}`) devuelve `404` automáticamente si pertenece a otra institución.
- **Integridad de Relaciones Cruzadas**: En _Form Requests_ y _Actions_, toda regla `exists:` y `unique:` debe incluir `->where('institution_id', TenantContext::id())` para impedir, por ejemplo, matricular un estudiante del Colegio A en un aula del Colegio B o escanear un QR del Colegio A en una puerta del Colegio B.
- **Policies**: Cada _Policy_ verifica además el alcance del rol dentro de la institución (`director` total en su I.E., `teacher` solo aulas/cursos asignados, `guardian` solo hijos vinculados, `student` solo registro propio).

### 3.3. Aislamiento de Archivos y Almacenamiento

Los discos `local` (privado) y `public` deben particionar toda ruta por institución:

- Logos institucionales: `public/institutions/{institution_id}/logo/...`
- Fotos de estudiantes y docentes: `private/institutions/{institution_id}/photos/...`
- Códigos QR (SVG/PNG): `private/institutions/{institution_id}/qr-codes/{token_hash}.svg`
- Documentos de justificaciones: `private/institutions/{institution_id}/justifications/...`
- Importaciones Excel y reportes temporales: `private/institutions/{institution_id}/imports/...`

Toda descarga privada debe pasar por controlador con autorización de _Policy_ y verificación de `institution_id`.

### 3.4. Trabajos en Cola, Comandos Programados y Caché

- **Jobs en cola**: Cada Job almacena `public int $institutionId` en su payload y restaura el contexto mediante un middleware de Job (`RestoreTenantContext`) antes de ejecutar `handle()`.
- **Comandos programados** (p. ej. `ClosePendingDeparturesCommand`): Iteran sobre `Institution::where('is_active', true)->cursor()` y ejecutan cada iteración dentro de `TenantContext::runFor($institution, ...)`.
- **Caché**: Todas las claves de caché institucionales deben incluir el prefijo `inst:{institution_id}:` para evitar colisiones entre colegios.

### 3.5. Restricciones Únicas (`UNIQUE`) por Institución

En PostgreSQL, las restricciones únicas operativas deben pasar de globales a compuestas con `institution_id` (incluyendo los índices parciales):

| Tabla                | Restricción Única Multi-institucional                                                                                   |
| :------------------- | :---------------------------------------------------------------------------------------------------------------------- |
| `school_years`       | `(institution_id, name)` y parcial `(institution_id) WHERE is_active = true`                                            |
| `educational_levels` | `(institution_id, code)`                                                                                                |
| `grades`             | `(institution_id, educational_level_id, name)`                                                                          |
| `school_shifts`      | `(institution_id, code)`                                                                                                |
| `classrooms`         | `(institution_id, school_year_id, educational_level_id, grade_id, school_shift_id, section)` y sus índices parciales    |
| `school_calendars`   | Parcial `(institution_id, school_year_id) WHERE is_active = true`                                                       |
| `students`           | `(institution_id, code)` y parcial `(institution_id, document_type, document_number) WHERE document_number IS NOT NULL` |
| `teachers`           | `(institution_id, code)`, `(institution_id, document_number)`, `(institution_id, email)` y parciales de tutoría         |
| `attendance_gates`   | `(institution_id, code)`                                                                                                |

_(Se mantienen globales: `users.email`, `student_qr_codes.token_hash`, `attendance_events.client_event_id` y `failed_jobs.uuid`)._

---

## 4. Plan de Migración Gradual sin Pérdida de Datos

Para migrar la base de datos existente de EDUCA sin tiempo muerto prolongado ni pérdida de registros:

1. **Paso 1 — Esquema aditivo (sin bloqueo destructivo)**:
    - Crear tabla `institution_user` y agregar `is_super_admin` (default `false`) en `users`.
    - Agregar `institution_id` como **nullable** (con índice y FK a `institutions.id`) en las 21 tablas operativas.
2. **Paso 2 — Backfill determinista de datos existentes**:
    - Identificar la institución activa actual (`$defaultInstitutionId = institutions.id` donde `is_active = true`).
    - Poblar `institution_id = $defaultInstitutionId` en lotes (_chunks_) sobre las 21 tablas operativas para todos los registros donde `institution_id IS NULL`.
    - Crear las membresías iniciales en `institution_user` para los usuarios actuales (conservando roles vigentes y marcando `is_default = true`).
    - Verificar que el conteo de registros con `institution_id IS NULL` sea `0` en las 21 tablas.
3. **Paso 3 — Endurecimiento de integridad (`NOT NULL` + `UNIQUE` compuestos)**:
    - Cambiar `institution_id` a `NOT NULL` en las 21 tablas.
    - Reemplazar los índices `UNIQUE` globales antiguos por los nuevos índices compuestos con `institution_id` (en PostgreSQL, usando `CREATE UNIQUE INDEX CONCURRENTLY` cuando aplique en producción).
4. **Paso 4 — Activación de `TenantContext` y _Global Scopes_**:
    - Desplegar `TenantContext`, el middleware `ResolveInstitutionContext`, el trait `BelongsToInstitution` y los 11 archivos que hoy llaman a `Institution::current()`.
    - Reubicar o soportar lectura retrocompatible de rutas de archivos existentes antes de migrar físicamente a `institutions/{institution_id}/...`.
5. **Paso 5 — Validación de aislamiento automatizada**:
    - Ejecutar batería de pruebas Pest con **2 instituciones simultáneas** (Colegio A y Colegio B) verificando que ningún endpoint, búsqueda, exportación Excel, escaneo QR, reporte PDF ni Job pueda leer o mutar datos del otro colegio.

---

## 5. Escalabilidad Futura: Bases de Datos Independientes para Colegios Grandes

El diseño propuesto prepara el camino para un **modelo híbrido (_Shared DB + Dedicated DB_)** sin reescribir la lógica de negocio:

- **Metadatos de enrutamiento en `institutions`**: Agregar en el futuro `db_mode` (`shared` | `dedicated`) y `db_connection_key` (referencia a una configuración segura de conexión PostgreSQL, nunca credenciales en texto plano en la tabla).
- **Resolución transparente en `TenantContext`**: Al activar una institución con `db_mode = 'dedicated'`, `TenantContext` cambia dinámicamente la conexión por defecto de los modelos operativos (`DB::setDefaultConnection(...)` o método `getConnectionName()` en `BelongsToInstitution`), manteniendo la tabla `institutions`, `users` e `institution_user` en la base central de control.
- **Conservación de `institution_id`**: Incluso en una base dedicada, mantener `institution_id` en las 21 tablas permite reutilizar el 100 % de las migraciones, _Global Scopes_, _Policies_, exportaciones y respaldos portables, facilitando mover un colegio de la base compartida a una base dedicada (o viceversa) mediante exportación filtrada por `institution_id`.

---

## Estado de implementación (diciembre 2026)

Esta sección registra el estado real verificado en el repositorio y en las bases de datos locales al cierre de la Etapa 01 (diciembre 2026), diferenciando lo ya implementado de los componentes y correcciones que continúan pendientes.

### Alcance real implementado vs. diseño objetivo

1. **Middleware de contexto institucional**: El middleware realmente implementado es `ResolveTenant` (`app/Http/Middleware/ResolveTenant.php`), no `ResolveInstitutionContext`.
2. **Índices únicos reales en `classrooms`**: El índice único efectivo de aulas es `(institution_id, educational_level_id, grade, section[, school_shift_id])` — materializado en dos índices parciales según `school_shift_id IS NULL` o `school_shift_id IS NOT NULL` — porque la tabla `classrooms` no posee columna `school_year_id`.
3. **Nulabilidad de `institution_id`**: La columna `institution_id` sigue siendo `NULLABLE` en el esquema de las 21 tablas operativas (el endurecimiento a `NOT NULL` continúa pendiente). En la auditoría de solo lectura sobre la base `education`, los `40 739` registros operativos existentes tienen `institution_id = 1` (`0` nulos), mientras que `institution_user` aún tiene `0` membresías registradas (backfill pendiente).
4. **Componentes arquitectónicos pendientes**: La columna `users.is_super_admin` y el middleware de colas `RestoreTenantContext` están **pendientes de implementación** (al igual que la adopción generalizada del trait `BelongsToInstitution` en los modelos operativos, la partición de almacenamiento por institución y el retiro total de `Institution::current()`).
5. **Módulos adaptados**: Años escolares (`school-years`), niveles educativos (`levels`), grados (`grades`), turnos (`shifts`) y aulas/secciones (`classrooms`, **adaptación parcial**). Los demás módulos operativos continúan pendientes de adaptación multiinstitucional.

### Entorno de datos, pruebas y candado de seguridad (Etapa 01)

- **Base principal actual**: PostgreSQL `education`.
- **Base exclusiva de pruebas PostgreSQL**: `educapublica_phpunit` (declarada en `phpunit.pgsql.xml` con `force="true"` para `DB_CONNECTION=pgsql` y `DB_DATABASE=educapublica_phpunit`, sin credenciales en el archivo XML).
- **Motor para pruebas habituales**: SQLite en memoria (`DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:` en `phpunit.xml`).
- **Candado de seguridad**: Implementado en `tests/TestCase.php` (`setUpTraits()` / `assertSafeTestDatabase()`), permitiendo únicamente `(sqlite, :memory:)` o `(pgsql, educapublica_phpunit)` — validado además con `SELECT current_database()` en PostgreSQL antes de `RefreshDatabase` — y bloqueando cualquier otra configuración con `RuntimeException("Pruebas bloqueadas: base de datos no permitida")`.
- **Resultados verificados de pruebas**:
    - **SQLite (`php artisan test`, `210` pruebas)**: `193` aprobadas, `13` fallidas y `4` omitidas (`0` fallos por preparación de membresías).
    - **PostgreSQL Tenancy (`php artisan test --configuration=phpunit.pgsql.xml tests/Unit/Tenancy tests/Feature/Tenancy`, `37` pruebas)**: `36` aprobadas, `1` fallida y `0` omitidas.

### Defectos pendientes identificados (`D1`–`D7`)

Los siguientes defectos fueron aislados durante `P01.05` y confirmados en `P01.06`; todos permanecen **pendientes de corrección**:

| ID   | Ubicación principal                                                                                                                                                | Descripción del defecto verificado                                                                                                                                                                                                    | Estado    |
| :--- | :----------------------------------------------------------------------------------------------------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | :-------- |
| `D1` | `app/Modules/InstitutionalManagement/Controllers/AcademicStructureController.php` (`classrooms`, `grades`, `levels`, `shifts`)                                     | Omisión de las propiedades Inertia `hierarchy` y/o `grades` al dejar de retornar `sharedStructurePayload()`.                                                                                                                          | Pendiente |
| `D2` | `app/Modules/InstitutionalManagement/Controllers/AcademicStructureController.php` (`shifts`)                                                                       | Omisión de la propiedad Inertia `allShifts` en la vista de turnos escolares.                                                                                                                                                          | Pendiente |
| `D3` | `app/Modules/InstitutionalManagement/Controllers/AcademicStructureController.php` (`classrooms`)                                                                   | Omisión de la propiedad Inertia `canManage` en la vista principal de aulas.                                                                                                                                                           | Pendiente |
| `D4` | `app/Modules/InstitutionalManagement/Controllers/AcademicStructureController.php` (`createClassroom`, `editClassroom`)                                             | Omisión de la propiedad Inertia `grades` en los formularios independientes de creación y edición de aulas.                                                                                                                            | Pendiente |
| `D5` | `database/migrations/2026_12_04_125500_add_institution_id_foreign_keys_to_operational_tables.php` y `AcademicStructureController.php` (`syncClassroomEnrollments`) | Pérdida del predicado parcial `WHERE status = 'ACTIVE'` de `unique_student_active_enrollment_per_year` al reconstruir `student_enrollments` en SQLite, y ausencia de filtro/asignación de `institution_id` al sincronizar matrículas. | Pendiente |
| `D6` | `database/migrations/2026_12_04_125500_add_institution_id_foreign_keys_to_operational_tables.php` (sobre `uq_student_active_qr` de `student_qr_codes`)             | Pérdida del predicado parcial `WHERE status = 'ACTIVE'` de `uq_student_active_qr` al reconstruir `student_qr_codes` en SQLite, bloqueando la regeneración de códigos QR tras revocar el código previo.                                | Pendiente |
| `D7` | `app/Modules/InstitutionalManagement/Services/AcademicStructureService.php` (`updateClassroom`)                                                                    | Invocación de `ensureUniqueClassroom()` y `ensureNoPhysicalRoomConflict()` sin pasar `institutionId`, generando falsos conflictos entre colegios distintos (confirmado en SQLite y PostgreSQL).                                       | Pendiente |

### Diferencias conocidas entre SQLite y PostgreSQL en índices únicos parciales

- **PostgreSQL**: La adición de claves foráneas mediante `ALTER TABLE ... ADD CONSTRAINT ... FOREIGN KEY` (`2026_12_04_125500`) se ejecuta _in-place_ y conserva intactos los predicados `WHERE status = 'ACTIVE'` de los índices únicos parciales `unique_student_active_enrollment_per_year` (`student_enrollments`) y `uq_student_active_qr` (`student_qr_codes`).
- **SQLite**: Al ejecutar `Schema::table(...)` para agregar una clave foránea, el motor reconstruye la tabla temporal y copia la definición de índices sin conservar la cláusula `WHERE` de los índices parciales; si una migración posterior no los elimina y recrea explícitamente con su condición parcial, quedan degradados a índices únicos incondicionales en `:memory:`.
