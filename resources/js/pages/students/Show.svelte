<script module lang="ts">
    import studentsRoutes from '@/routes/students';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión de Alumnos',
                href: studentsRoutes.index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import Calendar from '@lucide/svelte/icons/calendar';
    import Clock from '@lucide/svelte/icons/clock';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import History from '@lucide/svelte/icons/history';
    import Mail from '@lucide/svelte/icons/mail';
    import MapPin from '@lucide/svelte/icons/map-pin';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Phone from '@lucide/svelte/icons/phone';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import User from '@lucide/svelte/icons/user';
    import Users from '@lucide/svelte/icons/users';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import StudentAvatar from '@/components/students/StudentAvatar.svelte';
    import StudentEnrollmentForm from '@/components/students/StudentEnrollmentForm.svelte';
    import StudentStatusBadge from '@/components/students/StudentStatusBadge.svelte';
    import qrRoutes from '@/routes/qr';
    import type { Student, StudentFormData } from '@/types';

    let {
        student,
        formData,
    }: {
        student: Student;
        formData: StudentFormData;
    } = $props();

    const flash = $derived(page.props.flash as { success?: string; error?: string } | undefined);

    // Status change modal
    let statusModalOpen = $state(false);
    let newStatus = $state<'ACTIVE' | 'INACTIVE' | 'WITHDRAWN'>('ACTIVE');
    let statusReason = $state('');
    let statusSubmitting = $state(false);
    let statusError = $state<string | null>(null);

    // Enrollment form state
    let enrollmentSubmitting = $state(false);
    let enrollmentErrors = $state<Record<string, string>>({});

    function openStatusModal() {
        newStatus = student.status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
        statusReason = '';
        statusError = null;
        statusModalOpen = true;
    }

    function submitStatusChange() {
        if (!statusReason.trim() || statusReason.trim().length < 3) {
            statusError = 'Debe indicar un motivo de al menos 3 caracteres.';
            return;
        }

        statusSubmitting = true;
        statusError = null;

        router.patch(
            studentsRoutes.status.update({ student: student.id }),
            {
                status: newStatus,
                reason: statusReason.trim(),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    statusModalOpen = false;
                    statusSubmitting = false;
                },
                onError: (errors) => {
                    statusError = Object.values(errors)[0] as string || 'Error al cambiar estado.';
                    statusSubmitting = false;
                },
            }
        );
    }

    function handleEnrollmentSubmit(data: { classroom_id: number; school_year_id: number; enrolled_at: string }) {
        enrollmentSubmitting = true;
        enrollmentErrors = {};

        router.post(studentsRoutes.enrollments.store({ student: student.id }), data, {
            preserveScroll: true,
            onError: (errs) => {
                enrollmentErrors = errs;
                enrollmentSubmitting = false;
            },
            onFinish: () => {
                enrollmentSubmitting = false;
            },
        });
    }

    const currentEnrollment = $derived(student.current_enrollment);
    const currentClass = $derived(currentEnrollment?.classroom);
    const currentLevel = $derived(currentClass?.educational_level);
</script>

<AppHead title={`Ficha - ${student.full_name}`} />

