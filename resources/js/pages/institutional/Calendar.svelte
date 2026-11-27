<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión Institucional',
                href: institutionalRoutes.structure.classrooms(),
            },
        ],
    };
</script>

<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { page, router, useForm } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import List from '@lucide/svelte/icons/list';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import { formatLocalDate, toUrl } from '@/lib/utils';
    import type {
        CalendarEventType,
        HolidayScope,
        SchoolCalendar,
        SchoolCalendarEvent,
        SchoolYear,
    } from '@/types/institutional';

    interface EventTypeOption {
        value: string;
        label: string;
        color: string;
        default_affects_attendance: boolean;
    }

    interface ScopeOption {
        value: string;
        label: string;
    }

    let {
        schoolYears = [],
        selectedYearId,
        calendar = null,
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
        eventTypes: EventTypeOption[];
        scopes: ScopeOption[];
        filters: Record<string, string | number | null | undefined>;
    } = $props();

    function getLocalDateString(date: Date = new Date()): string {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    const todayLocal = getLocalDateString();

    const monthNames = [
        'Enero',
        'Febrero',
        'Marzo',
        'Abril',
        'Mayo',
        'Junio',
        'Julio',
        'Agosto',
        'Setiembre',
        'Octubre',
        'Noviembre',
        'Diciembre',
    ];

    const weekDayHeaders = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];

    const pageError = $derived(
        (page.props.errors as Record<string, string> | undefined)?.error ?? null,
    );

    const selectedSchoolYear = $derived(
        schoolYears.find((sy) => sy.id === selectedYearId) ?? null,
    );

    const activeEventTypeFilter = $derived(String(filters.event_type ?? ''));
    const activeScopeFilter = $derived(String(filters.scope ?? ''));

    let viewMode = $state<'grid' | 'list'>('grid');
    let showEventModal = $state<boolean>(false);
    let editingEvent = $state<SchoolCalendarEvent | null>(null);
    let deletingEvent = $state<SchoolCalendarEvent | null>(null);
    let isDeleting = $state<boolean>(false);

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

    const eventTypeMap = $derived(
        new Map(eventTypes.map((et) => [et.value, et])),
    );
    const scopeMap = $derived(new Map(scopes.map((sc) => [sc.value, sc])));

    function getEventTypeLabel(type: string): string {
        return eventTypeMap.get(type)?.label ?? type;
    }

    function getScopeLabel(scope: string): string {
        return scopeMap.get(scope)?.label ?? scope;
    }

    function getEventRibbonClass(type: string): string {
        switch (type) {
            case 'HOLIDAY':
                return 'bg-rose-50 text-rose-800 border-l-2 border-l-rose-600';
            case 'VACATION':
                return 'bg-[#e6f6f5] text-[#007a78] border-l-2 border-l-[#00A09D]';
            case 'SUSPENSION':
                return 'bg-[#f4eef2] text-[#714B67] border-l-2 border-l-[#714B67]';
            case 'SCHOOL_START':
            case 'SCHOOL_END':
                return 'bg-emerald-50 text-emerald-800 border-l-2 border-l-emerald-600';
            case 'NON_WORKING_DAY':
                return 'bg-amber-50 text-amber-800 border-l-2 border-l-amber-500';
            default:
                return 'bg-blue-50 text-blue-800 border-l-2 border-l-blue-600';
        }
    }

    const daysInMonth = $derived(new Date(year, month, 0).getDate());
    const firstDayIndex = $derived(
        (new Date(year, month - 1, 1).getDay() + 6) % 7,
    );
    const trailingBlanks = $derived(
        (7 - ((firstDayIndex + daysInMonth) % 7)) % 7,
    );

    function formatDayDateStr(dayNumber: number): string {
        return `${year}-${String(month).padStart(2, '0')}-${String(dayNumber).padStart(2, '0')}`;
    }

    function getEventsForDate(dateStr: string): SchoolCalendarEvent[] {
        return monthEvents.filter(
            (ev) => ev.start_date <= dateStr && ev.end_date >= dateStr,
        );
    }

    function visitCalendar(params: {
        school_year_id?: number;
        month?: number;
        year?: number;
        event_type?: string;
        scope?: string;
    }) {
        router.get(
            toUrl(institutionalRoutes.calendar.index()),
            {
                school_year_id: params.school_year_id ?? selectedYearId,
                month: params.month ?? month,
                year: params.year ?? year,
                event_type:
                    (params.event_type !== undefined
                        ? params.event_type
                        : activeEventTypeFilter) || undefined,
                scope:
                    (params.scope !== undefined
                        ? params.scope
                        : activeScopeFilter) || undefined,
            },
            { preserveState: true, preserveScroll: true },
        );
    }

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
        visitCalendar({ month: newMonth, year: newYear });
    }

    function goToToday() {
        const now = new Date();
        visitCalendar({
            month: now.getMonth() + 1,
            year: now.getFullYear(),
        });
    }

    function openCreateEvent(defaultDate?: string) {
        if (!calendar) return;
        editingEvent = null;
        eventForm.clearErrors();

        let initialDate = defaultDate || todayLocal;
        if (!defaultDate && selectedSchoolYear) {
            if (
                initialDate < selectedSchoolYear.starts_at ||
                initialDate > selectedSchoolYear.ends_at
            ) {
                initialDate = selectedSchoolYear.starts_at.substring(0, 10);
            }
        }

        const defaultType =
            eventTypes.find((et) => et.value === 'HOLIDAY') ?? eventTypes[0];

        eventForm.school_calendar_id = calendar.id;
        eventForm.title = '';
        eventForm.description = '';
        eventForm.event_type = (defaultType?.value ??
            'HOLIDAY') as CalendarEventType;
        eventForm.scope = 'NATIONAL';
        eventForm.start_date = initialDate;
        eventForm.end_date = initialDate;
        eventForm.is_all_day = true;
        eventForm.start_time = '';
        eventForm.end_time = '';
        eventForm.affects_attendance =
            defaultType?.default_affects_attendance ?? true;

        showEventModal = true;
    }

    function openEditEvent(ev: SchoolCalendarEvent) {
        editingEvent = ev;
        eventForm.clearErrors();
        eventForm.school_calendar_id = ev.school_calendar_id;
        eventForm.title = ev.title;
        eventForm.description = ev.description || '';
        eventForm.event_type = ev.event_type;
        eventForm.scope = ev.scope;
        eventForm.start_date = ev.start_date.substring(0, 10);
        eventForm.end_date = ev.end_date.substring(0, 10);
        eventForm.is_all_day = ev.is_all_day;
        eventForm.start_time = ev.start_time
            ? ev.start_time.substring(0, 5)
            : '';
        eventForm.end_time = ev.end_time ? ev.end_time.substring(0, 5) : '';
        eventForm.affects_attendance = ev.affects_attendance;
        showEventModal = true;
    }

    function handleEventTypeChange(e: Event) {
        const nextType = (e.target as HTMLSelectElement)
            .value as CalendarEventType;
        eventForm.event_type = nextType;
        if (!editingEvent) {
            const matched = eventTypeMap.get(nextType);
            if (matched) {
                eventForm.affects_attendance =
                    matched.default_affects_attendance;
            }
        }
    }

    function handleStartDateChange(e: Event) {
        const val = (e.target as HTMLInputElement).value;
        eventForm.start_date = val;
        if (!eventForm.end_date || eventForm.end_date < val) {
            eventForm.end_date = val;
        }
    }

    function handleSaveEvent(e: Event) {
        e.preventDefault();
        if (editingEvent) {
            eventForm.put(
                toUrl(
                    institutionalRoutes.calendar.events.update({
                        event: editingEvent.id,
                    }),
                ),
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        showEventModal = false;
                        editingEvent = null;
                    },
                },
            );
        } else {
            eventForm.post(
                toUrl(institutionalRoutes.calendar.events.store()),
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        showEventModal = false;
                        eventForm.reset();
                    },
                },
            );
        }
    }

    function confirmDeleteEvent() {
        if (!deletingEvent) return;
        isDeleting = true;
        router.delete(
            toUrl(
                institutionalRoutes.calendar.events.destroy({
                    event: deletingEvent.id,
                }),
            ),
            {
                preserveScroll: true,
                onSuccess: () => {
                    deletingEvent = null;
                },
                onFinish: () => {
                    isDeleting = false;
                },
            },
        );
    }

    const upcomingEvents = $derived(
        allEvents
            .filter((ev) => ev.end_date >= todayLocal)
            .sort((a, b) => a.start_date.localeCompare(b.start_date))
            .slice(0, 6),
    );
