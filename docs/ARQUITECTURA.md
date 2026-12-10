# Arquitectura del Sistema y Hoja de Ruta — EDUCA

Este documento describe la arquitectura actual de **EDUCA** basada en `app/Modules/`, `routes/web.php`, `database/migrations/`, `resources/js/pages/` y [PERFILES.md](./PERFILES.md), detallando los módulos implementados, el modelo de datos, las dependencias internas y la secuencia recomendada de evolución multiinstitucional, académica y móvil.

---

## 1. Stack Tecnológico y Estilo Arquitectónico

EDUCA adopta un **Monolito Modular** orientado a dominio:

- **Backend**: PHP `8.5`, Laravel `13` (`laravel/framework 13.43`), Laravel Fortify (autenticación y 2FA), Laravel Wayfinder (generación tipada de rutas/acciones hacia el frontend), DomPDF (`barryvdh/laravel-dompdf`), Endroid QR Code (`endroid/qr-code`) y Maatwebsite Excel (`maatwebsite/excel`).
- **Frontend**: Inertia `3` (`@inertiajs/svelte`), Svelte `5` (runes), TypeScript, Tailwind CSS `4`, `bits-ui`, `@lucide/svelte`, `@zxing/browser` (escáner de cámara) y toolchain unificado **Vite+ `1.9.0`** (`vite@8.4`, `rolldown`, `oxlint`, `oxfmt`).
- **Base de Datos**: PostgreSQL `18` (`DB_CONNECTION=pgsql`, zona horaria `America/Lima`, idioma `es`).
- **Organización Modular**: Cada dominio reside en `app/Modules/<Modulo>/` (Controllers, Models, Actions, Services, DTOs, Enums, Requests, Policies) y se empareja con sus vistas Inertia en `resources/js/pages/<modulo>/` y tipos en `resources/js/types/`.

---

## 2. Mapa de Módulos Existentes

### 2.1. Diagrama de Dependencias entre Módulos

```mermaid
flowchart LR
    IM[InstitutionalManagement\nI.E., Años, Estructura, Docentes, Matrículas] --> ST[Students\nDirectorio, Estados, Import/Export]
    ST --> QR[QrIdentification\nCódigos QR, Lotes, Carnés PDF]
    IM --> AT[Attendance\nEscáner, Puertas, Eventos]
    QR --> AT
    ST --> AT
    AT --> AR[AttendanceRegister\nPanel Diario, Incidencias, Justificaciones, Reportes]
    IM --> AR
    ST --> AR
```

### 2.2. Detalle por Módulo

| Módulo (`app/Modules/`)     | Rutas Principales (`routes/web.php`)                                                                                                                                                                                     | Páginas Inertia (`resources/js/pages/`)                                                                                                                                                                                                                  | Tablas Propias / Principales                                                                                                                                                                              | Dependencias                                                                                    |
| :-------------------------- | :----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | :-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | :---------------------------------------------------------------------------------------------- |
| **Core / Auth / Settings**  | `/`, `/dashboard`, `/login`, `/register`, `/settings/*`                                                                                                                                                                  | `Welcome.svelte`, `Dashboard.svelte`, `auth/*` (4), `settings/*` (3)                                                                                                                                                                                     | `users`, `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`                                                                                                | Fortify, Wayfinder                                                                              |
| **InstitutionalManagement** | `/institutional/settings`, `/institutional/school-years`, `/institutional/structure/*`, `/institutional/calendar`, `/institutional/teachers/*`, `/institutional/enrollments/*`                                           | `institutional/Settings`, `SchoolYears`, `Calendar`, `Enrollments`, `enrollments/Create`, `Teachers`, `teachers/{Create,Edit,Import}`, `structure/{Levels,Grades,Classrooms,Rooms,Shifts,Capacity,AcademicPeriod}`, `structure/classrooms/{Create,Edit}` | `institutions`, `school_years`, `educational_levels`, `grades`, `school_shifts`, `classrooms`, `school_calendars`, `school_calendar_events`, `teachers`, `teacher_import_batches`, `institutional_audits` | Core (`users`)                                                                                  |
| **Students**                | `/institutional/students/*` (y redirecciones de compatibilidad `/students/*`)                                                                                                                                            | `students/{Index,Create,Show,Edit,Import}`                                                                                                                                                                                                               | `students`, `student_enrollments`, `student_status_logs`, `student_import_batches`                                                                                                                        | `InstitutionalManagement` (`classrooms`, `school_years`)                                        |
| **QrIdentification**        | `/qr-identification`, `/qr-identification/bulk-issue`, `/qr-identification/batches/*`, `/qr-identification/history`, `/qr-identification/{student}/*`                                                                    | `qr/{Index,Show,BulkIssue,Batches,BatchDetail,History,PrintPreview}`                                                                                                                                                                                     | `student_qr_codes`, `qr_issuance_batches`                                                                                                                                                                 | `Students`, `InstitutionalManagement` (`institutions`, `classrooms`)                            |
| **Attendance**              | `/attendance/scan`, `/attendance/scanner`, `/attendance/entry`, `/attendance/exit`, `/attendance/metrics`, `/attendance/history/*`, `/attendance/gates/*`                                                                | `attendance/{Scan,Scanner,History,Gates}`                                                                                                                                                                                                                | `attendance_gates`, `attendance_events`, `attendance_event_adjustments`                                                                                                                                   | `Students`, `QrIdentification`, `InstitutionalManagement` (`school_shifts`, `school_calendars`) |
| **AttendanceRegister**      | `/attendance-register/dashboard`, `/attendance-register/daily`, `/attendance-register/students/{student}/*`, `/attendance-register/incidents`, `/attendance-register/justifications/*`, `/attendance-register/reports/*` | `attendance-register/{Dashboard,Daily,StudentDetail,StudentHistory,Incidents,Justifications,Reports}`                                                                                                                                                    | `attendance_incidents`, `attendance_justifications`                                                                                                                                                       | `Attendance`, `Students`, `InstitutionalManagement`                                             |

