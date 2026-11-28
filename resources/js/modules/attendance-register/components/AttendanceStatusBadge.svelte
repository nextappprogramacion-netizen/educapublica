<script lang="ts">
    import type { DailyAttendanceStatusCode } from '../types/attendance-register.types';

    let {
        status,
        label,
    }: {
        status: DailyAttendanceStatusCode | string;
        label?: string;
    } = $props();

    const config = $derived.by(() => {
        switch (status) {
            case 'INSIDE':
                return {
                    text: label ?? 'Dentro',
                    classes:
                        'border-[#00A09D] bg-[#e6f6f5] text-[#007a78] dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-300',
                    dot: 'bg-[#00A09D]',
                };
            case 'PRESENT':
                return {
                    text: label ?? 'Presente',
                    classes:
                        'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300',
                    dot: 'bg-emerald-600',
                };
            case 'LEFT':
                return {
                    text: label ?? 'Salió',
                    classes:
                        'border-sky-300 bg-sky-50 text-sky-800 dark:border-sky-800 dark:bg-sky-950/50 dark:text-sky-300',
                    dot: 'bg-sky-600',
                };
            case 'TARDY':
                return {
                    text: label ?? 'Tardanza',
                    classes:
                        'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-300',
                    dot: 'bg-amber-600',
                };
            case 'ABSENT':
                return {
                    text: label ?? 'Ausente',
                    classes:
                        'border-red-300 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-950/50 dark:text-red-300',
                    dot: 'bg-red-600',
                };
            case 'JUSTIFIED':
                return {
                    text: label ?? 'Justificado',
                    classes:
                        'border-[#714B67]/40 bg-[#f6f1f5] text-[#714B67] dark:border-purple-800 dark:bg-purple-950/50 dark:text-purple-300',
                    dot: 'bg-[#714B67]',
                };
            case 'PENDING_REVIEW':
                return {
                    text: label ?? 'Pendiente',
                    classes:
                        'border-orange-300 bg-orange-50 text-orange-800 dark:border-orange-800 dark:bg-orange-950/50 dark:text-orange-300',
                    dot: 'bg-orange-500',
                };
            case 'NON_SCHOOL_DAY':
            default:
                return {
                    text: label ?? 'No Lectivo',
                    classes:
                        'border-[#dee2e6] bg-[#f8f9fa] text-[#6c757d] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300',
                    dot: 'bg-[#6c757d]',
                };
        }
    });
</script>

<span
    class="inline-flex items-center gap-1.5 border px-2 py-0.5 text-[11px] font-semibold tracking-tight whitespace-nowrap uppercase {config.classes}"
>
    <span class="size-1.5 shrink-0 {config.dot}"></span>
    {config.text}
</span>
