<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import attendanceRegister from '@/routes/attendance-register';
    import type { CalendarDayItem } from '../types/attendance-register.types';

    let {
        days,
        studentId,
    }: {
        days: CalendarDayItem[];
        studentId: number;
    } = $props();

    const weekDays = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];

    function cellStyle(status: CalendarDayItem['status']): string {
        switch (status) {
            case 'PRESENT':
                return 'border-emerald-300 bg-emerald-50/70 text-emerald-900 hover:bg-emerald-100/70 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200';
            case 'TARDY':
                return 'border-amber-300 bg-amber-50/70 text-amber-900 hover:bg-amber-100/70 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200';
            case 'ABSENT':
                return 'border-red-300 bg-red-50/70 text-red-900 hover:bg-red-100/70 dark:border-red-800 dark:bg-red-950/40 dark:text-red-200';
            case 'JUSTIFIED':
                return 'border-[#714B67]/40 bg-[#f6f1f5] text-[#714B67] hover:bg-[#efe6ed] dark:border-purple-800 dark:bg-purple-950/40 dark:text-purple-200';
            case 'NON_SCHOOL_DAY':
                return 'border-[#dee2e6] bg-[#f1f3f5] text-[#868e96] dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-500';
            case 'NO_DATA':
            default:
                return 'border-[#eceef0] bg-white text-[#6c757d] hover:bg-[#f8f9fa] dark:border-neutral-800 dark:bg-neutral-950 dark:text-neutral-400';
        }
    }

    const leadingBlanks = $derived(
        days.length > 0 && days.length <= 35 ? Math.max(0, days[0].day_of_week - 1) : 0,
    );
</script>

{#if days.length === 0}
    <div class="border border-[#dee2e6] bg-white p-6 text-center text-[13px] text-[#6c757d]">
        No hay días disponibles en el periodo seleccionado.
    </div>
{:else if days.length <= 35}
    <div class="border border-[#dee2e6] bg-white p-3 dark:border-neutral-800 dark:bg-neutral-900">
        <div class="mb-2 grid grid-cols-7 gap-1.5 border-b border-[#eceef0] pb-1.5 text-center text-[11px] font-bold tracking-wider text-[#6c757d] uppercase">
            {#each weekDays as wd (wd)}
                <div>{wd}</div>
            {/each}
        </div>

        <div class="grid grid-cols-7 gap-1.5">
            {#each Array.from({ length: leadingBlanks }) as _, idx (idx)}
                <div class="h-20 border border-transparent bg-[#fafafa] dark:bg-neutral-950/30"></div>
            {/each}

            {#each days as d (d.date)}
                <Link
                    href={attendanceRegister.students.show.url(
                        { student: studentId },
                        { query: { date: d.date } },
                    )}
                    class="flex h-20 flex-col justify-between border p-1.5 text-left transition-colors {cellStyle(
                        d.status,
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
                            <span class="inline-block border px-1.5 py-0.5 text-[10px] font-bold uppercase {cellStyle(d.status)}">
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
                                    { query: { date: d.date } },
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
{/if}
