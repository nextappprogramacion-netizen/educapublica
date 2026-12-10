# Perfiles de Usuario, Permisos y Aislamiento de Datos — EDUCA

Este documento define el modelo de perfiles, responsabilidades, permisos, módulos accesibles, rutas principales y reglas de aislamiento de datos para la plataforma **EDUCA** (Laravel 13, Inertia 3, Svelte 5, PostgreSQL).

---

## 1. Módulos Existentes en EDUCA

La definición de accesos se alinea con los módulos actualmente implementados en `app/Modules/` y `routes/web.php`:

| Módulo                      | Carpeta                               | Rutas Base Actuales                                                                                                                                                                                                | Propósito Principal                                                                                                   |
| :-------------------------- | :------------------------------------ | :----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | :-------------------------------------------------------------------------------------------------------------------- |
| **Panel Principal**         | `resources/js/pages/Dashboard.svelte` | `/dashboard`                                                                                                                                                                                                       | Acceso rápido a módulos según perfil                                                                                  |
| **Gestión Institucional**   | `app/Modules/InstitutionalManagement` | `/institutional/settings`, `/institutional/school-years`, `/institutional/structure/*`, `/institutional/calendar`, `/institutional/teachers`, `/institutional/enrollments`                                         | Configuración de la I.E., años escolares, niveles, grados, aulas/secciones, turnos, calendario, docentes y matrículas |
| **Estudiantes**             | `app/Modules/Students`                | `/institutional/students/*`                                                                                                                                                                                        | Directorio estudiantil, fichas personales, estados, importación/exportación Excel y matrículas                        |
| **Identificación QR**       | `app/Modules/QrIdentification`        | `/qr-identification/*`                                                                                                                                                                                             | Emisión individual y por lotes de códigos QR, revocación, historial y carnés en PDF                                   |
| **Motor de Asistencia**     | `app/Modules/Attendance`              | `/attendance/scan`, `/attendance/scanner`, `/attendance/history`, `/attendance/gates`                                                                                                                              | Lectura óptica/cámara de ingresos y salidas, puertas de control e historial de eventos                                |
| **Registro de Asistencia**  | `app/Modules/AttendanceRegister`      | `/attendance-register/dashboard`, `/attendance-register/daily`, `/attendance-register/students/{student}`, `/attendance-register/incidents`, `/attendance-register/justifications`, `/attendance-register/reports` | Panel diario, detalle/historial por alumno, correcciones, incidencias, justificaciones documentadas y reportes        |
| **Configuración de Cuenta** | `routes/settings.php`                 | `/settings/*`                                                                                                                                                                                                      | Perfil personal, contraseña, autenticación 2FA y apariencia                                                           |

---

## 2. Principios de Multi-institución y Aislamiento de Datos

1. **Aislamiento por Institución (`institution_id`)**:
    - Toda entidad operativa (años escolares, niveles, grados, aulas, docentes, estudiantes, matrículas, códigos QR, puertas, eventos, incidencias, justificaciones y reportes) pertenece a una única institución educativa.
    - Ningún usuario de ámbito institucional (`director`, `teacher`, `assistant`, `guardian`, `student`) puede consultar, listar, exportar ni mutar registros de otra institución, incluso conociendo IDs directos por URL o API (validación obligatoria mediante _Global Scopes_, _Policies_ y _Form Requests_).
2. **Contexto de Período Lectivo (`school_year_id`)**:
    - Las vistas operativas filtran por defecto sobre el año escolar activo de la institución, manteniendo trazabilidad histórica de períodos cerrados en modo solo lectura.
3. **Asignación de Docentes a Cursos / Aulas**:
    - Un `teacher` puede estar vinculado como **tutor**, **co-tutor** o **docente de curso/área** en una o varias aulas/secciones de su institución.
    - Su visibilidad de estudiantes, asistencia, incidencias y reportes queda estrictamente limitada a los estudiantes matriculados en las aulas/cursos que tiene asignados.
4. **Vinculación de Apoderados a Múltiples Hijos**:
    - Un `guardian` puede estar asociado a **uno o varios estudiantes** (relación muchos-a-muchos `guardian_student`, con parentesco y bandera de apoderado principal).
    - Puede alternar entre sus hijos vinculados (incluso si cursan distintos niveles, grados, secciones o instituciones), accediendo únicamente a la información académica, asistencia, incidencias, justificaciones y carné QR de sus propios hijos.
5. **Estado Inicial de Cuenta (`pending`)**:
    - Como se define actualmente en `App\Models\User`, las cuentas recién registradas inician con rol `pending` y sin permisos (`hasPermission() === false`) hasta que un `super_admin` o `director` les asigne su perfil, institución y vínculos correspondientes.

---

## 3. Definición Detallada de Perfiles

### 3.1. `super_admin` — Administrador de Plataforma (Multi-institución)

