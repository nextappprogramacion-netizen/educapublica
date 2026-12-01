<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión Institucional',
                href: institutionalRoutes.students.index(),
            },
        ],
    };
</script>

<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import CalendarCheck from '@lucide/svelte/icons/calendar-check';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import FileCheck2 from '@lucide/svelte/icons/file-check-2';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import History from '@lucide/svelte/icons/history';
    import IdCard from '@lucide/svelte/icons/id-card';
    import Mail from '@lucide/svelte/icons/mail';
    import MapPin from '@lucide/svelte/icons/map-pin';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Phone from '@lucide/svelte/icons/phone';
    import Printer from '@lucide/svelte/icons/printer';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import Users from '@lucide/svelte/icons/users';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import StudentEnrollmentForm from '@/components/students/StudentEnrollmentForm.svelte';
    import qrRoutes from '@/routes/qr';
    import studentsRoutes from '@/routes/students';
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

    let statusModalOpen = $state(false);
    let newStatus = $state<'ACTIVE' | 'INACTIVE' | 'WITHDRAWN'>('ACTIVE');
    let statusReason = $state('');
    let statusSubmitting = $state(false);
    let statusError = $state<string | null>(null);

    let enrollmentSubmitting = $state(false);
    let enrollmentErrors = $state<Record<string, string>>({});

    const currentEnrollment = $derived(student.current_enrollment);
    const currentClass = $derived(currentEnrollment?.classroom);
    const currentLevel = $derived(currentClass?.educational_level);
    const normalizedStatus = $derived(String(student.status).toUpperCase());

    const activeStage = $derived(
        normalizedStatus === 'WITHDRAWN'
            ? 'WITHDRAWN'
            : currentClass
              ? 'OFFICIAL'
              : 'PRE_ENROLLED',
    );

    const stages = [
        { key: 'DRAFT', label: 'Borrador' },
        { key: 'PRE_ENROLLED', label: 'Pre-Matriculado' },
        { key: 'OFFICIAL', label: 'Matriculado Oficial' },
        { key: 'WITHDRAWN', label: 'Trasladado / Retirado' },
    ];

    function getInitials(s: Student): string {
        const a = (s.last_name || '').trim().charAt(0);
        const b = (s.first_name || '').trim().charAt(0);
        return (a + b || 'AL').toUpperCase();
    }

    function formatDisplayCase(value?: string | null): string {
        if (!value) return '—';
        return value
            .toLowerCase()
            .replace(/(^|\s)\S/g, (char) => char.toUpperCase());
    }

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
                reason: statusReason.trim().toUpperCase(),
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
</script>

