<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import Download from '@lucide/svelte/icons/download';
    import List from '@lucide/svelte/icons/list';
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
            has_enrollment_in_year?: boolean;
            level_name: string;
            classroom_name: string;
            shift_name: string;
            school_year_name: string;
            school_year_starts_at?: string | null;
            school_year_ends_at?: string | null;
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
            pending_days?: number;
            attendance_percentage: number | null;
            effective_percentage?: number | null;
        };
        days: CalendarDayItem[];
        catalogs: {
            schoolYears: Array<{
                id: number;
                name: string;
                starts_at?: string;
                ends_at?: string;
                status?: string;
                is_active?: boolean;
                is_current?: boolean;
            }>;
            selectedYear: {
                id: number;
                name: string;
                starts_at?: string;
                ends_at?: string;
            } | null;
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
    let viewMode = $state<'calendar' | 'list'>('calendar');

    // Keep local filter controls synchronized when navigating via Inertia Links (e.g. clicking a month header)
    $effect(() => {
        periodType = filters.period_type || period.type || 'monthly';
        selectedYearId = filters.school_year_id
            ? String(filters.school_year_id)
            : catalogs.selectedYear
              ? String(catalogs.selectedYear.id)
              : '';
        monthVal = filters.month || period.month;
        dateVal = filters.date || period.start_date;
        dateFrom = filters.date_from || period.start_date;
        dateTo = filters.date_to || period.end_date;
    });

    function defaultMonthForYear(yearIdStr: string): string | undefined {
        const targetYear = catalogs.schoolYears.find(
            (sy) => String(sy.id) === yearIdStr,
        );
        if (!targetYear?.starts_at) return undefined;
        const startYm = String(targetYear.starts_at).slice(0, 7);
        const endYm = targetYear.ends_at
            ? String(targetYear.ends_at).slice(0, 7)
            : startYm;
        const currentYm = new Intl.DateTimeFormat('en-CA', {
            timeZone: 'America/Lima',
            year: 'numeric',
            month: '2-digit',
        }).format(new Date());
        if (currentYm >= startYm && currentYm <= endYm) {
            return currentYm;
        }
        return startYm;
    }

    function handleYearChange() {
        if (periodType === 'monthly') {
            monthVal = defaultMonthForYear(selectedYearId) ?? monthVal;
        }
        router.get(
            attendanceRegister.students.history.url({ student: student.id }),
            {
                school_year_id: selectedYearId || undefined,
                period_type: periodType,
                month: periodType === 'monthly' ? monthVal : undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function handlePeriodTypeChange() {
        if (periodType === 'monthly') {
            const targetYear = catalogs.schoolYears.find(
                (sy) => String(sy.id) === selectedYearId,
            );
            const startYm = targetYear?.starts_at
                ? String(targetYear.starts_at).slice(0, 7)
                : '';
            const endYm = targetYear?.ends_at
                ? String(targetYear.ends_at).slice(0, 7)
                : '';
            if (startYm && (monthVal < startYm || (endYm && monthVal > endYm))) {
                monthVal = defaultMonthForYear(selectedYearId) ?? startYm;
            }
        }
        applyFilters();
    }

    function applyFilters() {
        router.get(
            attendanceRegister.students.history.url({ student: student.id }),
            {
                school_year_id: selectedYearId || undefined,
                period_type: periodType,
                month: periodType === 'monthly' ? monthVal : undefined,
                date:
                    periodType === 'daily' || periodType === 'weekly'
                        ? dateVal
                        : undefined,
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
                date:
                    periodType === 'daily' || periodType === 'weekly'
                        ? dateVal
                        : undefined,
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
                    onchange={handleYearChange}
                    class="h-8 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
                >
                    {#each catalogs.schoolYears as sy (sy.id)}
                        <option value={String(sy.id)}>Año {sy.name}</option>
                    {/each}
                </select>

                <select
                    aria-label="Tipo de periodo"
                    bind:value={periodType}
                    onchange={handlePeriodTypeChange}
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

                <div class="inline-flex overflow-hidden border border-[#ced4da] bg-white dark:border-neutral-700">
                    <button
                        type="button"
                        onclick={() => (viewMode = 'calendar')}
                        title="Vista Calendario"
                        class="flex h-8 w-8 items-center justify-center {viewMode === 'calendar'
                            ? 'bg-[#e9ecef] text-[#212529] dark:bg-neutral-700 dark:text-white'
                            : 'bg-white text-[#6c757d] hover:bg-[#f8f9fa] dark:bg-neutral-800'}"
                    >
                        <CalendarDays class="size-3.5" />
                    </button>
                    <button
                        type="button"
                        onclick={() => (viewMode = 'list')}
                        title="Vista Lista Detallada"
                        class="flex h-8 w-8 items-center justify-center border-l border-[#ced4da] {viewMode === 'list'
                            ? 'bg-[#e9ecef] text-[#212529] dark:bg-neutral-700 dark:text-white'
                            : 'bg-white text-[#6c757d] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800'}"
                    >
                        <List class="size-3.5" />
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Body -->
    <div class="min-h-0 flex-1 overflow-y-auto p-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        <div class="w-full space-y-4">
            {#if student.has_enrollment_in_year === false}
                <div
                    role="alert"
                    class="flex items-center gap-2 border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-[12px] text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                >
                    <AlertCircle class="size-4 shrink-0 text-amber-600" />
                    <span>
                        El alumno <strong>{student.full_name}</strong> no registra matrícula en el
                        <strong>Año Escolar {student.school_year_name}</strong>; por ello no se contabilizan días lectivos ni ausencias en este periodo.
                    </span>
                </div>
            {/if}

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
                            {student.level_name} · {student.classroom_name} · Turno {student.shift_name}
                            {#if student.school_year_starts_at && student.school_year_ends_at}
                                · Año Lectivo {student.school_year_name} (<strong>{student.school_year_starts_at}</strong> al <strong>{student.school_year_ends_at}</strong>)
                            {/if}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-6 text-right">
                    {#if summary.effective_percentage !== null && summary.effective_percentage !== undefined && summary.justified_days > 0}
                        <div>
                            <span class="block text-[11px] font-bold text-[#6c757d] uppercase">
                                % Con Justificadas
                            </span>
                            <span class="font-mono text-2xl font-bold text-[#714B67] dark:text-purple-300">
                                {summary.effective_percentage}%
                            </span>
                        </div>
                    {/if}
                    <div>
                        <span class="block text-[11px] font-bold text-[#6c757d] uppercase">
                            % Asistencia Presencial
                        </span>
                        <span class="font-mono text-2xl font-bold text-[#00A09D]">
                            {summary.attendance_percentage !== null
                                ? `${summary.attendance_percentage}%`
                                : '—'}
                        </span>
                    </div>
                </div>
            </div>

            <!-- KPI Summary Cards (Strictly excluding holidays, weekends, future & unenrolled days) -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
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
                <div class="border border-[#dee2e6] border-l-3 border-l-rose-600 bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <span class="block text-[11px] font-bold text-[#6c757d] uppercase">Injustificadas</span>
                    <span class="font-mono text-xl font-bold text-rose-700">{summary.absent_days}</span>
                </div>
                <div class="border border-[#dee2e6] border-l-3 border-l-[#714B67] bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <span class="block text-[11px] font-bold text-[#6c757d] uppercase">Justificados</span>
                    <span class="font-mono text-xl font-bold text-[#714B67]">{summary.justified_days}</span>
                </div>
                <div class="border border-[#dee2e6] border-l-3 border-l-orange-500 bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <span class="block text-[11px] font-bold text-[#6c757d] uppercase">En Revisión</span>
                    <span class="font-mono text-xl font-bold text-orange-700">{summary.pending_days ?? 0}</span>
                </div>
            </div>

            <!-- Legend -->
            <div class="flex flex-wrap items-center justify-between gap-2 border border-[#dee2e6] bg-white px-3 py-2 text-[11px] dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 bg-emerald-500"></span> Presente</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 bg-amber-500"></span> Tardanza</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 bg-rose-500"></span> Ausencia injustificada</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 bg-[#714B67]"></span> Justificado</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 bg-orange-500"></span> En revisión</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 bg-sky-500"></span> Feriado / Vacaciones</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 bg-[#adb5bd]"></span> Fin de semana / Fuera de periodo</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 border border-[#ced4da] bg-white"></span> Próximo / Sin matrícula</span>
                </div>
                <span class="text-[#6c757d]">
                    Feriados, vacaciones, fines de semana, días sin matrícula y fechas futuras quedan excluidos del denominador.
                </span>
            </div>

            <!-- Visual Calendar / Matrix -->
            <AttendanceCalendar
                {days}
                studentId={student.id}
                schoolYearId={selectedYearId}
                {viewMode}
            />
        </div>
    </div>
</div>
