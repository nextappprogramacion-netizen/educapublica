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
    import Calendar from '@lucide/svelte/icons/calendar';
    import Clock from '@lucide/svelte/icons/clock';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import History from '@lucide/svelte/icons/history';
    import Mail from '@lucide/svelte/icons/mail';
    import MapPin from '@lucide/svelte/icons/map-pin';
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

    const flash = $derived(
        page.props.flash as { success?: string; error?: string } | undefined,
    );

    type SheetTab = 'general' | 'enrollment' | 'history' | 'audit';
    let activeTab = $state<SheetTab>('general');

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
                    statusError =
                        (Object.values(errors)[0] as string) ||
                        'Error al cambiar estado.';
                    statusSubmitting = false;
                },
            },
        );
    }

    function handleEnrollmentSubmit(data: {
        classroom_id: number;
        school_year_id: number;
        enrolled_at: string;
    }) {
        enrollmentSubmitting = true;
        enrollmentErrors = {};

        router.post(
            studentsRoutes.enrollments.store({ student: student.id }),
            data,
            {
                preserveScroll: true,
                onError: (errs) => {
                    enrollmentErrors = errs;
                    enrollmentSubmitting = false;
                },
                onFinish: () => {
                    enrollmentSubmitting = false;
                },
            },
        );
    }

    const currentEnrollment = $derived(student.current_enrollment);
    const currentClass = $derived(currentEnrollment?.classroom);
    const currentLevel = $derived(currentClass?.educational_level);
    const normalizedStatus = $derived(String(student.status).toUpperCase());
</script>