- **Alcance de datos**: Global (todas las instituciones registradas en la plataforma).
- **Responsabilidades**:
    - Alta, configuración, suspensión y soporte de múltiples instituciones educativas.
    - Gestión de cuentas `director` y administradores por institución.
    - Auditoría global, supervisión de salud del sistema y resolución de incidencias transversales.
    - Acceso completo de soporte a todos los módulos dentro del contexto de la institución seleccionada.
- **Permisos**:
    - `*` (acceso total), incluyendo `institutions.manage`, `users.manage.global`, `roles.assign`, `audit.view.global`.
- **Módulos accesibles**: Todos los módulos existentes + administración multi-institución.
- **Rutas principales**:
    - Existentes: `/dashboard`, `/institutional/*`, `/qr-identification/*`, `/attendance/*`, `/attendance-register/*`, `/settings/*`.
    - Proyectadas (multi-institución): `/admin/institutions`, `/admin/users`, `/admin/audit`.

---

### 3.2. `director` — Director / Administrador Institucional

- **Alcance de datos**: Total dentro de **su propia institución** (`institution_id`). Sin acceso a otras instituciones.
- **Responsabilidades**:
    - Configurar datos institucionales, logo, años escolares, estructura educativa (niveles, grados, aulas, turnos, aforos) y calendario escolar/feriados.
    - Gestionar plana docente, asignaciones de tutoría/cursos, directorio estudiantil y matrículas (incluyendo importación y exportación en Excel).
    - Supervisar emisión/revocación de códigos QR, puertas de control, panel diario de asistencia, correcciones manuales, anulación de eventos (`VOID`), incidencias, aprobación/rechazo de justificaciones y reportes oficiales.
    - Administrar cuentas internas de su institución (`teacher`, `assistant`, `guardian`, `student`) y activar usuarios `pending`.
- **Permisos**:
    - `institutional.*` (configuración, años escolares, estructura, calendario, docentes, matrículas).
    - `students.*` (ver, crear, editar, cambiar estado, importar, exportar).
    - `qr.*` (ver, emitir individual/lotes, revocar, regenerar, exportar carnés, historial).
    - `attendance.*` (escanear, ver historial, anular eventos, gestionar puertas).
    - `attendance-register.*` (dashboard, diario, detalle alumno, correcciones, incidencias, aprobar/rechazar justificaciones, reportes y exportación).
    - `users.manage.institution`.
- **Módulos accesibles**: Panel Principal, Gestión Institucional, Estudiantes, Identificación QR, Motor de Asistencia, Registro de Asistencia y Configuración de Cuenta.
- **Rutas principales**:
    - `/dashboard`
    - `/institutional/settings`, `/institutional/school-years`, `/institutional/structure/*`, `/institutional/calendar`
    - `/institutional/teachers`, `/institutional/students`, `/institutional/enrollments`
    - `/qr-identification`, `/qr-identification/bulk-issue`, `/qr-identification/batches`, `/qr-identification/history`
    - `/attendance/scan`, `/attendance/history`, `/attendance/gates`
    - `/attendance-register/dashboard`, `/attendance-register/daily`, `/attendance-register/incidents`, `/attendance-register/justifications`, `/attendance-register/reports`
    - `/settings/*`

---

### 3.3. `teacher` — Docente (Tutor / Docente de Curso)

- **Alcance de datos**: Restringido a **su institución** y únicamente a las **aulas, cursos/secciones y estudiantes asignados** en el año lectivo activo.
- **Responsabilidades**:
    - Consultar la lista y ficha básica de estudiantes de sus aulas/cursos asignados.
    - Revisar la asistencia diaria e historial de sus estudiantes asignados.
    - Registrar y dar seguimiento a incidencias de aula/asistencia de sus estudiantes.
    - Consultar justificaciones aprobadas o pendientes de sus alumnos para control pedagógico.
    - Consultar el calendario escolar y horarios de sus secciones asignadas.
- **Permisos**:
    - `students.view.assigned` (solo lectura de alumnos en sus aulas/cursos).
    - `institutional.calendar.view`, `institutional.structure.view.assigned`.
    - `attendance-register.dashboard.assigned`, `attendance-register.daily.assigned`, `attendance-register.students.view.assigned`.
    - `attendance-register.incidents.view.assigned`, `attendance-register.incidents.create.assigned`, `attendance-register.incidents.update.assigned`.
    - `attendance-register.justifications.view.assigned`.
    - `attendance-register.reports.view.assigned` (reportes filtrados a sus secciones).
