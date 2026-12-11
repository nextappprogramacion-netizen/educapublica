<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import ClipboardCheck from '@lucide/svelte/icons/clipboard-check';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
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
    import attendanceRegister from '@/routes/attendance-register';
    import institutional from '@/routes/institutional';
    import qr from '@/routes/qr';
    import type { NavItem } from '@/types';

    type TenantNavigationData = {
        activeInstitutionId: number;
        institutions: { id: number; name: string }[];
    };

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const user = $derived(page.props.auth?.user);
    const firstName = $derived(
        user?.name ? user.name.split(' ')[0] : 'Profesor',
    );
    const tenant = $derived(
        (page.props.tenant ?? null) as TenantNavigationData | null,
    );

    function switchInstitution(institutionId: string): void {
        if (!institutionId) return;

        router.visit(
            `${window.location.pathname}?institution_id=${encodeURIComponent(institutionId)}`,
        );
    }

    const navSections: { label: string; items: NavItem[] }[] = [
        {
            label: 'Inicio',
            items: [
                {
                    title: 'Dashboard',
                    href: dashboard(),
                    icon: LayoutGrid,
                },
            ],
        },
        {
            label: 'Gestión institucional',
            items: [
                {
                    title: 'Gestión Institucional',
                    href: institutional.structure.classrooms(),
                    icon: Landmark,
                },
                {
                    title: 'Estudiantes',
                    href: institutional.students.index(),
                    icon: GraduationCap,
                },
            ],
        },
        {
            label: 'Control de asistencia',
            items: [
                {
                    title: 'Identificación QR',
                    href: qr.index(),
                    icon: QrCode,
                },
                {
                    title: 'Control de Asistencia',
                    href: attendance.scan(),
                    icon: ScanLine,
                },
                {
                    title: 'Registro de Asistencia',
                    href: attendanceRegister.dashboard(),
                    icon: ClipboardCheck,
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
            {#if tenant?.institutions?.length > 0}
                <label class="mt-3 block text-xs font-medium text-neutral-500" for="active-institution">
                    Colegio activo
                </label>
                <select
                    id="active-institution"
                    class="mt-1 w-full rounded-md border border-neutral-200 bg-white px-2 py-1.5 text-sm text-neutral-800 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100"
                    value={tenant.activeInstitutionId}
                    onchange={(event) => switchInstitution(event.currentTarget.value)}
                    aria-label="Seleccionar colegio activo"
                >
                    {#each tenant.institutions as institution (institution.id)}
                        <option value={institution.id}>{institution.name}</option>
                    {/each}
                </select>
            {/if}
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
