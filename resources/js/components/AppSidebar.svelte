<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import Building2 from '@lucide/svelte/icons/building-2';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import History from '@lucide/svelte/icons/history';
    import Landmark from '@lucide/svelte/icons/landmark';
    import LayoutGrid from '@lucide/svelte/icons/layout-grid';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import ScanLine from '@lucide/svelte/icons/scan-line';
    import type { Snippet } from 'svelte';
    import AppLogo from '@/components/AppLogo.svelte';
    import NavMain from '@/components/NavMain.svelte';
    import NavUser from '@/components/NavUser.svelte';
    import SidebarPromoCard from '@/components/SidebarPromoCard.svelte';
    import {
        Sidebar,
        SidebarContent,
        SidebarFooter,
        SidebarHeader,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
    } from '@/components/ui/sidebar';
    import { toUrl } from '@/lib/utils';
    import { dashboard } from '@/routes';
    import attendance from '@/routes/attendance';
    import institutional from '@/routes/institutional';
    import qr from '@/routes/qr';
    import students from '@/routes/students';
    import type { NavItem } from '@/types';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const user = $derived(page.props.auth?.user);
    const firstName = $derived(
        user?.name ? user.name.split(' ')[0] : 'Profesor',
    );

    const navSections = [
        {
            label: 'Home',
            items: [
                {
                    title: 'Dashboard',
                    href: dashboard(),
                    icon: LayoutGrid,
                },
            ],
        },
        {
            label: 'Gestión',
            actionBadge: true,
            items: [
                {
                    title: 'Gestión de Alumnos',
                    href: students.index(),
                    icon: GraduationCap,
                },
                {
                    title: 'Identificación QR',
                    href: qr.index(),
                    icon: QrCode,
                },
            ],
        },
        {
            label: 'Control de Asistencia',
            items: [
                {
                    title: 'Terminal de Asistencia',
                    href: attendance.scan(),
                    icon: ScanLine,
                },
                {
                    title: 'Historial de Asistencia',
                    href: attendance.history(),
                    icon: History,
                },
            ],
        },
        {
            label: 'Gestión Institucional',
            items: [
                {
                    title: 'Panel Institucional',
                    href: institutional.dashboard(),
                    icon: Landmark,
                },
                {
                    title: 'Datos del Colegio',
                    href: institutional.settings.edit(),
                    icon: Building2,
                },
                {
                    title: 'Años Escolares',
                    href: institutional.schoolYears.index(),
                    icon: CalendarDays,
                },
                {
                    title: 'Estructura Educativa',
                    href: institutional.structure.index(),
                    icon: GraduationCap,
                },
                {
                    title: 'Calendario Escolar',
                    href: institutional.calendar.index(),
                    icon: CalendarDays,
                },
            ],
        },
    ];
</script>

<Sidebar
    collapsible="icon"
    variant="inset"
    class="border-r border-neutral-200/80 bg-white dark:border-neutral-800 dark:bg-neutral-950"
>
    <SidebarHeader class="p-4 pb-2">
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton
                    size="lg"
                    asChild
                    class="h-auto p-0 hover:bg-transparent"
                >
                    {#snippet children(props)}
                        <Link
                            {...props}
                            href={toUrl(dashboard())}
                            class={props.class}
                        >
                            <AppLogo />
                        </Link>
                    {/snippet}
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>

        <!-- Welcome Banner matching design reference -->
        <div class="px-1 pt-4 pb-1 group-data-[collapsible=icon]:hidden">
            <h2
                class="text-2xl font-bold tracking-tight text-neutral-900 leading-[1.15] dark:text-white"
            >
                Bienvenido<br />Prof. {firstName}!
            </h2>
            <p class="mt-1 text-xs font-medium text-neutral-400">
                Panel de gestión escolar
            </p>
        </div>
    </SidebarHeader>

    <SidebarContent class="flex flex-col justify-between px-3 py-2 overflow-x-hidden">
        <div>
            <NavMain sections={navSections} />
        </div>

        <!-- Promo card at bottom of content matching exact item width -->
        <div class="px-1 pt-2">
            <SidebarPromoCard />
        </div>
    </SidebarContent>

    <SidebarFooter class="p-4 pt-2">
        <NavUser />
    </SidebarFooter>
</Sidebar>
{@render children?.()}
