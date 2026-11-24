<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import School from '@lucide/svelte/icons/school';
    import Breadcrumbs from '@/components/Breadcrumbs.svelte';
    import { SidebarTrigger } from '@/components/ui/sidebar';
    import { toUrl } from '@/lib/utils';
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
                class="flex items-center gap-1 rounded-xl border border-neutral-200/80 bg-neutral-100/90 p-1 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900/90 shrink-0"
                aria-label="Navegación del módulo"
            >
                <Link
                    href={toUrl(students.index())}
                    class="group relative inline-flex items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-semibold transition-all duration-150 {isStudentsActive
                        ? 'bg-white text-neutral-900 shadow-xs ring-1 ring-black/5 dark:bg-neutral-800 dark:text-white dark:ring-white/10'
                        : 'text-neutral-500 hover:bg-white/60 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800/50 dark:hover:text-white'}"
                >
                    <GraduationCap
                        class="size-3.5 shrink-0 transition-colors {isStudentsActive
                            ? 'text-blue-600 dark:text-blue-400'
                            : 'text-neutral-400 group-hover:text-neutral-700 dark:group-hover:text-neutral-300'}"
                    />
                    <span>Alumnos</span>
                    {#if isStudentsActive}
                        <span class="size-1.5 rounded-full bg-blue-600 dark:bg-blue-400"></span>
                    {/if}
                </Link>

                <Link
                    href={toUrl(students.classrooms.index())}
                    class="group relative inline-flex items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-semibold transition-all duration-150 {isClassroomsActive
                        ? 'bg-white text-neutral-900 shadow-xs ring-1 ring-black/5 dark:bg-neutral-800 dark:text-white dark:ring-white/10'
                        : 'text-neutral-500 hover:bg-white/60 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800/50 dark:hover:text-white'}"
                >
                    <School
                        class="size-3.5 shrink-0 transition-colors {isClassroomsActive
                            ? 'text-blue-600 dark:text-blue-400'
                            : 'text-neutral-400 group-hover:text-neutral-700 dark:group-hover:text-neutral-300'}"
                    />
                    <span>Estructura Escolar</span>
                    {#if isClassroomsActive}
                        <span class="size-1.5 rounded-full bg-blue-600 dark:bg-blue-400"></span>
                    {/if}
                </Link>

                <Link
                    href={toUrl(students.import.index())}
                    class="group relative inline-flex items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-semibold transition-all duration-150 {isImportActive
                        ? 'bg-white text-neutral-900 shadow-xs ring-1 ring-black/5 dark:bg-neutral-800 dark:text-white dark:ring-white/10'
                        : 'text-neutral-500 hover:bg-white/60 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800/50 dark:hover:text-white'}"
                >
                    <FileSpreadsheet
                        class="size-3.5 shrink-0 transition-colors {isImportActive
                            ? 'text-blue-600 dark:text-blue-400'
                            : 'text-neutral-400 group-hover:text-neutral-700 dark:group-hover:text-neutral-300'}"
                    />
                    <span>Importación</span>
                    {#if isImportActive}
                        <span class="size-1.5 rounded-full bg-blue-600 dark:bg-blue-400"></span>
                    {/if}
                </Link>
            </nav>
        {/if}
    </div>
</header>
