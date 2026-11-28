<script lang="ts">
    let {
        src = null,
        name = '',
        size = 'md',
        class: customClass = '',
    }: {
        src?: string | null;
        name?: string;
        size?: 'sm' | 'md' | 'lg' | 'xl';
        class?: string;
    } = $props();

    const initials = $derived(() => {
        if (!name) return 'AL';
        const parts = name.trim().split(/[\s,]+/);
        if (parts.length >= 2) {
            return `${parts[0][0] || ''}${parts[1][0] || ''}`.toUpperCase();
        }
        return name.slice(0, 2).toUpperCase();
    });

    const sizeClasses = $derived(() => {
        switch (size) {
            case 'sm':
                return 'size-8 text-xs';
            case 'md':
                return 'size-10 text-sm';
            case 'lg':
                return 'size-14 text-base';
            case 'xl':
                return 'size-24 text-xl';
            default:
                return 'size-10 text-sm';
        }
    });

    let imageError = $state(false);
</script>

<div
    class="relative inline-flex shrink-0 items-center justify-center overflow-hidden border border-[#ced4da] bg-[#f8f9fa] font-semibold text-[#4c4c4c] select-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 {sizeClasses()} {customClass}"
>
    {#if src && !imageError}
        <img
            {src}
            alt={name}
            class="h-full w-full object-cover"
            onerror={() => (imageError = true)}
        />
    {:else}
        <span>{initials()}</span>
    {/if}
</div>
