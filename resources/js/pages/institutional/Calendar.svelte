<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión Institucional',
                href: institutionalRoutes.dashboard(),
            },
            {
                title: 'Calendario Escolar y Feriados',
                href: institutionalRoutes.calendar.index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router, useForm } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Filter from '@lucide/svelte/icons/filter';
    import Plus from '@lucide/svelte/icons/plus';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import { formatLocalDate, toUrl } from '@/lib/utils';
    import type { CalendarEventType, HolidayScope, SchoolCalendar, SchoolCalendarEvent, SchoolYear } from '@/types/institutional';

    let {
        schoolYears = [],
        selectedYearId,
        calendar,
        month,
        year,
        allEvents = [],
        monthEvents = [],
        eventTypes = [],
        scopes = [],
        filters = {},
    }: {
        schoolYears: SchoolYear[];
        selectedYearId: number;
        calendar?: SchoolCalendar | null;
        month: number;
        year: number;
        allEvents: SchoolCalendarEvent[];
        monthEvents: SchoolCalendarEvent[];
        eventTypes: Array<{ value: string; label: string; color: string; default_affects_attendance: boolean }>;
        scopes: Array<{ value: string; label: string }>;
        filters: Record<string, any>;
    } = $props();

    // Active view tab: 'grid' | 'list'
    let viewMode = $state<'grid' | 'list'>('grid');

    // Create / Edit Modal State
    let showEventModal = $state<boolean>(false);
    let editingEvent = $state<SchoolCalendarEvent | null>(null);

    const eventForm = useForm(() => ({
        school_calendar_id: calendar?.id ?? 0,
        title: '',
        description: '',
        event_type: 'HOLIDAY' as CalendarEventType,
        scope: 'NATIONAL' as HolidayScope,
        start_date: '',
        end_date: '',
        is_all_day: true,
        start_time: '',
        end_time: '',
        affects_attendance: true,
    }));

    const monthNames = [
        'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre'
    ];

    // Compute calendar grid days
    const daysInMonth = $derived(new Date(year, month, 0).getDate());
    // Get day of week for 1st day of month (0: Sun, 1: Mon, ... 6: Sat)
    // Convert to Monday = 0, Sunday = 6
    const firstDayIndex = $derived((new Date(year, month - 1, 1).getDay() + 6) % 7);

    function navigateMonth(delta: number) {
        let newMonth = month + delta;
        let newYear = year;
        if (newMonth < 1) {
            newMonth = 12;
            newYear--;
        } else if (newMonth > 12) {
            newMonth = 1;
            newYear++;
        }

        router.get(toUrl(institutionalRoutes.calendar.index()), {
            school_year_id: selectedYearId,
            month: newMonth,
            year: newYear,
            event_type: filters.event_type || undefined,
            scope: filters.scope || undefined,
        }, { preserveState: true });
    }

    function openCreateEvent(defaultDate?: string) {
        if (!calendar) {
            alert('Debe tener un calendario activo para el año escolar seleccionado.');
            return;
        }

        editingEvent = null;
        eventForm.school_calendar_id = calendar.id;
        eventForm.title = '';
        eventForm.description = '';
        eventForm.event_type = 'HOLIDAY';
        eventForm.scope = 'NATIONAL';
        eventForm.start_date = defaultDate || new Date().toISOString().substring(0, 10);
        eventForm.end_date = defaultDate || new Date().toISOString().substring(0, 10);
        eventForm.is_all_day = true;
        eventForm.affects_attendance = true;
        showEventModal = true;
    }

    function openEditEvent(ev: SchoolCalendarEvent) {
        editingEvent = ev;
        eventForm.school_calendar_id = ev.school_calendar_id;
        eventForm.title = ev.title;
        eventForm.description = ev.description || '';
        eventForm.event_type = ev.event_type;
        eventForm.scope = ev.scope;
        eventForm.start_date = ev.start_date;
        eventForm.end_date = ev.end_date;
        eventForm.is_all_day = ev.is_all_day;
        eventForm.start_time = ev.start_time ? ev.start_time.substring(0, 5) : '';
        eventForm.end_time = ev.end_time ? ev.end_time.substring(0, 5) : '';
        eventForm.affects_attendance = ev.affects_attendance;
        showEventModal = true;
    }

    function handleSaveEvent(e: Event) {
        e.preventDefault();
        if (editingEvent) {
            eventForm.put(toUrl(institutionalRoutes.calendar.events.update({ event: editingEvent.id })), {
                preserveScroll: true,
                onSuccess: () => {
                    showEventModal = false;
                },
            });
        } else {
            eventForm.post(toUrl(institutionalRoutes.calendar.events.store()), {
                preserveScroll: true,
                onSuccess: () => {
                    showEventModal = false;
                    eventForm.reset();
                },
            });
        }
    }

    function handleDeleteEvent(ev: SchoolCalendarEvent) {
        if (!confirm(`¿Eliminar el evento "${ev.title}" del calendario?`)) return;

        router.delete(toUrl(institutionalRoutes.calendar.events.destroy({ event: ev.id })), {
            preserveScroll: true,
        });
    }

    function getEventsForDay(dayNumber: number): SchoolCalendarEvent[] {
        const dateStr = `${year}-${String(month).padStart(2, '0')}-${String(dayNumber).padStart(2, '0')}`;
        return monthEvents.filter(e => e.start_date <= dateStr && e.end_date >= dateStr);
    }