<AppHead title={`Ficha - ${student.full_name}`} />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f0f2f5] dark:bg-neutral-950"
>
    <!-- Odoo 13 Form Control Panel + Statusbar -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div
            class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex items-center gap-2 text-[15px]">
                <Link
                    href={studentsRoutes.index()}
                    class="text-[#00A09D] hover:underline"
                >
                    Alumnos
                </Link>
                <span class="text-[#adb5bd]">/</span>
                <h1
                    class="truncate font-medium text-[#4c4c4c] dark:text-white"
                >
                    {student.last_name}, {student.first_name}
                </h1>
            </div>
        </div>

        <div
            class="mt-2.5 flex flex-wrap items-center justify-between gap-2.5"
        >
            <div class="flex flex-wrap items-center gap-1.5">
                <Link
                    href={studentsRoutes.edit({ student: student.id })}
                    class="bg-[#00A09D] px-3.5 py-1.5 text-xs font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
                >
                    Editar
                </Link>
                <button
                    type="button"
                    onclick={openStatusModal}
                    class="border border-[#ced4da] bg-white px-3 py-1.5 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200 cursor-pointer"
                >
                    Cambiar Estado
                </button>
                <Link
                    href={qrRoutes.show({ student: student.id })}
                    class="inline-flex items-center gap-1.5 border border-[#ced4da] bg-white px-3 py-1.5 text-xs font-medium text-[#4c4c4c] hover:border-[#714B67] hover:text-[#714B67] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <QrCode class="h-3.5 w-3.5" />
                    <span>Identificación QR</span>
                </Link>
            </div>

            <!-- Odoo Statusbar Pipeline -->
            <div
                class="inline-flex items-center overflow-hidden border border-[#dee2e6] text-[11px] font-semibold uppercase dark:border-neutral-700"
            >
                <span
                    class="px-3 py-1 {normalizedStatus === 'ACTIVE'
                        ? 'bg-[#714B67] text-white'
                        : 'bg-[#f8f9fa] text-[#6c757d] dark:bg-neutral-800 dark:text-neutral-400'}"
                >
                    Activo
                </span>
                <span
                    class="border-l border-[#dee2e6] px-3 py-1 dark:border-neutral-700 {normalizedStatus ===
                    'INACTIVE'
                        ? 'bg-[#714B67] text-white'
                        : 'bg-[#f8f9fa] text-[#6c757d] dark:bg-neutral-800 dark:text-neutral-400'}"
                >
                    Inactivo
                </span>
                <span
                    class="border-l border-[#dee2e6] px-3 py-1 dark:border-neutral-700 {normalizedStatus ===
                    'WITHDRAWN'
                        ? 'bg-[#714B67] text-white'
                        : 'bg-[#f8f9fa] text-[#6c757d] dark:bg-neutral-800 dark:text-neutral-400'}"
                >
                    Retirado
                </span>
            </div>
        </div>
    </div>

    {#if flash?.success}
        <div
            class="shrink-0 border-b border-[#b3e5e4] bg-[#e6f6f5] px-4 py-2 text-xs font-medium text-[#007a78] md:px-6 dark:border-teal-900 dark:bg-teal-950/60 dark:text-teal-300"
        >
            {flash.success}
        </div>
    {/if}

    <!-- Odoo 13 Scrollable Paper Form Sheet (o_form_sheet) -->
    <div class="min-h-0 flex-1 overflow-y-auto">
        <div class="mx-auto my-5 w-full max-w-5xl px-3 md:px-6">
            <div
                class="border border-[#dee2e6] bg-white shadow-[0_1px_4px_rgba(0,0,0,0.08)] dark:border-neutral-800 dark:bg-neutral-900"
            >
                <!-- Smart Stat Buttons Row (oe_button_box) -->
                <div
                    class="flex flex-wrap justify-end border-b border-[#dee2e6] dark:border-neutral-800"
                >
                    <Link
                        href={qrRoutes.show({ student: student.id })}
                        class="flex items-center gap-2.5 border-l border-[#dee2e6] px-4 py-2.5 hover:bg-[#f8f9fa] dark:border-neutral-800 dark:hover:bg-neutral-800/60"
                    >
                        <QrCode class="h-5 w-5 text-[#714B67]" />
                        <div class="leading-tight">
                            <p
                                class="text-xs font-bold text-[#212529] dark:text-white"
                            >
                                {student.status === 'ACTIVE'
                                    ? 'Habilitado'
                                    : 'Inhabilitado'}
                            </p>
                            <p class="text-[11px] text-[#6c757d]">Carné QR</p>
                        </div>
                    </Link>
                    <button
                        type="button"
                        onclick={() => (activeTab = 'history')}
                        class="flex items-center gap-2.5 border-l border-[#dee2e6] px-4 py-2.5 hover:bg-[#f8f9fa] dark:border-neutral-800 dark:hover:bg-neutral-800/60 cursor-pointer"
                    >
                        <GraduationCap class="h-5 w-5 text-[#00A09D]" />
                        <div class="text-left leading-tight">
                            <p
                                class="text-xs font-bold text-[#212529] dark:text-white"
                            >
                                {student.enrollments?.length ?? 0}
                            </p>
                            <p class="text-[11px] text-[#6c757d]">
                                Asignaciones
                            </p>
                        </div>
                    </button>
                    <button
                        type="button"
                        onclick={() => (activeTab = 'audit')}
                        class="flex items-center gap-2.5 border-l border-[#dee2e6] px-4 py-2.5 hover:bg-[#f8f9fa] dark:border-neutral-800 dark:hover:bg-neutral-800/60 cursor-pointer"
                    >
                        <Clock class="h-5 w-5 text-[#714B67]" />
                        <div class="text-left leading-tight">
                            <p
                                class="text-xs font-bold text-[#212529] dark:text-white"
                            >
                                {student.status_logs?.length ?? 0}
                            </p>
                            <p class="text-[11px] text-[#6c757d]">Auditoría</p>
                        </div>
                    </button>
                </div>

                <!-- Sheet Title & Avatar Header -->
                <div class="p-5 md:p-7">
                    <div
                        class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div class="flex items-start gap-4">
                            <StudentAvatar
                                src={student.photo_url}
                                name={student.full_name}
                                size="xl"
                            />
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="font-mono text-xs font-bold text-[#714B67] dark:text-purple-300"
                                    >
                                        {student.code}
                                    </span>
                                    <StudentStatusBadge
                                        status={student.status}
                                        size="sm"
                                    />
                                </div>
                                <h2
                                    class="mt-1 text-xl font-bold text-[#212529] dark:text-white md:text-2xl"
                                >
                                    {student.last_name}, {student.first_name}
                                </h2>
                                <div
                                    class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#6c757d]"
                                >
                                    {#if student.document_number}
                                        <span>
                                            <strong class="text-[#4c4c4c] dark:text-neutral-300">
                                                {student.document_type || 'DOC'}:
                                            </strong>
                                            {student.document_number}
                                        </span>
                                    {/if}
                                    {#if student.birth_date}
                                        <span class="inline-flex items-center gap-1">
                                            <Calendar class="h-3.5 w-3.5" />
                                            Nac.: {String(student.birth_date).slice(0, 10)}
                                        </span>
                                    {/if}
                                </div>
                            </div>
                        </div>

                        <!-- Current Classroom Box -->
                        <div
                            class="border-l-2 border-l-[#00A09D] bg-[#f8f9fa] px-4 py-3 text-xs sm:min-w-[230px] dark:bg-neutral-800/70"
                        >
                            <p
                                class="text-[10px] font-bold uppercase tracking-wider text-[#6c757d]"
                            >
                                Aula Vigente ({currentEnrollment?.school_year
                                    ?.name ||
                                    formData.active_year?.name ||
                                    'Actual'})
                            </p>
                            {#if currentClass}
                                <p
                                    class="mt-1 text-sm font-bold text-[#212529] dark:text-white"
                                >
                                    {currentLevel?.name} · {currentClass.grade} "{currentClass.section}"
                                </p>
                                {#if currentClass.shift}
                                    <p class="mt-0.5 text-[11px] font-semibold text-[#714B67] dark:text-purple-300">
                                        Turno {currentClass.shift.name}
                                        {#if currentClass.shift.start_time && currentClass.shift.end_time}
                                            <span class="font-mono font-normal text-[#6c757d]">
                                                ({String(currentClass.shift.start_time).slice(0, 5)} – {String(currentClass.shift.end_time).slice(0, 5)})
                                            </span>
                                        {/if}
                                    </p>
                                {/if}
                                <p class="mt-0.5 text-[11px] text-[#007a78]">
                                    Desde {currentEnrollment?.enrolled_at
                                        ? String(
                                              currentEnrollment.enrolled_at,
                                          ).slice(0, 10)
                                        : '—'}
                                </p>
                            {:else}
                                <p class="mt-1 italic text-amber-700">
                                    Sin asignación activa para este año
                                </p>
                            {/if}
                        </div>
                    </div>

                    <!-- Odoo 13 Notebook Tabs -->
                    <div
                        class="mt-6 border-b border-[#dee2e6] dark:border-neutral-800"
                    >
                        <div class="flex flex-wrap gap-1" role="tablist">
                            <button
                                type="button"
                                role="tab"
                                aria-selected={activeTab === 'general'}
                                onclick={() => (activeTab = 'general')}
                                class="odoo-sheet-tab px-4 py-2 text-xs font-medium cursor-pointer"
                            >
                                Información y Apoderado
                            </button>
                            <button
                                type="button"
                                role="tab"
                                aria-selected={activeTab === 'enrollment'}
                                onclick={() => (activeTab = 'enrollment')}
                                class="odoo-sheet-tab px-4 py-2 text-xs font-medium cursor-pointer"
                            >
                                Asignación / Traslado de Aula
                            </button>
                            <button
                                type="button"
                                role="tab"
                                aria-selected={activeTab === 'history'}
                                onclick={() => (activeTab = 'history')}
                                class="odoo-sheet-tab px-4 py-2 text-xs font-medium cursor-pointer"
                            >
                                Historial Académico ({student.enrollments
                                    ?.length ?? 0})
                            </button>
                            <button
                                type="button"
                                role="tab"
                                aria-selected={activeTab === 'audit'}
                                onclick={() => (activeTab = 'audit')}
                                class="odoo-sheet-tab px-4 py-2 text-xs font-medium cursor-pointer"
                            >
                                Auditoría de Estados ({student.status_logs
                                    ?.length ?? 0})
                            </button>
                        </div>
                    </div>

                    <!-- Notebook Tab Content -->
                    <div class="pt-5">
                        {#if activeTab === 'general'}
                            <div
                                class="grid grid-cols-1 gap-6 md:grid-cols-2"
                            >
                                <!-- Personal & Contact -->
                                <div>
                                    <h3
                                        class="mb-3 border-b border-[#eceef0] pb-1.5 text-xs font-bold uppercase tracking-wide text-[#714B67] dark:border-neutral-800 dark:text-purple-300"
                                    >
                                        Datos de Contacto
                                    </h3>
                                    <dl class="space-y-2.5 text-xs">
                                        <div
                                            class="grid grid-cols-3 gap-2 border-b border-[#f1f3f5] pb-2 dark:border-neutral-800"
                                        >
                                            <dt
                                                class="inline-flex items-center gap-1.5 font-semibold text-[#6c757d]"
                                            >
                                                <Phone class="h-3.5 w-3.5" />
                                                Teléfono
                                            </dt>
                                            <dd
                                                class="col-span-2 font-medium text-[#212529] dark:text-neutral-200"
                                            >
                                                {student.phone || 'No registrado'}
                                            </dd>
                                        </div>
                                        <div
                                            class="grid grid-cols-3 gap-2 border-b border-[#f1f3f5] pb-2 dark:border-neutral-800"
                                        >
                                            <dt
                                                class="inline-flex items-center gap-1.5 font-semibold text-[#6c757d]"
                                            >
                                                <Mail class="h-3.5 w-3.5" />
                                                Correo
                                            </dt>
                                            <dd
                                                class="col-span-2 font-medium lowercase text-[#212529] dark:text-neutral-200"
                                            >
                                                {student.email || 'No registrado'}
                                            </dd>
                                        </div>
                                        <div
                                            class="grid grid-cols-3 gap-2 border-b border-[#f1f3f5] pb-2 dark:border-neutral-800"
                                        >
                                            <dt
                                                class="inline-flex items-center gap-1.5 font-semibold text-[#6c757d]"
                                            >
                                                <MapPin class="h-3.5 w-3.5" />
                                                Dirección
                                            </dt>
                                            <dd
                                                class="col-span-2 font-medium text-[#212529] dark:text-neutral-200"
                                            >
                                                {student.address ||
                                                    'No registrada'}
                                            </dd>
                                        </div>
                                        <div class="grid grid-cols-3 gap-2">
                                            <dt
                                                class="inline-flex items-center gap-1.5 font-semibold text-[#6c757d]"
                                            >
                                                <User class="h-3.5 w-3.5" />
                                                Género
                                            </dt>
                                            <dd
                                                class="col-span-2 font-medium text-[#212529] dark:text-neutral-200"
                                            >
                                                {student.gender === 'MALE'
                                                    ? 'Masculino'
                                                    : student.gender ===
                                                        'FEMALE'
                                                      ? 'Femenino'
                                                      : 'Otro'}
                                            </dd>
                                        </div>
                                    </dl>

                                    <!-- QR Readiness Summary -->
                                    <div
                                        class="mt-5 border border-[#dee2e6] bg-[#f8f9fa] p-3.5 text-xs dark:border-neutral-800 dark:bg-neutral-800/50"
                                    >
                                        <div
                                            class="mb-2 flex items-center gap-1.5 font-bold uppercase tracking-wide text-[#4c4c4c] dark:text-neutral-200"
                                        >
                                            <ShieldCheck
                                                class="h-4 w-4 text-[#00A09D]"
                                            />
                                            <span>Estado Control QR</span>
                                        </div>
                                        <div class="space-y-1.5">
                                            <div class="flex justify-between">
                                                <span class="text-[#6c757d]">
                                                    Código QR:
                                                </span>
                                                <span
                                                    class="font-mono font-semibold text-[#212529] dark:text-white"
                                                >
                                                    {student.code}
                                                </span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-[#6c757d]">
                                                    Fotografía:
                                                </span>
                                                <span
                                                    class="font-semibold {student.photo_path
                                                        ? 'text-[#007a78]'
                                                        : 'text-amber-700'}"
                                                >
                                                    {student.photo_path
                                                        ? 'Cargada'
                                                        : 'Pendiente'}
                                                </span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-[#6c757d]">
                                                    Escaneo:
                                                </span>
                                                <span
                                                    class="font-semibold {student.status ===
                                                    'ACTIVE'
                                                        ? 'text-[#007a78]'
                                                        : 'text-rose-600'}"
                                                >
                                                    {student.status === 'ACTIVE'
                                                        ? 'Habilitado'
                                                        : 'Bloqueado'}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Guardian -->
                                <div>
                                    <h3
                                        class="mb-3 border-b border-[#eceef0] pb-1.5 text-xs font-bold uppercase tracking-wide text-[#714B67] dark:border-neutral-800 dark:text-purple-300"
                                    >
                                        Apoderado / Tutor
                                    </h3>
                                    {#if student.guardian_name}
                                        <dl class="space-y-2.5 text-xs">
                                            <div
                                                class="grid grid-cols-3 gap-2 border-b border-[#f1f3f5] pb-2 dark:border-neutral-800"
                                            >
                                                <dt
                                                    class="inline-flex items-center gap-1.5 font-semibold text-[#6c757d]"
                                                >
                                                    <Users class="h-3.5 w-3.5" />
                                                    Nombre
                                                </dt>
                                                <dd
                                                    class="col-span-2 font-semibold text-[#212529] dark:text-white"
                                                >
                                                    {student.guardian_name}
                                                </dd>
                                            </div>
                                            <div
                                                class="grid grid-cols-3 gap-2 border-b border-[#f1f3f5] pb-2 dark:border-neutral-800"
                                            >
                                                <dt
                                                    class="font-semibold text-[#6c757d]"
                                                >
                                                    Parentesco
                                                </dt>
                                                <dd
                                                    class="col-span-2 text-[#4c4c4c] dark:text-neutral-300"
                                                >
                                                    {student.guardian_relationship ||
                                                        'Apoderado'}
                                                </dd>
                                            </div>
                                            {#if student.guardian_document_number}
                                                <div
                                                    class="grid grid-cols-3 gap-2 border-b border-[#f1f3f5] pb-2 dark:border-neutral-800"
                                                >
                                                    <dt
                                                        class="font-semibold text-[#6c757d]"
                                                    >
                                                        DNI
                                                    </dt>
                                                    <dd
                                                        class="col-span-2 font-mono text-[#4c4c4c] dark:text-neutral-300"
                                                    >
                                                        {student.guardian_document_number}
                                                    </dd>
                                                </div>
                                            {/if}
                                            {#if student.guardian_phone}
                                                <div
                                                    class="grid grid-cols-3 gap-2 border-b border-[#f1f3f5] pb-2 dark:border-neutral-800"
                                                >
                                                    <dt
                                                        class="font-semibold text-[#6c757d]"
                                                    >
                                                        Celular
                                                    </dt>
                                                    <dd
                                                        class="col-span-2 font-bold text-[#00A09D]"
                                                    >
                                                        {student.guardian_phone}
                                                    </dd>
                                                </div>
                                            {/if}
                                            {#if student.guardian_email}
                                                <div
                                                    class="grid grid-cols-3 gap-2"
                                                >
                                                    <dt
                                                        class="font-semibold text-[#6c757d]"
                                                    >
                                                        Correo
                                                    </dt>
                                                    <dd
                                                        class="col-span-2 lowercase text-[#4c4c4c] dark:text-neutral-300"
                                                    >
                                                        {student.guardian_email}
                                                    </dd>
                                                </div>
                                            {/if}
                                        </dl>
                                    {:else}
                                        <p
                                            class="py-6 text-xs italic text-[#8f8f8f]"
                                        >
                                            No se ha registrado apoderado para
                                            este alumno.
                                        </p>
                                    {/if}
                                </div>
                            </div>
                        {:else if activeTab === 'enrollment'}
                            <div>
                                <p class="mb-4 text-xs text-[#6c757d]">
                                    Asigna o traslada de aula al alumno
                                    conservando su historial académico.
                                </p>
                                <StudentEnrollmentForm
                                    {student}
                                    {formData}
                                    errors={enrollmentErrors}
                                    isSubmitting={enrollmentSubmitting}
                                    onSubmit={handleEnrollmentSubmit}
                                />
                            </div>
                        {:else if activeTab === 'history'}
                            {#if !student.enrollments || student.enrollments.length === 0}
                                <p
                                    class="py-8 text-center text-xs italic text-[#8f8f8f]"
                                >
                                    No registra asignaciones históricas.
                                </p>
                            {:else}
                                <div class="overflow-x-auto">
                                    <table
                                        class="w-full border-collapse text-left text-xs"
                                    >
                                        <thead>
                                            <tr
                                                class="border-b border-[#dee2e6] bg-[#f8f9fa] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-800"
                                            >
                                                <th class="px-3 py-2">Año</th>
                                                <th class="px-3 py-2">
                                                    Nivel / Aula
                                                </th>
                                                <th class="px-3 py-2">Turno</th>
                                                <th class="px-3 py-2">
                                                    Fecha Asignación
                                                </th>
                                                <th class="px-3 py-2 text-right">
                                                    Estado
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody
                                            class="divide-y divide-[#eceef0] dark:divide-neutral-800"
                                        >
                                            {#each student.enrollments as enrollment (enrollment.id)}
                                                <tr>
                                                    <td
                                                        class="px-3 py-2 font-semibold text-[#212529] dark:text-white"
                                                    >
                                                        {enrollment.school_year
                                                            ?.name}
                                                    </td>
                                                    <td
                                                        class="px-3 py-2 text-[#4c4c4c] dark:text-neutral-300"
                                                    >
                                                        {enrollment.classroom
                                                            ?.educational_level
                                                            ?.name} · {enrollment
                                                            .classroom?.grade} "{enrollment
                                                            .classroom
                                                            ?.section}"
                                                    </td>
                                                    <td
                                                        class="px-3 py-2 font-medium text-[#007a78] dark:text-teal-300"
                                                    >
                                                        {enrollment.classroom?.shift?.name ?? '—'}
                                                    </td>
                                                    <td
                                                        class="px-3 py-2 text-[#6c757d]"
                                                    >
                                                        {String(
                                                            enrollment.enrolled_at,
                                                        ).slice(0, 10)}
                                                        {#if enrollment.withdrawn_at}
                                                            – {String(
                                                                enrollment.withdrawn_at,
                                                            ).slice(0, 10)}
                                                        {/if}
                                                    </td>
                                                    <td
                                                        class="px-3 py-2 text-right"
                                                    >
                                                        <span
                                                            class="px-2 py-0.5 text-[11px] font-semibold {enrollment.status ===
                                                            'ACTIVE'
                                                                ? 'bg-[#e6f6f5] text-[#007a78]'
                                                                : 'bg-[#e9ecef] text-[#6c757d]'}"
                                                        >
                                                            {enrollment.status}
                                                        </span>
                                                    </td>
                                                </tr>
                                            {/each}
                                        </tbody>
                                    </table>
                                </div>
                            {/if}
                        {:else if !student.status_logs || student.status_logs.length === 0}
                            <p
                                class="py-8 text-center text-xs italic text-[#8f8f8f]"
                            >
                                No se han registrado modificaciones de estado.
                            </p>
                        {:else}
                            <div
                                class="divide-y divide-[#eceef0] dark:divide-neutral-800"
                            >
                                {#each student.status_logs as log (log.id)}
                                    <div class="py-2.5 text-xs">
                                        <div
                                            class="flex items-center justify-between gap-2"
                                        >
                                            <span
                                                class="font-semibold text-[#212529] dark:text-neutral-200"
                                            >
                                                <span class="text-[#6c757d]">
                                                    {log.previous_status}
                                                </span>
                                                →
                                                <span
                                                    class="font-bold text-[#00A09D]"
                                                >
                                                    {log.new_status}
                                                </span>
                                            </span>
                                            <span
                                                class="font-mono text-[11px] text-[#6c757d]"
                                            >
                                                {String(log.created_at)
                                                    .slice(0, 19)
                                                    .replace('T', ' ')}
                                            </span>
                                        </div>
                                        <p
                                            class="mt-1 italic text-[#4c4c4c] dark:text-neutral-400"
                                        >
                                            "{log.reason}"
                                        </p>
                                        {#if log.changed_by}
                                            <p
                                                class="mt-0.5 text-[10px] text-[#8f8f8f]"
                                            >
                                                Por: {log.changed_by.name} ({log
                                                    .changed_by.email})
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
    </div>
</div>

<!-- Odoo 13 Dialog: Auditable Status Change -->
{#if statusModalOpen}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (statusModalOpen = false)}
            class="fixed inset-0 bg-black/45"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            class="relative z-10 w-full max-w-md border border-[#dee2e6] bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-800/80"
            >
                <div class="flex items-center gap-2">
                    <RefreshCw class="h-4 w-4 text-[#714B67]" />
                    <h3 class="text-sm font-bold text-[#212529] dark:text-white">
                        Cambiar Estado del Alumno
                    </h3>
                </div>
                <button
                    type="button"
                    onclick={() => (statusModalOpen = false)}
                >
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>

            <div class="space-y-3.5 p-5">
                <div>
                    <label
                        for="modal-status"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Nuevo Estado
                    </label>
                    <select
                        id="modal-status"
                        bind:value={newStatus}
                        class="mt-1 w-full border border-[#ced4da] bg-white px-2.5 py-1.5 text-xs text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    >
                        <option value="ACTIVE">ACTIVE (Habilitado)</option>
                        <option value="INACTIVE">
                            INACTIVE (Inhabilitado temporalmente)
                        </option>
                        <option value="WITHDRAWN">
                            WITHDRAWN (Retirado institucional)
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="modal-reason"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Motivo del cambio (Obligatorio)
                    </label>
                    <textarea
                        id="modal-reason"
                        bind:value={statusReason}
                        rows="3"
                        placeholder="Justificación del cambio de estado..."
                        class="mt-1 w-full border border-[#ced4da] bg-white p-2.5 text-xs text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    ></textarea>
                </div>

                {#if statusError}
                    <div
                        class="flex items-center gap-1.5 text-xs text-rose-600 dark:text-rose-400"
                    >
                        <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                        <span>{statusError}</span>
                    </div>
                {/if}

                <div
                    class="flex items-center gap-2 border-t border-[#dee2e6] pt-3.5 dark:border-neutral-800"
                >
                    <button
                        type="button"
                        disabled={statusSubmitting}
                        onclick={submitStatusChange}
                        class="bg-[#00A09D] px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-[#008784] disabled:opacity-60 cursor-pointer"
                    >
                        {statusSubmitting ? 'Guardando...' : 'Confirmar'}
                    </button>
                    <button
                        type="button"
                        onclick={() => (statusModalOpen = false)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa]"
                    >
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}

<style>
    .odoo-sheet-tab {
        color: #6c757d;
        border: 1px solid transparent;
        border-bottom: none;
        margin-bottom: -1px;
    }

    .odoo-sheet-tab[aria-selected='true'] {
        background: #ffffff;
        color: #212529;
        border-color: #dee2e6;
        border-top: 2px solid #00a09d;
        font-weight: 600;
    }

    :global(.dark) .odoo-sheet-tab[aria-selected='true'] {
        background: #171717;
        color: #ffffff;
        border-color: #262626;
        border-top-color: #00a09d;
    }
</style>