<div class="flex h-full flex-1 flex-col gap-6 overflow-x-hidden p-4 md:p-6">
    <!-- Success / Error notification -->
    {#if flash?.success}
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300">
            {flash.success}
        </div>
    {/if}

    <!-- Top Action Bar -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <Link
            href={studentsRoutes.index()}
            class="inline-flex items-center gap-1.5 text-xs font-semibold text-neutral-600 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white"
        >
            <ArrowLeft class="size-3.5" />
            Volver al listado
        </Link>

        <div class="flex items-center gap-2">
            <Link
                href={qrRoutes.show({ student: student.id })}
                class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 py-1.5 text-xs font-semibold text-neutral-700 shadow-xs hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200"
            >
                <QrCode class="size-3.5 text-blue-600" />
                Identificación QR
            </Link>

            <button
                type="button"
                onclick={openStatusModal}
                class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 py-1.5 text-xs font-semibold text-neutral-700 shadow-xs hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200"
            >
                <RefreshCw class="size-3.5" />
                Cambiar Estado
            </button>

            <Link
                href={studentsRoutes.edit({ student: student.id })}
                class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-blue-700"
            >
                <Pencil class="size-3.5" />
                Editar Ficha
            </Link>
        </div>
    </div>

    <!-- Student Header Profile Card -->
    <div class="overflow-hidden rounded-2xl border border-neutral-200/80 bg-white p-6 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                <StudentAvatar
                    src={student.photo_url}
                    name={student.full_name}
                    size="xl"
                    class="size-20 text-2xl shadow-md ring-4 ring-neutral-100 dark:ring-neutral-800"
                />
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl font-bold text-neutral-900 dark:text-white sm:text-2xl">
                            {student.last_name}, {student.first_name}
                        </h1>
                        <StudentStatusBadge status={student.status} size="md" />
                    </div>

                    <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-neutral-500 dark:text-neutral-400">
                        <span class="inline-flex items-center gap-1 font-mono font-bold text-neutral-800 dark:text-neutral-200">
                            Cód: {student.code}
                        </span>
                        {#if student.document_number}
                            <span class="inline-flex items-center gap-1">
                                <span class="font-semibold text-neutral-700 dark:text-neutral-300">{student.document_type || 'DOC'}:</span>
                                {student.document_number}
                            </span>
                        {/if}
                        {#if student.birth_date}
                            <span class="inline-flex items-center gap-1">
                                <Calendar class="size-3.5 text-neutral-400" />
                                Nacimiento: {String(student.birth_date).slice(0, 10)}
                            </span>
                        {/if}
                    </div>
                </div>
            </div>

            <!-- Current Classroom Pill -->
            <div class="rounded-xl border border-neutral-100 bg-neutral-50/80 p-3.5 sm:text-right dark:border-neutral-800 dark:bg-neutral-800/40">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Aula Vigente ({currentEnrollment?.school_year?.name || formData.active_year?.name || 'Actual'})</p>
                {#if currentClass}
                    <p class="text-sm font-bold text-neutral-900 dark:text-white mt-0.5">
                        {currentLevel?.name} - {currentClass.grade} "{currentClass.section}"
                    </p>
                    <p class="text-[11px] text-emerald-600 font-medium dark:text-emerald-400">
                        Asignado desde {currentEnrollment?.enrolled_at ? String(currentEnrollment.enrolled_at).slice(0, 10) : '-'}
                    </p>
                {:else}
                    <p class="text-xs italic text-amber-600 dark:text-amber-400 mt-0.5">Sin asignación activa para este año</p>
                {/if}
            </div>
        </div>
    </div>

    <!-- Main Grid: Info + QR Card + Historical Tabs -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Left Column: Details & QR Ready Status -->
        <div class="space-y-6 lg:col-span-1">
            <!-- Contact & Personal Details Card -->
            <div class="rounded-xl border border-neutral-200/80 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
                <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-500 mb-4 dark:text-neutral-400">
                    Datos de Contacto
                </h3>
                <dl class="space-y-3 text-xs">
                    <div class="flex items-start gap-2">
                        <Phone class="size-4 shrink-0 text-neutral-400 mt-0.5" />
                        <div>
                            <dt class="font-medium text-neutral-400">Teléfono</dt>
                            <dd class="text-neutral-800 font-medium dark:text-neutral-200">{student.phone || 'No registrado'}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <Mail class="size-4 shrink-0 text-neutral-400 mt-0.5" />
                        <div>
                            <dt class="font-medium text-neutral-400">Correo Electrónico</dt>
                            <dd class="text-neutral-800 font-medium dark:text-neutral-200 lowercase">{student.email || 'No registrado'}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <MapPin class="size-4 shrink-0 text-neutral-400 mt-0.5" />
                        <div>
                            <dt class="font-medium text-neutral-400">Dirección</dt>
                            <dd class="text-neutral-800 font-medium dark:text-neutral-200">{student.address || 'No registrada'}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <User class="size-4 shrink-0 text-neutral-400 mt-0.5" />
                        <div>
                            <dt class="font-medium text-neutral-400">Género</dt>
                            <dd class="text-neutral-800 font-medium dark:text-neutral-200">{student.gender === 'MALE' ? 'Masculino' : student.gender === 'FEMALE' ? 'Femenino' : 'Otro'}</dd>
                        </div>
                    </div>
                </dl>
            </div>

            <!-- Apoderado / Tutor Card -->
            <div class="rounded-xl border border-neutral-200/80 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex items-center gap-2 mb-4">
                    <span class="rounded-lg bg-purple-50 p-1.5 text-purple-600 dark:bg-purple-950/50 dark:text-purple-400">
                        <Users class="size-4" />
                    </span>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-300">
                        Apoderado / Tutor
                    </h3>
                </div>
                {#if student.guardian_name}
                    <dl class="space-y-2.5 text-xs">
                        <div>
                            <dt class="text-neutral-400 font-medium">Nombre Completo</dt>
                            <dd class="text-neutral-800 font-semibold dark:text-neutral-100">{student.guardian_name}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <div>
                                <dt class="text-neutral-400 font-medium">Parentesco</dt>
                                <dd class="text-neutral-700 font-medium dark:text-neutral-300">{student.guardian_relationship || 'Apoderado'}</dd>
                            </div>
                            {#if student.guardian_document_number}
                                <div>
                                    <dt class="text-neutral-400 font-medium">DNI</dt>
                                    <dd class="font-mono text-neutral-700 font-medium dark:text-neutral-300">{student.guardian_document_number}</dd>
                                </div>
                            {/if}
                        </div>
                        {#if student.guardian_phone}
                            <div>
                                <dt class="text-neutral-400 font-medium">Celular Notificaciones</dt>
                                <dd class="text-neutral-800 font-bold text-blue-600 dark:text-blue-400">{student.guardian_phone}</dd>
                            </div>
                        {/if}
                        {#if student.guardian_email}
                            <div>
                                <dt class="text-neutral-400 font-medium">Correo Electrónico</dt>
                                <dd class="text-neutral-700 dark:text-neutral-300 lowercase">{student.guardian_email}</dd>
                            </div>
                        {/if}
                    </dl>
                {:else}
                    <p class="text-xs text-neutral-400 italic">No se ha registrado apoderado para este alumno.</p>
                {/if}
            </div>

            <!-- QR Readiness Status Box (Section 5.4: preparado para integrarse posteriormente con el módulo QR) -->
            <div class="rounded-xl border border-blue-200/80 bg-gradient-to-br from-blue-50/70 to-indigo-50/50 p-5 shadow-xs dark:border-blue-900/50 dark:from-blue-950/20 dark:to-indigo-950/20">
                <div class="flex items-center gap-2 mb-3">
                    <span class="rounded-lg bg-blue-600 p-2 text-white shadow-xs">
                        <QrCode class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-blue-900 dark:text-blue-300">Control QR Asistencia</h3>
                        <p class="text-[11px] text-blue-600/80 dark:text-blue-400">Módulo de Asistencia Escolar</p>
                    </div>
                </div>

                <div class="rounded-lg bg-white/80 p-3 text-xs dark:bg-neutral-900/80 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-neutral-500">Estado de Identificador:</span>
                        <span class="inline-flex items-center gap-1 font-semibold text-emerald-600 dark:text-emerald-400">
                            <ShieldCheck class="size-3.5" /> Código listo para QR
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-neutral-500">Fotografía para validación:</span>
                        <span class="font-semibold {student.photo_path ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'}">
                            {student.photo_path ? 'Cargada' : 'Pendiente'}
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-neutral-500">Habilitado para escaneo:</span>
                        <span class="font-semibold {student.status === 'ACTIVE' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'}">
                            {student.status === 'ACTIVE' ? 'Sí (Activo)' : 'No (Inactivo/Retirado)'}
                        </span>
                    </div>
                </div>

                <p class="text-[11px] text-neutral-500 dark:text-neutral-400 mt-3 leading-relaxed">
                    * El código único <span class="font-mono font-semibold text-neutral-800 dark:text-neutral-200">{student.code}</span> será codificado en el carné escolar QR.
                </p>
            </div>
        </div>

        <!-- Right Column: Enrollment Management & Academic History -->
        <div class="space-y-6 lg:col-span-2">
            <!-- Classroom Assignment Form Box -->
            <div class="rounded-xl border border-neutral-200/80 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex items-center gap-2 border-b border-neutral-100 pb-3 mb-4 dark:border-neutral-800">
                    <span class="rounded-lg bg-indigo-50 p-1.5 text-indigo-600 dark:bg-indigo-950/40 dark:text-indigo-400">
                        <GraduationCap class="size-4" />
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Nueva Asignación / Traslado de Aula</h3>
                        <p class="text-xs text-neutral-500">Asigna o traslada de grado al alumno conservando el historial</p>
                    </div>
                </div>

                <StudentEnrollmentForm
                    {student}
                    {formData}
                    errors={enrollmentErrors}
                    isSubmitting={enrollmentSubmitting}
                    onSubmit={handleEnrollmentSubmit}
                />
            </div>

            <!-- Historical Academic Enrollments -->
            <div class="rounded-xl border border-neutral-200/80 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex items-center gap-2 mb-4">
                    <History class="size-4 text-neutral-400" />
                    <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Historial de Asignaciones Escolares</h3>
                </div>

                {#if !student.enrollments || student.enrollments.length === 0}
                    <p class="text-xs text-neutral-400 italic py-4 text-center">No registra asignaciones históricas.</p>
                {:else}
                    <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        {#each student.enrollments as enrollment}
                            <div class="py-3 flex items-center justify-between text-xs">
                                <div>
                                    <p class="font-bold text-neutral-800 dark:text-neutral-200">
                                        {enrollment.school_year?.name} - {enrollment.classroom?.educational_level?.name} - {enrollment.classroom?.grade} "{enrollment.classroom?.section}"
                                    </p>
                                    <p class="text-[11px] text-neutral-400 mt-0.5">
                                        Asignado el {String(enrollment.enrolled_at).slice(0, 10)}
                                        {#if enrollment.withdrawn_at}
                                            • Concluido el {String(enrollment.withdrawn_at).slice(0, 10)}
                                        {/if}
                                    </p>
                                </div>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {enrollment.status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400' : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400'}">
                                    {enrollment.status}
                                </span>
                            </div>
                        {/each}
                    </div>
                {/if}
            </div>

            <!-- Auditable Status Logs -->
            <div class="rounded-xl border border-neutral-200/80 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex items-center gap-2 mb-4">
                    <Clock class="size-4 text-neutral-400" />
                    <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Registro de Auditoría de Estados</h3>
                </div>

                {#if !student.status_logs || student.status_logs.length === 0}
                    <p class="text-xs text-neutral-400 italic py-3 text-center">No se han registrado modificaciones de estado.</p>
                {:else}
                    <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        {#each student.status_logs as log}
                            <div class="py-2.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-semibold text-neutral-800 dark:text-neutral-200">
                                        Cambio: <span class="text-neutral-500">{log.previous_status}</span> ➔ <span class="text-blue-600 dark:text-blue-400 font-bold">{log.new_status}</span>
                                    </span>
                                    <span class="text-[11px] text-neutral-400">
                                        {String(log.created_at).slice(0, 19).replace('T', ' ')}
                                    </span>
                                </div>
                                <p class="text-neutral-600 dark:text-neutral-400 mt-1 italic">
                                    "{log.reason}"
                                </p>
                                {#if log.changed_by}
                                    <p class="text-[10px] text-neutral-400 mt-0.5">
                                        Registrado por: {log.changed_by.name} ({log.changed_by.email})
                                    </p>
                                {/if}
                            </div>
                        {/each}
                    </div>
                {/if}
            </div>
        </div>
    </div>
</div>

<!-- Modal Dialog: Auditable Status Change -->
{#if statusModalOpen}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-xl dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex items-center justify-between border-b border-neutral-100 pb-3 dark:border-neutral-800">
                <div class="flex items-center gap-2">
                    <span class="rounded-lg bg-amber-50 p-1.5 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400">
                        <RefreshCw class="size-4" />
                    </span>
                    <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Cambiar Estado del Alumno</h3>
                </div>
                <button
                    type="button"
                    onclick={() => (statusModalOpen = false)}
                    class="rounded-lg p-1 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-700 dark:hover:bg-neutral-800"
                >
                    <X class="size-4" />
                </button>
            </div>

            <div class="py-4 space-y-3">
                <div>
                    <label for="modal-status" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                        Nuevo Estado
                    </label>
                    <select
                        id="modal-status"
                        bind:value={newStatus}
                        class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                    >
                        <option value="ACTIVE">ACTIVE (Habilitado)</option>
                        <option value="INACTIVE">INACTIVE (Inhabilitado temporalmente)</option>
                        <option value="WITHDRAWN">WITHDRAWN (Retirado institucional)</option>
                    </select>
                </div>

                <div>
                    <label for="modal-reason" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                        Motivo del cambio (Obligatorio)
                    </label>
                    <textarea
                        id="modal-reason"
                        bind:value={statusReason}
                        rows="3"
                        placeholder="Justificación del cambio de estado..."
                        class="mt-1 w-full rounded-lg border border-neutral-300 bg-white p-2.5 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                    ></textarea>
                </div>

                {#if statusError}
                    <div class="flex items-center gap-1.5 text-xs text-rose-600 dark:text-rose-400">
                        <AlertCircle class="size-3.5 shrink-0" />
                        <span>{statusError}</span>
                    </div>
                {/if}
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-neutral-100 pt-3 dark:border-neutral-800">
                <button
                    type="button"
                    onclick={() => (statusModalOpen = false)}
                    class="rounded-lg border border-neutral-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={statusSubmitting}
                    onclick={submitStatusChange}
                    class="rounded-lg bg-blue-600 px-4 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-blue-700 disabled:opacity-60 cursor-pointer"
                >
                    {statusSubmitting ? 'Guardando...' : 'Confirmar'}
                </button>
            </div>
        </div>
    </div>
{/if}
