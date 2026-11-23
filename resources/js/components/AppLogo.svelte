<script lang="ts">
    import { page } from '@inertiajs/svelte';

    const name = $derived(page.props.name || 'Educa');
</script>

<div class="flex items-center gap-2.5">
    <div
        class="flex aspect-square size-9 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm shadow-blue-500/25"
    >
        <svg
            viewBox="0 0 24 24"
            class="size-5 fill-current text-white"
            xmlns="http://www.w3.org/2000/svg"
        >
            <path
                d="M6 3h3a3 3 0 0 1 3 3v3H6a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3Zm9 0h3a3 3 0 0 1 3 3v3h-3a3 3 0 0 1-3-3V6a3 3 0 0 1 0-3ZM6 12h3a3 3 0 0 1 3 3v3H9a3 3 0 0 1-3-3v-3Zm9 3a3 3 0 0 1 3-3h3v3a3 3 0 0 1-3 3h-3v-3Z"
            />
        </svg>
    </div>
    <span
        class="truncate text-base font-bold tracking-tight text-neutral-900 dark:text-white group-data-[collapsible=icon]:hidden"
    >
        {name}
    </span>
</div>
