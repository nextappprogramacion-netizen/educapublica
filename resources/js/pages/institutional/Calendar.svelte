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
    import Sun from '@lucide/svelte/icons/sun';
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
        vacationEvents: serverVacationEvents = [],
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
        vacationEvents?: SchoolCalendarEvent[];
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
    const weekDayShort = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];

    const pageError = $derived(
        (page.props.errors as Record<string, string> | undefined)?.error ?? null,
    );

    const selectedSchoolYear = $derived(
        schoolYears.find((sy) => sy.id === selectedYearId) ?? null,
    );
    const isArchivedYear = $derived(selectedSchoolYear?.status === 'ARCHIVED');
    const canModifyCalendar = $derived(Boolean(calendar && !isArchivedYear));

    const activeEventTypeFilter = $derived(String(filters.event_type ?? ''));
    const activeScopeFilter = $derived(String(filters.scope ?? ''));

    let viewMode = $state<'grid' | 'list'>('grid');
    let selectedDate = $state<string | null>(null);
    let showEventModal = $state<boolean>(false);
    let showVacationModal = $state<boolean>(false);
    let editingEvent = $state<SchoolCalendarEvent | null>(null);
    let editingVacation = $state<SchoolCalendarEvent | null>(null);
    let deletingEvent = $state<SchoolCalendarEvent | null>(null);
    let isDeleting = $state<boolean>(false);

    const vacationForm = useForm(() => ({
        school_calendar_id: calendar?.id ?? 0,
        title: '',
        description: '',
        event_type: 'VACATION' as CalendarEventType,
        scope: 'INSTITUTIONAL' as HolidayScope,
        start_date: '',
        end_date: '',
        is_all_day: true,
        start_time: '',
        end_time: '',
        affects_attendance: true,
    }));

    const yearMinDate = $derived(
        selectedSchoolYear?.starts_at?.substring(0, 10) ?? `${year}-01-01`,
    );
    const yearMaxDate = $derived(
        selectedSchoolYear?.ends_at?.substring(0, 10) ?? `${year}-12-31`,
    );

    const vacationEvents = $derived(
        (serverVacationEvents.length > 0
            ? serverVacationEvents
            : allEvents.filter((ev) => ev.event_type === 'VACATION')
        ).toSorted((a, b) => a.start_date.localeCompare(b.start_date)),
    );

    function countDateRangeDays(
        startStr: string,
        endStr: string,
    ): { totalDays: number; businessDays: number } {
        if (!startStr || !endStr || endStr < startStr) {
            return { totalDays: 0, businessDays: 0 };
        }
        const [sy, sm, sd] = startStr.substring(0, 10).split('-').map(Number);
        const [ey, em, ed] = endStr.substring(0, 10).split('-').map(Number);
        const cur = new Date(sy, sm - 1, sd);
        const end = new Date(ey, em - 1, ed);
        let totalDays = 0;
        let businessDays = 0;
        while (cur <= end) {
            totalDays++;
            const dow = cur.getDay();
            if (dow !== 0 && dow !== 6) {
                businessDays++;
            }
            cur.setDate(cur.getDate() + 1);
        }
        return { totalDays, businessDays };
    }

    const vacationSummary = $derived.by(() => {
        const allDates = new Set<string>();
        const businessDates = new Set<string>();
        for (const vac of vacationEvents) {
            const startStr = vac.start_date.substring(0, 10);
            const endStr = vac.end_date.substring(0, 10);
            if (!startStr || !endStr || endStr < startStr) continue;
            const [sy, sm, sd] = startStr.split('-').map(Number);
            const [ey, em, ed] = endStr.split('-').map(Number);
            const cur = new Date(sy, sm - 1, sd);
            const end = new Date(ey, em - 1, ed);
            while (cur <= end) {
                const key = getLocalDateString(cur);
                allDates.add(key);
                const dow = cur.getDay();
                if (dow !== 0 && dow !== 6) {
                    businessDates.add(key);
                }
                cur.setDate(cur.getDate() + 1);
            }
        }
        return {
            totalDays: allDates.size,
            businessDays: businessDates.size,
        };
    });

    const vacationFormDays = $derived(
        countDateRangeDays(vacationForm.start_date, vacationForm.end_date),
    );

    function clampDateToSchoolYear(dateStr: string): string {
        if (dateStr < yearMinDate) return yearMinDate;
        if (dateStr > yearMaxDate) return yearMaxDate;
        return dateStr;
    }

    function resetVacationForm() {
        editingVacation = null;
        vacationForm.clearErrors();
        const defaultStart = clampDateToSchoolYear(`${year}-07-20`);
        const defaultEnd = clampDateToSchoolYear(`${year}-07-31`);
        vacationForm.school_calendar_id = calendar?.id ?? 0;
        vacationForm.title = '';
        vacationForm.description = '';
        vacationForm.event_type = 'VACATION';
        vacationForm.scope = 'INSTITUTIONAL';
        vacationForm.start_date = defaultStart;
        vacationForm.end_date =
            defaultEnd >= defaultStart ? defaultEnd : defaultStart;
        vacationForm.is_all_day = true;
        vacationForm.start_time = '';
        vacationForm.end_time = '';
        vacationForm.affects_attendance = true;
    }

    function openVacationModal(vac?: SchoolCalendarEvent) {
        if (!canModifyCalendar || !calendar) return;
        if (vac) {
            editingVacation = vac;
            vacationForm.clearErrors();
            vacationForm.school_calendar_id = vac.school_calendar_id;
            vacationForm.title = (vac.title || '').toUpperCase();
            vacationForm.description = (vac.description ?? '').toUpperCase();
            vacationForm.event_type = 'VACATION';
            vacationForm.scope = vac.scope ?? 'INSTITUTIONAL';
            vacationForm.start_date = vac.start_date.substring(0, 10);
            vacationForm.end_date = vac.end_date.substring(0, 10);
            vacationForm.is_all_day = true;
            vacationForm.start_time = '';
            vacationForm.end_time = '';
            vacationForm.affects_attendance = vac.affects_attendance;
        } else {
            resetVacationForm();
        }
        showVacationModal = true;
    }

    function applyVacationPreset(
        preset: 'midyear' | 'may' | 'october',
    ) {
        const y = selectedSchoolYear
            ? Number(selectedSchoolYear.starts_at.substring(0, 4))
            : year;
        editingVacation = null;
        vacationForm.clearErrors();
        vacationForm.school_calendar_id = calendar?.id ?? 0;
        vacationForm.event_type = 'VACATION';
        vacationForm.scope = 'INSTITUTIONAL';
        vacationForm.is_all_day = true;
        vacationForm.affects_attendance = true;

        if (preset === 'midyear') {
            vacationForm.title = `VACACIONES DE MEDIO AÑO ${y}`;
            vacationForm.description =
                'RECESO ESCOLAR INSTITUCIONAL DE MEDIO AÑO (FIESTAS PATRIAS)';
            vacationForm.start_date = clampDateToSchoolYear(`${y}-07-20`);
            vacationForm.end_date = clampDateToSchoolYear(`${y}-07-31`);
        } else if (preset === 'may') {
            vacationForm.title = `RECESO ESCOLAR DE MAYO ${y}`;
            vacationForm.description =
                'SEMANA DE GESTIÓN Y DESCANSO ESTUDIANTIL DEL PRIMER BIMESTRE';
            vacationForm.start_date = clampDateToSchoolYear(`${y}-05-18`);
            vacationForm.end_date = clampDateToSchoolYear(`${y}-05-22`);
        } else {
            vacationForm.title = `RECESO ESCOLAR DE OCTUBRE ${y}`;
            vacationForm.description =
                'SEMANA DE GESTIÓN Y DESCANSO ESTUDIANTIL DEL TERCER BIMESTRE';
            vacationForm.start_date = clampDateToSchoolYear(`${y}-10-12`);
            vacationForm.end_date = clampDateToSchoolYear(`${y}-10-16`);
        }

        if (vacationForm.end_date < vacationForm.start_date) {
            vacationForm.end_date = vacationForm.start_date;
        }
    }

    function handleVacationStartChange(e: Event) {
        const val = (e.currentTarget as HTMLInputElement).value;
        vacationForm.start_date = val;
        if (!vacationForm.end_date || vacationForm.end_date < val) {
            vacationForm.end_date = val;
        }
    }

    function handleSaveVacation(e: Event) {
        e.preventDefault();
        vacationForm.transform((data) => ({
            ...data,
            title: data.title.trim().toUpperCase(),
            description: data.description.trim().toUpperCase(),
        }));
        if (editingVacation) {
            vacationForm.put(
                toUrl(
                    institutionalRoutes.calendar.events.update({
                        event: editingVacation.id,
                    }),
                ),
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        resetVacationForm();
                    },
                },
            );
        } else {
            vacationForm.post(
                toUrl(institutionalRoutes.calendar.events.store()),
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        resetVacationForm();
                    },
                },
            );
        }
    }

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

    function getEventDayCellClass(type: string): string {
        switch (type) {
            case 'HOLIDAY':
                return 'bg-rose-100 text-rose-900 font-bold border-b-2 border-b-rose-600 dark:bg-rose-950/70 dark:text-rose-200';
            case 'VACATION':
                return 'bg-[#d9f3f2] text-[#006664] font-bold border-b-2 border-b-[#00A09D] dark:bg-teal-950/70 dark:text-teal-200';
            case 'SUSPENSION':
                return 'bg-[#efe6ec] text-[#5D3D54] font-bold border-b-2 border-b-[#714B67] dark:bg-purple-950/70 dark:text-purple-200';
            case 'SCHOOL_START':
            case 'SCHOOL_END':
                return 'bg-emerald-100 text-emerald-900 font-bold border-b-2 border-b-emerald-600 dark:bg-emerald-950/70 dark:text-emerald-200';
            case 'NON_WORKING_DAY':
                return 'bg-amber-100 text-amber-900 font-bold border-b-2 border-b-amber-500 dark:bg-amber-950/70 dark:text-amber-200';
            default:
                return 'bg-blue-100 text-blue-900 font-bold border-b-2 border-b-blue-600 dark:bg-blue-950/70 dark:text-blue-200';
        }
    }

    interface PeruHoliday {
        date: string;
        title: string;
    }

    function getEasterSunday(targetYear: number): Date {
        const a = targetYear % 19;
        const b = Math.floor(targetYear / 100);
        const c = targetYear % 100;
        const d = Math.floor(b / 4);
        const e = b % 4;
        const f = Math.floor((b + 8) / 25);
        const g = Math.floor((b - f + 1) / 3);
        const h = (19 * a + b - d - g + 15) % 30;
        const i = Math.floor(c / 4);
        const k = c % 4;
        const l = (32 + 2 * e + 2 * i - h - k) % 7;
        const m = Math.floor((a + 11 * h + 22 * l) / 451);
        const easterMonth = Math.floor((h + l - 7 * m + 114) / 31);
        const easterDay = ((h + l - 7 * m + 114) % 31) + 1;
        return new Date(targetYear, easterMonth - 1, easterDay);
    }

    function getPeruNationalHolidays(targetYear: number): PeruHoliday[] {
        const easter = getEasterSunday(targetYear);
        const maundyThursday = new Date(easter);
        maundyThursday.setDate(easter.getDate() - 3);
        const goodFriday = new Date(easter);
        goodFriday.setDate(easter.getDate() - 2);

        const list: PeruHoliday[] = [
            { date: `${targetYear}-01-01`, title: 'Año Nuevo' },
            {
                date: getLocalDateString(maundyThursday),
                title: 'Jueves Santo',
            },
            {
                date: getLocalDateString(goodFriday),
                title: 'Viernes Santo',
            },
            { date: `${targetYear}-05-01`, title: 'Día del Trabajo' },
            {
                date: `${targetYear}-06-07`,
                title: 'Batalla de Arica y Día de la Bandera',
            },
            { date: `${targetYear}-06-29`, title: 'San Pedro y San Pablo' },
            {
                date: `${targetYear}-07-23`,
                title: 'Día de la Fuerza Aérea del Perú',
            },
            {
                date: `${targetYear}-07-28`,
                title: 'Fiestas Patrias (Independencia del Perú)',
            },
            { date: `${targetYear}-07-29`, title: 'Fiestas Patrias' },
            { date: `${targetYear}-08-06`, title: 'Batalla de Junín' },
            { date: `${targetYear}-08-30`, title: 'Santa Rosa de Lima' },
            { date: `${targetYear}-10-08`, title: 'Combate de Angamos' },
            { date: `${targetYear}-11-01`, title: 'Día de Todos los Santos' },
            { date: `${targetYear}-12-08`, title: 'Inmaculada Concepción' },
            { date: `${targetYear}-12-09`, title: 'Batalla de Ayacucho' },
            { date: `${targetYear}-12-25`, title: 'Navidad' },
        ];

        return list.sort((x, y) => x.date.localeCompare(y.date));
    }

    function toDateKey(value?: string | null): string {
        return value ? value.substring(0, 10) : '';
    }

    function isDateInSchoolYear(dateStr: string): boolean {
        return dateStr >= yearMinDate && dateStr <= yearMaxDate;
    }

    const shouldShowPeruHolidays = $derived(
        (!activeEventTypeFilter || activeEventTypeFilter === 'HOLIDAY') &&
            (!activeScopeFilter || activeScopeFilter === 'NATIONAL'),
    );

    const peruHolidays = $derived(
        shouldShowPeruHolidays ? getPeruNationalHolidays(year) : [],
    );
    const peruHolidaysByDate = $derived(
        new Map(peruHolidays.map((h) => [h.date, h])),
    );

    interface YearMonthData {
        monthNumber: number;
        name: string;
        daysInMonth: number;
        firstDayIndex: number;
        trailingBlanks: number;
        events: SchoolCalendarEvent[];
        extraPeruHolidays: PeruHoliday[];
        totalItemsCount: number;
    }

    function formatYearMonthDay(
        targetYear: number,
        targetMonth: number,
        dayNumber: number,
    ): string {
        return `${targetYear}-${String(targetMonth).padStart(2, '0')}-${String(dayNumber).padStart(2, '0')}`;
    }

    function getEventsForDate(dateStr: string): SchoolCalendarEvent[] {
        return allEvents.filter((ev) => {
            const start = toDateKey(ev.start_date);
            const end = toDateKey(ev.end_date);
            return start <= dateStr && end >= dateStr;
        });
    }

    const yearMonths = $derived.by((): YearMonthData[] => {
        return monthNames.map((name, idx) => {
            const monthNumber = idx + 1;
            const daysInMonth = new Date(year, monthNumber, 0).getDate();
            const firstDayIndex =
                (new Date(year, monthNumber - 1, 1).getDay() + 6) % 7;
            const trailingBlanks =
                (7 - ((firstDayIndex + daysInMonth) % 7)) % 7;
            const monthStart = formatYearMonthDay(year, monthNumber, 1);
            const monthEnd = formatYearMonthDay(year, monthNumber, daysInMonth);
            const events = allEvents.filter((ev) => {
                const start = toDateKey(ev.start_date);
                const end = toDateKey(ev.end_date);
                return start <= monthEnd && end >= monthStart;
            });
            const extraPeruHolidays = peruHolidays.filter(
                (h) =>
                    h.date >= monthStart &&
                    h.date <= monthEnd &&
                    !events.some((ev) => {
                        const start = toDateKey(ev.start_date);
                        const end = toDateKey(ev.end_date);
                        return start <= h.date && end >= h.date;
                    }),
            );
            return {
                monthNumber,
                name,
                daysInMonth,
                firstDayIndex,
                trailingBlanks,
                events,
                extraPeruHolidays,
                totalItemsCount: events.length + extraPeruHolidays.length,
            };
        });
    });

    const selectedDateEvents = $derived(
        selectedDate ? getEventsForDate(selectedDate) : [],
    );
    const selectedDatePeruHoliday = $derived(
        selectedDate ? (peruHolidaysByDate.get(selectedDate) ?? null) : null,
    );

    function visitCalendar(params: {
        school_year_id?: number;
        month?: number;
        year?: number | null;
        event_type?: string;
        scope?: string;
    }) {
        const nextYear =
            params.year === null ? undefined : (params.year ?? year);
        router.get(
            toUrl(institutionalRoutes.calendar.index()),
            {
                school_year_id: params.school_year_id ?? selectedYearId,
                month: params.month ?? month,
                year: nextYear,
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

    function navigateYear(delta: number) {
        selectedDate = null;
        visitCalendar({ year: year + delta });
    }

    function goToToday() {
        const now = new Date();
        const targetMonth = now.getMonth() + 1;
        const maxDayInYear = new Date(year, targetMonth, 0).getDate();
        const targetDay = Math.min(now.getDate(), maxDayInYear);
        selectedDate = formatYearMonthDay(year, targetMonth, targetDay);

        if (typeof document !== 'undefined') {
            document
                .getElementById(`calendar-month-${targetMonth}`)
                ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    function handleDayClick(
        dateStr: string,
        dayEvents: SchoolCalendarEvent[],
        peruHoliday: PeruHoliday | null,
    ) {
        selectedDate = dateStr;
        if (
            dayEvents.length === 0 &&
            !peruHoliday &&
            canModifyCalendar &&
            isDateInSchoolYear(dateStr)
        ) {
            openCreateEvent(dateStr);
        }
    }

    function openCreateEvent(
        defaultDate?: string,
        prefill?: {
            title?: string;
            description?: string;
            event_type?: CalendarEventType;
            scope?: HolidayScope;
        },
    ) {
        if (!canModifyCalendar || !calendar) return;
        editingEvent = null;
        eventForm.clearErrors();

        let initialDate = defaultDate || todayLocal;
        if (initialDate < yearMinDate || initialDate > yearMaxDate) {
            initialDate = clampDateToSchoolYear(initialDate);
        }

        const defaultType =
            eventTypes.find((et) => et.value === 'HOLIDAY') ?? eventTypes[0];

        eventForm.school_calendar_id = calendar.id;
        eventForm.title = (prefill?.title ?? '').toUpperCase();
        eventForm.description = (prefill?.description ?? '').toUpperCase();
        eventForm.event_type = (prefill?.event_type ??
            defaultType?.value ??
            'HOLIDAY') as CalendarEventType;
        eventForm.scope = prefill?.scope ?? 'NATIONAL';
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
        if (!canModifyCalendar) return;
        editingEvent = ev;
        eventForm.clearErrors();
        eventForm.school_calendar_id = ev.school_calendar_id;
        eventForm.title = (ev.title || '').toUpperCase();
        eventForm.description = (ev.description || '').toUpperCase();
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
        eventForm.transform((data) => ({
            ...data,
            title: data.title.trim().toUpperCase(),
            description: data.description.trim().toUpperCase(),
        }));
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
        const targetId = deletingEvent.id;
        isDeleting = true;
        router.delete(
            toUrl(
                institutionalRoutes.calendar.events.destroy({
                    event: targetId,
                }),
            ),
            {
                preserveScroll: true,
                onSuccess: () => {
                    if (editingVacation?.id === targetId) {
                        resetVacationForm();
                    }
                },
                onFinish: () => {
                    isDeleting = false;
                    deletingEvent = null;
                },
            },
        );
    }

    const upcomingEvents = $derived(
        allEvents
            .filter((ev) => toDateKey(ev.end_date) >= todayLocal)
            .sort((a, b) =>
                toDateKey(a.start_date).localeCompare(toDateKey(b.start_date)),
            )
            .slice(0, 6),
    );
</script>

<AppHead title="Calendario Escolar - {year}" />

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
                    {year}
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
                            year: null,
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
                    disabled={!canModifyCalendar}
                    onclick={() => openCreateEvent()}
                    class="bg-[#00A09D] px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-white hover:bg-[#008784] disabled:opacity-50"
                >
                    Crear
                </button>

                <button
                    type="button"
                    disabled={!canModifyCalendar}
                    onclick={() => openVacationModal()}
                    class="inline-flex items-center gap-1.5 border border-[#00A09D] bg-white px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-[#00A09D] hover:bg-[#e6f6f5] disabled:opacity-50 dark:bg-neutral-800 dark:text-teal-400 dark:hover:bg-teal-950/50"
                >
                    <Sun class="h-3.5 w-3.5" />
                    <span>Vacaciones</span>
                </button>

                <div
                    class="inline-flex overflow-hidden border border-[#ced4da] dark:border-neutral-700"
                >
                    <button
                        type="button"
                        onclick={() => navigateYear(-1)}
                        aria-label="Año anterior"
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
                        onclick={() => navigateYear(1)}
                        aria-label="Año siguiente"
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

    {#if isArchivedYear}
        <div
            class="shrink-0 flex items-center gap-2 border-b border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-800 md:px-6 dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-300"
        >
            <AlertCircle class="h-4 w-4 shrink-0 text-amber-600" />
            <span>
                El año escolar <strong>{selectedSchoolYear?.name}</strong> está
                archivado (modo histórico de solo lectura).
            </span>
        </div>
    {/if}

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
                <!-- Annual 12-Month Grid -->
                <div
                    class="grid grid-cols-1 gap-3 bg-[#f8f9fa] p-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 md:p-4 dark:bg-neutral-950"
                >
                    {#each yearMonths as m (m.monthNumber)}
                        <section
                            id="calendar-month-{m.monthNumber}"
                            class="flex flex-col border border-[#dee2e6] bg-white dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <!-- Month Header -->
                            <div
                                class="flex items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-2.5 py-1.5 dark:border-neutral-800 dark:bg-neutral-800/80"
                            >
                                <div class="flex items-center gap-1.5">
                                    <h2
                                        class="text-xs font-bold uppercase tracking-wide text-[#4c4c4c] dark:text-neutral-100"
                                    >
                                        {m.name}
                                    </h2>
                                    {#if m.totalItemsCount > 0}
                                        <span
                                            class="bg-[#e6f6f5] px-1.5 py-0.5 text-[10px] font-bold tabular-nums text-[#007a78] dark:bg-teal-950 dark:text-teal-300"
                                        >
                                            {m.totalItemsCount}
                                        </span>
                                    {/if}
                                </div>
                                {#if canModifyCalendar}
                                    <button
                                        type="button"
                                        onclick={() =>
                                            openCreateEvent(
                                                clampDateToSchoolYear(
                                                    formatYearMonthDay(
                                                        year,
                                                        m.monthNumber,
                                                        1,
                                                    ),
                                                ),
                                            )}
                                        title="Agregar evento en {m.name}"
                                        class="flex h-5 w-5 items-center justify-center text-[#6c757d] hover:bg-[#e6f6f5] hover:text-[#00A09D]"
                                    >
                                        <Plus class="h-3.5 w-3.5" />
                                    </button>
                                {/if}
                            </div>

                            <!-- Weekday Mini-Headers -->
                            <div
                                class="grid grid-cols-7 border-b border-[#eceef0] bg-white text-center text-[10px] font-bold text-[#8f8f8f] dark:border-neutral-800 dark:bg-neutral-900"
                            >
                                {#each weekDayShort as wd, idx (idx)}
                                    <div class="py-1">{wd}</div>
                                {/each}
                            </div>

                            <!-- Month Days Grid -->
                            <div
                                class="grid grid-cols-7 divide-x divide-y divide-[#f1f3f5] dark:divide-neutral-800/80"
                            >
                                {#each Array.from({ length: m.firstDayIndex }) as _, i (i)}
                                    <div
                                        class="h-8 bg-[#fafafa] dark:bg-neutral-950/40"
                                    ></div>
                                {/each}

                                {#each Array.from({ length: m.daysInMonth }, (_, i) => i + 1) as day (day)}
                                    {@const dateStr = formatYearMonthDay(
                                        year,
                                        m.monthNumber,
                                        day,
                                    )}
                                    {@const dayEvents =
                                        getEventsForDate(dateStr)}
                                    {@const peruHoliday =
                                        peruHolidaysByDate.get(dateStr) ?? null}
                                    {@const isToday = dateStr === todayLocal}
                                    {@const isSelected =
                                        selectedDate === dateStr}
                                    {@const inSchoolYear =
                                        isDateInSchoolYear(dateStr)}
                                    {@const primaryEvent = dayEvents[0] ?? null}
                                    {@const dayTooltip = [
                                        ...dayEvents.map((ev) => ev.title),
                                        ...(peruHoliday &&
                                        !dayEvents.some((ev) =>
                                            ev.title
                                                .toLowerCase()
                                                .includes(
                                                    peruHoliday.title
                                                        .toLowerCase()
                                                        .split(' ')[0],
                                                ),
                                        )
                                            ? [
                                                  `Feriado Nacional (Perú): ${peruHoliday.title}`,
                                              ]
                                            : []),
                                    ].join(' · ')}
                                    <button
                                        type="button"
                                        onclick={() =>
                                            handleDayClick(
                                                dateStr,
                                                dayEvents,
                                                peruHoliday,
                                            )}
                                        title={dayTooltip ||
                                            (!inSchoolYear
                                                ? `${dateStr} (Fuera del periodo lectivo)`
                                                : canModifyCalendar
                                                  ? `Agregar evento el ${dateStr}`
                                                  : dateStr)}
                                        class="relative flex h-8 items-center justify-center text-[11px] tabular-nums transition-colors {isToday
                                            ? 'bg-[#714B67] font-bold text-white'
                                            : primaryEvent
                                              ? getEventDayCellClass(
                                                    primaryEvent.event_type,
                                                )
                                              : peruHoliday
                                                ? getEventDayCellClass('HOLIDAY')
                                                : inSchoolYear
                                                  ? 'text-[#4c4c4c] hover:bg-[#f1f3f5] dark:text-neutral-300 dark:hover:bg-neutral-800'
                                                  : 'text-[#adb5bd] opacity-55 hover:bg-[#f8f9fa] dark:text-neutral-600'} {isSelected
                                            ? 'ring-2 ring-inset ring-[#00A09D]'
                                            : ''}"
                                    >
                                        <span>{day}</span>
                                        {#if dayEvents.length > 1 || (peruHoliday && dayEvents.length > 0)}
                                            <span
                                                class="absolute top-0.5 right-0.5 h-1.5 w-1.5 bg-rose-600"
                                            ></span>
                                        {/if}
                                    </button>
                                {/each}

                                {#each Array.from({ length: m.trailingBlanks }) as _, i (i)}
                                    <div
                                        class="h-8 bg-[#fafafa] dark:bg-neutral-950/40"
                                    ></div>
                                {/each}
                            </div>

                            <!-- Compact Month Events & National Holidays Preview -->
                            {#if m.totalItemsCount > 0}
                                {@const previewEvents = m.events.slice(0, 2)}
                                {@const remainingSlots = Math.max(
                                    0,
                                    2 - previewEvents.length,
                                )}
                                {@const previewHolidays =
                                    m.extraPeruHolidays.slice(
                                        0,
                                        remainingSlots,
                                    )}
                                <div
                                    class="mt-auto space-y-1 border-t border-[#eceef0] bg-[#fcfcfc] p-2 dark:border-neutral-800 dark:bg-neutral-900/60"
                                >
                                    {#each previewEvents as ev (ev.id)}
                                        <button
                                            type="button"
                                            onclick={() => openEditEvent(ev)}
                                            class="flex w-full items-center justify-between gap-1.5 px-1.5 py-0.5 text-left text-[10px] font-medium {getEventRibbonClass(
                                                ev.event_type,
                                            )}"
                                        >
                                            <span class="truncate">
                                                {ev.title}
                                            </span>
                                            <span
                                                class="shrink-0 font-mono text-[9px] opacity-80"
                                            >
                                                {ev.start_date.substring(8, 10)}
                                            </span>
                                        </button>
                                    {/each}
                                    {#each previewHolidays as ph (ph.date)}
                                        <button
                                            type="button"
                                            onclick={() =>
                                                (selectedDate = ph.date)}
                                            class="flex w-full items-center justify-between gap-1.5 px-1.5 py-0.5 text-left text-[10px] font-medium {getEventRibbonClass(
                                                'HOLIDAY',
                                            )}"
                                        >
                                            <span class="truncate">
                                                {ph.title}
                                            </span>
                                            <span
                                                class="shrink-0 font-mono text-[9px] opacity-80"
                                            >
                                                {ph.date.substring(8, 10)}
                                            </span>
                                        </button>
                                    {/each}
                                    {#if m.totalItemsCount > 2}
                                        <p
                                            class="px-1 text-[10px] font-semibold text-[#714B67]"
                                        >
                                            +{m.totalItemsCount - 2} más en {m.name}
                                        </p>
                                    {/if}
                                </div>
                            {/if}
                        </section>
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
                                        {#if canModifyCalendar}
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
                                        {:else}
                                            <span class="text-[11px] text-[#8f8f8f]">
                                                Solo lectura
                                            </span>
                                        {/if}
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
                        <dd class="font-semibold text-[#00A09D]">
                            {allEvents.length}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-[#6c757d]">Feriados Nacionales (PE)</dt>
                        <dd class="font-semibold text-rose-700 dark:text-rose-400">
                            {peruHolidays.length}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-[#6c757d]">Días de Vacaciones</dt>
                        <dd class="font-semibold text-[#007a78] dark:text-teal-400">
                            {vacationSummary.businessDays} lectivos
                        </dd>
                    </div>
                </dl>

                <div
                    class="mt-3 flex flex-wrap gap-2 border-t border-[#eceef0] pt-2.5 text-[10px] text-[#6c757d] dark:border-neutral-800"
                >
                    <span class="inline-flex items-center gap-1">
                        <span class="h-2.5 w-2.5 bg-rose-600"></span> Feriado PE
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="h-2.5 w-2.5 bg-[#00A09D]"></span> Vacaciones
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="h-2.5 w-2.5 bg-[#714B67]"></span> Hoy
                    </span>
                </div>
            </div>

            {#if selectedDate}
                <div
                    class="border border-[#dee2e6] bg-white p-3.5 dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div
                        class="flex items-center justify-between border-b border-[#eceef0] pb-2 dark:border-neutral-800"
                    >
                        <h2
                            class="text-xs font-bold uppercase tracking-wide text-[#4c4c4c] dark:text-neutral-200"
                        >
                            {formatLocalDate(selectedDate)}
                        </h2>
                        <button
                            type="button"
                            onclick={() => (selectedDate = null)}
                            class="text-[#6c757d] hover:text-[#212529]"
                            aria-label="Cerrar detalle del día"
                        >
                            <X class="h-3.5 w-3.5" />
                        </button>
                    </div>

                    {#if selectedDatePeruHoliday && selectedDateEvents.length === 0}
                        <div
                            class="mt-2.5 px-2.5 py-2 text-xs {getEventRibbonClass(
                                'HOLIDAY',
                            )}"
                        >
                            <p class="font-semibold">
                                {selectedDatePeruHoliday.title}
                            </p>
                            <p class="mt-0.5 text-[10px] opacity-80">
                                Feriado Nacional · Perú
                            </p>
                            {#if canModifyCalendar && isDateInSchoolYear(selectedDate)}
                                <button
                                    type="button"
                                    onclick={() =>
                                        openCreateEvent(selectedDate!, {
                                            title: selectedDatePeruHoliday.title,
                                            description:
                                                'Feriado nacional oficial del Perú',
                                            event_type: 'HOLIDAY',
                                            scope: 'NATIONAL',
                                        })}
                                    class="mt-2 bg-rose-700 px-2 py-1 text-[10px] font-semibold uppercase text-white hover:bg-rose-800"
                                >
                                    Registrar en calendario
                                </button>
                            {/if}
                        </div>
                    {/if}

                    {#if selectedDateEvents.length === 0 && !selectedDatePeruHoliday}
                        <p class="py-3 text-xs text-[#6c757d]">
                            Sin eventos registrados en esta fecha.
                        </p>
                    {:else if selectedDateEvents.length > 0}
                        <ul class="mt-2.5 space-y-2">
                            {#each selectedDateEvents as ev (ev.id)}
                                <li
                                    class="flex items-start justify-between gap-2 px-2 py-1.5 text-xs {getEventRibbonClass(
                                        ev.event_type,
                                    )}"
                                >
                                    <button
                                        type="button"
                                        disabled={!canModifyCalendar}
                                        onclick={() =>
                                            canModifyCalendar &&
                                            openEditEvent(ev)}
                                        class="min-w-0 flex-1 text-left disabled:cursor-default"
                                    >
                                        <p class="truncate font-semibold">
                                            {ev.title}
                                        </p>
                                        <p class="text-[10px] opacity-80">
                                            {getEventTypeLabel(ev.event_type)}
                                        </p>
                                    </button>
                                    {#if canModifyCalendar}
                                        <button
                                            type="button"
                                            onclick={() => (deletingEvent = ev)}
                                            aria-label="Eliminar evento"
                                            class="p-0.5 opacity-70 hover:opacity-100"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    {/if}
                                </li>
                            {/each}
                        </ul>
                    {/if}

                    {#if canModifyCalendar && isDateInSchoolYear(selectedDate)}
                        <button
                            type="button"
                            onclick={() => openCreateEvent(selectedDate!)}
                            class="mt-3 w-full border border-[#ced4da] bg-[#f8f9fa] px-2.5 py-1.5 text-xs font-semibold text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                        >
                            + Agregar evento este día
                        </button>
                    {/if}
                </div>
            {/if}

            <div
                class="border border-[#dee2e6] bg-white p-3.5 dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div
                    class="flex items-center justify-between border-b border-[#eceef0] pb-2 dark:border-neutral-800"
                >
                    <h2
                        class="text-xs font-bold uppercase tracking-wide text-[#4c4c4c] dark:text-neutral-200"
                    >
                        Vacaciones Institucionales
                    </h2>
                    {#if canModifyCalendar}
                        <button
                            type="button"
                            onclick={() => openVacationModal()}
                            class="text-[11px] font-semibold text-[#00A09D] hover:underline"
                        >
                            Configurar
                        </button>
                    {/if}
                </div>
                {#if vacationEvents.length === 0}
                    <p class="py-3 text-center text-xs text-[#6c757d]">
                        No hay periodos de vacaciones configurados.
                    </p>
                {:else}
                    <ul class="mt-2.5 space-y-2">
                        {#each vacationEvents as vac (vac.id)}
                            {@const counts = countDateRangeDays(
                                vac.start_date,
                                vac.end_date,
                            )}
                            <li
                                class="flex items-start justify-between gap-2 bg-[#e6f6f5] px-2.5 py-2 text-xs text-[#007a78] border-l-2 border-l-[#00A09D] dark:bg-teal-950/60 dark:text-teal-200"
                            >
                                <button
                                    type="button"
                                    disabled={!canModifyCalendar}
                                    onclick={() =>
                                        canModifyCalendar &&
                                        openVacationModal(vac)}
                                    class="min-w-0 flex-1 text-left disabled:cursor-default"
                                >
                                    <p class="truncate font-semibold">
                                        {vac.title}
                                    </p>
                                    <p class="text-[10px] opacity-85">
                                        {formatLocalDate(vac.start_date)} – {formatLocalDate(
                                            vac.end_date,
                                        )}
                                    </p>
                                    <p class="mt-0.5 text-[10px] font-medium">
                                        {counts.businessDays} días lectivos ({counts.totalDays}
                                        cal.)
                                    </p>
                                </button>
                                {#if canModifyCalendar}
                                    <button
                                        type="button"
                                        onclick={() => (deletingEvent = vac)}
                                        aria-label="Eliminar vacaciones"
                                        class="p-0.5 opacity-70 hover:text-rose-600 hover:opacity-100"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                {/if}
                            </li>
                        {/each}
                    </ul>
                {/if}
                {#if canModifyCalendar}
                    <button
                        type="button"
                        onclick={() => openVacationModal()}
                        class="mt-3 w-full border border-[#00A09D] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#00A09D] hover:bg-[#e6f6f5] dark:bg-neutral-800 dark:text-teal-400"
                    >
                        + Agregar periodo de vacaciones
                    </button>
                {/if}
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

<!-- Odoo 13 Dialog: Configurar Vacaciones Institucionales -->
{#if showVacationModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (showVacationModal = false)}
            class="fixed inset-0 bg-black/45"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            class="relative z-10 flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden border border-[#dee2e6] bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div
                class="flex shrink-0 items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-800/80"
            >
                <div>
                    <h3 class="text-sm font-bold text-[#212529] dark:text-white">
                        Configurar Vacaciones Institucionales
                    </h3>
                    <p class="text-[11px] text-[#6c757d]">
                        Año Escolar {selectedSchoolYear?.name ?? year} · Rango válido:
                        {formatLocalDate(yearMinDate)} al {formatLocalDate(
                            yearMaxDate,
                        )}
                    </p>
                </div>
                <button
                    type="button"
                    onclick={() => (showVacationModal = false)}
                >
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto p-5 space-y-5">
                <!-- Configured Vacation Periods -->
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <h4
                            class="text-xs font-bold uppercase tracking-wide text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Periodos Configurados ({vacationEvents.length})
                        </h4>
                        <span class="text-[11px] font-semibold text-[#007a78]">
                            Total: {vacationSummary.businessDays} días lectivos ({vacationSummary.totalDays}
                            calendario)
                        </span>
                    </div>

                    {#if vacationEvents.length === 0}
                        <div
                            class="border border-dashed border-[#ced4da] bg-[#f8f9fa] px-4 py-4 text-center text-xs text-[#6c757d] dark:border-neutral-700 dark:bg-neutral-800/50"
                        >
                            Aún no has configurado días de vacaciones para este
                            año escolar. Usa una plantilla rápida o completa el
                            formulario inferior.
                        </div>
                    {:else}
                        <div
                            class="divide-y divide-[#eceef0] border border-[#dee2e6] dark:divide-neutral-800 dark:border-neutral-800"
                        >
                            {#each vacationEvents as vac (vac.id)}
                                {@const counts = countDateRangeDays(
                                    vac.start_date,
                                    vac.end_date,
                                )}
                                <div
                                    class="flex items-center justify-between gap-3 px-3 py-2 text-xs {editingVacation?.id ===
                                    vac.id
                                        ? 'bg-[#e6f6f5]/70 dark:bg-teal-950/40'
                                        : 'bg-white dark:bg-neutral-900'}"
                                >
                                    <div class="min-w-0">
                                        <p
                                            class="truncate font-semibold text-[#212529] dark:text-white"
                                        >
                                            {vac.title}
                                        </p>
                                        <p class="text-[11px] text-[#6c757d]">
                                            {formatLocalDate(vac.start_date)} – {formatLocalDate(
                                                vac.end_date,
                                            )} ·
                                            <strong class="text-[#007a78]">
                                                {counts.businessDays} días lectivos
                                            </strong>
                                            ({counts.totalDays} días cal.)
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1">
                                        <button
                                            type="button"
                                            onclick={() => openVacationModal(vac)}
                                            title="Editar periodo"
                                            class="p-1 text-[#6c757d] hover:bg-[#e9ecef] hover:text-[#00A09D]"
                                        >
                                            <Pencil class="h-3.5 w-3.5" />
                                        </button>
                                        <button
                                            type="button"
                                            onclick={() => (deletingEvent = vac)}
                                            title="Eliminar periodo"
                                            class="p-1 text-[#6c757d] hover:bg-rose-50 hover:text-rose-600"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </div>
                            {/each}
                        </div>
                    {/if}
                </div>

                <!-- Create / Edit Vacation Form -->
                <form
                    onsubmit={handleSaveVacation}
                    class="space-y-3.5 border-t border-[#dee2e6] pt-4 dark:border-neutral-800"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4
                            class="text-xs font-bold uppercase tracking-wide text-[#4c4c4c] dark:text-neutral-300"
                        >
                            {editingVacation
                                ? 'Editar Periodo de Vacaciones'
                                : 'Nuevo Periodo de Vacaciones'}
                        </h4>

                        {#if !editingVacation}
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[10px] text-[#6c757d]">
                                    Plantillas:
                                </span>
                                <button
                                    type="button"
                                    onclick={() => applyVacationPreset('may')}
                                    class="border border-[#ced4da] bg-[#f8f9fa] px-2 py-0.5 text-[11px] font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                                >
                                    Receso Mayo
                                </button>
                                <button
                                    type="button"
                                    onclick={() => applyVacationPreset('midyear')}
                                    class="border border-[#ced4da] bg-[#f8f9fa] px-2 py-0.5 text-[11px] font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                                >
                                    Medio Año (Jul)
                                </button>
                                <button
                                    type="button"
                                    onclick={() => applyVacationPreset('october')}
                                    class="border border-[#ced4da] bg-[#f8f9fa] px-2 py-0.5 text-[11px] font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                                >
                                    Receso Octubre
                                </button>
                            </div>
                        {/if}
                    </div>

                    <div>
                        <label
                            for="vac-title"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Nombre del Periodo *
                        </label>
                        <input
                            id="vac-title"
                            type="text"
                            required
                            placeholder="EJ. VACACIONES DE MEDIO AÑO"
                            bind:value={vacationForm.title}
                            oninput={(e) =>
                                (vacationForm.title =
                                    e.currentTarget.value.toUpperCase())}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                        {#if vacationForm.errors.title}
                            <p class="mt-1 text-xs text-rose-600">
                                {vacationForm.errors.title}
                            </p>
                        {/if}
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label
                                for="vac-start"
                                class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                            >
                                Fecha Inicio *
                            </label>
                            <input
                                id="vac-start"
                                type="date"
                                required
                                min={yearMinDate}
                                max={yearMaxDate}
                                value={vacationForm.start_date}
                                oninput={handleVacationStartChange}
                                class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                            />
                            {#if vacationForm.errors.start_date}
                                <p class="mt-1 text-xs text-rose-600">
                                    {vacationForm.errors.start_date}
                                </p>
                            {/if}
                        </div>
                        <div>
                            <label
                                for="vac-end"
                                class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                            >
                                Fecha Fin *
                            </label>
                            <input
                                id="vac-end"
                                type="date"
                                required
                                min={vacationForm.start_date || yearMinDate}
                                max={yearMaxDate}
                                bind:value={vacationForm.end_date}
                                class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                            />
                            {#if vacationForm.errors.end_date}
                                <p class="mt-1 text-xs text-rose-600">
                                    {vacationForm.errors.end_date}
                                </p>
                            {/if}
                        </div>
                    </div>

                    {#if vacationFormDays.totalDays > 0}
                        <div
                            class="border-l-2 border-l-[#00A09D] bg-[#e6f6f5] px-3 py-2 text-xs text-[#007a78] dark:bg-teal-950/60 dark:text-teal-200"
                        >
                            Duración seleccionada:
                            <strong>
                                {vacationFormDays.totalDays} días calendario
                            </strong>
                            ({vacationFormDays.businessDays} días lectivos de lunes
                            a viernes).
                        </div>
                    {/if}

                    <div>
                        <label
                            for="vac-desc"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Descripción (opcional)
                        </label>
                        <textarea
                            id="vac-desc"
                            rows="2"
                            bind:value={vacationForm.description}
                            oninput={(e) =>
                                (vacationForm.description =
                                    e.currentTarget.value.toUpperCase())}
                            placeholder="NOTAS O RESOLUCIÓN INSTITUCIONAL DEL RECESO ESCOLAR..."
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        ></textarea>
                    </div>

                    <label
                        class="flex items-center gap-2 text-xs text-[#4c4c4c] dark:text-neutral-300"
                    >
                        <input
                            type="checkbox"
                            bind:checked={vacationForm.affects_attendance}
                            class="h-3.5 w-3.5 accent-[#00A09D]"
                        />
                        <span>
                            Suspender control de asistencia durante estas
                            vacaciones
                        </span>
                    </label>

                    <div
                        class="flex flex-wrap items-center gap-2 border-t border-[#dee2e6] pt-3.5 dark:border-neutral-800"
                    >
                        <button
                            type="submit"
                            disabled={vacationForm.processing}
                            class="bg-[#00A09D] px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-[#008784] disabled:opacity-60"
                        >
                            {vacationForm.processing
                                ? 'Guardando...'
                                : editingVacation
                                  ? 'Actualizar Vacaciones'
                                  : 'Guardar Vacaciones'}
                        </button>
                        {#if editingVacation}
                            <button
                                type="button"
                                onclick={resetVacationForm}
                                class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa]"
                            >
                                Nuevo Periodo
                            </button>
                        {/if}
                        <button
                            type="button"
                            onclick={() => (showVacationModal = false)}
                            class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa]"
                        >
                            Cerrar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
{/if}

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
                        oninput={(e) =>
                            (eventForm.title =
                                e.currentTarget.value.toUpperCase())}
                        class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                    />
                    {#if eventForm.errors.title}
                        <p class="mt-1 text-xs text-rose-600">
                            {eventForm.errors.title}
                        </p>
                    {/if}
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
                            min={yearMinDate}
                            max={yearMaxDate}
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
                            min={eventForm.start_date || yearMinDate}
                            max={yearMaxDate}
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
                            {#if eventForm.errors.start_time}
                                <p class="mt-1 text-xs text-rose-600">
                                    {eventForm.errors.start_time}
                                </p>
                            {/if}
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
                        oninput={(e) =>
                            (eventForm.description =
                                e.currentTarget.value.toUpperCase())}
                        class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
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
