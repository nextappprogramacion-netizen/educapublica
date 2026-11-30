<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import attendanceRegister from '@/routes/attendance-register';
    import type { CalendarDayItem } from '../types/attendance-register.types';

    let {
        days,
        studentId,
        schoolYearId = '',
        viewMode = 'calendar',
    }: {
        days: CalendarDayItem[];
        studentId: number;
        schoolYearId?: string;
        viewMode?: 'calendar' | 'list';
    } = $props();

    const weekDays = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
    const weekDayShort = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];

    const monthNames: Record<string, string> = {
        '01': 'Enero',
        '02': 'Febrero',
        '03': 'Marzo',
        '04': 'Abril',
        '05': 'Mayo',
        '06': 'Junio',
        '07': 'Julio',
        '08': 'Agosto',
        '09': 'Setiembre',
        '10': 'Octubre',
        '11': 'Noviembre',
        '12': 'Diciembre',
    };

    interface MonthGroup {
        key: string;
        year: string;
        month: string;
        title: string;
        leadingBlanks: number;
        trailingBlanks: number;
        days: CalendarDayItem[];
        presentCount: number;
        tardyCount: number;
        absentCount: number;
        justifiedCount: number;
        pendingCount: number;
        schoolDaysCount: number;
        rate: number | null;
    }

    const monthGroups = $derived.by((): MonthGroup[] => {
        const map = new Map<string, CalendarDayItem[]>();
        for (const d of days) {
            const ym = d.date.slice(0, 7);
            const bucket = map.get(ym);
            if (bucket) {
                bucket.push(d);
            } else {
                map.set(ym, [d]);
            }
        }

        const groups: MonthGroup[] = [];
        for (const [ym, mDays] of map.entries()) {
            const [yStr, mStr] = ym.split('-');
            const firstDow = mDays[0]?.day_of_week ?? 1;
            const leadingBlanks = Math.max(0, firstDow - 1);
            const trailingBlanks = (7 - ((leadingBlanks + mDays.length) % 7)) % 7;

            let presentCount = 0;
            let tardyCount = 0;
            let absentCount = 0;
            let justifiedCount = 0;
            let pendingCount = 0;

            for (const item of mDays) {
                if (item.status === 'PRESENT') {
                    presentCount++;
                } else if (item.status === 'TARDY') {
                    presentCount++;
                    tardyCount++;
                } else if (item.status === 'ABSENT') {
                    absentCount++;
                } else if (item.status === 'JUSTIFIED') {
                    justifiedCount++;
                } else if (item.status === 'PENDING_REVIEW') {
                    pendingCount++;
                }
            }

            const schoolDaysCount = presentCount + absentCount + justifiedCount;
            const rate =
                schoolDaysCount > 0
                    ? Math.round((presentCount / schoolDaysCount) * 100)
                    : null;

            groups.push({
                key: ym,
                year: yStr,
                month: mStr,
                title: `${monthNames[mStr] ?? ym} ${yStr}`,
                leadingBlanks,
                trailingBlanks,
                days: mDays,
                presentCount,
                tardyCount,
                absentCount,
                justifiedCount,
                pendingCount,
                schoolDaysCount,
                rate,
            });
        }

        return groups;
    });

    function isSpecialHoliday(d: CalendarDayItem): boolean {
        return (
            d.status === 'NON_SCHOOL_DAY' &&
            d.label !== 'Fin de semana' &&
            d.label !== 'Fuera de periodo'
        );
    }

    function singleMonthCellStyle(d: CalendarDayItem): string {
        if (isSpecialHoliday(d)) {
            return 'border-sky-300 bg-sky-50/80 text-sky-900 hover:bg-sky-100/80 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-200';
        }
        switch (d.status) {
            case 'PRESENT':
                return 'border-emerald-300 bg-emerald-50/70 text-emerald-900 hover:bg-emerald-100/70 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200';
            case 'TARDY':
                return 'border-amber-300 bg-amber-50/70 text-amber-900 hover:bg-amber-100/70 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200';
            case 'ABSENT':
                return 'border-rose-300 bg-rose-50/70 text-rose-900 hover:bg-rose-100/70 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200';
            case 'JUSTIFIED':
                return 'border-[#714B67]/40 bg-[#f6f1f5] text-[#714B67] hover:bg-[#efe6ed] dark:border-purple-800 dark:bg-purple-950/40 dark:text-purple-200';
            case 'PENDING_REVIEW':
                return 'border-orange-300 bg-orange-50/80 text-orange-900 hover:bg-orange-100/80 dark:border-orange-800 dark:bg-orange-950/40 dark:text-orange-200';
            case 'NON_SCHOOL_DAY':
                return 'border-[#dee2e6] bg-[#f1f3f5] text-[#868e96] dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-500';
            case 'NO_DATA':
            default:
                return 'border-[#eceef0] bg-white text-[#6c757d] hover:bg-[#f8f9fa] dark:border-neutral-800 dark:bg-neutral-950 dark:text-neutral-400';
        }
    }

    function annualCompactCellStyle(d: CalendarDayItem): string {
        if (isSpecialHoliday(d)) {
            return 'bg-sky-100 text-sky-900 font-bold border-b-2 border-b-sky-500 hover:bg-sky-200/80 dark:bg-sky-950/60 dark:text-sky-200';
        }
        switch (d.status) {
            case 'PRESENT':
                return 'bg-emerald-100 text-emerald-900 font-bold border-b-2 border-b-emerald-600 hover:bg-emerald-200/80 dark:bg-emerald-950/60 dark:text-emerald-200';
            case 'TARDY':
                return 'bg-amber-100 text-amber-900 font-bold border-b-2 border-b-amber-500 hover:bg-amber-200/80 dark:bg-amber-950/60 dark:text-amber-200';
            case 'ABSENT':
                return 'bg-rose-100 text-rose-900 font-bold border-b-2 border-b-rose-600 hover:bg-rose-200/80 dark:bg-rose-950/60 dark:text-rose-200';
            case 'JUSTIFIED':
                return 'bg-[#efe6ec] text-[#5D3D54] font-bold border-b-2 border-b-[#714B67] hover:bg-[#e4d5df] dark:bg-purple-950/60 dark:text-purple-200';
            case 'PENDING_REVIEW':
                return 'bg-orange-100 text-orange-900 font-bold border-b-2 border-b-orange-500 hover:bg-orange-200/80 dark:bg-orange-950/60 dark:text-orange-200';
            case 'NON_SCHOOL_DAY':
                return d.label === 'Fuera de periodo'
                    ? 'bg-[#f8f9fa] text-[#ced4da] dark:bg-neutral-950/50 dark:text-neutral-700'
                    : 'bg-[#f1f3f5] text-[#adb5bd] dark:bg-neutral-900/70 dark:text-neutral-600';
            case 'NO_DATA':
            default:
                return 'bg-white text-[#4c4c4c] hover:bg-[#f1f3f5] dark:bg-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800';
        }
    }

    function dayTooltip(d: CalendarDayItem): string {
        const parts = [d.date, d.label];
        if (d.entry_time) parts.push(`Ingreso: ${d.entry_time}`);
        if (d.exit_time) parts.push(`Salida: ${d.exit_time}`);
        if (d.classroom_name) parts.push(d.classroom_name);
        return parts.join(' · ');
    }
