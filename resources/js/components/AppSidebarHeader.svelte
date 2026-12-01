<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import Building2 from '@lucide/svelte/icons/building-2';
    import Calendar from '@lucide/svelte/icons/calendar';
    import CalendarCog from '@lucide/svelte/icons/calendar-cog';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import Clock from '@lucide/svelte/icons/clock';
    import DoorOpen from '@lucide/svelte/icons/door-open';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Layers from '@lucide/svelte/icons/layers';
    import Settings from '@lucide/svelte/icons/settings';
    import UserCheck from '@lucide/svelte/icons/user-check';
    import Users from '@lucide/svelte/icons/users';
    import Breadcrumbs from '@/components/Breadcrumbs.svelte';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuSeparator,
        DropdownMenuTrigger,
    } from '@/components/ui/dropdown-menu';
    import { SidebarTrigger } from '@/components/ui/sidebar';
    import { toUrl } from '@/lib/utils';
    import attendance from '@/routes/attendance';
    import attendanceRegister from '@/routes/attendance-register';
    import institutional from '@/routes/institutional';
    import qr from '@/routes/qr';
    import students from '@/routes/students';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
    }: {
        breadcrumbs?: BreadcrumbItem[];
    } = $props();

    let structureMenuOpen = $state(false);
    let studentsMenuOpen = $state(false);
    let teachersMenuOpen = $state(false);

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
    const isInstEnrollmentsActive = $derived(currentPath.startsWith('/institutional/enrollments'));
    const isInstStudentsActive = $derived(currentPath.startsWith('/institutional/students'));
    const isInstTeachersActive = $derived(currentPath.startsWith('/institutional/teachers'));
    const isInstSettingsActive = $derived(currentPath.startsWith('/institutional/settings'));

    const isQrModule = $derived(currentPath.startsWith('/qr-identification'));
    const isQrBulkActive = $derived(currentPath.startsWith('/qr-identification/bulk'));
    const isQrBatchesActive = $derived(currentPath.startsWith('/qr-identification/batches'));
    const isQrHistoryActive = $derived(currentPath.startsWith('/qr-identification/history'));
    const isQrIndexActive = $derived(
        isQrModule && !isQrBulkActive && !isQrBatchesActive && !isQrHistoryActive,
    );

    const isAttendanceRegisterModule = $derived(
        currentPath.startsWith('/attendance-register'),
    );
    const isRegDashboardActive = $derived(
        currentPath.startsWith('/attendance-register/dashboard'),
    );
    const isRegIncidentsActive = $derived(
        currentPath.startsWith('/attendance-register/incidents'),
    );
    const isRegJustificationsActive = $derived(
        currentPath.startsWith('/attendance-register/justifications'),
    );
    const isRegReportsActive = $derived(
        currentPath.startsWith('/attendance-register/reports'),
    );
    const isRegDailyActive = $derived(
        isAttendanceRegisterModule &&
            !isRegDashboardActive &&
            !isRegIncidentsActive &&
            !isRegJustificationsActive &&
            !isRegReportsActive,
    );

    const isAttendanceModule = $derived(
        currentPath.startsWith('/attendance') && !isAttendanceRegisterModule,
    );
    const isAttendanceScannerActive = $derived(currentPath.startsWith('/attendance/scanner'));
    const isAttendanceHistoryActive = $derived(currentPath.startsWith('/attendance/history'));
    const isAttendanceGatesActive = $derived(currentPath.startsWith('/attendance/gates'));
    const isAttendanceScanActive = $derived(
        isAttendanceModule &&
            !isAttendanceScannerActive &&
            !isAttendanceHistoryActive &&
            !isAttendanceGatesActive,
    );

    const structureMenuItems = [
        {
            key: 'classrooms',
            title: 'Secciones & Aulas',
            description: 'Secciones, capacidad y asignación de turnos',
            href: toUrl(institutional.structure.classrooms()),
            icon: DoorOpen,
        },
        {
            key: 'grades',
            title: 'Grados Curriculares',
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
            title: 'Aulas y Turnos',
            description: 'Horarios escolares y tolerancias',
            href: toUrl(institutional.structure.shifts()),
            icon: Clock,
        },
        {
            key: 'tutors',
            title: 'Asignaciones de Tutores',
            description: 'Tutores responsables por aula y sección',
            href: toUrl(institutional.structure.tutors()),
            icon: UserCheck,
        },
        {
            key: 'capacity',
            title: 'Aforos y Capacidad de Infraestructura',
            description: 'Capacidad normativa y aforo de aulas',
            href: toUrl(institutional.structure.capacity()),
            icon: Building2,
        },
        {
            key: 'academicPeriod',
            title: 'Configuración de Período Lectivo',
            description: 'Parámetros y vigencia del período lectivo',
            href: toUrl(institutional.structure.academicPeriod()),
            icon: CalendarCog,
        },
    ];

    const institutionalStudentsMenuItems = [
        {
            key: 'students-register',
            title: 'Registro de Estudiantes',
            href: toUrl(institutional.students.index()),
            icon: GraduationCap,
        },
        {
            key: 'students-import',
            title: 'Importación',
            href: toUrl(institutional.students.import()),
            icon: FileSpreadsheet,
        },
    ];

    const institutionalNavBeforeStudents = $derived([
        {
            key: 'schoolYears',
            title: 'Años Escolares',
            href: toUrl(institutional.schoolYears.index()),
            active: isInstSchoolYearsActive,
        },
        {
            key: 'calendar',
            title: 'Calendario',
            href: toUrl(institutional.calendar.index()),
            active: isInstCalendarActive,
        },
        {
            key: 'enrollments',
            title: 'Matrículas',
            href: toUrl(institutional.enrollments.index()),
            active: isInstEnrollmentsActive,
        },
    ]);

    const institutionalTeachersMenuItems = [
        {
            key: 'teachers-register',
            title: 'Registro de Docentes',
            href: toUrl(institutional.teachers.index()),
            icon: Users,
        },
        {
            key: 'teachers-import',
            title: 'Importación',
            href: toUrl(institutional.teachers.import()),
            icon: FileSpreadsheet,
        },
    ];

    const institutionalNavAfterStudents = $derived([
        {
            key: 'settings',
            title: 'Configuración',
            href: toUrl(institutional.settings.edit()),
            active: isInstSettingsActive,
        },
    ]);
