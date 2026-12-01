<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión Institucional',
                href: institutionalRoutes.students.index(),
            },
        ],
    };
</script>

<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import BarChart3 from '@lucide/svelte/icons/bar-chart-3';
    import Calendar from '@lucide/svelte/icons/calendar';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Download from '@lucide/svelte/icons/download';
    import Eye from '@lucide/svelte/icons/eye';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import Filter from '@lucide/svelte/icons/filter';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Layers from '@lucide/svelte/icons/layers';
    import LayoutGrid from '@lucide/svelte/icons/layout-grid';
    import List from '@lucide/svelte/icons/list';
    import Pencil from '@lucide/svelte/icons/pencil';
    import PieChart from '@lucide/svelte/icons/pie-chart';
    import Plus from '@lucide/svelte/icons/plus';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import Search from '@lucide/svelte/icons/search';
    import Settings from '@lucide/svelte/icons/settings';
    import SlidersHorizontal from '@lucide/svelte/icons/sliders-horizontal';
    import Star from '@lucide/svelte/icons/star';
    import UserX from '@lucide/svelte/icons/user-x';
    import X from '@lucide/svelte/icons/x';
    import { onMount } from 'svelte';
    import { SvelteSet } from 'svelte/reactivity';
    import AppHead from '@/components/AppHead.svelte';
    import StudentAvatar from '@/components/students/StudentAvatar.svelte';
    import StudentStatusBadge from '@/components/students/StudentStatusBadge.svelte';
    import StudentTable, {
        type StudentGroupByOption,
    } from '@/components/students/StudentTable.svelte';
    import studentsRoutes from '@/routes/students';
    import type {
        PaginatedData,
        Student,
        StudentDirectoryStats,
        StudentFormData,
    } from '@/types';

    let {
        students,
        filters = {},
        formData,
        stats,
        canManage = true,
    }: {
        students: PaginatedData<Student>;
        filters: Record<string, any>;
        formData: StudentFormData;
        stats?: StudentDirectoryStats;
        canManage?: boolean;
    } = $props();

    const flash = $derived(
        page.props.flash as { success?: string; error?: string } | undefined,
    );
    const currentIndexUrl = $derived(page.url.split('?')[0]);

    type ViewMode = 'list' | 'kanban' | 'stats';

    let viewMode = $state<ViewMode>('list');
    let groupBy = $state<StudentGroupByOption>('none');
    let onlyFavorites = $state(false);

    let showActionMenu = $state(false);
    let showAddFilterMenu = $state(false);
    let showGroupByMenu = $state(false);

    const FAVORITES_STORAGE_KEY = 'educa:institutional:student-favorites';
    const selectedIds = new SvelteSet<number>();
    const favoriteIds = new SvelteSet<number>();

    // Search & filter state synced with backend query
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
    let onlyObserved = $state(Boolean(filters.observed));

    let dynamicPerPage = $state<number>(
        Number(filters.per_page) || students.per_page || 10,
    );

    onMount(() => {
        try {
            const raw = window.localStorage.getItem(FAVORITES_STORAGE_KEY);
            if (!raw) return;
            const parsed = JSON.parse(raw);
            if (Array.isArray(parsed)) {
                for (const id of parsed) {
                    if (typeof id === 'number') favoriteIds.add(id);
                }
            }
        } catch {
            // Ignore storage read errors
        }
    });

    function persistFavorites() {
        try {
            window.localStorage.setItem(
                FAVORITES_STORAGE_KEY,
                JSON.stringify([...favoriteIds]),
            );
        } catch {
            // Ignore storage write errors
        }
    }

    function toggleFavorite(id: number) {
        if (favoriteIds.has(id)) {
            favoriteIds.delete(id);
        } else {
            favoriteIds.add(id);
        }
        persistFavorites();
    }

    function toggleRowSelect(id: number) {
        if (selectedIds.has(id)) {
            selectedIds.delete(id);
        } else {
            selectedIds.add(id);
        }
    }

    function toggleSelectAll(visibleRows: Student[]) {
        const allSelected =
            visibleRows.length > 0 &&
            visibleRows.every((s) => selectedIds.has(s.id));
        if (allSelected) {
            for (const s of visibleRows) {
                selectedIds.delete(s.id);
            }
        } else {
            for (const s of visibleRows) {
                selectedIds.add(s.id);
            }
        }
    }

    const visibleStudents = $derived.by(() => {
        if (!onlyFavorites) return students.data;
        return students.data.filter((s) => favoriteIds.has(s.id));
    });

    const availableClassrooms = $derived.by(() => {
        const base = !selectedLevelId
            ? formData.educational_levels.flatMap((lvl) => lvl.classrooms || [])
            : formData.educational_levels.find(
                  (l) => String(l.id) === selectedLevelId,
              )?.classrooms || [];

        if (!selectedShiftId) return base;
        return base.filter(
            (c) =>
                String(c.school_shift_id ?? c.shift?.id ?? '') ===
                selectedShiftId,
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
        ACTIVE: 'Matriculado',
        INACTIVE: 'Inactivo',
        WITHDRAWN: 'Retirado',
    };

    const groupByLabels: Record<StudentGroupByOption, string> = {
        none: 'Sin agrupar',
        level: 'Nivel / Grado',
        classroom: 'Aula / Sección',
        shift: 'Turno',
        status: 'Condición',
    };

    const effectiveStats = $derived<StudentDirectoryStats>({
        active_year_name:
            stats?.active_year_name ??
            formData.active_year?.name ??
            String(new Date().getFullYear()),
        total_students: stats?.total_students ?? students.total,
        active_students: stats?.active_students ?? students.total,
        total_enrolled: stats?.total_enrolled ?? students.total,
        total_capacity: stats?.total_capacity ?? 0,
        occupancy_pct: stats?.occupancy_pct ?? 0,
        free_vacancies: stats?.free_vacancies ?? 0,
        by_level: stats?.by_level ?? {},
        female_count: stats?.female_count ?? 0,
        male_count: stats?.male_count ?? 0,
        female_pct: stats?.female_pct ?? 0,
        male_pct: stats?.male_pct ?? 0,
        validated_count: stats?.validated_count ?? 0,
        observed_count: stats?.observed_count ?? 0,
        validated_pct: stats?.validated_pct ?? 0,
        attendance_pct: stats?.attendance_pct ?? null,
        attendance_events_count: stats?.attendance_events_count ?? 0,
    });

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

    function formatDisplayCase(value?: string | null): string {
        if (!value) return '';
        return value
            .toLowerCase()
            .replace(/(^|\s)\S/g, (char) => char.toUpperCase());
    }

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
                observed: onlyObserved ? '1' : undefined,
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
        onlyObserved = false;
        onlyFavorites = false;
        groupBy = 'none';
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

    const levelSummary = $derived.by(() => {
        return formData.educational_levels.map((lvl) => {
            const classrooms = lvl.classrooms ?? [];
            const capacity = classrooms.reduce(
                (sum, c) => sum + (c.capacity ?? 0),
                0,
            );
            const enrolled =
                effectiveStats.by_level[String(lvl.id)] ?? 0;
            const pct =
                capacity > 0 ? Math.round((enrolled / capacity) * 100) : 0;
            return {
                level: lvl,
                classroomsCount: classrooms.length,
                capacity,
                enrolled,
                pct,
            };
        });
    });
</script>

<AppHead title="Gestión de Estudiantes" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f4f6f9] dark:bg-neutral-950"
>
    <!-- Odoo 13 / EduGestión Control Panel -->
    <div
        class="shrink-0 border-b border-[#e2e6ef] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <!-- Row 1: Breadcrumb + Primary Actions + Facet Search + Pager + View Switcher -->
        <div
            class="flex flex-wrap items-center justify-between gap-2.5"
        >
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center gap-1.5 text-[15px]">
                    <span class="text-[#6b7280] dark:text-neutral-400">
                        Gestión Académica
                    </span>
                    <span class="text-[#9ca3af]">/</span>
                    <h1
                        class="font-bold text-[#111827] dark:text-white"
                    >
                        Estudiantes
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    {#if canManage}
                        <Link
                            href={institutionalRoutes.students.create()}
                            class="inline-flex items-center gap-1 rounded-[4px] bg-[#714B67] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#5e3d55]"
                        >
                            <Plus class="h-3.5 w-3.5" />
                            <span>Crear</span>
                        </Link>
                        <Link
                            href={institutionalRoutes.students.import()}
                            class="inline-flex items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1.5 text-xs font-medium text-[#374151] transition hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                        >
                            <FileSpreadsheet
                                class="h-3.5 w-3.5 text-[#714B67]"
                            />
                            <span>Importar Nómina</span>
                        </Link>
                    {/if}

                    <!-- Acción Dropdown -->
                    <div class="relative">
                        <button
                            type="button"
                            aria-expanded={showActionMenu}
                            onclick={() => (showActionMenu = !showActionMenu)}
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1.5 text-xs font-medium text-[#374151] transition hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                        >
                            <Settings class="h-3.5 w-3.5 text-[#6b7280]" />
                            <span>Acción</span>
                            <ChevronDown class="h-3 w-3 text-[#6b7280]" />
                        </button>

                        {#if showActionMenu}
                            <button
                                type="button"
                                tabindex="-1"
                                aria-label="Cerrar menú de acción"
                                onclick={() => (showActionMenu = false)}
                                class="fixed inset-0 z-20 cursor-default"
                            ></button>
                            <div
                                role="menu"
                                class="absolute left-0 z-30 mt-1 w-56 rounded-[4px] border border-[#d1d5db] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                            >
                                <button
                                    type="button"
                                    role="menuitem"
                                    onclick={() => {
                                        showActionMenu = false;
                                        exportToExcel();
                                    }}
                                    class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-[#374151] hover:bg-[#f3f4f6] dark:text-neutral-200 dark:hover:bg-neutral-700"
                                >
                                    <Download
                                        class="h-3.5 w-3.5 text-[#00A09D]"
                                    />
                                    <span>Exportar nómina a Excel</span>
                                </button>
                                {#if selectedIds.size > 0}
                                    <button
                                        type="button"
                                        role="menuitem"
                                        onclick={() => {
                                            selectedIds.clear();
                                            showActionMenu = false;
                                        }}
                                        class="block w-full px-3 py-1.5 text-left text-[#374151] hover:bg-[#f3f4f6] dark:text-neutral-200 dark:hover:bg-neutral-700"
                                    >
                                        Limpiar selección ({selectedIds.size})
                                    </button>
                                {/if}
                                <button
                                    type="button"
                                    role="menuitem"
                                    onclick={() => {
                                        showActionMenu = false;
                                        handleReset();
                                    }}
                                    class="block w-full px-3 py-1.5 text-left text-[#374151] hover:bg-[#f3f4f6] dark:text-neutral-200 dark:hover:bg-neutral-700"
                                >
                                    Restablecer todos los filtros
                                </button>
                            </div>
                        {/if}
                    </div>
                </div>
            </div>

            <!-- Right: Facet Search Bar + Pager + View Switcher -->
            <div
                class="flex flex-1 flex-wrap items-center justify-end gap-2.5"
            >
                <div
                    class="flex min-w-[260px] max-w-lg flex-1 items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-[#f8f9fc] px-2.5 py-1 transition focus-within:border-[#714B67] focus-within:bg-white dark:border-neutral-700 dark:bg-neutral-800/80"
                >
                    <Search
                        aria-hidden="true"
                        class="h-3.5 w-3.5 shrink-0 text-[#6b7280]"
                    />

                    <!-- Removable Facet Chips -->
                    <div class="flex flex-wrap items-center gap-1">
                        {#if selectedStatus}
                            <span
                                class="inline-flex items-center gap-1 rounded-[3px] bg-[#f5d0e6] px-1.5 py-0.5 text-[10.5px] font-semibold text-[#5b2147] dark:bg-purple-950/70 dark:text-purple-200"
                            >
                                <span>
                                    Estado: {statusLabels[selectedStatus] ??
                                        selectedStatus}
                                </span>
                                <button
                                    type="button"
                                    onclick={() => {
                                        selectedStatus = '';
                                        applyFilters();
                                    }}
                                    aria-label="Quitar filtro de estado"
                                    class="hover:text-[#111827] dark:hover:text-white"
                                >
                                    <X class="h-2.5 w-2.5" />
                                </button>
                            </span>
                        {/if}

                        {#if selectedYearName}
                            <span
                                class="inline-flex items-center gap-1 rounded-[3px] bg-[#99f6e4] px-1.5 py-0.5 text-[10.5px] font-semibold text-[#115e59] dark:bg-teal-950/70 dark:text-teal-200"
                            >
                                <span>Año: {selectedYearName}</span>
                                <button
                                    type="button"
                                    onclick={() => {
                                        selectedYearId = '';
                                        applyFilters();
                                    }}
                                    aria-label="Quitar filtro de año"
                                    class="hover:text-[#111827] dark:hover:text-white"
                                >
                                    <X class="h-2.5 w-2.5" />
                                </button>
                            </span>
                        {/if}

                        {#if selectedLevelName}
                            <span
                                class="inline-flex items-center gap-1 rounded-[3px] bg-[#e0e7ff] px-1.5 py-0.5 text-[10.5px] font-semibold text-[#3730a3] dark:bg-indigo-950/70 dark:text-indigo-200"
                            >
                                <span>
                                    Nivel: {formatDisplayCase(
                                        selectedLevelName,
                                    )}
                                </span>
                                <button
                                    type="button"
                                    onclick={() => {
                                        selectedLevelId = '';
                                        selectedClassroomId = '';
                                        applyFilters();
                                    }}
                                    aria-label="Quitar filtro de nivel"
                                    class="hover:text-[#111827] dark:hover:text-white"
                                >
                                    <X class="h-2.5 w-2.5" />
                                </button>
                            </span>
                        {/if}

                        {#if selectedShiftName}
                            <span
                                class="inline-flex items-center gap-1 rounded-[3px] bg-[#e0f2fe] px-1.5 py-0.5 text-[10.5px] font-semibold text-[#0369a1] dark:bg-sky-950/70 dark:text-sky-200"
                            >
                                <span>
                                    Turno: {formatDisplayCase(
                                        selectedShiftName,
                                    )}
                                </span>
                                <button
                                    type="button"
                                    onclick={() => {
                                        selectedShiftId = '';
                                        selectedClassroomId = '';
                                        applyFilters();
                                    }}
                                    aria-label="Quitar filtro de turno"
                                    class="hover:text-[#111827] dark:hover:text-white"
                                >
                                    <X class="h-2.5 w-2.5" />
                                </button>
                            </span>
                        {/if}

                        {#if selectedClassroomObj}
                            <span
                                class="inline-flex items-center gap-1 rounded-[3px] bg-[#e2e8f0] px-1.5 py-0.5 text-[10.5px] font-semibold text-[#334155] dark:bg-neutral-700 dark:text-neutral-200"
                            >
                                <span>
                                    Aula: {selectedClassroomObj.grade} -
                                    {selectedClassroomObj.section}
                                </span>
                                <button
                                    type="button"
                                    onclick={() => {
                                        selectedClassroomId = '';
                                        applyFilters();
                                    }}
                                    aria-label="Quitar filtro de aula"
                                    class="hover:text-[#111827] dark:hover:text-white"
                                >
                                    <X class="h-2.5 w-2.5" />
                                </button>
                            </span>
                        {/if}

                        {#if onlyObserved}
                            <span
                                class="inline-flex items-center gap-1 rounded-[3px] bg-[#fee2e2] px-1.5 py-0.5 text-[10.5px] font-semibold text-[#b91c1c] dark:bg-rose-950/70 dark:text-rose-200"
                            >
                                <span>Con Observación</span>
                                <button
                                    type="button"
                                    onclick={() => {
                                        onlyObserved = false;
                                        applyFilters();
                                    }}
                                    aria-label="Quitar filtro de observación"
                                    class="hover:text-[#111827] dark:hover:text-white"
                                >
                                    <X class="h-2.5 w-2.5" />
                                </button>
                            </span>
                        {/if}
                    </div>

                    <input
                        type="search"
                        aria-label="Buscar estudiante por DNI, nombres o código"
                        placeholder="Buscar estudiante por DNI, nombres, código..."
                        bind:value={search}
                        onkeydown={(e) => e.key === 'Enter' && applyFilters()}
                        class="min-w-[120px] flex-1 bg-transparent py-0.5 text-xs text-[#111827] placeholder:text-[#9ca3af] focus:outline-none dark:text-white"
                    />

                    <button
                        type="button"
                        onclick={() => (showAddFilterMenu = !showAddFilterMenu)}
                        title="Opciones de filtro"
                        class="shrink-0 rounded-[2px] p-0.5 text-[#6b7280] hover:bg-[#e5e7eb] hover:text-[#111827] dark:hover:bg-neutral-700"
                    >
                        <SlidersHorizontal class="h-3.5 w-3.5" />
                    </button>
                </div>

                <!-- Pager -->
                <div
                    class="flex items-center gap-1.5 text-xs text-[#4b5563] dark:text-neutral-300"
                >
                    <span class="tabular-nums">
                        {students.from || 0}-{students.to || 0} / {students.total}
                    </span>
                    <div
                        class="inline-flex overflow-hidden rounded-[4px] border border-[#d1d5db] bg-white dark:border-neutral-700 dark:bg-neutral-800"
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
                            title="Página anterior"
                            aria-label="Página anterior"
                            class="p-1 text-[#4b5563] transition hover:bg-[#f3f4f6] disabled:opacity-35 dark:text-neutral-300"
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
                            title="Página siguiente"
                            aria-label="Página siguiente"
                            class="border-l border-[#d1d5db] p-1 text-[#4b5563] transition hover:bg-[#f3f4f6] disabled:opacity-35 dark:border-neutral-700 dark:text-neutral-300"
                        >
                            <ChevronRight class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <!-- 3-Icon View Switcher (Lista, Kanban, Resumen) -->
                <div
                    class="inline-flex overflow-hidden rounded-[4px] border border-[#d1d5db] bg-white dark:border-neutral-700 dark:bg-neutral-800"
                >
                    <button
                        type="button"
                        onclick={() => (viewMode = 'list')}
                        title="Vista Lista"
                        aria-pressed={viewMode === 'list'}
                        class="p-1.5 transition {viewMode === 'list'
                            ? 'bg-[#714B67] text-white'
                            : 'text-[#4b5563] hover:bg-[#f3f4f6] dark:text-neutral-300'}"
                    >
                        <List class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        onclick={() => (viewMode = 'kanban')}
                        title="Vista Kanban"
                        aria-pressed={viewMode === 'kanban'}
                        class="border-l border-[#d1d5db] p-1.5 transition dark:border-neutral-700 {viewMode ===
                        'kanban'
                            ? 'bg-[#714B67] text-white'
                            : 'text-[#4b5563] hover:bg-[#f3f4f6] dark:text-neutral-300'}"
                    >
                        <LayoutGrid class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        onclick={() => (viewMode = 'stats')}
                        title="Resumen por Nivel y Aula"
                        aria-pressed={viewMode === 'stats'}
                        class="border-l border-[#d1d5db] p-1.5 transition dark:border-neutral-700 {viewMode ===
                        'stats'
                            ? 'bg-[#714B67] text-white'
                            : 'text-[#4b5563] hover:bg-[#f3f4f6] dark:text-neutral-300'}"
                    >
                        <BarChart3 class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Row 2: Quick Filter Pills + Añadir Filtro + Agrupar por + Favoritos -->
        <div
            class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-[#eef0f5] pt-2 text-xs dark:border-neutral-800"
        >
            <div class="flex flex-wrap items-center gap-1.5">
                <span
                    class="inline-flex items-center gap-1 text-[11.5px] font-medium text-[#6b7280] dark:text-neutral-400"
                >
                    <Filter class="h-3 w-3" />
                </span>

                <button
                    type="button"
                    onclick={() => {
                        selectedLevelId = '';
                        selectedStatus = '';
                        onlyObserved = false;
                        applyFilters();
                    }}
                    class="rounded-full px-2.5 py-0.5 text-[11.5px] font-semibold transition {!selectedLevelId &&
                    !selectedStatus &&
                    !onlyObserved
                        ? 'bg-[#714B67] text-white'
                        : 'border border-[#d1d5db] bg-white text-[#374151] hover:bg-[#f3f4f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200'}"
                >
                    Todos ({effectiveStats.total_students})
                </button>

                {#each formData.educational_levels as lvl (lvl.id)}
                    {@const lvlCount =
                        effectiveStats.by_level[String(lvl.id)] ?? 0}
                    <button
                        type="button"
                        onclick={() => {
                            selectedLevelId =
                                selectedLevelId === String(lvl.id)
                                    ? ''
                                    : String(lvl.id);
                            selectedClassroomId = '';
                            onlyObserved = false;
                            applyFilters();
                        }}
                        class="rounded-full border px-2.5 py-0.5 text-[11.5px] font-medium transition {selectedLevelId ===
                        String(lvl.id)
                            ? 'border-[#714B67] bg-[#f4edf2] font-semibold text-[#714B67] dark:border-purple-600 dark:bg-purple-950/50 dark:text-purple-200'
                            : 'border-[#d1d5db] bg-white text-[#374151] hover:bg-[#f3f4f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200'}"
                    >
                        {formatDisplayCase(lvl.name)} ({lvlCount})
                    </button>
                {/each}

                <button
                    type="button"
                    onclick={() => {
                        selectedStatus =
                            selectedStatus === 'ACTIVE' ? '' : 'ACTIVE';
                        onlyObserved = false;
                        applyFilters();
                    }}
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11.5px] font-medium transition {selectedStatus ===
                    'ACTIVE'
                        ? 'border-[#00A09D] bg-[#99f6e4]/70 font-semibold text-[#0f766e] dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-300'
                        : 'border-[#99f6e4] bg-[#e6f6f5] text-[#0f766e] hover:bg-[#ccf0ec] dark:border-teal-800 dark:bg-teal-950/40 dark:text-teal-300'}"
                >
                    <span>Matriculados ({effectiveStats.total_enrolled})</span>
                </button>

                <button
                    type="button"
                    onclick={() => {
                        onlyObserved = !onlyObserved;
                        if (onlyObserved) {
                            selectedStatus = '';
                        }
                        applyFilters();
                    }}
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11.5px] font-semibold transition {onlyObserved
                        ? 'border-[#b91c1c] bg-[#b91c1c] text-white'
                        : 'border-[#fca5a5] bg-[#fef2f2] text-[#b91c1c] hover:bg-[#fee2e2] dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-300'}"
                >
                    <AlertTriangle class="h-3 w-3" />
                    <span>
                        Con Observación / Pendiente ({effectiveStats.observed_count})
                    </span>
                </button>

                <!-- + Añadir Filtro Dropdown -->
                <div class="relative">
                    <button
                        type="button"
                        onclick={() => (showAddFilterMenu = !showAddFilterMenu)}
                        class="px-2 py-0.5 text-[11.5px] font-medium text-[#4b5563] transition hover:text-[#714B67] dark:text-neutral-300"
                    >
                        + Añadir Filtro
                    </button>

                    {#if showAddFilterMenu}
                        <button
                            type="button"
                            tabindex="-1"
                            aria-label="Cerrar menú de filtros"
                            onclick={() => (showAddFilterMenu = false)}
                            class="fixed inset-0 z-20 cursor-default"
                        ></button>
                        <div
                            class="absolute left-0 z-30 mt-1 max-h-96 w-64 overflow-y-auto rounded-[4px] border border-[#d1d5db] bg-white py-1.5 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <div
                                class="px-3 py-1 text-[10px] font-bold text-[#9ca3af] uppercase"
                            >
                                Estado del Estudiante
                            </div>
                            {#each [['ACTIVE', 'Matriculado (Activo)'], ['INACTIVE', 'Inactivo'], ['WITHDRAWN', 'Retirado']] as [val, label] (val)}
                                <button
                                    type="button"
                                    onclick={() => {
                                        selectedStatus =
                                            selectedStatus === val ? '' : val;
                                        onlyObserved = false;
                                        showAddFilterMenu = false;
                                        applyFilters();
                                    }}
                                    class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f3f4f6] dark:hover:bg-neutral-700 {selectedStatus ===
                                    val
                                        ? 'font-bold text-[#714B67] dark:text-purple-300'
                                        : 'text-[#374151] dark:text-neutral-200'}"
                                >
                                    <span>{label}</span>
                                    {#if selectedStatus === val}
                                        <span>✓</span>
                                    {/if}
                                </button>
                            {/each}

                            <div
                                class="my-1 border-t border-[#eef0f5] dark:border-neutral-700"
                            ></div>
                            <div
                                class="px-3 py-1 text-[10px] font-bold text-[#9ca3af] uppercase"
                            >
                                Año Escolar
                            </div>
                            {#each formData.school_years as yr (yr.id)}
                                <button
                                    type="button"
                                    onclick={() => {
                                        selectedYearId =
                                            selectedYearId === String(yr.id)
                                                ? ''
                                                : String(yr.id);
                                        showAddFilterMenu = false;
                                        applyFilters();
                                    }}
                                    class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f3f4f6] dark:hover:bg-neutral-700 {selectedYearId ===
                                    String(yr.id)
                                        ? 'font-bold text-[#0f766e] dark:text-teal-300'
                                        : 'text-[#374151] dark:text-neutral-200'}"
                                >
                                    <span>
                                        Año {yr.name}{yr.is_active
                                            ? ' (Vigente)'
                                            : ''}
                                    </span>
                                    {#if selectedYearId === String(yr.id)}
                                        <span>✓</span>
                                    {/if}
                                </button>
                            {/each}

                            {#if (formData.shifts ?? []).length > 0}
                                <div
                                    class="my-1 border-t border-[#eef0f5] dark:border-neutral-700"
                                ></div>
                                <div
                                    class="px-3 py-1 text-[10px] font-bold text-[#9ca3af] uppercase"
                                >
                                    Turno
                                </div>
                                {#each formData.shifts ?? [] as sh (sh.id)}
                                    <button
                                        type="button"
                                        onclick={() => {
                                            selectedShiftId =
                                                selectedShiftId === String(sh.id)
                                                    ? ''
                                                    : String(sh.id);
                                            selectedClassroomId = '';
                                            showAddFilterMenu = false;
                                            applyFilters();
                                        }}
                                        class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f3f4f6] dark:hover:bg-neutral-700 {selectedShiftId ===
                                        String(sh.id)
                                            ? 'font-bold text-[#0369a1] dark:text-sky-300'
                                            : 'text-[#374151] dark:text-neutral-200'}"
                                    >
                                        <span>
                                            Turno: {formatDisplayCase(sh.name)}
                                        </span>
                                        {#if selectedShiftId === String(sh.id)}
                                            <span>✓</span>
                                        {/if}
                                    </button>
                                {/each}
                            {/if}

                            {#if availableClassrooms.length > 0}
                                <div
                                    class="my-1 border-t border-[#eef0f5] dark:border-neutral-700"
                                ></div>
                                <div
                                    class="px-3 py-1 text-[10px] font-bold text-[#9ca3af] uppercase"
                                >
                                    Aula / Sección
                                </div>
                                {#each availableClassrooms as cls (cls.id)}
                                    <button
                                        type="button"
                                        onclick={() => {
                                            selectedClassroomId =
                                                selectedClassroomId ===
                                                String(cls.id)
                                                    ? ''
                                                    : String(cls.id);
                                            showAddFilterMenu = false;
                                            applyFilters();
                                        }}
                                        class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f3f4f6] dark:hover:bg-neutral-700 {selectedClassroomId ===
                                        String(cls.id)
                                            ? 'font-bold text-[#714B67] dark:text-purple-300'
                                            : 'text-[#374151] dark:text-neutral-200'}"
                                    >
                                        <span>
                                            {cls.grade} "{cls.section}"{cls.shift
                                                ? ` · ${formatDisplayCase(cls.shift.name)}`
                                                : ''}
                                        </span>
                                        {#if selectedClassroomId === String(cls.id)}
                                            <span>✓</span>
                                        {/if}
                                    </button>
                                {/each}
                            {/if}
                        </div>
                    {/if}
                </div>
            </div>

            <!-- Right: Agrupar por + Favoritos -->
            <div class="flex items-center gap-2">
                <div class="relative">
                    <button
                        type="button"
                        onclick={() => (showGroupByMenu = !showGroupByMenu)}
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1 text-[11.5px] font-medium text-[#374151] transition hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <Layers class="h-3.5 w-3.5 text-[#6b7280]" />
                        <span>Agrupar por: {groupByLabels[groupBy]}</span>
                        <ChevronDown class="h-3 w-3 text-[#6b7280]" />
                    </button>

                    {#if showGroupByMenu}
                        <button
                            type="button"
                            tabindex="-1"
                            aria-label="Cerrar menú agrupar"
                            onclick={() => (showGroupByMenu = false)}
                            class="fixed inset-0 z-20 cursor-default"
                        ></button>
                        <div
                            class="absolute right-0 z-30 mt-1 w-48 rounded-[4px] border border-[#d1d5db] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            {#each [['none', 'Sin agrupar'], ['level', 'Nivel / Grado'], ['classroom', 'Aula / Sección'], ['shift', 'Turno'], ['status', 'Condición']] as [val, label] (val)}
                                <button
                                    type="button"
                                    onclick={() => {
                                        groupBy = val as StudentGroupByOption;
                                        showGroupByMenu = false;
                                    }}
                                    class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f3f4f6] dark:hover:bg-neutral-700 {groupBy ===
                                    val
                                        ? 'font-bold text-[#714B67] dark:text-purple-300'
                                        : 'text-[#374151] dark:text-neutral-200'}"
                                >
                                    <span>{label}</span>
                                    {#if groupBy === val}
                                        <span>✓</span>
                                    {/if}
                                </button>
                            {/each}
                        </div>
                    {/if}
                </div>

                <button
                    type="button"
                    onclick={() => (onlyFavorites = !onlyFavorites)}
                    class="inline-flex cursor-pointer items-center gap-1 rounded-[4px] border px-2.5 py-1 text-[11.5px] font-medium transition {onlyFavorites
                        ? 'border-amber-400 bg-amber-50 font-semibold text-amber-800 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-300'
                        : 'border-[#d1d5db] bg-white text-[#374151] hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200'}"
                >
                    <Star
                        class="h-3.5 w-3.5 {onlyFavorites
                            ? 'fill-amber-400 text-amber-500'
                            : 'text-[#6b7280]'}"
                    />
                    <span>Favoritos</span>
                </button>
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

    <!-- Main Scrollable Workspace -->
    <div
        class="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto p-3.5 md:px-6 md:py-4"
    >
        <!-- 4 KPI Summary Cards (matching reference image) -->
        <div class="grid shrink-0 grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <!-- Card 1: Total Matriculados -->
            <div
                class="flex flex-col justify-between rounded-[6px] border border-[#e5e7eb] bg-white p-3.5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p
                            class="text-[11px] font-semibold tracking-wide text-[#6b7280] uppercase dark:text-neutral-400"
                        >
                            Total Matriculados
                        </p>
                        <div class="mt-1 flex items-baseline gap-1.5">
                            <span
                                class="text-2xl font-bold text-[#111827] tabular-nums dark:text-white"
                            >
                                {effectiveStats.total_enrolled}
                            </span>
                            <span
                                class="text-xs font-medium text-[#6b7280] tabular-nums dark:text-neutral-400"
                            >
                                / {effectiveStats.total_capacity > 0
                                    ? effectiveStats.total_capacity
                                    : '—'}
                            </span>
                        </div>
                    </div>
                    <span
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[5px] bg-[#f4edf2] text-[#714B67] dark:bg-purple-950/60 dark:text-purple-300"
                    >
                        <GraduationCap class="h-4 w-4" />
                    </span>
                </div>

                <div class="mt-2.5">
                    <div
                        class="h-1.5 w-full overflow-hidden rounded-full bg-[#eceef5] dark:bg-neutral-800"
                    >
                        <div
                            class="h-full rounded-full bg-[#714B67] transition-all"
                            style="width: {Math.min(
                                100,
                                effectiveStats.occupancy_pct,
                            )}%"
                        ></div>
                    </div>
                    <div
                        class="mt-1.5 flex items-center justify-between text-[11px] tabular-nums"
                    >
                        <span class="text-[#6b7280] dark:text-neutral-400">
                            Ocupación {effectiveStats.occupancy_pct}%
                        </span>
                        <span
                            class="font-semibold text-[#00A09D] dark:text-teal-400"
                        >
                            {effectiveStats.free_vacancies} vacantes libres
                        </span>
                    </div>
                </div>
            </div>

            <!-- Card 2: Ratio de Género -->
            <div
                class="flex flex-col justify-between rounded-[6px] border border-[#e5e7eb] bg-white p-3.5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p
                            class="text-[11px] font-semibold tracking-wide text-[#6b7280] uppercase dark:text-neutral-400"
                        >
                            Ratio de Género
                        </p>
                        <div class="mt-1 flex items-baseline gap-3">
                            <span
                                class="text-2xl font-bold text-[#111827] tabular-nums dark:text-white"
                            >
                                {effectiveStats.female_pct}%
                                <span
                                    class="text-xs font-semibold text-[#6b7280]"
                                >
                                    F
                                </span>
                            </span>
                            <span
                                class="text-2xl font-bold text-[#111827] tabular-nums dark:text-white"
                            >
                                {effectiveStats.male_pct}%
                                <span
                                    class="text-xs font-semibold text-[#6b7280]"
                                >
                                    M
                                </span>
                            </span>
                        </div>
                    </div>
                    <span
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[5px] bg-[#eef2f6] text-[#4b5563] dark:bg-neutral-800 dark:text-neutral-300"
                    >
                        <PieChart class="h-4 w-4" />
                    </span>
                </div>

                <div
                    class="mt-3 flex flex-wrap items-center gap-3 text-[11px] text-[#4b5563] tabular-nums dark:text-neutral-300"
                >
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full bg-[#714B67]"></span>
                        <span>{effectiveStats.female_count} Alumnas</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full bg-[#00A09D]"></span>
                        <span>{effectiveStats.male_count} Alumnos</span>
                    </span>
                </div>
            </div>

            <!-- Card 3: Validación de Nómina -->
            <div
                class="flex flex-col justify-between rounded-[6px] border border-[#e5e7eb] bg-white p-3.5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p
                            class="text-[11px] font-semibold tracking-wide text-[#6b7280] uppercase dark:text-neutral-400"
                        >
                            Validación de Nómina
                        </p>
                        <div class="mt-1">
                            <span
                                class="text-2xl font-bold text-[#00A09D] tabular-nums dark:text-teal-400"
                            >
                                {effectiveStats.validated_pct}%
                            </span>
                        </div>
                    </div>
                    <span
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[5px] bg-[#7ceae3]/60 text-[#0f766e] dark:bg-teal-950/70 dark:text-teal-300"
                    >
                        <RefreshCw class="h-4 w-4" />
                    </span>
                </div>

                <div
                    class="mt-3 flex flex-wrap items-center justify-between gap-2 text-[11px] tabular-nums"
                >
                    <span class="text-[#4b5563] dark:text-neutral-300">
                        {effectiveStats.validated_count} Alumnos validados
                    </span>
                    {#if effectiveStats.observed_count > 0}
                        <span
                            class="inline-flex items-center gap-1 rounded-[4px] border border-[#fca5a5] bg-[#fef2f2] px-1.5 py-0.5 font-semibold text-[#b91c1c] dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300"
                        >
                            <AlertTriangle class="h-3 w-3" />
                            <span>
                                {effectiveStats.observed_count} Observados
                            </span>
                        </span>
                    {:else}
                        <span
                            class="font-semibold text-[#0f766e] dark:text-teal-400"
                        >
                            Sin observados
                        </span>
                    {/if}
                </div>
            </div>

            <!-- Card 4: Asistencia Promedio -->
            <div
                class="flex flex-col justify-between rounded-[6px] border border-[#e5e7eb] bg-white p-3.5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p
                            class="text-[11px] font-semibold tracking-wide text-[#6b7280] uppercase dark:text-neutral-400"
                        >
                            Asistencia Promedio {effectiveStats.active_year_name}
                        </p>
                        <div class="mt-1">
                            <span
                                class="text-2xl font-bold text-[#111827] tabular-nums dark:text-white"
                            >
                                {effectiveStats.attendance_pct !== null
                                    ? `${effectiveStats.attendance_pct}%`
                                    : '—'}
                            </span>
                        </div>
                    </div>
                    <span
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[5px] bg-[#eef2f6] text-[#4b5563] dark:bg-neutral-800 dark:text-neutral-300"
                    >
                        <Calendar class="h-4 w-4" />
                    </span>
                </div>

                <div
                    class="mt-3 flex items-center justify-between text-[11px] tabular-nums"
                >
                    <span
                        class="font-medium text-[#0f766e] dark:text-teal-400"
                    >
                        {effectiveStats.attendance_events_count > 0
                            ? `${effectiveStats.attendance_events_count} ingresos reg.`
                            : 'Sin registros aún'}
                    </span>
                    <span class="text-[#9ca3af]">Meta: ≥95%</span>
                </div>
            </div>
        </div>

        <!-- Main View Area -->
        {#if viewMode === 'list'}
            <StudentTable
                {students}
                rows={visibleStudents}
                {selectedIds}
                {favoriteIds}
                {groupBy}
                onToggleSelectAll={toggleSelectAll}
                onToggleRowSelect={toggleRowSelect}
                onToggleFavorite={toggleFavorite}
                onChangeStatus={openStatusModal}
            />
        {:else if viewMode === 'kanban'}
            {#if visibleStudents.length === 0}
                <div
                    class="flex flex-1 flex-col items-center justify-center gap-2 rounded-[6px] border border-[#dde1ea] bg-white py-16 text-center text-[#6c757d] dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <UserX class="h-8 w-8 opacity-40" />
                    <p
                        class="text-sm font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        No se encontraron estudiantes
                    </p>
                    <p class="text-xs">
                        Ajusta los filtros de búsqueda o registra un nuevo
                        estudiante.
                    </p>
                </div>
            {:else}
                <div
                    class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
                >
                    {#each visibleStudents as student (student.id)}
                        {@const currentClass =
                            student.current_enrollment?.classroom}
                        {@const currentLevel = currentClass?.educational_level}
                        <article
                            class="flex flex-col justify-between rounded-[6px] border border-[#dee2e6] border-l-[3px] {getKanbanBorderClass(
                                student.status,
                            )} bg-white p-3.5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <div class="flex items-start gap-3">
                                <StudentAvatar
                                    src={student.photo_url}
                                    name={student.full_name}
                                    size="md"
                                />
                                <div class="min-w-0 flex-1">
                                    <div
                                        class="flex items-center justify-between gap-1"
                                    >
                                        <Link
                                            href={institutionalRoutes.students.show(
                                                {
                                                    student: student.id,
                                                },
                                            )}
                                            class="block truncate text-xs font-bold text-[#212529] hover:text-[#714B67] dark:text-white"
                                        >
                                            {student.last_name},
                                            {student.first_name}
                                        </Link>
                                        <button
                                            type="button"
                                            onclick={() =>
                                                toggleFavorite(student.id)}
                                            title="Marcar favorito"
                                        >
                                            <Star
                                                class="h-3.5 w-3.5 {favoriteIds.has(
                                                    student.id,
                                                )
                                                    ? 'fill-amber-400 text-amber-500'
                                                    : 'text-[#9ca3af]'}"
                                            />
                                        </button>
                                    </div>
                                    <p
                                        class="mt-0.5 font-mono text-[11px] font-semibold text-[#714B67] dark:text-purple-300"
                                    >
                                        {student.code}
                                    </p>
                                    {#if student.document_number}
                                        <p class="text-[11px] text-[#6c757d]">
                                            {student.document_type || 'DNI'}:
                                            {student.document_number}
                                        </p>
                                    {/if}
                                </div>
                            </div>

                            <div
                                class="mt-3 flex items-center justify-between border-t border-[#eceef0] pt-2 text-[11px] dark:border-neutral-800"
                            >
                                <span
                                    class="truncate text-[#4c4c4c] dark:text-neutral-300"
                                >
                                    {#if currentClass}
                                        {formatDisplayCase(currentLevel?.name)}
                                        · {currentClass.grade} "{currentClass.section}"
                                    {:else}
                                        <span class="text-[#8f8f8f] italic">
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
                                    href={institutionalRoutes.students.show({
                                        student: student.id,
                                    })}
                                    title="Ver ficha"
                                    class="inline-flex items-center gap-1 rounded-[4px] border border-[#ced4da] bg-white px-2 py-0.5 text-[11px] font-medium text-[#4c4c4c] hover:border-[#714B67] hover:text-[#714B67] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                >
                                    <Eye class="h-3 w-3" />
                                    Ficha
                                </Link>
                                <Link
                                    href={institutionalRoutes.students.edit({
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
        {:else}
            <!-- Stats / Summary View -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                {#each levelSummary as item (item.level.id)}
                    <div
                        class="rounded-[6px] border border-[#dde1ea] bg-white p-4 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
                    >
                        <div class="flex items-center justify-between">
                            <h3
                                class="text-sm font-bold text-[#111827] dark:text-white"
                            >
                                {formatDisplayCase(item.level.name)}
                            </h3>
                            <span
                                class="rounded-full bg-[#f4edf2] px-2.5 py-0.5 text-[11px] font-semibold text-[#714B67] dark:bg-purple-950/60 dark:text-purple-200"
                            >
                                {item.classroomsCount} aulas
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-1.5">
                            <span
                                class="text-2xl font-bold text-[#111827] tabular-nums dark:text-white"
                            >
                                {item.enrolled}
                            </span>
                            <span class="text-xs text-[#6b7280] tabular-nums">
                                / {item.capacity > 0 ? item.capacity : '—'} cupos
                            </span>
                        </div>
                        <div
                            class="mt-2 h-2 w-full overflow-hidden rounded-full bg-[#eceef5] dark:bg-neutral-800"
                        >
                            <div
                                class="h-full rounded-full bg-[#00A09D]"
                                style="width: {Math.min(100, item.pct)}%"
                            ></div>
                        </div>
                        <p class="mt-1.5 text-[11px] text-[#6b7280] tabular-nums">
                            Ocupación: {item.pct}%
                        </p>
                    </div>
                {/each}
            </div>
        {/if}
    </div>
</div>

<!-- Dialog: Auditable Status Change -->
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
                        Cambiar Estado del Estudiante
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
                        <span class="font-semibold">Estudiante:</span>
                        {selectedStudent.last_name},
                        {selectedStudent.first_name}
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
                        class="mt-1 w-full border border-[#ced4da] bg-white px-2.5 py-1.5 text-xs text-[#212529] uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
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
                        class="mt-1 w-full border border-[#ced4da] bg-white p-2.5 text-xs text-[#212529] uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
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
                        class="cursor-pointer bg-[#00A09D] px-3.5 py-1.5 text-xs font-semibold text-white uppercase hover:bg-[#008784] disabled:opacity-60"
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
