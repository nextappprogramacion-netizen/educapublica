<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import Download from '@lucide/svelte/icons/download';
    import AppHead from '@/components/AppHead.svelte';
    import StudentAvatar from '@/components/students/StudentAvatar.svelte';
    import AttendanceCalendar from '@/modules/attendance-register/components/AttendanceCalendar.svelte';
    import type { CalendarDayItem } from '@/modules/attendance-register/types/attendance-register.types';
    import attendanceRegister from '@/routes/attendance-register';

    let {
        student,
        period,
        summary,
        days = [],
        catalogs,
        filters = {},
        permissions,
    }: {
        student: {
            id: number;
            code: string;
            full_name: string;
            photo_url: string | null;
            level_name: string;
            classroom_name: string;
            shift_name: string;
            school_year_name: string;
        };
        period: {
            type: string;
            start_date: string;
            end_date: string;
            month: string;
        };
        summary: {
            school_days: number;
            present_days: number;
            punctual_days: number;
            tardy_days: number;
            absent_days: number;
            justified_days: number;
            attendance_percentage: number;
        };
        days: CalendarDayItem[];
        catalogs: {
            schoolYears: Array<{ id: number; name: string; is_active?: boolean }>;
            selectedYear: { id: number; name: string } | null;
        };
        filters: Record<string, any>;
        permissions: {
            canViewStudent: boolean;
            canExport: boolean;
        };
    } = $props();

    let periodType = $state<string>(filters.period_type || period.type || 'monthly');
    let selectedYearId = $state<string>(
        filters.school_year_id
            ? String(filters.school_year_id)
            : catalogs.selectedYear
              ? String(catalogs.selectedYear.id)
              : '',
    );
    let monthVal = $state<string>(filters.month || period.month);
    let dateVal = $state<string>(filters.date || period.start_date);
    let dateFrom = $state<string>(filters.date_from || period.start_date);
    let dateTo = $state<string>(filters.date_to || period.end_date);

    function applyFilters() {
        router.get(
            attendanceRegister.students.history.url({ student: student.id }),
            {
                school_year_id: selectedYearId || undefined,
                period_type: periodType,
                month: periodType === 'monthly' ? monthVal : undefined,
                date: periodType === 'daily' || periodType === 'weekly' ? dateVal : undefined,
                date_from: periodType === 'custom' ? dateFrom : undefined,
                date_to: periodType === 'custom' ? dateTo : undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function exportIndividualUrl(format: 'xlsx' | 'csv' | 'pdf'): string {
        return attendanceRegister.reports.export.url({
            query: {
                report_type: 'individual',
                student_id: student.id,
                school_year_id: selectedYearId || undefined,
                period_type: periodType,
                month: periodType === 'monthly' ? monthVal : undefined,
                date: periodType === 'daily' || periodType === 'weekly' ? dateVal : undefined,
                date_from: periodType === 'custom' ? dateFrom : undefined,
                date_to: periodType === 'custom' ? dateTo : undefined,
                format,
            },
        });
    }
</script>

<AppHead title="Historial de Asistencia — {student.full_name}" />

<div class="flex h-[calc(100dvh-3rem)] min-h-0 flex-col bg-[#f8f9fa] text-[#212529] dark:bg-neutral-950 dark:text-neutral-100">
    <!-- Control Panel -->
    <div class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <Link
                    href={attendanceRegister.students.show.url({ student: student.id })}
                    class="inline-flex h-8 items-center gap-1 border border-[#ced4da] bg-white px-2.5 text-[12px] font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D]"
                >
                    <ArrowLeft class="size-3.5" />
                    Ficha del Día
                </Link>
                <h1 class="text-[15px] font-bold text-[#212529] dark:text-white">
                    Historial Individual de Asistencia
                </h1>
            </div>

            <div class="flex flex-wrap items-center gap-2">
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
                    aria-label="Tipo de periodo"
                    bind:value={periodType}
                    onchange={applyFilters}
                    class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
                >
                    <option value="monthly">Mensual</option>
                    <option value="weekly">Semanal</option>
                    <option value="daily">Diario</option>
                    <option value="custom">Rango personalizado</option>
                    <option value="school_year">Año escolar completo</option>
                </select>

                {#if periodType === 'monthly'}
                    <input
                        type="month"
                        aria-label="Mes"
                        bind:value={monthVal}
                        onchange={applyFilters}
                        class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
                    />
                {:else if periodType === 'weekly' || periodType === 'daily'}
                    <input
                        type="date"
                        aria-label="Fecha base"
                        bind:value={dateVal}
                        onchange={applyFilters}
                        class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
                    />
                {:else if periodType === 'custom'}
                    <input
                        type="date"
                        aria-label="Desde"
                        bind:value={dateFrom}
                        onchange={applyFilters}
                        class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none"
                    />
                    <input
                        type="date"
                        aria-label="Hasta"
                        bind:value={dateTo}
                        onchange={applyFilters}
                        class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none"
                    />
                {/if}

                {#if permissions.canExport}
                    <div class="inline-flex border border-[#ced4da] bg-white">
                        <a
                            href={exportIndividualUrl('xlsx')}
                            class="inline-flex h-8 items-center gap-1 border-r border-[#ced4da] px-2.5 text-[11px] font-semibold text-[#4c4c4c] hover:bg-[#e6f6f5] hover:text-[#007a78]"
                        >
                            <Download class="size-3" />
                            XLSX
                        </a>
                        <a
                            href={exportIndividualUrl('csv')}
                            class="inline-flex h-8 items-center border-r border-[#ced4da] px-2 text-[11px] font-semibold text-[#4c4c4c] hover:bg-[#e6f6f5]"
                        >
                            CSV
                        </a>
                        <a
                            href={exportIndividualUrl('pdf')}
                            class="inline-flex h-8 items-center px-2 text-[11px] font-semibold text-[#714B67] hover:bg-[#f6f1f5]"
                        >
                            PDF
                        </a>
                    </div>
                {/if}
            </div>
        </div>
    </div>

    <!-- Body -->
    <div class="min-h-0 flex-1 overflow-y-auto p-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        <div class="mx-auto max-w-6xl space-y-4">
            <!-- Student Banner -->
            <div class="flex flex-wrap items-center justify-between gap-4 border border-[#dee2e6] bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex items-center gap-3">
                    <StudentAvatar src={student.photo_url} name={student.full_name} size="md" />
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-[16px] font-bold">{student.full_name}</h2>
                            <span class="border border-[#00A09D] bg-[#e6f6f5] px-2 py-0.5 font-mono text-[11px] font-bold text-[#007a78]">
                                {student.code}
                            </span>
                        </div>
                        <p class="text-[12px] text-[#6c757d]">
                            {student.level_name} · {student.classroom_name} · Turno {student.shift_name} · Periodo consultado:
                            <strong>{period.start_date}</strong> al <strong>{period.end_date}</strong>
                        </p>
                    </div>
                </div>

                <div class="text-right">
                    <span class="block text-[11px] font-bold text-[#6c757d] uppercase">% Asistencia Efectiva</span>
                    <span class="font-mono text-2xl font-bold text-[#00A09D]">
                        {summary.attendance_percentage}%
                    </span>
                </div>
            </div>

            <!-- 6 KPI Summary Cards (Strictly excluding holidays & weekends) -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <div class="border border-[#dee2e6] border-l-3 border-l-[#495057] bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <span class="block text-[11px] font-bold text-[#6c757d] uppercase">Días Lectivos</span>
                    <span class="font-mono text-xl font-bold">{summary.school_days}</span>
                </div>
                <div class="border border-[#dee2e6] border-l-3 border-l-emerald-600 bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <span class="block text-[11px] font-bold text-[#6c757d] uppercase">Asistidos</span>
                    <span class="font-mono text-xl font-bold text-emerald-700">{summary.present_days}</span>
                </div>
                <div class="border border-[#dee2e6] border-l-3 border-l-[#00A09D] bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <span class="block text-[11px] font-bold text-[#6c757d] uppercase">Puntuales</span>
                    <span class="font-mono text-xl font-bold text-[#007a78]">{summary.punctual_days}</span>
                </div>
                <div class="border border-[#dee2e6] border-l-3 border-l-amber-500 bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <span class="block text-[11px] font-bold text-[#6c757d] uppercase">Tardanzas</span>
                    <span class="font-mono text-xl font-bold text-amber-700">{summary.tardy_days}</span>
                </div>
                <div class="border border-[#dee2e6] border-l-3 border-l-red-600 bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <span class="block text-[11px] font-bold text-[#6c757d] uppercase">Ausencias</span>
                    <span class="font-mono text-xl font-bold text-red-700">{summary.absent_days}</span>
                </div>
                <div class="border border-[#dee2e6] border-l-3 border-l-[#714B67] bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <span class="block text-[11px] font-bold text-[#6c757d] uppercase">Justificados</span>
                    <span class="font-mono text-xl font-bold text-[#714B67]">{summary.justified_days}</span>
                </div>
            </div>

            <!-- Legend -->
            <div class="flex flex-wrap items-center justify-between gap-2 border border-[#dee2e6] bg-white px-3 py-2 text-[11px] dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 bg-emerald-500"></span> Presente</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 bg-amber-500"></span> Tardanza</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 bg-red-500"></span> Ausente</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 bg-[#714B67]"></span> Justificado</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 bg-[#adb5bd]"></span> Día no lectivo / Feriado</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 border border-[#ced4da] bg-white"></span> Sin datos</span>
                </div>
                <span class="text-[#6c757d]">
                    Los feriados, vacaciones y fines de semana están excluidos del cálculo porcentual.
                </span>
            </div>

            <!-- Visual Calendar / Matrix -->
            <AttendanceCalendar {days} studentId={student.id} />
        </div>
    </div>
</div>
