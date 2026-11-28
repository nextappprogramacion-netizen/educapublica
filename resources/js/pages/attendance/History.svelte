<script module lang="ts">
    import attendanceRoutes from '@/routes/attendance';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Control de Asistencia',
                href: attendanceRoutes.scan(),
            },
            {
                title: 'Historial y Auditoría',
                href: attendanceRoutes.history(),
            },
        ],
    };
</script>

<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import Ban from '@lucide/svelte/icons/ban';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import LogIn from '@lucide/svelte/icons/log-in';
    import LogOut from '@lucide/svelte/icons/log-out';
    import Search from '@lucide/svelte/icons/search';
    import ShieldAlert from '@lucide/svelte/icons/shield-alert';
    import User from '@lucide/svelte/icons/user';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import { toUrl } from '@/lib/utils';
    import type { PaginatedData } from '@/types';
    import type { AttendanceEventItem, AttendanceGate } from '@/types/attendance';

    let {
        events,
        gates = [],
        operators = [],
        classrooms = [],
        canVoid = false,
        filters = {},
    }: {
        events: PaginatedData<AttendanceEventItem>;
        gates: AttendanceGate[];
        operators?: Array<{ id: number; name: string }>;
        classrooms: Array<{ id: number; full_name?: string; name?: string }>;
        canVoid?: boolean;
        filters: Record<string, any>;
    } = $props();

    // Filter bindings
    let search = $state<string>(filters.search || '');
    let dateFrom = $state<string>(filters.date_from || '');
    let dateTo = $state<string>(filters.date_to || '');
    let eventType = $state<string>(filters.event_type || '');
    let gateId = $state<string>(filters.gate_id || '');
    let operatorId = $state<string>(filters.operator_id || '');
    let status = $state<string>(filters.status || '');
    let classroomId = $state<string>(filters.classroom_id || '');

    const hasActiveFilters = $derived(
        Boolean(
            search ||
                dateFrom ||
                dateTo ||
                eventType ||
                gateId ||
                operatorId ||
                status ||
                classroomId,
        ),
    );

    // Void Modal State
    let selectedEventForVoid = $state<AttendanceEventItem | null>(null);
    let voidReason = $state<string>('');
    let isSubmittingVoid = $state<boolean>(false);
    let voidError = $state<string | null>(null);

    // Detail Modal for Voided event
    let selectedVoidDetail = $state<AttendanceEventItem | null>(null);

    function applyFilters() {
        router.get(
            toUrl(attendanceRoutes.history()),
            {
                search: search || undefined,
                date_from: dateFrom || undefined,
                date_to: dateTo || undefined,
                event_type: eventType || undefined,
                gate_id: gateId || undefined,
                operator_id: operatorId || undefined,
                status: status || undefined,
                classroom_id: classroomId || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
            },
        );
    }

    function resetFilters() {
        search = '';
        dateFrom = '';
        dateTo = '';
        eventType = '';
        gateId = '';
        operatorId = '';
        status = '';
        classroomId = '';
        router.get(toUrl(attendanceRoutes.history()));
    }

    function openVoidModal(event: AttendanceEventItem) {
        selectedEventForVoid = event;
        voidReason = '';
        voidError = null;
    }

    function closeVoidModal() {
        selectedEventForVoid = null;
        voidReason = '';
        voidError = null;
    }

    function submitVoid() {
        if (!selectedEventForVoid) return;
        if (!voidReason.trim() || voidReason.trim().length < 5) {
            voidError =
                'Debe ingresar un motivo de anulación de al menos 5 caracteres.';
            return;
        }

        isSubmittingVoid = true;
        voidError = null;

        router.post(
            toUrl(
                attendanceRoutes.events.void({
                    event: selectedEventForVoid.id,
                }),
            ),
            { reason: voidReason.trim() },
            {
                preserveScroll: true,
                onSuccess: () => {
                    closeVoidModal();
                },
                onError: (errors) => {
                    voidError =
                        errors.reason ||
                        errors.error ||
                        'Ocurrió un error al anular el movimiento.';
                },
                onFinish: () => {
                    isSubmittingVoid = false;
                },
            },
        );
    }
</script>

