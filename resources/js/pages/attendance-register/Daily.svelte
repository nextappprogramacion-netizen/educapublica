<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import CalendarClock from '@lucide/svelte/icons/calendar-clock';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Download from '@lucide/svelte/icons/download';
    import Eye from '@lucide/svelte/icons/eye';
    import RotateCcw from '@lucide/svelte/icons/rotate-ccw';
    import Search from '@lucide/svelte/icons/search';
    import UserX from '@lucide/svelte/icons/user-x';
    import { onMount } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import StudentAvatar from '@/components/students/StudentAvatar.svelte';
    import AttendanceStatusBadge from '@/modules/attendance-register/components/AttendanceStatusBadge.svelte';
    import type {
        DailyAttendanceRow,
        DailySummaryStats,
        FilterCatalogs,
        SelectOption,
    } from '@/modules/attendance-register/types/attendance-register.types';
    import attendanceRegister from '@/routes/attendance-register';
    import type { PaginatedData } from '@/types';

    let {
        date,
        is_school_day,
        non_school_reason,
        records,
        summary,
        catalogs,
        filters = {},
        statusOptions = [],
        incidentTypeOptions = [],
        permissions,
    }: {
        date: string;
        is_school_day: boolean;
        non_school_reason: string | null;
        records: PaginatedData<DailyAttendanceRow>;
        summary: DailySummaryStats;
        catalogs: FilterCatalogs;
        filters: Record<string, any>;
        statusOptions: SelectOption[];
        incidentTypeOptions: SelectOption[];
        permissions: {
            canViewStudent: boolean;
            canViewHistory: boolean;
            canCorrect: boolean;
            canCreateJustification: boolean;
            canExport: boolean;
        };
    } = $props();

    const flash = $derived(
        page.props.flash as { success?: string; error?: string } | undefined,
    );

    let search = $state<string>(filters.search || '');
    let selectedDate = $state<string>(filters.date || date);
    let selectedYearId = $state<string>(
        filters.school_year_id
            ? String(filters.school_year_id)
            : catalogs.selectedYear
              ? String(catalogs.selectedYear.id)
              : '',
    );
    let selectedLevelId = $state<string>(
        filters.educational_level_id ? String(filters.educational_level_id) : '',
    );
    let selectedClassroomId = $state<string>(
        filters.classroom_id ? String(filters.classroom_id) : '',
    );
    let selectedShiftId = $state<string>(
        filters.shift_id ? String(filters.shift_id) : '',
    );
    let selectedStatus = $state<string>(filters.attendance_status || '');
    let selectedIncidentType = $state<string>(filters.incident_type || '');
    let sortBy = $state<string>(filters.sort_by || 'student');
    let sortDir = $state<'asc' | 'desc'>(filters.sort_dir === 'desc' ? 'desc' : 'asc');
    let sortAnnouncement = $state('');

    let tableContainerEl = $state<HTMLDivElement | null>(null);
    let dynamicPerPage = $state<number>(
        Number(filters.per_page) || records.per_page || 20,
    );

    const filteredClassrooms = $derived(
        selectedLevelId
            ? catalogs.classrooms.filter(
                  (c) => String(c.educational_level_id) === selectedLevelId,
              )
            : catalogs.classrooms,
    );

    const prevLink = $derived(
        records.links.find(
            (l) => l.label.includes('Previous') || l.label.includes('Anterior'),
        )?.url ?? null,
    );
    const nextLink = $derived(
        records.links.find(
            (l) => l.label.includes('Next') || l.label.includes('Siguiente'),
        )?.url ?? null,
    );

    function currentFilterParams(overridePerPage?: number): Record<string, any> {
        return {
            date: selectedDate || undefined,
            school_year_id: selectedYearId || undefined,
            educational_level_id: selectedLevelId || undefined,
            classroom_id: selectedClassroomId || undefined,
            shift_id: selectedShiftId || undefined,
            attendance_status: selectedStatus || undefined,
            incident_type: selectedIncidentType || undefined,
            search: search.trim() || undefined,
            sort_by: sortBy !== 'student' ? sortBy : undefined,
            sort_dir: sortDir !== 'asc' ? sortDir : undefined,
            per_page: overridePerPage ?? dynamicPerPage,
        };
    }

    function applyFilters() {
        router.get(attendanceRegister.daily.url(), currentFilterParams(), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    function resetFilters() {
        search = '';
        selectedLevelId = '';
        selectedClassroomId = '';
        selectedShiftId = '';
        selectedStatus = '';
        selectedIncidentType = '';
        sortBy = 'student';
        sortDir = 'asc';
        applyFilters();
    }

    function toggleSort(column: string, label: string) {
        if (sortBy === column) {
            sortDir = sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            sortBy = column;
            sortDir = 'asc';
        }
        sortAnnouncement = `Ordenado por ${label}, ${sortDir === 'asc' ? 'ascendente' : 'descendente'}`;
        applyFilters();
    }

    function computeOptimalPerPage(): number {
        if (!tableContainerEl) return dynamicPerPage;
        const containerHeight = tableContainerEl.clientHeight;
        if (containerHeight <= 40) return 5;

        const thead = tableContainerEl.querySelector('thead');
        const firstRow = tableContainerEl.querySelector('tbody tr');
        const headerHeight = thead ? thead.getBoundingClientRect().height : 38;
        const rowHeight =
            firstRow && records.data.length > 0
                ? Math.max(40, firstRow.getBoundingClientRect().height)
                : 48;

        const available = containerHeight - headerHeight;
        return Math.max(5, Math.min(50, Math.floor(available / rowHeight)));
    }

    function syncPerPageToViewport() {
        if (!tableContainerEl) return;
        const optimal = computeOptimalPerPage();
        if (optimal === dynamicPerPage && optimal === records.per_page) return;

        dynamicPerPage = optimal;
        router.get(attendanceRegister.daily.url(), currentFilterParams(optimal), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    onMount(() => {
        if (!tableContainerEl) return;
        let resizeTimer: ReturnType<typeof setTimeout> | null = null;
        resizeTimer = setTimeout(syncPerPageToViewport, 80);

        const observer = new ResizeObserver(() => {
            if (resizeTimer) clearTimeout(resizeTimer);
            resizeTimer = setTimeout(syncPerPageToViewport, 150);
        });
        observer.observe(tableContainerEl);

        return () => {
            if (resizeTimer) clearTimeout(resizeTimer);
            observer.disconnect();
        };
    });

    function exportUrl(format: 'xlsx' | 'csv' | 'pdf'): string {
        return attendanceRegister.reports.export.url({
            query: {
                ...currentFilterParams(),
                report_type: 'daily',
                format,
            },
        });
    }
</script>

<AppHead title="Registro Diario de Asistencia" />

<p role="status" class="sr-only-status">{sortAnnouncement}</p>

<div class="flex h-[calc(100dvh-3rem)] min-h-0 flex-col bg-white text-[#212529] dark:bg-neutral-950 dark:text-neutral-100">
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

    <!-- Odoo 13 Control Panel -->
    <div class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-[16px] font-bold tracking-tight text-[#212529] dark:text-white">
                    Registro Diario de Asistencia
                </h1>
                <span class="border border-[#dee2e6] bg-[#f8f9fa] px-2 py-0.5 font-mono text-[11px] font-semibold text-[#4c4c4c] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300">
                    {date}
                </span>
                {#if !is_school_day}
                    <span class="border border-amber-300 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 uppercase">
                        No Lectivo: {non_school_reason}
                    </span>
                {/if}
            </div>

            <!-- Search + Export + Pager -->
            <div class="flex flex-wrap items-center gap-2">
                <form
                    onsubmit={(e) => {
                        e.preventDefault();
                        applyFilters();
                    }}
                    class="relative w-64 sm:w-72"
                >
                    <input
                        type="search"
                        bind:value={search}
                        placeholder="Buscar código, DNI o apellidos..."
                        class="h-8 w-full border border-[#ced4da] bg-white pr-8 pl-2.5 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
                    />
                    <button
                        type="submit"
                        aria-label="Buscar alumno"
                        class="absolute top-0 right-0 flex h-8 w-8 items-center justify-center text-[#6c757d] hover:text-[#00A09D]"
                    >
                        <Search class="size-3.5" />
                    </button>
                </form>

                {#if permissions.canExport}
                    <div class="inline-flex items-center border border-[#ced4da] bg-white dark:border-neutral-700 dark:bg-neutral-900">
                        <a
                            href={exportUrl('xlsx')}
                            class="inline-flex h-8 items-center gap-1 border-r border-[#ced4da] px-2.5 text-[11px] font-semibold text-[#4c4c4c] hover:bg-[#e6f6f5] hover:text-[#007a78] dark:border-neutral-700 dark:text-neutral-200"
                            title="Exportar Excel"
                        >
                            <Download class="size-3" />
                            XLSX
                        </a>
                        <a
                            href={exportUrl('csv')}
                            class="inline-flex h-8 items-center border-r border-[#ced4da] px-2 text-[11px] font-semibold text-[#4c4c4c] hover:bg-[#e6f6f5] hover:text-[#007a78] dark:border-neutral-700 dark:text-neutral-200"
                            title="Exportar CSV"
                        >
                            CSV
                        </a>
                        <a
                            href={exportUrl('pdf')}
                            class="inline-flex h-8 items-center px-2 text-[11px] font-semibold text-[#714B67] hover:bg-[#f6f1f5] dark:text-purple-300"
                            title="Exportar PDF"
                        >
                            PDF
                        </a>
                    </div>
                {/if}

                <!-- Odoo Pager -->
                <div class="flex items-center gap-1.5 text-[12px] text-[#4c4c4c] dark:text-neutral-300">
                    <span class="font-mono">
                        {records.from ?? 0}-{records.to ?? 0} / {records.total}
                    </span>
                    <div class="inline-flex border border-[#ced4da] dark:border-neutral-700">
                        <button
                            type="button"
                            disabled={!prevLink}
                            onclick={() => prevLink && router.visit(prevLink, { preserveState: true, preserveScroll: true })}
                            aria-label="Página anterior"
                            class="flex h-7 w-7 items-center justify-center border-r border-[#ced4da] bg-white hover:bg-[#f8f9fa] disabled:opacity-40 dark:border-neutral-700 dark:bg-neutral-900"
                        >
                            <ChevronLeft class="size-3.5" />
                        </button>
                        <button
                            type="button"
                            disabled={!nextLink}
                            onclick={() => nextLink && router.visit(nextLink, { preserveState: true, preserveScroll: true })}
                            aria-label="Página siguiente"
                            class="flex h-7 w-7 items-center justify-center bg-white hover:bg-[#f8f9fa] disabled:opacity-40 dark:bg-neutral-900"
                        >
                            <ChevronRight class="size-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Combinable Filters Row -->
        <div class="mt-2 grid grid-cols-2 gap-1.5 sm:grid-cols-4 lg:grid-cols-8">
            <input
                type="date"
                aria-label="Fecha"
                bind:value={selectedDate}
                onchange={applyFilters}
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
            />

            <select
                aria-label="Año escolar"
                bind:value={selectedYearId}
                onchange={applyFilters}
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
            >
                {#each catalogs.schoolYears as sy (sy.id)}
                    <option value={String(sy.id)}>Año {sy.name}</option>
                {/each}
            </select>

            <select
                aria-label="Nivel educativo"
                bind:value={selectedLevelId}
                onchange={() => {
                    selectedClassroomId = '';
                    applyFilters();
                }}
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
            >
                <option value="">Nivel: Todos</option>
                {#each catalogs.levels as lvl (lvl.id)}
                    <option value={String(lvl.id)}>{lvl.name}</option>
                {/each}
            </select>

            <select
                aria-label="Grado y sección"
                bind:value={selectedClassroomId}
                onchange={applyFilters}
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
            >
                <option value="">Aula: Todas</option>
                {#each filteredClassrooms as cls (cls.id)}
                    <option value={String(cls.id)}>{cls.grade} "{cls.section}"</option>
                {/each}
            </select>

            <select
                aria-label="Turno escolar"
                bind:value={selectedShiftId}
                onchange={applyFilters}
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
            >
                <option value="">Turno: Todos</option>
                {#each catalogs.shifts as sh (sh.id)}
                    <option value={String(sh.id)}>{sh.name}</option>
                {/each}
            </select>

            <select
                aria-label="Estado de asistencia"
                bind:value={selectedStatus}
                onchange={applyFilters}
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
            >
                <option value="">Estado: Todos</option>
                {#each statusOptions as opt (opt.value)}
                    <option value={opt.value}>{opt.label}</option>
                {/each}
            </select>

            <select
                aria-label="Tipo de incidencia"
                bind:value={selectedIncidentType}
                onchange={applyFilters}
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
            >
                <option value="">Incidencia: Todas</option>
                {#each incidentTypeOptions as opt (opt.value)}
                    <option value={opt.value}>{opt.label}</option>
                {/each}
            </select>

            <button
                type="button"
                onclick={resetFilters}
                class="inline-flex h-7 items-center justify-center gap-1 border border-[#ced4da] bg-[#f8f9fa] px-2 text-[11px] font-medium text-[#4c4c4c] hover:bg-[#e9ecef] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
            >
                <RotateCcw class="size-3" />
                Restablecer
            </button>
        </div>

        <!-- Quick Summary Strip -->
        <div class="mt-2 flex flex-wrap items-center gap-3 border-t border-[#eceef0] pt-1.5 text-[11px] text-[#6c757d] dark:border-neutral-800">
            <span>Matriculados: <strong class="font-mono text-[#212529] dark:text-white">{summary.total_enrolled}</strong></span>
            <span>·</span>
            <span>Ingresos: <strong class="font-mono text-emerald-700">{summary.with_entry}</strong></span>
            <span>·</span>
            <span>Dentro: <strong class="font-mono text-[#007a78]">{summary.currently_inside}</strong></span>
            <span>·</span>
            <span>Salidas: <strong class="font-mono text-sky-700">{summary.with_exit}</strong></span>
            <span>·</span>
            <span>Tardanzas: <strong class="font-mono text-amber-700">{summary.tardy_count}</strong></span>
            <span>·</span>
            <span>Ausentes: <strong class="font-mono text-red-700">{summary.absent_count}</strong></span>
            <span>·</span>
            <span>Justificados: <strong class="font-mono text-[#714B67]">{summary.justified_count}</strong></span>
        </div>
    </div>

    <!-- Full-Viewport Table Container (Hidden Right Scrollbar + Dynamic per_page) -->
    <div
        bind:this={tableContainerEl}
        class="min-h-0 flex-1 overflow-y-auto bg-white [scrollbar-width:none] [&::-webkit-scrollbar]:hidden dark:bg-neutral-900"
    >
        <!-- svelte-ignore a11y_no_noninteractive_tabindex -->
        <div
            tabindex="0"
            role="region"
            aria-labelledby="daily-register-caption"
            class="overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
        >
            <table class="w-full min-w-[980px] border-collapse text-left text-[13px]">
                <caption id="daily-register-caption" class="sr-only">
                    Registro diario de asistencia escolar del {date}
                </caption>
                <thead class="sticky top-0 z-10">
                    <tr class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-200">
                        <th
                            scope="col"
                            aria-sort={sortBy === 'code'
                                ? sortDir === 'asc'
                                    ? 'ascending'
                                    : 'descending'
                                : undefined}
                            class="sortable-th"
                        >
                            <button
                                type="button"
                                onclick={() => toggleSort('code', 'Código')}
                                class="flex w-full items-center gap-1.5 px-3 py-2.5 text-left font-bold hover:text-[#00A09D]"
                            >
                                <span>Código</span>
                                <span aria-hidden="true" class="sort-indicator"></span>
                            </button>
                        </th>
                        <th
                            scope="col"
                            aria-sort={sortBy === 'student'
                                ? sortDir === 'asc'
                                    ? 'ascending'
                                    : 'descending'
                                : undefined}
                            class="sortable-th"
                        >
                            <button
                                type="button"
                                onclick={() => toggleSort('student', 'Alumno')}
                                class="flex w-full items-center gap-1.5 px-3 py-2.5 text-left font-bold hover:text-[#00A09D]"
                            >
                                <span>Nombres y Apellidos</span>
                                <span aria-hidden="true" class="sort-indicator"></span>
                            </button>
                        </th>
                        <th scope="col" class="px-3 py-2.5 font-bold">Nivel</th>
                        <th scope="col" class="px-3 py-2.5 font-bold">Grado</th>
                        <th scope="col" class="px-3 py-2.5 font-bold">Sección</th>
                        <th
                            scope="col"
                            aria-sort={sortBy === 'entry_time'
                                ? sortDir === 'asc'
                                    ? 'ascending'
                                    : 'descending'
                                : undefined}
                            class="sortable-th"
                        >
                            <button
                                type="button"
                                onclick={() => toggleSort('entry_time', 'Hora de ingreso')}
                                class="flex w-full items-center gap-1.5 px-3 py-2.5 text-left font-bold hover:text-[#00A09D]"
                            >
                                <span>Ingreso</span>
                                <span aria-hidden="true" class="sort-indicator"></span>
                            </button>
                        </th>
                        <th scope="col" class="px-3 py-2.5 font-bold">Salida</th>
                        <th
                            scope="col"
                            aria-sort={sortBy === 'status'
                                ? sortDir === 'asc'
                                    ? 'ascending'
                                    : 'descending'
                                : undefined}
                            class="sortable-th"
                        >
                            <button
                                type="button"
                                onclick={() => toggleSort('status', 'Estado')}
                                class="flex w-full items-center gap-1.5 px-3 py-2.5 text-left font-bold hover:text-[#00A09D]"
                            >
                                <span>Estado</span>
                                <span aria-hidden="true" class="sort-indicator"></span>
                            </button>
                        </th>
                        <th scope="col" class="px-3 py-2.5 font-bold">Observaciones</th>
                        <th scope="col" class="px-3 py-2.5 text-right font-bold">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eceef0] dark:divide-neutral-800">
                    {#each records.data as row (row.student_id)}
                        <tr class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60 dark:even:bg-neutral-900/60 dark:hover:bg-neutral-800/50">
                            <td class="px-3 py-2 font-mono text-[12px] font-semibold text-[#00A09D]">
                                {row.student_code}
                            </td>
                            <th scope="row" class="px-3 py-2 font-normal text-[#212529] dark:text-white">
                                <div class="flex items-center gap-2.5">
                                    <StudentAvatar
                                        src={row.photo_url}
                                        name={row.full_name}
                                        size="sm"
                                    />
                                    <div class="min-w-0">
                                        <Link
                                            href={attendanceRegister.students.show.url(
                                                { student: row.student_id },
                                                { query: { date: selectedDate } },
                                            )}
                                            class="font-semibold text-[#212529] hover:text-[#00A09D] dark:text-white"
                                        >
                                            {row.last_name}, {row.first_name}
                                        </Link>
                                        <div class="text-[11px] text-[#6c757d]">Turno {row.shift_name}</div>
                                    </div>
                                </div>
                            </th>
                            <td class="px-3 py-2 whitespace-nowrap text-[12px] text-[#4c4c4c] dark:text-neutral-300">
                                {row.level_name}
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap text-[12px] font-medium">
                                {row.grade}
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap text-[12px] font-semibold text-[#714B67] dark:text-purple-300">
                                "{row.section}"
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap font-mono text-[12px] font-semibold">
                                {#if row.entry_time}
                                    <span class={row.is_tardy ? 'text-amber-700 dark:text-amber-400' : 'text-emerald-700 dark:text-emerald-400'}>
                                        {row.entry_time}
                                    </span>
                                {:else}
                                    <span class="text-[#adb5bd]">—</span>
                                {/if}
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap font-mono text-[12px]">
                                {#if row.exit_time}
                                    <span class="text-sky-700 dark:text-sky-400">{row.exit_time}</span>
                                {:else}
                                    <span class="text-[#adb5bd]">—</span>
                                {/if}
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap">
                                <AttendanceStatusBadge
                                    status={row.attendance_status}
                                    label={row.attendance_status_label}
                                />
                            </td>
                            <td class="max-w-[230px] truncate px-3 py-2 text-[12px] text-[#6c757d]" title={row.observations}>
                                {row.observations || '—'}
                            </td>
                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    {#if permissions.canViewStudent}
                                        <Link
                                            href={attendanceRegister.students.show.url(
                                                { student: row.student_id },
                                                { query: { date: selectedDate } },
                                            )}
                                            class="inline-flex items-center gap-1 border border-[#ced4da] bg-white px-2 py-0.5 text-[11px] font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                                        >
                                            <Eye class="size-3" />
                                            Día
                                        </Link>
                                    {/if}
                                    {#if permissions.canViewHistory}
                                        <Link
                                            href={attendanceRegister.students.history.url({
                                                student: row.student_id,
                                            })}
                                            class="inline-flex items-center gap-1 border border-[#ced4da] bg-white px-2 py-0.5 text-[11px] font-medium text-[#714B67] hover:border-[#714B67] hover:bg-[#f6f1f5] dark:border-neutral-700 dark:bg-neutral-800 dark:text-purple-300"
                                            title="Historial individual"
                                        >
                                            <CalendarClock class="size-3" />
                                            Historial
                                        </Link>
                                    {/if}
                                </div>
                            </td>
                        </tr>
                    {:else}
                        <tr>
                            <td colspan="10" class="px-4 py-12 text-center text-[12px] text-[#6c757d]">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <UserX class="size-6 opacity-40" />
                                    <p>No se encontraron registros de asistencia con los filtros aplicados.</p>
                                </div>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .sr-only-status {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip-path: inset(50%);
        white-space: nowrap;
    }

    .sortable-th {
        padding: 0;
    }

    .sort-indicator::before {
        content: '↕';
        font-size: 0.7rem;
        opacity: 0.4;
    }

    th[aria-sort='ascending'] .sort-indicator::before {
        content: '↑';
        opacity: 1;
        color: #00a09d;
    }

    th[aria-sort='descending'] .sort-indicator::before {
        content: '↓';
        opacity: 1;
        color: #00a09d;
    }
</style>
