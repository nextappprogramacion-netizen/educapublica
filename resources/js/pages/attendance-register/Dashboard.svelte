<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import ArrowDownRight from '@lucide/svelte/icons/arrow-down-right';
    import ArrowUpRight from '@lucide/svelte/icons/arrow-up-right';
    import Clock from '@lucide/svelte/icons/clock';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import ListChecks from '@lucide/svelte/icons/list-checks';
    import RotateCcw from '@lucide/svelte/icons/rotate-ccw';
    import Users from '@lucide/svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import type {
        DailySummaryStats,
        FilterCatalogs,
    } from '@/modules/attendance-register/types/attendance-register.types';
    import attendanceRegister from '@/routes/attendance-register';

    let {
        date,
        is_school_day,
        non_school_reason,
        stats,
        hourlyChart = [],
        byLevel = [],
        byClassroom = [],
        recentMovements = [],
        catalogs,
        filters = {},
        permissions,
    }: {
        date: string;
        is_school_day: boolean;
        non_school_reason: string | null;
        stats: DailySummaryStats;
        hourlyChart: Array<{ hour: string; entries: number; exits: number }>;
        byLevel: Array<{
            level: string;
            total: number;
            attended: number;
            tardy: number;
            absent: number;
            rate: number;
        }>;
        byClassroom: Array<{
            classroom: string;
            level: string;
            total: number;
            attended: number;
            tardy: number;
            absent: number;
            rate: number;
        }>;
        recentMovements: Array<{
            id: number;
            student_id: number;
            student_code: string;
            student_name: string;
            photo_url: string | null;
            event_type: 'ENTRY' | 'EXIT';
            event_label: string;
            time_lima: string;
            gate_name: string;
            operator_name: string;
            is_voided: boolean;
            source: string;
        }>;
        catalogs: FilterCatalogs;
        filters: Record<string, any>;
        permissions: { canExport: boolean; canReports: boolean };
    } = $props();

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

    const filteredClassrooms = $derived(
        selectedLevelId
            ? catalogs.classrooms.filter(
                  (c) => String(c.educational_level_id) === selectedLevelId,
              )
            : catalogs.classrooms,
    );

    const maxHourlyCount = $derived(
        Math.max(
            1,
            ...hourlyChart.map((b) => Math.max(b.entries, b.exits)),
        ),
    );

    function applyFilters() {
        router.get(
            attendanceRegister.dashboard.url(),
            {
                date: selectedDate || undefined,
                school_year_id: selectedYearId || undefined,
                educational_level_id: selectedLevelId || undefined,
                classroom_id: selectedClassroomId || undefined,
                shift_id: selectedShiftId || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    function resetFilters() {
        selectedLevelId = '';
        selectedClassroomId = '';
        selectedShiftId = '';
        applyFilters();
    }
</script>

<AppHead title="Dashboard de Asistencia Escolar" />

<div class="flex h-[calc(100dvh-3rem)] min-h-0 flex-col bg-[#f8f9fa] text-[#212529] dark:bg-neutral-950 dark:text-neutral-100">
    <!-- Odoo 13 Control Panel -->
    <div class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <h1 class="text-[16px] font-bold tracking-tight text-[#212529] dark:text-white">
                    Resumen Operativo de Asistencia
                </h1>
                {#if !is_school_day}
                    <span class="border border-amber-300 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 uppercase">
                        Día no lectivo: {non_school_reason}
                    </span>
                {/if}
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <Link
                    href={attendanceRegister.daily.url({ query: { date: selectedDate } })}
                    class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-3 text-[12px] font-semibold text-white hover:bg-[#008885]"
                >
                    <ListChecks class="size-3.5" />
                    Ver Registro Diario
                </Link>
                {#if permissions.canReports}
                    <Link
                        href={attendanceRegister.reports.index.url({ query: { date: selectedDate } })}
                        class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold text-[#4c4c4c] hover:border-[#714B67] hover:text-[#714B67] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <FileSpreadsheet class="size-3.5" />
                        Reportes
                    </Link>
                {/if}
            </div>
        </div>

        <!-- Filter Strip -->
        <div class="mt-2.5 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
            <input
                type="date"
                aria-label="Fecha de consulta"
                bind:value={selectedDate}
                onchange={applyFilters}
                class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
            />

            <select
                aria-label="Año escolar"
                bind:value={selectedYearId}
                onchange={applyFilters}
                class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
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
                class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
            >
                <option value="">Todos los niveles</option>
                {#each catalogs.levels as lvl (lvl.id)}
                    <option value={String(lvl.id)}>{lvl.name}</option>
                {/each}
            </select>

            <select
                aria-label="Grado y sección"
                bind:value={selectedClassroomId}
                onchange={applyFilters}
                class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
            >
                <option value="">Todas las aulas</option>
                {#each filteredClassrooms as cls (cls.id)}
                    <option value={String(cls.id)}>
                        {cls.grade} "{cls.section}" ({cls.educational_level?.name ?? ''})
                    </option>
                {/each}
            </select>

            <select
                aria-label="Turno escolar"
                bind:value={selectedShiftId}
                onchange={applyFilters}
                class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
            >
                <option value="">Todos los turnos</option>
                {#each catalogs.shifts as sh (sh.id)}
                    <option value={String(sh.id)}>{sh.name}</option>
                {/each}
            </select>

            <button
                type="button"
                onclick={resetFilters}
                class="inline-flex h-8 items-center justify-center gap-1.5 border border-[#ced4da] bg-[#f8f9fa] px-2.5 text-[12px] font-medium text-[#4c4c4c] hover:bg-[#e9ecef] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
            >
                <RotateCcw class="size-3.5" />
                Limpiar filtros
            </button>
        </div>
    </div>

    <!-- Scrollable Dashboard Body -->
    <div class="min-h-0 flex-1 overflow-y-auto p-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        <div class="space-y-4">
            <!-- 8 KPI Cards -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 xl:grid-cols-8">
                <div class="border border-[#dee2e6] border-l-3 border-l-[#495057] bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-center justify-between text-[11px] font-bold text-[#6c757d] uppercase">
                        <span>Matriculados</span>
                        <Users class="size-3.5 text-[#495057]" />
                    </div>
                    <div class="mt-1 font-mono text-2xl font-bold text-[#212529] dark:text-white">
                        {stats.total_enrolled}
                    </div>
                </div>

                <div class="border border-[#dee2e6] border-l-3 border-l-emerald-600 bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-center justify-between text-[11px] font-bold text-[#6c757d] uppercase">
                        <span>Con Ingreso</span>
                        <ArrowDownRight class="size-3.5 text-emerald-600" />
                    </div>
                    <div class="mt-1 font-mono text-2xl font-bold text-emerald-700 dark:text-emerald-400">
                        {stats.with_entry}
                    </div>
                </div>

                <div class="border border-[#dee2e6] border-l-3 border-l-sky-600 bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-center justify-between text-[11px] font-bold text-[#6c757d] uppercase">
                        <span>Con Salida</span>
                        <ArrowUpRight class="size-3.5 text-sky-600" />
                    </div>
                    <div class="mt-1 font-mono text-2xl font-bold text-sky-700 dark:text-sky-400">
                        {stats.with_exit}
                    </div>
                </div>

                <div class="border border-[#dee2e6] border-l-3 border-l-[#00A09D] bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-center justify-between text-[11px] font-bold text-[#6c757d] uppercase">
                        <span>En Plantel</span>
                        <span class="size-2 bg-[#00A09D]"></span>
                    </div>
                    <div class="mt-1 font-mono text-2xl font-bold text-[#007a78] dark:text-teal-400">
                        {stats.currently_inside}
                    </div>
                </div>

                <div class="border border-[#dee2e6] border-l-3 border-l-red-600 bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-center justify-between text-[11px] font-bold text-[#6c757d] uppercase">
                        <span>Sin Ingreso</span>
                        <span class="size-2 bg-red-600"></span>
                    </div>
                    <div class="mt-1 font-mono text-2xl font-bold text-red-700 dark:text-red-400">
                        {stats.without_entry}
                    </div>
                </div>

                <div class="border border-[#dee2e6] border-l-3 border-l-amber-500 bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-center justify-between text-[11px] font-bold text-[#6c757d] uppercase">
                        <span>Tardanzas</span>
                        <Clock class="size-3.5 text-amber-600" />
                    </div>
                    <div class="mt-1 font-mono text-2xl font-bold text-amber-700 dark:text-amber-400">
                        {stats.tardy_count}
                    </div>
                </div>

                <div class="border border-[#dee2e6] border-l-3 border-l-[#714B67] bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-center justify-between text-[11px] font-bold text-[#6c757d] uppercase">
                        <span>Incidencias</span>
                        <AlertTriangle class="size-3.5 text-[#714B67]" />
                    </div>
                    <div class="mt-1 font-mono text-2xl font-bold text-[#714B67] dark:text-purple-300">
                        {stats.with_incidents}
                    </div>
                </div>

                <div class="border border-[#dee2e6] border-l-3 border-l-orange-500 bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-center justify-between text-[11px] font-bold text-[#6c757d] uppercase">
                        <span>Pendientes</span>
                        <span class="size-2 bg-orange-500"></span>
                    </div>
                    <div class="mt-1 font-mono text-2xl font-bold text-orange-700 dark:text-orange-400">
                        {stats.pending_review}
                    </div>
                </div>
            </div>

            <!-- Charts Row: Hourly Chart + Educational Level Breakdown -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <div class="border border-[#dee2e6] bg-white p-4 lg:col-span-2 dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-[13px] font-bold text-[#212529] uppercase dark:text-white">
                            Flujo de Ingresos y Salidas por Hora (America/Lima)
                        </h2>
                        <div class="flex items-center gap-3 text-[11px] font-semibold">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="size-2.5 bg-[#00A09D]"></span> Ingresos
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="size-2.5 bg-[#714B67]"></span> Salidas
                            </span>
                        </div>
                    </div>

                    <div class="grid h-44 grid-cols-13 items-end gap-1.5 border-b border-[#dee2e6] pt-4 pb-1 dark:border-neutral-800">
                        {#each hourlyChart as bucket (bucket.hour)}
                            <div class="flex h-full flex-col items-center justify-end gap-1">
                                <div class="flex h-32 w-full items-end justify-center gap-0.5">
                                    <div
                                        title="{bucket.hour} — Ingresos: {bucket.entries}"
                                        style="height: {Math.max(bucket.entries > 0 ? 8 : 0, (bucket.entries / maxHourlyCount) * 100)}%"
                                        class="w-2.5 bg-[#00A09D] transition-all"
                                    ></div>
                                    <div
                                        title="{bucket.hour} — Salidas: {bucket.exits}"
                                        style="height: {Math.max(bucket.exits > 0 ? 8 : 0, (bucket.exits / maxHourlyCount) * 100)}%"
                                        class="w-2.5 bg-[#714B67] transition-all"
                                    ></div>
                                </div>
                                <span class="font-mono text-[10px] text-[#6c757d]">
                                    {bucket.hour.slice(0, 2)}h
                                </span>
                            </div>
                        {/each}
                    </div>
                </div>

                <!-- By Educational Level -->
                <div class="border border-[#dee2e6] bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
                    <h2 class="mb-3 text-[13px] font-bold text-[#212529] uppercase dark:text-white">
                        Asistencia por Nivel Educativo
                    </h2>

                    {#if byLevel.length === 0}
                        <p class="py-8 text-center text-[12px] text-[#6c757d]">
                            Sin datos de matrícula para los filtros aplicados.
                        </p>
                    {:else}
                        <div class="space-y-3">
                            {#each byLevel as item (item.level)}
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between text-[12px]">
                                        <span class="font-semibold text-[#212529] dark:text-white">{item.level}</span>
                                        <span class="font-mono font-bold text-[#00A09D]">
                                            {item.attended}/{item.total} ({item.rate}%)
                                        </span>
                                    </div>
                                    <div class="h-2 w-full bg-[#e9ecef] dark:bg-neutral-800">
                                        <div
                                            style="width: {Math.min(100, item.rate)}%"
                                            class="h-full bg-[#00A09D]"
                                        ></div>
                                    </div>
                                    <div class="flex items-center gap-3 text-[11px] text-[#6c757d]">
                                        <span>Tardanzas: <strong>{item.tardy}</strong></span>
                                        <span>Ausentes: <strong>{item.absent}</strong></span>
                                    </div>
                                </div>
                            {/each}
                        </div>
                    {/if}
                </div>
            </div>

            <!-- Bottom Row: Classroom Distribution + Recent Movements -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <!-- Classroom distribution -->
                <div class="border border-[#dee2e6] bg-white dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-800/80">
                        <h2 class="text-[12px] font-bold text-[#4c4c4c] uppercase dark:text-neutral-200">
                            Distribución por Grado y Sección
                        </h2>
                    </div>
                    <div class="max-h-72 overflow-y-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        <table class="w-full border-collapse text-left text-[12px]">
                            <thead class="sticky top-0 bg-[#f8f9fa] dark:bg-neutral-800">
                                <tr class="border-b border-[#dee2e6] text-[11px] font-bold text-[#6c757d] uppercase">
                                    <th class="px-3 py-2">Aula</th>
                                    <th class="px-3 py-2 text-right">Matr.</th>
                                    <th class="px-3 py-2 text-right">Asist.</th>
                                    <th class="px-3 py-2 text-right">Tard.</th>
                                    <th class="px-3 py-2 text-right">Aus.</th>
                                    <th class="px-3 py-2 text-right">%</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#eceef0] dark:divide-neutral-800">
                                {#each byClassroom as cls (cls.classroom)}
                                    <tr class="hover:bg-[#eef7f7]/60 dark:hover:bg-neutral-800/50">
                                        <td class="px-3 py-2 font-medium">
                                            {cls.classroom}
                                            <span class="text-[11px] text-[#6c757d]">· {cls.level}</span>
                                        </td>
                                        <td class="px-3 py-2 text-right font-mono">{cls.total}</td>
                                        <td class="px-3 py-2 text-right font-mono text-emerald-700">{cls.attended}</td>
                                        <td class="px-3 py-2 text-right font-mono text-amber-700">{cls.tardy}</td>
                                        <td class="px-3 py-2 text-right font-mono text-red-700">{cls.absent}</td>
                                        <td class="px-3 py-2 text-right font-mono font-bold text-[#00A09D]">{cls.rate}%</td>
                                    </tr>
                                {:else}
                                    <tr>
                                        <td colspan="6" class="px-4 py-8 text-center text-[#6c757d]">
                                            No hay secciones para mostrar.
                                        </td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Latest Movements -->
                <div class="border border-[#dee2e6] bg-white dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-800/80">
                        <h2 class="text-[12px] font-bold text-[#4c4c4c] uppercase dark:text-neutral-200">
                            Últimos Movimientos Registrados
                        </h2>
                    </div>
                    <div class="max-h-72 overflow-y-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        <table class="w-full border-collapse text-left text-[12px]">
                            <thead class="sticky top-0 bg-[#f8f9fa] dark:bg-neutral-800">
                                <tr class="border-b border-[#dee2e6] text-[11px] font-bold text-[#6c757d] uppercase">
                                    <th class="px-3 py-2">Hora</th>
                                    <th class="px-3 py-2">Alumno</th>
                                    <th class="px-3 py-2">Evento</th>
                                    <th class="px-3 py-2">Puerta</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#eceef0] dark:divide-neutral-800">
                                {#each recentMovements as mv (mv.id)}
                                    <tr class="hover:bg-[#eef7f7]/60 {mv.is_voided ? 'opacity-60' : ''}">
                                        <td class="px-3 py-2 font-mono font-semibold {mv.is_voided ? 'line-through' : ''}">
                                            {mv.time_lima}
                                        </td>
                                        <td class="px-3 py-2">
                                            <Link
                                                href={attendanceRegister.students.show.url(
                                                    { student: mv.student_id },
                                                    { query: { date: selectedDate } },
                                                )}
                                                class="font-semibold text-[#212529] hover:text-[#00A09D] dark:text-white"
                                            >
                                                {mv.student_name}
                                            </Link>
                                            <span class="ml-1 font-mono text-[11px] text-[#00A09D]">{mv.student_code}</span>
                                        </td>
                                        <td class="px-3 py-2">
                                            <span
                                                class="border px-1.5 py-0.5 text-[10px] font-bold uppercase {mv.is_voided
                                                    ? 'border-red-300 bg-red-50 text-red-700'
                                                    : mv.event_type === 'ENTRY'
                                                      ? 'border-[#00A09D] bg-[#e6f6f5] text-[#007a78]'
                                                      : 'border-[#714B67]/40 bg-[#f6f1f5] text-[#714B67]'}"
                                            >
                                                {mv.is_voided ? 'ANULADO' : mv.event_label}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 text-[#6c757d]">{mv.gate_name}</td>
                                    </tr>
                                {:else}
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-[#6c757d]">
                                            Sin movimientos registrados en la fecha seleccionada.
                                        </td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
