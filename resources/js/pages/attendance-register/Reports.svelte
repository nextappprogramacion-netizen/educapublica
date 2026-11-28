<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import Download from '@lucide/svelte/icons/download';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import AppHead from '@/components/AppHead.svelte';
    import type { FilterCatalogs } from '@/modules/attendance-register/types/attendance-register.types';
    import attendanceRegister from '@/routes/attendance-register';

    let {
        report,
        filters = {},
        catalogs,
        students = [],
        permissions,
    }: {
        report: {
            type: string;
            title: string;
            headings: string[];
            rows: Array<Record<string, any>>;
            school_year?: string;
        };
        filters: Record<string, any>;
        catalogs: FilterCatalogs;
        students: Array<{
            id: number;
            code: string;
            first_name: string;
            last_name: string;
        }>;
        permissions: { canExport: boolean };
    } = $props();

    let reportType = $state<string>(filters.report_type || report.type || 'daily');
    let selectedYearId = $state<string>(
        filters.school_year_id
            ? String(filters.school_year_id)
            : catalogs.selectedYear
              ? String(catalogs.selectedYear.id)
              : '',
    );
    let dateVal = $state<string>(
        filters.date || new Date().toISOString().slice(0, 10),
    );
    let monthVal = $state<string>(
        filters.month || new Date().toISOString().slice(0, 7),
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
    let selectedStudentId = $state<string>(
        filters.student_id
            ? String(filters.student_id)
            : students[0]
              ? String(students[0].id)
              : '',
    );

    const reportTabs = [
        { key: 'daily', label: 'Reporte Diario' },
        { key: 'monthly', label: 'Reporte Mensual' },
        { key: 'section', label: 'Por Sección' },
        { key: 'level', label: 'Por Nivel Educativo' },
        { key: 'individual', label: 'Individual por Alumno' },
    ];

    const filteredClassrooms = $derived(
        selectedLevelId
            ? catalogs.classrooms.filter(
                  (c) => String(c.educational_level_id) === selectedLevelId,
              )
            : catalogs.classrooms,
    );

    function currentParams(): Record<string, any> {
        return {
            report_type: reportType,
            school_year_id: selectedYearId || undefined,
            date: ['daily', 'section', 'level'].includes(reportType)
                ? dateVal
                : undefined,
            month: ['monthly', 'individual'].includes(reportType)
                ? monthVal
                : undefined,
            period_type: reportType === 'individual' ? 'monthly' : undefined,
            educational_level_id:
                reportType !== 'individual' && selectedLevelId
                    ? selectedLevelId
                    : undefined,
            classroom_id:
                reportType !== 'individual' && selectedClassroomId
                    ? selectedClassroomId
                    : undefined,
            shift_id:
                reportType !== 'individual' && selectedShiftId
                    ? selectedShiftId
                    : undefined,
            student_id:
                reportType === 'individual' && selectedStudentId
                    ? selectedStudentId
                    : undefined,
        };
    }

    function applyFilters() {
        router.get(attendanceRegister.reports.index.url(), currentParams(), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    function selectTab(key: string) {
        reportType = key;
        applyFilters();
    }

    function exportHref(format: 'xlsx' | 'csv' | 'pdf'): string {
        return attendanceRegister.reports.export.url({
            query: {
                ...currentParams(),
                format,
            },
        });
    }
</script>

<AppHead title="Reportes y Exportación de Asistencia" />

<div class="flex h-[calc(100dvh-3rem)] min-h-0 flex-col bg-white text-[#212529] dark:bg-neutral-950 dark:text-neutral-100">
    <!-- Control Panel -->
    <div class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <FileSpreadsheet class="size-4 text-[#00A09D]" />
                <h1 class="text-[16px] font-bold text-[#212529] dark:text-white">
                    Centro de Reportes y Exportación
                </h1>
            </div>

            {#if permissions.canExport}
                <div class="flex items-center gap-1.5">
                    <a
                        href={exportHref('xlsx')}
                        class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-3 text-[12px] font-semibold text-white hover:bg-[#008885]"
                    >
                        <Download class="size-3.5" />
                        Excel (.xlsx)
                    </a>
                    <a
                        href={exportHref('csv')}
                        class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D]"
                    >
                        <Download class="size-3.5" />
                        CSV (.csv)
                    </a>
                    <a
                        href={exportHref('pdf')}
                        class="inline-flex h-8 items-center gap-1.5 bg-[#714B67] px-3 text-[12px] font-semibold text-white hover:bg-[#5d3d55]"
                    >
                        <Download class="size-3.5" />
                        PDF (.pdf)
                    </a>
                </div>
            {/if}
        </div>

        <!-- Report Type Selector Tabs -->
        <div class="mt-2.5 flex flex-wrap border-b border-[#dee2e6]">
            {#each reportTabs as tab (tab.key)}
                <button
                    type="button"
                    onclick={() => selectTab(tab.key)}
                    class="px-3.5 py-1.5 text-[12px] font-semibold transition-colors {reportType === tab.key
                        ? 'border-b-2 border-[#00A09D] bg-[#e6f6f5]/50 text-[#007a78]'
                        : 'text-[#6c757d] hover:text-[#212529]'}"
                >
                    {tab.label}
                </button>
            {/each}
        </div>

        <!-- Contextual Filters -->
        <div class="mt-2.5 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
            <select
                aria-label="Año escolar"
                bind:value={selectedYearId}
                onchange={applyFilters}
                class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none"
            >
                {#each catalogs.schoolYears as sy (sy.id)}
                    <option value={String(sy.id)}>Año {sy.name}</option>
                {/each}
            </select>

            {#if ['daily', 'section', 'level'].includes(reportType)}
                <input
                    type="date"
                    aria-label="Fecha"
                    bind:value={dateVal}
                    onchange={applyFilters}
                    class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px]"
                />
            {/if}

            {#if ['monthly', 'individual'].includes(reportType)}
                <input
                    type="month"
                    aria-label="Mes"
                    bind:value={monthVal}
                    onchange={applyFilters}
                    class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px]"
                />
            {/if}

            {#if reportType === 'individual'}
                <select
                    aria-label="Alumno"
                    bind:value={selectedStudentId}
                    onchange={applyFilters}
                    class="col-span-2 h-8 border border-[#ced4da] bg-white px-2 text-[12px]"
                >
                    {#each students as st (st.id)}
                        <option value={String(st.id)}>
                            {st.last_name}, {st.first_name} ({st.code})
                        </option>
                    {/each}
                </select>
            {:else}
                <select
                    aria-label="Nivel educativo"
                    bind:value={selectedLevelId}
                    onchange={() => {
                        selectedClassroomId = '';
                        applyFilters();
                    }}
                    class="h-8 border border-[#ced4da] bg-white px-2 text-[12px]"
                >
                    <option value="">Todos los niveles</option>
                    {#each catalogs.levels as lvl (lvl.id)}
                        <option value={String(lvl.id)}>{lvl.name}</option>
                    {/each}
                </select>

                <select
                    aria-label="Aula"
                    bind:value={selectedClassroomId}
                    onchange={applyFilters}
                    class="h-8 border border-[#ced4da] bg-white px-2 text-[12px]"
                >
                    <option value="">Todas las aulas</option>
                    {#each filteredClassrooms as cls (cls.id)}
                        <option value={String(cls.id)}>{cls.grade} "{cls.section}"</option>
                    {/each}
                </select>

                <select
                    aria-label="Turno"
                    bind:value={selectedShiftId}
                    onchange={applyFilters}
                    class="h-8 border border-[#ced4da] bg-white px-2 text-[12px]"
                >
                    <option value="">Todos los turnos</option>
                    {#each catalogs.shifts as sh (sh.id)}
                        <option value={String(sh.id)}>{sh.name}</option>
                    {/each}
                </select>
            {/if}
        </div>
    </div>

    <!-- Report Preview Table -->
    <div class="min-h-0 flex-1 overflow-y-auto bg-white [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        <div class="border-b border-[#eceef0] bg-[#f8f9fa] px-4 py-2 text-[12px] font-bold text-[#4c4c4c]">
            {report.title} — Total de filas: <span class="font-mono text-[#00A09D]">{report.rows.length}</span>
        </div>

        <div class="overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <table class="w-full min-w-[780px] border-collapse text-left text-[13px]">
                <thead class="sticky top-0 z-10">
                    <tr class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c]">
                        {#each report.headings as heading (heading)}
                            <th scope="col" class="px-4 py-2.5">{heading}</th>
                        {/each}
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eceef0]">
                    {#each report.rows as row, idx (idx)}
                        <tr class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60">
                            {#each Object.values(row) as cell, cIdx (cIdx)}
                                <td class="px-4 py-2 text-[12px] {cIdx === 0 ? 'font-mono font-semibold text-[#00A09D]' : ''}">
                                    {cell}
                                </td>
                            {/each}
                        </tr>
                    {:else}
                        <tr>
                            <td
                                colspan={report.headings.length}
                                class="px-4 py-12 text-center text-[12px] text-[#6c757d]"
                            >
                                No existen datos para este reporte con los filtros actuales.
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    </div>
</div>
