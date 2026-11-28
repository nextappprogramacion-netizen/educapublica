<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import Ban from '@lucide/svelte/icons/ban';
    import CalendarClock from '@lucide/svelte/icons/calendar-clock';
    import FileCheck2 from '@lucide/svelte/icons/file-check-2';
    import ShieldAlert from '@lucide/svelte/icons/shield-alert';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import StudentAvatar from '@/components/students/StudentAvatar.svelte';
    import AttendanceCorrectionDialog from '@/modules/attendance-register/components/AttendanceCorrectionDialog.svelte';
    import AttendanceStatusBadge from '@/modules/attendance-register/components/AttendanceStatusBadge.svelte';
    import AttendanceTimeline from '@/modules/attendance-register/components/AttendanceTimeline.svelte';
    import type { TimelineEventItem } from '@/modules/attendance-register/types/attendance-register.types';
    import attendanceRegister from '@/routes/attendance-register';

    let {
        date,
        is_school_day,
        non_school_reason,
        student,
        daySummary,
        timeline = [],
        incidents = [],
        justifications = [],
        gates = [],
        permissions,
    }: {
        date: string;
        is_school_day: boolean;
        non_school_reason: string | null;
        student: {
            id: number;
            code: string;
            full_name: string;
            photo_url: string | null;
            document_number: string | null;
            level_name: string;
            grade: string;
            section: string;
            classroom_name: string;
            shift_name: string;
            school_year_name: string;
            school_year_id: number | null;
        };
        daySummary: {
            first_entry: string | null;
            last_exit: string | null;
            attendance_status: string;
            attendance_status_label: string;
            presence_state: string;
            elapsed_minutes: number | null;
            observations: string;
        };
        timeline: TimelineEventItem[];
        incidents: Array<{
            id: number;
            type: string;
            type_label: string;
            status: string;
            status_label: string;
            description: string;
            resolution_notes: string | null;
            reporter_name: string;
            resolver_name: string | null;
            resolved_at_lima: string | null;
        }>;
        justifications: Array<{
            id: number;
            type: string;
            type_label: string;
            status: string;
            status_label: string;
            start_date: string;
            end_date: string;
            reason: string;
            description: string | null;
            has_document: boolean;
            document_name: string | null;
            registrar_name: string;
            reviewer_name: string | null;
            review_notes: string | null;
        }>;
        gates: Array<{ id: number; code: string; name: string; location?: string | null }>;
        permissions: {
            canCorrect: boolean;
            canViewHistory: boolean;
            canManageIncidents: boolean;
            canCreateJustification: boolean;
        };
    } = $props();

    const flash = $derived(
        page.props.flash as { success?: string; error?: string } | undefined,
    );

    let selectedDate = $state<string>(date);
    let correctionDialogOpen = $state(false);

    // Void modal state
    let voidTarget = $state<TimelineEventItem | null>(null);
    let voidReason = $state('');
    let voidSubmitting = $state(false);
    let voidError = $state<string | null>(null);

    function changeDate() {
        router.get(
            attendanceRegister.students.show.url({ student: student.id }),
            { date: selectedDate },
            { preserveScroll: true },
        );
    }

    function formatElapsed(minutes: number | null): string {
        if (minutes === null) return 'No calculable';
        const h = Math.floor(minutes / 60);
        const m = minutes % 60;
        return h > 0 ? `${h}h ${m}m` : `${m} min`;
    }

    function openVoidModal(ev: TimelineEventItem) {
        voidTarget = ev;
        voidReason = '';
        voidError = null;
    }

    function submitVoid() {
        if (!voidTarget) return;
        if (voidReason.trim().length < 5) {
            voidError = 'El motivo de anulación debe tener al menos 5 caracteres.';
            return;
        }
        voidSubmitting = true;
        voidError = null;

        router.post(
            attendanceRegister.events.void.url({ event: voidTarget.id }),
            { reason: voidReason.trim() },
            {
                preserveScroll: true,
                onSuccess: () => {
                    voidSubmitting = false;
                    voidTarget = null;
                },
                onError: (errors) => {
                    voidSubmitting = false;
                    voidError = errors.reason || 'No se pudo anular el evento.';
                },
            },
        );
    }
</script>

<AppHead title="Detalle de Asistencia — {student.full_name}" />

