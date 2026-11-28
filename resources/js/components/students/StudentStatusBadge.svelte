<script lang="ts">
    import type { StudentStatus } from '@/types';

    let {
        status,
        size = 'md',
    }: {
        status: StudentStatus | string;
        size?: 'sm' | 'md';
    } = $props();

    const normalizedStatus = $derived(
        typeof status === 'string' ? status.toUpperCase() : 'ACTIVE'
    );

    const config = $derived(() => {
        switch (normalizedStatus) {
            case 'ACTIVE':
                return {
                    label: 'Activo',
                    classes: 'border border-[#b3e5e4] bg-[#e6f6f5] text-[#007a78] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300',
                    dot: 'bg-[#00A09D]',
                };
            case 'INACTIVE':
                return {
                    label: 'Inactivo',
                    classes: 'border border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-300',
                    dot: 'bg-amber-500',
                };
            case 'WITHDRAWN':
                return {
                    label: 'Retirado',
                    classes: 'border border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-300',
                    dot: 'bg-rose-600',
                };
            default:
                return {
                    label: status,
                    classes: 'border border-[#ced4da] bg-[#e9ecef] text-[#4c4c4c] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300',
                    dot: 'bg-[#6c757d]',
                };
        }
    });
</script>

<span
    class="inline-flex items-center gap-1.5 font-semibold {size === 'sm' ? 'px-2 py-0.5 text-[11px]' : 'px-2.5 py-0.5 text-xs'} {config().classes}"
>
    <span class="size-1.5 {config().dot}"></span>
    {config().label}
</span>