---

## 3. Modelo de Datos y Relaciones Principales (`database/migrations/`)

El esquema actual cuenta con **30 tablas** en PostgreSQL:

1. **Identidad e Infraestructura (8 tablas)**: `users`, `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.
2. **Gestión Institucional (11 tablas)**:
    - `institutions` → configuración de la I.E. (nombre, código modular, RUC, dirección, logo).
    - `school_years` → períodos lectivos (activo, cerrado, archivado).
    - `educational_levels` → niveles educativos (Inicial, Primaria, Secundaria) con coordinadores.
    - `grades` → grados asociados a un `educational_level`.
    - `school_shifts` → turnos escolares (Mañana, Tarde, Noche) con reglas de horario y tolerancia.
    - `classrooms` → aulas/secciones vinculadas a `educational_level`, `grade`, `school_shift`, `school_year`, tutor y co-tutor.
    - `school_calendars` y `school_calendar_events` → calendario lectivo, feriados y días no lectivos.
    - `teachers` y `teacher_import_batches` → plana docente, carga académica, perfil extendido JSON, vínculo a aula tutorizada e importaciones masivas.
    - `institutional_audits` → bitácora de auditoría institucional.
3. **Estudiantes y Matrículas (4 tablas)**:
    - `students` → datos personales, documento, código único, foto, estado y campos de apoderado.
    - `student_enrollments` → matrícula por `student_id`, `classroom_id` y `school_year_id`.
    - `student_status_logs` y `student_import_batches` → trazabilidad de cambios de estado e importación Excel.
4. **Identificación QR (2 tablas)**:
    - `qr_issuance_batches` → lotes de emisión masiva.
    - `student_qr_codes` → tokens cifrados/hash por `student_id`, estado (`ACTIVE`, `REVOKED`, `EXPIRED`), auditoría de emisión/revocación.
5. **Motor y Registro de Asistencia (5 tablas)**:
    - `attendance_gates` → puertas o puntos de control físico.
    - `attendance_events` → marcaciones `ENTRY` / `EXIT`, `schedule_status` (`ON_TIME`, `TARDY`, `EARLY_DEPARTURE`, `EXTRAORDINARY`), `minutes_late`, `is_voided`, `is_unclosed`.
    - `attendance_event_adjustments` → anulaciones (`VOID`) y correcciones manuales auditadas.
    - `attendance_incidents` y `attendance_justifications` → incidencias diarias y justificaciones con documento adjunto y flujo de aprobación/rechazo.

---

## 4. Funcionalidades Implementadas vs. Pendientes

| Área                               | Implementado Actualmente                                                                                                                                        | Pendiente por Construir                                                                                                                                                                                                                                  |
| :--------------------------------- | :-------------------------------------------------------------------------------------------------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Gestión Institucional**          | Configuración de I.E. única (`Institution::current()`), años escolares, niveles, grados, aulas, turnos, calendario, docentes (CRUD + importación) y matrículas. | Soporte **multi-institución real** (`institution_id` en tablas operativas, selector de contexto para `super_admin` y _Global Scopes_ de aislamiento).                                                                                                    |
| **Seguridad y Perfiles**           | Autenticación Fortify + 2FA, `User.role` (`pending` por defecto, `admin` total) y `User.permissions` (JSON).                                                    | Implementación completa de los **6 perfiles** de [PERFILES.md](./PERFILES.md) (`super_admin`, `director`, `teacher`, `assistant`, `guardian`, `student`), _Policies_ granulares por institución/aula/hijo y gestión de usuarios internos.                |
| **Estudiantes y Familias**         | Directorio estudiantil, matrículas, estados, campos planos de apoderado, importación/exportación Excel.                                                         | Entidad `guardians` y tabla pivote `guardian_student` para vincular un padre a **múltiples hijos** (en distintos grados o instituciones) y cuenta de usuario `student` vinculada (`students.user_id`).                                                   |
| **Identificación QR y Asistencia** | Emisión individual/lotes, carnés PDF, escáner USB/cámara, puertas, panel diario, incidencias, justificaciones y reportes.                                       | Reglas de visibilidad filtradas por rol (`teacher` solo aulas asignadas, `assistant` por turno/puerta, `guardian` solo hijos, `student` solo propio) y notificaciones automáticas de ingreso/tardanza/inasistencia.                                      |
| **Módulo Académico**               | Estructura base (niveles, grados, aulas, turnos, docentes y tutorías).                                                                                          | **Cursos/Áreas curriculares**, asignación docente-curso-aula (`teacher_course_assignments`), horarios de clase, asistencia por curso, **evaluaciones/calificaciones**, períodos académicos (bimestres/trimestres) y generación de **libretas de notas**. |
| **Portales y Móvil**               | Interfaz web responsiva (Inertia 3 + Svelte 5) orientada a operación administrativa.                                                                            | Portales dedicados para `guardian` y `student`, **API REST/Sanctum** versionada (`/api/v1/*`), modo **PWA / App móvil** (escaneo offline-first en puerta + notificaciones push para padres).                                                             |

---

## 5. Secuencia Recomendada de Desarrollo

Para escalar EDUCA sin romper los módulos ya operativos, se recomienda ejecutar el desarrollo en **4 fases secuenciales**:

### Fase 1 — Fundación Multi-institución y Control de Acceso (RBAC)

1. **Aislamiento Multi-tenant**: Incorporar `institution_id` en `users` (o tabla pivote `institution_user` para roles por institución) y en todas las tablas operativas; implementar _Tenant Context Middleware_ y _Global Scopes_ para garantizar aislamiento estricto.
2. **Perfiles y Policies**: Implementar los 6 roles definidos en [PERFILES.md](./PERFILES.md), migrando `admin` hacia `super_admin` / `director`, habilitando la activación de cuentas `pending` y aplicando _Policies_ en los 5 módulos existentes.
3. **Panel `super_admin`**: CRUD de instituciones (`/admin/institutions`) y administración global de directores.

### Fase 2 — Vínculos Familiares y Núcleo Académico

1. **Modelo Familiar y Estudiantil**: Crear `guardians`, `guardian_student` (multi-hijo) y vincular `students.user_id` y `teachers.user_id`.
2. **Módulo Académico (`app/Modules/Academic/`)**:
    - Catálogo de áreas/cursos curriculares y mallas por nivel/grado.
    - Asignación de docentes a cursos y aulas (`teacher_course_assignments`) + horarios semanales.
    - Períodos de evaluación (bimestres/trimestres), registro de competencias/calificaciones y emisión de libretas PDF.
3. **Filtro por Alcance Docente**: Restringir vistas de `Students` y `AttendanceRegister` para `teacher` a sus aulas/cursos asignados.

### Fase 3 — Portales de Apoderados (`guardian`) y Estudiantes (`student`)

1. **Portal Familiar (`/guardian/*`)**: Selector de hijo activo, vista de asistencia en tiempo real, envío de justificaciones con adjuntos, consulta de incidencias, libretas y descarga de carné QR.
2. **Portal Estudiantil (`/student/*`)**: Carné QR digital, historial de asistencia, horario de clases y calendario escolar.
3. **Notificaciones**: Alertas por correo/WhatsApp/push ante ingresos, salidas, tardanzas, inasistencias o incidencias.

### Fase 4 — Capa API y Experiencia Móvil (PWA / App Nativa)

1. **API Versionada (`/api/v1/*`)**: Autenticación con Laravel Sanctum respetando exactamente las mismas _Policies_ y aislamiento por `institution_id`.
2. **Móvil Operativo (Puerta / Auxiliar)**: Escáner QR con cola local _offline-first_ (sincronización idempotente contra `attendance_events` ante cortes de red en colegios públicos).
3. **App / PWA para Padres y Docentes**: Notificaciones push en tiempo real, consulta rápida de asistencia multi-hijo y registro ágil de incidencias desde el aula.
