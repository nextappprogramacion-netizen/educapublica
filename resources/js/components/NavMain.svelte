<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import Plus from '@lucide/svelte/icons/plus';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { toUrl } from '@/lib/utils';
    import type { NavItem } from '@/types';

    export type NavSection = {
        label?: string;
        actionBadge?: boolean;
        items: NavItem[];
    };

    let {
        sections = [],
        items = [],
    }: {
        sections?: NavSection[];
        items?: NavItem[];
    } = $props();

    const effectiveSections = $derived(
        sections.length > 0
            ? sections
            : items.length > 0
              ? [{ label: 'Platform', items }]
              : [],
    );

    const url = currentUrlState();
</script>

<div class="flex flex-col gap-5 px-1">
    {#each effectiveSections as section (section.label || 'section')}
        <div class="flex flex-col gap-1">
            {#if section.label}
                <div
                    class="flex items-center justify-between px-3 py-1 group-data-[collapsible=icon]:hidden"
                >
                    <span
                        class="text-[11px] font-bold tracking-wider text-neutral-400 uppercase dark:text-neutral-500"
                    >
                        {section.label}
                    </span>
                    {#if section.actionBadge}
                        <span
                            class="flex size-4 items-center justify-center rounded-full bg-blue-500 text-white shadow-xs"
                            title="Agregar"
                        >
                            <Plus class="size-2.5 stroke-[3]" />
                        </span>
                    {/if}
                </div>
            {/if}

            <div class="flex flex-col gap-1">
                {#each section.items as item (toUrl(item.href))}
                    {@const isActive = url.isCurrentUrl(item.href, url.currentUrl)}
                    <Link
                        href={toUrl(item.href)}
                        class={isActive
                            ? 'group flex h-11 w-full items-center gap-3 rounded-full bg-neutral-900 px-4 text-sm font-medium text-white shadow-sm transition-all dark:bg-white dark:text-neutral-950 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:px-0'
                            : 'group flex h-11 w-full items-center gap-3 rounded-full px-4 text-sm font-medium text-neutral-600 transition-colors hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800/60 dark:hover:text-white group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:px-0'}
                    >
                        {#if item.icon}
                            <item.icon
                                class={isActive
                                    ? 'size-4.5 shrink-0 text-white dark:text-neutral-950'
                                    : 'size-4.5 shrink-0 text-neutral-500 transition-colors group-hover:text-neutral-900 dark:text-neutral-400 dark:group-hover:text-white'}
                            />
                        {/if}
                        <span class="truncate group-data-[collapsible=icon]:hidden">
                            {item.title}
                        </span>
                        {#if isActive}
                            <ChevronDown
                                class="ml-auto size-4 shrink-0 text-white/80 dark:text-neutral-950/80 group-data-[collapsible=icon]:hidden"
                            />
                        {/if}
                    </Link>
                {/each}
            </div>
        </div>
    {/each}
</div>
