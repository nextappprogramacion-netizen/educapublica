<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import Calendar from '@lucide/svelte/icons/calendar';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Landmark from '@lucide/svelte/icons/landmark';
    import School from '@lucide/svelte/icons/school';
    import Settings from '@lucide/svelte/icons/settings';
    import Breadcrumbs from '@/components/Breadcrumbs.svelte';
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

    const currentPath = $derived(page.url.split('?')[0]);
    const isImportActive = $derived(currentPath.startsWith('/students/import'));
    const isClassroomsActive = $derived(
        currentPath.startsWith('/students/classrooms') ||
        currentPath.startsWith('/students/levels') ||
        currentPath.startsWith('/students/school-years') ||
        currentPath.startsWith('/academic'),
    );
    const isStudentsActive = $derived(
        currentPath.startsWith('/students') &&
        !isImportActive &&
        !currentPath.startsWith('/students/classrooms') &&
        !currentPath.startsWith('/students/levels') &&
        !currentPath.startsWith('/students/school-years'),
    );
    const isStudentOrAcademicModule = $derived(
        currentPath.startsWith('/students') || currentPath.startsWith('/academic'),
    );

    const isInstitutionalModule = $derived(currentPath.startsWith('/institutional'));
    const isInstDashboardActive = $derived(currentPath === '/institutional');
    const isInstStructureActive = $derived(currentPath.startsWith('/institutional/structure'));
    const isInstSchoolYearsActive = $derived(currentPath.startsWith('/institutional/school-years'));
    const isInstCalendarActive = $derived(currentPath.startsWith('/institutional/calendar'));
    const isInstSettingsActive = $derived(currentPath.startsWith('/institutional/settings'));
</script>

<header
    class="flex h-16 shrink-0 items-center justify-between gap-3.5 border-b border-sidebar-border/70 px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-6"
>
    <div class="flex items-center gap-3.5 min-w-0">
        <div class="flex items-center gap-2 shrink-0">
            <SidebarTrigger class="-ml-1 shrink-0" />
            {#if breadcrumbs && breadcrumbs.length > 0}
                <div class="hidden sm:flex items-center">
                    <Breadcrumbs {breadcrumbs} />
                </div>
            {/if}
        </div>

        {#if isStudentOrAcademicModule}
            <div class="hidden sm:block h-4 w-px bg-neutral-200 dark:bg-neutral-800 shrink-0"></div>

            <nav
                class="flex items-center gap-1 sm:gap-1.5 overflow-x-auto scrollbar-none"
                aria-label="Navegación del módulo"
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
                    href={toUrl(students.classrooms.index())}
                    class="group inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors {isClassroomsActive
                        ? 'bg-neutral-100 font-semibold text-neutral-900 dark:bg-neutral-800 dark:text-white'
                        : 'text-neutral-600 hover:bg-neutral-100/60 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800/50 dark:hover:text-white'}"
                >
                    <School
                        class="size-3.5 shrink-0 transition-colors {isClassroomsActive
                            ? 'text-neutral-900 dark:text-white'
                            : 'text-neutral-400 group-hover:text-neutral-600 dark:text-neutral-500 dark:group-hover:text-neutral-300'}"
                    />
                    <span>Estructura Escolar</span>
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
        {:else if isInstitutionalModule}
            <div class="hidden sm:block h-4 w-px bg-neutral-200 dark:bg-neutral-800 shrink-0"></div>

            <nav
                class="flex items-center gap-1 sm:gap-1.5 overflow-x-auto scrollbar-none"
                aria-label="Navegación del módulo institucional"
            >
                <Link
                    href={toUrl(institutional.dashboard())}
                    class="group inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors {isInstDashboardActive
                        ? 'bg-neutral-100 font-semibold text-neutral-900 dark:bg-neutral-800 dark:text-white'
                        : 'text-neutral-600 hover:bg-neutral-100/60 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800/50 dark:hover:text-white'}"
                >
                    <Landmark
                        class="size-3.5 shrink-0 transition-colors {isInstDashboardActive
                            ? 'text-neutral-900 dark:text-white'
                            : 'text-neutral-400 group-hover:text-neutral-600 dark:text-neutral-500 dark:group-hover:text-neutral-300'}"
                    />
                    <span>Panel</span>
                </Link>

                <Link
                    href={toUrl(institutional.structure.index())}
                    class="group inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors {isInstStructureActive
                        ? 'bg-neutral-100 font-semibold text-neutral-900 dark:bg-neutral-800 dark:text-white'
                        : 'text-neutral-600 hover:bg-neutral-100/60 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800/50 dark:hover:text-white'}"
                >
                    <GraduationCap
                        class="size-3.5 shrink-0 transition-colors {isInstStructureActive
                            ? 'text-neutral-900 dark:text-white'
                            : 'text-neutral-400 group-hover:text-neutral-600 dark:text-neutral-500 dark:group-hover:text-neutral-300'}"
                    />
                    <span>Estructura Educativa</span>
                </Link>

                <Link
                    href={toUrl(institutional.schoolYears.index())}
                    class="group inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors {isInstSchoolYearsActive
                        ? 'bg-neutral-100 font-semibold text-neutral-900 dark:bg-neutral-800 dark:text-white'
                        : 'text-neutral-600 hover:bg-neutral-100/60 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800/50 dark:hover:text-white'}"
                >
                    <CalendarDays
                        class="size-3.5 shrink-0 transition-colors {isInstSchoolYearsActive
                            ? 'text-neutral-900 dark:text-white'
                            : 'text-neutral-400 group-hover:text-neutral-600 dark:text-neutral-500 dark:group-hover:text-neutral-300'}"
                    />
                    <span>Años Escolares</span>
                </Link>

                <Link
                    href={toUrl(institutional.calendar.index())}
                    class="group inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors {isInstCalendarActive
                        ? 'bg-neutral-100 font-semibold text-neutral-900 dark:bg-neutral-800 dark:text-white'
                        : 'text-neutral-600 hover:bg-neutral-100/60 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800/50 dark:hover:text-white'}"
                >
                    <Calendar
                        class="size-3.5 shrink-0 transition-colors {isInstCalendarActive
                            ? 'text-neutral-900 dark:text-white'
                            : 'text-neutral-400 group-hover:text-neutral-600 dark:text-neutral-500 dark:group-hover:text-neutral-300'}"
                    />
                    <span>Calendario</span>
                </Link>

                <Link
                    href={toUrl(institutional.settings.edit())}
                    class="group inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors {isInstSettingsActive
                        ? 'bg-neutral-100 font-semibold text-neutral-900 dark:bg-neutral-800 dark:text-white'
                        : 'text-neutral-600 hover:bg-neutral-100/60 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800/50 dark:hover:text-white'}"
                >
                    <Settings
                        class="size-3.5 shrink-0 transition-colors {isInstSettingsActive
                            ? 'text-neutral-900 dark:text-white'
                            : 'text-neutral-400 group-hover:text-neutral-600 dark:text-neutral-500 dark:group-hover:text-neutral-300'}"
                    />
                    <span>Configuración</span>
                </Link>
            </nav>
        {/if}
    </div>
</header>
