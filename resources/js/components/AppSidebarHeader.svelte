<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import Calendar from '@lucide/svelte/icons/calendar';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import Clock from '@lucide/svelte/icons/clock';
    import DoorOpen from '@lucide/svelte/icons/door-open';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Layers from '@lucide/svelte/icons/layers';
    import Settings from '@lucide/svelte/icons/settings';
    import Breadcrumbs from '@/components/Breadcrumbs.svelte';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuTrigger,
    } from '@/components/ui/dropdown-menu';
    import { SidebarTrigger } from '@/components/ui/sidebar';
    import { toUrl } from '@/lib/utils';
    import institutional from '@/routes/institutional';
    import students from '@/routes/students';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
    }: {
        breadcrumbs?: BreadcrumbItem[];
    } = $props();

    let structureMenuOpen = $state(false);

    const currentPath = $derived(page.url.split('?')[0]);

    const isStudentsModule = $derived(currentPath.startsWith('/students'));
    const isImportActive = $derived(currentPath.startsWith('/students/import'));
    const isStudentsActive = $derived(
        currentPath.startsWith('/students') && !isImportActive,
    );

    const isInstitutionalModule = $derived(currentPath.startsWith('/institutional'));
    const isInstStructureActive = $derived(currentPath.startsWith('/institutional/structure'));
    const isInstSchoolYearsActive = $derived(currentPath.startsWith('/institutional/school-years'));
    const isInstCalendarActive = $derived(currentPath.startsWith('/institutional/calendar'));
    const isInstSettingsActive = $derived(currentPath.startsWith('/institutional/settings'));

    const structureMenuItems = [
        {
            key: 'classrooms',
            title: 'Aulas',
            description: 'Secciones, capacidad y asignación de turnos',
            href: toUrl(institutional.structure.classrooms()),
            icon: DoorOpen,
        },
        {
            key: 'grades',
            title: 'Grados',
            description: 'Catálogo y orden de grados académicos',
            href: toUrl(institutional.structure.grades()),
            icon: BookOpen,
        },
        {
            key: 'levels',
            title: 'Nivel Educativo',
            description: 'Inicial, Primaria, Secundaria y otros',
            href: toUrl(institutional.structure.levels()),
            icon: Layers,
        },
        {
            key: 'shifts',
            title: 'Turnos',
            description: 'Horarios escolares y tolerancias',
            href: toUrl(institutional.structure.shifts()),
            icon: Clock,
        },
    ];
</script>