</script>

{#if isInstitutionalModule}
    <!-- Odoo 13 Main Navbar (sin fondo de color) -->
    <header
        class="flex h-12 shrink-0 items-center justify-between gap-3 border-b border-[#dee2e6] bg-transparent px-3 text-[#4c4c4c] uppercase transition-[width,height] ease-linear md:px-4 dark:border-neutral-800 dark:text-neutral-200"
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
                                class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium uppercase transition-colors {isInstStructureActive ||
                                structureMenuOpen
                                    ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                                    : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                            >
                                <span>Niveles y Grados</span>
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
                        class="w-max min-w-80 rounded-none border border-[#dee2e6] bg-white p-1 text-[#212529] shadow-lg dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100"
                    >
                        <div class="flex flex-col">
                            {#each structureMenuItems as item (item.key)}
                                {@const isItemActive =
                                    currentPath === item.href}
                                {#if item.key === 'shifts' || item.key === 'academicPeriod'}
                                    <DropdownMenuSeparator />
                                {/if}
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

                {#each institutionalNavBeforeStudents as navItem (navItem.key)}
                    <Link
                        href={navItem.href}
                        class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {navItem.active
                            ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                            : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                    >
                        <span>{navItem.title}</span>
                    </Link>
                {/each}

                <DropdownMenu bind:open={studentsMenuOpen}>
                    <DropdownMenuTrigger asChild>
                        {#snippet children(triggerProps)}
                            <button
                                {...triggerProps}
                                type="button"
                                class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium uppercase transition-colors {isInstStudentsActive ||
                                studentsMenuOpen
                                    ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                                    : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                            >
                                <span>Estudiantes</span>
                                <ChevronDown
                                    class="size-3.5 shrink-0 transition-transform duration-150 {studentsMenuOpen
                                        ? 'rotate-180'
                                        : ''} {isInstStudentsActive ||
                                    studentsMenuOpen
                                        ? 'text-[#00A09D] dark:text-teal-400'
                                        : 'text-[#6c757d]'}"
                                />
                            </button>
                        {/snippet}
                    </DropdownMenuTrigger>

                    <DropdownMenuContent
                        align="start"
                        sideOffset={0}
                        class="w-max min-w-60 rounded-none border border-[#dee2e6] bg-white p-1 text-[#212529] shadow-lg dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100"
                    >
                        <div class="flex flex-col">
                            {#each institutionalStudentsMenuItems as item (item.key)}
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

                <DropdownMenu bind:open={teachersMenuOpen}>
                    <DropdownMenuTrigger asChild>
                        {#snippet children(triggerProps)}
                            <button
                                {...triggerProps}
                                type="button"
                                class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium uppercase transition-colors {isInstTeachersActive ||
                                teachersMenuOpen
                                    ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                                    : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                            >
                                <span>Docentes</span>
                                <ChevronDown
                                    class="size-3.5 shrink-0 transition-transform duration-150 {teachersMenuOpen
                                        ? 'rotate-180'
                                        : ''} {isInstTeachersActive ||
                                    teachersMenuOpen
                                        ? 'text-[#00A09D] dark:text-teal-400'
                                        : 'text-[#6c757d]'}"
                                />
                            </button>
                        {/snippet}
                    </DropdownMenuTrigger>

                    <DropdownMenuContent
                        align="start"
                        sideOffset={0}
                        class="w-max min-w-60 rounded-none border border-[#dee2e6] bg-white p-1 text-[#212529] shadow-lg dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100"
                    >
                        <div class="flex flex-col">
                            {#each institutionalTeachersMenuItems as item (item.key)}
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

                {#each institutionalNavAfterStudents as navItem (navItem.key)}
                    <Link
                        href={navItem.href}
                        class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {navItem.active
                            ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                            : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                    >
                        <span>{navItem.title}</span>
                    </Link>
                {/each}
            </nav>
        </div>
    </header>
{:else if isStudentsModule}
    <!-- Odoo 13 Main Navbar para Alumnos (sin fondo de color) -->
    <header
        class="flex h-12 shrink-0 items-center justify-between gap-3 border-b border-[#dee2e6] bg-transparent px-3 text-[#4c4c4c] uppercase transition-[width,height] ease-linear md:px-4 dark:border-neutral-800 dark:text-neutral-200"
    >
        <div class="flex min-w-0 items-center gap-1.5">
            <SidebarTrigger class="-ml-0.5 shrink-0" />

            <Link
                href={toUrl(students.index())}
                class="hidden shrink-0 items-center px-2 py-1 text-[15px] font-semibold tracking-tight text-[#212529] transition-colors hover:text-[#714B67] sm:inline-flex dark:text-white dark:hover:text-purple-300"
            >
                Gestión de Alumnos
            </Link>

            <div
                class="hidden h-4 w-px shrink-0 bg-[#dee2e6] sm:block dark:bg-neutral-800"
            ></div>

            <nav
                class="flex flex-wrap items-center gap-0.5"
                aria-label="Navegación del módulo de alumnos"
            >
                <Link
                    href={toUrl(students.index())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isStudentsActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Alumnos</span>
                </Link>

                <Link
                    href={toUrl(students.import.index())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isImportActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Importación</span>
                </Link>
            </nav>
        </div>
    </header>
{:else if isQrModule}
    <!-- Odoo 13 Main Navbar para Identificación QR (sin fondo de color) -->
    <header
        class="flex h-12 shrink-0 items-center justify-between gap-3 border-b border-[#dee2e6] bg-transparent px-3 text-[#4c4c4c] uppercase transition-[width,height] ease-linear md:px-4 print:hidden dark:border-neutral-800 dark:text-neutral-200"
    >
        <div class="flex min-w-0 items-center gap-1.5">
            <SidebarTrigger class="-ml-0.5 shrink-0" />

            <Link
                href={toUrl(qr.index())}
                class="hidden shrink-0 items-center px-2 py-1 text-[15px] font-semibold tracking-tight text-[#212529] transition-colors hover:text-[#714B67] sm:inline-flex dark:text-white dark:hover:text-purple-300"
            >
                Identificación QR
            </Link>

            <div
                class="hidden h-4 w-px shrink-0 bg-[#dee2e6] sm:block dark:bg-neutral-800"
            ></div>

            <nav
                class="flex flex-wrap items-center gap-0.5"
                aria-label="Navegación del módulo de identificación QR"
            >
                <Link
                    href={toUrl(qr.index())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isQrIndexActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Identificaciones</span>
                </Link>

                <Link
                    href={toUrl(qr.bulk.create())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isQrBulkActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Emisión Masiva</span>
                </Link>

                <Link
                    href={toUrl(qr.batches.index())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isQrBatchesActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Lotes</span>
                </Link>

                <Link
                    href={toUrl(qr.history())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isQrHistoryActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Historial</span>
                </Link>
            </nav>
        </div>
    </header>
{:else if isAttendanceModule}
    <!-- Odoo 13 Main Navbar para Control de Asistencia (sin fondo de color) -->
    <header
        class="flex h-12 shrink-0 items-center justify-between gap-3 border-b border-[#dee2e6] bg-transparent px-3 text-[#4c4c4c] uppercase transition-[width,height] ease-linear md:px-4 dark:border-neutral-800 dark:text-neutral-200"
    >
        <div class="flex min-w-0 items-center gap-1.5">
            <SidebarTrigger class="-ml-0.5 shrink-0" />

            <Link
                href={toUrl(attendance.scan())}
                class="hidden shrink-0 items-center px-2 py-1 text-[15px] font-semibold tracking-tight text-[#212529] transition-colors hover:text-[#714B67] sm:inline-flex dark:text-white dark:hover:text-purple-300"
            >
                Control de Asistencia
            </Link>

            <div
                class="hidden h-4 w-px shrink-0 bg-[#dee2e6] sm:block dark:bg-neutral-800"
            ></div>

            <nav
                class="flex flex-wrap items-center gap-0.5"
                aria-label="Navegación del módulo de asistencia"
            >
                <Link
                    href={toUrl(attendance.scan())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isAttendanceScanActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Terminal USB</span>
                </Link>

                <Link
                    href={toUrl(attendance.scanner())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isAttendanceScannerActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Escáner Cámara</span>
                </Link>

                <Link
                    href={toUrl(attendance.history())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isAttendanceHistoryActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Historial y Auditoría</span>
                </Link>

                <Link
                    href={toUrl(attendance.gates.index())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isAttendanceGatesActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Puertas</span>
                </Link>
            </nav>
        </div>
    </header>
{:else if isAttendanceRegisterModule}
    <!-- Odoo 13 Main Navbar para Registro de Asistencia Escolar (sin fondo de color) -->
    <header
        class="flex h-12 shrink-0 items-center justify-between gap-3 border-b border-[#dee2e6] bg-transparent px-3 text-[#4c4c4c] uppercase transition-[width,height] ease-linear md:px-4 dark:border-neutral-800 dark:text-neutral-200"
    >
        <div class="flex min-w-0 items-center gap-1.5">
            <SidebarTrigger class="-ml-0.5 shrink-0" />

            <Link
                href={toUrl(attendanceRegister.dashboard())}
                class="hidden shrink-0 items-center px-2 py-1 text-[15px] font-semibold tracking-tight text-[#212529] transition-colors hover:text-[#714B67] sm:inline-flex dark:text-white dark:hover:text-purple-300"
            >
                Registro de Asistencia
            </Link>

            <div
                class="hidden h-4 w-px shrink-0 bg-[#dee2e6] sm:block dark:bg-neutral-800"
            ></div>

            <nav
                class="flex flex-wrap items-center gap-0.5"
                aria-label="Navegación del módulo de registro de asistencia"
            >
                <Link
                    href={toUrl(attendanceRegister.dashboard())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isRegDashboardActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Dashboard</span>
                </Link>

                <Link
                    href={toUrl(attendanceRegister.daily())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isRegDailyActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Registro Diario</span>
                </Link>

                <Link
                    href={toUrl(attendanceRegister.incidents.index())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isRegIncidentsActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Incidencias</span>
                </Link>

                <Link
                    href={toUrl(attendanceRegister.justifications.index())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isRegJustificationsActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Justificaciones</span>
                </Link>

                <Link
                    href={toUrl(attendanceRegister.reports.index())}
                    class="inline-flex h-12 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors {isRegReportsActive
                        ? 'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400'
                        : 'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white'}"
                >
                    <span>Reportes</span>
                </Link>
            </nav>
        </div>
    </header>
{:else}
    <header
        class="flex h-16 shrink-0 items-center justify-between gap-3.5 border-b border-sidebar-border/70 px-4 uppercase transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-6"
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
        </div>
    </header>
{/if}
