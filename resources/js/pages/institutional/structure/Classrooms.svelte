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
    import Building2 from '@lucide/svelte/icons/building-2';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Clock from '@lucide/svelte/icons/clock';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import FolderTree from '@lucide/svelte/icons/folder-tree';
    import LayoutGrid from '@lucide/svelte/icons/layout-grid';
    import List from '@lucide/svelte/icons/list';
    import MoreVertical from '@lucide/svelte/icons/more-vertical';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import Search from '@lucide/svelte/icons/search';
    import Settings from '@lucide/svelte/icons/settings';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import Users from '@lucide/svelte/icons/users';
    import X from '@lucide/svelte/icons/x';
    import { SvelteSet } from 'svelte/reactivity';
    import AppHead from '@/components/AppHead.svelte';
    import { toUrl } from '@/lib/utils';
    import studentsRoutes from '@/routes/students';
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
        canManage = true,
    }: {
        hierarchy: EducationalLevel[];
        levels: EducationalLevel[];
        grades: Grade[];
        shifts: SchoolShift[];
        allShifts?: SchoolShift[];
        canManage?: boolean;
    } = $props();

    function getInitialLevelId(): number | null {
        const query = page.url.includes('?') ? page.url.split('?')[1] : '';
        const val = new URLSearchParams(query).get('level_id');
        return val ? Number(val) : null;
    }

    let searchQuery = $state<string>('');
    let selectedLevelId = $state<number | null>(getInitialLevelId());
    let selectedShiftFilter = $state<string>('');
    let viewMode = $state<'grouped' | 'kanban' | 'flat'>('grouped');
    let showActionMenu = $state<boolean>(false);

    type SortColumn =
        | 'section'
        | 'level_grade'
        | 'shift'
        | 'space'
        | 'capacity'
        | 'enrollment'
        | 'vacancies';
    let sortColumn = $state<SortColumn | null>(null);
    let sortDirection = $state<'ascending' | 'descending'>('ascending');
    let sortAnnouncement = $state<string>('');
    let tablePage = $state<number>(1);
    let tablePageSize = $state<number>(25);
    let editingInlineShiftId = $state<number | null>(null);
    let updatingInlineId = $state<number | null>(null);

    const collapsedLevels = new SvelteSet<number>();
    const collapsedGrades = new SvelteSet<string>();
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

    let deleteDialogEl = $state<HTMLDialogElement | null>(null);
    let deletingClassroom = $state<Classroom | null>(null);
    let isDeleting = $state<boolean>(false);

    $effect(() => {
        const dialog = deleteDialogEl;
        if (!dialog) return;
        if (deletingClassroom !== null) {
            if (!dialog.open) {
                dialog.showModal();
            }
        } else if (dialog.open) {
            dialog.close();
        }
    });

    // Mandatory light-dismiss fallback for browsers without native <dialog closedby="any">
    $effect(() => {
        if (
            typeof HTMLDialogElement === 'undefined' ||
            'closedBy' in HTMLDialogElement.prototype
        ) {
            return;
        }
        const outside = (e: PointerEvent, dialog: HTMLDialogElement) => {
            const r = dialog.getBoundingClientRect();
            return (
                e.clientX < r.left ||
                e.clientX > r.right ||
                e.clientY < r.top ||
                e.clientY > r.bottom
            );
        };
        const dialog = deleteDialogEl;
        if (!dialog) return;
        let pressedOutside = false;
        const onDown = (e: PointerEvent) => {
            pressedOutside = e.target === dialog && outside(e, dialog);
        };
        const onUp = (e: PointerEvent) => {
            if (
                pressedOutside &&
                e.target === dialog &&
                outside(e, dialog) &&
                !isDeleting
            ) {
                dialog.close();
            }
            pressedOutside = false;
        };
        dialog.addEventListener('pointerdown', onDown);
        dialog.addEventListener('pointerup', onUp);
        return () => {
            dialog.removeEventListener('pointerdown', onDown);
            dialog.removeEventListener('pointerup', onUp);
        };
    });

    function getLevelAccent(code: string, index: number) {
        const normalized = code.toUpperCase();
        if (normalized.includes('INI') || index === 0) {
            return {
                dot: 'bg-[#00A09D]',
                borderLeft: 'border-l-[#00A09D]',
                tag: 'bg-[#e6f6f5] text-[#007a78] border-[#b3e5e4] dark:bg-teal-950/60 dark:text-teal-300 dark:border-teal-800',
            };
        }
        if (normalized.includes('PRI') || index === 1) {
            return {
                dot: 'bg-[#714B67]',
                borderLeft: 'border-l-[#714B67]',
                tag: 'bg-[#f4eef2] text-[#714B67] border-[#dcccd7] dark:bg-purple-950/60 dark:text-purple-300 dark:border-purple-800',
            };
        }
        return {
            dot: 'bg-[#2c7be5]',
            borderLeft: 'border-l-[#2c7be5]',
            tag: 'bg-[#eaf2fd] text-[#1f5db0] border-[#c5dbf8] dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800',
        };
    }

    function formatTimeShort(time?: string | null): string {
        return time ? time.substring(0, 5) : '—';
    }

    function formatPhysicalSpace(c: Classroom): string {
        const parts = [
            (c.code ?? '').trim().toUpperCase(),
            (c.description ?? '').trim().toUpperCase(),
        ].filter(Boolean);
        return parts.join(' · ');
    }

    function isAfternoonOrNightShift(shift?: SchoolShift | null): boolean {
        if (!shift) return false;
        const code = (shift.code ?? '').toUpperCase();
        const name = (shift.name ?? '').toUpperCase();
        return (
            code.includes('AFTERNOON') ||
            code.includes('TAR') ||
            code.includes('NIGHT') ||
            code.includes('NOC') ||
            name.includes('TARDE') ||
            name.includes('NOCHE') ||
            name.includes('VESPERTINO')
        );
    }

    function getOccupancyBadgeStyle(pct: number): string {
        if (pct >= 98) {
            return 'bg-[#def7ec] text-[#046c4e] border-[#bcf0da] dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800';
        }
        if (pct >= 80) {
            return 'bg-[#fef3c7] text-[#92400e] border-[#fde68a] dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800';
        }
        return 'bg-[#eef2f6] text-[#475569] border-[#cbd5e1] dark:bg-neutral-800 dark:text-neutral-300 dark:border-neutral-700';
    }

    function getLevelClassrooms(level: EducationalLevel): Classroom[] {
        if (level.classrooms && level.classrooms.length > 0) {
            return level.classrooms;
        }
        const collected: Classroom[] = [];
        const seen = new Set<number>();
        for (const grade of level.grades ?? []) {
            for (const c of grade.classrooms ?? []) {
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

    const allClassrooms = $derived.by(() => {
        const list: Classroom[] = [];
        for (const lvl of hierarchy) list.push(...getLevelClassrooms(lvl));
        return list;
    });

    const totalGradesCount = $derived(
        hierarchy.reduce((acc, l) => acc + (l.grades?.length ?? 0), 0),
    );
    const enabledSectionsCount = $derived(
        allClassrooms.filter((c) => c.is_active !== false).length,
    );
    const assignedSpaceCount = $derived(
        allClassrooms.filter((c) => formatPhysicalSpace(c) !== '').length,
    );
    const totalCapacity = $derived(
        allClassrooms.reduce((acc, c) => acc + (c.capacity ?? 30), 0),
    );
    const totalEnrollments = $derived(
        allClassrooms.reduce(
            (acc, c) => acc + (c.active_enrollments_count ?? 0),
            0,
        ),
    );
    const totalVacancies = $derived(
        allClassrooms.reduce(
            (acc, c) =>
                acc +
                Math.max(
                    0,
                    (c.capacity ?? 30) - (c.active_enrollments_count ?? 0),
                ),
            0,
        ),
    );
    const globalOccupancyPct = $derived(
        totalCapacity > 0
            ? Number(((totalEnrollments / totalCapacity) * 100).toFixed(1))
            : 0,
    );

    const selectedLevelObj = $derived(
        selectedLevelId
            ? hierarchy.find((l) => l.id === selectedLevelId) ?? null
            : null,
    );
    const selectedShiftObj = $derived(
        selectedShiftFilter
            ? shifts.find((s) => String(s.id) === selectedShiftFilter) ?? null
            : null,
    );
    const hasActiveFilters = $derived(
        searchQuery.trim().length > 0 ||
            selectedLevelId !== null ||
            selectedShiftFilter !== '',
    );

    type TableRow = {
        key: string;
        level: EducationalLevel;
        levelIndex: number;
        grade: Grade;
        section: Classroom;
    };

    type GradeGroup = {
        key: string;
        grade: Grade;
        rows: TableRow[];
        totalCapacity: number;
        totalEnrolled: number;
        totalVacancies: number;
    };

    type LevelGroup = {
        level: EducationalLevel;
        levelIndex: number;
        grades: GradeGroup[];
        sectionsCount: number;
        totalCapacity: number;
        totalEnrolled: number;
        totalVacancies: number;
        occupancyPct: number;
    };

    function compareTableRows(a: TableRow, b: TableRow): number {
        if (!sortColumn) return 0;
        const factor = sortDirection === 'ascending' ? 1 : -1;
        const capA = a.section.capacity ?? 30;
        const capB = b.section.capacity ?? 30;
        const enrA = a.section.active_enrollments_count ?? 0;
        const enrB = b.section.active_enrollments_count ?? 0;

        if (sortColumn === 'enrollment') {
            return factor * (enrA - enrB);
        }
        if (sortColumn === 'capacity') {
            return factor * (capA - capB);
        }
        if (sortColumn === 'vacancies') {
            return (
                factor * (Math.max(0, capA - enrA) - Math.max(0, capB - enrB))
            );
        }
        if (sortColumn === 'shift') {
            const sA = a.section.shift
                ? `${a.section.shift.start_time} ${a.section.shift.name}`
                : 'zzz';
            const sB = b.section.shift
                ? `${b.section.shift.start_time} ${b.section.shift.name}`
                : 'zzz';
            return factor * textCollator.compare(sA, sB);
        }
        if (sortColumn === 'space') {
            const spA = formatPhysicalSpace(a.section) || 'zzz';
            const spB = formatPhysicalSpace(b.section) || 'zzz';
            return factor * textCollator.compare(spA, spB);
        }
        if (sortColumn === 'section') {
            return (
                factor *
                (textCollator.compare(a.section.section, b.section.section) ||
                    textCollator.compare(a.grade.name, b.grade.name))
            );
        }
        if (sortColumn === 'level_grade') {
            return (
                factor *
                (a.levelIndex - b.levelIndex ||
                    textCollator.compare(a.level.name, b.level.name) ||
                    (a.grade.display_order ?? 0) -
                        (b.grade.display_order ?? 0) ||
                    textCollator.compare(a.grade.name, b.grade.name) ||
                    textCollator.compare(a.section.section, b.section.section))
            );
        }
        return (
            factor *
            textCollator.compare(
                `${a.level.name} ${a.grade.name} ${a.section.section}`,
                `${b.level.name} ${b.grade.name} ${b.section.section}`,
            )
        );
    }

    const filteredRows = $derived.by((): TableRow[] => {
        const q = searchQuery.trim().toLowerCase();
        const shiftIdNum = selectedShiftFilter
            ? Number(selectedShiftFilter)
            : null;
        const rows: TableRow[] = [];

        hierarchy.forEach((level, levelIndex) => {
            if (selectedLevelId !== null && level.id !== selectedLevelId) {
                return;
            }
            const matchedSectionIds = new Set<number>();

            for (const grade of level.grades ?? []) {
                for (const section of getGradeClassrooms(level, grade)) {
                    matchedSectionIds.add(section.id);
                    if (shiftIdNum && section.school_shift_id !== shiftIdNum) {
                        continue;
                    }
                    if (q) {
                        const space = formatPhysicalSpace(section).toLowerCase();
                        const match =
                            section.section.toLowerCase().includes(q) ||
                            grade.name.toLowerCase().includes(q) ||
                            grade.code.toLowerCase().includes(q) ||
                            level.name.toLowerCase().includes(q) ||
                            space.includes(q) ||
                            (section.shift?.name ?? '')
                                .toLowerCase()
                                .includes(q);
                        if (!match) continue;
                    }
                    rows.push({
                        key: `section-${section.id}`,
                        level,
                        levelIndex,
                        grade,
                        section,
                    });
                }
            }

            for (const orphanSection of getLevelClassrooms(level)) {
                if (matchedSectionIds.has(orphanSection.id)) continue;
                if (shiftIdNum && orphanSection.school_shift_id !== shiftIdNum) {
                    continue;
                }
                const syntheticGrade: Grade = {
                    id: 0,
                    educational_level_id: level.id,
                    name: orphanSection.grade,
                    code: '—',
                    display_order: 999,
                    is_active: true,
                };
                if (q) {
                    const space =
                        formatPhysicalSpace(orphanSection).toLowerCase();
                    const match =
                        orphanSection.section.toLowerCase().includes(q) ||
                        orphanSection.grade.toLowerCase().includes(q) ||
                        level.name.toLowerCase().includes(q) ||
                        space.includes(q) ||
                        (orphanSection.shift?.name ?? '')
                            .toLowerCase()
                            .includes(q);
                    if (!match) continue;
                }
                rows.push({
                    key: `section-${orphanSection.id}`,
                    level,
                    levelIndex,
                    grade: syntheticGrade,
                    section: orphanSection,
                });
            }
        });
        return rows;
    });

    const sortedRows = $derived.by((): TableRow[] => {
        if (!sortColumn) return filteredRows;
        return [...filteredRows].sort(compareTableRows);
    });

    const groupedHierarchy = $derived.by((): LevelGroup[] => {
        const levelMap = new Map<
            number,
            {
                level: EducationalLevel;
                levelIndex: number;
                gradeMap: Map<string, { grade: Grade; rows: TableRow[] }>;
            }
        >();

        for (const row of filteredRows) {
            let lvlEntry = levelMap.get(row.level.id);
            if (!lvlEntry) {
                lvlEntry = {
                    level: row.level,
                    levelIndex: row.levelIndex,
                    gradeMap: new Map(),
                };
                levelMap.set(row.level.id, lvlEntry);
            }
            const gradeKey = `${row.level.id}-${row.grade.id}-${row.grade.name.toUpperCase()}`;
            let gradeEntry = lvlEntry.gradeMap.get(gradeKey);
            if (!gradeEntry) {
                gradeEntry = { grade: row.grade, rows: [] };
                lvlEntry.gradeMap.set(gradeKey, gradeEntry);
            }
            gradeEntry.rows.push(row);
        }

        const groups: LevelGroup[] = [];
        for (const [, lvlEntry] of levelMap) {
            const gradeGroups: GradeGroup[] = [];
            let lvlCap = 0;
            let lvlEnr = 0;
            let lvlVac = 0;
            let lvlSecCount = 0;

            for (const [gKey, gEntry] of lvlEntry.gradeMap) {
                const orderedRows = sortColumn
                    ? [...gEntry.rows].sort(compareTableRows)
                    : gEntry.rows;

                let gCap = 0;
                let gEnr = 0;
                let gVac = 0;
                for (const r of orderedRows) {
                    const cap = r.section.capacity ?? 30;
                    const enr = r.section.active_enrollments_count ?? 0;
                    const vac = Math.max(0, cap - enr);
                    gCap += cap;
                    gEnr += enr;
                    gVac += vac;
                }

                lvlCap += gCap;
                lvlEnr += gEnr;
                lvlVac += gVac;
                lvlSecCount += orderedRows.length;

                gradeGroups.push({
                    key: gKey,
                    grade: gEntry.grade,
                    rows: orderedRows,
                    totalCapacity: gCap,
                    totalEnrolled: gEnr,
                    totalVacancies: gVac,
                });
            }

            groups.push({
                level: lvlEntry.level,
                levelIndex: lvlEntry.levelIndex,
                grades: gradeGroups,
                sectionsCount: lvlSecCount,
                totalCapacity: lvlCap,
                totalEnrolled: lvlEnr,
                totalVacancies: lvlVac,
                occupancyPct:
                    lvlCap > 0
                        ? Number(((lvlEnr / lvlCap) * 100).toFixed(1))
                        : 0,
            });
        }

        if (sortColumn === 'level_grade') {
            const factor = sortDirection === 'ascending' ? 1 : -1;
            groups.sort(
                (a, b) =>
                    factor *
                    (a.levelIndex - b.levelIndex ||
                        textCollator.compare(a.level.name, b.level.name)),
            );
            for (const g of groups) {
                g.grades.sort(
                    (a, b) =>
                        factor *
                        ((a.grade.display_order ?? 0) -
                            (b.grade.display_order ?? 0) ||
                            textCollator.compare(a.grade.name, b.grade.name)),
                );
            }
        }

        return groups;
    });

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
            : viewMode === 'flat' && tablePageSize > 0
              ? (safeTablePage - 1) * tablePageSize + 1
              : 1,
    );
    const rangeEnd = $derived(
        viewMode === 'flat' && tablePageSize > 0
            ? Math.min(safeTablePage * tablePageSize, sortedRows.length)
            : sortedRows.length,
    );

    const allVisibleSelected = $derived(
        filteredRows.length > 0 &&
            filteredRows.every((r) => selectedIds.has(r.section.id)),
    );

    $effect(() => {
        void searchQuery;
        void selectedLevelId;
        void selectedShiftFilter;
        tablePage = 1;
    });

    function toggleLevelCollapse(levelId: number) {
        if (collapsedLevels.has(levelId)) collapsedLevels.delete(levelId);
        else collapsedLevels.add(levelId);
    }

    function toggleGradeCollapse(gradeKey: string) {
        if (collapsedGrades.has(gradeKey)) collapsedGrades.delete(gradeKey);
        else collapsedGrades.add(gradeKey);
    }

    function expandAllGroups() {
        collapsedLevels.clear();
        collapsedGrades.clear();
        showActionMenu = false;
    }

    function collapseAllGrades() {
        collapsedLevels.clear();
        for (const lvl of groupedHierarchy) {
            for (const g of lvl.grades) {
                collapsedGrades.add(g.key);
            }
        }
        showActionMenu = false;
    }

    function collapseAllLevels() {
        for (const lvl of groupedHierarchy) {
            collapsedLevels.add(lvl.level.id);
        }
        showActionMenu = false;
    }

    function toggleSelectAllVisible() {
        if (allVisibleSelected) {
            for (const r of filteredRows) selectedIds.delete(r.section.id);
        } else {
            for (const r of filteredRows) selectedIds.add(r.section.id);
        }
    }

    function isLevelSelected(lvlGroup: LevelGroup): boolean {
        const ids = lvlGroup.grades.flatMap((g) =>
            g.rows.map((r) => r.section.id),
        );
        return ids.length > 0 && ids.every((id) => selectedIds.has(id));
    }

    function toggleSelectLevel(lvlGroup: LevelGroup) {
        const ids = lvlGroup.grades.flatMap((g) =>
            g.rows.map((r) => r.section.id),
        );
        if (ids.every((id) => selectedIds.has(id))) {
            for (const id of ids) selectedIds.delete(id);
        } else {
            for (const id of ids) selectedIds.add(id);
        }
    }

    function toggleSelectRow(id: number) {
        if (selectedIds.has(id)) selectedIds.delete(id);
        else selectedIds.add(id);
    }

    function handleWindowKeydown(e: KeyboardEvent) {
        if (e.key === 'Escape' && showActionMenu) {
            showActionMenu = false;
        }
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
        sortAnnouncement = `Ordenado por ${label}, ${sortDirection === 'ascending' ? 'ascendente' : 'descendente'}, ${filteredRows.length} filas`;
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
</script>

<svelte:window onkeydown={handleWindowKeydown} />

<AppHead title="Niveles y Grados - Secciones & Aulas" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f4f6f8] dark:bg-neutral-950"
>
    <!-- Odoo 13 Enterprise Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2 md:px-5 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <!-- Top Row: Primary Actions + Quick Links + Pager + View Switcher -->
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-2">
                {#if canManage}
                    <Link
                        href={toUrl(
                            selectedLevelId
                                ? institutionalRoutes.structure.classrooms.create(
                                      {
                                          query: { level_id: selectedLevelId },
                                      },
                                  )
                                : institutionalRoutes.structure.classrooms.create(),
                        )}
                        class="inline-flex items-center gap-1.5 rounded-[3px] bg-[#714B67] px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-white shadow-xs transition hover:bg-[#5d3d54]"
                    >
                        <Plus class="h-3.5 w-3.5 stroke-[2.5]" />
                        <span>CREAR</span>
                    </Link>
                {/if}

                <Link
                    href={toUrl(studentsRoutes.import.index())}
                    class="inline-flex items-center rounded-[3px] border border-[#ced4da] bg-white px-3 py-1.5 text-xs font-medium uppercase text-[#495057] transition hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    IMPORTAR
                </Link>

                <!-- Action Dropdown -->
                <div class="relative">
                    <button
                        type="button"
                        aria-expanded={showActionMenu}
                        onclick={() => (showActionMenu = !showActionMenu)}
                        class="inline-flex items-center gap-1.5 rounded-[3px] border border-[#ced4da] bg-white px-2.5 py-1.5 text-xs font-medium uppercase text-[#495057] transition hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <Settings class="h-3.5 w-3.5 text-[#6c757d]" />
                        <span>ACCIÓN</span>
                        <ChevronDown class="h-3 w-3 text-[#6c757d]" />
                    </button>

                    {#if showActionMenu}
                        <button
                            type="button"
                            tabindex="-1"
                            aria-label="Cerrar menú de acciones"
                            onclick={() => (showActionMenu = false)}
                            class="fixed inset-0 z-20 cursor-default"
                        ></button>
                        <div
                            role="menu"
                            class="absolute left-0 z-30 mt-1 w-56 border border-[#dee2e6] bg-white py-1 text-xs uppercase shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <button
                                type="button"
                                role="menuitem"
                                onclick={expandAllGroups}
                                class="block w-full px-3 py-1.5 text-left text-[#212529] hover:bg-[#eef7f7] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                EXPANDIR NIVELES Y GRADOS
                            </button>
                            <button
                                type="button"
                                role="menuitem"
                                onclick={collapseAllGrades}
                                class="block w-full px-3 py-1.5 text-left text-[#212529] hover:bg-[#eef7f7] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                CONTRAER SUBGRUPOS DE GRADOS
                            </button>
                            <button
                                type="button"
                                role="menuitem"
                                onclick={collapseAllLevels}
                                class="block w-full px-3 py-1.5 text-left text-[#212529] hover:bg-[#eef7f7] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                CONTRAER TODOS LOS NIVELES
                            </button>
                            {#if selectedIds.size > 0}
                                <div
                                    class="my-1 border-t border-[#eceef0] dark:border-neutral-700"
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
                                    LIMPIAR SELECCIÓN ({selectedIds.size})
                                </button>
                            {/if}
                        </div>
                    {/if}
                </div>

                <span
                    aria-hidden="true"
                    class="hidden h-5 w-px bg-[#dee2e6] sm:inline-block dark:bg-neutral-700"
                ></span>

                <Link
                    href={toUrl(institutionalRoutes.schoolYears.index())}
                    class="hidden items-center gap-1.5 px-1.5 py-1 text-xs font-semibold uppercase text-[#00A09D] hover:text-[#007a78] hover:underline lg:inline-flex"
                >
                    <RefreshCw class="h-3.5 w-3.5" />
                    <span>AÑOS ESCOLARES</span>
                </Link>

                <Link
                    href={toUrl(studentsRoutes.index())}
                    class="hidden items-center gap-1.5 px-1.5 py-1 text-xs font-semibold uppercase text-[#00A09D] hover:text-[#007a78] hover:underline lg:inline-flex"
                >
                    <FileSpreadsheet class="h-3.5 w-3.5" />
                    <span>NÓMINAS DE MATRÍCULA</span>
                </Link>
            </div>

            <!-- Right Group: Filter Bar + Pager + View Switcher -->
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <!-- Compact Odoo Search & Facets -->
                <div
                    class="flex min-h-[30px] items-center gap-1 rounded-[3px] border border-[#ced4da] bg-[#fbfcfd] px-2 py-0.5 focus-within:border-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800"
                >
                    {#if selectedLevelObj}
                        <span
                            class="inline-flex items-center overflow-hidden border border-[#ced4da] text-[10px] uppercase"
                        >
                            <span
                                class="bg-[#714B67] px-1.5 py-0.5 font-semibold text-white"
                            >
                                {(selectedLevelObj.code ?? 'NIV').toUpperCase()}
                            </span>
                            <button
                                type="button"
                                onclick={() => (selectedLevelId = null)}
                                class="bg-white px-1 py-0.5 text-[#6c757d] hover:text-rose-600 dark:bg-neutral-800"
                            >
                                ×
                            </button>
                        </span>
                    {/if}
                    {#if selectedShiftObj}
                        <span
                            class="inline-flex items-center overflow-hidden border border-[#ced4da] text-[10px] uppercase"
                        >
                            <span
                                class="bg-[#00A09D] px-1.5 py-0.5 font-semibold text-white"
                            >
                                {(selectedShiftObj.name ?? '').toUpperCase()}
                            </span>
                            <button
                                type="button"
                                onclick={() => (selectedShiftFilter = '')}
                                class="bg-white px-1 py-0.5 text-[#6c757d] hover:text-rose-600 dark:bg-neutral-800"
                            >
                                ×
                            </button>
                        </span>
                    {/if}
                    <input
                        type="search"
                        bind:value={searchQuery}
                        oninput={(e) =>
                            (searchQuery = e.currentTarget.value.toUpperCase())}
                        placeholder="BUSCAR SECCIÓN, GRADO, PABELLÓN..."
                        class="w-40 bg-transparent text-xs uppercase text-[#212529] placeholder:text-[#8f8f8f] focus:outline-none sm:w-52 dark:text-neutral-100"
                    />
                    <Search class="h-3.5 w-3.5 shrink-0 text-[#6c757d]" />
                </div>

                <select
                    aria-label="Filtrar por nivel"
                    value={selectedLevelId ? String(selectedLevelId) : ''}
                    onchange={(e) => {
                        const v = (e.currentTarget as HTMLSelectElement).value;
                        selectedLevelId = v ? Number(v) : null;
                    }}
                    class="rounded-[3px] border border-[#ced4da] bg-white px-2 py-1 text-xs uppercase text-[#495057] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="">NIVEL: TODOS</option>
                    {#each hierarchy as lvl (lvl.id)}
                        <option value={String(lvl.id)}>
                            {(lvl.name ?? '').toUpperCase()}
                        </option>
                    {/each}
                </select>

                <select
                    aria-label="Filtrar por turno"
                    bind:value={selectedShiftFilter}
                    class="rounded-[3px] border border-[#ced4da] bg-white px-2 py-1 text-xs uppercase text-[#495057] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="">TURNO: TODOS</option>
                    {#each shifts as sh (sh.id)}
                        <option value={String(sh.id)}>
                            {(sh.name ?? '').toUpperCase()}
                        </option>
                    {/each}
                </select>

                <!-- Record Counter & Pager -->
                <div
                    class="flex items-center gap-1.5 pl-1 font-medium tabular-nums text-[#495057] dark:text-neutral-300"
                >
                    <span>
                        {rangeStart}-{rangeEnd} / {sortedRows.length}
                    </span>
                    <div
                        class="inline-flex overflow-hidden rounded-[3px] border border-[#ced4da] dark:border-neutral-700"
                    >
                        <button
                            type="button"
                            disabled={viewMode !== 'flat' || safeTablePage <= 1}
                            onclick={() =>
                                (tablePage = Math.max(1, safeTablePage - 1))}
                            aria-label="Página anterior"
                            class="flex h-7 w-7 items-center justify-center bg-white text-[#495057] hover:bg-[#f8f9fa] disabled:opacity-40 dark:bg-neutral-800 dark:text-neutral-300"
                        >
                            <ChevronLeft class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            disabled={viewMode !== 'flat' ||
                                safeTablePage >= totalTablePages}
                            onclick={() =>
                                (tablePage = Math.min(
                                    totalTablePages,
                                    safeTablePage + 1,
                                ))}
                            aria-label="Página siguiente"
                            class="flex h-7 w-7 items-center justify-center border-l border-[#ced4da] bg-white text-[#495057] hover:bg-[#f8f9fa] disabled:opacity-40 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                        >
                            <ChevronRight class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <!-- Odoo View Mode Switcher -->
                <div
                    class="inline-flex overflow-hidden rounded-[3px] border border-[#ced4da] dark:border-neutral-700"
                >
                    <button
                        type="button"
                        onclick={() => (viewMode = 'grouped')}
                        title="Vista Jerárquica Agrupada"
                        class="flex h-7 w-8 items-center justify-center {viewMode ===
                        'grouped'
                            ? 'bg-[#e2e6ea] text-[#212529] dark:bg-neutral-700 dark:text-white'
                            : 'bg-white text-[#6c757d] hover:bg-[#f8f9fa] dark:bg-neutral-800'}"
                    >
                        <FolderTree class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        onclick={() => (viewMode = 'kanban')}
                        title="Vista Kanban"
                        class="flex h-7 w-8 items-center justify-center border-l border-[#ced4da] dark:border-neutral-700 {viewMode ===
                        'kanban'
                            ? 'bg-[#e2e6ea] text-[#212529] dark:bg-neutral-700 dark:text-white'
                            : 'bg-white text-[#6c757d] hover:bg-[#f8f9fa] dark:bg-neutral-800'}"
                    >
                        <LayoutGrid class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        onclick={() => (viewMode = 'flat')}
                        title="Vista Lista Plana"
                        class="flex h-7 w-8 items-center justify-center border-l border-[#ced4da] dark:border-neutral-700 {viewMode ===
                        'flat'
                            ? 'bg-[#e2e6ea] text-[#212529] dark:bg-neutral-700 dark:text-white'
                            : 'bg-white text-[#6c757d] hover:bg-[#f8f9fa] dark:bg-neutral-800'}"
                    >
                        <List class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </div>
    </div>

    {#if pageError}
        <div
            role="alert"
            class="flex items-center justify-between border-b border-rose-200 bg-rose-50 px-4 py-2 text-xs uppercase text-rose-800 md:px-5"
        >
            <div class="flex items-center gap-2">
                <AlertCircle class="h-4 w-4 text-rose-600" />
                <span>{pageError.toUpperCase()}</span>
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

    <!-- Main Sheet Container -->
    <div class="min-h-0 flex-1 overflow-y-auto">
        {#if viewMode === 'grouped' || viewMode === 'flat'}
            <div class="min-h-full bg-white dark:bg-neutral-900">
                <div
                    role="region"
                    aria-labelledby="classrooms-table-caption"
                    {...{ tabindex: 0 } as Record<string, number>}
                    class="overflow-x-auto"
                >
                    <table
                        class="w-full min-w-[980px] border-collapse text-left text-[12.5px] uppercase"
                    >
                        <caption
                            id="classrooms-table-caption"
                            class="sr-only-status"
                        >
                            Estructura jerárquica de aulas por nivel educativo,
                            grado, turno, espacio físico, aforo, matrícula y
                            vacantes
                        </caption>
                        <thead class="sticky top-0 z-10">
                            <tr
                                class="border-b border-[#d9dee3] bg-[#f8f9fa] text-[11.5px] font-bold uppercase tracking-tight text-[#495057] dark:border-neutral-800 dark:bg-neutral-800/95 dark:text-neutral-200"
                            >
                                <th scope="col" class="w-9 px-3 py-2.5">
                                    <input
                                        type="checkbox"
                                        aria-label="Seleccionar todas las secciones visibles"
                                        checked={allVisibleSelected}
                                        onchange={toggleSelectAllVisible}
                                        class="h-3.5 w-3.5 rounded-[2px] border-[#ced4da] accent-[#714B67]"
                                    />
                                </th>
                                <th
                                    scope="col"
                                    aria-sort={sortColumn === 'section'
                                        ? sortDirection
                                        : undefined}
                                    class="sortable-th"
                                >
                                    <button
                                        type="button"
                                        {...{
                                            'aria-description': 'Ordenable',
                                        } as Record<string, string>}
                                        onclick={() =>
                                            toggleSort('section', 'SECCIÓN')}
                                        class="flex w-full items-center gap-1 px-3 py-2.5 text-left font-bold uppercase hover:text-[#00A09D]"
                                    >
                                        <span>SECCIÓN</span>
                                        <span
                                            aria-hidden="true"
                                            class="sort-indicator"
                                        ></span>
                                    </button>
                                </th>
                                <th
                                    scope="col"
                                    aria-sort={sortColumn === 'level_grade'
                                        ? sortDirection
                                        : undefined}
                                    class="sortable-th"
                                >
                                    <button
                                        type="button"
                                        {...{
                                            'aria-description': 'Ordenable',
                                        } as Record<string, string>}
                                        onclick={() =>
                                            toggleSort(
                                                'level_grade',
                                                'NIVEL & GRADO',
                                            )}
                                        class="flex w-full items-center gap-1 px-3 py-2.5 text-left font-bold whitespace-nowrap uppercase hover:text-[#00A09D]"
                                    >
                                        <span>NIVEL &amp; GRADO</span>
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
                                        : undefined}
                                    class="sortable-th"
                                >
                                    <button
                                        type="button"
                                        {...{
                                            'aria-description': 'Ordenable',
                                        } as Record<string, string>}
                                        onclick={() =>
                                            toggleSort('shift', 'TURNO')}
                                        class="flex w-full items-center gap-1 px-3 py-2.5 text-left font-bold uppercase hover:text-[#00A09D]"
                                    >
                                        <span>TURNO</span>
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
                                        : undefined}
                                    class="sortable-th"
                                >
                                    <button
                                        type="button"
                                        {...{
                                            'aria-description': 'Ordenable',
                                        } as Record<string, string>}
                                        onclick={() =>
                                            toggleSort(
                                                'space',
                                                'AULA / ESPACIO FÍSICO',
                                            )}
                                        class="flex w-full items-center gap-1 px-3 py-2.5 text-left font-bold uppercase hover:text-[#00A09D]"
                                    >
                                        <span>AULA / ESPACIO FÍSICO</span>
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
                                        : undefined}
                                    class="sortable-th text-right"
                                >
                                    <button
                                        type="button"
                                        {...{
                                            'aria-description': 'Ordenable',
                                        } as Record<string, string>}
                                        onclick={() =>
                                            toggleSort('capacity', 'AFORO')}
                                        class="flex w-full items-center justify-end gap-1 px-3 py-2.5 text-right font-bold uppercase hover:text-[#00A09D]"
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
                                        : undefined}
                                    class="sortable-th text-right"
                                >
                                    <button
                                        type="button"
                                        {...{
                                            'aria-description': 'Ordenable',
                                        } as Record<string, string>}
                                        onclick={() =>
                                            toggleSort(
                                                'enrollment',
                                                'MATRÍCULA',
                                            )}
                                        class="flex w-full items-center justify-end gap-1 px-3 py-2.5 text-right font-bold uppercase hover:text-[#00A09D]"
                                    >
                                        <span>MATRÍCULA</span>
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
                                        : undefined}
                                    class="sortable-th text-right"
                                >
                                    <button
                                        type="button"
                                        {...{
                                            'aria-description': 'Ordenable',
                                        } as Record<string, string>}
                                        onclick={() =>
                                            toggleSort('vacancies', 'VACANTES')}
                                        class="flex w-full items-center justify-end gap-1 px-3 py-2.5 text-right font-bold uppercase hover:text-[#00A09D]"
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
                                    class="px-3 py-2.5 text-center font-bold uppercase"
                                >
                                    ESTADO
                                </th>
                                <th
                                    scope="col"
                                    class="w-16 px-3 py-2.5 text-right font-bold"
                                >
                                    <span class="sr-only-status">ACCIONES</span>
                                    <MoreVertical
                                        aria-hidden="true"
                                        class="ml-auto h-3.5 w-3.5 text-[#6c757d]"
                                    />
                                </th>
                            </tr>
                        </thead>

                        <tbody
                            class="divide-y divide-[#eceef0] uppercase dark:divide-neutral-800"
                        >
                            {#if viewMode === 'grouped'}
                                {#each groupedHierarchy as lvlGroup (lvlGroup.level.id)}
                                    {@const isLevelOpen = !collapsedLevels.has(
                                        lvlGroup.level.id,
                                    )}
                                    <!-- Level 1 Group Header Row (Odoo o_group_header) -->
                                    <tr
                                        class="border-y border-[#dee2e6] bg-[#eef0f3] font-bold text-[#212529] dark:border-neutral-700 dark:bg-neutral-800/95 dark:text-white"
                                    >
                                        <td class="px-3 py-2">
                                            <input
                                                type="checkbox"
                                                aria-label="Seleccionar secciones de {lvlGroup
                                                    .level.name}"
                                                checked={isLevelSelected(
                                                    lvlGroup,
                                                )}
                                                onchange={() =>
                                                    toggleSelectLevel(lvlGroup)}
                                                class="h-3.5 w-3.5 rounded-[2px] border-[#adb5bd] accent-[#714B67]"
                                            />
                                        </td>
                                        <td colspan="4" class="px-3 py-2">
                                            <button
                                                type="button"
                                                aria-expanded={isLevelOpen}
                                                onclick={() =>
                                                    toggleLevelCollapse(
                                                        lvlGroup.level.id,
                                                    )}
                                                class="flex flex-wrap items-center gap-1.5 text-left"
                                            >
                                                {#if isLevelOpen}
                                                    <ChevronDown
                                                        class="h-3.5 w-3.5 shrink-0 text-[#495057] dark:text-neutral-300"
                                                    />
                                                {:else}
                                                    <ChevronRight
                                                        class="h-3.5 w-3.5 shrink-0 text-[#495057] dark:text-neutral-300"
                                                    />
                                                {/if}
                                                <span
                                                    class="text-[12.5px] font-bold uppercase text-[#212529] dark:text-white"
                                                >
                                                    NIVEL EDUCATIVO: {(
                                                        lvlGroup.level.name ??
                                                        ''
                                                    ).toUpperCase()}
                                                </span>
                                                <span
                                                    class="text-[11.5px] font-normal uppercase text-[#6c757d] dark:text-neutral-400"
                                                >
                                                    ({lvlGroup.sectionsCount}
                                                    {lvlGroup.sectionsCount ===
                                                    1
                                                        ? 'SECCIÓN'
                                                        : 'SECCIONES'}{lvlGroup
                                                        .level.description
                                                        ? ` · ${lvlGroup.level.description.toUpperCase()}`
                                                        : ''})
                                                </span>
                                            </button>
                                        </td>
                                        <td
                                            class="px-3 py-2 text-right font-mono text-[12.5px] font-bold tabular-nums text-[#212529] dark:text-white"
                                        >
                                            {lvlGroup.totalCapacity.toLocaleString(
                                                'es-PE',
                                            )}
                                        </td>
                                        <td
                                            class="px-3 py-2 text-right font-mono text-[12.5px] font-bold tabular-nums text-[#212529] dark:text-white"
                                        >
                                            {lvlGroup.totalEnrolled.toLocaleString(
                                                'es-PE',
                                            )}
                                        </td>
                                        <td
                                            class="px-3 py-2 text-right font-mono text-[12.5px] font-bold tabular-nums text-[#008784] dark:text-teal-400"
                                        >
                                            {lvlGroup.totalVacancies.toLocaleString(
                                                'es-PE',
                                            )}
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            <span
                                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[10.5px] font-bold uppercase tabular-nums {getOccupancyBadgeStyle(
                                                    lvlGroup.occupancyPct,
                                                )}"
                                            >
                                                {lvlGroup.occupancyPct}% AFORO
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 text-right">
                                            {#if canManage && lvlGroup.level.is_active !== false}
                                                <Link
                                                    href={toUrl(
                                                        institutionalRoutes.structure.classrooms.create(
                                                            {
                                                                query: {
                                                                    level_id:
                                                                        lvlGroup
                                                                            .level
                                                                            .id,
                                                                },
                                                            },
                                                        ),
                                                    )}
                                                    title="Agregar sección en {lvlGroup
                                                        .level.name}"
                                                    class="inline-flex rounded-[3px] p-1 text-[#6c757d] hover:bg-white/80 hover:text-[#714B67] dark:hover:bg-neutral-700"
                                                >
                                                    <Plus class="h-3.5 w-3.5" />
                                                </Link>
                                            {/if}
                                        </td>
                                    </tr>

                                    {#if isLevelOpen}
                                        {#each lvlGroup.grades as gradeGroup (gradeGroup.key)}
                                            {@const isGradeOpen =
                                                !collapsedGrades.has(
                                                    gradeGroup.key,
                                                )}
                                            <!-- Level 2 Sub-Group Header Row (Grade) -->
                                            <tr
                                                class="bg-[#f8f9fb] text-[#343a40] dark:bg-neutral-900/90 dark:text-neutral-200"
                                            >
                                                <td class="px-3 py-1.5"></td>
                                                <td
                                                    colspan="4"
                                                    class="py-1.5 pr-3 pl-6"
                                                >
                                                    <button
                                                        type="button"
                                                        aria-expanded={isGradeOpen}
                                                        onclick={() =>
                                                            toggleGradeCollapse(
                                                                gradeGroup.key,
                                                            )}
                                                        class="flex flex-wrap items-center gap-1.5 text-left"
                                                    >
                                                        {#if isGradeOpen}
                                                            <ChevronDown
                                                                class="h-3.5 w-3.5 shrink-0 text-[#00A09D]"
                                                            />
                                                        {:else}
                                                            <ChevronRight
                                                                class="h-3.5 w-3.5 shrink-0 text-[#00A09D]"
                                                            />
                                                        {/if}
                                                        <span
                                                            class="text-[12px] font-bold uppercase text-[#343a40] dark:text-neutral-100"
                                                        >
                                                            GRADO: {(
                                                                gradeGroup.grade
                                                                    .name ?? ''
                                                            ).toUpperCase()}
                                                            {#if gradeGroup.grade.code && gradeGroup.grade.code !== '—'}
                                                                <span
                                                                    class="font-semibold text-[#495057] dark:text-neutral-300"
                                                                >
                                                                    ({gradeGroup.grade.code.toUpperCase()})
                                                                </span>
                                                            {/if}
                                                        </span>
                                                        <span
                                                            class="text-[11px] font-normal uppercase text-[#6c757d]"
                                                        >
                                                            ({gradeGroup.rows
                                                                .length}
                                                            {gradeGroup.rows
                                                                .length === 1
                                                                ? 'SECCIÓN'
                                                                : 'SECCIONES'})
                                                        </span>
                                                    </button>
                                                </td>
                                                <td
                                                    class="px-3 py-1.5 text-right font-mono text-[12px] font-bold tabular-nums text-[#495057] dark:text-neutral-200"
                                                >
                                                    {gradeGroup.totalCapacity}
                                                </td>
                                                <td
                                                    class="px-3 py-1.5 text-right font-mono text-[12px] font-bold tabular-nums text-[#495057] dark:text-neutral-200"
                                                >
                                                    {gradeGroup.totalEnrolled}
                                                </td>
                                                <td
                                                    class="px-3 py-1.5 text-right font-mono text-[12px] font-bold tabular-nums text-[#008784] dark:text-teal-400"
                                                >
                                                    {gradeGroup.totalVacancies}
                                                </td>
                                                <td class="px-3 py-1.5"></td>
                                                <td
                                                    class="px-3 py-1.5 text-right"
                                                >
                                                    {#if canManage && lvlGroup.level.is_active !== false && gradeGroup.grade.is_active !== false}
                                                        <Link
                                                            href={toUrl(
                                                                institutionalRoutes.structure.classrooms.create(
                                                                    {
                                                                        query: {
                                                                            level_id:
                                                                                lvlGroup
                                                                                    .level
                                                                                    .id,
                                                                            ...(gradeGroup
                                                                                .grade
                                                                                .id
                                                                                ? {
                                                                                      grade_id:
                                                                                          gradeGroup
                                                                                              .grade
                                                                                              .id,
                                                                                  }
                                                                                : {}),
                                                                            grade: gradeGroup
                                                                                .grade
                                                                                .name,
                                                                        },
                                                                    },
                                                                ),
                                                            )}
                                                            title="Agregar sección a {gradeGroup
                                                                .grade.name}"
                                                            class="inline-flex rounded-[3px] p-1 text-[#6c757d] hover:bg-[#e9ecef] hover:text-[#00A09D] dark:hover:bg-neutral-800"
                                                        >
                                                            <Plus
                                                                class="h-3 w-3"
                                                            />
                                                        </Link>
                                                    {/if}
                                                </td>
                                            </tr>

                                            {#if isGradeOpen}
                                                {#each gradeGroup.rows as row (row.key)}
                                                    {@const enrolledCount =
                                                        row.section
                                                            .active_enrollments_count ??
                                                        0}
                                                    {@const cap =
                                                        row.section.capacity ??
                                                        30}
                                                    {@const vacancies =
                                                        Math.max(
                                                            0,
                                                            cap - enrolledCount,
                                                        )}
                                                    {@const spaceLabel =
                                                        formatPhysicalSpace(
                                                            row.section,
                                                        )}
                                                    <tr
                                                        class="group bg-white transition-colors hover:bg-[#f3f8f8] dark:bg-neutral-900 dark:hover:bg-neutral-800/60"
                                                    >
                                                        <td class="px-3 py-2">
                                                            <input
                                                                type="checkbox"
                                                                aria-label="Seleccionar sección {row
                                                                    .section
                                                                    .section}"
                                                                checked={selectedIds.has(
                                                                    row.section
                                                                        .id,
                                                                )}
                                                                onchange={() =>
                                                                    toggleSelectRow(
                                                                        row
                                                                            .section
                                                                            .id,
                                                                    )}
                                                                class="h-3.5 w-3.5 rounded-[2px] border-[#ced4da] accent-[#714B67]"
                                                            />
                                                        </td>
                                                        <th
                                                            scope="row"
                                                            class="py-2 pr-3 pl-7 font-bold whitespace-nowrap uppercase text-[#212529] dark:text-white"
                                                        >
                                                            SECCIÓN "{(
                                                                row.section
                                                                    .section ??
                                                                ''
                                                            ).toUpperCase()}"
                                                        </th>
                                                        <td
                                                            class="px-3 py-2 whitespace-nowrap uppercase text-[#495057] dark:text-neutral-300"
                                                        >
                                                            <span>
                                                                {(
                                                                    row.level
                                                                        .name ??
                                                                    ''
                                                                ).toUpperCase()}
                                                            </span>
                                                            <span
                                                                class="mx-1 text-[#adb5bd] dark:text-neutral-500"
                                                            >
                                                                /
                                                            </span>
                                                            <span
                                                                class="font-medium text-[#212529] dark:text-neutral-200"
                                                            >
                                                                {(
                                                                    row.grade
                                                                        .name ??
                                                                    ''
                                                                ).toUpperCase()}
                                                            </span>
                                                        </td>
                                                        <td
                                                            class="px-3 py-2 whitespace-nowrap uppercase"
                                                        >
                                                            {#if editingInlineShiftId === row.section.id}
                                                                <select
                                                                    aria-label="Cambiar turno"
                                                                    value={row
                                                                        .section
                                                                        .school_shift_id
                                                                        ? String(
                                                                              row
                                                                                  .section
                                                                                  .school_shift_id,
                                                                          )
                                                                        : ''}
                                                                    onchange={(
                                                                        e,
                                                                    ) =>
                                                                        handleInlineShiftChange(
                                                                            row.section,
                                                                            (
                                                                                e.currentTarget as HTMLSelectElement
                                                                            )
                                                                                .value,
                                                                        )}
                                                                    onblur={() =>
                                                                        (editingInlineShiftId =
                                                                            null)}
                                                                    class="rounded-[3px] border border-[#00A09D] bg-white px-2 py-0.5 text-xs uppercase focus:outline-none dark:bg-neutral-800"
                                                                >
                                                                    <option
                                                                        value=""
                                                                    >
                                                                        SIN
                                                                        TURNO
                                                                    </option>
                                                                    {#each shifts as sh (sh.id)}
                                                                        <option
                                                                            value={String(
                                                                                sh.id,
                                                                            )}
                                                                        >
                                                                            {(
                                                                                sh.name ??
                                                                                ''
                                                                            ).toUpperCase()}
                                                                            ({formatTimeShort(
                                                                                sh.start_time,
                                                                            )} - {formatTimeShort(
                                                                                sh.end_time,
                                                                            )})
                                                                        </option>
                                                                    {/each}
                                                                </select>
                                                            {:else}
                                                                <button
                                                                    type="button"
                                                                    disabled={!canManage ||
                                                                        updatingInlineId ===
                                                                            row
                                                                                .section
                                                                                .id}
                                                                    onclick={() => {
                                                                        if (
                                                                            canManage
                                                                        ) {
                                                                            editingInlineShiftId =
                                                                                row
                                                                                    .section
                                                                                    .id;
                                                                        }
                                                                    }}
                                                                    class="inline-flex items-center gap-1.5 text-left text-xs uppercase {canManage
                                                                        ? 'hover:text-[#00A09D]'
                                                                        : 'cursor-default'}"
                                                                >
                                                                    {#if updatingInlineId === row.section.id}
                                                                        <span
                                                                            class="text-[#6c757d]"
                                                                        >
                                                                            GUARDANDO...
                                                                        </span>
                                                                    {:else if row.section.shift}
                                                                        {#if isAfternoonOrNightShift(row.section.shift)}
                                                                            <span
                                                                                class="rounded-[3px] bg-[#eef2f6] px-2 py-0.5 text-[11px] font-semibold uppercase text-[#334155] dark:bg-neutral-800 dark:text-neutral-200"
                                                                            >
                                                                                {(
                                                                                    row
                                                                                        .section
                                                                                        .shift
                                                                                        .name ??
                                                                                    ''
                                                                                ).toUpperCase()}
                                                                            </span>
                                                                            <span
                                                                                class="text-[11px] text-[#6c757d]"
                                                                            >
                                                                                ({formatTimeShort(
                                                                                    row
                                                                                        .section
                                                                                        .shift
                                                                                        .start_time,
                                                                                )}
                                                                                -
                                                                                {formatTimeShort(
                                                                                    row
                                                                                        .section
                                                                                        .shift
                                                                                        .end_time,
                                                                                )})
                                                                            </span>
                                                                        {:else}
                                                                            <span
                                                                                class="text-[#495057] dark:text-neutral-300"
                                                                            >
                                                                                {(
                                                                                    row
                                                                                        .section
                                                                                        .shift
                                                                                        .name ??
                                                                                    ''
                                                                                ).toUpperCase()}
                                                                                ({formatTimeShort(
                                                                                    row
                                                                                        .section
                                                                                        .shift
                                                                                        .start_time,
                                                                                )}
                                                                                -
                                                                                {formatTimeShort(
                                                                                    row
                                                                                        .section
                                                                                        .shift
                                                                                        .end_time,
                                                                                )})
                                                                            </span>
                                                                        {/if}
                                                                    {:else}
                                                                        <span
                                                                            class="text-[#8f8f8f] underline decoration-dotted"
                                                                        >
                                                                            ASIGNAR
                                                                            TURNO
                                                                        </span>
                                                                    {/if}
                                                                </button>
                                                            {/if}
                                                        </td>
                                                        <td
                                                            class="px-3 py-2 whitespace-nowrap uppercase text-[#495057] dark:text-neutral-300"
                                                        >
                                                            {#if spaceLabel}
                                                                <span
                                                                    class="inline-flex items-center gap-1.5"
                                                                >
                                                                    <Building2
                                                                        aria-hidden="true"
                                                                        class="h-3.5 w-3.5 shrink-0 text-[#868e96]"
                                                                    />
                                                                    <span>
                                                                        {spaceLabel}
                                                                    </span>
                                                                </span>
                                                            {:else if canManage}
                                                                <Link
                                                                    href={toUrl(
                                                                        institutionalRoutes.structure.classrooms.edit(
                                                                            {
                                                                                classroom:
                                                                                    row
                                                                                        .section
                                                                                        .id,
                                                                            },
                                                                        ),
                                                                    )}
                                                                    class="text-[11px] text-[#adb5bd] hover:text-[#00A09D]"
                                                                >
                                                                    — SIN
                                                                    ESPACIO
                                                                </Link>
                                                            {:else}
                                                                <span
                                                                    class="text-[11px] text-[#adb5bd]"
                                                                >
                                                                    — SIN
                                                                    ESPACIO
                                                                </span>
                                                            {/if}
                                                        </td>
                                                        <td
                                                            class="px-3 py-2 text-right font-mono text-[12px] tabular-nums text-[#495057] dark:text-neutral-300"
                                                        >
                                                            {cap}
                                                        </td>
                                                        <td
                                                            class="px-3 py-2 text-right font-mono text-[12px] tabular-nums text-[#212529] dark:text-neutral-200"
                                                        >
                                                            {enrolledCount}
                                                        </td>
                                                        <td
                                                            class="px-3 py-2 text-right font-mono text-[12px] font-bold tabular-nums {vacancies ===
                                                            0
                                                                ? 'text-[#dc3545] dark:text-rose-400'
                                                                : 'text-[#16a34a] dark:text-emerald-400'}"
                                                        >
                                                            {vacancies}
                                                        </td>
                                                        <td
                                                            class="px-3 py-2 text-center whitespace-nowrap"
                                                        >
                                                            {#if row.section.is_active === false}
                                                                <span
                                                                    class="inline-flex items-center gap-1 rounded-[4px] bg-[#e9ecef] px-2 py-0.5 text-[10.5px] font-semibold uppercase text-[#6c757d]"
                                                                >
                                                                    <span
                                                                        aria-hidden="true"
                                                                        class="h-1.5 w-1.5 rounded-full bg-[#6c757d]"
                                                                    ></span>
                                                                    INACTIVA
                                                                </span>
                                                            {:else if row.section.status === 'ENROLLING'}
                                                                <span
                                                                    class="inline-flex items-center gap-1 rounded-[4px] bg-[#fef3c7] px-2 py-0.5 text-[10.5px] font-semibold uppercase text-[#92400e] dark:bg-amber-950/60 dark:text-amber-300"
                                                                >
                                                                    <span
                                                                        aria-hidden="true"
                                                                        class="h-1.5 w-1.5 rounded-full bg-[#d97706]"
                                                                    ></span>
                                                                    EN MATRÍCULA
                                                                </span>
                                                            {:else if vacancies === 0}
                                                                <span
                                                                    class="inline-flex items-center gap-1 rounded-[4px] bg-[#fde8e8] px-2 py-0.5 text-[10.5px] font-semibold uppercase text-[#c81e1e] dark:bg-rose-950/60 dark:text-rose-300"
                                                                >
                                                                    <span
                                                                        aria-hidden="true"
                                                                        class="h-1.5 w-1.5 rounded-full bg-[#e02424]"
                                                                    ></span>
                                                                    COMPLETO
                                                                </span>
                                                            {:else}
                                                                <span
                                                                    class="inline-flex items-center gap-1 rounded-[4px] bg-[#def7ec] px-2 py-0.5 text-[10.5px] font-semibold uppercase text-[#046c4e] dark:bg-emerald-950/60 dark:text-emerald-300"
                                                                >
                                                                    <span
                                                                        aria-hidden="true"
                                                                        class="h-1.5 w-1.5 rounded-full bg-[#0e9f6e]"
                                                                    ></span>
                                                                    {vacancies}
                                                                    {vacancies ===
                                                                    1
                                                                        ? 'LIBRE'
                                                                        : 'LIBRES'}
                                                                </span>
                                                            {/if}
                                                        </td>
                                                        <td
                                                            class="px-3 py-2 text-right whitespace-nowrap"
                                                        >
                                                            {#if canManage}
                                                                <div
                                                                    class="inline-flex items-center justify-end gap-0.5"
                                                                >
                                                                    <Link
                                                                        href={toUrl(
                                                                            institutionalRoutes.structure.classrooms.edit(
                                                                                {
                                                                                    classroom:
                                                                                        row
                                                                                            .section
                                                                                            .id,
                                                                                },
                                                                            ),
                                                                        )}
                                                                        title="Editar sección"
                                                                        class="rounded-[3px] p-1 text-[#868e96] hover:bg-[#e9ecef] hover:text-[#212529] dark:hover:bg-neutral-800 dark:hover:text-white"
                                                                    >
                                                                        <Pencil
                                                                            class="h-3.5 w-3.5"
                                                                        />
                                                                    </Link>
                                                                    <button
                                                                        type="button"
                                                                        onclick={() =>
                                                                            (deletingClassroom =
                                                                                row.section)}
                                                                        title="Eliminar sección"
                                                                        class="rounded-[3px] p-1 text-[#adb5bd] opacity-0 transition group-hover:opacity-100 focus:opacity-100 hover:bg-rose-50 hover:text-rose-600"
                                                                    >
                                                                        <Trash2
                                                                            class="h-3.5 w-3.5"
                                                                        />
                                                                    </button>
                                                                </div>
                                                            {/if}
                                                        </td>
                                                    </tr>
                                                {/each}
                                            {/if}
                                        {/each}
                                    {/if}
                                {:else}
                                    <tr>
                                        <td
                                            colspan="10"
                                            class="px-4 py-14 text-center text-xs uppercase text-[#6c757d]"
                                        >
                                            NO SE ENCONTRARON SECCIONES NI AULAS
                                            PARA LOS FILTROS SELECCIONADOS.
                                            {#if hasActiveFilters}
                                                <button
                                                    type="button"
                                                    onclick={() => {
                                                        searchQuery = '';
                                                        selectedLevelId = null;
                                                        selectedShiftFilter =
                                                            '';
                                                    }}
                                                    class="ml-2 font-semibold uppercase text-[#00A09D] hover:underline"
                                                >
                                                    LIMPIAR FILTROS
                                                </button>
                                            {/if}
                                        </td>
                                    </tr>
                                {/each}
                            {:else}
                                <!-- Flat Paginated Table View -->
                                {#each paginatedRows as row (row.key)}
                                    {@const accent = getLevelAccent(
                                        row.level.code,
                                        row.levelIndex,
                                    )}
                                    {@const enrolledCount =
                                        row.section.active_enrollments_count ??
                                        0}
                                    {@const cap = row.section.capacity ?? 30}
                                    {@const vacancies = Math.max(
                                        0,
                                        cap - enrolledCount,
                                    )}
                                    {@const spaceLabel = formatPhysicalSpace(
                                        row.section,
                                    )}
                                    <tr
                                        class="group even:bg-[#fcfcfc] hover:bg-[#f3f8f8] dark:even:bg-neutral-900/60 dark:hover:bg-neutral-800/60"
                                    >
                                        <td class="px-3 py-2">
                                            <input
                                                type="checkbox"
                                                aria-label="Seleccionar sección {row
                                                    .section.section}"
                                                checked={selectedIds.has(
                                                    row.section.id,
                                                )}
                                                onchange={() =>
                                                    toggleSelectRow(
                                                        row.section.id,
                                                    )}
                                                class="h-3.5 w-3.5 rounded-[2px] border-[#ced4da] accent-[#714B67]"
                                            />
                                        </td>
                                        <th
                                            scope="row"
                                            class="px-3 py-2 font-bold whitespace-nowrap uppercase text-[#212529] dark:text-white"
                                        >
                                            <div
                                                class="flex items-center gap-2"
                                            >
                                                <span
                                                    aria-hidden="true"
                                                    class="h-2 w-2 shrink-0 {accent.dot}"
                                                ></span>
                                                <span>
                                                    SECCIÓN "{(
                                                        row.section.section ??
                                                        ''
                                                    ).toUpperCase()}"
                                                </span>
                                            </div>
                                        </th>
                                        <td
                                            class="px-3 py-2 whitespace-nowrap uppercase"
                                        >
                                            <div
                                                class="inline-flex items-center gap-1.5"
                                            >
                                                <span
                                                    class="inline-flex border px-2 py-0.5 text-[10.5px] font-semibold uppercase {accent.tag}"
                                                >
                                                    {(
                                                        row.level.name ?? ''
                                                    ).toUpperCase()}
                                                </span>
                                                <span
                                                    class="text-[#adb5bd] dark:text-neutral-500"
                                                >
                                                    /
                                                </span>
                                                <span
                                                    class="font-semibold text-[#212529] dark:text-white"
                                                >
                                                    {(
                                                        row.grade.name ?? ''
                                                    ).toUpperCase()}
                                                </span>
                                            </div>
                                        </td>
                                        <td
                                            class="px-3 py-2 whitespace-nowrap uppercase text-[#495057] dark:text-neutral-300"
                                        >
                                            {#if row.section.shift}
                                                {(
                                                    row.section.shift.name ?? ''
                                                ).toUpperCase()} ({formatTimeShort(
                                                    row.section.shift
                                                        .start_time,
                                                )} - {formatTimeShort(
                                                    row.section.shift.end_time,
                                                )})
                                            {:else}
                                                —
                                            {/if}
                                        </td>
                                        <td
                                            class="px-3 py-2 whitespace-nowrap uppercase text-[#495057] dark:text-neutral-300"
                                        >
                                            {spaceLabel || '—'}
                                        </td>
                                        <td
                                            class="px-3 py-2 text-right font-mono text-[12px] tabular-nums text-[#495057] dark:text-neutral-300"
                                        >
                                            {cap}
                                        </td>
                                        <td
                                            class="px-3 py-2 text-right font-mono text-[12px] tabular-nums text-[#212529] dark:text-neutral-200"
                                        >
                                            {enrolledCount}
                                        </td>
                                        <td
                                            class="px-3 py-2 text-right font-mono text-[12px] font-bold tabular-nums {vacancies ===
                                            0
                                                ? 'text-[#dc3545]'
                                                : 'text-[#16a34a]'}"
                                        >
                                            {vacancies}
                                        </td>
                                        <td
                                            class="px-3 py-2 text-center whitespace-nowrap"
                                        >
                                            {#if row.section.is_active === false}
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-[4px] bg-[#e9ecef] px-2 py-0.5 text-[10.5px] font-semibold uppercase text-[#6c757d]"
                                                >
                                                    INACTIVA
                                                </span>
                                            {:else if row.section.status === 'ENROLLING'}
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-[4px] bg-[#fef3c7] px-2 py-0.5 text-[10.5px] font-semibold uppercase text-[#92400e] dark:bg-amber-950/60 dark:text-amber-300"
                                                >
                                                    ● EN MATRÍCULA
                                                </span>
                                            {:else if vacancies === 0}
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-[4px] bg-[#fde8e8] px-2 py-0.5 text-[10.5px] font-semibold uppercase text-[#c81e1e]"
                                                >
                                                    ● COMPLETO
                                                </span>
                                            {:else}
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-[4px] bg-[#def7ec] px-2 py-0.5 text-[10.5px] font-semibold uppercase text-[#046c4e]"
                                                >
                                                    ● {vacancies}
                                                    {vacancies === 1
                                                        ? 'LIBRE'
                                                        : 'LIBRES'}
                                                </span>
                                            {/if}
                                        </td>
                                        <td
                                            class="px-3 py-2 text-right whitespace-nowrap"
                                        >
                                            {#if canManage}
                                                <div
                                                    class="inline-flex items-center justify-end gap-0.5"
                                                >
                                                    <Link
                                                        href={toUrl(
                                                            institutionalRoutes.structure.classrooms.edit(
                                                                {
                                                                    classroom:
                                                                        row
                                                                            .section
                                                                            .id,
                                                                },
                                                            ),
                                                        )}
                                                        title="Editar sección"
                                                        class="rounded-[3px] p-1 text-[#868e96] hover:bg-[#e9ecef] hover:text-[#212529]"
                                                    >
                                                        <Pencil
                                                            class="h-3.5 w-3.5"
                                                        />
                                                    </Link>
                                                    <button
                                                        type="button"
                                                        onclick={() =>
                                                            (deletingClassroom =
                                                                row.section)}
                                                        title="Eliminar sección"
                                                        class="rounded-[3px] p-1 text-[#868e96] hover:bg-rose-50 hover:text-rose-600"
                                                    >
                                                        <Trash2
                                                            class="h-3.5 w-3.5"
                                                        />
                                                    </button>
                                                </div>
                                            {/if}
                                        </td>
                                    </tr>
                                {:else}
                                    <tr>
                                        <td
                                            colspan="10"
                                            class="px-4 py-14 text-center text-xs uppercase text-[#6c757d]"
                                        >
                                            NO SE ENCONTRARON AULAS.
                                        </td>
                                    </tr>
                                {/each}
                            {/if}
                        </tbody>

                        <!-- Sticky Global Summary Row (Odoo Total Global) -->
                        {#if allClassrooms.length > 0}
                            <tfoot class="sticky bottom-0 z-10">
                                <tr
                                    class="border-t-2 border-[#ced4da] bg-[#f1f3f5] text-[12px] font-bold uppercase text-[#212529] shadow-[0_-1px_3px_rgba(0,0,0,0.04)] dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                >
                                    <td class="px-3 py-2.5"></td>
                                    <td colspan="4" class="px-3 py-2.5">
                                        TOTAL GLOBAL: {hierarchy.length}
                                        {hierarchy.length === 1
                                            ? 'NIVEL'
                                            : 'NIVELES'} · {totalGradesCount}
                                        {totalGradesCount === 1
                                            ? 'GRADO'
                                            : 'GRADOS'} · {enabledSectionsCount}
                                        {enabledSectionsCount === 1
                                            ? 'SECCIÓN HABILITADA'
                                            : 'SECCIONES HABILITADAS'}
                                    </td>
                                    <td
                                        class="px-3 py-2.5 text-right font-mono text-[12.5px] font-bold tabular-nums"
                                    >
                                        {totalCapacity.toLocaleString('es-PE')}
                                    </td>
                                    <td
                                        class="px-3 py-2.5 text-right font-mono text-[12.5px] font-bold tabular-nums"
                                    >
                                        {totalEnrollments.toLocaleString(
                                            'es-PE',
                                        )}
                                    </td>
                                    <td
                                        class="px-3 py-2.5 text-right font-mono text-[12.5px] font-bold tabular-nums text-[#008784] dark:text-teal-400"
                                    >
                                        {totalVacancies.toLocaleString('es-PE')}
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        <span
                                            class="inline-flex items-center rounded-[4px] border border-[#cbd5e1] bg-[#e2e8f0] px-2.5 py-0.5 text-[10.5px] font-bold uppercase tabular-nums text-[#1e293b] dark:border-neutral-600 dark:bg-neutral-700 dark:text-neutral-100"
                                        >
                                            {globalOccupancyPct}% AFORO TOTAL
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5"></td>
                                </tr>
                            </tfoot>
                        {/if}
                    </table>
                </div>
            </div>
        {:else}
            <!-- Kanban Cards View -->
            <div
                class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 md:px-5"
            >
                {#each sortedRows as row (row.key)}
                    {@const accent = getLevelAccent(
                        row.level.code,
                        row.levelIndex,
                    )}
                    {@const enrolledCount =
                        row.section.active_enrollments_count ?? 0}
                    {@const cap = row.section.capacity ?? 30}
                    {@const vacancies = Math.max(0, cap - enrolledCount)}
                    {@const spaceLabel = formatPhysicalSpace(row.section)}
                    <article
                        class="flex flex-col justify-between border border-[#dee2e6] border-l-[3px] {accent.borderLeft} bg-white p-3.5 uppercase shadow-[0_1px_2px_rgba(0,0,0,0.04)] dark:border-neutral-800 dark:bg-neutral-900"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <h3
                                    class="text-[13px] font-bold uppercase text-[#212529] dark:text-white"
                                >
                                    {(row.grade.name ?? '').toUpperCase()}
                                    <span class="text-[#00A09D]">
                                        · SEC. "{(
                                            row.section.section ?? ''
                                        ).toUpperCase()}"
                                    </span>
                                </h3>
                                <span
                                    class="border px-1.5 py-0.5 text-[10px] font-semibold uppercase {accent.tag}"
                                >
                                    {(row.level.name ?? '').toUpperCase()}
                                </span>
                            </div>
                            <div
                                class="mt-2.5 space-y-1 text-xs uppercase text-[#6c757d] dark:text-neutral-400"
                            >
                                {#if row.section.shift}
                                    <p class="flex items-center gap-1.5">
                                        <Clock
                                            class="h-3.5 w-3.5 text-[#714B67]"
                                        />
                                        {(
                                            row.section.shift.name ?? ''
                                        ).toUpperCase()} ({formatTimeShort(
                                            row.section.shift.start_time,
                                        )} - {formatTimeShort(
                                            row.section.shift.end_time,
                                        )})
                                    </p>
                                {/if}
                                {#if spaceLabel}
                                    <p class="flex items-center gap-1.5">
                                        <Building2 class="h-3.5 w-3.5" />
                                        {spaceLabel}
                                    </p>
                                {/if}
                                <p class="flex items-center gap-1.5">
                                    <Users class="h-3.5 w-3.5" />
                                    MATRÍCULA: {enrolledCount} / {cap} · VACANTES:
                                    <strong
                                        class={vacancies === 0
                                            ? 'text-[#dc3545]'
                                            : 'text-[#16a34a]'}
                                    >
                                        {vacancies}
                                    </strong>
                                </p>
                            </div>
                        </div>
                        <div
                            class="mt-3 flex items-center justify-between border-t border-[#eceef0] pt-2 dark:border-neutral-800"
                        >
                            {#if row.section.is_active === false}
                                <span
                                    class="rounded-[3px] bg-[#e9ecef] px-2 py-0.5 text-[10px] font-semibold text-[#6c757d]"
                                >
                                    ● INACTIVA
                                </span>
                            {:else if row.section.status === 'ENROLLING'}
                                <span
                                    class="rounded-[3px] bg-[#fef3c7] px-2 py-0.5 text-[10px] font-semibold text-[#92400e] dark:bg-amber-950/60 dark:text-amber-300"
                                >
                                    ● EN MATRÍCULA
                                </span>
                            {:else if vacancies === 0}
                                <span
                                    class="rounded-[3px] bg-[#fde8e8] px-2 py-0.5 text-[10px] font-semibold text-[#c81e1e]"
                                >
                                    ● COMPLETO
                                </span>
                            {:else}
                                <span
                                    class="rounded-[3px] bg-[#def7ec] px-2 py-0.5 text-[10px] font-semibold text-[#046c4e]"
                                >
                                    ● {vacancies}
                                    {vacancies === 1 ? 'LIBRE' : 'LIBRES'}
                                </span>
                            {/if}

                            {#if canManage}
                                <div class="flex gap-1">
                                    <Link
                                        href={toUrl(
                                            institutionalRoutes.structure.classrooms.edit(
                                                {
                                                    classroom: row.section.id,
                                                },
                                            ),
                                        )}
                                        class="px-2 py-0.5 text-[11px] font-semibold uppercase text-[#00A09D] hover:bg-[#e6f6f5]"
                                    >
                                        EDITAR
                                    </Link>
                                    <button
                                        type="button"
                                        onclick={() =>
                                            (deletingClassroom = row.section)}
                                        class="px-2 py-0.5 text-[11px] font-semibold uppercase text-rose-600 hover:bg-rose-50"
                                    >
                                        ELIMINAR
                                    </button>
                                </div>
                            {/if}
                        </div>
                    </article>
                {/each}
            </div>
        {/if}
    </div>

    <!-- Odoo 13 Enterprise Bottom Status Bar -->
    <footer
        class="shrink-0 border-t border-[#dee2e6] bg-[#f8f9fa] px-4 py-2 text-[11.5px] uppercase text-[#6c757d] md:px-5 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400"
    >
        <div
            class="flex flex-col gap-1.5 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <span class="inline-flex items-center gap-1.5">
                    <CheckCircle2 class="h-3.5 w-3.5 text-[#16a34a]" />
                    <span>ESTRUCTURA ACADÉMICA ACTIVA</span>
                </span>
                <span aria-hidden="true" class="text-[#ced4da]">|</span>
                <span>
                    ESPACIOS FÍSICOS ASIGNADOS:
                    <strong class="text-[#212529] dark:text-white">
                        {assignedSpaceCount} / {allClassrooms.length} AULAS ({allClassrooms.length >
                        0
                            ? Math.round(
                                  (assignedSpaceCount / allClassrooms.length) *
                                      100,
                              )
                            : 0}%)
                    </strong>
                </span>
            </div>

            <div class="font-medium text-[#6c757d]">
                GESTIÓN INSTITUCIONAL · MÓDULO DE ESTRUCTURA ACADÉMICA
            </div>
        </div>
    </footer>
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
    class="m-auto w-[calc(100%-1.5rem)] max-w-md rounded-[6px] border border-[#ced4da] bg-white p-0 text-left uppercase shadow-2xl dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100"
>
    <div>
        <div
            class="flex items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div class="flex items-center gap-2 text-rose-600">
                <AlertTriangle aria-hidden="true" class="h-4 w-4" />
                <h1 id="delete-classroom-title" class="text-sm font-bold uppercase">
                    ELIMINAR SECCIÓN / AULA
                </h1>
            </div>
            <button
                type="button"
                aria-label="Cerrar confirmación"
                disabled={isDeleting}
                onclick={() => (deletingClassroom = null)}
                class="rounded-[4px] p-1 text-[#6c757d] hover:bg-[#e9ecef] hover:text-[#212529] dark:hover:bg-neutral-800"
            >
                <X class="h-4 w-4" />
            </button>
        </div>
        <div class="p-5 text-xs uppercase">
            <p class="text-[#212529] dark:text-neutral-200">
                ¿CONFIRMA ELIMINAR
                <strong>
                    {(deletingClassroom?.grade ?? '').toUpperCase()} - SECCIÓN "{(
                        deletingClassroom?.section ?? ''
                    ).toUpperCase()}"
                </strong>?
            </p>
            <div
                class="mt-4 flex gap-2 border-t border-[#dee2e6] pt-3.5 dark:border-neutral-800"
            >
                <button
                    type="button"
                    {...{ autofocus: true } as Record<string, boolean>}
                    disabled={isDeleting}
                    onclick={() => (deletingClassroom = null)}
                    class="rounded-[4px] border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-semibold uppercase text-[#495057] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    CANCELAR
                </button>
                <button
                    type="button"
                    disabled={isDeleting}
                    onclick={confirmDelete}
                    class="rounded-[4px] bg-rose-600 px-3.5 py-1.5 text-xs font-bold uppercase text-white hover:bg-rose-700 disabled:opacity-60"
                >
                    {isDeleting ? 'ELIMINANDO...' : 'ELIMINAR SECCIÓN'}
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
        font-size: 0.7rem;
        opacity: 0.4;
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