<div class="flex h-[calc(100dvh-3rem)] min-h-0 flex-col bg-[#f8f9fa] text-[#212529] dark:bg-neutral-950 dark:text-neutral-100">
    {#if flash?.success}
        <div class="border-b border-emerald-300 bg-emerald-50 px-4 py-2 text-[12px] font-medium text-emerald-800">
            {flash.success}
        </div>
    {/if}
    {#if flash?.error}
        <div class="border-b border-red-300 bg-red-50 px-4 py-2 text-[12px] font-medium text-red-800">
            {flash.error}
        </div>
    {/if}

    <!-- Control Bar -->
    <div class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <Link
                    href={attendanceRegister.daily.url({ query: { date } })}
                    class="inline-flex h-8 items-center gap-1 border border-[#ced4da] bg-white px-2.5 text-[12px] font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <ArrowLeft class="size-3.5" />
                    Registro Diario
                </Link>
                <h1 class="text-[15px] font-bold text-[#212529] dark:text-white">
                    Ficha Diaria de Asistencia
                </h1>
                {#if !is_school_day}
                    <span class="border border-amber-300 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 uppercase">
                        No Lectivo: {non_school_reason}
                    </span>
                {/if}
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input
                    type="date"
                    aria-label="Fecha del detalle"
                    bind:value={selectedDate}
                    onchange={changeDate}
                    class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
                />

                {#if permissions.canViewHistory}
                    <Link
                        href={attendanceRegister.students.history.url({ student: student.id })}
                        class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold text-[#714B67] hover:border-[#714B67] hover:bg-[#f6f1f5] dark:border-neutral-700 dark:bg-neutral-800 dark:text-purple-300"
                    >
                        <CalendarClock class="size-3.5" />
                        Historial Anual / Mensual
                    </Link>
                {/if}

                {#if permissions.canCorrect}
                    <button
                        type="button"
                        onclick={() => (correctionDialogOpen = true)}
                        class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-3 text-[12px] font-semibold text-white hover:bg-[#008885]"
                    >
                        <ShieldAlert class="size-3.5" />
                        Corrección Administrativa
                    </button>
                {/if}
            </div>
        </div>
    </div>

    <!-- Sheet Content -->
    <div class="min-h-0 flex-1 overflow-y-auto p-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        <div class="mx-auto max-w-6xl space-y-4">
            <!-- Student & Enrollment Card -->
            <div class="border border-[#dee2e6] bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                    <div class="flex items-center gap-3.5">
                        <StudentAvatar
                            src={student.photo_url}
                            name={student.full_name}
                            size="lg"
                        />
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-[18px] font-bold text-[#212529] dark:text-white">
                                    {student.full_name}
                                </h2>
                                <span class="border border-[#00A09D] bg-[#e6f6f5] px-2 py-0.5 font-mono text-[12px] font-bold text-[#007a78]">
                                    {student.code}
                                </span>
                            </div>
                            <p class="mt-0.5 text-[12px] text-[#6c757d]">
                                Doc: <strong>{student.document_number ?? '—'}</strong>
                                · Nivel: <strong>{student.level_name}</strong>
                                · Aula: <strong>{student.classroom_name}</strong>
                                · Turno: <strong>{student.shift_name}</strong>
                                · Año Escolar: <strong>{student.school_year_name}</strong>
                            </p>
                        </div>
                    </div>

                    <div class="shrink-0">
                        <AttendanceStatusBadge
                            status={daySummary.attendance_status}
                            label={daySummary.attendance_status_label}
                        />
                    </div>
                </div>

                <!-- Day Metrics Strip -->
                <div class="mt-4 grid grid-cols-2 gap-3 border-t border-[#eceef0] pt-3.5 sm:grid-cols-4 dark:border-neutral-800">
                    <div>
                        <span class="block text-[11px] font-bold text-[#6c757d] uppercase">Primer Ingreso</span>
                        <span class="font-mono text-[15px] font-bold text-emerald-700 dark:text-emerald-400">
                            {daySummary.first_entry ?? '—'}
                        </span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-bold text-[#6c757d] uppercase">Última Salida</span>
                        <span class="font-mono text-[15px] font-bold text-sky-700 dark:text-sky-400">
                            {daySummary.last_exit ?? '—'}
                        </span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-bold text-[#6c757d] uppercase">Permanencia Estimada</span>
                        <span class="font-mono text-[15px] font-bold text-[#212529] dark:text-white">
                            {formatElapsed(daySummary.elapsed_minutes)}
                        </span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-bold text-[#6c757d] uppercase">Observaciones del Día</span>
                        <span class="text-[12px] font-medium text-[#4c4c4c] dark:text-neutral-300">
                            {daySummary.observations || 'Sin observaciones'}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Timeline -->
            <div class="space-y-2">
                <h3 class="text-[13px] font-bold text-[#4c4c4c] uppercase dark:text-neutral-200">
                    Línea de Tiempo de Eventos ({date})
                </h3>
                <AttendanceTimeline
                    events={timeline}
                    canCorrect={permissions.canCorrect}
                    onVoidRequest={openVoidModal}
                />
            </div>

            <!-- Incidents & Justifications Row -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <!-- Related Incidents -->
                <div class="border border-[#dee2e6] bg-white dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-800/80">
                        <h3 class="text-[12px] font-bold text-[#4c4c4c] uppercase dark:text-neutral-200">
                            Incidencias del Día ({incidents.length})
                        </h3>
                        <Link
                            href={attendanceRegister.incidents.index.url({
                                query: { search: student.code },
                            })}
                            class="text-[11px] font-semibold text-[#00A09D] hover:underline"
                        >
                            Gestionar incidencias
                        </Link>
                    </div>
                    <div class="divide-y divide-[#eceef0] p-3 text-[12px] dark:divide-neutral-800">
                        {#each incidents as inc (inc.id)}
                            <div class="py-2 first:pt-0 last:pb-0">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#212529] dark:text-white">{inc.type_label}</span>
                                    <span class="border border-[#ced4da] bg-[#f8f9fa] px-1.5 py-0.5 text-[10px] font-bold uppercase">
                                        {inc.status_label}
                                    </span>
                                </div>
                                <p class="mt-1 text-[#4c4c4c] dark:text-neutral-300">{inc.description}</p>
                                {#if inc.resolution_notes}
                                    <p class="mt-1 text-[11px] text-[#6c757d]">
                                        Resolución: {inc.resolution_notes}
                                    </p>
                                {/if}
                            </div>
                        {:else}
                            <p class="py-4 text-center text-[#6c757d]">Sin incidencias asociadas en esta fecha.</p>
                        {/each}
                    </div>
                </div>

                <!-- Related Justifications -->
                <div class="border border-[#dee2e6] bg-white dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-800/80">
                        <h3 class="text-[12px] font-bold text-[#4c4c4c] uppercase dark:text-neutral-200">
                            Justificaciones Aplicables ({justifications.length})
                        </h3>
                        <Link
                            href={attendanceRegister.justifications.index.url({
                                query: { search: student.code },
                            })}
                            class="text-[11px] font-semibold text-[#714B67] hover:underline"
                        >
                            Gestionar justificaciones
                        </Link>
                    </div>
                    <div class="divide-y divide-[#eceef0] p-3 text-[12px] dark:divide-neutral-800">
                        {#each justifications as just (just.id)}
                            <div class="py-2 first:pt-0 last:pb-0">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#714B67]">{just.type_label}</span>
                                    <span class="border border-[#ced4da] bg-[#f8f9fa] px-1.5 py-0.5 text-[10px] font-bold uppercase">
                                        {just.status_label}
                                    </span>
                                </div>
                                <p class="mt-1 font-medium text-[#212529] dark:text-white">{just.reason}</p>
                                <p class="text-[11px] text-[#6c757d]">
                                    Vigencia: {just.start_date} al {just.end_date}
                                </p>
                                {#if just.has_document}
                                    <a
                                        href={attendanceRegister.justifications.document.url({
                                            justification: just.id,
                                        })}
                                        class="mt-1 inline-flex items-center gap-1 text-[11px] font-semibold text-[#00A09D] hover:underline"
                                    >
                                        <FileCheck2 class="size-3" />
                                        Descargar sustento ({just.document_name ?? 'archivo'})
                                    </a>
                                {/if}
                            </div>
                        {:else}
                            <p class="py-4 text-center text-[#6c757d]">Sin justificaciones registradas para esta fecha.</p>
                        {/each}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Administrative Correction Dialog -->
<AttendanceCorrectionDialog
    open={correctionDialogOpen}
    studentId={student.id}
    studentName={student.full_name}
    defaultDate={date}
    {gates}
    onClose={() => (correctionDialogOpen = false)}
/>

<!-- Void Event Confirmation Modal -->
{#if voidTarget}
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="void-event-title"
    >
        <div class="w-full max-w-md border border-[#dee2e6] bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-3 dark:border-neutral-800">
                <div class="flex items-center gap-2 text-red-700">
                    <Ban class="size-4" />
                    <h3 id="void-event-title" class="text-[14px] font-bold">
                        Anular Evento #{voidTarget.id} ({voidTarget.event_label} — {voidTarget.time_lima})
                    </h3>
                </div>
                <button
                    type="button"
                    onclick={() => (voidTarget = null)}
                    aria-label="Cerrar"
                    class="p-1 text-[#6c757d] hover:text-[#212529]"
                >
                    <X class="size-4" />
                </button>
            </div>
            <div class="space-y-3 p-4 text-[13px]">
                <p class="text-[12px] text-[#6c757d]">
                    El registro original no será eliminado; se creará un ajuste <strong>VOID</strong> auditable y se recalculará la secuencia diaria.
                </p>
                {#if voidError}
                    <div class="border border-red-300 bg-red-50 px-3 py-2 text-[12px] text-red-800">
                        {voidError}
                    </div>
                {/if}
                <div>
                    <label for="void-reason" class="mb-1 block text-[11px] font-bold text-[#4c4c4c] uppercase">
                        Motivo obligatorio de anulación
                    </label>
                    <textarea
                        id="void-reason"
                        rows="3"
                        bind:value={voidReason}
                        placeholder="Ej. Lectura duplicada accidental en puerta..."
                        class="w-full border border-[#ced4da] bg-white p-2.5 text-[13px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
                    ></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-[#dee2e6] bg-[#f8f9fa] px-4 py-2.5 dark:border-neutral-800">
                <button
                    type="button"
                    onclick={() => (voidTarget = null)}
                    class="h-8 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold text-[#4c4c4c]"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={voidSubmitting}
                    onclick={submitVoid}
                    class="h-8 bg-red-600 px-3.5 text-[12px] font-semibold text-white hover:bg-red-700 disabled:opacity-60"
                >
                    {voidSubmitting ? 'Anulando...' : 'Confirmar Anulación'}
                </button>
            </div>
        </div>
    </div>
{/if}