</script>

<AppHead title="Calendario Escolar - {monthNames[month - 1]} {year}" />

<div class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f8f9fa] dark:bg-neutral-950">
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div
            class="flex flex-col gap-2.5 md:flex-row md:items-center md:justify-between"
        >
            <div class="flex items-center gap-2 text-[17px]">
                <h1 class="font-medium text-[#4c4c4c] dark:text-white">
                    Calendario Escolar
                </h1>
                <span class="text-[#adb5bd]">/</span>
                <span class="font-semibold text-[#714B67] dark:text-purple-300">
                    {monthNames[month - 1]} {year}
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <select
                    aria-label="Seleccionar año escolar"
                    value={String(selectedYearId)}
                    onchange={(e) =>
                        visitCalendar({
                            school_year_id: Number(
                                (e.currentTarget as HTMLSelectElement).value,
                            ),
                        })}
                    class="border border-[#ced4da] bg-white px-2.5 py-1 text-xs font-medium text-[#4c4c4c] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    {#each schoolYears as sy (sy.id)}
                        <option value={String(sy.id)}>
                            Año {sy.name}{sy.is_current ? ' (Vigente)' : ''}
                        </option>
                    {/each}
                </select>
            </div>
        </div>

        <!-- Row 2: Odoo Calendar Controls -->
        <div
            class="mt-2.5 flex flex-wrap items-center justify-between gap-2.5"
        >
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    disabled={!calendar}
                    onclick={() => openCreateEvent()}
                    class="bg-[#00A09D] px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-white hover:bg-[#008784] disabled:opacity-50"
                >
                    Crear
                </button>

                <div
                    class="inline-flex overflow-hidden border border-[#ced4da] dark:border-neutral-700"
                >
                    <button
                        type="button"
                        onclick={() => navigateMonth(-1)}
                        aria-label="Mes anterior"
                        class="flex h-7 w-7 items-center justify-center bg-white text-[#4c4c4c] hover:bg-[#f8f9fa] dark:bg-neutral-800 dark:text-neutral-300"
                    >
                        <ChevronLeft class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        onclick={goToToday}
                        class="border-x border-[#ced4da] bg-white px-2.5 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        Hoy
                    </button>
                    <button
                        type="button"
                        onclick={() => navigateMonth(1)}
                        aria-label="Mes siguiente"
                        class="flex h-7 w-7 items-center justify-center bg-white text-[#4c4c4c] hover:bg-[#f8f9fa] dark:bg-neutral-800 dark:text-neutral-300"
                    >
                        <ChevronRight class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <select
                    aria-label="Filtrar por tipo de evento"
                    value={activeEventTypeFilter}
                    onchange={(e) =>
                        visitCalendar({
                            event_type: (e.currentTarget as HTMLSelectElement)
                                .value,
                        })}
                    class="border border-[#ced4da] bg-white px-2 py-1 text-xs text-[#4c4c4c] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="">Tipo: Todos</option>
                    {#each eventTypes as et (et.value)}
                        <option value={et.value}>{et.label}</option>
                    {/each}
                </select>

                <select
                    aria-label="Filtrar por alcance"
                    value={activeScopeFilter}
                    onchange={(e) =>
                        visitCalendar({
                            scope: (e.currentTarget as HTMLSelectElement).value,
                        })}
                    class="border border-[#ced4da] bg-white px-2 py-1 text-xs text-[#4c4c4c] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="">Alcance: Todos</option>
                    {#each scopes as sc (sc.value)}
                        <option value={sc.value}>{sc.label}</option>
                    {/each}
                </select>

                <div
                    class="inline-flex overflow-hidden border border-[#ced4da] dark:border-neutral-700"
                >
                    <button
                        type="button"
                        onclick={() => (viewMode = 'grid')}
                        title="Vista Calendario"
                        class="flex h-7 w-8 items-center justify-center {viewMode ===
                        'grid'
                            ? 'bg-[#e9ecef] text-[#4c4c4c] dark:bg-neutral-700 dark:text-white'
                            : 'bg-white text-[#6c757d] dark:bg-neutral-800'}"
                    >
                        <CalendarDays class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        onclick={() => (viewMode = 'list')}
                        title="Vista Lista"
                        class="flex h-7 w-8 items-center justify-center border-l border-[#ced4da] dark:border-neutral-700 {viewMode ===
                        'list'
                            ? 'bg-[#e9ecef] text-[#4c4c4c] dark:bg-neutral-700 dark:text-white'
                            : 'bg-white text-[#6c757d] dark:bg-neutral-800'}"
                    >
                        <List class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </div>
    </div>

    {#if pageError}
        <div
            role="alert"
            class="flex items-center gap-2 border-b border-rose-200 bg-rose-50 px-4 py-2.5 text-xs text-rose-800 md:px-6"
        >
            <AlertCircle class="h-4 w-4 text-rose-600" />
            <span>{pageError}</span>
        </div>
    {/if}

    <!-- Odoo Calendar Workspace + Right Sidebar -->
    <div
        class="grid min-h-0 flex-1 grid-cols-1 overflow-y-auto lg:grid-cols-12 lg:overflow-hidden"
    >
        <!-- Main Calendar / List Area -->
        <div
            class="min-h-0 bg-white lg:col-span-9 lg:overflow-y-auto lg:border-r lg:border-[#dee2e6] dark:bg-neutral-900 dark:lg:border-neutral-800"
        >
            {#if viewMode === 'grid'}
                <!-- Weekday Header -->
                <div
                    class="grid grid-cols-7 border-b border-[#dee2e6] bg-[#f8f9fa] text-center text-[11px] font-bold uppercase text-[#6c757d] dark:border-neutral-800 dark:bg-neutral-800/80"
                >
                    {#each weekDayHeaders as wd (wd)}
                        <div class="py-2">{wd}</div>
                    {/each}
                </div>

                <!-- Month Grid -->
                <div
                    class="grid grid-cols-7 divide-x divide-y divide-[#eceef0] dark:divide-neutral-800"
                >
                    {#each Array.from({ length: firstDayIndex }) as _, i (i)}
                        <div
                            class="min-h-[96px] bg-[#fafafa] dark:bg-neutral-950/40"
                        ></div>
                    {/each}

                    {#each Array.from({ length: daysInMonth }, (_, i) => i + 1) as day (day)}
                        {@const dateStr = formatDayDateStr(day)}
                        {@const dayEvents = getEventsForDate(dateStr)}
                        {@const isToday = dateStr === todayLocal}
                        <div
                            class="group relative min-h-[96px] p-1.5 transition-colors hover:bg-[#f8f9fa] dark:hover:bg-neutral-800/30"
                        >
                            <div class="flex items-center justify-between">
                                <span
                                    class="inline-flex h-6 w-6 items-center justify-center text-xs font-semibold {isToday
                                        ? 'bg-[#714B67] text-white'
                                        : 'text-[#4c4c4c] dark:text-neutral-300'}"
                                >
                                    {day}
                                </span>
                                {#if calendar}
                                    <button
                                        type="button"
                                        onclick={() => openCreateEvent(dateStr)}
                                        aria-label="Agregar evento el {dateStr}"
                                        class="hidden h-5 w-5 items-center justify-center text-[#00A09D] hover:bg-[#e6f6f5] group-hover:inline-flex"
                                    >
                                        <Plus class="h-3 w-3" />
                                    </button>
                                {/if}
                            </div>

                            <div class="mt-1 space-y-1">
                                {#each dayEvents.slice(0, 3) as ev (ev.id)}
                                    <button
                                        type="button"
                                        onclick={() => openEditEvent(ev)}
                                        class="block w-full truncate px-1.5 py-0.5 text-left text-[11px] font-medium {getEventRibbonClass(
                                            ev.event_type,
                                        )}"
                                    >
                                        {ev.title}
                                    </button>
                                {/each}
                                {#if dayEvents.length > 3}
                                    <span
                                        class="block px-1 text-[10px] font-semibold text-[#714B67]"
                                    >
                                        +{dayEvents.length - 3} más
                                    </span>
                                {/if}
                            </div>
                        </div>
                    {/each}

                    {#each Array.from({ length: trailingBlanks }) as _, i (i)}
                        <div
                            class="min-h-[96px] bg-[#fafafa] dark:bg-neutral-950/40"
                        ></div>
                    {/each}
                </div>
            {:else}
                <!-- Odoo List View of Events -->
                <div class="overflow-x-auto">
                    <table
                        class="w-full min-w-[640px] border-collapse text-left text-[13px]"
                    >
                        <thead>
                            <tr
                                class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-200"
                            >
                                <th class="px-4 py-2.5">Evento</th>
                                <th class="px-4 py-2.5">Fecha</th>
                                <th class="px-4 py-2.5">Tipo / Alcance</th>
                                <th class="px-4 py-2.5">Asistencia</th>
                                <th class="px-4 py-2.5 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody
                            class="divide-y divide-[#eceef0] dark:divide-neutral-800"
                        >
                            {#each allEvents as ev (ev.id)}
                                <tr
                                    class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60 dark:even:bg-neutral-900/60"
                                >
                                    <td
                                        class="px-4 py-2.5 font-semibold text-[#212529] dark:text-white"
                                    >
                                        {ev.title}
                                    </td>
                                    <td class="px-4 py-2.5 text-xs text-[#4c4c4c]">
                                        {formatLocalDate(ev.start_date)}{ev.end_date !==
                                        ev.start_date
                                            ? ` – ${formatLocalDate(ev.end_date)}`
                                            : ''}
                                    </td>
                                    <td class="px-4 py-2.5 text-xs">
                                        <span
                                            class="px-1.5 py-0.5 text-[11px] font-medium {getEventRibbonClass(
                                                ev.event_type,
                                            )}"
                                        >
                                            {getEventTypeLabel(ev.event_type)}
                                        </span>
                                        <span class="ml-1.5 text-[#6c757d]">
                                            {getScopeLabel(ev.scope)}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs">
                                        {#if ev.affects_attendance}
                                            <span
                                                class="font-semibold text-rose-600"
                                            >
                                                Suspende clases
                                            </span>
                                        {:else}
                                            <span class="text-[#6c757d]">
                                                Normal
                                            </span>
                                        {/if}
                                    </td>
                                    <td class="px-4 py-2.5 text-right">
                                        <div
                                            class="inline-flex items-center gap-1"
                                        >
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    openEditEvent(ev)}
                                                class="p-1 text-[#6c757d] hover:bg-[#e9ecef] hover:text-[#00A09D]"
                                            >
                                                <Pencil class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    (deletingEvent = ev)}
                                                class="p-1 text-[#6c757d] hover:bg-rose-50 hover:text-rose-600"
                                            >
                                                <Trash2 class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            {:else}
                                <tr>
                                    <td
                                        colspan="5"
                                        class="px-4 py-12 text-center text-xs text-[#6c757d]"
                                    >
                                        No hay eventos registrados en este año
                                        escolar.
                                    </td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>
            {/if}
        </div>

        <!-- Odoo Calendar Right Sidebar (o_calendar_sidebar) -->
        <aside
            class="min-h-0 space-y-4 bg-[#f8f9fa] p-4 lg:col-span-3 lg:overflow-y-auto dark:bg-neutral-950"
        >
            <div
                class="border border-[#dee2e6] bg-white p-3.5 dark:border-neutral-800 dark:bg-neutral-900"
            >
                <h2
                    class="border-b border-[#eceef0] pb-2 text-xs font-bold uppercase tracking-wide text-[#4c4c4c] dark:border-neutral-800 dark:text-neutral-200"
                >
                    Resumen del Periodo
                </h2>
                <dl class="mt-2.5 space-y-1.5 text-xs">
                    <div class="flex justify-between">
                        <dt class="text-[#6c757d]">Año Escolar</dt>
                        <dd class="font-semibold text-[#212529] dark:text-white">
                            {selectedSchoolYear?.name ?? '—'}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-[#6c757d]">Eventos del Año</dt>
                        <dd class="font-semibold text-[#212529] dark:text-white">
                            {allEvents.length}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-[#6c757d]">Eventos del Mes</dt>
                        <dd class="font-semibold text-[#00A09D]">
                            {monthEvents.length}
                        </dd>
                    </div>
                </dl>
            </div>

            <div
                class="border border-[#dee2e6] bg-white p-3.5 dark:border-neutral-800 dark:bg-neutral-900"
            >
                <h2
                    class="border-b border-[#eceef0] pb-2 text-xs font-bold uppercase tracking-wide text-[#4c4c4c] dark:border-neutral-800 dark:text-neutral-200"
                >
                    Próximos Eventos
                </h2>
                {#if upcomingEvents.length === 0}
                    <p class="py-4 text-center text-xs text-[#6c757d]">
                        Sin próximos eventos.
                    </p>
                {:else}
                    <ul class="mt-2.5 space-y-2">
                        {#each upcomingEvents as ev (ev.id)}
                            <li>
                                <button
                                    type="button"
                                    onclick={() => openEditEvent(ev)}
                                    class="w-full px-2 py-1.5 text-left text-xs transition-colors hover:bg-[#f8f9fa] dark:hover:bg-neutral-800"
                                >
                                    <p
                                        class="truncate font-semibold text-[#212529] dark:text-white"
                                    >
                                        {ev.title}
                                    </p>
                                    <p class="text-[11px] text-[#6c757d]">
                                        {formatLocalDate(ev.start_date)}
                                    </p>
                                </button>
                            </li>
                        {/each}
                    </ul>
                {/if}
            </div>
        </aside>
    </div>
</div>

<!-- Odoo 13 Dialog: Evento -->
{#if showEventModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (showEventModal = false)}
            class="fixed inset-0 bg-black/45"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            class="relative z-10 w-full max-w-lg border border-[#dee2e6] bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3 dark:border-neutral-800"
            >
                <h3 class="text-sm font-bold text-[#212529] dark:text-white">
                    {editingEvent ? 'Editar Evento' : 'Crear Evento Escolar'}
                </h3>
                <button type="button" onclick={() => (showEventModal = false)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <form onsubmit={handleSaveEvent} class="space-y-3.5 p-5">
                <div>
                    <label
                        for="ev-title"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Título *
                    </label>
                    <input
                        id="ev-title"
                        type="text"
                        required
                        bind:value={eventForm.title}
                        class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                    />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label
                            for="ev-type"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Tipo *
                        </label>
                        <select
                            id="ev-type"
                            value={eventForm.event_type}
                            onchange={handleEventTypeChange}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            {#each eventTypes as et (et.value)}
                                <option value={et.value}>{et.label}</option>
                            {/each}
                        </select>
                    </div>
                    <div>
                        <label
                            for="ev-scope"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Alcance *
                        </label>
                        <select
                            id="ev-scope"
                            bind:value={eventForm.scope}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            {#each scopes as sc (sc.value)}
                                <option value={sc.value}>{sc.label}</option>
                            {/each}
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label
                            for="ev-start"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Fecha Inicio *
                        </label>
                        <input
                            id="ev-start"
                            type="date"
                            required
                            value={eventForm.start_date}
                            onchange={handleStartDateChange}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                        {#if eventForm.errors.start_date}
                            <p class="mt-1 text-xs text-rose-600">
                                {eventForm.errors.start_date}
                            </p>
                        {/if}
                    </div>
                    <div>
                        <label
                            for="ev-end"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Fecha Fin *
                        </label>
                        <input
                            id="ev-end"
                            type="date"
                            required
                            bind:value={eventForm.end_date}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                        {#if eventForm.errors.end_date}
                            <p class="mt-1 text-xs text-rose-600">
                                {eventForm.errors.end_date}
                            </p>
                        {/if}
                    </div>
                </div>
                <div class="flex flex-wrap gap-4 text-xs">
                    <label class="flex items-center gap-2">
                        <input
                            type="checkbox"
                            bind:checked={eventForm.is_all_day}
                            class="accent-[#00A09D]"
                        />
                        <span>Todo el día</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input
                            type="checkbox"
                            bind:checked={eventForm.affects_attendance}
                            class="accent-[#00A09D]"
                        />
                        <span>Suspende asistencia</span>
                    </label>
                </div>
                {#if !eventForm.is_all_day}
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label
                                for="ev-stime"
                                class="block text-xs font-semibold text-[#4c4c4c]"
                            >
                                Hora Inicio
                            </label>
                            <input
                                id="ev-stime"
                                type="time"
                                bind:value={eventForm.start_time}
                                class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none"
                            />
                        </div>
                        <div>
                            <label
                                for="ev-etime"
                                class="block text-xs font-semibold text-[#4c4c4c]"
                            >
                                Hora Fin
                            </label>
                            <input
                                id="ev-etime"
                                type="time"
                                bind:value={eventForm.end_time}
                                class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none"
                            />
                            {#if eventForm.errors.end_time}
                                <p class="mt-1 text-xs text-rose-600">
                                    {eventForm.errors.end_time}
                                </p>
                            {/if}
                        </div>
                    </div>
                {/if}
                <div>
                    <label
                        for="ev-desc"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Descripción
                    </label>
                    <textarea
                        id="ev-desc"
                        rows="2"
                        bind:value={eventForm.description}
                        class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                    ></textarea>
                </div>
                <div
                    class="flex items-center justify-between border-t border-[#dee2e6] pt-3.5 dark:border-neutral-800"
                >
                    <div class="flex gap-2">
                        <button
                            type="submit"
                            disabled={eventForm.processing}
                            class="bg-[#00A09D] px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-[#008784]"
                        >
                            Guardar
                        </button>
                        <button
                            type="button"
                            onclick={() => (showEventModal = false)}
                            class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c]"
                        >
                            Descartar
                        </button>
                    </div>
                    {#if editingEvent}
                        <button
                            type="button"
                            onclick={() => {
                                deletingEvent = editingEvent;
                                showEventModal = false;
                            }}
                            class="text-xs font-semibold text-rose-600 hover:underline"
                        >
                            Eliminar
                        </button>
                    {/if}
                </div>
            </form>
        </div>
    </div>
{/if}

{#if deletingEvent}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (deletingEvent = null)}
            class="fixed inset-0 bg-black/45"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            class="relative z-10 w-full max-w-md border border-[#dee2e6] bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3"
            >
                <div class="flex items-center gap-2 text-rose-600">
                    <AlertTriangle class="h-4 w-4" />
                    <h3 class="text-sm font-bold">Eliminar Evento</h3>
                </div>
                <button type="button" onclick={() => (deletingEvent = null)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <div class="p-5 text-xs">
                <p>
                    ¿Eliminar <strong>{deletingEvent.title}</strong> del
                    calendario?
                </p>
                <div class="mt-4 flex gap-2 border-t border-[#dee2e6] pt-3">
                    <button
                        type="button"
                        disabled={isDeleting}
                        onclick={confirmDeleteEvent}
                        class="bg-rose-600 px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-rose-700"
                    >
                        {isDeleting ? 'Eliminando...' : 'Aceptar'}
                    </button>
                    <button
                        type="button"
                        onclick={() => (deletingEvent = null)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c]"
                    >
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}
