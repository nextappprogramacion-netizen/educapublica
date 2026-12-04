<script lang="ts">
    import { Link } from '@inertiajs/svelte';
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

    function normalizePath(path: string): string {
        const clean = path.split('?')[0].split('#')[0];
        return clean.length > 1 && clean.endsWith('/')
            ? clean.slice(0, -1)
            : clean;
    }

    function matchesPrefix(pathname: string, prefix: string): boolean {
        return pathname === prefix || pathname.startsWith(`${prefix}/`);
    }

    function isItemActive(item: NavItem, currentPathname: string): boolean {
        if (item.isActive !== undefined) {
            return item.isActive;
        }

        const resolvedHref = normalizePath(toUrl(item.href));
        const currentPath = normalizePath(currentPathname);

        if (resolvedHref === '/dashboard' || resolvedHref === '/') {
            return currentPath === resolvedHref;
        }

        if (matchesPrefix(resolvedHref, '/institutional/students')) {
            return matchesPrefix(currentPath, '/institutional/students');
        }

        if (matchesPrefix(resolvedHref, '/institutional')) {
            return (
                matchesPrefix(currentPath, '/institutional') &&
                !matchesPrefix(currentPath, '/institutional/students')
            );
        }

        if (matchesPrefix(resolvedHref, '/qr-identification')) {
            return matchesPrefix(currentPath, '/qr-identification');
        }

        if (matchesPrefix(resolvedHref, '/attendance-register')) {
            return matchesPrefix(currentPath, '/attendance-register');
        }

        if (matchesPrefix(resolvedHref, '/attendance')) {
            return matchesPrefix(currentPath, '/attendance');
        }

        return matchesPrefix(currentPath, resolvedHref);
    }
</script>

<div class="flex flex-col gap-1">
    {#each effectiveSections as section, idx (section.label || idx)}
        <div class="flex flex-col gap-0.5">
            {#if section.label}
                <div
                    class="px-3 py-1 group-data-[collapsible=icon]:hidden"
                >
                    <span
                        class="text-[11px] font-bold tracking-wider text-[#6c757d] uppercase dark:text-neutral-500"
                    >
                        {section.label}
                    </span>
                </div>
            {/if}

            <div class="flex flex-col gap-0.5">
                {#each section.items as item (toUrl(item.href))}
                    {@const resolvedHref = toUrl(item.href)}
                    {@const isActive = isItemActive(item, url.currentUrl)}
                    <Link
                        href={resolvedHref}
                        title={item.title}
                        class={isActive
                            ? 'group flex h-10 w-full items-center gap-3 border-l-3 border-[#00A09D] bg-[#e6f6f5] px-3 text-[13px] font-semibold text-[#007a78] transition-colors dark:border-teal-400 dark:bg-teal-950/60 dark:text-teal-300 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:border-l-0 group-data-[collapsible=icon]:px-0'
                            : 'group flex h-10 w-full items-center gap-3 border-l-3 border-transparent px-3 text-[13px] font-medium text-[#4c4c4c] transition-colors hover:bg-[#f0f2f5] hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/70 dark:hover:text-white group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:border-l-0 group-data-[collapsible=icon]:px-0'}
                    >
                        {#if item.icon}
                            <item.icon
                                class={isActive
                                    ? 'size-4 shrink-0 text-[#00A09D] dark:text-teal-400'
                                    : 'size-4 shrink-0 text-[#6c757d] transition-colors group-hover:text-[#714B67] dark:text-neutral-400 dark:group-hover:text-purple-300'}
                            />
                        {/if}
                        <span class="truncate group-data-[collapsible=icon]:hidden">
                            {item.title}
                        </span>
                    </Link>
                {/each}
            </div>
        </div>
    {/each}
</div>
