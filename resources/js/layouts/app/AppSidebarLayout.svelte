<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import AppContent from '@/components/AppContent.svelte';
    import AppShell from '@/components/AppShell.svelte';
    import AppSidebar from '@/components/AppSidebar.svelte';
    import AppSidebarHeader from '@/components/AppSidebarHeader.svelte';
    import { Toaster } from '@/components/ui/sonner';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
        children,
    }: {
        breadcrumbs?: BreadcrumbItem[];
        children?: Snippet;
    } = $props();

    const currentPath = $derived(page.url.split('?')[0]);

    function matchesPrefix(pathname: string, prefix: string): boolean {
        return pathname === prefix || pathname.startsWith(`${prefix}/`);
    }

    const isOdooModule = $derived(
        matchesPrefix(currentPath, '/institutional') ||
            matchesPrefix(currentPath, '/students') ||
            matchesPrefix(currentPath, '/qr-identification') ||
            matchesPrefix(currentPath, '/attendance-register') ||
            matchesPrefix(currentPath, '/attendance'),
    );
</script>

<AppShell variant="sidebar">
    <AppSidebar />
    <AppContent
        variant="sidebar"
        class={isOdooModule
            ? 'h-dvh min-w-0 overflow-hidden rounded-none md:h-[calc(100dvh-1rem)] md:w-auto md:peer-data-[variant=inset]:rounded-none'
            : 'min-h-svh min-w-0 overflow-x-clip rounded-none md:min-h-[calc(100dvh-1rem)] md:w-auto md:peer-data-[variant=inset]:rounded-none'}
    >
        <AppSidebarHeader {breadcrumbs} />
        {@render children?.()}
    </AppContent>
    <Toaster />
</AppShell>