- **Módulos accesibles**: Panel Principal (filtrado), Estudiantes (solo asignados), Registro de Asistencia (solo asignados), Calendario Escolar (lectura) y Configuración de Cuenta.
- **Rutas principales**:
    - `/dashboard`
    - `/institutional/students` _(filtrado a sus aulas/cursos)_, `/institutional/students/{student}` _(solo asignados)_
    - `/institutional/calendar` _(solo lectura)_
    - `/attendance-register/dashboard`, `/attendance-register/daily`, `/attendance-register/students/{student}`, `/attendance-register/students/{student}/history` _(solo asignados)_
    - `/attendance-register/incidents`, `/attendance-register/justifications` _(lectura)_, `/attendance-register/reports` _(filtrado a sus cursos/aulas)_
    - `/settings/*`

---

### 3.4. `assistant` — Auxiliar de Educación / Control de Asistencia

- **Alcance de datos**: Restringido a **su institución** (y opcionalmente a un nivel educativo, turno o puerta asignada).
- **Responsabilidades**:
    - Operar el terminal de escaneo de ingresos y salidas mediante lector óptico USB o cámara.
    - Verificar estado de presencia del estudiante (`INSIDE` / `OUTSIDE`) e historial de marcaciones del día.
    - Registrar incidencias de ingreso/tardanza/conducta y recibir/revisar justificaciones documentadas (según política institucional, puede prevalidar o gestionar justificaciones).
    - Apoyar en la consulta y descarga/impresión de carnés QR de estudiantes activos.
- **Permisos**:
    - `attendance.scan`, `attendance.entry`, `attendance.exit`, `attendance.metrics.view`, `attendance.history.view`.
    - `attendance-register.dashboard`, `attendance-register.daily`, `attendance-register.students.view`.
    - `attendance-register.incidents.view`, `attendance-register.incidents.create`, `attendance-register.incidents.update`.
    - `attendance-register.justifications.view`, `attendance-register.justifications.create`, `attendance-register.justifications.document.download`.
    - `attendance-register.reports.view`.
    - `qr.view`, `qr.card.view`, `qr.card.pdf` _(sin revocación masiva ni eliminación de configuración institucional)_.
    - `students.view` _(consulta básica para identificación en puerta)_.
- **Módulos accesibles**: Panel Principal (filtrado), Motor de Asistencia, Registro de Asistencia, Identificación QR (consulta/impresión), Estudiantes (solo consulta) y Configuración de Cuenta.
- **Rutas principales**:
    - `/dashboard`
    - `/attendance/scan`, `/attendance/scanner`, `/attendance/history`
    - `/attendance-register/dashboard`, `/attendance-register/daily`, `/attendance-register/students/{student}`, `/attendance-register/incidents`, `/attendance-register/justifications`, `/attendance-register/reports`
    - `/qr-identification`, `/qr-identification/{student}`, `/qr-identification/{student}/card`, `/qr-identification/{student}/card/pdf`
    - `/institutional/students` _(solo consulta)_
    - `/settings/*`

---

### 3.5. `guardian` — Padre de Familia / Apoderado

- **Alcance de datos**: Estrictamente limitado a **sus hijos/estudiantes vinculados** (`guardian_student`) dentro de la(s) institución(es) donde estén matriculados. Sin acceso a otros estudiantes, docentes ni listados generales.
- **Responsabilidades**:
    - Consultar la asistencia diaria, tardanzas, inasistencias e historial de marcaciones de cada uno de sus hijos vinculados.
    - Enviar justificaciones documentadas de inasistencia o tardanza y consultar su estado (`pendiente`, `aprobada`, `rechazada`).
    - Visualizar incidencias registradas sobre sus hijos.
    - Consultar y descargar el carné QR vigente de cada hijo vinculado.
    - Consultar el calendario escolar y días no lectivos de la institución de cada hijo.
- **Permisos**:
    - `guardian.children.view` (listar y seleccionar entre sus hijos vinculados).
    - `attendance-register.students.view.children`, `attendance-register.students.history.children`.
    - `attendance-register.incidents.view.children`.
    - `attendance-register.justifications.view.children`, `attendance-register.justifications.create.children`, `attendance-register.justifications.document.download.children`.
    - `qr.card.view.children`, `qr.card.pdf.children`.
    - `institutional.calendar.view.children`.
- **Módulos accesibles**: Panel Familiar / Dashboard (filtrado), Registro de Asistencia (solo sus hijos), Identificación QR (solo carné de sus hijos), Calendario Escolar (lectura) y Configuración de Cuenta.
- **Rutas principales**:
    - Existentes (con autorización estricta por vínculo familiar): `/dashboard`, `/attendance-register/students/{student}`, `/attendance-register/students/{student}/history`, `/qr-identification/{student}/card`, `/qr-identification/{student}/card/pdf`, `/settings/*`.
    - Proyectadas (portal familiar multi-hijo): `/guardian/dashboard`, `/guardian/children`, `/guardian/children/{student}/attendance`, `/guardian/children/{student}/justifications`.

---

