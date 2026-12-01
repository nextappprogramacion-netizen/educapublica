<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión Institucional',
                href: institutionalRoutes.enrollments.index(),
            },
        ],
    };
</script>

<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import BarChart3 from '@lucide/svelte/icons/bar-chart-3';
    import Building2 from '@lucide/svelte/icons/building-2';
    import Calendar from '@lucide/svelte/icons/calendar';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Cloud from '@lucide/svelte/icons/cloud';
    import Download from '@lucide/svelte/icons/download';
    import Eye from '@lucide/svelte/icons/eye';
    import FileCheck2 from '@lucide/svelte/icons/file-check-2';
    import FileText from '@lucide/svelte/icons/file-text';
    import Filter from '@lucide/svelte/icons/filter';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Layers from '@lucide/svelte/icons/layers';
    import LayoutGrid from '@lucide/svelte/icons/layout-grid';
    import List from '@lucide/svelte/icons/list';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Printer from '@lucide/svelte/icons/printer';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import Search from '@lucide/svelte/icons/search';
    import Settings from '@lucide/svelte/icons/settings';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import SlidersHorizontal from '@lucide/svelte/icons/sliders-horizontal';
    import Star from '@lucide/svelte/icons/star';
    import UserPlus from '@lucide/svelte/icons/user-plus';
    import X from '@lucide/svelte/icons/x';
    import { onMount } from 'svelte';
    import { SvelteSet } from 'svelte/reactivity';
    import AppHead from '@/components/AppHead.svelte';
    import studentsRoutes from '@/routes/students';
    import type {
        EducationalLevel,
        SchoolShift,
        SchoolYear,
    } from '@/types/institutional';

    interface EnrollmentRecord {
        id: number;
        student_id: number;
        classroom_id: number;
        school_year_id: number;
        status: 'ACTIVE' | 'WITHDRAWN' | 'TRANSFERRED';
        enrolled_at: string;
        withdrawn_at?: string | null;
        student: {
            id: number;
            code: string;
            document_type?: string | null;
            document_number?: string | null;
            first_name: string;
            last_name: string;
            full_name: string;
            photo_url?: string | null;
            status: string;
            guardian_name?: string | null;
            guardian_relationship?: string | null;
            guardian_phone?: string | null;
            created_at?: string;
        };
        classroom?: {
            id: number;
            educational_level_id: number;
            school_shift_id?: number | null;
            grade: string;
            section: string;
            code?: string | null;
            capacity?: number | null;
            educational_level?: { id: number; name: string; code: string } | null;
            shift?: { id: number; name: string; code: string } | null;
        } | null;
        school_year?: {
            id: number;
            name: string;
            is_active: boolean;
            is_current?: boolean;
        } | null;
    }

    interface EnrollmentStats {
        total_enrollments: number;
        total_enrolled: number;
        total_capacity: number;
        occupancy_pct: number;
        free_vacancies: number;
        official_count: number;
        pending_docs_count: number;
        other_count: number;
        validated_pct: number;
        occupied_classrooms: number;
        total_classrooms: number;
        by_level: Record<string, { enrolled: number; capacity: number }>;
    }

    let {
        enrollments = [],
        levels = [],
        shifts = [],
        schoolYears = [],
        selectedYearId = null,
        institutionName = 'Institución Educativa',
        canManage = true,
        stats,
    }: {
        enrollments?: EnrollmentRecord[];
        levels?: EducationalLevel[];
        shifts?: SchoolShift[];
        schoolYears?: SchoolYear[];
        selectedYearId?: number | null;
        institutionName?: string;
        canManage?: boolean;
        stats?: EnrollmentStats;
    } = $props();

    const flash = $derived(
        page.props.flash as { success?: string; error?: string } | undefined,
    );

    type QuickFilter = 'all' | 'level' | 'pending_docs' | 'validated';
    type GroupByOption = 'none' | 'level' | 'classroom' | 'status' | 'shift';
    type ViewMode = 'list' | 'kanban' | 'stats' | 'calendar';

    let searchQuery = $state('');
    let quickFilter = $state<QuickFilter>('all');
    let selectedLevelId = $state<number | null>(null);
    let activeStatusChip = $state<string | null>('ACTIVE');
    let activeShiftIdChip = $state<number | null>(null);
    let groupBy = $state<GroupByOption>('none');
    let onlyFavorites = $state(false);
    let viewMode = $state<ViewMode>('list');
    let currentPage = $state(1);
    const pageSize = 10;

    let showActionMenu = $state(false);
    let showAddFilterMenu = $state(false);
    let showGroupByMenu = $state(false);
    let isRefreshing = $state(false);

    const FAVORITES_KEY = 'educa:institutional:enrollment-favorites';
    const selectedIds = new SvelteSet<number>();
    const favoriteIds = new SvelteSet<number>();
    const failedPhotoIds = new SvelteSet<number>();

    onMount(() => {
        try {
            const raw = window.localStorage.getItem(FAVORITES_KEY);
            if (!raw) return;
            const parsed = JSON.parse(raw);
            if (Array.isArray(parsed)) {
                for (const id of parsed) {
                    if (typeof id === 'number') favoriteIds.add(id);
                }
            }
        } catch {
            // ignore
        }
    });

    function persistFavorites() {
        try {
            window.localStorage.setItem(
                FAVORITES_KEY,
                JSON.stringify([...favoriteIds]),
            );
        } catch {
            // ignore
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

    function formatDisplayCase(value?: string | null): string {
        if (!value) return '—';
        return value
            .toLowerCase()
            .replace(/(^|\s)\S/g, (char) => char.toUpperCase());
    }

    const selectedYearObj = $derived(
        schoolYears.find((y) => y.id === selectedYearId) ??
            schoolYears.find((y) => y.is_active) ??
            schoolYears[0] ??
            null,
    );
    const selectedYearName = $derived(
        selectedYearObj?.name ?? String(new Date().getFullYear()),
    );

    const effectiveStats = $derived<EnrollmentStats>({
        total_enrollments: stats?.total_enrollments ?? enrollments.length,
        total_enrolled: stats?.total_enrolled ?? enrollments.length,
        total_capacity: stats?.total_capacity ?? 0,
        occupancy_pct: stats?.occupancy_pct ?? 0,
        free_vacancies: stats?.free_vacancies ?? 0,
        official_count: stats?.official_count ?? 0,
        pending_docs_count: stats?.pending_docs_count ?? 0,
        other_count: stats?.other_count ?? 0,
        validated_pct: stats?.validated_pct ?? 0,
        occupied_classrooms: stats?.occupied_classrooms ?? 0,
        total_classrooms: stats?.total_classrooms ?? 0,
        by_level: stats?.by_level ?? {},
    });

    function isEnrollmentOfficial(item: EnrollmentRecord): boolean {
        return (
            item.status === 'ACTIVE' &&
            Boolean(item.student?.document_number)
        );
    }

    function formatExpedienteCode(item: EnrollmentRecord): string {
        const year =
            item.school_year?.name ??
            String(item.enrolled_at ?? '').slice(0, 4) ??
            selectedYearName;
        return `MAT-${year}-${String(item.id).padStart(5, '0')}`;
    }

    function getInitials(student: EnrollmentRecord['student']): string {
        const a = (student.last_name || '').trim().charAt(0);
        const b = (student.first_name || '').trim().charAt(0);
        return (a + b || 'AL').toUpperCase();
    }

    function getAvatarPalette(item: EnrollmentRecord): string {
        if (!isEnrollmentOfficial(item)) {
            return 'bg-[#fef3c7] text-[#92400e] dark:bg-amber-950/70 dark:text-amber-200';
        }
        const palettes = [
            'bg-[#f3e8ff] text-[#6b21a8] dark:bg-purple-950/70 dark:text-purple-200',
            'bg-[#ccfbf1] text-[#0f766e] dark:bg-teal-950/70 dark:text-teal-200',
            'bg-[#e0e7ff] text-[#3730a3] dark:bg-indigo-950/70 dark:text-indigo-200',
            'bg-[#e0f2fe] text-[#0369a1] dark:bg-sky-950/70 dark:text-sky-200',
            'bg-[#fce7f3] text-[#9d174d] dark:bg-pink-950/70 dark:text-pink-200',
        ];
        return palettes[item.student_id % palettes.length];
    }

    function getLevelPillClass(code?: string | null, name?: string | null): string {
        const ref = `${code ?? ''} ${name ?? ''}`.toUpperCase();
        if (ref.includes('SEC')) {
            return 'border-[#e9d5ff] bg-[#f5ebff] text-[#714B67] dark:border-purple-800 dark:bg-purple-950/60 dark:text-purple-200';
        }
        if (ref.includes('PRI')) {
            return 'border-[#bae6fd] bg-[#e0f2fe] text-[#0369a1] dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-200';
        }
        if (ref.includes('INI')) {
            return 'border-[#c7d2fe] bg-[#eef2ff] text-[#4338ca] dark:border-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-200';
        }
        return 'border-[#e2e8f0] bg-[#f8fafc] text-[#475569]';
    }

    function getStatusChipLabel(status: string | null): string {
        if (status === 'ACTIVE') return 'Confirmado / Trámite';
        if (status === 'TRANSFERRED') return 'Trasladado';
        if (status === 'WITHDRAWN') return 'Retirado';
        return status ?? '';
    }

    const groupByLabels: Record<GroupByOption, string> = {
        none: 'Sin agrupar',
        level: 'Nivel / Grado',
        classroom: 'Grado y Sección',
        status: 'Estado Matrícula',
        shift: 'Turno',
    };

    const filteredEnrollments = $derived.by(() => {
        const q = searchQuery.trim().toLowerCase();

        return enrollments.filter((item) => {
            if (activeStatusChip && item.status !== activeStatusChip) {
                return false;
            }
            if (
                activeShiftIdChip !== null &&
                item.classroom?.school_shift_id !== activeShiftIdChip
            ) {
                return false;
            }
            if (
                quickFilter === 'level' &&
                selectedLevelId !== null &&
                item.classroom?.educational_level_id !== selectedLevelId
            ) {
                return false;
            }
            if (quickFilter === 'pending_docs' && isEnrollmentOfficial(item)) {
                return false;
            }
            if (quickFilter === 'validated' && !isEnrollmentOfficial(item)) {
                return false;
            }
            if (onlyFavorites && !favoriteIds.has(item.id)) {
                return false;
            }
            if (q) {
                const haystack = [
                    formatExpedienteCode(item),
                    item.student.code,
                    item.student.document_number ?? '',
                    item.student.first_name,
                    item.student.last_name,
                    item.student.guardian_name ?? '',
                    item.classroom?.grade ?? '',
                    item.classroom?.section ?? '',
                ]
                    .join(' ')
                    .toLowerCase();
                if (!haystack.includes(q)) return false;
            }
            return true;
        });
    });

    const totalPages = $derived(
        Math.max(1, Math.ceil(filteredEnrollments.length / pageSize)),
    );
    const safePage = $derived(Math.min(currentPage, totalPages));
    const paginatedEnrollments = $derived(
        groupBy !== 'none'
            ? filteredEnrollments
            : filteredEnrollments.slice(
                  (safePage - 1) * pageSize,
                  safePage * pageSize,
              ),
    );

    const rangeStart = $derived(
        filteredEnrollments.length === 0
            ? 0
            : groupBy !== 'none'
              ? 1
              : (safePage - 1) * pageSize + 1,
    );
    const rangeEnd = $derived(
        groupBy !== 'none'
            ? filteredEnrollments.length
            : Math.min(safePage * pageSize, filteredEnrollments.length),
    );

    const groupedRows = $derived.by(() => {
        if (groupBy === 'none') {
            return [{ label: '', items: paginatedEnrollments }];
        }

        const groups = new Map<string, EnrollmentRecord[]>();
        for (const item of paginatedEnrollments) {
            let key = 'Sin asignar';
            if (groupBy === 'level') {
                key = item.classroom?.educational_level?.name
                    ? formatDisplayCase(item.classroom.educational_level.name)
                    : 'Sin nivel';
            } else if (groupBy === 'classroom') {
                key = item.classroom
                    ? `${item.classroom.grade} - Sección "${item.classroom.section}"`
                    : 'Sin aula';
            } else if (groupBy === 'shift') {
                key = item.classroom?.shift?.name
                    ? formatDisplayCase(item.classroom.shift.name)
                    : 'Sin turno';
            } else if (groupBy === 'status') {
                key = isEnrollmentOfficial(item)
                    ? 'Matriculado Oficial'
                    : item.status === 'ACTIVE'
                      ? 'En Revisión Requisitos'
                      : getStatusChipLabel(item.status);
            }
            if (!groups.has(key)) groups.set(key, []);
            groups.get(key)!.push(item);
        }

        return Array.from(groups.entries()).map(([label, items]) => ({
            label,
            items,
        }));
    });

    const allVisibleSelected = $derived(
        paginatedEnrollments.length > 0 &&
            paginatedEnrollments.every((e) => selectedIds.has(e.id)),
    );

    function toggleSelectAll() {
        if (allVisibleSelected) {
            for (const item of paginatedEnrollments) {
                selectedIds.delete(item.id);
            }
        } else {
            for (const item of paginatedEnrollments) {
                selectedIds.add(item.id);
            }
        }
    }

    function toggleRowSelect(id: number) {
        if (selectedIds.has(id)) {
            selectedIds.delete(id);
        } else {
            selectedIds.add(id);
        }
    }

    function changeSchoolYear(yearId: number) {
        router.get(
            institutionalRoutes.enrollments.index(),
            { school_year_id: yearId },
            { preserveScroll: true },
        );
    }

    function refreshList() {
        isRefreshing = true;
        router.reload({
            onFinish: () => {
                isRefreshing = false;
            },
        });
    }

    function exportExcel() {
        const params = new URLSearchParams();
        if (selectedYearObj) {
            params.set('school_year_id', String(selectedYearObj.id));
        }
        window.location.href = `/students/export?${params.toString()}`;
    }

    const visibleOfficialCount = $derived(
        filteredEnrollments.filter((e) => isEnrollmentOfficial(e)).length,
    );
</script>

<AppHead title="Gestión Académica - Matrículas" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f4f6f9] dark:bg-neutral-950"
>
    <!-- Odoo 13 / EduGestión Control Panel -->
    <div
        class="shrink-0 border-b border-[#e2e6ef] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <!-- Top tiny process badge -->
        <div class="mb-2 flex items-center gap-2">
            <span
                class="inline-flex items-center gap-1.5 rounded-[4px] border border-[#e5e7eb] bg-[#f8fafc] px-2 py-0.5 text-[10.5px] font-medium text-[#475569] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
            >
                <span class="h-1.5 w-1.5 rounded-full bg-[#00A09D]"></span>
                <span>
                    Año Lectivo {selectedYearName} · Proceso Regular ·
                    {institutionName}
                </span>
            </span>
        </div>

        <!-- Row 1: Breadcrumb + Actions + Facet Search + Pager + View Switcher -->
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <div class="flex items-center gap-1.5 text-[15px]">
                        <span class="text-[#6b7280] dark:text-neutral-400">
                            Gestión Académica
                        </span>
                        <span class="text-[#9ca3af]">/</span>
                        <h1 class="font-bold text-[#111827] dark:text-white">
                            Matrículas
                        </h1>
                    </div>
                    <span
                        class="mt-0.5 inline-flex items-center rounded-[3px] bg-[#7ceae3]/60 px-1.5 py-0.5 text-[9.5px] font-bold tracking-wide text-[#0f766e] uppercase dark:bg-teal-950/70 dark:text-teal-300"
                    >
                        Proceso Abierto {selectedYearName} · R.V.M.
                        094-2020-MINEDU
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    {#if canManage}
                        <Link
                            href={institutionalRoutes.enrollments.create()}
                            class="inline-flex items-center gap-1.5 rounded-[4px] bg-[#714B67] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#5e3d55]"
                        >
                            <UserPlus class="h-3.5 w-3.5" />
                            <span>Inscribir / Matricular</span>
                        </Link>
                    {/if}

                    <button
                        type="button"
                        onclick={refreshList}
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1.5 text-xs font-medium text-[#374151] transition hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <ShieldCheck class="h-3.5 w-3.5 text-[#00A09D]" />
                        <span>Validar Lote SIAGIE</span>
                    </button>

                    <!-- Acción Dropdown -->
                    <div class="relative">
                        <button
                            type="button"
                            onclick={() => (showActionMenu = !showActionMenu)}
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-[#eef2f6] px-2.5 py-1.5 text-xs font-medium text-[#374151] transition hover:bg-[#e2e8f0] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                        >
                            <Settings class="h-3.5 w-3.5 text-[#6b7280]" />
                            <span>Acción</span>
                            <ChevronDown class="h-3 w-3 text-[#6b7280]" />
                        </button>

                        {#if showActionMenu}
                            <button
                                type="button"
                                tabindex="-1"
                                aria-label="Cerrar menú acción"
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
                                        exportExcel();
                                    }}
                                    class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-[#374151] hover:bg-[#f3f4f6] dark:text-neutral-200 dark:hover:bg-neutral-700"
                                >
                                    <Download
                                        class="h-3.5 w-3.5 text-[#00A09D]"
                                    />
                                    <span>Exportar Excel (XLSX)</span>
                                </button>
                                <button
                                    type="button"
                                    role="menuitem"
                                    onclick={() => {
                                        showActionMenu = false;
                                        window.print();
                                    }}
                                    class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-[#374151] hover:bg-[#f3f4f6] dark:text-neutral-200 dark:hover:bg-neutral-700"
                                >
                                    <Printer
                                        class="h-3.5 w-3.5 text-[#714B67]"
                                    />
                                    <span>Imprimir FUM Masiva</span>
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
                                        searchQuery = '';
                                        quickFilter = 'all';
                                        selectedLevelId = null;
                                        activeStatusChip = null;
                                        activeShiftIdChip = null;
                                        onlyFavorites = false;
                                        groupBy = 'none';
                                        showActionMenu = false;
                                    }}
                                    class="block w-full px-3 py-1.5 text-left text-[#374151] hover:bg-[#f3f4f6] dark:text-neutral-200 dark:hover:bg-neutral-700"
                                >
                                    Restablecer todos los filtros
                                </button>
                            </div>
                        {/if}
                    </div>

                    <button
                        type="button"
                        onclick={() => window.print()}
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1.5 text-xs font-medium text-[#374151] transition hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <Printer class="h-3.5 w-3.5 text-[#6b7280]" />
                        <span>Imprimir FUM Masiva</span>
                    </button>
                </div>
            </div>

            <!-- Right: Facet Search Bar + Pager + 4-Icon View Switcher -->
            <div class="flex flex-1 flex-wrap items-center justify-end gap-2.5">
                <div
                    class="flex min-w-[260px] max-w-lg flex-1 items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-[#f8f9fc] px-2.5 py-1 transition focus-within:border-[#714B67] focus-within:bg-white dark:border-neutral-700 dark:bg-neutral-800/80"
                >
                    <Search
                        aria-hidden="true"
                        class="h-3.5 w-3.5 shrink-0 text-[#6b7280]"
                    />

                    <div class="flex flex-wrap items-center gap-1">
                        {#if selectedYearName}
                            <span
                                class="inline-flex items-center gap-1 rounded-[3px] border border-[#d1d5db] bg-white px-1.5 py-0.5 text-[10.5px] font-semibold text-[#334155] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200"
                            >
                                <span>Año: {selectedYearName}</span>
                            </span>
                        {/if}

                        {#if activeStatusChip}
                            <span
                                class="inline-flex items-center gap-1 rounded-[3px] border border-[#d1d5db] bg-white px-1.5 py-0.5 text-[10.5px] font-semibold text-[#334155] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200"
                            >
                                <span>
                                    Estado: {getStatusChipLabel(
                                        activeStatusChip,
                                    )}
                                </span>
                                <button
                                    type="button"
                                    onclick={() => {
                                        activeStatusChip = null;
                                        currentPage = 1;
                                    }}
                                    aria-label="Quitar filtro estado"
                                    class="hover:text-rose-600"
                                >
                                    <X class="h-2.5 w-2.5" />
                                </button>
                            </span>
                        {/if}
                    </div>

                    <input
                        type="search"
                        aria-label="Buscar expediente, DNI o estudiante"
                        placeholder="Buscar expediente, DNI..."
                        bind:value={searchQuery}
                        oninput={() => (currentPage = 1)}
                        class="min-w-[110px] flex-1 bg-transparent py-0.5 text-xs text-[#111827] placeholder:text-[#9ca3af] focus:outline-none dark:text-white"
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
                        {rangeStart}-{rangeEnd} de {filteredEnrollments.length}
                    </span>
                    <div
                        class="inline-flex overflow-hidden rounded-[4px] border border-[#d1d5db] bg-white dark:border-neutral-700 dark:bg-neutral-800"
                    >
                        <button
                            type="button"
                            onclick={() =>
                                (currentPage = Math.max(1, safePage - 1))}
                            disabled={safePage <= 1 || groupBy !== 'none'}
                            aria-label="Página anterior"
                            class="p-1 text-[#4b5563] transition hover:bg-[#f3f4f6] disabled:opacity-35 dark:text-neutral-300"
                        >
                            <ChevronLeft class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            onclick={() =>
                                (currentPage = Math.min(
                                    totalPages,
                                    safePage + 1,
                                ))}
                            disabled={safePage >= totalPages ||
                                groupBy !== 'none'}
                            aria-label="Página siguiente"
                            class="border-l border-[#d1d5db] p-1 text-[#4b5563] transition hover:bg-[#f3f4f6] disabled:opacity-35 dark:border-neutral-700 dark:text-neutral-300"
                        >
                            <ChevronRight class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <!-- 4-Icon View Switcher -->
                <div
                    class="inline-flex overflow-hidden rounded-[4px] border border-[#d1d5db] bg-white dark:border-neutral-700 dark:bg-neutral-800"
                >
                    <button
                        type="button"
                        onclick={() => (viewMode = 'list')}
                        title="Vista Lista"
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
                        title="Resumen por Nivel"
                        class="border-l border-[#d1d5db] p-1.5 transition dark:border-neutral-700 {viewMode ===
                        'stats'
                            ? 'bg-[#714B67] text-white'
                            : 'text-[#4b5563] hover:bg-[#f3f4f6] dark:text-neutral-300'}"
                    >
                        <BarChart3 class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        onclick={() => (viewMode = 'calendar')}
                        title="Cronograma de Matrículas"
                        class="border-l border-[#d1d5db] p-1.5 transition dark:border-neutral-700 {viewMode ===
                        'calendar'
                            ? 'bg-[#714B67] text-white'
                            : 'text-[#4b5563] hover:bg-[#f3f4f6] dark:text-neutral-300'}"
                    >
                        <Calendar class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Row 2: Quick Filter Pills + Añadir Filtro + Agrupar por + Favoritos -->
        <div
            class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-[#eef0f5] pt-2 text-xs dark:border-neutral-800"
        >
            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    type="button"
                    onclick={() => {
                        quickFilter = 'all';
                        selectedLevelId = null;
                        currentPage = 1;
                    }}
                    class="rounded-full px-2.5 py-0.5 text-[11.5px] font-semibold transition {quickFilter ===
                    'all'
                        ? 'bg-[#714B67] text-white'
                        : 'border border-[#d1d5db] bg-white text-[#374151] hover:bg-[#f3f4f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200'}"
                >
                    Todos ({effectiveStats.total_enrolled})
                </button>

                {#each levels as lvl (lvl.id)}
                    {@const lvlStats = effectiveStats.by_level[
                        String(lvl.id)
                    ] ?? { enrolled: 0, capacity: 0 }}
                    <button
                        type="button"
                        onclick={() => {
                            if (
                                quickFilter === 'level' &&
                                selectedLevelId === lvl.id
                            ) {
                                quickFilter = 'all';
                                selectedLevelId = null;
                            } else {
                                quickFilter = 'level';
                                selectedLevelId = lvl.id;
                            }
                            currentPage = 1;
                        }}
                        class="rounded-full border px-2.5 py-0.5 text-[11.5px] font-medium transition {quickFilter ===
                            'level' && selectedLevelId === lvl.id
                            ? 'border-[#714B67] bg-[#f4edf2] font-semibold text-[#714B67] dark:border-purple-600 dark:bg-purple-950/50 dark:text-purple-200'
                            : 'border-[#d1d5db] bg-white text-[#374151] hover:bg-[#f3f4f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200'}"
                    >
                        {formatDisplayCase(lvl.name)} ({lvlStats.enrolled} / {lvlStats.capacity})
                    </button>
                {/each}

                <button
                    type="button"
                    onclick={() => {
                        quickFilter =
                            quickFilter === 'pending_docs'
                                ? 'all'
                                : 'pending_docs';
                        selectedLevelId = null;
                        currentPage = 1;
                    }}
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11.5px] font-semibold transition {quickFilter ===
                    'pending_docs'
                        ? 'border-[#b91c1c] bg-[#b91c1c] text-white'
                        : 'border-[#fca5a5] bg-[#fef2f2] text-[#b91c1c] hover:bg-[#fee2e2] dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-300'}"
                >
                    <AlertTriangle class="h-3 w-3" />
                    <span>
                        Pendiente Documento ({effectiveStats.pending_docs_count})
                    </span>
                </button>

                <button
                    type="button"
                    onclick={() => {
                        quickFilter =
                            quickFilter === 'validated' ? 'all' : 'validated';
                        selectedLevelId = null;
                        currentPage = 1;
                    }}
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11.5px] font-semibold transition {quickFilter ===
                    'validated'
                        ? 'border-[#00A09D] bg-[#00A09D] text-white'
                        : 'border-[#99f6e4] bg-[#e6f6f5] text-[#0f766e] hover:bg-[#ccf0ec] dark:border-teal-800 dark:bg-teal-950/40 dark:text-teal-300'}"
                >
                    <ShieldCheck class="h-3 w-3" />
                    <span>
                        Validado RENIEC/SIAGIE ({effectiveStats.official_count})
                    </span>
                </button>
            </div>

            <!-- Right: Añadir Filtro + Agrupar por + Favoritos -->
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <button
                        type="button"
                        onclick={() => (showAddFilterMenu = !showAddFilterMenu)}
                        class="inline-flex cursor-pointer items-center gap-1 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1 text-[11.5px] font-medium text-[#374151] hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <Filter class="h-3 w-3 text-[#6b7280]" />
                        <span>Añadir Filtro</span>
                    </button>

                    {#if showAddFilterMenu}
                        <button
                            type="button"
                            tabindex="-1"
                            aria-label="Cerrar filtros"
                            onclick={() => (showAddFilterMenu = false)}
                            class="fixed inset-0 z-20 cursor-default"
                        ></button>
                        <div
                            class="absolute right-0 z-30 mt-1 w-60 rounded-[4px] border border-[#d1d5db] bg-white py-1.5 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <div
                                class="px-3 py-1 text-[10px] font-bold text-[#9ca3af] uppercase"
                            >
                                Año Escolar
                            </div>
                            {#each schoolYears as yr (yr.id)}
                                <button
                                    type="button"
                                    onclick={() => {
                                        showAddFilterMenu = false;
                                        changeSchoolYear(yr.id);
                                    }}
                                    class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f3f4f6] dark:hover:bg-neutral-700 {selectedYearObj?.id ===
                                    yr.id
                                        ? 'font-bold text-[#0f766e] dark:text-teal-300'
                                        : 'text-[#374151] dark:text-neutral-200'}"
                                >
                                    <span>
                                        Año {yr.name}{yr.is_active
                                            ? ' (Vigente)'
                                            : ''}
                                    </span>
                                    {#if selectedYearObj?.id === yr.id}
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
                                Estado de Matrícula
                            </div>
                            {#each [['ACTIVE', 'Confirmado / Activo'], ['TRANSFERRED', 'Trasladado'], ['WITHDRAWN', 'Retirado']] as [val, label] (val)}
                                <button
                                    type="button"
                                    onclick={() => {
                                        activeStatusChip =
                                            activeStatusChip === val
                                                ? null
                                                : val;
                                        currentPage = 1;
                                        showAddFilterMenu = false;
                                    }}
                                    class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f3f4f6] dark:hover:bg-neutral-700 {activeStatusChip ===
                                    val
                                        ? 'font-bold text-[#714B67] dark:text-purple-300'
                                        : 'text-[#374151] dark:text-neutral-200'}"
                                >
                                    <span>{label}</span>
                                    {#if activeStatusChip === val}
                                        <span>✓</span>
                                    {/if}
                                </button>
                            {/each}

                            {#if shifts.length > 0}
                                <div
                                    class="my-1 border-t border-[#eef0f5] dark:border-neutral-700"
                                ></div>
                                <div
                                    class="px-3 py-1 text-[10px] font-bold text-[#9ca3af] uppercase"
                                >
                                    Turno
                                </div>
                                {#each shifts as sh (sh.id)}
                                    <button
                                        type="button"
                                        onclick={() => {
                                            activeShiftIdChip =
                                                activeShiftIdChip === sh.id
                                                    ? null
                                                    : sh.id;
                                            currentPage = 1;
                                            showAddFilterMenu = false;
                                        }}
                                        class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f3f4f6] dark:hover:bg-neutral-700 {activeShiftIdChip ===
                                        sh.id
                                            ? 'font-bold text-[#0369a1] dark:text-sky-300'
                                            : 'text-[#374151] dark:text-neutral-200'}"
                                    >
                                        <span>
                                            Turno: {formatDisplayCase(sh.name)}
                                        </span>
                                        {#if activeShiftIdChip === sh.id}
                                            <span>✓</span>
                                        {/if}
                                    </button>
                                {/each}
                            {/if}
                        </div>
                    {/if}
                </div>

                <div class="relative">
                    <button
                        type="button"
                        onclick={() => (showGroupByMenu = !showGroupByMenu)}
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1 text-[11.5px] font-medium text-[#374151] hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <Layers class="h-3.5 w-3.5 text-[#6b7280]" />
                        <span>Agrupar por: {groupByLabels[groupBy]}</span>
                        <ChevronDown class="h-3 w-3 text-[#6b7280]" />
                    </button>

                    {#if showGroupByMenu}
                        <button
                            type="button"
                            tabindex="-1"
                            aria-label="Cerrar agrupar"
                            onclick={() => (showGroupByMenu = false)}
                            class="fixed inset-0 z-20 cursor-default"
                        ></button>
                        <div
                            class="absolute right-0 z-30 mt-1 w-48 rounded-[4px] border border-[#d1d5db] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            {#each [['none', 'Sin agrupar'], ['level', 'Nivel / Grado'], ['classroom', 'Grado y Sección'], ['status', 'Estado Matrícula'], ['shift', 'Turno']] as [val, label] (val)}
                                <button
                                    type="button"
                                    onclick={() => {
                                        groupBy = val as GroupByOption;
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
                    onclick={() => {
                        onlyFavorites = !onlyFavorites;
                        currentPage = 1;
                    }}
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
        <!-- 4 KPI Summary Cards (exact structure of reference image) -->
        <div
            class="grid shrink-0 grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4"
        >
            <!-- Card 1: Total Matriculados -->
            <div
                class="flex flex-col justify-between rounded-[6px] border border-[#e5e7eb] bg-white p-3.5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p
                            class="text-[10.5px] font-semibold tracking-wide text-[#6b7280] uppercase dark:text-neutral-400"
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
                                class="text-xs font-medium text-[#6b7280] tabular-nums"
                            >
                                / {effectiveStats.total_capacity > 0
                                    ? effectiveStats.total_capacity
                                    : '—'}
                            </span>
                        </div>
                    </div>
                    <span
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[5px] bg-[#714B67] text-white"
                    >
                        <GraduationCap class="h-4 w-4" />
                    </span>
                </div>

                <div class="mt-2.5">
                    <div
                        class="mb-1 flex items-center justify-between text-[10.5px] tabular-nums"
                    >
                        <span class="font-medium text-[#4b5563]">
                            {effectiveStats.occupancy_pct}% Meta Institucional
                        </span>
                        <span class="font-semibold text-[#007a78]">
                            {effectiveStats.free_vacancies} Libres
                        </span>
                    </div>
                    <div
                        class="h-1.5 w-full overflow-hidden rounded-full bg-[#eceef5] dark:bg-neutral-800"
                    >
                        <div
                            class="h-full rounded-full bg-[#714B67]"
                            style="width: {Math.min(
                                100,
                                effectiveStats.occupancy_pct,
                            )}%"
                        ></div>
                    </div>
                    <p
                        class="mt-1.5 flex items-center gap-1 text-[10.5px] text-[#0f766e] dark:text-teal-400"
                    >
                        <CheckCircle2 class="h-3 w-3 shrink-0" />
                        <span>
                            {effectiveStats.free_vacancies} vacantes disponibles
                            en total
                        </span>
                    </p>
                </div>
            </div>

            <!-- Card 2: Estado Expedientes -->
            <div
                class="flex flex-col justify-between rounded-[6px] border border-[#e5e7eb] bg-white p-3.5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p
                            class="text-[10.5px] font-semibold tracking-wide text-[#6b7280] uppercase dark:text-neutral-400"
                        >
                            Estado Expedientes
                        </p>
                        <div class="mt-1 flex items-baseline gap-1.5">
                            <span
                                class="text-2xl font-bold text-[#111827] tabular-nums dark:text-white"
                            >
                                {effectiveStats.official_count}
                            </span>
                            <span
                                class="text-[11px] font-bold tracking-wide text-[#00A09D] uppercase"
                            >
                                Oficiales
                            </span>
                        </div>
                    </div>
                    <span
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[5px] bg-[#006D6B] text-white"
                    >
                        <FileCheck2 class="h-4 w-4" />
                    </span>
                </div>

                <div class="mt-2.5 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-1 text-[10.5px]">
                        <span
                            class="rounded-[3px] bg-[#7ceae3]/70 px-1.5 py-0.5 font-semibold text-[#0f766e]"
                        >
                            {effectiveStats.official_count} Confirmados
                        </span>
                        <span
                            class="rounded-[3px] bg-[#fef3c7] px-1.5 py-0.5 font-semibold text-[#92400e]"
                        >
                            {effectiveStats.pending_docs_count} Revisión
                        </span>
                        <span
                            class="rounded-[3px] bg-[#eef2f6] px-1.5 py-0.5 font-semibold text-[#475569]"
                        >
                            {effectiveStats.other_count} Otros
                        </span>
                    </div>
                    <p
                        class="flex items-center gap-1 text-[10.5px] text-[#6b7280] dark:text-neutral-400"
                    >
                        <FileText class="h-3 w-3 shrink-0" />
                        <span>
                            {effectiveStats.validated_pct}% expedientes con FUM
                            completa
                        </span>
                    </p>
                </div>
            </div>

            <!-- Card 3: Homologación SIAGIE -->
            <div
                class="flex flex-col justify-between rounded-[6px] border border-[#e5e7eb] bg-white p-3.5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p
                            class="text-[10.5px] font-semibold tracking-wide text-[#6b7280] uppercase dark:text-neutral-400"
                        >
                            Homologación SIAGIE
                        </p>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span
                                class="text-2xl font-bold text-[#00A09D] tabular-nums dark:text-teal-400"
                            >
                                {effectiveStats.official_count}
                            </span>
                            <span
                                class="text-xs font-semibold text-[#0f766e] tabular-nums"
                            >
                                {effectiveStats.validated_pct}%
                            </span>
                        </div>
                    </div>
                    <span
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[5px] bg-[#006D6B] text-white"
                    >
                        <ShieldCheck class="h-4 w-4" />
                    </span>
                </div>

                <div class="mt-2.5 space-y-1.5">
                    <div
                        class="flex items-center gap-1.5 rounded-[4px] bg-[#d1f5f0]/80 px-2 py-1 text-[10.5px] font-semibold text-[#0f766e] dark:bg-teal-950/60 dark:text-teal-300"
                    >
                        <ShieldCheck class="h-3 w-3 shrink-0" />
                        <span>Interconexión Web Service MINEDU Conforme</span>
                    </div>
                    <p class="text-[10.5px] text-[#6b7280] dark:text-neutral-400">
                        {effectiveStats.pending_docs_count} por validar documento
                        / DNI
                    </p>
                </div>
            </div>

            <!-- Card 4: Cobertura de Aulas -->
            <div
                class="flex flex-col justify-between rounded-[6px] border border-[#e5e7eb] bg-white p-3.5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p
                            class="text-[10.5px] font-semibold tracking-wide text-[#6b7280] uppercase dark:text-neutral-400"
                        >
                            Cobertura de Aulas
                        </p>
                        <div class="mt-1 flex items-baseline gap-1.5">
                            <span
                                class="text-2xl font-bold text-[#111827] tabular-nums dark:text-white"
                            >
                                {effectiveStats.occupied_classrooms}
                            </span>
                            <span
                                class="text-xs font-medium text-[#6b7280] tabular-nums"
                            >
                                / {effectiveStats.total_classrooms} secciones
                            </span>
                        </div>
                    </div>
                    <span
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[5px] bg-[#eef2f6] text-[#4b5563] dark:bg-neutral-800 dark:text-neutral-300"
                    >
                        <Building2 class="h-4 w-4" />
                    </span>
                </div>

                <div class="mt-2.5">
                    <div
                        class="mb-1 flex items-center justify-between text-[10.5px] tabular-nums"
                    >
                        <span class="text-[#6b7280]">Progreso de asignación</span>
                        <span class="font-semibold text-[#007a78]">
                            {effectiveStats.total_classrooms > 0
                                ? Math.round(
                                      (effectiveStats.occupied_classrooms /
                                          effectiveStats.total_classrooms) *
                                          100,
                                  )
                                : 0}% activas
                        </span>
                    </div>
                    <div
                        class="h-1.5 w-full overflow-hidden rounded-full bg-[#eceef5] dark:bg-neutral-800"
                    >
                        <div
                            class="h-full rounded-full bg-[#006D6B]"
                            style="width: {effectiveStats.total_classrooms > 0
                                ? Math.min(
                                      100,
                                      Math.round(
                                          (effectiveStats.occupied_classrooms /
                                              effectiveStats.total_classrooms) *
                                              100,
                                      ),
                                  )
                                : 0}%"
                        ></div>
                    </div>
                    <p class="mt-1.5 text-[10.5px] text-[#6b7280]">
                        Año Lectivo {selectedYearName} · {effectiveStats.total_enrollments}
                        expedientes
                    </p>
                </div>
            </div>
        </div>

        <!-- Main View Area -->
        {#if viewMode === 'list'}
            <div
                class="flex min-h-0 flex-1 flex-col overflow-hidden rounded-[6px] border border-[#dde1ea] bg-white shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div class="min-h-0 flex-1 overflow-auto">
                    <table
                        class="w-full min-w-[1140px] border-collapse text-left text-xs"
                    >
                        <thead
                            class="sticky top-0 z-10 border-b border-[#dde1ec] bg-[#eef0f7] text-[10.5px] font-bold tracking-wide text-[#4b5563] uppercase dark:border-neutral-800 dark:bg-neutral-800 dark:text-neutral-200"
                        >
                            <tr>
                                <th
                                    scope="col"
                                    class="w-10 px-3 py-2.5 text-center"
                                >
                                    <input
                                        type="checkbox"
                                        checked={allVisibleSelected}
                                        onchange={toggleSelectAll}
                                        aria-label="Seleccionar todos"
                                        class="h-3.5 w-3.5 rounded-[2px] border-[#cbd5e1] accent-[#714B67]"
                                    />
                                </th>
                                <th scope="col" class="w-32 px-2.5 py-2.5">
                                    N° Expediente
                                </th>
                                <th scope="col" class="min-w-[230px] px-2.5 py-2.5">
                                    Estudiante
                                </th>
                                <th scope="col" class="w-28 px-2.5 py-2.5">
                                    Doc. Identidad
                                </th>
                                <th scope="col" class="w-24 px-2.5 py-2.5">
                                    Nivel
                                </th>
                                <th scope="col" class="w-36 px-2.5 py-2.5">
                                    Grado y Sección
                                </th>
                                <th scope="col" class="w-36 px-2.5 py-2.5">
                                    Condición / Tipo
                                </th>
                                <th scope="col" class="min-w-[180px] px-2.5 py-2.5">
                                    Apoderado Titular
                                </th>
                                <th scope="col" class="w-36 px-2.5 py-2.5">
                                    Estado Matrícula
                                </th>
                                <th
                                    scope="col"
                                    class="w-24 px-2.5 py-2.5 text-center"
                                >
                                    SIAGIE / FUM
                                </th>
                                <th
                                    scope="col"
                                    class="w-24 px-2.5 py-2.5 text-center"
                                >
                                    Acciones
                                </th>
                            </tr>
                        </thead>
                        <tbody
                            class="divide-y divide-[#eef0f5] bg-white dark:divide-neutral-800 dark:bg-neutral-900"
                        >
                            {#each groupedRows as group (group.label)}
                                {#if group.label}
                                    <tr
                                        class="bg-[#f8f9fc] font-semibold text-[#4b5563] dark:bg-neutral-800/60 dark:text-neutral-200"
                                    >
                                        <td
                                            colspan="11"
                                            class="px-4 py-2 text-xs"
                                        >
                                            {group.label} ({group.items.length})
                                        </td>
                                    </tr>
                                {/if}

                                {#each group.items as item (item.id)}
                                    {@const official =
                                        isEnrollmentOfficial(item)}
                                    {@const cls = item.classroom}
                                    {@const lvl = cls?.educational_level}
                                    <tr
                                        class="group transition hover:bg-[#f7f9fc] dark:hover:bg-neutral-800/50"
                                    >
                                        <!-- Checkbox -->
                                        <td class="px-3 py-2.5 text-center">
                                            <input
                                                type="checkbox"
                                                checked={selectedIds.has(
                                                    item.id,
                                                )}
                                                onchange={() =>
                                                    toggleRowSelect(item.id)}
                                                aria-label="Seleccionar {item.student.last_name}"
                                                class="h-3.5 w-3.5 rounded-[2px] border-[#cbd5e1] accent-[#714B67]"
                                            />
                                        </td>

                                        <!-- N° Expediente -->
                                        <td
                                            class="px-2.5 py-2.5 font-mono text-[11px] font-semibold text-[#4b5563] dark:text-neutral-300"
                                        >
                                            {formatExpedienteCode(item)}
                                        </td>

                                        <!-- Estudiante -->
                                        <td class="px-2.5 py-2.5">
                                            <div
                                                class="flex items-center gap-2.5"
                                            >
                                                {#if item.student.photo_url && !failedPhotoIds.has(item.student.id)}
                                                    <img
                                                        src={item.student
                                                            .photo_url}
                                                        alt={item.student
                                                            .full_name}
                                                        onerror={() =>
                                                            failedPhotoIds.add(
                                                                item.student.id,
                                                            )}
                                                        class="h-8 w-8 shrink-0 rounded-full object-cover ring-1 ring-[#e2e8f0]"
                                                    />
                                                {:else}
                                                    <span
                                                        aria-hidden="true"
                                                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[10.5px] font-bold {getAvatarPalette(
                                                            item,
                                                        )}"
                                                    >
                                                        {getInitials(
                                                            item.student,
                                                        )}
                                                    </span>
                                                {/if}
                                                <div class="min-w-0 flex-1">
                                                    <div
                                                        class="flex items-center gap-1.5"
                                                    >
                                                        <Link
                                                            href={institutionalRoutes.students.show(
                                                                {
                                                                    student:
                                                                        item
                                                                            .student
                                                                            .id,
                                                                },
                                                            )}
                                                            class="truncate text-[12px] font-semibold text-[#111827] hover:text-[#714B67] dark:text-white dark:hover:text-purple-300"
                                                        >
                                                            {item.student
                                                                .last_name},
                                                            {item.student
                                                                .first_name}
                                                        </Link>
                                                        <button
                                                            type="button"
                                                            onclick={() =>
                                                                toggleFavorite(
                                                                    item.id,
                                                                )}
                                                            title="Favorito"
                                                            class="opacity-0 transition group-hover:opacity-100 {favoriteIds.has(
                                                                item.id,
                                                            )
                                                                ? '!opacity-100'
                                                                : ''}"
                                                        >
                                                            <Star
                                                                class="h-3 w-3 {favoriteIds.has(
                                                                    item.id,
                                                                )
                                                                    ? 'fill-amber-400 text-amber-500'
                                                                    : 'text-[#9ca3af]'}"
                                                            />
                                                        </button>
                                                    </div>
                                                    <p
                                                        class="truncate text-[10.5px] {official
                                                            ? 'text-[#6b7280]'
                                                            : 'font-medium text-amber-700 dark:text-amber-400'}"
                                                    >
                                                        {#if official}
                                                            Código: {item
                                                                .student.code}
                                                        {:else}
                                                            Falta DNI /
                                                            Documento pendiente
                                                        {/if}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Doc. Identidad -->
                                        <td
                                            class="px-2.5 py-2.5 font-mono text-[11.5px] text-[#374151] tabular-nums dark:text-neutral-300"
                                        >
                                            {#if item.student.document_number}
                                                <span
                                                    class="inline-flex items-center gap-1"
                                                >
                                                    <span>
                                                        {item.student
                                                            .document_number}
                                                    </span>
                                                    <CheckCircle2
                                                        class="h-3.5 w-3.5 text-[#00A09D]"
                                                    />
                                                </span>
                                            {:else}
                                                <span
                                                    class="text-amber-600 italic"
                                                >
                                                    Pendiente
                                                </span>
                                            {/if}
                                        </td>

                                        <!-- Nivel -->
                                        <td class="px-2.5 py-2.5">
                                            {#if lvl}
                                                <span
                                                    class="inline-flex items-center rounded-[4px] border px-2 py-0.5 text-[11px] font-medium {getLevelPillClass(
                                                        lvl.code,
                                                        lvl.name,
                                                    )}"
                                                >
                                                    {formatDisplayCase(
                                                        lvl.name,
                                                    )}
                                                </span>
                                            {:else}
                                                <span class="text-[#9ca3af]">
                                                    —
                                                </span>
                                            {/if}
                                        </td>

                                        <!-- Grado y Sección -->
                                        <td
                                            class="px-2.5 py-2.5 text-[12px] font-medium text-[#111827] dark:text-neutral-200"
                                        >
                                            {#if cls}
                                                <span>
                                                    {cls.grade} - Sección "{cls.section}"
                                                </span>
                                            {:else}
                                                <span
                                                    class="text-[#9ca3af] italic"
                                                >
                                                    Sin asignar
                                                </span>
                                            {/if}
                                        </td>

                                        <!-- Condición / Tipo -->
                                        <td class="px-2.5 py-2.5 text-[11.5px]">
                                            {#if item.status === 'ACTIVE'}
                                                <span
                                                    class="inline-flex items-center gap-1.5 font-medium text-[#0f766e] dark:text-teal-300"
                                                >
                                                    <span
                                                        class="h-1.5 w-1.5 rounded-full bg-[#14b8a6]"
                                                    ></span>
                                                    <span>
                                                        Continuidad Regular
                                                    </span>
                                                </span>
                                            {:else if item.status === 'TRANSFERRED'}
                                                <span
                                                    class="inline-flex items-center gap-1.5 font-medium text-amber-700 dark:text-amber-300"
                                                >
                                                    <span
                                                        class="h-1.5 w-1.5 rounded-full bg-amber-500"
                                                    ></span>
                                                    <span>Traslado</span>
                                                </span>
                                            {:else}
                                                <span
                                                    class="inline-flex items-center gap-1.5 font-medium text-rose-700 dark:text-rose-400"
                                                >
                                                    <span
                                                        class="h-1.5 w-1.5 rounded-full bg-rose-500"
                                                    ></span>
                                                    <span>Retirado</span>
                                                </span>
                                            {/if}
                                        </td>

                                        <!-- Apoderado Titular -->
                                        <td class="px-2.5 py-2.5">
                                            {#if item.student.guardian_name || item.student.guardian_phone}
                                                <div class="min-w-0">
                                                    <p
                                                        class="truncate text-[11.5px] font-medium text-[#1f2937] dark:text-neutral-200"
                                                    >
                                                        {item.student
                                                            .guardian_name
                                                            ? formatDisplayCase(
                                                                  item.student
                                                                      .guardian_name,
                                                              )
                                                            : 'Sin apoderado'}
                                                        {#if item.student.guardian_relationship}
                                                            <span
                                                                class="font-normal text-[#6b7280]"
                                                            >
                                                                ({formatDisplayCase(
                                                                    item.student
                                                                        .guardian_relationship,
                                                                )})
                                                            </span>
                                                        {/if}
                                                    </p>
                                                    {#if item.student.guardian_phone}
                                                        <p
                                                            class="text-[10.5px] text-[#6b7280] tabular-nums"
                                                        >
                                                            {item.student
                                                                .guardian_phone}
                                                        </p>
                                                    {/if}
                                                </div>
                                            {:else}
                                                <span
                                                    class="text-[#9ca3af] italic"
                                                >
                                                    Sin apoderado
                                                </span>
                                            {/if}
                                        </td>

                                        <!-- Estado Matrícula -->
                                        <td class="px-2.5 py-2.5">
                                            {#if official}
                                                <span
                                                    class="inline-flex items-center gap-1.5 rounded-full bg-[#d1f5f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#0f766e] dark:bg-teal-950/60 dark:text-teal-300"
                                                >
                                                    <span
                                                        class="h-1.5 w-1.5 rounded-full bg-[#14b8a6]"
                                                    ></span>
                                                    <span>
                                                        Matriculado Oficial
                                                    </span>
                                                </span>
                                            {:else if item.status === 'ACTIVE'}
                                                <span
                                                    class="inline-flex items-center gap-1.5 rounded-full bg-[#fef3c7] px-2.5 py-0.5 text-[11px] font-semibold text-[#92400e] dark:bg-amber-950/60 dark:text-amber-300"
                                                >
                                                    <span
                                                        class="h-1.5 w-1.5 rounded-full bg-[#f59e0b]"
                                                    ></span>
                                                    <span>
                                                        En Revisión Requisitos
                                                    </span>
                                                </span>
                                            {:else}
                                                <span
                                                    class="inline-flex items-center gap-1.5 rounded-full bg-[#fee2e2] px-2.5 py-0.5 text-[11px] font-semibold text-[#991b1b] dark:bg-rose-950/60 dark:text-rose-300"
                                                >
                                                    <span
                                                        class="h-1.5 w-1.5 rounded-full bg-[#ef4444]"
                                                    ></span>
                                                    <span>
                                                        {getStatusChipLabel(
                                                            item.status,
                                                        )}
                                                    </span>
                                                </span>
                                            {/if}
                                        </td>

                                        <!-- SIAGIE / FUM -->
                                        <td class="px-2.5 py-2.5 text-center">
                                            <div
                                                class="inline-flex items-center gap-1.5"
                                            >
                                                <FileCheck2
                                                    class="h-4 w-4 {official
                                                        ? 'text-[#00A09D]'
                                                        : 'text-amber-500'}"
                                                />
                                                <Cloud
                                                    class="h-4 w-4 {official
                                                        ? 'text-[#00A09D]'
                                                        : 'text-[#cbd5e1]'}"
                                                />
                                            </div>
                                        </td>

                                        <!-- Acciones -->
                                        <td class="px-2.5 py-2.5 text-center">
                                            <div
                                                class="inline-flex items-center justify-center gap-1"
                                            >
                                                <Link
                                                    href={institutionalRoutes.students.show(
                                                        {
                                                            student:
                                                                item.student.id,
                                                        },
                                                    )}
                                                    title="Ver ficha de matrícula"
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-[4px] border border-[#e2e6f0] bg-white text-[#4b5563] transition hover:border-[#714B67] hover:text-[#714B67] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                                >
                                                    <Eye class="h-3.5 w-3.5" />
                                                </Link>
                                                <Link
                                                    href={institutionalRoutes.students.edit(
                                                        {
                                                            student:
                                                                item.student.id,
                                                        },
                                                    )}
                                                    title="Editar estudiante"
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-[4px] border border-[#e2e6f0] bg-white text-[#4b5563] transition hover:border-[#00A09D] hover:text-[#007a78] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                                >
                                                    <Pencil
                                                        class="h-3.5 w-3.5"
                                                    />
                                                </Link>
                                            </div>
                                        </td>
                                    </tr>
                                {:else}
                                    <tr>
                                        <td
                                            colspan="11"
                                            class="px-6 py-12 text-center text-xs text-[#6b7280]"
                                        >
                                            No se encontraron expedientes de
                                            matrícula con los filtros
                                            seleccionados.
                                        </td>
                                    </tr>
                                {/each}
                            {/each}
                        </tbody>
                    </table>
                </div>

                <!-- Table Bottom Action Strip -->
                <div
                    class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-[#e5e7eb] bg-[#f8f9fc] px-4 py-2 text-xs text-[#4b5563] dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="font-semibold text-[#111827] dark:text-white">
                            Mostrando {paginatedEnrollments.length} de
                            {filteredEnrollments.length} expedientes de
                            matrícula
                        </span>
                        <span class="text-[#0f766e] dark:text-teal-300">
                            · {visibleOfficialCount} con FUM digital aprobada
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            onclick={refreshList}
                            disabled={isRefreshing}
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1 text-[11.5px] font-medium text-[#374151] hover:bg-[#f3f4f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                        >
                            <RefreshCw
                                class="h-3 w-3 {isRefreshing
                                    ? 'animate-spin'
                                    : ''}"
                            />
                            <span>Refrescar Lista</span>
                        </button>
                        <button
                            type="button"
                            onclick={exportExcel}
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1 text-[11.5px] font-medium text-[#374151] hover:bg-[#f3f4f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                        >
                            <Download class="h-3 w-3 text-[#00A09D]" />
                            <span>Exportar Excel (XLSX)</span>
                        </button>
                        <button
                            type="button"
                            onclick={() => window.print()}
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1 text-[11.5px] font-medium text-[#374151] hover:bg-[#f3f4f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                        >
                            <Printer class="h-3 w-3 text-[#714B67]" />
                            <span>Padrón Oficial PDF</span>
                        </button>
                    </div>
                </div>
            </div>
        {:else if viewMode === 'kanban'}
            <div
                class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            >
                {#each paginatedEnrollments as item (item.id)}
                    {@const official = isEnrollmentOfficial(item)}
                    <div
                        class="flex flex-col justify-between rounded-[6px] border border-[#dde1ea] border-l-[3px] {official
                            ? 'border-l-[#00A09D]'
                            : 'border-l-amber-500'} bg-white p-3.5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
                    >
                        <div class="flex items-start gap-2.5">
                            {#if item.student.photo_url && !failedPhotoIds.has(item.student.id)}
                                <img
                                    src={item.student.photo_url}
                                    alt={item.student.full_name}
                                    onerror={() =>
                                        failedPhotoIds.add(item.student.id)}
                                    class="h-9 w-9 shrink-0 rounded-full object-cover"
                                />
                            {:else}
                                <span
                                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold {getAvatarPalette(
                                        item,
                                    )}"
                                >
                                    {getInitials(item.student)}
                                </span>
                            {/if}
                            <div class="min-w-0 flex-1">
                                <Link
                                    href={institutionalRoutes.students.show({
                                        student: item.student.id,
                                    })}
                                    class="block truncate text-xs font-bold text-[#111827] hover:text-[#714B67] dark:text-white"
                                >
                                    {item.student.last_name},
                                    {item.student.first_name}
                                </Link>
                                <p
                                    class="font-mono text-[10.5px] text-[#714B67]"
                                >
                                    {formatExpedienteCode(item)}
                                </p>
                                <p class="text-[11px] text-[#6b7280]">
                                    DNI: {item.student.document_number ??
                                        'Pendiente'}
                                </p>
                            </div>
                        </div>

                        <div
                            class="mt-3 flex items-center justify-between border-t border-[#eef0f5] pt-2 text-[11px] dark:border-neutral-800"
                        >
                            <span class="truncate text-[#374151]">
                                {item.classroom
                                    ? `${item.classroom.grade} "${item.classroom.section}"`
                                    : 'Sin aula'}
                            </span>
                            <span
                                class="rounded-full px-2 py-0.5 text-[10px] font-semibold {official
                                    ? 'bg-[#d1f5f0] text-[#0f766e]'
                                    : 'bg-[#fef3c7] text-[#92400e]'}"
                            >
                                {official ? 'Oficial' : 'Revisión'}
                            </span>
                        </div>
                    </div>
                {/each}
            </div>
        {:else if viewMode === 'stats'}
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                {#each levels as lvl (lvl.id)}
                    {@const lvlStats = effectiveStats.by_level[
                        String(lvl.id)
                    ] ?? { enrolled: 0, capacity: 0 }}
                    {@const pct =
                        lvlStats.capacity > 0
                            ? Math.round(
                                  (lvlStats.enrolled / lvlStats.capacity) * 100,
                              )
                            : 0}
                    <div
                        class="rounded-[6px] border border-[#dde1ea] bg-white p-4 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
                    >
                        <h3
                            class="text-sm font-bold text-[#111827] dark:text-white"
                        >
                            {formatDisplayCase(lvl.name)}
                        </h3>
                        <div class="mt-2 flex items-baseline gap-1.5">
                            <span
                                class="text-2xl font-bold text-[#111827] tabular-nums dark:text-white"
                            >
                                {lvlStats.enrolled}
                            </span>
                            <span class="text-xs text-[#6b7280] tabular-nums">
                                / {lvlStats.capacity} vacantes
                            </span>
                        </div>
                        <div
                            class="mt-2 h-2 w-full overflow-hidden rounded-full bg-[#eceef5] dark:bg-neutral-800"
                        >
                            <div
                                class="h-full rounded-full bg-[#714B67]"
                                style="width: {Math.min(100, pct)}%"
                            ></div>
                        </div>
                        <p class="mt-1.5 text-[11px] text-[#6b7280]">
                            Ocupación: {pct}% · Libres:
                            {Math.max(0, lvlStats.capacity - lvlStats.enrolled)}
                        </p>
                    </div>
                {/each}
            </div>
        {:else}
            <!-- Cronograma / Fechas de Matrícula -->
            <div
                class="rounded-[6px] border border-[#dde1ea] bg-white p-4 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
            >
                <h3 class="mb-3 text-sm font-bold text-[#111827] dark:text-white">
                    Últimos Expedientes Registrados ({selectedYearName})
                </h3>
                <div class="divide-y divide-[#eef0f5] dark:divide-neutral-800">
                    {#each filteredEnrollments.slice(0, 15) as item (item.id)}
                        <div
                            class="flex items-center justify-between gap-3 py-2.5 text-xs"
                        >
                            <div>
                                <p
                                    class="font-semibold text-[#111827] dark:text-white"
                                >
                                    {item.student.last_name},
                                    {item.student.first_name}
                                </p>
                                <p class="text-[11px] text-[#6b7280]">
                                    {formatExpedienteCode(item)} ·
                                    {item.classroom
                                        ? `${item.classroom.grade} "${item.classroom.section}"`
                                        : 'Sin aula'}
                                </p>
                            </div>
                            <span
                                class="font-mono text-[11px] text-[#4b5563] dark:text-neutral-300"
                            >
                                {String(item.enrolled_at ?? '').slice(0, 10)}
                            </span>
                        </div>
                    {:else}
                        <p class="py-8 text-center text-xs text-[#6b7280]">
                            Sin matrículas registradas para este año escolar.
                        </p>
                    {/each}
                </div>
            </div>
        {/if}
    </div>
</div>
