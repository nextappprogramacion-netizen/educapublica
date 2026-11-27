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
    import { router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import Ban from '@lucide/svelte/icons/ban';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import DoorOpen from '@lucide/svelte/icons/door-open';
    import Filter from '@lucide/svelte/icons/filter';
    import LogIn from '@lucide/svelte/icons/log-in';
    import LogOut from '@lucide/svelte/icons/log-out';
    import RotateCcw from '@lucide/svelte/icons/rotate-ccw';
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
        classrooms = [],
        filters = {},
    }: {
        events: PaginatedData<AttendanceEventItem>;
        gates: AttendanceGate[];
        classrooms: Array<{ id: number; full_name?: string; name?: string }>;
        filters: Record<string, any>;
    } = $props();

    // Filter bindings
    let search = $state<string>(filters.search || '');
    let dateFrom = $state<string>(filters.date_from || '');
    let dateTo = $state<string>(filters.date_to || '');
    let eventType = $state<string>(filters.event_type || '');
    let gateId = $state<string>(filters.gate_id || '');
    let status = $state<string>(filters.status || '');
    let classroomId = $state<string>(filters.classroom_id || '');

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
                status: status || undefined,
                classroom_id: classroomId || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    }

    function resetFilters() {
        search = '';
        dateFrom = '';
        dateTo = '';
        eventType = '';
        gateId = '';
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
            voidError = 'Debe ingresar un motivo de anulación de al menos 5 caracteres.';
            return;
        }

        isSubmittingVoid = true;
        voidError = null;

        router.post(
            toUrl(attendanceRoutes.events.void({ event: selectedEventForVoid.id })),
            { reason: voidReason.trim() },
            {
                preserveScroll: true,
                onSuccess: () => {
                    closeVoidModal();
                },
                onError: (errors) => {
                    voidError = errors.reason || errors.error || 'Ocurrió un error al anular el movimiento.';
                },
                onFinish: () => {
                    isSubmittingVoid = false;
                },
            }
        );
    }
</script>