### 3.6. `student` — Estudiante

- **Alcance de datos**: Estrictamente limitado a **su propio registro** (`student.user_id === auth.id`) dentro de su institución y matrícula vigente.
- **Responsabilidades**:
    - Consultar su propio registro de asistencia, tardanzas e historial de ingresos/salidas.
    - Visualizar y descargar su carné digital con código QR vigente para el control de ingreso.
    - Consultar su aula, sección, turno, horario y calendario escolar.
    - Consultar sus incidencias y el estado de las justificaciones presentadas.
- **Permisos**:
    - `student.self.view` (ficha personal y matrícula activa en solo lectura).
    - `attendance-register.self.view`, `attendance-register.self.history`.
    - `attendance-register.incidents.self.view`, `attendance-register.justifications.self.view`.
    - `qr.card.self.view`, `qr.card.self.pdf`.
    - `institutional.calendar.self.view`.
- **Módulos accesibles**: Panel Estudiantil / Dashboard (filtrado), Registro de Asistencia (propio), Identificación QR (carné propio), Calendario Escolar (lectura) y Configuración de Cuenta.
- **Rutas principales**:
    - Existentes (con autorización estricta `self`): `/dashboard`, `/attendance-register/students/{student}`, `/attendance-register/students/{student}/history`, `/qr-identification/{student}/card`, `/qr-identification/{student}/card/pdf`, `/settings/*`.
    - Proyectadas (portal estudiantil): `/student/dashboard`, `/student/attendance`, `/student/qr-card`, `/student/calendar`.

---

## 4. Matriz Comparativa de Acceso por Módulo

| Módulo / Capacidad                           | `super_admin` |    `director`    |       `teacher`       |     `assistant`     |     `guardian`     |      `student`      |
| :------------------------------------------- | :-----------: | :--------------: | :-------------------: | :-----------------: | :----------------: | :-----------------: |
| **Multi-institución (gestión global)**       |     Total     |        —         |           —           |          —          |         —          |          —          |
| **Configuración I.E. y Años Escolares**      |     Total     | Total (su I.E.)  |           —           |          —          |         —          |          —          |
| **Estructura Académica y Aulas**             |     Total     | Total (su I.E.)  |  Lectura (asignadas)  |  Lectura (su I.E.)  |         —          |  Lectura (propia)   |
| **Calendario Escolar y Feriados**            |     Total     | Total (su I.E.)  |        Lectura        |       Lectura       |  Lectura (hijos)   |  Lectura (propio)   |
| **Docentes**                                 |     Total     | Total (su I.E.)  |           —           |          —          |         —          |          —          |
| **Estudiantes y Matrículas**                 |     Total     | Total (su I.E.)  |  Lectura (asignados)  |  Lectura (su I.E.)  |  Lectura (hijos)   |  Lectura (propio)   |
| **Identificación QR (emisión/revocación)**   |     Total     | Total (su I.E.)  |           —           | Solo carné/consulta | Solo carné (hijos) | Solo carné (propio) |
| **Motor de Asistencia (escáner/puertas)**    |     Total     | Total (su I.E.)  |           —           | Escáner e historial |         —          |          —          |
| **Registro de Asistencia (diario/reportes)** |     Total     | Total (su I.E.)  |    Solo asignados     | Operativo (su I.E.) |  Lectura (hijos)   |  Lectura (propio)   |
| **Incidencias**                              |     Total     | Total (su I.E.)  | Crear/Ver (asignados) | Crear/Ver (su I.E.) |  Lectura (hijos)   |  Lectura (propio)   |
| **Justificaciones**                          |     Total     | Aprobar/Rechazar |  Lectura (asignados)  |    Registrar/Ver    | Crear/Ver (hijos)  |  Lectura (propio)   |
| **Configuración de Cuenta (`/settings/*`)**  |    Propia     |      Propia      |        Propia         |       Propia        |       Propia       |       Propia        |

---

## 5. Reglas Transversales de Seguridad e Implementación Futura

1. **Verificación en Backend (Zero Trust en Frontend)**: Ocultar menús o tarjetas en Svelte es solo UX; toda ruta y acción debe validarse con _Policies_ y _Gates_ en Laravel verificando `role`, `permissions`, `institution_id` y relación de pertenencia (aula asignada, hijo vinculado o registro propio).
2. **Aislamiento de Archivos Privados**: Los documentos adjuntos de justificaciones (`/attendance-register/justifications/{justification}/document`), fotografías y carnés QR en PDF deben validar pertenencia institucional y relación con el estudiante antes de entregarse.
3. **Auditoría de Acciones Críticas**: Toda anulación de marcación (`VOID`), corrección manual, revocación de QR y aprobación/rechazo de justificación debe registrar `user_id`, `role`, `institution_id` y marca de tiempo en zona horaria `America/Lima`.