</script>

{#if days.length === 0}
    <div class="border border-[#dee2e6] bg-white p-6 text-center text-[13px] text-[#6c757d] dark:border-neutral-800 dark:bg-neutral-900">
        No hay días disponibles en el periodo seleccionado.
    </div>
{:else if viewMode === 'list'}
    <!-- Detailed Tabular Matrix -->
    <div class="overflow-x-auto border border-[#dee2e6] bg-white dark:border-neutral-800 dark:bg-neutral-900">
        <table class="w-full border-collapse text-left text-[12px]">
            <thead>
                <tr class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[11px] font-bold tracking-wider text-[#4c4c4c] uppercase dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-200">
                    <th class="px-3 py-2">Fecha</th>
                    <th class="px-3 py-2">Clasificación</th>
                    <th class="px-3 py-2">Ingreso</th>
                    <th class="px-3 py-2">Salida</th>
                    <th class="px-3 py-2">Aula</th>
                    <th class="px-3 py-2 text-right">Detalle</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#eceef0] dark:divide-neutral-800">
                {#each days as d (d.date)}
                    <tr class="hover:bg-[#f8f9fa] dark:hover:bg-neutral-800/50">
                        <td class="px-3 py-1.5 font-mono font-medium">{d.date}</td>
                        <td class="px-3 py-1.5">
                            <span class="inline-block border px-1.5 py-0.5 text-[10px] font-bold uppercase {singleMonthCellStyle(d)}">
                                {d.label}
                            </span>
                        </td>
                        <td class="px-3 py-1.5 font-mono">{d.entry_time ?? '—'}</td>
                        <td class="px-3 py-1.5 font-mono">{d.exit_time ?? '—'}</td>
                        <td class="px-3 py-1.5">{d.classroom_name ?? '—'}</td>
                        <td class="px-3 py-1.5 text-right">
                            <Link
                                href={attendanceRegister.students.show.url(
                                    { student: studentId },
                                    {
                                        query: {
                                            date: d.date,
                                            school_year_id: schoolYearId || undefined,
                                        },
                                    },
                                )}
                                class="text-[11px] font-semibold text-[#00A09D] hover:underline"
                            >
                                Ver día
                            </Link>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>
{:else if monthGroups.length === 1 && days.length <= 35}
    <!-- Spacious Single-Month / Weekly / Daily Grid -->
    {@const singleGroup = monthGroups[0]}
    <div class="border border-[#dee2e6] bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
        <div class="mb-2 grid grid-cols-7 gap-1.5 border-b border-[#eceef0] pb-1.5 text-center text-[11px] font-bold tracking-wider text-[#6c757d] uppercase">
            {#each weekDays as wd (wd)}
                <div>{wd}</div>
            {/each}
        </div>

        <div class="grid grid-cols-7 gap-1.5">
            {#each Array.from({ length: singleGroup.leadingBlanks }) as _, idx (idx)}
                <div class="h-20 border border-transparent bg-[#fafafa] dark:bg-neutral-950/30"></div>
            {/each}

            {#each singleGroup.days as d (d.date)}
                <Link
                    href={attendanceRegister.students.show.url(
                        { student: studentId },
                        {
                            query: {
                                date: d.date,
                                school_year_id: schoolYearId || undefined,
                            },
                        },
                    )}
                    title={dayTooltip(d)}
                    class="flex h-20 flex-col justify-between border p-1.5 text-left transition-colors {singleMonthCellStyle(
                        d,
                    )}"
                >
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-mono text-[12px] font-bold">{d.day_number}</span>
                        <span class="truncate text-[10px] font-semibold uppercase">{d.label}</span>
                    </div>
                    <div class="space-y-0.5 font-mono text-[10px]">
                        {#if d.entry_time}
                            <div>Ing: {d.entry_time}</div>
                        {/if}
                        {#if d.exit_time}
                            <div>Sal: {d.exit_time}</div>
                        {/if}
                    </div>
                </Link>
            {/each}
        </div>
    </div>
{:else}
    <!-- Odoo 13 Full-Year / Multi-Month Calendar Grid -->
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
        {#each monthGroups as m (m.key)}
            <section
                class="flex flex-col border border-[#dee2e6] bg-white dark:border-neutral-800 dark:bg-neutral-900"
            >
                <!-- Month Header -->
                <div
                    class="flex items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-2.5 py-1.5 dark:border-neutral-800 dark:bg-neutral-800/80"
                >
                    <Link
                        href={attendanceRegister.students.history.url(
                            { student: studentId },
                            {
                                query: {
                                    period_type: 'monthly',
                                    month: m.key,
                                    school_year_id: schoolYearId || undefined,
                                },
                            },
                        )}
                        title="Abrir detalle mensual de {m.title}"
                        class="text-xs font-bold tracking-wide text-[#212529] uppercase hover:text-[#00A09D] dark:text-neutral-100"
                    >
                        {m.title}
                    </Link>

                    {#if m.rate !== null}
                        <span
                            class="border px-1.5 py-0.5 font-mono text-[10px] font-bold tabular-nums {m.rate >= 90
                                ? 'border-[#b3e5e4] bg-[#e6f6f5] text-[#007a78] dark:border-teal-800 dark:bg-teal-950 dark:text-teal-300'
                                : m.rate >= 75
                                  ? 'border-amber-300 bg-amber-50 text-amber-800'
                                  : 'border-rose-300 bg-rose-50 text-rose-800'}"
                        >
                            {m.rate}%
                        </span>
                    {:else}
                        <span class="text-[10px] font-medium text-[#adb5bd] uppercase">
                            Sin lectivos
                        </span>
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
                    {#each Array.from({ length: m.leadingBlanks }) as _, i (i)}
                        <div class="h-8 bg-[#fafafa] dark:bg-neutral-950/40"></div>
                    {/each}

                    {#each m.days as d (d.date)}
                        <Link
                            href={attendanceRegister.students.show.url(
                                { student: studentId },
                                {
                                    query: {
                                        date: d.date,
                                        school_year_id: schoolYearId || undefined,
                                    },
                                },
                            )}
                            title={dayTooltip(d)}
                            class="relative flex h-8 items-center justify-center font-mono text-[11px] tabular-nums transition-colors {annualCompactCellStyle(
                                d,
                            )}"
                        >
                            <span>{d.day_number}</span>
                        </Link>
                    {/each}

                    {#each Array.from({ length: m.trailingBlanks }) as _, i (i)}
                        <div class="h-8 bg-[#fafafa] dark:bg-neutral-950/40"></div>
                    {/each}
                </div>

                <!-- Monthly Mini-Counters Footer -->
                <div
                    class="mt-auto flex items-center justify-between border-t border-[#eceef0] bg-[#fcfcfc] px-2.5 py-1.5 text-[10px] text-[#6c757d] tabular-nums dark:border-neutral-800 dark:bg-neutral-900/60 dark:text-neutral-400"
                >
                    <div class="flex items-center gap-2">
                        <span title="Días asistidos">
                            Asist: <strong class="text-emerald-700 dark:text-emerald-400">{m.presentCount}</strong>
                        </span>
                        <span title="Tardanzas">
                            Tard: <strong class="text-amber-700 dark:text-amber-400">{m.tardyCount}</strong>
                        </span>
                        <span title="Ausencias injustificadas">
                            Aus: <strong class="text-rose-700 dark:text-rose-400">{m.absentCount}</strong>
                        </span>
                        {#if m.justifiedCount > 0}
                            <span title="Ausencias justificadas">
                                Just: <strong class="text-[#714B67] dark:text-purple-300">{m.justifiedCount}</strong>
                            </span>
                        {/if}
                        {#if m.pendingCount > 0}
                            <span title="Días pendientes de revisión">
                                Pend: <strong class="text-orange-700 dark:text-orange-300">{m.pendingCount}</strong>
                            </span>
                        {/if}
                    </div>
                    <span class="font-mono text-[#8f8f8f]">
                        {m.schoolDaysCount}d
                    </span>
                </div>
            </section>
        {/each}
    </div>
{/if}