<AppHead title="Historial y Auditoría de Asistencia" />

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">
                Historial y Auditoría de Movimientos
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Registro inmutable de ingresos y salidas con trazabilidad de operadores y anulaciones.
            </p>
        </div>
        <a
            href={toUrl(attendanceRoutes.scan())}
            class="inline-flex items-center gap-1.5 rounded-lg bg-neutral-900 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-neutral-800 dark:bg-white dark:text-neutral-950 dark:hover:bg-neutral-100"
        >
            <LogIn class="h-4 w-4" />
            <span>Ir al Terminal de Escaneo</span>
        </a>
    </div>

    <!-- Filters Section -->
    <div class="rounded-xl border border-neutral-200 bg-white p-4 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <form
            onsubmit={(e) => {
                e.preventDefault();
                applyFilters();
            }}
            class="space-y-4"
        >
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7">
                <!-- Search -->
                <div class="xl:col-span-2">
                    <label for="filter-search" class="block text-[11px] font-bold text-neutral-500 uppercase dark:text-neutral-400">
                        Buscar Alumno
                    </label>
                    <div class="relative mt-1">
                        <Search class="pointer-events-none absolute inset-y-0 left-0 my-auto ml-2.5 h-4 w-4 text-neutral-400" />
                        <input
                            id="filter-search"
                            type="text"
                            bind:value={search}
                            placeholder="Nombre, código o DNI..."
                            class="w-full rounded-lg border border-neutral-200 bg-neutral-50 py-1.5 pl-8 pr-3 text-xs text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        />
                    </div>
                </div>

                <!-- Date From -->
                <div>
                    <label for="filter-date-from" class="block text-[11px] font-bold text-neutral-500 uppercase dark:text-neutral-400">
                        Desde
                    </label>
                    <input
                        id="filter-date-from"
                        type="date"
                        bind:value={dateFrom}
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-neutral-50 py-1.5 px-3 text-xs text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <!-- Date To -->
                <div>
                    <label for="filter-date-to" class="block text-[11px] font-bold text-neutral-500 uppercase dark:text-neutral-400">
                        Hasta
                    </label>
                    <input
                        id="filter-date-to"
                        type="date"
                        bind:value={dateTo}
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-neutral-50 py-1.5 px-3 text-xs text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <!-- Movement Type -->
                <div>
                    <label for="filter-event-type" class="block text-[11px] font-bold text-neutral-500 uppercase dark:text-neutral-400">
                        Movimiento
                    </label>
                    <select
                        id="filter-event-type"
                        bind:value={eventType}
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-neutral-50 py-1.5 px-2 text-xs text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    >
                        <option value="">Todos</option>
                        <option value="ENTRY">Ingreso</option>
                        <option value="EXIT">Salida</option>
                    </select>
                </div>

                <!-- Gate -->
                <div>
                    <label for="filter-gate" class="block text-[11px] font-bold text-neutral-500 uppercase dark:text-neutral-400">
                        Punto de Control
                    </label>
                    <select
                        id="filter-gate"
                        bind:value={gateId}
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-neutral-50 py-1.5 px-2 text-xs text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    >
                        <option value="">Todas las puertas</option>
                        {#each gates as gate}
                            <option value={gate.id}>{gate.name}</option>
                        {/each}
                    </select>
                </div>

                <!-- Status -->
                <div>
                    <label for="filter-status" class="block text-[11px] font-bold text-neutral-500 uppercase dark:text-neutral-400">
                        Estado
                    </label>
                    <select
                        id="filter-status"
                        bind:value={status}
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-neutral-50 py-1.5 px-2 text-xs text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    >
                        <option value="">Todos</option>
                        <option value="valid">Válidos</option>
                        <option value="voided">Anulados</option>
                    </select>
                </div>

                <!-- Classroom -->
                <div>
                    <label for="filter-classroom" class="block text-[11px] font-bold text-neutral-500 uppercase dark:text-neutral-400">
                        Aula / Grado
                    </label>
                    <select
                        id="filter-classroom"
                        bind:value={classroomId}
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-neutral-50 py-1.5 px-2 text-xs text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    >
                        <option value="">Todas las aulas</option>
                        {#each classrooms as classroom}
                            <option value={classroom.id}>{classroom.full_name || classroom.name}</option>
                        {/each}
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1 border-t border-neutral-100 dark:border-neutral-800">
                <button
                    type="button"
                    onclick={resetFilters}
                    class="inline-flex items-center gap-1 rounded-lg border border-neutral-200 px-3 py-1.5 text-xs font-semibold text-neutral-600 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800"
                >
                    <RotateCcw class="h-3.5 w-3.5" />
                    Limpiar
                </button>
                <button
                    type="submit"
                    class="inline-flex items-center gap-1 rounded-lg bg-neutral-900 px-4 py-1.5 text-xs font-bold text-white hover:bg-neutral-800 dark:bg-white dark:text-neutral-950 dark:hover:bg-neutral-100"
                >
                    <Filter class="h-3.5 w-3.5" />
                    Filtrar
                </button>
            </div>
        </form>
    </div>

    <!-- Events Table -->
    <div class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:border-neutral-800 dark:bg-neutral-800/50 dark:text-neutral-400">
                    <tr>
                        <th class="px-4 py-3">Fecha y Hora</th>
                        <th class="px-4 py-3">Alumno</th>
                        <th class="px-4 py-3">Movimiento</th>
                        <th class="px-4 py-3">Punto de Control</th>
                        <th class="px-4 py-3">Operador</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    {#if events.data.length === 0}
                        <tr>
                            <td colspan="7" class="py-12 text-center text-neutral-400">
                                No se encontraron registros de asistencia con los filtros seleccionados.
                            </td>
                        </tr>
                    {:else}
                        {#each events.data as item (item.id)}
                            <tr class="transition-colors hover:bg-neutral-50/50 dark:hover:bg-neutral-800/30 {item.is_voided ? 'opacity-65 bg-neutral-50/30 dark:bg-neutral-900/30' : ''}">
                                <!-- Date & Time -->
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="font-mono font-medium text-neutral-900 dark:text-white">
                                        {item.occurred_at_lima}
                                    </span>
                                </td>

                                <!-- Student -->
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        {#if item.student?.photo_url}
                                            <img src={item.student.photo_url} alt="" class="h-8 w-8 rounded-full object-cover shrink-0" />
                                        {:else}
                                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-neutral-100 text-neutral-500 dark:bg-neutral-800 shrink-0">
                                                <User class="h-4 w-4" />
                                            </div>
                                        {/if}
                                        <div>
                                            <div class="font-bold text-neutral-900 dark:text-white">
                                                {item.student?.full_name}
                                            </div>
                                            <div class="text-[11px] text-neutral-500 dark:text-neutral-400">
                                                Cód: {item.student?.code} {item.student?.classroom ? `• ${item.student.classroom}` : ''}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Movement Type Badge -->
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="flex flex-col gap-1">
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-bold w-fit {item.event_type === 'ENTRY'
                                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            : 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300'}">
                                            {#if item.event_type === 'ENTRY'}
                                                <LogIn class="h-3 w-3" />
                                                Ingreso
                                            {:else}
                                                <LogOut class="h-3 w-3" />
                                                Salida
                                            {/if}
                                        </span>

                                        {#if item.schedule_status === 'TARDY'}
                                            <span class="inline-flex items-center gap-0.5 rounded-md bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 w-fit">
                                                Tardanza (+{item.minutes_late || 0}m)
                                            </span>
                                        {:else if item.schedule_status === 'EARLY_DEPARTURE'}
                                            <span class="inline-flex items-center gap-0.5 rounded-md bg-orange-100 px-1.5 py-0.5 text-[10px] font-bold text-orange-800 dark:bg-orange-950/60 dark:text-orange-300 w-fit">
                                                Salida Anticipada
                                            </span>
                                        {:else if item.schedule_status === 'EXTRAORDINARY'}
                                            <span class="inline-flex items-center gap-0.5 rounded-md bg-purple-100 px-1.5 py-0.5 text-[10px] font-bold text-purple-800 dark:bg-purple-950/60 dark:text-purple-300 w-fit">
                                                Día No Lectivo
                                            </span>
                                        {/if}
                                    </div>
                                </td>

                                <!-- Gate -->
                                <td class="px-4 py-3.5 whitespace-nowrap text-neutral-700 dark:text-neutral-300">
                                    {item.gate?.name || '—'}
                                </td>

                                <!-- Operator -->
                                <td class="px-4 py-3.5 whitespace-nowrap text-neutral-600 dark:text-neutral-400">
                                    {item.operator?.name || 'Sistema'}
                                </td>

                                <!-- Status Badge -->
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    {#if item.is_voided}
                                        <button
                                            type="button"
                                            onclick={() => selectedVoidDetail = item}
                                            class="inline-flex items-center gap-1 rounded-md bg-rose-100 px-2 py-0.5 text-[11px] font-bold text-rose-700 hover:bg-rose-200 dark:bg-rose-950/60 dark:text-rose-400"
                                            title="Ver detalle de anulación"
                                        >
                                            <Ban class="h-3 w-3" />
                                            ANULADO
                                        </button>
                                    {:else}
                                        <span class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
                                            <CheckCircle2 class="h-3 w-3" />
                                            VÁLIDO
                                        </span>
                                    {/if}
                                </td>

                                <!-- Actions -->
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    {#if !item.is_voided}
                                        <button
                                            type="button"
                                            onclick={() => openVoidModal(item)}
                                            class="inline-flex items-center gap-1 rounded-md border border-rose-200 px-2.5 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400 dark:hover:bg-rose-950/40"
                                        >
                                            <ShieldAlert class="h-3 w-3" />
                                            Anular
                                        </button>
                                    {:else}
                                        <button
                                            type="button"
                                            onclick={() => selectedVoidDetail = item}
                                            class="text-[11px] text-neutral-400 hover:text-neutral-600 underline"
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

        <!-- Pagination -->
        {#if events.links && events.links.length > 3}
            <div class="flex items-center justify-between border-t border-neutral-200 px-4 py-3 dark:border-neutral-800">
                <span class="text-xs text-neutral-500">
                    Mostrando {events.from || 0} a {events.to || 0} de {events.total} registros
                </span>
                <div class="flex items-center gap-1">
                    {#each events.links as link}
                        {#if link.url}
                            <button
                                type="button"
                                onclick={() => router.get(link.url, {}, { preserveState: true, preserveScroll: true })}
                                class="rounded px-2.5 py-1 text-xs font-medium {link.active
                                    ? 'bg-neutral-900 text-white dark:bg-white dark:text-neutral-950'
                                    : 'text-neutral-600 hover:bg-neutral-100 dark:text-neutral-400 dark:hover:bg-neutral-800'}"
                            >
                                {@html link.label}
                            </button>
                        {:else}
                            <span class="rounded px-2.5 py-1 text-xs text-neutral-400">
                                {@html link.label}
                            </span>
                        {/if}
                    {/each}
                </div>
            </div>
        {/if}
    </div>
</div>

<!-- Modal: Anular Movimiento -->
{#if selectedEventForVoid}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="relative w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-2xl dark:border-neutral-800 dark:bg-neutral-900">
            <button
                type="button"
                onclick={closeVoidModal}
                class="absolute top-4 right-4 text-neutral-400 hover:text-neutral-600 dark:hover:text-neutral-200"
            >
                <X class="h-5 w-5" />
            </button>

            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-100 text-rose-600 dark:bg-rose-950 dark:text-rose-400">
                    <ShieldAlert class="h-5 w-5" />
                </div>
                <div>
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white">
                        Anular Movimiento de Asistencia
                    </h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Esta acción es irreversible y quedará registrada en auditoría.
                    </p>
                </div>
            </div>

            <!-- Details of event being voided -->
            <div class="mt-4 rounded-lg bg-neutral-50 p-3 text-xs dark:bg-neutral-800/60">
                <p><strong>Alumno:</strong> {selectedEventForVoid.student?.full_name}</p>
                <p><strong>Tipo:</strong> {selectedEventForVoid.event_type === 'ENTRY' ? 'Ingreso' : 'Salida'}</p>
                <p><strong>Hora registrada:</strong> {selectedEventForVoid.occurred_at_lima}</p>
                <p><strong>Punto de control:</strong> {selectedEventForVoid.gate?.name}</p>
            </div>

            {#if voidError}
                <div class="mt-3 flex items-center gap-2 rounded-lg bg-rose-50 p-2.5 text-xs text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                    <AlertCircle class="h-4 w-4 shrink-0" />
                    <span>{voidError}</span>
                </div>
            {/if}

            <div class="mt-4">
                <label for="void-reason" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                    Motivo o Justificación de la Anulación <span class="text-rose-500">*</span>
                </label>
                <textarea
                    id="void-reason"
                    bind:value={voidReason}
                    rows="3"
                    placeholder="Ejemplo: Lectura errónea generada por el alumno equivocado..."
                    class="mt-1 w-full rounded-lg border border-neutral-200 bg-white p-2.5 text-xs text-neutral-900 focus:border-rose-500 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                ></textarea>
                <span class="text-[10px] text-neutral-400">Mínimo 5 caracteres. Requerido por normativa de auditoría.</span>
            </div>

            <div class="mt-5 flex items-center justify-end gap-2">
                <button
                    type="button"
                    onclick={closeVoidModal}
                    disabled={isSubmittingVoid}
                    class="rounded-lg border border-neutral-200 px-3 py-2 text-xs font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    onclick={submitVoid}
                    disabled={isSubmittingVoid || voidReason.trim().length < 5}
                    class="rounded-lg bg-rose-600 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-rose-700 disabled:opacity-50"
                >
                    {#if isSubmittingVoid}
                        Anulando...
                    {:else}
                        Confirmar Anulación
                    {/if}
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- Modal: Detalle de Anulación -->
{#if selectedVoidDetail}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="relative w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-2xl dark:border-neutral-800 dark:bg-neutral-900">
            <button
                type="button"
                onclick={() => selectedVoidDetail = null}
                class="absolute top-4 right-4 text-neutral-400 hover:text-neutral-600 dark:hover:text-neutral-200"
            >
                <X class="h-5 w-5" />
            </button>

            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-600 dark:bg-amber-950 dark:text-amber-400">
                    <ShieldAlert class="h-5 w-5" />
                </div>
                <div>
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white">
                        Auditoría de Anulación
                    </h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Registro de la corrección administrativa aplicada.
                    </p>
                </div>
            </div>

            <div class="mt-4 space-y-3 rounded-lg bg-neutral-50 p-4 text-xs dark:bg-neutral-800/60">
                <div>
                    <span class="text-neutral-400">Alumno:</span>
                    <p class="font-bold text-neutral-900 dark:text-white">{selectedVoidDetail.student?.full_name}</p>
                </div>
                <div>
                    <span class="text-neutral-400">Movimiento Original:</span>
                    <p class="font-medium text-neutral-800 dark:text-neutral-200">
                        {selectedVoidDetail.event_type === 'ENTRY' ? 'Ingreso' : 'Salida'} a las {selectedVoidDetail.occurred_at_lima}
                    </p>
                </div>
                <div>
                    <span class="text-neutral-400">Anulado por:</span>
                    <p class="font-medium text-neutral-800 dark:text-neutral-200">
                        {selectedVoidDetail.adjustment?.creator_name || 'Operador autorizado'}
                    </p>
                </div>
                <div>
                    <span class="text-neutral-400">Fecha y Hora de Anulación:</span>
                    <p class="font-medium text-neutral-800 dark:text-neutral-200">
                        {selectedVoidDetail.adjustment?.created_at_lima || '—'}
                    </p>
                </div>
                <div>
                    <span class="text-neutral-400">Motivo Justificado:</span>
                    <p class="mt-1 rounded border border-neutral-200 bg-white p-2.5 text-xs text-neutral-800 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200">
                        {selectedVoidDetail.adjustment?.reason}
                    </p>
                </div>
            </div>

            <div class="mt-5 flex justify-end">
                <button
                    type="button"
                    onclick={() => selectedVoidDetail = null}
                    class="rounded-lg bg-neutral-900 px-4 py-2 text-xs font-bold text-white hover:bg-neutral-800 dark:bg-white dark:text-neutral-950"
                >
                    Cerrar
                </button>
            </div>
        </div>
    </div>
{/if}