<AppHead title="Historial y Auditoría de Asistencia" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f8f9fa] dark:bg-neutral-950"
>
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1
                    class="text-[17px] font-semibold tracking-tight text-[#212529] dark:text-white"
                >
                    Historial y Auditoría de Movimientos
                </h1>
                <p class="text-[12px] text-[#6c757d]">
                    Registro inmutable de ingresos y salidas con trazabilidad de operadores y anulaciones
                </p>
            </div>

            <div class="flex items-center gap-3">
                <span class="text-[12px] font-medium text-[#6c757d]">
                    {events.from || 0}-{events.to || 0} / {events.total}
                </span>
                <Link
                    href={toUrl(attendanceRoutes.scan())}
                    class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-3.5 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
                >
                    <LogIn class="size-3.5" />
                    <span>Ir al Terminal</span>
                </Link>
            </div>
        </div>
    </div>

    <!-- Inline Odoo Filter Bar -->
    <form
        onsubmit={(e) => {
            e.preventDefault();
            applyFilters();
        }}
        class="flex shrink-0 flex-wrap items-center gap-2 border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-2 dark:border-neutral-800 dark:bg-neutral-950/60"
    >
        <div class="relative min-w-[180px] flex-1 sm:max-w-xs">
            <Search
                class="pointer-events-none absolute left-2.5 top-1/2 size-3.5 -translate-y-1/2 text-[#6c757d]"
            />
            <input
                id="filter-search"
                type="text"
                bind:value={search}
                placeholder="Buscar alumno, código o DNI..."
                class="h-8 w-full border border-[#ced4da] bg-white pl-8 pr-3 text-[12px] text-[#212529] placeholder:text-[#6c757d] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
            />
        </div>

        <input
            id="filter-date-from"
            type="date"
            bind:value={dateFrom}
            aria-label="Desde"
            class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
        />

        <input
            id="filter-date-to"
            type="date"
            bind:value={dateTo}
            aria-label="Hasta"
            class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
        />

        <select
            id="filter-event-type"
            bind:value={eventType}
            onchange={applyFilters}
            class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
        >
            <option value="">Movimiento: Todos</option>
            <option value="ENTRY">Ingreso</option>
            <option value="EXIT">Salida</option>
        </select>

        <select
            id="filter-gate"
            bind:value={gateId}
            onchange={applyFilters}
            class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
        >
            <option value="">Puerta: Todas</option>
            {#each gates as gate (gate.id)}
                <option value={gate.id}>{gate.name}</option>
            {/each}
        </select>

        {#if operators.length > 0}
            <select
                id="filter-operator"
                bind:value={operatorId}
                onchange={applyFilters}
                class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
            >
                <option value="">Operador: Todos</option>
                {#each operators as op (op.id)}
                    <option value={op.id}>{op.name}</option>
                {/each}
            </select>
        {/if}

        <select
            id="filter-status"
            bind:value={status}
            onchange={applyFilters}
            class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
        >
            <option value="">Estado: Todos</option>
            <option value="valid">Válidos</option>
            <option value="voided">Anulados</option>
        </select>

        <select
            id="filter-classroom"
            bind:value={classroomId}
            onchange={applyFilters}
            class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
        >
            <option value="">Aula: Todas</option>
            {#each classrooms as classroom (classroom.id)}
                <option value={classroom.id}>
                    {classroom.full_name || classroom.name}
                </option>
            {/each}
        </select>

        <div class="flex items-center gap-1.5">
            <button
                type="submit"
                class="inline-flex h-8 items-center border border-[#00A09D] bg-[#00A09D] px-3 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
            >
                Filtrar
            </button>
            {#if hasActiveFilters}
                <button
                    type="button"
                    onclick={resetFilters}
                    class="inline-flex h-8 items-center gap-1 border border-[#ced4da] bg-white px-2.5 text-[12px] font-medium text-[#4c4c4c] hover:bg-[#f0f2f5] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    <X class="size-3.5" />
                    <span>Limpiar</span>
                </button>
            {/if}
        </div>
    </form>

    <!-- Scrollable Odoo List View Table -->
    <div class="min-h-0 flex-1 overflow-auto bg-white dark:bg-neutral-900">
        <table
            class="w-full border-collapse text-left text-[13px] text-[#212529] dark:text-neutral-200"
        >
            <thead
                class="sticky top-0 z-10 border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-950 dark:text-neutral-300"
            >
                <tr>
                    <th class="px-4 py-2.5">Fecha y Hora</th>
                    <th class="px-4 py-2.5">Alumno</th>
                    <th class="px-4 py-2.5">Movimiento</th>
                    <th class="px-4 py-2.5">Punto de Control</th>
                    <th class="px-4 py-2.5">Operador</th>
                    <th class="px-4 py-2.5">Estado</th>
                    <th class="px-4 py-2.5 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#eceef0] dark:divide-neutral-800">
                {#if events.data.length === 0}
                    <tr>
                        <td
                            colspan="7"
                            class="px-4 py-12 text-center text-[13px] text-[#6c757d]"
                        >
                            No se encontraron registros de asistencia con los filtros seleccionados.
                        </td>
                    </tr>
                {:else}
                    {#each events.data as item (item.id)}
                        <tr
                            class="transition-colors hover:bg-[#f0f2f5]/70 dark:hover:bg-neutral-800/60 {item.is_voided
                                ? 'bg-[#f8f9fa]/70 opacity-65 dark:bg-neutral-950/50'
                                : ''}"
                        >
                            <!-- Date & Time -->
                            <td class="whitespace-nowrap px-4 py-2.5">
                                <span
                                    class="font-mono text-[12px] font-medium text-[#212529] dark:text-white"
                                >
                                    {item.occurred_at_lima}
                                </span>
                            </td>

                            <!-- Student -->
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-2.5">
                                    <div
                                        class="size-8 shrink-0 overflow-hidden border border-[#dee2e6] bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800"
                                    >
                                        {#if item.student?.photo_url}
                                            <img
                                                src={item.student.photo_url}
                                                alt=""
                                                class="size-full object-cover"
                                            />
                                        {:else}
                                            <div
                                                class="flex size-full items-center justify-center text-[#6c757d]"
                                            >
                                                <User class="size-4" />
                                            </div>
                                        {/if}
                                    </div>
                                    <div>
                                        <div
                                            class="font-semibold text-[#212529] dark:text-white"
                                        >
                                            {item.student?.full_name}
                                        </div>
                                        <div class="text-[11px] text-[#6c757d]">
                                            Cód: {item.student?.code}{item
                                                .student?.classroom
                                                ? ` • ${item.student.classroom}`
                                                : ''}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Movement Type Badge -->
                            <td class="whitespace-nowrap px-4 py-2.5">
                                <div class="flex flex-col gap-1">
                                    <span
                                        class="inline-flex w-fit items-center gap-1 border px-2 py-0.5 text-[11px] font-bold uppercase {item.event_type ===
                                        'ENTRY'
                                            ? 'border-[#00A09D]/40 bg-[#e6f6f5] text-[#007a78] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300'
                                            : 'border-[#714B67]/40 bg-purple-50 text-[#714B67] dark:border-purple-800 dark:bg-purple-950/60 dark:text-purple-300'}"
                                    >
                                        {#if item.event_type === 'ENTRY'}
                                            <LogIn class="size-3" />
                                            Ingreso
                                        {:else}
                                            <LogOut class="size-3" />
                                            Salida
                                        {/if}
                                    </span>

                                    {#if item.schedule_status === 'TARDY'}
                                        <span
                                            class="inline-flex w-fit items-center border border-amber-300 bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold uppercase text-amber-800 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
                                        >
                                            Tardanza (+{item.minutes_late || 0}m)
                                        </span>
                                    {:else if item.schedule_status === 'EARLY_DEPARTURE'}
                                        <span
                                            class="inline-flex w-fit items-center border border-orange-300 bg-orange-50 px-1.5 py-0.5 text-[10px] font-bold uppercase text-orange-800 dark:border-orange-800 dark:bg-orange-950/60 dark:text-orange-300"
                                        >
                                            Salida Anticipada
                                        </span>
                                    {:else if item.schedule_status === 'EXTRAORDINARY'}
                                        <span
                                            class="inline-flex w-fit items-center border border-[#714B67]/40 bg-purple-50 px-1.5 py-0.5 text-[10px] font-bold uppercase text-[#714B67] dark:border-purple-800 dark:bg-purple-950/60 dark:text-purple-300"
                                        >
                                            Día No Lectivo
                                        </span>
                                    {/if}
                                </div>
                            </td>

                            <!-- Gate -->
                            <td
                                class="whitespace-nowrap px-4 py-2.5 text-[12px] text-[#4c4c4c] dark:text-neutral-300"
                            >
                                {item.gate?.name || '—'}
                            </td>

                            <!-- Operator -->
                            <td
                                class="whitespace-nowrap px-4 py-2.5 text-[12px] text-[#6c757d]"
                            >
                                {item.operator?.name || 'Sistema'}
                            </td>

                            <!-- Status Badge -->
                            <td class="whitespace-nowrap px-4 py-2.5">
                                {#if item.is_voided}
                                    <button
                                        type="button"
                                        onclick={() =>
                                            (selectedVoidDetail = item)}
                                        class="inline-flex items-center gap-1 border border-rose-300 bg-rose-50 px-2 py-0.5 text-[11px] font-bold uppercase text-rose-700 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300"
                                        title="Ver detalle de anulación"
                                    >
                                        <Ban class="size-3" />
                                        Anulado
                                    </button>
                                {:else}
                                    <span
                                        class="inline-flex items-center gap-1 border border-[#00A09D]/40 bg-[#e6f6f5] px-2 py-0.5 text-[11px] font-semibold uppercase text-[#007a78] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300"
                                    >
                                        <CheckCircle2 class="size-3" />
                                        Válido
                                    </span>
                                {/if}
                            </td>

                            <!-- Actions -->
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                {#if !item.is_voided}
                                    {#if canVoid}
                                        <button
                                            type="button"
                                            onclick={() => openVoidModal(item)}
                                            class="inline-flex items-center gap-1 border border-rose-300 bg-rose-50 px-2.5 py-1 text-[11px] font-semibold uppercase text-rose-700 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-400"
                                        >
                                            <ShieldAlert class="size-3" />
                                            Anular
                                        </button>
                                    {:else}
                                        <span class="text-[11px] text-[#adb5bd]">—</span>
                                    {/if}
                                {:else}
                                    <button
                                        type="button"
                                        onclick={() =>
                                            (selectedVoidDetail = item)}
                                        class="text-[12px] font-semibold text-[#00A09D] hover:text-[#008784] hover:underline"
                                    >
                                        Ver Auditoría
                                    </button>
                                {/if}
                            </td>
                        </tr>
                    {/each}
                {/if}
            </tbody>
        </table>
    </div>

    <!-- Anchored Odoo Pagination Footer -->
    {#if events.links && events.links.length > 3}
        <div
            class="flex shrink-0 items-center justify-between border-t border-[#dee2e6] bg-[#f8f9fa] px-4 py-2 dark:border-neutral-800 dark:bg-neutral-950"
        >
            <span class="text-[12px] text-[#6c757d]">
                Mostrando {events.from || 0} a {events.to || 0} de {events.total} registros
            </span>
            <div class="flex items-center gap-1">
                {#each events.links as link}
                    {#if link.url}
                        <button
                            type="button"
                            onclick={() =>
                                router.get(
                                    link.url!,
                                    {},
                                    { preserveState: true, preserveScroll: true },
                                )}
                            class="border px-2.5 py-1 text-[12px] font-medium transition-colors {link.active
                                ? 'border-[#00A09D] bg-[#00A09D] text-white'
                                : 'border-[#ced4da] bg-white text-[#4c4c4c] hover:bg-[#f0f2f5] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'}"
                        >
                            {@html link.label}
                        </button>
                    {:else}
                        <span class="px-2 py-1 text-[12px] text-[#adb5bd]">
                            {@html link.label}
                        </span>
                    {/if}
                {/each}
            </div>
        </div>
    {/if}
</div>

<!-- Modal: Anular Movimiento -->
{#if selectedEventForVoid}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div
            class="w-full max-w-md border border-[#ced4da] bg-white shadow-xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3.5 dark:border-neutral-800"
            >
                <div class="flex items-center gap-2">
                    <ShieldAlert class="size-4 text-rose-600" />
                    <h3 class="text-[15px] font-semibold text-rose-700 dark:text-rose-400">
                        Anular Movimiento de Asistencia
                    </h3>
                </div>
                <button
                    type="button"
                    onclick={closeVoidModal}
                    class="text-[#6c757d] hover:text-[#212529] dark:hover:text-white"
                >
                    <X class="size-4" />
                </button>
            </div>

            <div class="space-y-4 p-5">
                <p class="text-[12px] text-[#6c757d]">
                    Esta acción es irreversible y quedará registrada en auditoría.
                </p>

                <div
                    class="space-y-1 border border-[#dee2e6] bg-[#f8f9fa] p-3.5 text-[12px] dark:border-neutral-800 dark:bg-neutral-950"
                >
                    <p>
                        <strong class="text-[#4c4c4c] dark:text-neutral-300">Alumno:</strong>
                        {selectedEventForVoid.student?.full_name}
                    </p>
                    <p>
                        <strong class="text-[#4c4c4c] dark:text-neutral-300">Tipo:</strong>
                        {selectedEventForVoid.event_type === 'ENTRY'
                            ? 'Ingreso'
                            : 'Salida'}
                    </p>
                    <p>
                        <strong class="text-[#4c4c4c] dark:text-neutral-300">Hora registrada:</strong>
                        {selectedEventForVoid.occurred_at_lima}
                    </p>
                    <p>
                        <strong class="text-[#4c4c4c] dark:text-neutral-300">Punto de control:</strong>
                        {selectedEventForVoid.gate?.name}
                    </p>
                </div>

                {#if voidError}
                    <div
                        class="flex items-center gap-2 border border-rose-300 bg-rose-50 p-2.5 text-[12px] text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300"
                    >
                        <AlertCircle class="size-4 shrink-0" />
                        <span>{voidError}</span>
                    </div>
                {/if}

                <div>
                    <label
                        for="void-reason"
                        class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-[#6c757d]"
                    >
                        Motivo o Justificación <span class="text-rose-600">*</span>
                    </label>
                    <textarea
                        id="void-reason"
                        bind:value={voidReason}
                        rows="3"
                        placeholder="Ejemplo: Lectura errónea generada por el alumno equivocado..."
                        class="w-full border border-[#ced4da] bg-white p-2.5 text-[13px] text-[#212529] focus:border-rose-600 focus:outline-none dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                    ></textarea>
                    <span class="text-[11px] text-[#6c757d]">
                        Mínimo 5 caracteres. Requerido por normativa de auditoría.
                    </span>
                </div>
            </div>

            <div
                class="flex items-center justify-end gap-2 border-t border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-950"
            >
                <button
                    type="button"
                    onclick={closeVoidModal}
                    disabled={isSubmittingVoid}
                    class="h-8 border border-[#ced4da] bg-white px-3.5 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f0f2f5] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    onclick={submitVoid}
                    disabled={isSubmittingVoid || voidReason.trim().length < 5}
                    class="h-8 bg-rose-600 px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-rose-700 disabled:opacity-50"
                >
                    {isSubmittingVoid ? 'Anulando...' : 'Confirmar Anulación'}
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- Modal: Detalle de Anulación -->
{#if selectedVoidDetail}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div
            class="w-full max-w-md border border-[#ced4da] bg-white shadow-xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3.5 dark:border-neutral-800"
            >
                <div class="flex items-center gap-2">
                    <ShieldAlert class="size-4 text-amber-600" />
                    <h3 class="text-[15px] font-semibold text-[#212529] dark:text-white">
                        Auditoría de Anulación
                    </h3>
                </div>
                <button
                    type="button"
                    onclick={() => (selectedVoidDetail = null)}
                    class="text-[#6c757d] hover:text-[#212529] dark:hover:text-white"
                >
                    <X class="size-4" />
                </button>
            </div>

            <div class="space-y-3 p-5 text-[13px]">
                <div
                    class="space-y-2.5 border border-[#dee2e6] bg-[#f8f9fa] p-4 dark:border-neutral-800 dark:bg-neutral-950"
                >
                    <div>
                        <span class="text-[11px] font-bold uppercase text-[#6c757d]">
                            Alumno
                        </span>
                        <p class="font-semibold text-[#212529] dark:text-white">
                            {selectedVoidDetail.student?.full_name}
                        </p>
                    </div>
                    <div>
                        <span class="text-[11px] font-bold uppercase text-[#6c757d]">
                            Movimiento Original
                        </span>
                        <p class="text-[#212529] dark:text-neutral-200">
                            {selectedVoidDetail.event_type === 'ENTRY'
                                ? 'Ingreso'
                                : 'Salida'} a las {selectedVoidDetail.occurred_at_lima}
                        </p>
                    </div>
                    <div>
                        <span class="text-[11px] font-bold uppercase text-[#6c757d]">
                            Anulado por
                        </span>
                        <p class="text-[#212529] dark:text-neutral-200">
                            {selectedVoidDetail.adjustment?.creator_name ||
                                'Operador autorizado'}
                        </p>
                    </div>
                    <div>
                        <span class="text-[11px] font-bold uppercase text-[#6c757d]">
                            Fecha y Hora de Anulación
                        </span>
                        <p class="font-mono text-[12px] text-[#212529] dark:text-neutral-200">
                            {selectedVoidDetail.adjustment?.created_at_lima || '—'}
                        </p>
                    </div>
                    <div>
                        <span class="text-[11px] font-bold uppercase text-[#6c757d]">
                            Motivo Justificado
                        </span>
                        <p
                            class="mt-1 border border-[#dee2e6] bg-white p-2.5 text-[12px] text-[#212529] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200"
                        >
                            {selectedVoidDetail.adjustment?.reason}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="flex justify-end border-t border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-950"
            >
                <button
                    type="button"
                    onclick={() => (selectedVoidDetail = null)}
                    class="h-8 bg-[#00A09D] px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
                >
                    Cerrar
                </button>
            </div>
        </div>
    </div>
{/if}