</script>

<AppHead title="Calendario Escolar y Feriados - Gestión Institucional" />

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">
                Calendario Escolar y Feriados
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Planificación académica oficial, feriados nacionales, vacaciones y suspensiones de actividades.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <!-- Year Selector -->
            <select
                value={selectedYearId}
                onchange={(e) => {
                    router.get(toUrl(institutionalRoutes.calendar.index()), {
                        school_year_id: (e.target as HTMLSelectElement).value,
                    });
                }}
                class="rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs font-bold text-neutral-900 shadow-2xs dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
            >
                {#each schoolYears as sy}
                    <option value={sy.id}>Año Escolar {sy.name} {sy.is_current ? '(Vigente)' : ''}</option>
                {/each}
            </select>

            <button
                type="button"
                onclick={() => openCreateEvent()}
                class="inline-flex items-center gap-1.5 rounded-xl bg-neutral-900 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-neutral-800 dark:bg-white dark:text-neutral-950"
            >
                <Plus class="h-4 w-4" />
                <span>Nuevo Evento / Feriado</span>
            </button>
        </div>
    </div>

    <!-- Calendar Month Navigation & View Mode Header -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 rounded-xl border border-neutral-200 bg-white p-4 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex items-center gap-3">
            <button
                type="button"
                onclick={() => navigateMonth(-1)}
                class="flex h-8 w-8 items-center justify-center rounded-lg border border-neutral-200 text-neutral-600 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300"
            >
                <ChevronLeft class="h-4 w-4" />
            </button>

            <h2 class="text-base font-black text-neutral-900 dark:text-white min-w-[180px] text-center">
                {monthNames[month - 1]} {year}
            </h2>

            <button
                type="button"
                onclick={() => navigateMonth(1)}
                class="flex h-8 w-8 items-center justify-center rounded-lg border border-neutral-200 text-neutral-600 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300"
            >
                <ChevronRight class="h-4 w-4" />
            </button>

            <button
                type="button"
                onclick={() => {
                    const now = new Date();
                    router.get(toUrl(institutionalRoutes.calendar.index()), {
                        school_year_id: selectedYearId,
                        month: now.getMonth() + 1,
                        year: now.getFullYear(),
                    });
                }}
                class="rounded-lg border border-neutral-200 px-2.5 py-1 text-xs font-medium text-neutral-600 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300"
            >
                Hoy
            </button>
        </div>

        <div class="flex items-center gap-2">
            <!-- Mode Toggle -->
            <div class="flex rounded-lg border border-neutral-200 p-0.5 dark:border-neutral-700">
                <button
                    type="button"
                    onclick={() => viewMode = 'grid'}
                    class="rounded-md px-3 py-1 text-xs font-bold transition-all {viewMode === 'grid'
                        ? 'bg-neutral-900 text-white dark:bg-white dark:text-neutral-950'
                        : 'text-neutral-600 hover:text-neutral-900 dark:text-neutral-400'}"
                >
                    Vista Mensual
                </button>
                <button
                    type="button"
                    onclick={() => viewMode = 'list'}
                    class="rounded-md px-3 py-1 text-xs font-bold transition-all {viewMode === 'list'
                        ? 'bg-neutral-900 text-white dark:bg-white dark:text-neutral-950'
                        : 'text-neutral-600 hover:text-neutral-900 dark:text-neutral-400'}"
                >
                    Listado del Año ({allEvents.length})
                </button>
            </div>
        </div>
    </div>

    {#if viewMode === 'grid'}
        <!-- Visual Monthly Grid -->
        <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <!-- Day Headers (Lunes a Domingo) -->
            <div class="grid grid-cols-7 border-b border-neutral-200 bg-neutral-50 text-center text-[11px] font-bold text-neutral-600 uppercase tracking-wider dark:border-neutral-800 dark:bg-neutral-800/60 dark:text-neutral-300">
                <div class="py-2.5">Lun</div>
                <div class="py-2.5">Mar</div>
                <div class="py-2.5">Mié</div>
                <div class="py-2.5">Jue</div>
                <div class="py-2.5">Vie</div>
                <div class="py-2.5 text-rose-600 dark:text-rose-400">Sáb</div>
                <div class="py-2.5 text-rose-600 dark:text-rose-400">Dom</div>
            </div>

            <!-- Month Days Grid -->
            <div class="grid grid-cols-7 auto-rows-fr divide-x divide-y divide-neutral-100 dark:divide-neutral-800">
                <!-- Blank offset days -->
                {#each Array(firstDayIndex) as _}
                    <div class="min-h-[105px] bg-neutral-50/40 p-2 dark:bg-neutral-950/20"></div>
                {/each}

                <!-- Days in Month -->
                {#each Array(daysInMonth) as _, i}
                    {@const dayNum = i + 1}
                    {@const dayEvents = getEventsForDay(dayNum)}
                    {@const isToday = new Date().toISOString().substring(0, 10) === `${year}-${String(month).padStart(2, '0')}-${String(dayNum).padStart(2, '0')}`}

                    <div
                        class="min-h-[105px] p-2 transition-colors hover:bg-neutral-50/60 dark:hover:bg-neutral-800/20 {isToday ? 'bg-blue-50/30 dark:bg-blue-950/20' : ''}"
                    >
                        <div class="flex items-center justify-between mb-1">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold {isToday ? 'bg-blue-600 text-white' : 'text-neutral-700 dark:text-neutral-300'}">
                                {dayNum}
                            </span>
                            <button
                                type="button"
                                onclick={() => openCreateEvent(`${year}-${String(month).padStart(2, '0')}-${String(dayNum).padStart(2, '0')}`)}
                                class="text-neutral-300 hover:text-neutral-700 dark:hover:text-white"
                                title="Añadir evento en este día"
                            >
                                <Plus class="h-3 w-3" />
                            </button>
                        </div>

                        <!-- Events pills -->
                        <div class="space-y-1">
                            {#each dayEvents as ev (ev.id)}
                                <button
                                    type="button"
                                    onclick={() => openEditEvent(ev)}
                                    class="w-full text-left truncate rounded px-1.5 py-0.5 text-[10px] font-bold tracking-tight shadow-2xs transition-transform hover:scale-[1.02] {ev.event_type === 'HOLIDAY'
                                        ? 'bg-rose-100 text-rose-900 border border-rose-200 dark:bg-rose-950 dark:text-rose-200 dark:border-rose-900'
                                        : ev.event_type === 'VACATION'
                                        ? 'bg-sky-100 text-sky-900 border border-sky-200 dark:bg-sky-950 dark:text-sky-200'
                                        : 'bg-emerald-100 text-emerald-900 border border-emerald-200 dark:bg-emerald-950 dark:text-emerald-200'}"
                                    title="{ev.title} ({ev.event_type}) - {ev.affects_attendance ? 'Suspende asistencia' : 'Actividad lectiva'}"
                                >
                                    {ev.title}
                                </button>
                            {/each}
                        </div>
                    </div>
                {/each}
            </div>
        </div>
    {:else}
        <!-- All Events List Table -->
        <div class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:border-neutral-800 dark:bg-neutral-800/50 dark:text-neutral-400">
                    <tr>
                        <th class="px-4 py-3">Fecha(s)</th>
                        <th class="px-4 py-3">Evento / Feriado</th>
                        <th class="px-4 py-3">Tipo</th>
                        <th class="px-4 py-3">Ámbito</th>
                        <th class="px-4 py-3">Efecto en Asistencia</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    {#if allEvents.length === 0}
                        <tr>
                            <td colspan="6" class="py-12 text-center text-neutral-400">
                                No hay eventos registrados en este calendario escolar.
                            </td>
                        </tr>
                    {:else}
                        {#each allEvents as ev (ev.id)}
                            <tr class="transition-colors hover:bg-neutral-50/50 dark:hover:bg-neutral-800/30">
                                <td class="px-4 py-3.5 whitespace-nowrap font-medium text-neutral-900 dark:text-white">
                                    {formatLocalDate(ev.start_date)}{ev.end_date !== ev.start_date ? ` al ${formatLocalDate(ev.end_date)}` : ''}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-neutral-900 dark:text-white">{ev.title}</div>
                                    {#if ev.description}
                                        <div class="text-[11px] text-neutral-500">{ev.description}</div>
                                    {/if}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {ev.event_type === 'HOLIDAY' ? 'bg-rose-100 text-rose-800' : 'bg-neutral-100 text-neutral-700'}">
                                        {ev.event_type}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">{ev.scope}</td>
                                <td class="px-4 py-3.5">
                                    {#if ev.affects_attendance}
                                        <span class="rounded bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-700">
                                            Suspende clases/asistencia
                                        </span>
                                    {:else}
                                        <span class="text-neutral-400">No afecta</span>
                                    {/if}
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        <button
                                            type="button"
                                            onclick={() => openEditEvent(ev)}
                                            class="text-xs font-bold text-neutral-700 hover:text-neutral-900 dark:text-neutral-300"
                                        >
                                            Editar
                                        </button>
                                        <button
                                            type="button"
                                            onclick={() => handleDeleteEvent(ev)}
                                            class="text-neutral-400 hover:text-rose-600"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        {/each}
                    {/if}
                </tbody>
            </table>
        </div>
    {/if}
</div>

<!-- Modal: Evento / Feriado -->
{#if showEventModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="relative w-full max-w-lg rounded-2xl border border-neutral-200 bg-white p-6 shadow-2xl dark:border-neutral-800 dark:bg-neutral-900">
            <button type="button" onclick={() => showEventModal = false} class="absolute top-4 right-4 text-neutral-400 hover:text-neutral-600">
                <X class="h-5 w-5" />
            </button>

            <h3 class="text-base font-bold text-neutral-900 dark:text-white">
                {editingEvent ? 'Editar Evento de Calendario' : 'Registrar Evento / Feriado'}
            </h3>

            <form onsubmit={handleSaveEvent} class="mt-4 space-y-4">
                <div>
                    <label for="event-title" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Título o Nombre del Evento <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="event-title"
                        type="text"
                        bind:value={eventForm.title}
                        placeholder="Ej: Combate de Angamos"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        required
                    />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="event-type-sel" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Tipo de Evento</label>
                        <select
                            id="event-type-sel"
                            bind:value={eventForm.event_type}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        >
                            {#each eventTypes as et}
                                <option value={et.value}>{et.label}</option>
                            {/each}
                        </select>
                    </div>

                    <div>
                        <label for="event-scope-sel" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Ámbito</label>
                        <select
                            id="event-scope-sel"
                            bind:value={eventForm.scope}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        >
                            {#each scopes as sc}
                                <option value={sc.value}>{sc.label}</option>
                            {/each}
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="event-start-date" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Fecha de Inicio <span class="text-rose-500">*</span></label>
                        <input
                            id="event-start-date"
                            type="date"
                            bind:value={eventForm.start_date}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            required
                        />
                    </div>
                    <div>
                        <label for="event-end-date" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Fecha de Fin <span class="text-rose-500">*</span></label>
                        <input
                            id="event-end-date"
                            type="date"
                            bind:value={eventForm.end_date}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            required
                        />
                    </div>
                </div>

                <div>
                    <label for="event-desc" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Descripción / Detalles</label>
                    <textarea
                        id="event-desc"
                        rows="2"
                        bind:value={eventForm.description}
                        placeholder="Detalles complementarios..."
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    ></textarea>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input
                        id="event-affects-att"
                        type="checkbox"
                        bind:checked={eventForm.affects_attendance}
                        class="h-4 w-4 rounded border-neutral-300 text-rose-600 focus:ring-rose-500"
                    />
                    <label for="event-affects-att" class="text-xs font-bold text-neutral-800 dark:text-neutral-200">
                        Suspende el registro habitual de asistencia en esta fecha (Día no lectivo)
                    </label>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" onclick={() => showEventModal = false} class="rounded-lg border border-neutral-200 px-3 py-2 text-xs font-medium">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-neutral-900 px-4 py-2 text-xs font-bold text-white dark:bg-white dark:text-neutral-900">
                        {editingEvent ? 'Guardar Cambios' : 'Registrar en Calendario'}
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}
