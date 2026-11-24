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
                    classes: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20 dark:bg-emerald-950/40 dark:text-emerald-400 dark:ring-emerald-500/30',
                    dot: 'bg-emerald-500',
                };
            case 'INACTIVE':
                return {
                    label: 'Inactivo',
                    classes: 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20 dark:bg-amber-950/40 dark:text-amber-400 dark:ring-amber-500/30',
                    dot: 'bg-amber-500',
                };
            case 'WITHDRAWN':
                return {
                    label: 'Retirado',
                    classes: 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20 dark:bg-rose-950/40 dark:text-rose-400 dark:ring-rose-500/30',
                    dot: 'bg-rose-500',
                };
            default:
                return {
                    label: status,
                    classes: 'bg-neutral-100 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300',
                    dot: 'bg-neutral-400',
                };
        }
    });
</script>

<span
    class="inline-flex items-center gap-1.5 rounded-full font-medium {size === 'sm' ? 'px-2 py-0.5 text-xs' : 'px-2.5 py-1 text-xs'} {config().classes}"
>
    <span class="size-1.5 rounded-full {config().dot}"></span>
    {config().label}
</span>
