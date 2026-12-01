<script module lang="ts">
    import studentsRoutes from '@/routes/students';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión de Alumnos',
                href: studentsRoutes.index(),
            },
        ],
    };
</script>

<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Download from '@lucide/svelte/icons/download';
    import Eye from '@lucide/svelte/icons/eye';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import LayoutGrid from '@lucide/svelte/icons/layout-grid';
    import List from '@lucide/svelte/icons/list';
    import Pencil from '@lucide/svelte/icons/pencil';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import RotateCcw from '@lucide/svelte/icons/rotate-ccw';
    import Search from '@lucide/svelte/icons/search';
    import UserX from '@lucide/svelte/icons/user-x';
    import X from '@lucide/svelte/icons/x';
    import { onMount } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import StudentAvatar from '@/components/students/StudentAvatar.svelte';
    import StudentStatusBadge from '@/components/students/StudentStatusBadge.svelte';
    import StudentTable from '@/components/students/StudentTable.svelte';
    import type { PaginatedData, Student, StudentFormData } from '@/types';

    let {
        students,
        filters = {},
        formData,
    }: {
        students: PaginatedData<Student>;
        filters: Record<string, any>;
        formData: StudentFormData;
    } = $props();

    const flash = $derived(
        page.props.flash as { success?: string; error?: string } | undefined,
    );
    const currentIndexUrl = $derived(page.url.split('?')[0]);

    let viewMode = $state<'list' | 'kanban'>('list');
    let tableContainerEl = $state<HTMLDivElement | null>(null);
    let dynamicPerPage = $state<number>(
        Number(filters.per_page) || students.per_page || 15,
    );

    function computeOptimalPerPage(): number {
        if (!tableContainerEl) return dynamicPerPage;
        const containerHeight = tableContainerEl.clientHeight;
        if (containerHeight <= 40) return 5;

        const thead = tableContainerEl.querySelector('thead');
        const firstRow = tableContainerEl.querySelector('tbody tr');
        const headerHeight = thead
            ? thead.getBoundingClientRect().height
            : 38;
        const rowHeight =
            firstRow && students.data.length > 0
                ? Math.max(40, firstRow.getBoundingClientRect().height)
                : 53;

        const available = containerHeight - headerHeight;
        return Math.max(5, Math.min(50, Math.floor(available / rowHeight)));
    }

    function syncPerPageToViewport() {
        if (viewMode !== 'list' || !tableContainerEl) return;
        const optimal = computeOptimalPerPage();
        if (optimal === dynamicPerPage && optimal === students.per_page) return;

        dynamicPerPage = optimal;
        router.get(
            currentIndexUrl,
            {
                search: search.trim() || undefined,
                educational_level_id: selectedLevelId || undefined,
                school_shift_id: selectedShiftId || undefined,
                classroom_id: selectedClassroomId || undefined,
                school_year_id: selectedYearId || undefined,
                status: selectedStatus || undefined,
                per_page: optimal,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    onMount(() => {
        if (!tableContainerEl) return;
        let resizeTimer: ReturnType<typeof setTimeout> | null = null;

        // Initial measurement right after mount
        resizeTimer = setTimeout(syncPerPageToViewport, 80);

        const observer = new ResizeObserver(() => {
            if (resizeTimer) clearTimeout(resizeTimer);
            resizeTimer = setTimeout(syncPerPageToViewport, 150);
        });
        observer.observe(tableContainerEl);

        return () => {
            if (resizeTimer) clearTimeout(resizeTimer);
            observer.disconnect();
        };
    });

    // Search & filter state
    let search = $state(filters.search || '');
    let selectedLevelId = $state(
        filters.educational_level_id
            ? String(filters.educational_level_id)
            : '',
    );
    let selectedShiftId = $state(
        filters.school_shift_id ? String(filters.school_shift_id) : '',
    );
    let selectedClassroomId = $state(
        filters.classroom_id ? String(filters.classroom_id) : '',
    );
    let selectedYearId = $state(
        filters.school_year_id
            ? String(filters.school_year_id)
            : formData.active_year
              ? String(formData.active_year.id)
              : '',
    );
    let selectedStatus = $state(filters.status || '');

    const availableClassrooms = $derived.by(() => {
        const base = !selectedLevelId
            ? formData.educational_levels.flatMap(
                  (lvl) => lvl.classrooms || [],
              )
            : formData.educational_levels.find(
                  (l) => String(l.id) === selectedLevelId,
              )?.classrooms || [];

        if (!selectedShiftId) {
            return base;
        }
        return base.filter(
            (c) => String(c.school_shift_id ?? c.shift?.id ?? '') === selectedShiftId,
        );
    });

    const selectedLevelName = $derived(
        formData.educational_levels.find(
            (l) => String(l.id) === selectedLevelId,
        )?.name ?? null,
    );
    const selectedShiftName = $derived(
        (formData.shifts ?? []).find((s) => String(s.id) === selectedShiftId)
            ?.name ?? null,
    );
    const selectedClassroomObj = $derived(
        availableClassrooms.find((c) => String(c.id) === selectedClassroomId) ??
            null,
    );
    const selectedYearName = $derived(
        formData.school_years.find((y) => String(y.id) === selectedYearId)
            ?.name ?? null,
    );

    const statusLabels: Record<string, string> = {
        ACTIVE: 'Activos',
        INACTIVE: 'Inactivos',
        WITHDRAWN: 'Retirados',
    };

    const prevLink = $derived(
        students.links.find(
            (l) => l.label.includes('Previous') || l.label.includes('Anterior'),
        )?.url ?? null,
    );
    const nextLink = $derived(
        students.links.find(
            (l) => l.label.includes('Next') || l.label.includes('Siguiente'),
        )?.url ?? null,
    );

    // Status modal state
    let statusModalOpen = $state(false);
    let selectedStudent = $state<Student | null>(null);
    let newStatus = $state<'ACTIVE' | 'INACTIVE' | 'WITHDRAWN'>('ACTIVE');
    let statusReason = $state('');
    let statusSubmitting = $state(false);
    let statusError = $state<string | null>(null);

    function applyFilters() {
        router.get(
            currentIndexUrl,
            {
                search: search.trim() || undefined,
                educational_level_id: selectedLevelId || undefined,
                school_shift_id: selectedShiftId || undefined,
                classroom_id: selectedClassroomId || undefined,
                school_year_id: selectedYearId || undefined,
                status: selectedStatus || undefined,
                per_page: dynamicPerPage || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    function handleReset() {
        search = '';
        selectedLevelId = '';
        selectedShiftId = '';
        selectedClassroomId = '';
        selectedYearId = formData.active_year
            ? String(formData.active_year.id)
            : '';
        selectedStatus = '';
        router.get(
            currentIndexUrl,
            {
                per_page: dynamicPerPage || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    function openStatusModal(student: Student) {
        selectedStudent = student;
        newStatus = student.status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
        statusReason = '';
        statusError = null;
        statusModalOpen = true;
    }

    function closeStatusModal() {
        statusModalOpen = false;
        selectedStudent = null;
    }

    function submitStatusChange() {
        if (!selectedStudent) return;
        if (!statusReason.trim() || statusReason.trim().length < 3) {
            statusError = 'Debe indicar un motivo de al menos 3 caracteres.';
            return;
        }

        statusSubmitting = true;
        statusError = null;

        router.patch(
            studentsRoutes.status.update({ student: selectedStudent.id }),
            {
                status: newStatus,
                reason: statusReason.trim().toUpperCase(),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    closeStatusModal();
                    statusSubmitting = false;
                },
                onError: (errors) => {
                    statusError =
                        (Object.values(errors)[0] as string) ||
                        'Error al actualizar estado.';
                    statusSubmitting = false;
                },
            },
        );
    }

    function exportToExcel() {
        const queryParams = new URLSearchParams();
        if (filters.search) queryParams.set('search', filters.search);
        if (filters.educational_level_id)
            queryParams.set(
                'educational_level_id',
                filters.educational_level_id,
            );
        if (filters.school_shift_id)
            queryParams.set('school_shift_id', filters.school_shift_id);
        if (filters.classroom_id)
            queryParams.set('classroom_id', filters.classroom_id);
        if (filters.school_year_id)
            queryParams.set('school_year_id', filters.school_year_id);
        if (filters.status) queryParams.set('status', filters.status);

        window.location.href = `/students/export?${queryParams.toString()}`;
    }

    function getKanbanBorderClass(status: string): string {
        switch (status.toUpperCase()) {
            case 'ACTIVE':
                return 'border-l-[#00A09D]';
            case 'INACTIVE':
                return 'border-l-amber-500';
            case 'WITHDRAWN':
                return 'border-l-rose-600';
            default:
                return 'border-l-[#714B67]';
        }
    }
</script>

<AppHead title="Gestión de Alumnos" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f8f9fa] dark:bg-neutral-950"
>
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <!-- Row 1: Breadcrumb Title + Odoo Search View -->
        <div
            class="flex flex-col gap-2.5 md:flex-row md:items-center md:justify-between"
        >
            <div class="flex items-center gap-2 text-[17px]">
                <h1 class="font-medium text-[#4c4c4c] dark:text-white">
                    Alumnos
                </h1>
                {#if selectedYearName}
                    <span
                        class="bg-[#e6f6f5] px-2 py-0.5 text-[11px] font-semibold text-[#007a78] dark:bg-teal-950/60 dark:text-teal-300"
                    >
                        Año {selectedYearName}
                    </span>
                {/if}
            </div>

            <!-- Odoo Search View with removable facets -->
            <div
                class="flex min-h-[30px] w-full flex-wrap items-center gap-1 border-b border-[#ced4da] pb-0.5 focus-within:border-[#00A09D] md:max-w-lg dark:border-neutral-700"
            >
                {#if selectedLevelName}
                    <span
                        class="inline-flex items-center overflow-hidden border border-[#ced4da] text-[11px]"
                    >
                        <span
                            class="bg-[#714B67] px-1.5 py-0.5 font-medium text-white"
                        >
                            Nivel
                        </span>
                        <span class="bg-[#f8f9fa] px-1.5 py-0.5 text-[#4c4c4c]">
                            {selectedLevelName}
                        </span>
                        <button
                            type="button"
                            onclick={() => {
                                selectedLevelId = '';
                                selectedClassroomId = '';
                                applyFilters();
                            }}
                            class="bg-[#f8f9fa] px-1 py-0.5 text-[#6c757d] hover:text-rose-600"
                        >
                            ×
                        </button>
                    </span>
                {/if}
                {#if selectedShiftName}
                    <span
                        class="inline-flex items-center overflow-hidden border border-[#ced4da] text-[11px]"
                    >
                        <span
                            class="bg-[#00A09D] px-1.5 py-0.5 font-medium text-white"
                        >
                            Turno
                        </span>
                        <span class="bg-[#f8f9fa] px-1.5 py-0.5 text-[#4c4c4c]">
                            {selectedShiftName}
                        </span>
                        <button
                            type="button"
                            onclick={() => {
                                selectedShiftId = '';
                                selectedClassroomId = '';
                                applyFilters();
                            }}
                            class="bg-[#f8f9fa] px-1 py-0.5 text-[#6c757d] hover:text-rose-600"
                        >
                            ×
                        </button>
                    </span>
                {/if}
                {#if selectedClassroomObj}
                    <span
                        class="inline-flex items-center overflow-hidden border border-[#ced4da] text-[11px]"
                    >
                        <span
                            class="bg-[#714B67] px-1.5 py-0.5 font-medium text-white"
                        >
                            Aula
                        </span>
                        <span class="bg-[#f8f9fa] px-1.5 py-0.5 text-[#4c4c4c]">
                            {selectedClassroomObj.grade} - {selectedClassroomObj.section}
                        </span>
                        <button
                            type="button"
                            onclick={() => {
                                selectedClassroomId = '';
                                applyFilters();
                            }}
                            class="bg-[#f8f9fa] px-1 py-0.5 text-[#6c757d] hover:text-rose-600"
                        >
                            ×
                        </button>
                    </span>
                {/if}
                {#if selectedStatus}
                    <span
                        class="inline-flex items-center overflow-hidden border border-[#ced4da] text-[11px]"
                    >
                        <span
                            class="bg-[#714B67] px-1.5 py-0.5 font-medium text-white"
                        >
                            Estado
                        </span>
                        <span class="bg-[#f8f9fa] px-1.5 py-0.5 text-[#4c4c4c]">
                            {statusLabels[selectedStatus] ?? selectedStatus}
                        </span>
                        <button
                            type="button"
                            onclick={() => {
                                selectedStatus = '';
                                applyFilters();
                            }}
                            class="bg-[#f8f9fa] px-1 py-0.5 text-[#6c757d] hover:text-rose-600"
                        >
                            ×
                        </button>
                    </span>
                {/if}
                <input
                    type="search"
                    bind:value={search}
                    oninput={(e) =>
                        (search = e.currentTarget.value.toUpperCase())}
                    onkeydown={(e) => e.key === 'Enter' && applyFilters()}
                    placeholder="Buscar por nombre, código o DNI..."
                    class="min-w-[140px] flex-1 bg-transparent px-1 py-0.5 text-xs text-[#4c4c4c] placeholder:text-[#8f8f8f] focus:outline-none dark:text-neutral-100"
                />
                <button
                    type="button"
                    onclick={applyFilters}
                    aria-label="Buscar alumnos"
                    class="p-0.5 text-[#6c757d] hover:text-[#00A09D]"
                >
                    <Search class="h-3.5 w-3.5" />
                </button>
            </div>
        </div>

        <!-- Row 2: Actions + Inline Filters + Pager + View Switcher -->
        <div
            class="mt-2.5 flex flex-wrap items-center justify-between gap-2.5"
        >
            <div class="flex flex-wrap items-center gap-1.5">
                <Link
                    href={studentsRoutes.create()}
                    class="bg-[#00A09D] px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
                >
                    Crear
                </Link>
                <Link
                    href={studentsRoutes.import.index()}
                    class="inline-flex items-center gap-1.5 border border-[#ced4da] bg-white px-2.5 py-1.5 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <FileSpreadsheet class="h-3.5 w-3.5 text-[#714B67]" />
                    <span>Importar</span>
                </Link>
                <button
                    type="button"
                    onclick={exportToExcel}
                    class="inline-flex items-center gap-1.5 border border-[#ced4da] bg-white px-2.5 py-1.5 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200 cursor-pointer"
                >
                    <Download class="h-3.5 w-3.5 text-[#00A09D]" />
                    <span>Exportar</span>
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <select
                    aria-label="Filtrar por nivel educativo"
                    bind:value={selectedLevelId}
                    onchange={() => {
                        selectedClassroomId = '';
                        applyFilters();
                    }}
                    class="border border-[#ced4da] bg-white px-2 py-1 text-xs text-[#4c4c4c] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="">Nivel: Todos</option>
                    {#each formData.educational_levels as level (level.id)}
                        <option value={String(level.id)}>{level.name}</option>
                    {/each}
                </select>

                <select
                    aria-label="Filtrar por turno"
                    bind:value={selectedShiftId}
                    onchange={() => {
                        selectedClassroomId = '';
                        applyFilters();
                    }}
                    class="border border-[#ced4da] bg-white px-2 py-1 text-xs text-[#4c4c4c] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="">Turno: Todos</option>
                    {#each formData.shifts ?? [] as shift (shift.id)}
                        <option value={String(shift.id)}>{shift.name}</option>
                    {/each}
                </select>

                <select
                    aria-label="Filtrar por aula"
                    bind:value={selectedClassroomId}
                    onchange={applyFilters}
                    class="border border-[#ced4da] bg-white px-2 py-1 text-xs text-[#4c4c4c] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="">Aula: Todas</option>
                    {#each availableClassrooms as classroom (classroom.id)}
                        <option value={String(classroom.id)}>
                            {classroom.grade} - {classroom.section}{classroom.shift ? ` (${classroom.shift.name})` : ''}
                        </option>
                    {/each}
                </select>

                <select
                    aria-label="Filtrar por año escolar"
                    bind:value={selectedYearId}
                    onchange={applyFilters}
                    class="border border-[#ced4da] bg-white px-2 py-1 text-xs text-[#4c4c4c] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="">Año: Todos</option>
                    {#each formData.school_years as year (year.id)}
                        <option value={String(year.id)}>
                            {year.name}{year.is_active ? ' (Vigente)' : ''}
                        </option>
                    {/each}
                </select>

                <select
                    aria-label="Filtrar por estado"
                    bind:value={selectedStatus}
                    onchange={applyFilters}
                    class="border border-[#ced4da] bg-white px-2 py-1 text-xs text-[#4c4c4c] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="">Estado: Todos</option>
                    <option value="ACTIVE">Activos</option>
                    <option value="INACTIVE">Inactivos</option>
                    <option value="WITHDRAWN">Retirados</option>
                </select>

                <button
                    type="button"
                    onclick={handleReset}
                    title="Limpiar filtros"
                    class="flex h-6 w-6 items-center justify-center border border-[#ced4da] bg-white text-[#6c757d] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800"
                >
                    <RotateCcw class="h-3 w-3" />
                </button>

                <!-- Odoo Pager -->
                <div class="ml-1 flex items-center gap-1.5">
                    <span class="tabular-nums text-[#6c757d]">
                        {students.from || 0}–{students.to || 0} / {students.total}
                    </span>
                    <div
                        class="inline-flex overflow-hidden border border-[#ced4da] dark:border-neutral-700"
                    >
                        <button
                            type="button"
                            disabled={!prevLink}
                            onclick={() =>
                                prevLink &&
                                router.visit(prevLink, {
                                    preserveScroll: true,
                                    preserveState: true,
                                })}
                            aria-label="Página anterior"
                            class="flex h-6 w-6 items-center justify-center bg-white hover:bg-[#f8f9fa] disabled:opacity-40 dark:bg-neutral-800"
                        >
                            <ChevronLeft class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            disabled={!nextLink}
                            onclick={() =>
                                nextLink &&
                                router.visit(nextLink, {
                                    preserveScroll: true,
                                    preserveState: true,
                                })}
                            aria-label="Página siguiente"
                            class="flex h-6 w-6 items-center justify-center border-l border-[#ced4da] bg-white hover:bg-[#f8f9fa] disabled:opacity-40 dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <ChevronRight class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <!-- View Switcher -->
                <div
                    class="inline-flex overflow-hidden border border-[#ced4da] dark:border-neutral-700"
                >
                    <button
                        type="button"
                        onclick={() => (viewMode = 'list')}
                        title="Vista Lista"
                        class="flex h-6 w-7 items-center justify-center {viewMode ===
                        'list'
                            ? 'bg-[#e9ecef] text-[#4c4c4c] dark:bg-neutral-700 dark:text-white'
                            : 'bg-white text-[#6c757d] dark:bg-neutral-800'}"
                    >
                        <List class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        onclick={() => (viewMode = 'kanban')}
                        title="Vista Kanban"
                        class="flex h-6 w-7 items-center justify-center border-l border-[#ced4da] dark:border-neutral-700 {viewMode ===
                        'kanban'
                            ? 'bg-[#e9ecef] text-[#4c4c4c] dark:bg-neutral-700 dark:text-white'
                            : 'bg-white text-[#6c757d] dark:bg-neutral-800'}"
                    >
                        <LayoutGrid class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Flash Banners -->
    {#if flash?.success}
        <div
            class="shrink-0 border-b border-[#b3e5e4] bg-[#e6f6f5] px-4 py-2 text-xs font-medium text-[#007a78] md:px-6 dark:border-teal-900 dark:bg-teal-950/60 dark:text-teal-300"
        >
            {flash.success}
        </div>
    {/if}
    {#if flash?.error}
        <div
            class="shrink-0 border-b border-rose-200 bg-rose-50 px-4 py-2 text-xs font-medium text-rose-800 md:px-6 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300"
        >
            {flash.error}
        </div>
    {/if}

    <!-- Main Scrollable Content -->
    <div
        bind:this={tableContainerEl}
        class="min-h-0 flex-1 overflow-y-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
    >
        {#if viewMode === 'list'}
            <StudentTable {students} onChangeStatus={openStatusModal} />
        {:else if students.data.length === 0}
            <div
                class="flex flex-col items-center justify-center gap-2 py-16 text-center text-[#6c757d]"
            >
                <UserX class="h-8 w-8 opacity-40" />
                <p class="text-sm font-semibold text-[#4c4c4c] dark:text-neutral-300">
                    No se encontraron alumnos
                </p>
                <p class="text-xs">
                    Ajusta los filtros de búsqueda o registra un nuevo alumno.
                </p>
            </div>
        {:else}
            <div
                class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 md:px-6"
            >
                {#each students.data as student (student.id)}
                    {@const currentClass = student.current_enrollment?.classroom}
                    {@const currentLevel = currentClass?.educational_level}
                    <article
                        class="flex flex-col justify-between border border-[#dee2e6] border-l-[3px] {getKanbanBorderClass(
                            student.status,
                        )} bg-white p-3.5 shadow-[0_1px_2px_rgba(0,0,0,0.04)] dark:border-neutral-800 dark:bg-neutral-900"
                    >
                        <div class="flex items-start gap-3">
                            <StudentAvatar
                                src={student.photo_url}
                                name={student.full_name}
                                size="md"
                            />
                            <div class="min-w-0 flex-1">
                                <Link
                                    href={studentsRoutes.show({
                                        student: student.id,
                                    })}
                                    class="block truncate text-xs font-bold text-[#212529] hover:text-[#00A09D] dark:text-white"
                                >
                                    {student.last_name}, {student.first_name}
                                </Link>
                                <p
                                    class="mt-0.5 font-mono text-[11px] font-semibold text-[#714B67] dark:text-purple-300"
                                >
                                    {student.code}
                                </p>
                                {#if student.document_number}
                                    <p class="text-[11px] text-[#6c757d]">
                                        {student.document_type || 'DOC'}:
                                        {student.document_number}
                                    </p>
                                {/if}
                            </div>
                        </div>

                        <div
                            class="mt-3 flex items-center justify-between border-t border-[#eceef0] pt-2 text-[11px] dark:border-neutral-800"
                        >
                            <span class="truncate text-[#4c4c4c] dark:text-neutral-300">
                                {#if currentClass}
                                    {currentLevel?.name} · {currentClass.grade} "{currentClass.section}"{#if currentClass.shift} · {currentClass.shift.name}{/if}
                                {:else}
                                    <span class="italic text-[#8f8f8f]">
                                        Sin aula asignada
                                    </span>
                                {/if}
                            </span>
                            <StudentStatusBadge
                                status={student.status}
                                size="sm"
                            />
                        </div>

                        <div
                            class="mt-2.5 flex items-center justify-end gap-1.5 border-t border-[#eceef0] pt-2 dark:border-neutral-800"
                        >
                            <Link
                                href={studentsRoutes.show({
                                    student: student.id,
                                })}
                                title="Ver ficha"
                                class="inline-flex items-center gap-1 border border-[#ced4da] bg-white px-2 py-0.5 text-[11px] font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                            >
                                <Eye class="h-3 w-3" />
                                Ficha
                            </Link>
                            <Link
                                href={studentsRoutes.edit({
                                    student: student.id,
                                })}
                                title="Editar"
                                class="p-1 text-[#6c757d] hover:bg-[#e9ecef] hover:text-[#00A09D]"
                            >
                                <Pencil class="h-3.5 w-3.5" />
                            </Link>
                            <button
                                type="button"
                                onclick={() => openStatusModal(student)}
                                title="Cambiar estado"
                                class="p-1 text-[#6c757d] hover:bg-[#f4eef2] hover:text-[#714B67]"
                            >
                                <RefreshCw class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </article>
                {/each}
            </div>
        {/if}
    </div>

    <!-- Odoo 13 Footer -->
    <footer
        class="shrink-0 flex flex-wrap items-center justify-between gap-2 border-t border-[#dee2e6] bg-white px-4 py-2 text-xs text-[#6c757d] md:px-6 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400"
    >
        <span>
            <strong class="text-[#212529] dark:text-white">
                {students.total}
            </strong> alumnos registrados
        </span>
        <span class="tabular-nums">
            Mostrando {students.from || 0}–{students.to || 0} de {students.total}
        </span>
    </footer>
</div>

<!-- Odoo 13 Dialog: Auditable Status Change -->
{#if statusModalOpen && selectedStudent}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={closeStatusModal}
            class="fixed inset-0 bg-black/45"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            class="relative z-10 w-full max-w-md border border-[#dee2e6] bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-800/80"
            >
                <div class="flex items-center gap-2">
                    <RefreshCw class="h-4 w-4 text-[#714B67]" />
                    <h3 class="text-sm font-bold text-[#212529] dark:text-white">
                        Cambiar Estado del Alumno
                    </h3>
                </div>
                <button type="button" onclick={closeStatusModal}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>

            <div class="space-y-3.5 p-5">
                <div
                    class="border-l-2 border-l-[#714B67] bg-[#f8f9fa] p-3 text-xs text-[#4c4c4c] dark:bg-neutral-800 dark:text-neutral-300"
                >
                    <p>
                        <span class="font-semibold">Alumno:</span>
                        {selectedStudent.last_name}, {selectedStudent.first_name}
                    </p>
                    <p>
                        <span class="font-semibold">Código:</span>
                        <span class="font-mono">{selectedStudent.code}</span>
                    </p>
                    <p>
                        <span class="font-semibold">Estado actual:</span>
                        {selectedStudent.status}
                    </p>
                </div>

                <div>
                    <label
                        for="new_status"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Nuevo Estado
                    </label>
                    <select
                        id="new_status"
                        bind:value={newStatus}
                        class="mt-1 w-full border border-[#ced4da] bg-white px-2.5 py-1.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    >
                        <option value="ACTIVE">
                            ACTIVE (HABILITADO PARA ASISTENCIA)
                        </option>
                        <option value="INACTIVE">
                            INACTIVE (TEMPORALMENTE INHABILITADO)
                        </option>
                        <option value="WITHDRAWN">
                            WITHDRAWN (RETIRADO DE LA INSTITUCIÓN)
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="status_reason"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Motivo del cambio (Obligatorio para auditoría)
                    </label>
                    <textarea
                        id="status_reason"
                        bind:value={statusReason}
                        oninput={(e) =>
                            (statusReason =
                                e.currentTarget.value.toUpperCase())}
                        rows="3"
                        placeholder="INDIQUE LA JUSTIFICACIÓN ADMINISTRATIVA DE ESTE CAMBIO..."
                        class="mt-1 w-full border border-[#ced4da] bg-white p-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    ></textarea>
                </div>

                {#if statusError}
                    <div
                        class="flex items-center gap-1.5 text-xs text-rose-600 dark:text-rose-400"
                    >
                        <AlertCircle class="h-3.5 w-3.5 shrink-0" />
                        <span>{statusError}</span>
                    </div>
                {/if}

                <div
                    class="flex items-center gap-2 border-t border-[#dee2e6] pt-3.5 dark:border-neutral-800"
                >
                    <button
                        type="button"
                        disabled={statusSubmitting}
                        onclick={submitStatusChange}
                        class="bg-[#00A09D] px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-[#008784] disabled:opacity-60 cursor-pointer"
                    >
                        {statusSubmitting ? 'Guardando...' : 'Confirmar'}
                    </button>
                    <button
                        type="button"
                        onclick={closeStatusModal}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}