{#if isInstitutionalModule}
    <!-- Odoo 13 Main Navbar (sin fondo de color) -->
    <header
        class="flex h-12 shrink-0 items-center justify-between gap-3 border-b border-[#dee2e6] bg-transparent px-3 text-[#4c4c4c] transition-[width,height] ease-linear md:px-4 dark:border-neutral-800 dark:text-neutral-200"
    >
        <div class="flex min-w-0 items-center gap-1.5">
            <SidebarTrigger class="-ml-0.5 shrink-0" />

            <Link
                href={toUrl(institutional.structure.classrooms())}
                class="hidden shrink-0 items-center px-2 py-1 text-[15px] font-semibold tracking-tight text-[#212529] transition-colors hover:text-[#714B67] sm:inline-flex dark:text-white dark:hover:text-purple-300"
            >
                Gestión Institucional
            </Link>

            <div
                class="hidden h-4 w-px shrink-0 bg-[#dee2e6] sm:block dark:bg-neutral-800"
            ></div>

            <nav
                class="flex flex-wrap items-center gap-0.5"
                aria-label="Navegación del módulo institucional"
            >
                <DropdownMenu bind:open={structureMenuOpen}>
                    <DropdownMenuTrigger asChild>
                        {#snippet children(triggerProps)}
                            <button
                                {...triggerProps}
                                type="button"
                                class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isInstStructureActive ||
                                structureMenuOpen
                                    ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                                    : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                            >
                                <span>Estructura Educativa</span>
                                <ChevronDown
                                    class="size-3.5 shrink-0 transition-transform duration-150 {structureMenuOpen
                                        ? 'rotate-180'
                                        : ''} {isInstStructureActive ||
                                    structureMenuOpen
                                        ? 'text-[#00A09D] dark:text-teal-400'
                                        : 'text-[#6c757d]'}"
                                />
                            </button>
                        {/snippet}
                    </DropdownMenuTrigger>

                    <DropdownMenuContent
                        align="start"
                        sideOffset={0}
                        class="w-60 rounded-none border border-[#dee2e6] bg-white p-1 text-[#212529] shadow-lg dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100"
                    >
                        <div class="flex flex-col">
                            {#each structureMenuItems as item (item.key)}
                                {@const isItemActive =
                                    currentPath === item.href}
                                <DropdownMenuItem asChild>
                                    {#snippet children({ onClick })}
                                        <Link
                                            href={item.href}
                                            onclick={onClick}
                                            class="flex items-center gap-2.5 rounded-none px-3 py-2 text-[13px] transition-colors {isItemActive
                                                ? 'bg-[#e6f6f5] font-semibold text-[#007a78] dark:bg-teal-950/60 dark:text-teal-300'
                                                : 'text-[#4c4c4c] hover:bg-[#f8f9fa] hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800 dark:hover:text-white'}"
                                        >
                                            <item.icon
                                                class="size-3.5 shrink-0 {isItemActive
                                                    ? 'text-[#00A09D]'
                                                    : 'text-[#714B67] dark:text-purple-400'}"
                                            />
                                            <span>{item.title}</span>
                                        </Link>
                                    {/snippet}
                                </DropdownMenuItem>
                            {/each}
                        </div>
                    </DropdownMenuContent>
                </DropdownMenu>

                <Link
                    href={toUrl(institutional.schoolYears.index())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isInstSchoolYearsActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Años Escolares</span>
                </Link>

                <Link
                    href={toUrl(institutional.calendar.index())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isInstCalendarActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Calendario</span>
                </Link>

                <Link
                    href={toUrl(institutional.settings.edit())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isInstSettingsActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Configuración</span>
                </Link>
            </nav>
        </div>
    </header>
{:else}
    <header
        class="flex h-16 shrink-0 items-center justify-between gap-3.5 border-b border-sidebar-border/70 px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-6"
    >
        <div class="flex min-w-0 items-center gap-3.5">
            <div class="flex shrink-0 items-center gap-2">
                <SidebarTrigger class="-ml-1 shrink-0" />
                {#if breadcrumbs && breadcrumbs.length > 0}
                    <div class="hidden items-center sm:flex">
                        <Breadcrumbs {breadcrumbs} />
                    </div>
                {/if}
            </div>

            {#if isStudentsModule}
                <div
                    class="hidden h-4 w-px shrink-0 bg-neutral-200 sm:block dark:bg-neutral-800"
                ></div>

                <nav
                    class="scrollbar-none flex items-center gap-1 overflow-x-auto sm:gap-1.5"
                    aria-label="Navegación del módulo de alumnos"
                >
                    <Link
                        href={toUrl(students.index())}
                        class="group inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors {isStudentsActive
                            ? 'bg-neutral-100 font-semibold text-neutral-900 dark:bg-neutral-800 dark:text-white'
                            : 'text-neutral-600 hover:bg-neutral-100/60 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800/50 dark:hover:text-white'}"
                    >
                        <GraduationCap
                            class="size-3.5 shrink-0 transition-colors {isStudentsActive
                                ? 'text-neutral-900 dark:text-white'
                                : 'text-neutral-400 group-hover:text-neutral-600 dark:text-neutral-500 dark:group-hover:text-neutral-300'}"
                        />
                        <span>Alumnos</span>
                    </Link>

                    <Link
                        href={toUrl(students.import.index())}
                        class="group inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors {isImportActive
                            ? 'bg-neutral-100 font-semibold text-neutral-900 dark:bg-neutral-800 dark:text-white'
                            : 'text-neutral-600 hover:bg-neutral-100/60 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800/50 dark:hover:text-white'}"
                    >
                        <FileSpreadsheet
                            class="size-3.5 shrink-0 transition-colors {isImportActive
                                ? 'text-neutral-900 dark:text-white'
                                : 'text-neutral-400 group-hover:text-neutral-600 dark:text-neutral-500 dark:group-hover:text-neutral-300'}"
                        />
                        <span>Importación</span>
                    </Link>
                </nav>
            {/if}
        </div>
    </header>
{/if}
