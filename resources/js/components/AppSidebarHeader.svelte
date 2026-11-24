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
        currentPath.startsWith('/students/classrooms') || currentPath.startsWith('/academic'),
    );
    const isStudentsActive = $derived(
        currentPath.startsWith('/students') && !isImportActive && !currentPath.startsWith('/students/classrooms'),
    );
    const isStudentOrAcademicModule = $derived(
        currentPath.startsWith('/students') || currentPath.startsWith('/academic'),
    );
</script>

<header
    class="flex h-16 shrink-0 items-center justify-start gap-3.5 border-b border-sidebar-border/70 px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-6"
>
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
            class="flex items-center gap-1 rounded-xl border border-neutral-200/80 bg-neutral-100/90 p-1 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900 shrink-0"
            aria-label="Navegación del módulo"
        >
            <Link
                href={toUrl(students.index())}
                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold transition-all {isStudentsActive
                    ? 'bg-white text-neutral-950 shadow-xs dark:bg-neutral-800 dark:text-white'
                    : 'text-neutral-600 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white'}"
            >
                <GraduationCap class="size-3.5" />
                <span>ALUMNOS</span>
            </Link>

            <Link
                href={toUrl(students.classrooms.index())}
                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold transition-all {isClassroomsActive
                    ? 'bg-white text-neutral-950 shadow-xs dark:bg-neutral-800 dark:text-white'
                    : 'text-neutral-600 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white'}"
            >
                <School class="size-3.5" />
                <span>Estructura Escolar</span>
            </Link>

            <Link
                href={toUrl(students.import.index())}
                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold transition-all {isImportActive
                    ? 'bg-white text-neutral-950 shadow-xs dark:bg-neutral-800 dark:text-white'
                    : 'text-neutral-600 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white'}"
            >
                <FileSpreadsheet class="size-3.5" />
                <span>Importación</span>
            </Link>
        </nav>
    {/if}
</header>