<AppHead title={`Ficha - ${student.full_name}`} />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f4f6f9] dark:bg-neutral-950"
>
    <!-- Odoo 13 / EduGestión Form Control Panel + 4-Stage Pipeline -->
    <div
        class="shrink-0 border-b border-[#e2e6ef] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <!-- Left: Breadcrumb + Actions -->
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-1.5 text-[14px]">
                    <span
                        class="font-semibold text-[#334155] dark:text-neutral-300"
                    >
                        Gestión Académica
                    </span>
                    <span class="text-[#94a3b8]">/</span>
                    <Link
                        href={institutionalRoutes.students.index()}
                        class="font-semibold text-[#111827] hover:text-[#714B67] dark:text-white dark:hover:text-purple-300"
                    >
                        Estudiantes
                    </Link>
                    <span class="text-[#94a3b8]">/</span>
                    <h1
                        class="max-w-[260px] truncate font-bold text-[#111827] dark:text-white"
                    >
                        {student.last_name}, {student.first_name}
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <Link
                        href={institutionalRoutes.students.edit({
                            student: student.id,
                        })}
                        class="inline-flex items-center gap-1.5 rounded-[4px] bg-[#714B67] px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-[#5d3d54]"
                    >
                        <Pencil class="h-3.5 w-3.5" />
                        <span>Editar</span>
                    </Link>

                    <button
                        type="button"
                        onclick={openStatusModal}
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1.5 text-xs font-medium text-[#374151] transition hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <RefreshCw class="h-3.5 w-3.5 text-[#714B67]" />
                        <span>Cambiar Estado</span>
                    </button>

                    <Link
                        href={qrRoutes.show({ student: student.id })}
                        class="inline-flex items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1.5 text-xs font-medium text-[#374151] transition hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <QrCode class="h-3.5 w-3.5 text-[#00A09D]" />
                        <span>Carnet QR</span>
                    </Link>

                    <button
                        type="button"
                        onclick={() => window.print()}
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] bg-[#006D6B] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#005957]"
                    >
                        <Printer class="h-3.5 w-3.5" />
                        <span>Imprimir Ficha de Matrícula</span>
                    </button>
                </div>
            </div>

            <!-- Right: 4-Stage Pipeline Statusbar -->
            <div
                class="inline-flex items-center overflow-hidden rounded-[4px] border border-[#e2e6ef] bg-[#f1f5f9] text-[11px] font-semibold dark:border-neutral-700 dark:bg-neutral-800"
            >
                {#each stages as stage, idx (stage.key)}
                    {#if idx > 0}
                        <ChevronRight
                            class="h-3.5 w-3.5 shrink-0 text-[#cbd5e1] dark:text-neutral-600"
                        />
                    {/if}
                    <span
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 {activeStage ===
                        stage.key
                            ? 'bg-[#714B67] text-white'
                            : 'text-[#64748b] dark:text-neutral-400'}"
                    >
                        {#if activeStage === stage.key}
                            <span
                                class="h-1.5 w-1.5 rounded-full bg-[#5eead4]"
                            ></span>
                        {/if}
                        <span>{stage.label}</span>
                    </span>
                {/each}
            </div>
        </div>
    </div>

    <!-- Flash Banners -->
    {#if flash?.success}
        <div
            class="shrink-0 border-b border-[#b3e5e4] bg-[#e6f6f5] px-4 py-2 text-xs font-medium text-[#007a78] md:px-6 dark:border-teal-900 dark:bg-teal-950/60 dark:text-teal-300"
        >
            {flash.success}
        </div>
    {/if}
    {#if flash?.error}
        <div
            class="shrink-0 border-b border-rose-200 bg-rose-50 px-4 py-2 text-xs font-medium text-rose-800 md:px-6 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300"
        >
            {flash.error}
        </div>
    {/if}

    <!-- Scrollable Odoo Paper Sheet (left-aligned full width) -->
    <div class="min-h-0 flex-1 overflow-y-auto">
        <div class="w-full p-4 md:px-6">
            <div
                class="overflow-hidden rounded-[8px] border border-[#e2e6ef] bg-white p-5 shadow-[0_2px_10px_rgba(15,23,42,0.05)] md:p-6 dark:border-neutral-800 dark:bg-neutral-900"
            >
                <!-- Top Sheet Header: Photo + Identity + 4 Smart Stat Buttons -->
                <div
                    class="grid grid-cols-1 gap-5 lg:grid-cols-[136px_minmax(0,1fr)_224px]"
                >
                    <!-- Left: Photo Carnet -->
                    <div class="flex flex-col items-center">
                        <div
                            class="flex h-36 w-32 items-center justify-center overflow-hidden rounded-[6px] border border-[#e2e8f0] bg-[#eef2f6] dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            {#if student.photo_url}
                                <img
                                    src={student.photo_url}
                                    alt={student.full_name}
                                    class="h-full w-full object-cover"
                                />
                            {:else}
                                <span
                                    class="text-2xl font-bold text-[#714B67] dark:text-purple-300"
                                >
                                    {getInitials(student)}
                                </span>
                            {/if}
                        </div>
                    </div>

                    <!-- Center: Identity -->
                    <div class="min-w-0 space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-[4px] bg-[#eef0f7] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#4b5563] dark:bg-neutral-800 dark:text-neutral-200"
                            >
                                {student.code}
                            </span>
                            {#if normalizedStatus === 'ACTIVE' && currentClass}
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full bg-[#d1f5f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#0f766e]"
                                >
                                    <span
                                        class="h-1.5 w-1.5 rounded-full bg-[#14b8a6]"
                                    ></span>
                                    <span>Matrícula Oficial Confirmada</span>
                                </span>
                            {:else if normalizedStatus === 'ACTIVE'}
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full bg-[#fef3c7] px-2.5 py-0.5 text-[11px] font-semibold text-[#92400e]"
                                >
                                    <span
                                        class="h-1.5 w-1.5 rounded-full bg-[#f59e0b]"
                                    ></span>
                                    <span>Sin Aula Asignada</span>
                                </span>
                            {:else}
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full bg-[#fee2e2] px-2.5 py-0.5 text-[11px] font-semibold text-[#991b1b]"
                                >
                                    <span
                                        class="h-1.5 w-1.5 rounded-full bg-[#ef4444]"
                                    ></span>
                                    <span>{normalizedStatus}</span>
                                </span>
                            {/if}
                        </div>

                        <div>
                            <p
                                class="mb-1 text-[10.5px] font-bold tracking-wide text-[#64748b] uppercase"
                            >
                                Nombre Completo del Estudiante
                            </p>
                            <div
                                class="rounded-[4px] bg-[#eef2f7] px-3 py-2 text-lg font-bold text-[#111827] dark:bg-neutral-800 dark:text-white"
                            >
                                {student.last_name}, {student.first_name}
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <p class="mb-1 text-[11px] text-[#64748b]">
                                    Tipo Documento
                                </p>
                                <div
                                    class="rounded-[4px] bg-[#eef2f7] px-2.5 py-2 text-xs font-semibold text-[#111827] dark:bg-neutral-800 dark:text-white"
                                >
                                    {student.document_type || 'DNI'}
                                </div>
                            </div>
                            <div>
                                <p class="mb-1 text-[11px] text-[#64748b]">
                                    N° Documento
                                </p>
                                <div
                                    class="flex items-center justify-between rounded-[4px] bg-[#eef2f7] px-2.5 py-2 font-mono text-xs font-semibold text-[#111827] dark:bg-neutral-800 dark:text-white"
                                >
                                    <span>
                                        {student.document_number || '—'}
                                    </span>
                                    {#if student.document_number}
                                        <CheckCircle2
                                            class="h-3.5 w-3.5 text-[#00A09D]"
                                        />
                                    {/if}
                                </div>
                            </div>
                            <div>
                                <p class="mb-1 text-[11px] text-[#64748b]">
                                    Fecha Nacimiento
                                </p>
                                <div
                                    class="rounded-[4px] bg-[#eef2f7] px-2.5 py-2 text-xs font-semibold text-[#111827] dark:bg-neutral-800 dark:text-white"
                                >
                                    {student.birth_date
                                        ? String(student.birth_date).slice(0, 10)
                                        : '—'}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: 4 Smart Stat Buttons -->
                    <div class="flex flex-col gap-1.5">
                        <button
                            type="button"
                            onclick={() => (activeTab = 'enrollment')}
                            class="flex cursor-pointer items-center justify-between rounded-[5px] border border-[#e5e7eb] bg-[#f8fafc] px-3 py-2 text-left transition hover:border-[#714B67]/50 dark:border-neutral-800 dark:bg-neutral-800/60"
                        >
                            <div class="flex items-center gap-2.5">
                                <ShieldCheck class="h-4 w-4 text-[#00A09D]" />
                                <div>
                                    <p
                                        class="text-[11.5px] font-bold text-[#0f766e] dark:text-teal-300"
                                    >
                                        {currentClass
                                            ? 'Matriculado'
                                            : 'Pendiente Aula'}
                                    </p>
                                    <p class="text-[10px] text-[#64748b]">
                                        {currentEnrollment?.school_year?.name
                                            ? `Año ${currentEnrollment.school_year.name}`
                                            : 'Sin matrícula activa'}
                                    </p>
                                </div>
                            </div>
                            <ChevronRight class="h-3.5 w-3.5 text-[#cbd5e1]" />
                        </button>

                        <Link
                            href={qrRoutes.show({ student: student.id })}
                            class="flex items-center justify-between rounded-[5px] border border-[#e5e7eb] bg-[#f8fafc] px-3 py-2 text-left transition hover:border-[#714B67]/50 dark:border-neutral-800 dark:bg-neutral-800/60"
                        >
                            <div class="flex items-center gap-2.5">
                                <QrCode class="h-4 w-4 text-[#714B67]" />
                                <div>
                                    <p
                                        class="text-[11.5px] font-bold text-[#111827] dark:text-white"
                                    >
                                        Carnet QR
                                    </p>
                                    <p class="text-[10px] text-[#64748b]">
                                        Ver / emitir credencial
                                    </p>
                                </div>
                            </div>
                            <ChevronRight class="h-3.5 w-3.5 text-[#cbd5e1]" />
                        </Link>

                        <button
                            type="button"
                            onclick={() => (activeTab = 'history')}
                            class="flex cursor-pointer items-center justify-between rounded-[5px] border border-[#e5e7eb] bg-[#f8fafc] px-3 py-2 text-left transition hover:border-[#714B67]/50 dark:border-neutral-800 dark:bg-neutral-800/60"
                        >
                            <div class="flex items-center gap-2.5">
                                <CalendarCheck class="h-4 w-4 text-[#00A09D]" />
                                <div>
                                    <p
                                        class="text-[11.5px] font-bold text-[#111827] dark:text-white"
                                    >
                                        {(student.enrollments ?? []).length}
                                        Matrículas
                                    </p>
                                    <p class="text-[10px] text-[#64748b]">
                                        Historial académico
                                    </p>
                                </div>
                            </div>
                            <ChevronRight class="h-3.5 w-3.5 text-[#cbd5e1]" />
                        </button>

                        <button
                            type="button"
                            onclick={() => (activeTab = 'audit')}
                            class="flex cursor-pointer items-center justify-between rounded-[5px] border border-[#e5e7eb] bg-[#f8fafc] px-3 py-2 text-left transition hover:border-[#714B67]/50 dark:border-neutral-800 dark:bg-neutral-800/60"
                        >
                            <div class="flex items-center gap-2.5">
                                <History class="h-4 w-4 text-[#64748b]" />
                                <div>
                                    <p
                                        class="text-[11.5px] font-bold text-[#111827] dark:text-white"
                                    >
                                        {(student.status_logs ?? []).length}
                                        Eventos
                                    </p>
                                    <p class="text-[10px] text-[#64748b]">
                                        Auditoría de estados
                                    </p>
                                </div>
                            </div>
                            <ChevronRight class="h-3.5 w-3.5 text-[#cbd5e1]" />
                        </button>
                    </div>
                </div>

                <!-- Middle Strip: Género / Nivel / Grado & Sección / Turno -->
                <div
                    class="mt-5 grid grid-cols-1 gap-3 rounded-[6px] border border-[#e5e7eb] bg-[#f8fafc] p-3.5 sm:grid-cols-2 lg:grid-cols-4 dark:border-neutral-800 dark:bg-neutral-800/50"
                >
                    <div>
                        <p class="text-[11px] text-[#64748b]">Sexo / Género</p>
                        <p
                            class="mt-0.5 text-xs font-semibold text-[#111827] dark:text-white"
                        >
                            {student.gender === 'FEMALE'
                                ? 'Femenino'
                                : student.gender === 'MALE'
                                  ? 'Masculino'
                                  : student.gender || '—'}
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] text-[#64748b]">
                            Nivel Académico
                        </p>
                        <p
                            class="mt-0.5 text-xs font-semibold text-[#111827] dark:text-white"
                        >
                            {currentLevel
                                ? formatDisplayCase(currentLevel.name)
                                : 'Sin nivel'}
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] text-[#64748b]">
                            Grado &amp; Sección
                        </p>
                        <p
                            class="mt-0.5 text-xs font-semibold text-[#111827] dark:text-white"
                        >
                            {currentClass
                                ? `${currentClass.grade} · Sección "${currentClass.section}"`
                                : 'Sin aula asignada'}
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] text-[#64748b]">Turno</p>
                        <p
                            class="mt-0.5 text-xs font-semibold text-[#111827] dark:text-white"
                        >
                            {currentClass?.shift
                                ? formatDisplayCase(currentClass.shift.name)
                                : '—'}
                        </p>
                    </div>
                </div>

                <!-- 4-Tab Notebook Header -->
                <div
                    class="mt-5 flex items-center gap-1 overflow-x-auto rounded-t-[6px] border-b border-[#e2e6ef] bg-[#f1f5f9] px-1.5 pt-1.5 dark:border-neutral-800 dark:bg-neutral-800/70"
                >
                    <button
                        type="button"
                        onclick={() => (activeTab = 'general')}
                        class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-t-[5px] px-3.5 py-2 text-xs font-semibold transition {activeTab ===
                        'general'
                            ? '-mb-px border border-b-white border-[#e2e6ef] bg-white text-[#111827] dark:border-neutral-700 dark:border-b-neutral-900 dark:bg-neutral-900 dark:text-white'
                            : 'text-[#64748b] hover:text-[#111827]'}"
                    >
                        <IdCard class="h-3.5 w-3.5" />
                        <span>Datos Personales y Apoderado</span>
                    </button>

                    <button
                        type="button"
                        onclick={() => (activeTab = 'enrollment')}
                        class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-t-[5px] px-3.5 py-2 text-xs font-semibold transition {activeTab ===
                        'enrollment'
                            ? '-mb-px border border-b-white border-[#e2e6ef] bg-white text-[#111827] dark:border-neutral-700 dark:border-b-neutral-900 dark:bg-neutral-900 dark:text-white'
                            : 'text-[#64748b] hover:text-[#111827]'}"
                    >
                        <GraduationCap class="h-3.5 w-3.5" />
                        <span>Matrícula y Asignación de Aula</span>
                    </button>

                    <button
                        type="button"
                        onclick={() => (activeTab = 'history')}
                        class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-t-[5px] px-3.5 py-2 text-xs font-semibold transition {activeTab ===
                        'history'
                            ? '-mb-px border border-b-white border-[#e2e6ef] bg-white text-[#111827] dark:border-neutral-700 dark:border-b-neutral-900 dark:bg-neutral-900 dark:text-white'
                            : 'text-[#64748b] hover:text-[#111827]'}"
                    >
                        <FileCheck2 class="h-3.5 w-3.5" />
                        <span>Historial de Matrículas</span>
                    </button>

                    <button
                        type="button"
                        onclick={() => (activeTab = 'audit')}
                        class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-t-[5px] px-3.5 py-2 text-xs font-semibold transition {activeTab ===
                        'audit'
                            ? '-mb-px border border-b-white border-[#e2e6ef] bg-white text-[#111827] dark:border-neutral-700 dark:border-b-neutral-900 dark:bg-neutral-900 dark:text-white'
                            : 'text-[#64748b] hover:text-[#111827]'}"
                    >
                        <History class="h-3.5 w-3.5" />
                        <span>Auditoría de Estados</span>
                    </button>
                </div>

                <!-- TAB 1: Datos Personales y Apoderado -->
                {#if activeTab === 'general'}
                    <div class="grid grid-cols-1 gap-6 pt-5 lg:grid-cols-2">
                        <div class="space-y-3">
                            <h3
                                class="flex items-center gap-1.5 border-b border-[#eef0f5] pb-2 text-[11px] font-bold tracking-wide text-[#475569] uppercase"
                            >
                                <MapPin class="h-3.5 w-3.5 text-[#714B67]" />
                                <span>Contacto y Domicilio del Estudiante</span>
                            </h3>
                            <div class="space-y-2.5 text-xs">
                                <div
                                    class="rounded-[4px] bg-[#f8fafc] p-3 dark:bg-neutral-800/50"
                                >
                                    <p class="text-[10.5px] text-[#64748b]">
                                        Dirección Domiciliaria
                                    </p>
                                    <p
                                        class="mt-0.5 font-semibold text-[#111827] dark:text-white"
                                    >
                                        {student.address || 'No registrada'}
                                    </p>
                                </div>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div
                                        class="rounded-[4px] bg-[#f8fafc] p-3 dark:bg-neutral-800/50"
                                    >
                                        <p class="text-[10.5px] text-[#64748b]">
                                            Teléfono
                                        </p>
                                        <p
                                            class="mt-0.5 inline-flex items-center gap-1 font-semibold text-[#111827] dark:text-white"
                                        >
                                            <Phone class="h-3 w-3 text-[#00A09D]" />
                                            <span>{student.phone || '—'}</span>
                                        </p>
                                    </div>
                                    <div
                                        class="rounded-[4px] bg-[#f8fafc] p-3 dark:bg-neutral-800/50"
                                    >
                                        <p class="text-[10.5px] text-[#64748b]">
                                            Correo Electrónico
                                        </p>
                                        <p
                                            class="mt-0.5 inline-flex items-center gap-1 font-semibold text-[#111827] dark:text-white"
                                        >
                                            <Mail class="h-3 w-3 text-[#714B67]" />
                                            <span>{student.email || '—'}</span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <h3
                                class="flex items-center gap-1.5 border-b border-[#eef0f5] pb-2 text-[11px] font-bold tracking-wide text-[#475569] uppercase"
                            >
                                <Users class="h-3.5 w-3.5 text-[#00A09D]" />
                                <span>Apoderado / Tutor Legal</span>
                            </h3>
                            <div class="space-y-2.5 text-xs">
                                <div
                                    class="rounded-[4px] bg-[#f8fafc] p-3 dark:bg-neutral-800/50"
                                >
                                    <p class="text-[10.5px] text-[#64748b]">
                                        Nombre Completo y Parentesco
                                    </p>
                                    <p
                                        class="mt-0.5 font-semibold text-[#111827] dark:text-white"
                                    >
                                        {student.guardian_name ||
                                            'Sin apoderado registrado'}
                                        {#if student.guardian_relationship}
                                            <span
                                                class="ml-1 font-normal text-[#64748b]"
                                            >
                                                ({student.guardian_relationship})
                                            </span>
                                        {/if}
                                    </p>
                                </div>
                                <div class="grid grid-cols-3 gap-2.5">
                                    <div
                                        class="rounded-[4px] bg-[#f8fafc] p-3 dark:bg-neutral-800/50"
                                    >
                                        <p class="text-[10.5px] text-[#64748b]">
                                            DNI Apoderado
                                        </p>
                                        <p
                                            class="mt-0.5 font-mono font-semibold text-[#111827] dark:text-white"
                                        >
                                            {student.guardian_document_number ||
                                                '—'}
                                        </p>
                                    </div>
                                    <div
                                        class="rounded-[4px] bg-[#f8fafc] p-3 dark:bg-neutral-800/50"
                                    >
                                        <p class="text-[10.5px] text-[#64748b]">
                                            Teléfono
                                        </p>
                                        <p
                                            class="mt-0.5 font-semibold text-[#111827] dark:text-white"
                                        >
                                            {student.guardian_phone || '—'}
                                        </p>
                                    </div>
                                    <div
                                        class="rounded-[4px] bg-[#f8fafc] p-3 dark:bg-neutral-800/50"
                                    >
                                        <p class="text-[10.5px] text-[#64748b]">
                                            Correo
                                        </p>
                                        <p
                                            class="mt-0.5 truncate font-semibold text-[#111827] dark:text-white"
                                        >
                                            {student.guardian_email || '—'}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                {/if}

                <!-- TAB 2: Matrícula y Asignación de Aula -->
                {#if activeTab === 'enrollment'}
                    <div class="pt-5">
                        <StudentEnrollmentForm
                            {student}
                            {formData}
                            errors={enrollmentErrors}
                            isSubmitting={enrollmentSubmitting}
                            onSubmit={handleEnrollmentSubmit}
                        />
                    </div>
                {/if}

                <!-- TAB 3: Historial de Matrículas -->
                {#if activeTab === 'history'}
                    <div class="pt-5">
                        <div
                            class="overflow-x-auto rounded-[6px] border border-[#e5e7eb] dark:border-neutral-800"
                        >
                            <table
                                class="w-full min-w-[600px] border-collapse text-left text-xs"
                            >
                                <thead
                                    class="border-b border-[#e5e7eb] bg-[#f8fafc] text-[10.5px] font-bold text-[#4b5563] uppercase"
                                >
                                    <tr>
                                        <th class="px-3 py-2">Año Escolar</th>
                                        <th class="px-3 py-2">Nivel</th>
                                        <th class="px-3 py-2">Grado y Sección</th>
                                        <th class="px-3 py-2">Fecha Matrícula</th>
                                        <th class="px-3 py-2">Estado</th>
                                    </tr>
                                </thead>
                                <tbody
                                    class="divide-y divide-[#eef0f5] bg-white dark:divide-neutral-800 dark:bg-neutral-900"
                                >
                                    {#each student.enrollments ?? [] as enr (enr.id)}
                                        <tr>
                                            <td class="px-3 py-2 font-semibold">
                                                {enr.school_year?.name || '—'}
                                            </td>
                                            <td class="px-3 py-2">
                                                {enr.classroom?.educational_level
                                                    ?.name || '—'}
                                            </td>
                                            <td class="px-3 py-2">
                                                {enr.classroom
                                                    ? `${enr.classroom.grade} "${enr.classroom.section}"`
                                                    : '—'}
                                            </td>
                                            <td class="px-3 py-2 font-mono">
                                                {String(
                                                    enr.enrolled_at ?? '',
                                                ).slice(0, 10)}
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="rounded-full px-2 py-0.5 text-[10.5px] font-semibold {enr.status ===
                                                    'ACTIVE'
                                                        ? 'bg-[#d1f5f0] text-[#0f766e]'
                                                        : 'bg-slate-100 text-slate-600'}"
                                                >
                                                    {enr.status}
                                                </span>
                                            </td>
                                        </tr>
                                    {:else}
                                        <tr>
                                            <td
                                                colspan="5"
                                                class="px-4 py-8 text-center text-xs text-[#64748b]"
                                            >
                                                Sin historial de matrículas
                                                registrado.
                                            </td>
                                        </tr>
                                    {/each}
                                </tbody>
                            </table>
                        </div>
                    </div>
                {/if}

                <!-- TAB 4: Auditoría de Estados -->
                {#if activeTab === 'audit'}
                    <div class="space-y-2.5 pt-5">
                        {#each student.status_logs ?? [] as log (log.id)}
                            <div
                                class="flex items-start justify-between gap-3 rounded-[5px] border border-[#e5e7eb] bg-[#f8fafc] p-3 text-xs dark:border-neutral-800 dark:bg-neutral-800/50"
                            >
                                <div>
                                    <p class="font-semibold text-[#111827] dark:text-white">
                                        {log.previous_status} → {log.new_status}
                                    </p>
                                    <p class="mt-0.5 text-[#475569] dark:text-neutral-300">
                                        {log.reason}
                                    </p>
                                    <p class="mt-1 text-[10.5px] text-[#64748b]">
                                        Por: {log.changed_by?.name || 'Sistema'}
                                    </p>
                                </div>
                                <span
                                    class="shrink-0 font-mono text-[11px] text-[#64748b]"
                                >
                                    {String(log.created_at)
                                        .slice(0, 16)
                                        .replace('T', ' ')}
                                </span>
                            </div>
                        {:else}
                            <p class="py-8 text-center text-xs text-[#64748b]">
                                No se han registrado cambios de estado para este
                                estudiante.
                            </p>
                        {/each}
                    </div>
                {/if}
            </div>
        </div>
    </div>
</div>

<!-- Dialog: Auditable Status Change -->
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
                        Cambiar Estado del Estudiante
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
                        for="show_new_status"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Nuevo Estado
                    </label>
                    <select
                        id="show_new_status"
                        bind:value={newStatus}
                        class="mt-1 w-full border border-[#ced4da] bg-white px-2.5 py-1.5 text-xs text-[#212529] uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    >
                        <option value="ACTIVE">ACTIVE</option>
                        <option value="INACTIVE">INACTIVE</option>
                        <option value="WITHDRAWN">WITHDRAWN</option>
                    </select>
                </div>

                <div>
                    <label
                        for="show_status_reason"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Motivo del cambio (Obligatorio para auditoría)
                    </label>
                    <textarea
                        id="show_status_reason"
                        bind:value={statusReason}
                        rows="3"
                        placeholder="Indique el motivo del cambio..."
                        class="mt-1 w-full border border-[#ced4da] bg-white p-2.5 text-xs text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    ></textarea>
                </div>

                {#if statusError}
                    <div class="flex items-center gap-1.5 text-xs text-rose-600">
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
                        class="cursor-pointer bg-[#714B67] px-3.5 py-1.5 text-xs font-semibold text-white uppercase hover:bg-[#5d3d54] disabled:opacity-60"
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
