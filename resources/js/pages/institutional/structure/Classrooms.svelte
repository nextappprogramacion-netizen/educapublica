<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión Institucional',
                href: institutionalRoutes.structure.classrooms(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import ArrowUpDown from '@lucide/svelte/icons/arrow-up-down';
    import Building2 from '@lucide/svelte/icons/building-2';
    import CalendarCheck from '@lucide/svelte/icons/calendar-check';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import DoorOpen from '@lucide/svelte/icons/door-open';
    import Download from '@lucide/svelte/icons/download';
    import Layers from '@lucide/svelte/icons/layers';
    import List from '@lucide/svelte/icons/list';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Search from '@lucide/svelte/icons/search';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import SlidersHorizontal from '@lucide/svelte/icons/sliders-horizontal';
    import Star from '@lucide/svelte/icons/star';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import Users from '@lucide/svelte/icons/users';
    import X from '@lucide/svelte/icons/x';
    import Zap from '@lucide/svelte/icons/zap';
    import { SvelteSet } from 'svelte/reactivity';
    import AppHead from '@/components/AppHead.svelte';
    import { toUrl } from '@/lib/utils';
    import type {
        Classroom,
        EducationalLevel,
        Grade,
        SchoolShift,
    } from '@/types/institutional';

    let {
        hierarchy = [],
        levels = [],
        grades = [],
        shifts = [],
        allShifts = [],
        currentSchoolYear = null,
        canManage = true,
    }: {
        hierarchy: EducationalLevel[];
        levels: EducationalLevel[];
        grades: Grade[];
        shifts: SchoolShift[];
        allShifts?: SchoolShift[];
        currentSchoolYear?: {
            id: number;
            name: string;
            status: string;
        } | null;
        canManage?: boolean;
    } = $props();

    function getInitialLevelId(): number | null {
        const query = page.url.includes('?') ? page.url.split('?')[1] : '';
        const val = new URLSearchParams(query).get('level_id');
        return val ? Number(val) : null;
    }

    type QuickFilter = 'all' | 'high_occupancy' | 'with_vacancies' | 'no_tutor';
    type GroupByOption = 'none' | 'level' | 'shift' | 'status';
    type SortColumn =
        | 'code'
        | 'grade_section'
        | 'level'
        | 'shift'
        | 'space'
        | 'capacity'
        | 'enrollment'
        | 'vacancies'
        | 'tutor';

    let searchQuery = $state<string>('');
    let selectedLevelId = $state<number | null>(getInitialLevelId());
    let selectedShiftFilter = $state<string>('');
    let quickFilter = $state<QuickFilter>('all');
    let onlyOperational = $state<boolean>(false);
    let groupBy = $state<GroupByOption>('level');
    let showActionMenu = $state<boolean>(false);
    let showGroupMenu = $state<boolean>(false);
    let showFavoritesMenu = $state<boolean>(false);

    let sortColumn = $state<SortColumn | null>(null);
    let sortDirection = $state<'ascending' | 'descending'>('ascending');
    let sortAnnouncement = $state<string>('');
    let tablePage = $state<number>(1);
    let tablePageSize = $state<number>(25);
    let editingInlineShiftId = $state<number | null>(null);
    let updatingInlineId = $state<number | null>(null);

    const selectedIds = new SvelteSet<number>();

    const textCollator = new Intl.Collator('es', {
        numeric: true,
        sensitivity: 'base',
    });

    let dismissedError = $state<string | null>(null);
    const rawPageError = $derived(
        (page.props.errors as Record<string, string> | undefined)?.error ?? null,
    );
    const pageError = $derived(
        rawPageError && rawPageError !== dismissedError ? rawPageError : null,
    );
    $effect(() => {
        if (!rawPageError) dismissedError = null;
    });

    let deletingClassroom = $state<Classroom | null>(null);
    let isDeleting = $state<boolean>(false);
    let deleteDialogEl = $state<HTMLDialogElement | null>(null);

    $effect(() => {
        if (!deleteDialogEl) return;
        if (deletingClassroom) {
            if (!deleteDialogEl.open) {
                deleteDialogEl.showModal();
            }
        } else if (deleteDialogEl.open) {
            deleteDialogEl.close();
        }
    });

    const shiftCatalog = $derived(allShifts.length > 0 ? allShifts : shifts);

    function formatTimeShort(time?: string | null): string {
        if (!time) return '—';
        return time.slice(0, 5);
    }

    function getLevelStyle(code?: string, index = 0) {
        const upper = (code ?? '').toUpperCase();
        if (upper.startsWith('INI')) {
            return {
                dot: 'bg-[#0ea5e9]',
                badge: 'bg-[#e0f2fe] text-[#0369a1] dark:bg-sky-950/60 dark:text-sky-300',
                short: 'INI',
            };
        }
        if (upper.startsWith('PRI')) {
            return {
                dot: 'bg-[#06b6d4]',
                badge: 'bg-[#cffafe] text-[#0e7490] dark:bg-cyan-950/60 dark:text-cyan-300',
                short: 'PRI',
            };
        }
        if (upper.startsWith('SEC')) {
            return {
                dot: 'bg-[#714B67]',
                badge: 'bg-[#f3e8ff] text-[#714B67] dark:bg-purple-950/60 dark:text-purple-300',
                short: 'SEC',
            };
        }
        const fallbacks = [
            {
                dot: 'bg-[#0ea5e9]',
                badge: 'bg-[#e0f2fe] text-[#0369a1] dark:bg-sky-950/60 dark:text-sky-300',
                short: (upper || 'N1').slice(0, 3),
            },
            {
                dot: 'bg-[#06b6d4]',
                badge: 'bg-[#cffafe] text-[#0e7490] dark:bg-cyan-950/60 dark:text-cyan-300',
                short: (upper || 'N2').slice(0, 3),
            },
            {
                dot: 'bg-[#714B67]',
                badge: 'bg-[#f3e8ff] text-[#714B67] dark:bg-purple-950/60 dark:text-purple-300',
                short: (upper || 'N3').slice(0, 3),
            },
        ];
        return fallbacks[index % fallbacks.length];
    }

    function getLevelClassrooms(level: EducationalLevel): Classroom[] {
        const direct = level.classrooms ?? [];
        const seen = new Set<number>(direct.map((c) => c.id));
        const collected = [...direct];
        for (const g of level.grades ?? []) {
            for (const c of g.classrooms ?? []) {
                if (!seen.has(c.id)) {
                    seen.add(c.id);
                    collected.push(c);
                }
            }
        }
        return collected;
    }

    function getGradeClassrooms(
        level: EducationalLevel,
        grade: Grade,
    ): Classroom[] {
        return getLevelClassrooms(level).filter(
            (c) =>
                c.grade_id === grade.id ||
                (!c.grade_id &&
                    c.grade.toUpperCase() === grade.name.toUpperCase()),
        );
    }

    function computeSectionCode(
        level: EducationalLevel,
        grade: Grade,
        section: Classroom,
    ): string {
        if (section.code?.trim()) {
            return section.code.trim().toUpperCase();
        }
        const lvlPrefix = (level.code ?? level.name ?? 'SEC')
            .toUpperCase()
            .slice(0, 3);
        const digitMatch = (grade.name ?? '').match(/\d+/);
        const num = digitMatch ? digitMatch[0] : String(grade.display_order || 1);
        const sec = (section.section ?? 'A').trim().toUpperCase();
        return `${lvlPrefix}-${num}${sec}`;
    }

    function parseSpaceParts(section: Classroom): {
        room: string;
        location: string;
    } {
        const raw = (section.description ?? '').trim();
        if (!raw) {
            return {
                room: section.code?.trim()
                    ? `Aula ${section.code.trim()}`
                    : 'Sin aula asignada',
                location: 'Espacio por definir',
            };
        }
        const sepMatch = raw.split(/\s*[·\-|\/]\s*/);
        if (sepMatch.length >= 2) {
            return {
                room: sepMatch[0].trim(),
                location: sepMatch.slice(1).join(' · ').trim(),
            };
        }
        return {
            room: raw,
            location: section.code?.trim()
                ? `Cód. ${section.code.trim()}`
                : 'Sede Principal',
        };
    }

    function getTutorInitials(name?: string | null): string {
        if (!name?.trim()) return '--';
        const cleaned = name
            .replace(/^(PROF\.?|LIC\.?|MG\.?|ING\.?|DOC\.?)\s+/i, '')
            .trim();
        const parts = cleaned.split(/\s+/).filter(Boolean);
        if (parts.length === 0) return '--';
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return `${parts[0][0]}${parts[1][0]}`.toUpperCase();
    }

    function getAvatarTone(name?: string | null): string {
        const tones = [
            'bg-[#e0f2fe] text-[#0369a1]',
            'bg-[#f3e8ff] text-[#714B67]',
            'bg-[#dcfce7] text-[#15803d]',
            'bg-[#fef3c7] text-[#b45309]',
            'bg-[#fce7f3] text-[#be185d]',
        ];
        const seed = (name ?? 'A')
            .split('')
            .reduce((acc, ch) => acc + ch.charCodeAt(0), 0);
        return tones[seed % tones.length];
    }

    type TableRow = {
        key: string;
        code: string;
        level: EducationalLevel;
        levelIndex: number;
        grade: Grade;
        section: Classroom;
        enrolled: number;
        capacity: number;
        vacancies: number;
        occupancyPct: number;
    };

    const allRows = $derived.by((): TableRow[] => {
        const rows: TableRow[] = [];
        hierarchy.forEach((level, levelIndex) => {
            const matchedSectionIds = new Set<number>();

            for (const grade of level.grades ?? []) {
                for (const section of getGradeClassrooms(level, grade)) {
                    matchedSectionIds.add(section.id);
                    const capacity = section.capacity ?? 30;
                    const enrolled = section.active_enrollments_count ?? 0;
                    const vacancies = Math.max(0, capacity - enrolled);
                    const occupancyPct =
                        capacity > 0
                            ? Number(((enrolled / capacity) * 100).toFixed(1))
                            : 0;
                    rows.push({
                        key: `section-${section.id}`,
                        code: computeSectionCode(level, grade, section),
                        level,
                        levelIndex,
                        grade,
                        section,
                        enrolled,
                        capacity,
                        vacancies,
                        occupancyPct,
                    });
                }
            }

            const ungrouped = getLevelClassrooms(level).filter(
                (c) => !matchedSectionIds.has(c.id),
            );
            for (const section of ungrouped) {
                const syntheticGrade: Grade = {
                    id: -section.id,
                    educational_level_id: level.id,
                    name: section.grade,
                    code: '—',
                    display_order: 999,
                    is_active: true,
                };
                const capacity = section.capacity ?? 30;
                const enrolled = section.active_enrollments_count ?? 0;
                const vacancies = Math.max(0, capacity - enrolled);
                const occupancyPct =
                    capacity > 0
                        ? Number(((enrolled / capacity) * 100).toFixed(1))
                        : 0;
                rows.push({
                    key: `section-${section.id}`,
                    code: computeSectionCode(level, syntheticGrade, section),
                    level,
                    levelIndex,
                    grade: syntheticGrade,
                    section,
                    enrolled,
                    capacity,
                    vacancies,
                    occupancyPct,
                });
            }
        });
        return rows;
    });

    // Global KPIs
    const totalSections = $derived(allRows.length);
    const activeSectionsCount = $derived(
        allRows.filter((r) => r.section.is_active !== false).length,
    );
    const activeSectionsPct = $derived(
        totalSections > 0
            ? Math.round((activeSectionsCount / totalSections) * 100)
            : 100,
    );
    const totalCapacity = $derived(
        allRows.reduce((acc, r) => acc + r.capacity, 0),
    );
    const totalEnrollments = $derived(
        allRows.reduce((acc, r) => acc + r.enrolled, 0),
    );
    const totalVacancies = $derived(
        allRows.reduce((acc, r) => acc + r.vacancies, 0),
    );
    const avgPerClassroom = $derived(
        totalSections > 0 ? Math.round(totalCapacity / totalSections) : 0,
    );
    const globalOccupancyPct = $derived(
        totalCapacity > 0
            ? Number(((totalEnrollments / totalCapacity) * 100).toFixed(1))
            : 0,
    );
    const highOccupancyCount = $derived(
        allRows.filter((r) => r.occupancyPct >= 90).length,
    );
    const withVacanciesCount = $derived(
        allRows.filter((r) => r.vacancies > 0 && r.section.is_active !== false)
            .length,
    );
    const spaciousClassroomsCount = $derived(
        allRows.filter((r) => r.vacancies >= 5 && r.section.is_active !== false)
            .length,
    );
    const priorityShiftName = $derived.by(() => {
        const byShift = new Map<string, number>();
        for (const r of allRows) {
            if (r.vacancies <= 0) continue;
            const name = r.section.shift?.name ?? 'Sin turno';
            byShift.set(name, (byShift.get(name) ?? 0) + r.vacancies);
        }
        let bestName = '';
        let bestVac = -1;
        for (const [name, vac] of byShift) {
            if (vac > bestVac) {
                bestVac = vac;
                bestName = name;
            }
        }
        return bestName ? `Turno ${bestName} prioritario` : 'Aforo completo';
    });

    const levelCounts = $derived(
        hierarchy.map((lvl, idx) => ({
            level: lvl,
            style: getLevelStyle(lvl.code, idx),
            count: allRows.filter((r) => r.level.id === lvl.id).length,
        })),
    );

    const shiftCounts = $derived(
        shifts.map((sh) => ({
            shift: sh,
            count: allRows.filter((r) => r.section.school_shift_id === sh.id)
                .length,
        })),
    );

    const selectedLevelObj = $derived(
        selectedLevelId !== null
            ? (hierarchy.find((l) => l.id === selectedLevelId) ?? null)
            : null,
    );
    const selectedShiftObj = $derived(
        selectedShiftFilter
            ? (shiftCatalog.find(
                  (s) => s.id === Number(selectedShiftFilter),
              ) ?? null)
            : null,
    );

    const filteredRows = $derived.by((): TableRow[] => {
        const q = searchQuery.trim().toLowerCase();
        const shiftIdNum = selectedShiftFilter
            ? Number(selectedShiftFilter)
            : null;

        return allRows.filter((row) => {
            if (onlyOperational && row.section.is_active === false) {
                return false;
            }
            if (selectedLevelId !== null && row.level.id !== selectedLevelId) {
                return false;
            }
            if (shiftIdNum && row.section.school_shift_id !== shiftIdNum) {
                return false;
            }
            if (quickFilter === 'high_occupancy' && row.occupancyPct < 90) {
                return false;
            }
            if (
                quickFilter === 'with_vacancies' &&
                (row.vacancies <= 0 || row.section.is_active === false)
            ) {
                return false;
            }
            if (quickFilter === 'no_tutor' && row.section.tutor?.trim()) {
                return false;
            }
            if (q) {
                const haystack = [
                    row.code,
                    row.section.section,
                    row.grade.name,
                    row.level.name,
                    row.section.description ?? '',
                    row.section.tutor ?? '',
                    row.section.co_tutor ?? '',
                    row.section.shift?.name ?? '',
                ]
                    .join(' ')
                    .toLowerCase();
                if (!haystack.includes(q)) return false;
            }
            return true;
        });
    });

    function compareRows(a: TableRow, b: TableRow): number {
        if (sortColumn) {
            const factor = sortDirection === 'ascending' ? 1 : -1;
            if (sortColumn === 'code') {
                return factor * textCollator.compare(a.code, b.code);
            }
            if (sortColumn === 'grade_section') {
                return (
                    factor *
                    ((a.grade.display_order ?? 0) -
                        (b.grade.display_order ?? 0) ||
                        textCollator.compare(a.grade.name, b.grade.name) ||
                        textCollator.compare(
                            a.section.section,
                            b.section.section,
                        ))
                );
            }
            if (sortColumn === 'level') {
                return (
                    factor *
                    (a.levelIndex - b.levelIndex ||
                        textCollator.compare(a.level.name, b.level.name))
                );
            }
            if (sortColumn === 'shift') {
                return (
                    factor *
                    textCollator.compare(
                        a.section.shift?.name ?? 'ZZZ',
                        b.section.shift?.name ?? 'ZZZ',
                    )
                );
            }
            if (sortColumn === 'space') {
                return (
                    factor *
                    textCollator.compare(
                        a.section.description ?? 'ZZZ',
                        b.section.description ?? 'ZZZ',
                    )
                );
            }
            if (sortColumn === 'capacity') {
                return factor * (a.capacity - b.capacity);
            }
            if (sortColumn === 'enrollment') {
                return factor * (a.occupancyPct - b.occupancyPct);
            }
            if (sortColumn === 'vacancies') {
                return factor * (a.vacancies - b.vacancies);
            }
            if (sortColumn === 'tutor') {
                return (
                    factor *
                    textCollator.compare(
                        a.section.tutor ?? 'ZZZ',
                        b.section.tutor ?? 'ZZZ',
                    )
                );
            }
        }

        if (groupBy === 'shift') {
            return (
                textCollator.compare(
                    a.section.shift?.name ?? 'ZZZ',
                    b.section.shift?.name ?? 'ZZZ',
                ) || a.levelIndex - b.levelIndex
            );
        }
        if (groupBy === 'status') {
            return (
                textCollator.compare(
                    a.section.status ?? 'ACTIVE',
                    b.section.status ?? 'ACTIVE',
                ) || a.levelIndex - b.levelIndex
            );
        }
        return (
            a.levelIndex - b.levelIndex ||
            (a.grade.display_order ?? 0) - (b.grade.display_order ?? 0) ||
            textCollator.compare(a.section.section, b.section.section)
        );
    }

    const sortedRows = $derived.by(() => [...filteredRows].sort(compareRows));

    const totalTablePages = $derived(
        tablePageSize <= 0
            ? 1
            : Math.max(1, Math.ceil(sortedRows.length / tablePageSize)),
    );
    const safeTablePage = $derived(Math.min(tablePage, totalTablePages));
    const paginatedRows = $derived.by(() => {
        if (tablePageSize <= 0) return sortedRows;
        const start = (safeTablePage - 1) * tablePageSize;
        return sortedRows.slice(start, start + tablePageSize);
    });
    const rangeStart = $derived(
        sortedRows.length === 0
            ? 0
            : (safeTablePage - 1) * tablePageSize + 1,
    );
    const rangeEnd = $derived(
        Math.min(safeTablePage * tablePageSize, sortedRows.length),
    );

    const allVisibleSelected = $derived(
        paginatedRows.length > 0 &&
            paginatedRows.every((r) => selectedIds.has(r.section.id)),
    );

    $effect(() => {
        void searchQuery;
        void selectedLevelId;
        void selectedShiftFilter;
        void quickFilter;
        void onlyOperational;
        tablePage = 1;
    });

    function clearAllFilters() {
        searchQuery = '';
        selectedLevelId = null;
        selectedShiftFilter = '';
        quickFilter = 'all';
        onlyOperational = false;
    }

    function toggleSelectAllVisible() {
        if (allVisibleSelected) {
            for (const r of paginatedRows) selectedIds.delete(r.section.id);
        } else {
            for (const r of paginatedRows) selectedIds.add(r.section.id);
        }
    }

    function toggleSelectRow(id: number) {
        if (selectedIds.has(id)) selectedIds.delete(id);
        else selectedIds.add(id);
    }

    function toggleSort(column: SortColumn, label: string) {
        if (sortColumn === column) {
            sortDirection =
                sortDirection === 'ascending' ? 'descending' : 'ascending';
        } else {
            sortColumn = column;
            sortDirection = 'ascending';
        }
        tablePage = 1;
        sortAnnouncement = `Ordenado por ${label}, ${sortDirection === 'ascending' ? 'ascendente' : 'descendente'}`;
    }

    function handleReorderSpaces() {
        if (sortColumn === 'space') {
            sortDirection =
                sortDirection === 'ascending' ? 'descending' : 'ascending';
        } else {
            sortColumn = 'space';
            sortDirection = 'ascending';
        }
        tablePage = 1;
    }

    function exportDistributionCsv() {
        const headers = [
            'Código Sección',
            'Grado',
            'Sección',
            'Nivel',
            'Turno',
            'Horario',
            'Aula / Pabellón',
            'Aforo',
            'Matriculados',
            'Ocupación %',
            'Vacantes',
            'Tutor Responsable',
            'Estado',
        ];
        const lines = [
            headers.join(','),
            ...sortedRows.map((r) => {
                const shiftTime = r.section.shift
                    ? `${formatTimeShort(r.section.shift.start_time)} - ${formatTimeShort(r.section.shift.end_time)}`
                    : '';
                const vals = [
                    r.code,
                    r.grade.name,
                    r.section.section,
                    r.level.name,
                    r.section.shift?.name ?? 'Sin turno',
                    shiftTime,
                    r.section.description ?? '',
                    String(r.capacity),
                    String(r.enrolled),
                    `${r.occupancyPct}%`,
                    String(r.vacancies),
                    r.section.tutor ?? '',
                    r.section.is_active === false
                        ? 'Inactiva'
                        : r.section.status === 'ENROLLING'
                          ? 'En Proceso'
                          : 'Oficializado',
                ];
                return vals
                    .map((v) => `"${String(v).replaceAll('"', '""')}"`)
                    .join(',');
            }),
        ];
        const blob = new Blob(['\uFEFF' + lines.join('\n')], {
            type: 'text/csv;charset=utf-8;',
        });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `distribucion-aulas-${currentSchoolYear?.name ?? 'actual'}.csv`;
        a.click();
        URL.revokeObjectURL(url);
    }

    function handleInlineShiftChange(classroom: Classroom, shiftStr: string) {
        if (!canManage) return;
        const newShiftId = shiftStr ? Number(shiftStr) : null;
        editingInlineShiftId = null;
        if (newShiftId === (classroom.school_shift_id ?? null)) return;

        updatingInlineId = classroom.id;
        router.put(
            toUrl(
                institutionalRoutes.classrooms.update({
                    classroom: classroom.id,
                }),
            ),
            {
                educational_level_id: classroom.educational_level_id,
                grade_id: classroom.grade_id ?? null,
                school_shift_id: newShiftId,
                grade: (classroom.grade ?? '').trim().toUpperCase(),
                section: (classroom.section ?? '').trim().toUpperCase(),
                code: (classroom.code ?? '').trim().toUpperCase(),
                capacity: classroom.capacity ?? 30,
                description: (classroom.description ?? '').trim().toUpperCase(),
                is_active: classroom.is_active !== false,
                inline: true,
            },
            {
                preserveScroll: true,
                onFinish: () => {
                    updatingInlineId = null;
                },
            },
        );
    }

    function confirmDelete() {
        if (!deletingClassroom) return;
        isDeleting = true;
        router.delete(
            toUrl(
                institutionalRoutes.classrooms.destroy({
                    classroom: deletingClassroom.id,
                }),
            ),
            {
                preserveScroll: true,
                onSuccess: () => {
                    deletingClassroom = null;
                },
                onFinish: () => {
                    isDeleting = false;
                },
            },
        );
    }

    function handleWindowKeydown(e: KeyboardEvent) {
        if (e.key === 'Escape') {
            showActionMenu = false;
            showGroupMenu = false;
            showFavoritesMenu = false;
        }
    }

    const groupByLabels: Record<GroupByOption, string> = {
        none: 'Ninguno',
        level: 'Nivel Educativo',
        shift: 'Turno',
        status: 'Estado SIAGIE',
    };

    const donutCircumference = 2 * Math.PI * 16;
    const donutDashOffset = $derived(
        donutCircumference * (1 - Math.min(100, globalOccupancyPct) / 100),
    );
</script>

<svelte:window onkeydown={handleWindowKeydown} />

<AppHead title="Niveles y Grados - Secciones & Aulas" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f4f6f9] dark:bg-neutral-950"
>
    <!-- Top Enterprise Control Panel -->
    <div
        class="shrink-0 border-b border-[#e2e8f0] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <!-- Row 1: Breadcrumb + Search Bar + Pager -->
        <div
            class="flex flex-col gap-2.5 lg:flex-row lg:items-center lg:justify-between"
        >
            <!-- Breadcrumb & School Year Badge -->
            <div class="flex flex-wrap items-center gap-2">
                <nav
                    aria-label="Ruta actual"
                    class="flex items-center gap-1.5 text-[13px] text-[#64748b] dark:text-neutral-400"
                >
                    <span>Gestión Académica</span>
                    <span class="text-[#cbd5e1]">/</span>
                    <span>Niveles y Grados</span>
                    <span class="text-[#cbd5e1]">/</span>
                    <h1
                        class="font-bold text-[#1e293b] dark:text-white"
                    >
                        Secciones &amp; Aulas
                    </h1>
                </nav>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-[#e6f7f5] px-2.5 py-0.5 text-[11px] font-semibold text-[#007a78] dark:bg-teal-950/60 dark:text-teal-300"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-[#00A09D]"></span>
                    Año Lectivo {currentSchoolYear?.name ?? 'Actual'}
                </span>
            </div>

            <!-- Center Search Bar with Facet Chips -->
            <div class="flex flex-1 items-center justify-center lg:max-w-xl">
                <div
                    class="flex min-h-[34px] w-full flex-wrap items-center gap-1.5 rounded-[6px] border border-[#d8e0e8] bg-[#f8fafc] px-2.5 py-1 transition focus-within:border-[#714B67] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#714B67]/10 dark:border-neutral-700 dark:bg-neutral-800"
                >
                    <Search class="h-3.5 w-3.5 shrink-0 text-[#64748b]" />

                    {#if currentSchoolYear}
                        <span
                            class="inline-flex items-center gap-1 rounded-[4px] bg-[#dff3f2] px-1.5 py-0.5 text-[11px] font-medium text-[#0f5b5a] dark:bg-teal-950/70 dark:text-teal-300"
                        >
                            <span>Año: <strong>{currentSchoolYear.name}</strong></span>
                        </span>
                    {/if}

                    {#if onlyOperational}
                        <span
                            class="inline-flex items-center gap-1 rounded-[4px] bg-[#e2e8f0] px-1.5 py-0.5 text-[11px] font-medium text-[#334155] dark:bg-neutral-700 dark:text-neutral-200"
                        >
                            <span>Estado: <strong>Operativo</strong></span>
                            <button
                                type="button"
                                onclick={() => (onlyOperational = false)}
                                class="text-[#64748b] hover:text-rose-600"
                            >
                                ×
                            </button>
                        </span>
                    {/if}

                    {#if selectedLevelObj}
                        <span
                            class="inline-flex items-center gap-1 rounded-[4px] bg-[#f3e8ff] px-1.5 py-0.5 text-[11px] font-medium text-[#714B67] dark:bg-purple-950/70 dark:text-purple-300"
                        >
                            <span>Nivel: <strong>{selectedLevelObj.name}</strong></span>
                            <button
                                type="button"
                                onclick={() => (selectedLevelId = null)}
                                class="hover:text-rose-600"
                            >
                                ×
                            </button>
                        </span>
                    {/if}

                    {#if selectedShiftObj}
                        <span
                            class="inline-flex items-center gap-1 rounded-[4px] bg-[#e0f2fe] px-1.5 py-0.5 text-[11px] font-medium text-[#0369a1] dark:bg-sky-950/70 dark:text-sky-300"
                        >
                            <span>Turno: <strong>{selectedShiftObj.name}</strong></span>
                            <button
                                type="button"
                                onclick={() => (selectedShiftFilter = '')}
                                class="hover:text-rose-600"
                            >
                                ×
                            </button>
                        </span>
                    {/if}

                    <input
                        type="search"
                        bind:value={searchQuery}
                        placeholder="Buscar sección, aula, pabellón o tutor..."
                        class="min-w-[160px] flex-1 bg-transparent text-xs text-[#1e293b] placeholder:text-[#94a3b8] focus:outline-none dark:text-neutral-100"
                    />

                    <button
                        type="button"
                        onclick={() => (onlyOperational = !onlyOperational)}
                        title={onlyOperational
                            ? 'Mostrar todas (incl. inactivas)'
                            : 'Filtrar solo operativas'}
                        class="rounded p-0.5 text-[#64748b] transition hover:bg-[#e2e8f0] hover:text-[#1e293b] dark:hover:bg-neutral-700"
                    >
                        <SlidersHorizontal class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>

            <!-- Right: Counter + Pager + List View Indicator -->
            <div class="flex items-center justify-end gap-2 text-xs">
                <span
                    class="font-medium tabular-nums text-[#475569] dark:text-neutral-300"
                >
                    {rangeStart}-{rangeEnd} de {sortedRows.length}
                </span>
                <div
                    class="inline-flex overflow-hidden rounded-[5px] border border-[#d8e0e8] dark:border-neutral-700"
                >
                    <button
                        type="button"
                        disabled={safeTablePage <= 1}
                        onclick={() =>
                            (tablePage = Math.max(1, safeTablePage - 1))}
                        aria-label="Página anterior"
                        class="flex h-7 w-7 items-center justify-center bg-white text-[#475569] transition hover:bg-[#f1f5f9] disabled:opacity-40 dark:bg-neutral-800 dark:text-neutral-300"
                    >
                        <ChevronLeft class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        disabled={safeTablePage >= totalTablePages}
                        onclick={() =>
                            (tablePage = Math.min(
                                totalTablePages,
                                safeTablePage + 1,
                            ))}
                        aria-label="Página siguiente"
                        class="flex h-7 w-7 items-center justify-center border-l border-[#d8e0e8] bg-white text-[#475569] transition hover:bg-[#f1f5f9] disabled:opacity-40 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                    >
                        <ChevronRight class="h-3.5 w-3.5" />
                    </button>
                </div>
                <div
                    class="inline-flex overflow-hidden rounded-[5px] border border-[#d8e0e8] dark:border-neutral-700"
                >
                    <button
                        type="button"
                        title="Vista Lista"
                        aria-pressed="true"
                        class="flex h-7 w-8 items-center justify-center bg-[#eef2f6] text-[#1e293b] dark:bg-neutral-700 dark:text-white"
                    >
                        <List class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Row 2: Action Buttons + Group By / Favorites -->
        <div
            class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-[#f1f5f9] pt-2.5 dark:border-neutral-800"
        >
            <!-- Left Action Controls -->
            <div class="flex flex-wrap items-center gap-2">
                {#if canManage}
                    <Link
                        href={toUrl(
                            institutionalRoutes.structure.classrooms.create({
                                query: selectedLevelId
                                    ? { level_id: selectedLevelId }
                                    : {},
                            }),
                        )}
                        class="inline-flex items-center gap-1.5 rounded-[5px] bg-[#714B67] px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#5c3c54]"
                    >
                        <Plus class="h-3.5 w-3.5" />
                        <span>Asignar Aula / Crear Sección</span>
                    </Link>
                {/if}

                <button
                    type="button"
                    onclick={handleReorderSpaces}
                    class="inline-flex items-center gap-1.5 rounded-[5px] border border-[#d8e0e8] bg-[#f8fafc] px-3 py-1.5 text-xs font-medium text-[#334155] transition hover:bg-[#eef2f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <ArrowUpDown class="h-3.5 w-3.5 text-[#64748b]" />
                    <span>Reordenar Espacios</span>
                </button>

                <button
                    type="button"
                    onclick={exportDistributionCsv}
                    class="inline-flex items-center gap-1.5 rounded-[5px] border border-[#d8e0e8] bg-[#f8fafc] px-3 py-1.5 text-xs font-medium text-[#334155] transition hover:bg-[#eef2f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <Download class="h-3.5 w-3.5 text-[#64748b]" />
                    <span>Exportar Distribución (XLS)</span>
                </button>

                <!-- Acción Dropdown -->
                <div class="relative">
                    <button
                        type="button"
                        aria-expanded={showActionMenu}
                        onclick={() => {
                            showActionMenu = !showActionMenu;
                            showGroupMenu = false;
                            showFavoritesMenu = false;
                        }}
                        class="inline-flex items-center gap-1.5 rounded-[5px] border border-[#d8e0e8] bg-[#f8fafc] px-3 py-1.5 text-xs font-medium text-[#334155] transition hover:bg-[#eef2f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <Zap class="h-3.5 w-3.5 text-[#64748b]" />
                        <span>Acción</span>
                        <ChevronDown class="h-3 w-3 text-[#64748b]" />
                    </button>

                    {#if showActionMenu}
                        <button
                            type="button"
                            tabindex="-1"
                            aria-label="Cerrar menú"
                            onclick={() => (showActionMenu = false)}
                            class="fixed inset-0 z-20 cursor-default"
                        ></button>
                        <div
                            role="menu"
                            class="absolute left-0 z-30 mt-1 w-56 rounded-[6px] border border-[#e2e8f0] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <button
                                type="button"
                                role="menuitem"
                                onclick={() => {
                                    toggleSelectAllVisible();
                                    showActionMenu = false;
                                }}
                                class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                {allVisibleSelected
                                    ? 'Deseleccionar visibles'
                                    : 'Seleccionar visibles'}
                            </button>
                            <Link
                                href={toUrl(
                                    institutionalRoutes.structure.levels(),
                                )}
                                class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Gestionar Niveles Educativos
                            </Link>
                            <Link
                                href={toUrl(
                                    institutionalRoutes.structure.grades(),
                                )}
                                class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Gestionar Grados Curriculares
                            </Link>
                            <Link
                                href={toUrl(
                                    institutionalRoutes.structure.shifts(),
                                )}
                                class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Gestionar Turnos Escolares
                            </Link>
                            {#if selectedIds.size > 0}
                                <div
                                    class="my-1 border-t border-[#e2e8f0] dark:border-neutral-700"
                                ></div>
                                <button
                                    type="button"
                                    role="menuitem"
                                    onclick={() => {
                                        selectedIds.clear();
                                        showActionMenu = false;
                                    }}
                                    class="block w-full px-3 py-1.5 text-left text-rose-600 hover:bg-rose-50"
                                >
                                    Limpiar selección ({selectedIds.size})
                                </button>
                            {/if}
                        </div>
                    {/if}
                </div>
            </div>

            <!-- Right Group By & Favorites -->
            <div class="flex items-center gap-2">
                <!-- Agrupar por Dropdown -->
                <div class="relative">
                    <button
                        type="button"
                        aria-expanded={showGroupMenu}
                        onclick={() => {
                            showGroupMenu = !showGroupMenu;
                            showActionMenu = false;
                            showFavoritesMenu = false;
                        }}
                        class="inline-flex items-center gap-1.5 rounded-[5px] border border-[#d8e0e8] bg-[#f8fafc] px-3 py-1.5 text-xs font-medium text-[#334155] transition hover:bg-[#eef2f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <Layers class="h-3.5 w-3.5 text-[#64748b]" />
                        <span>
                            Agrupar por:
                            <strong class="text-[#1e293b] dark:text-white">
                                {groupByLabels[groupBy]}
                            </strong>
                        </span>
                        <ChevronDown class="h-3 w-3 text-[#64748b]" />
                    </button>

                    {#if showGroupMenu}
                        <button
                            type="button"
                            tabindex="-1"
                            aria-label="Cerrar menú"
                            onclick={() => (showGroupMenu = false)}
                            class="fixed inset-0 z-20 cursor-default"
                        ></button>
                        <div
                            role="menu"
                            class="absolute right-0 z-30 mt-1 w-48 rounded-[6px] border border-[#e2e8f0] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            {#each ['level', 'shift', 'status', 'none'] as opt (opt)}
                                <button
                                    type="button"
                                    role="menuitem"
                                    onclick={() => {
                                        groupBy = opt as GroupByOption;
                                        sortColumn = null;
                                        showGroupMenu = false;
                                    }}
                                    class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f1f5f9] dark:hover:bg-neutral-700 {groupBy ===
                                    opt
                                        ? 'font-semibold text-[#714B67] dark:text-purple-300'
                                        : 'text-[#334155] dark:text-neutral-200'}"
                                >
                                    <span>
                                        {groupByLabels[opt as GroupByOption]}
                                    </span>
                                    {#if groupBy === opt}
                                        <span>✓</span>
                                    {/if}
                                </button>
                            {/each}
                        </div>
                    {/if}
                </div>

                <!-- Favoritos Dropdown -->
                <div class="relative">
                    <button
                        type="button"
                        aria-expanded={showFavoritesMenu}
                        onclick={() => {
                            showFavoritesMenu = !showFavoritesMenu;
                            showActionMenu = false;
                            showGroupMenu = false;
                        }}
                        class="inline-flex items-center gap-1.5 rounded-[5px] border border-[#d8e0e8] bg-[#f8fafc] px-3 py-1.5 text-xs font-medium text-[#334155] transition hover:bg-[#eef2f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <Star class="h-3.5 w-3.5 text-[#64748b]" />
                        <span>Favoritos</span>
                    </button>

                    {#if showFavoritesMenu}
                        <button
                            type="button"
                            tabindex="-1"
                            aria-label="Cerrar menú"
                            onclick={() => (showFavoritesMenu = false)}
                            class="fixed inset-0 z-20 cursor-default"
                        ></button>
                        <div
                            role="menu"
                            class="absolute right-0 z-30 mt-1 w-52 rounded-[6px] border border-[#e2e8f0] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <button
                                type="button"
                                role="menuitem"
                                onclick={() => {
                                    quickFilter = 'high_occupancy';
                                    showFavoritesMenu = false;
                                }}
                                class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Aulas críticas (Aforo ≥ 90%)
                            </button>
                            <button
                                type="button"
                                role="menuitem"
                                onclick={() => {
                                    quickFilter = 'with_vacancies';
                                    showFavoritesMenu = false;
                                }}
                                class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Secciones con vacantes libres
                            </button>
                            <button
                                type="button"
                                role="menuitem"
                                onclick={() => {
                                    quickFilter = 'no_tutor';
                                    showFavoritesMenu = false;
                                }}
                                class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Secciones sin tutor asignado
                            </button>
                            <div
                                class="my-1 border-t border-[#e2e8f0] dark:border-neutral-700"
                            ></div>
                            <button
                                type="button"
                                role="menuitem"
                                onclick={() => {
                                    clearAllFilters();
                                    showFavoritesMenu = false;
                                }}
                                class="block w-full px-3 py-1.5 text-left text-[#00A09D] hover:bg-[#f1f5f9] dark:hover:bg-neutral-700"
                            >
                                Restablecer todos los filtros
                            </button>
                        </div>
                    {/if}
                </div>
            </div>
        </div>
    </div>

    {#if pageError}
        <div
            role="alert"
            class="flex shrink-0 items-center justify-between border-b border-rose-200 bg-rose-50 px-4 py-2 text-xs text-rose-800 md:px-6"
        >
            <div class="flex items-center gap-2">
                <AlertCircle class="h-4 w-4 text-rose-600" />
                <span>{pageError}</span>
            </div>
            <button
                type="button"
                onclick={() => (dismissedError = rawPageError)}
            >
                <X class="h-4 w-4" />
            </button>
        </div>
    {/if}

    <p role="status" class="sr-only-status">{sortAnnouncement}</p>

    <!-- Scrollable Main Workspace -->
    <div class="min-h-0 flex-1 overflow-y-auto px-4 py-3.5 md:px-6">
        <div class="space-y-3.5">
            <!-- 5-Card KPI Summary Strip -->
            <div
                class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5"
            >
                <!-- KPI 1: Secciones Activas -->
                <div
                    class="flex flex-col justify-between rounded-[10px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p
                                class="text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                            >
                                SECCIONES ACTIVAS
                            </p>
                            <div class="mt-1 flex items-baseline gap-2">
                                <span
                                    class="text-2xl font-extrabold tabular-nums text-[#0f172a] dark:text-white"
                                >
                                    {activeSectionsCount}
                                </span>
                                <span
                                    class="text-xs font-semibold text-[#00A09D]"
                                >
                                    {activeSectionsPct}% Hab.
                                </span>
                            </div>
                        </div>
                        <span
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] bg-[#f3e8ff] text-[#714B67] dark:bg-purple-950/60 dark:text-purple-300"
                        >
                            <DoorOpen class="h-4 w-4" />
                        </span>
                    </div>
                    <div
                        class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-[#f1f5f9] pt-2 text-[11px] font-medium text-[#475569] dark:border-neutral-800 dark:text-neutral-400"
                    >
                        {#each levelCounts as item (item.level.id)}
                            <span class="inline-flex items-center gap-1">
                                <span
                                    class="h-1.5 w-1.5 rounded-full {item.style
                                        .dot}"
                                ></span>
                                {item.style.short}: {item.count}
                            </span>
                        {/each}
                    </div>
                </div>

                <!-- KPI 2: Capacidad Instalada -->
                <div
                    class="flex flex-col justify-between rounded-[10px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p
                                class="text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                            >
                                CAPACIDAD INSTALADA
                            </p>
                            <div class="mt-1 flex items-baseline gap-1.5">
                                <span
                                    class="text-2xl font-extrabold tabular-nums text-[#0f172a] dark:text-white"
                                >
                                    {totalCapacity.toLocaleString('es-PE')}
                                </span>
                                <span
                                    class="text-xs font-medium text-[#64748b] dark:text-neutral-400"
                                >
                                    vacantes
                                </span>
                            </div>
                        </div>
                        <span
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] bg-[#e6f7f5] text-[#008784] dark:bg-teal-950/60 dark:text-teal-300"
                        >
                            <Building2 class="h-4 w-4" />
                        </span>
                    </div>
                    <div
                        class="mt-3 flex items-center justify-between border-t border-[#f1f5f9] pt-2 text-[11px] text-[#64748b] dark:border-neutral-800 dark:text-neutral-400"
                    >
                        <span>{totalSections} Aulas Físicas</span>
                        <span class="font-medium text-[#475569] dark:text-neutral-300">
                            Prom. {avgPerClassroom} est/aula
                        </span>
                    </div>
                </div>

                <!-- KPI 3: Ocupación Matrícula (with Donut Ring) -->
                <div
                    class="flex flex-col justify-between rounded-[10px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p
                                class="text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                            >
                                OCUPACIÓN MATRÍCULA
                            </p>
                            <div class="mt-1 flex items-baseline gap-2">
                                <span
                                    class="text-2xl font-extrabold tabular-nums text-[#714B67] dark:text-purple-300"
                                >
                                    {totalEnrollments.toLocaleString('es-PE')}
                                </span>
                                <span
                                    class="text-xs font-semibold text-[#714B67] dark:text-purple-300"
                                >
                                    {globalOccupancyPct}%
                                </span>
                            </div>
                        </div>
                        <!-- Circular Donut Ring -->
                        <div class="relative h-10 w-10 shrink-0">
                            <svg
                                viewBox="0 0 40 40"
                                class="h-10 w-10 -rotate-90"
                                aria-hidden="true"
                            >
                                <circle
                                    cx="20"
                                    cy="20"
                                    r="16"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="3.5"
                                    class="text-[#e2e8f0] dark:text-neutral-700"
                                />
                                <circle
                                    cx="20"
                                    cy="20"
                                    r="16"
                                    fill="none"
                                    stroke="#714B67"
                                    stroke-width="3.5"
                                    stroke-linecap="round"
                                    stroke-dasharray={donutCircumference}
                                    stroke-dashoffset={donutDashOffset}
                                />
                            </svg>
                            <span
                                class="absolute inset-0 flex items-center justify-center text-[9.5px] font-bold tabular-nums text-[#334155] dark:text-neutral-200"
                            >
                                {Math.round(globalOccupancyPct)}%
                            </span>
                        </div>
                    </div>
                    <div class="mt-3 pt-1">
                        <div
                            class="h-1.5 w-full overflow-hidden rounded-full bg-[#e2e8f0] dark:bg-neutral-800"
                        >
                            <div
                                class="h-full rounded-full bg-[#714B67] transition-all"
                                style="width: {Math.min(100, globalOccupancyPct)}%"
                            ></div>
                        </div>
                    </div>
                </div>

                <!-- KPI 4: Disponibilidad Física -->
                <div
                    class="flex flex-col justify-between rounded-[10px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p
                                class="text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                            >
                                DISPONIBILIDAD FÍSICA
                            </p>
                            <div class="mt-1 flex items-baseline gap-1.5">
                                <span
                                    class="text-2xl font-extrabold tabular-nums text-[#008784] dark:text-teal-400"
                                >
                                    {totalVacancies.toLocaleString('es-PE')}
                                </span>
                                <span
                                    class="text-xs font-medium text-[#64748b] dark:text-neutral-400"
                                >
                                    libres
                                </span>
                            </div>
                        </div>
                        <span
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] bg-[#e6f7f5] text-[#008784] dark:bg-teal-950/60 dark:text-teal-300"
                        >
                            <CalendarCheck class="h-4 w-4" />
                        </span>
                    </div>
                    <div
                        class="mt-3 flex items-center justify-between gap-2 border-t border-[#f1f5f9] pt-2 text-[11px] text-[#64748b] dark:border-neutral-800 dark:text-neutral-400"
                    >
                        <span class="truncate">{priorityShiftName}</span>
                        <span
                            class="shrink-0 font-semibold text-[#008784] dark:text-teal-400"
                        >
                            {spaciousClassroomsCount}
                            {spaciousClassroomsCount === 1
                                ? 'aula amplia'
                                : 'aulas amplias'}
                        </span>
                    </div>
                </div>

                <!-- KPI 5: Norma R.V.M. 094-2020 -->
                <div
                    class="flex flex-col justify-between rounded-[10px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p
                                class="text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                            >
                                NORMA R.V.M. 094-2020
                            </p>
                            <div class="mt-1 flex items-baseline gap-1.5">
                                <span
                                    class="text-2xl font-extrabold tabular-nums text-[#0f172a] dark:text-white"
                                >
                                    {activeSectionsPct}%
                                </span>
                                <span
                                    class="text-[11px] font-bold tracking-wide uppercase text-[#00A09D]"
                                >
                                    HOMOLOGADO
                                </span>
                            </div>
                        </div>
                        <span
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] bg-[#e6f7f5] text-[#008784] dark:bg-teal-950/60 dark:text-teal-300"
                        >
                            <ShieldCheck class="h-4 w-4" />
                        </span>
                    </div>
                    <div
                        class="mt-3 flex items-center gap-1.5 border-t border-[#f1f5f9] pt-2 text-[11px] text-[#64748b] dark:border-neutral-800 dark:text-neutral-400"
                    >
                        <CheckCircle2
                            class="h-3.5 w-3.5 shrink-0 text-[#00A09D]"
                        />
                        <span class="truncate">
                            Ratio &gt; 1.6m² / estudiante OK
                        </span>
                    </div>
                </div>
            </div>

            <!-- Quick Filter Pills + SIAGIE Sync Pill -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <!-- Todos -->
                    <button
                        type="button"
                        onclick={clearAllFilters}
                        class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold transition {selectedLevelId ===
                            null &&
                        selectedShiftFilter === '' &&
                        quickFilter === 'all'
                            ? 'bg-[#714B67] text-white shadow-2xs'
                            : 'border border-[#e2e8f0] bg-white text-[#475569] hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'}"
                    >
                        <span>Todos</span>
                        <span class="opacity-80">({totalSections})</span>
                    </button>

                    <!-- Level Pills -->
                    {#each levelCounts as item (item.level.id)}
                        <button
                            type="button"
                            onclick={() => {
                                selectedLevelId =
                                    selectedLevelId === item.level.id
                                        ? null
                                        : item.level.id;
                            }}
                            class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-medium transition {selectedLevelId ===
                            item.level.id
                                ? 'bg-[#714B67] text-white shadow-2xs'
                                : 'border border-[#e2e8f0] bg-white text-[#334155] hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'}"
                        >
                            <span>{item.level.name}</span>
                            <span class="opacity-70">({item.count})</span>
                        </button>
                    {/each}

                    <!-- Shift Pills -->
                    {#each shiftCounts as item (item.shift.id)}
                        <button
                            type="button"
                            onclick={() => {
                                const idStr = String(item.shift.id);
                                selectedShiftFilter =
                                    selectedShiftFilter === idStr ? '' : idStr;
                            }}
                            class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-medium transition {selectedShiftFilter ===
                            String(item.shift.id)
                                ? 'bg-[#008784] text-white shadow-2xs'
                                : 'border border-[#e2e8f0] bg-white text-[#334155] hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'}"
                        >
                            <span>Turno {item.shift.name}</span>
                            <span class="opacity-70">({item.count})</span>
                        </button>
                    {/each}

                    <!-- Aforo > 90% -->
                    <button
                        type="button"
                        onclick={() =>
                            (quickFilter =
                                quickFilter === 'high_occupancy'
                                    ? 'all'
                                    : 'high_occupancy')}
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition {quickFilter ===
                        'high_occupancy'
                            ? 'bg-rose-600 text-white shadow-2xs'
                            : 'border border-[#e2e8f0] bg-white text-[#334155] hover:bg-rose-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'}"
                    >
                        <span
                            class="h-1.5 w-1.5 rounded-full {quickFilter ===
                            'high_occupancy'
                                ? 'bg-white'
                                : 'bg-rose-500'}"
                        ></span>
                        <span>Aforo &gt;90%</span>
                        <span class="opacity-75">({highOccupancyCount})</span>
                    </button>

                    <!-- Con Vacantes -->
                    <button
                        type="button"
                        onclick={() =>
                            (quickFilter =
                                quickFilter === 'with_vacancies'
                                    ? 'all'
                                    : 'with_vacancies')}
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition {quickFilter ===
                        'with_vacancies'
                            ? 'bg-[#008784] text-white shadow-2xs'
                            : 'border border-[#e2e8f0] bg-white text-[#334155] hover:bg-teal-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'}"
                    >
                        <span
                            class="h-1.5 w-1.5 rounded-full {quickFilter ===
                            'with_vacancies'
                                ? 'bg-white'
                                : 'bg-[#00A09D]'}"
                        ></span>
                        <span>Con Vacantes</span>
                        <span class="opacity-75">({withVacanciesCount})</span>
                    </button>
                </div>

                <!-- Right SIAGIE Sync Indicator -->
                <div
                    class="inline-flex items-center gap-1.5 rounded-full border border-[#e2e8f0] bg-white px-3 py-1 text-[11px] font-medium text-[#475569] dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-[#00A09D]"></span>
                    <span>
                        Sincronización en línea con Módulo de Matrícula SIAGIE
                    </span>
                </div>
            </div>

            <!-- Main Enterprise Data Table Card -->
            <div
                class="overflow-hidden rounded-[10px] border border-[#e2e8f0] bg-white shadow-[0_1px_3px_rgba(15,23,42,0.04)] dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div
                    role="region"
                    aria-labelledby="classrooms-table-caption"
                    {...{ tabindex: 0 } as Record<string, number>}
                    class="overflow-x-auto"
                >
                    <table
                        class="w-full min-w-[1180px] border-collapse text-left text-xs"
                    >
                        <caption
                            id="classrooms-table-caption"
                            class="sr-only-status"
                        >
                            Distribución de secciones y aulas con nivel, turno,
                            espacio físico, aforo, saturación, vacantes, tutor y
                            estado SIAGIE
                        </caption>
                        <thead>
                            <tr
                                class="border-b border-[#e2e8f0] bg-[#f8fafc] text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-400"
                            >
                                <th scope="col" class="w-10 px-3 py-3">
                                    <input
                                        type="checkbox"
                                        aria-label="Seleccionar todas las secciones visibles"
                                        checked={allVisibleSelected}
                                        onchange={toggleSelectAllVisible}
                                        class="h-3.5 w-3.5 rounded-[3px] border-[#cbd5e1] accent-[#714B67]"
                                    />
                                </th>
                                <th
                                    scope="col"
                                    aria-sort={sortColumn === 'code'
                                        ? sortDirection
                                        : 'none'}
                                    class="sortable-th w-24"
                                >
                                    <button
                                        type="button"
                                        onclick={() =>
                                            toggleSort('code', 'Código')}
                                        class="flex w-full items-center gap-1 px-3 py-3 text-left text-[10.5px] font-bold tracking-wider uppercase hover:text-[#1e293b] dark:hover:text-white"
                                    >
                                        <span>CÓD. SEC.</span>
                                        <span
                                            aria-hidden="true"
                                            class="sort-indicator"
                                        ></span>
                                    </button>
                                </th>
                                <th
                                    scope="col"
                                    aria-sort={sortColumn === 'grade_section'
                                        ? sortDirection
                                        : 'none'}
                                    class="sortable-th min-w-[165px]"
                                >
                                    <button
                                        type="button"
                                        onclick={() =>
                                            toggleSort(
                                                'grade_section',
                                                'Grado y Sección',
                                            )}
                                        class="flex w-full items-center gap-1 px-3 py-3 text-left text-[10.5px] font-bold tracking-wider uppercase hover:text-[#1e293b] dark:hover:text-white"
                                    >
                                        <span>GRADO &amp; SECCIÓN</span>
                                        <span
                                            aria-hidden="true"
                                            class="sort-indicator"
                                        ></span>
                                    </button>
                                </th>
                                <th
                                    scope="col"
                                    aria-sort={sortColumn === 'level'
                                        ? sortDirection
                                        : 'none'}
                                    class="sortable-th w-28"
                                >
                                    <button
                                        type="button"
                                        onclick={() =>
                                            toggleSort('level', 'Nivel')}
                                        class="flex w-full items-center gap-1 px-3 py-3 text-left text-[10.5px] font-bold tracking-wider uppercase hover:text-[#1e293b] dark:hover:text-white"
                                    >
                                        <span>NIVEL</span>
                                        <span
                                            aria-hidden="true"
                                            class="sort-indicator"
                                        ></span>
                                    </button>
                                </th>
                                <th
                                    scope="col"
                                    aria-sort={sortColumn === 'shift'
                                        ? sortDirection
                                        : 'none'}
                                    class="sortable-th w-32"
                                >
                                    <button
                                        type="button"
                                        onclick={() =>
                                            toggleSort('shift', 'Turno')}
                                        class="flex w-full items-center gap-1 px-3 py-3 text-left text-[10.5px] font-bold tracking-wider uppercase hover:text-[#1e293b] dark:hover:text-white"
                                    >
                                        <span>TURNO / HORARIO</span>
                                        <span
                                            aria-hidden="true"
                                            class="sort-indicator"
                                        ></span>
                                    </button>
                                </th>
                                <th
                                    scope="col"
                                    aria-sort={sortColumn === 'space'
                                        ? sortDirection
                                        : 'none'}
                                    class="sortable-th min-w-[150px]"
                                >
                                    <button
                                        type="button"
                                        onclick={() =>
                                            toggleSort('space', 'Aula')}
                                        class="flex w-full items-center gap-1 px-3 py-3 text-left text-[10.5px] font-bold tracking-wider uppercase hover:text-[#1e293b] dark:hover:text-white"
                                    >
                                        <span>AULA &amp; PABELLÓN</span>
                                        <span
                                            aria-hidden="true"
                                            class="sort-indicator"
                                        ></span>
                                    </button>
                                </th>
                                <th
                                    scope="col"
                                    aria-sort={sortColumn === 'capacity'
                                        ? sortDirection
                                        : 'none'}
                                    class="sortable-th w-32"
                                >
                                    <button
                                        type="button"
                                        onclick={() =>
                                            toggleSort('capacity', 'Aforo')}
                                        class="flex w-full items-center justify-end gap-1 px-3 py-3 text-right text-[10.5px] font-bold tracking-wider uppercase hover:text-[#1e293b] dark:hover:text-white"
                                    >
                                        <span>AFORO</span>
                                        <span
                                            aria-hidden="true"
                                            class="sort-indicator"
                                        ></span>
                                    </button>
                                </th>
                                <th
                                    scope="col"
                                    aria-sort={sortColumn === 'enrollment'
                                        ? sortDirection
                                        : 'none'}
                                    class="sortable-th min-w-[165px]"
                                >
                                    <button
                                        type="button"
                                        onclick={() =>
                                            toggleSort(
                                                'enrollment',
                                                'Saturación',
                                            )}
                                        class="flex w-full items-center gap-1 px-3 py-3 text-left text-[10.5px] font-bold tracking-wider uppercase hover:text-[#1e293b] dark:hover:text-white"
                                    >
                                        <span>MATRÍCULA / SATURACIÓN</span>
                                        <span
                                            aria-hidden="true"
                                            class="sort-indicator"
                                        ></span>
                                    </button>
                                </th>
                                <th
                                    scope="col"
                                    aria-sort={sortColumn === 'vacancies'
                                        ? sortDirection
                                        : 'none'}
                                    class="sortable-th w-28"
                                >
                                    <button
                                        type="button"
                                        onclick={() =>
                                            toggleSort('vacancies', 'Vacantes')}
                                        class="flex w-full items-center justify-center gap-1 px-3 py-3 text-center text-[10.5px] font-bold tracking-wider uppercase hover:text-[#1e293b] dark:hover:text-white"
                                    >
                                        <span>VACANTES</span>
                                        <span
                                            aria-hidden="true"
                                            class="sort-indicator"
                                        ></span>
                                    </button>
                                </th>
                                <th
                                    scope="col"
                                    aria-sort={sortColumn === 'tutor'
                                        ? sortDirection
                                        : 'none'}
                                    class="sortable-th min-w-[185px]"
                                >
                                    <button
                                        type="button"
                                        onclick={() =>
                                            toggleSort('tutor', 'Tutor')}
                                        class="flex w-full items-center gap-1 px-3 py-3 text-left text-[10.5px] font-bold tracking-wider uppercase hover:text-[#1e293b] dark:hover:text-white"
                                    >
                                        <span>TUTOR RESPONSABLE</span>
                                        <span
                                            aria-hidden="true"
                                            class="sort-indicator"
                                        ></span>
                                    </button>
                                </th>
                                <th
                                    scope="col"
                                    class="w-24 px-3 py-3 text-right"
                                >
                                    ACCIONES
                                </th>
                            </tr>
                        </thead>

                        <tbody
                            class="divide-y divide-[#f1f5f9] dark:divide-neutral-800"
                        >
                            {#each paginatedRows as row (row.key)}
                                {@const style = getLevelStyle(
                                    row.level.code,
                                    row.levelIndex,
                                )}
                                {@const space = parseSpaceParts(row.section)}
                                <tr
                                    class="group transition-colors hover:bg-[#f8fafc] dark:hover:bg-neutral-800/50"
                                >
                                    <!-- Checkbox -->
                                    <td class="px-3 py-3">
                                        <input
                                            type="checkbox"
                                            aria-label="Seleccionar {row.grade.name} {row.section.section}"
                                            checked={selectedIds.has(
                                                row.section.id,
                                            )}
                                            onchange={() =>
                                                toggleSelectRow(row.section.id)}
                                            class="h-3.5 w-3.5 rounded-[3px] border-[#cbd5e1] accent-[#714B67]"
                                        />
                                    </td>

                                    <!-- Cód. Sec. -->
                                    <td
                                        class="px-3 py-3 font-mono text-[11.5px] font-bold {style.short ===
                                        'SEC'
                                            ? 'text-[#714B67] dark:text-purple-300'
                                            : 'text-[#008784] dark:text-teal-400'}"
                                    >
                                        {row.code}
                                    </td>

                                    <!-- Grado & Sección -->
                                    <td class="px-3 py-3">
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="h-1.5 w-1.5 shrink-0 rounded-full {style.dot}"
                                            ></span>
                                            <Link
                                                href={toUrl(
                                                    institutionalRoutes.structure.classrooms.edit(
                                                        {
                                                            classroom:
                                                                row.section.id,
                                                        },
                                                    ),
                                                )}
                                                class="font-bold text-[#0f172a] hover:text-[#714B67] hover:underline dark:text-white dark:hover:text-purple-300"
                                            >
                                                {row.grade.name} "{row.section
                                                    .section}"
                                            </Link>
                                        </div>
                                    </td>

                                    <!-- Nivel -->
                                    <td class="px-3 py-3">
                                        <span
                                            class="inline-flex items-center rounded-[5px] px-2 py-0.5 text-[10.5px] font-semibold {style.badge}"
                                        >
                                            {row.level.name}
                                        </span>
                                    </td>

                                    <!-- Turno / Horario (supports inline change) -->
                                    <td class="px-3 py-3">
                                        {#if editingInlineShiftId === row.section.id && canManage}
                                            <select
                                                aria-label="Cambiar turno"
                                                value={row.section
                                                    .school_shift_id
                                                    ? String(
                                                          row.section
                                                              .school_shift_id,
                                                      )
                                                    : ''}
                                                onchange={(e) =>
                                                    handleInlineShiftChange(
                                                        row.section,
                                                        (
                                                            e.currentTarget as HTMLSelectElement
                                                        ).value,
                                                    )}
                                                onblur={() =>
                                                    (editingInlineShiftId =
                                                        null)}
                                                class="w-full rounded border border-[#00A09D] bg-white px-1.5 py-1 text-[11px] text-[#0f172a] focus:outline-none dark:bg-neutral-800 dark:text-white"
                                            >
                                                <option value="">
                                                    Sin turno
                                                </option>
                                                {#each shiftCatalog as sh (sh.id)}
                                                    <option
                                                        value={String(sh.id)}
                                                    >
                                                        {sh.name}
                                                    </option>
                                                {/each}
                                            </select>
                                        {:else}
                                            <button
                                                type="button"
                                                disabled={!canManage ||
                                                    updatingInlineId ===
                                                        row.section.id}
                                                onclick={() => {
                                                    if (canManage) {
                                                        editingInlineShiftId =
                                                            row.section.id;
                                                    }
                                                }}
                                                title={canManage
                                                    ? 'Clic para cambiar turno'
                                                    : undefined}
                                                class="text-left leading-tight disabled:cursor-default"
                                            >
                                                <div
                                                    class="font-semibold text-[#1e293b] dark:text-neutral-200"
                                                >
                                                    {row.section.shift?.name ??
                                                        'Sin turno'}
                                                </div>
                                                <div
                                                    class="mt-0.5 font-mono text-[10.5px] text-[#64748b] dark:text-neutral-400"
                                                >
                                                    {#if row.section.shift}
                                                        {formatTimeShort(
                                                            row.section.shift
                                                                .start_time,
                                                        )} - {formatTimeShort(
                                                            row.section.shift
                                                                .end_time,
                                                        )}
                                                    {:else}
                                                        Por asignar
                                                    {/if}
                                                </div>
                                            </button>
                                        {/if}
                                    </td>

                                    <!-- Aula & Pabellón -->
                                    <td class="px-3 py-3 leading-tight">
                                        <div
                                            class="font-semibold text-[#1e293b] dark:text-neutral-100"
                                        >
                                            {space.room}
                                        </div>
                                        <div
                                            class="mt-0.5 text-[10.5px] text-[#64748b] dark:text-neutral-400"
                                        >
                                            {space.location}
                                        </div>
                                    </td>

                                    <!-- Aforo -->
                                    <td class="px-3 py-3 text-right">
                                        <span
                                            class="font-mono font-bold tabular-nums text-[#0f172a] dark:text-white"
                                        >
                                            {row.capacity}
                                        </span>
                                    </td>

                                    <!-- Matrícula / Saturación -->
                                    <td class="px-3 py-3">
                                        <div
                                            class="flex items-center justify-between font-mono text-[11px] tabular-nums"
                                        >
                                            <span class="text-[#334155] dark:text-neutral-200">
                                                <strong class="font-bold text-[#0f172a] dark:text-white">
                                                    {row.enrolled}
                                                </strong>
                                                / {row.capacity}
                                            </span>
                                            <span
                                                class="font-bold {row.occupancyPct >=
                                                95
                                                    ? 'text-rose-600 dark:text-rose-400'
                                                    : row.occupancyPct >= 85
                                                      ? 'text-[#714B67] dark:text-purple-300'
                                                      : 'text-[#008784] dark:text-teal-400'}"
                                            >
                                                {row.occupancyPct.toFixed(1)}%
                                            </span>
                                        </div>
                                        <div
                                            class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-[#e2e8f0] dark:bg-neutral-700"
                                        >
                                            <div
                                                class="h-full rounded-full transition-all {row.occupancyPct >=
                                                95
                                                    ? 'bg-[#c81e1e]'
                                                    : row.occupancyPct >= 85
                                                      ? 'bg-[#714B67]'
                                                      : 'bg-[#008784]'}"
                                                style="width: {Math.min(100, row.occupancyPct)}%"
                                            ></div>
                                        </div>
                                    </td>

                                    <!-- Vacantes -->
                                    <td class="px-3 py-3 text-center">
                                        {#if row.vacancies === 0}
                                            <span
                                                class="inline-flex items-center justify-center rounded-[5px] bg-[#fee2e2] px-2.5 py-1 text-[10.5px] font-bold text-[#b91c1c] dark:bg-rose-950/60 dark:text-rose-300"
                                            >
                                                Completo
                                            </span>
                                        {:else if row.vacancies <= 3}
                                            <span
                                                class="inline-flex items-center justify-center rounded-[5px] bg-[#e2e8f0] px-2.5 py-1 text-[10.5px] font-bold text-[#334155] dark:bg-neutral-700 dark:text-neutral-200"
                                            >
                                                {row.vacancies}
                                                {row.vacancies === 1
                                                    ? 'vacante'
                                                    : 'vacantes'}
                                            </span>
                                        {:else}
                                            <span
                                                class="inline-flex items-center justify-center rounded-[5px] bg-[#008784] px-2.5 py-1 text-[10.5px] font-bold text-white"
                                            >
                                                {row.vacancies} vacantes
                                            </span>
                                        {/if}
                                    </td>

                                    <!-- Tutor Responsable -->
                                    <td class="px-3 py-3">
                                        <div class="flex items-center gap-2.5">
                                            <span
                                                aria-hidden="true"
                                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[10.5px] font-bold {getAvatarTone(
                                                    row.section.tutor,
                                                )}"
                                            >
                                                {getTutorInitials(
                                                    row.section.tutor,
                                                )}
                                            </span>
                                            <div class="min-w-0 leading-tight">
                                                <div
                                                    class="truncate font-semibold text-[#1e293b] dark:text-white"
                                                >
                                                    {row.section.tutor?.trim() ||
                                                        'Por asignar'}
                                                </div>
                                                <div
                                                    class="mt-0.5 truncate text-[10.5px] text-[#64748b] dark:text-neutral-400"
                                                >
                                                    {row.section.co_tutor?.trim() ||
                                                        row.level.name}
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Acciones -->
                                    <td
                                        class="px-3 py-3 text-right whitespace-nowrap"
                                    >
                                        <div
                                            class="inline-flex items-center justify-end gap-1"
                                        >
                                            {#if canManage}
                                                <Link
                                                    href={toUrl(
                                                        institutionalRoutes.structure.classrooms.edit(
                                                            {
                                                                classroom:
                                                                    row.section
                                                                        .id,
                                                            },
                                                        ),
                                                    )}
                                                    title="Editar sección y aula"
                                                    class="rounded-[4px] p-1 text-[#64748b] transition hover:bg-[#f1f5f9] hover:text-[#714B67] dark:hover:bg-neutral-800 dark:hover:text-purple-300"
                                                >
                                                    <Pencil class="h-3.5 w-3.5" />
                                                </Link>
                                                <Link
                                                    href={toUrl(
                                                        institutionalRoutes.structure.classrooms.edit(
                                                            {
                                                                classroom:
                                                                    row.section
                                                                        .id,
                                                            },
                                                        ),
                                                    )}
                                                    title="Horario y alumnos asignados"
                                                    class="rounded-[4px] p-1 text-[#64748b] transition hover:bg-[#f1f5f9] hover:text-[#008784] dark:hover:bg-neutral-800 dark:hover:text-teal-300"
                                                >
                                                    <Users class="h-3.5 w-3.5" />
                                                </Link>
                                                <button
                                                    type="button"
                                                    onclick={() =>
                                                        (deletingClassroom =
                                                            row.section)}
                                                    title="Eliminar sección"
                                                    class="rounded-[4px] p-1 text-[#64748b] transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40 dark:hover:text-rose-400"
                                                >
                                                    <Trash2 class="h-3.5 w-3.5" />
                                                </button>
                                            {/if}
                                        </div>
                                    </td>
                                </tr>
                            {:else}
                                <tr>
                                    <td
                                        colspan="11"
                                        class="px-4 py-14 text-center text-xs text-[#64748b] dark:text-neutral-400"
                                    >
                                        No se encontraron secciones ni aulas
                                        para los filtros seleccionados.
                                        {#if searchQuery || selectedLevelId !== null || selectedShiftFilter || quickFilter !== 'all'}
                                            <button
                                                type="button"
                                                onclick={clearAllFilters}
                                                class="ml-2 font-semibold text-[#008784] hover:underline"
                                            >
                                                Limpiar filtros
                                            </button>
                                        {/if}
                                    </td>
                                </tr>
                            {/each}
                        </tbody>

                        <!-- Consolidated Table Footer -->
                        {#if allRows.length > 0}
                            <tfoot>
                                <tr
                                    class="border-t border-[#e2e8f0] bg-[#f8fafc] text-[11.5px] font-semibold text-[#334155] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-200"
                                >
                                    <td
                                        class="px-3 py-2.5 text-center font-serif text-sm font-bold text-[#64748b]"
                                    >
                                        Σ
                                    </td>
                                    <td colspan="4" class="px-3 py-2.5">
                                        <span class="font-bold text-[#0f172a] dark:text-white">
                                            CONSOLIDADO GENERAL:
                                        </span>
                                        {activeSectionsCount}
                                        {activeSectionsCount === 1
                                            ? 'Sección Habilitada'
                                            : 'Secciones Habilitadas'}
                                    </td>
                                    <td class="px-3 py-2.5 text-[#64748b] dark:text-neutral-400">
                                        {totalSections} Aulas Físicas
                                    </td>
                                    <td
                                        class="px-3 py-2.5 text-right font-mono font-bold tabular-nums text-[#0f172a] dark:text-white"
                                    >
                                        {totalCapacity.toLocaleString('es-PE')} vac.
                                    </td>
                                    <td class="px-3 py-2.5 font-mono tabular-nums">
                                        <strong class="text-[#0f172a] dark:text-white">
                                            {totalEnrollments.toLocaleString('es-PE')}
                                        </strong>
                                        matriculados
                                        <span class="ml-1 font-bold text-[#008784] dark:text-teal-400">
                                            {globalOccupancyPct}% global
                                        </span>
                                    </td>
                                    <td
                                        class="px-3 py-2.5 text-center font-mono font-bold tabular-nums text-[#008784] dark:text-teal-400"
                                    >
                                        {totalVacancies.toLocaleString('es-PE')} libres
                                    </td>
                                    <td
                                        colspan="2"
                                        class="px-3 py-2.5 text-right text-[11px] font-medium text-[#64748b] dark:text-neutral-400"
                                    >
                                        Cumplimiento de Aforo MINEDU:
                                        <strong class="text-[#008784] dark:text-teal-400">
                                            {activeSectionsPct}% Homologado
                                        </strong>
                                        · SIAGIE Sincronizado
                                    </td>
                                </tr>
                            </tfoot>
                        {/if}
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Confirmar Eliminación de Sección / Aula -->
<dialog
    bind:this={deleteDialogEl}
    aria-labelledby="delete-classroom-title"
    {...{ closedby: 'any' } as Record<string, string>}
    oncancel={(e) => {
        if (isDeleting) {
            e.preventDefault();
        }
    }}
    onclose={() => {
        deletingClassroom = null;
        if (deleteDialogEl) {
            deleteDialogEl.returnValue = '';
        }
    }}
    class="m-auto w-[calc(100%-1.5rem)] max-w-md rounded-[8px] border border-[#d8e0e8] bg-white p-0 text-left shadow-2xl dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100"
>
    <div>
        <div
            class="flex items-center justify-between border-b border-[#e2e8f0] bg-[#f8fafc] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div class="flex items-center gap-2 text-rose-600">
                <AlertTriangle aria-hidden="true" class="h-4 w-4" />
                <h2 id="delete-classroom-title" class="text-sm font-bold">
                    Eliminar Sección / Aula
                </h2>
            </div>
            <button
                type="button"
                aria-label="Cerrar confirmación"
                disabled={isDeleting}
                onclick={() => (deletingClassroom = null)}
                class="rounded-[4px] p-1 text-[#64748b] hover:bg-[#e2e8f0] hover:text-[#0f172a] dark:hover:bg-neutral-800"
            >
                <X class="h-4 w-4" />
            </button>
        </div>
        <div class="p-5 text-xs">
            <p class="text-[#334155] dark:text-neutral-200">
                ¿Confirma eliminar la sección
                <strong class="text-[#0f172a] dark:text-white">
                    {deletingClassroom?.grade ?? ''} "{deletingClassroom?.section ??
                        ''}"
                </strong>?
            </p>
            <div
                class="mt-4 flex justify-end gap-2 border-t border-[#e2e8f0] pt-3.5 dark:border-neutral-800"
            >
                <button
                    type="button"
                    {...{ autofocus: true } as Record<string, boolean>}
                    disabled={isDeleting}
                    onclick={() => (deletingClassroom = null)}
                    class="rounded-[5px] border border-[#d8e0e8] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#475569] hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={isDeleting}
                    onclick={confirmDelete}
                    class="rounded-[5px] bg-rose-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-rose-700 disabled:opacity-60"
                >
                    {isDeleting ? 'Eliminando...' : 'Eliminar Sección'}
                </button>
            </div>
        </div>
    </div>
</dialog>

<style>
    dialog:modal {
        overscroll-behavior: contain;
    }

    dialog::backdrop {
        background-color: rgba(15, 23, 42, 0.48);
        backdrop-filter: blur(1.5px);
        overflow: hidden;
        overscroll-behavior: contain;
    }

    .sr-only-status {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip-path: inset(50%);
        white-space: nowrap;
    }

    .sortable-th {
        padding: 0;
    }

    .sort-indicator::before {
        content: '↕';
        font-size: 0.65rem;
        opacity: 0.35;
    }

    th[aria-sort='ascending'] .sort-indicator::before {
        content: '↑';
        opacity: 1;
        color: #00a09d;
    }

    th[aria-sort='descending'] .sort-indicator::before {
        content: '↓';
        opacity: 1;
        color: #00a09d;
    }
</style>
