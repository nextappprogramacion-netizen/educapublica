<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import Building2 from '@lucide/svelte/icons/building-2';
    import CalendarCog from '@lucide/svelte/icons/calendar-cog';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import Clock from '@lucide/svelte/icons/clock';
    import DoorOpen from '@lucide/svelte/icons/door-open';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Layers from '@lucide/svelte/icons/layers';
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

    function matchesPrefix(pathname: string, prefix: string): boolean {
        return pathname === prefix || pathname.startsWith(`${prefix}/`);
    }

    const isStudentsModule = $derived(matchesPrefix(currentPath, '/students'));
    const isImportActive = $derived(
        matchesPrefix(currentPath, '/students/import'),
    );
    const isStudentsActive = $derived(isStudentsModule && !isImportActive);

    const isInstitutionalModule = $derived(
        matchesPrefix(currentPath, '/institutional'),
    );
    const isInstStructureActive = $derived(
        matchesPrefix(currentPath, '/institutional/structure') ||
            matchesPrefix(currentPath, '/institutional/school-years') ||
            matchesPrefix(currentPath, '/institutional/calendar'),
    );
    const isInstEnrollmentsActive = $derived(
        matchesPrefix(currentPath, '/institutional/enrollments'),
    );
    const isInstStudentsActive = $derived(
        matchesPrefix(currentPath, '/institutional/students'),
    );
    const isInstTeachersActive = $derived(
        matchesPrefix(currentPath, '/institutional/teachers'),
    );
    const isInstSettingsActive = $derived(
        matchesPrefix(currentPath, '/institutional/settings'),
    );

    const isQrModule = $derived(
        matchesPrefix(currentPath, '/qr-identification'),
    );
    const isQrBulkActive = $derived(
        matchesPrefix(currentPath, '/qr-identification/bulk-issue') ||
            matchesPrefix(currentPath, '/qr-identification/bulk-candidates'),
    );
    const isQrBatchesActive = $derived(
        matchesPrefix(currentPath, '/qr-identification/batches'),
    );
    const isQrHistoryActive = $derived(
        matchesPrefix(currentPath, '/qr-identification/history'),
    );
    const isQrIndexActive = $derived(
        isQrModule && !isQrBulkActive && !isQrBatchesActive && !isQrHistoryActive,
    );

    const isAttendanceRegisterModule = $derived(
        matchesPrefix(currentPath, '/attendance-register'),
    );
    const isRegDashboardActive = $derived(
        matchesPrefix(currentPath, '/attendance-register/dashboard'),
    );
    const isRegIncidentsActive = $derived(
        matchesPrefix(currentPath, '/attendance-register/incidents'),
    );
    const isRegJustificationsActive = $derived(
        matchesPrefix(currentPath, '/attendance-register/justifications'),
    );
    const isRegReportsActive = $derived(
        matchesPrefix(currentPath, '/attendance-register/reports'),
    );
    const isRegDailyActive = $derived(
        isAttendanceRegisterModule &&
            !isRegDashboardActive &&
            !isRegIncidentsActive &&
            !isRegJustificationsActive &&
            !isRegReportsActive,
    );

    const isAttendanceModule = $derived(
        matchesPrefix(currentPath, '/attendance'),
    );
    const isAttendanceScannerActive = $derived(
        matchesPrefix(currentPath, '/attendance/scanner'),
    );
    const isAttendanceHistoryActive = $derived(
        matchesPrefix(currentPath, '/attendance/history'),
    );
    const isAttendanceGatesActive = $derived(
        matchesPrefix(currentPath, '/attendance/gates'),
    );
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
            key: 'rooms',
            title: 'Aulas',
            description: 'Ambientes físicos, pabellones y aforos',
            href: toUrl(institutional.structure.rooms()),
            icon: Building2,
        },
        {
            key: 'shifts',
            title: 'Turnos',
            description: 'Horarios escolares y tolerancias',
            href: toUrl(institutional.structure.shifts()),
            icon: Clock,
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

    const headerBaseClass =
        'flex h-12 shrink-0 items-center justify-between gap-2 border-b border-[#dee2e6] bg-transparent px-3 text-[#4c4c4c] uppercase transition-[width,height] ease-linear md:px-4 dark:border-neutral-800 dark:text-neutral-200';
    const moduleTitleClass =
        'hidden shrink-0 items-center px-1.5 py-1 text-[15px] font-semibold tracking-tight whitespace-nowrap text-[#212529] transition-colors hover:text-[#714B67] sm:inline-flex dark:text-white dark:hover:text-purple-300';
    const navListClass =
        'flex h-full min-w-0 flex-1 items-center gap-0.5 overflow-x-auto overscroll-x-contain [scrollbar-width:none] [&::-webkit-scrollbar]:hidden';
    const navTabBaseClass =
        'inline-flex h-12 shrink-0 items-center gap-1.5 px-2.5 text-[13px] font-medium whitespace-nowrap transition-colors sm:px-3';
    const navTabActiveClass =
        'font-semibold text-[#00A09D] shadow-[inset_0_-2px_0_#00A09D] dark:text-teal-400';
    const navTabInactiveClass =
        'text-[#4c4c4c] hover:bg-neutral-100/70 hover:text-[#212529] dark:text-neutral-300 dark:hover:bg-neutral-800/60 dark:hover:text-white';
</script>

{#if isInstitutionalModule}
    <!-- Odoo 13 Main Navbar (sin fondo de color) -->
    <header class={headerBaseClass}>
        <div class="flex h-full min-w-0 flex-1 items-center gap-1.5 sm:gap-2">
            <SidebarTrigger class="-ml-0.5 size-8 shrink-0" />

            <Link
                href={toUrl(institutional.structure.classrooms())}
                class={moduleTitleClass}
            >
                Gestión Institucional
            </Link>

            <div
                class="h-4 w-px shrink-0 bg-[#dee2e6] dark:bg-neutral-800"
            ></div>

            <nav
                class={navListClass}
                aria-label="Navegación del módulo institucional"
            >
                <DropdownMenu bind:open={structureMenuOpen}>
                    <DropdownMenuTrigger asChild>
                        {#snippet children(triggerProps)}
                            <button
                                {...triggerProps}
                                type="button"
                                class="{navTabBaseClass} uppercase {isInstStructureActive ||
                                structureMenuOpen
                                    ? navTabActiveClass
                                    : navTabInactiveClass}"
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
                        class="w-max max-w-[calc(100vw-1.5rem)] rounded-none border border-[#dee2e6] bg-white p-1 text-[#212529] shadow-lg sm:min-w-80 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100"
                    >
                        <div class="flex flex-col">
                            {#each structureMenuItems as item (item.key)}
                                {@const isItemActive = matchesPrefix(
                                    currentPath,
                                    item.href,
                                )}
                                {#if item.key === 'rooms' || item.key === 'academicPeriod'}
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
                                            <span class="truncate">{item.title}</span>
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
                        class="{navTabBaseClass} {navItem.active
                            ? navTabActiveClass
                            : navTabInactiveClass}"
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
                                class="{navTabBaseClass} uppercase {isInstStudentsActive ||
                                studentsMenuOpen
                                    ? navTabActiveClass
                                    : navTabInactiveClass}"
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
                        class="w-max min-w-52 max-w-[calc(100vw-1.5rem)] rounded-none border border-[#dee2e6] bg-white p-1 text-[#212529] shadow-lg sm:min-w-60 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100"
                    >
                        <div class="flex flex-col">
                            {#each institutionalStudentsMenuItems as item (item.key)}
                                {@const isItemActive =
                                    item.key === 'students-import'
                                        ? matchesPrefix(
                                              currentPath,
                                              '/institutional/students/import',
                                          )
                                        : isInstStudentsActive &&
                                          !matchesPrefix(
                                              currentPath,
                                              '/institutional/students/import',
                                          )}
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
                                            <span class="truncate">{item.title}</span>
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
                                class="{navTabBaseClass} uppercase {isInstTeachersActive ||
                                teachersMenuOpen
                                    ? navTabActiveClass
                                    : navTabInactiveClass}"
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
                        class="w-max min-w-52 max-w-[calc(100vw-1.5rem)] rounded-none border border-[#dee2e6] bg-white p-1 text-[#212529] shadow-lg sm:min-w-60 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100"
                    >
                        <div class="flex flex-col">
                            {#each institutionalTeachersMenuItems as item (item.key)}
                                {@const isItemActive =
                                    item.key === 'teachers-import'
                                        ? matchesPrefix(
                                              currentPath,
                                              '/institutional/teachers/import',
                                          )
                                        : isInstTeachersActive &&
                                          !matchesPrefix(
                                              currentPath,
                                              '/institutional/teachers/import',
                                          )}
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
                                            <span class="truncate">{item.title}</span>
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
                        class="{navTabBaseClass} {navItem.active
                            ? navTabActiveClass
                            : navTabInactiveClass}"
                    >
                        <span>{navItem.title}</span>
                    </Link>
                {/each}
            </nav>
        </div>
    </header>
{:else if isStudentsModule}
    <!-- Odoo 13 Main Navbar para Alumnos (sin fondo de color) -->
    <header class={headerBaseClass}>
        <div class="flex h-full min-w-0 flex-1 items-center gap-1.5 sm:gap-2">
            <SidebarTrigger class="-ml-0.5 size-8 shrink-0" />

            <Link
                href={toUrl(institutional.students.index())}
                class={moduleTitleClass}
            >
                Gestión de Alumnos
            </Link>

            <div
                class="h-4 w-px shrink-0 bg-[#dee2e6] dark:bg-neutral-800"
            ></div>

            <nav
                class={navListClass}
                aria-label="Navegación del módulo de alumnos"
            >
                <Link
                    href={toUrl(institutional.students.index())}
                    class="{navTabBaseClass} {isStudentsActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Alumnos</span>
                </Link>

                <Link
                    href={toUrl(institutional.students.import())}
                    class="{navTabBaseClass} {isImportActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Importación</span>
                </Link>
            </nav>
        </div>
    </header>
{:else if isQrModule}
    <!-- Odoo 13 Main Navbar para Identificación QR (sin fondo de color) -->
    <header class="{headerBaseClass} print:hidden">
        <div class="flex h-full min-w-0 flex-1 items-center gap-1.5 sm:gap-2">
            <SidebarTrigger class="-ml-0.5 size-8 shrink-0" />

            <Link href={toUrl(qr.index())} class={moduleTitleClass}>
                Identificación QR
            </Link>

            <div
                class="h-4 w-px shrink-0 bg-[#dee2e6] dark:bg-neutral-800"
            ></div>

            <nav
                class={navListClass}
                aria-label="Navegación del módulo de identificación QR"
            >
                <Link
                    href={toUrl(qr.index())}
                    class="{navTabBaseClass} {isQrIndexActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Identificaciones</span>
                </Link>

                <Link
                    href={toUrl(qr.bulk.create())}
                    class="{navTabBaseClass} {isQrBulkActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Emisión Masiva</span>
                </Link>

                <Link
                    href={toUrl(qr.batches.index())}
                    class="{navTabBaseClass} {isQrBatchesActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Lotes</span>
                </Link>

                <Link
                    href={toUrl(qr.history())}
                    class="{navTabBaseClass} {isQrHistoryActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Historial</span>
                </Link>
            </nav>
        </div>
    </header>
{:else if isAttendanceModule}
    <!-- Odoo 13 Main Navbar para Control de Asistencia (sin fondo de color) -->
    <header class={headerBaseClass}>
        <div class="flex h-full min-w-0 flex-1 items-center gap-1.5 sm:gap-2">
            <SidebarTrigger class="-ml-0.5 size-8 shrink-0" />

            <Link href={toUrl(attendance.scan())} class={moduleTitleClass}>
                Control de Asistencia
            </Link>

            <div
                class="h-4 w-px shrink-0 bg-[#dee2e6] dark:bg-neutral-800"
            ></div>

            <nav
                class={navListClass}
                aria-label="Navegación del módulo de asistencia"
            >
                <Link
                    href={toUrl(attendance.scan())}
                    class="{navTabBaseClass} {isAttendanceScanActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Terminal USB</span>
                </Link>

                <Link
                    href={toUrl(attendance.scanner())}
                    class="{navTabBaseClass} {isAttendanceScannerActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Escáner Cámara</span>
                </Link>

                <Link
                    href={toUrl(attendance.history())}
                    class="{navTabBaseClass} {isAttendanceHistoryActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Historial y Auditoría</span>
                </Link>

                <Link
                    href={toUrl(attendance.gates.index())}
                    class="{navTabBaseClass} {isAttendanceGatesActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Puertas</span>
                </Link>
            </nav>
        </div>
    </header>
{:else if isAttendanceRegisterModule}
    <!-- Odoo 13 Main Navbar para Registro de Asistencia Escolar (sin fondo de color) -->
    <header class={headerBaseClass}>
        <div class="flex h-full min-w-0 flex-1 items-center gap-1.5 sm:gap-2">
            <SidebarTrigger class="-ml-0.5 size-8 shrink-0" />

            <Link
                href={toUrl(attendanceRegister.dashboard())}
                class={moduleTitleClass}
            >
                Registro de Asistencia
            </Link>

            <div
                class="h-4 w-px shrink-0 bg-[#dee2e6] dark:bg-neutral-800"
            ></div>

            <nav
                class={navListClass}
                aria-label="Navegación del módulo de registro de asistencia"
            >
                <Link
                    href={toUrl(attendanceRegister.dashboard())}
                    class="{navTabBaseClass} {isRegDashboardActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Dashboard</span>
                </Link>

                <Link
                    href={toUrl(attendanceRegister.daily())}
                    class="{navTabBaseClass} {isRegDailyActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Registro Diario</span>
                </Link>

                <Link
                    href={toUrl(attendanceRegister.incidents.index())}
                    class="{navTabBaseClass} {isRegIncidentsActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Incidencias</span>
                </Link>

                <Link
                    href={toUrl(attendanceRegister.justifications.index())}
                    class="{navTabBaseClass} {isRegJustificationsActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Justificaciones</span>
                </Link>

                <Link
                    href={toUrl(attendanceRegister.reports.index())}
                    class="{navTabBaseClass} {isRegReportsActive
                        ? navTabActiveClass
                        : navTabInactiveClass}"
                >
                    <span>Reportes</span>
                </Link>
            </nav>
        </div>
    </header>
{:else}
    <header class={headerBaseClass}>
        <div class="flex h-full min-w-0 flex-1 items-center gap-2">
            <SidebarTrigger class="-ml-0.5 size-8 shrink-0" />
            {#if breadcrumbs && breadcrumbs.length > 0}
                <div
                    class="h-4 w-px shrink-0 bg-[#dee2e6] dark:bg-neutral-800"
                ></div>
                <div
                    class="flex min-w-0 flex-1 items-center overflow-x-auto whitespace-nowrap [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                >
                    <Breadcrumbs {breadcrumbs} />
                </div>
            {/if}
        </div>
    </header>
{/if}
