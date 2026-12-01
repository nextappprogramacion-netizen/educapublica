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
    import { Link, page, router, useForm } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import Building2 from '@lucide/svelte/icons/building-2';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Clock from '@lucide/svelte/icons/clock';
    import DoorOpen from '@lucide/svelte/icons/door-open';
    import ExternalLink from '@lucide/svelte/icons/external-link';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import Filter from '@lucide/svelte/icons/filter';
    import FolderTree from '@lucide/svelte/icons/folder-tree';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Layers from '@lucide/svelte/icons/layers';
    import LayoutGrid from '@lucide/svelte/icons/layout-grid';
    import List from '@lucide/svelte/icons/list';
    import Minimize2 from '@lucide/svelte/icons/minimize-2';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import Search from '@lucide/svelte/icons/search';
    import Settings from '@lucide/svelte/icons/settings';
    import Shapes from '@lucide/svelte/icons/shapes';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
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
    } from '@/types/institutional';

    let {
        hierarchy = [],
        levels = [],
    }: {
        hierarchy: EducationalLevel[];
        levels: EducationalLevel[];
    } = $props();

    let searchQuery = $state<string>('');
    let selectedLevelId = $state<number | null>(null);
    let viewMode = $state<'grouped' | 'kanban' | 'flat'>('grouped');
    let showActionMenu = $state<boolean>(false);

    const collapsedLevels = new SvelteSet<number>();
    const selectedGradeIds = new SvelteSet<number>();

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

    let showModal = $state<boolean>(false);
    let editingGrade = $state<Grade | null>(null);
    const form = useForm({
        educational_level_id: 0,
        name: '',
        code: '',
        display_order: 10,
        is_active: true,
    });

    let deletingGrade = $state<Grade | null>(null);
    let isDeleting = $state<boolean>(false);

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

    function inferCnebCycle(
        level: EducationalLevel,
        grade: Grade,
        idxInLevel: number,
    ): string {
        const lvlCode = (level.code ?? '').toUpperCase();
        const lvlName = (level.name ?? '').toUpperCase();
        const gName = (grade.name ?? '').toUpperCase();

        if (lvlCode.includes('INI') || lvlName.includes('INICIAL')) {
            return gName.includes('CUNA') && !gName.includes('3')
                ? 'Ciclo I'
                : 'Ciclo II';
        }
        if (lvlCode.includes('PRI') || lvlName.includes('PRIMARIA')) {
            if (
                gName.startsWith('1') ||
                gName.startsWith('2') ||
                gName.includes('PRIMER') ||
                gName.includes('SEGUND')
            ) {
                return 'Ciclo III';
            }
            if (
                gName.startsWith('3') ||
                gName.startsWith('4') ||
                gName.includes('TERCER') ||
                gName.includes('CUART')
            ) {
                return 'Ciclo IV';
            }
            if (
                gName.startsWith('5') ||
                gName.startsWith('6') ||
                gName.includes('QUINT') ||
                gName.includes('SEXT')
            ) {
                return 'Ciclo V';
            }
            if (idxInLevel < 2) return 'Ciclo III';
            if (idxInLevel < 4) return 'Ciclo IV';
            return 'Ciclo V';
        }
        if (lvlCode.includes('SEC') || lvlName.includes('SECUNDARIA')) {
            if (
                gName.startsWith('1') ||
                gName.startsWith('2') ||
                gName.includes('PRIMER') ||
                gName.includes('SEGUND')
            ) {
                return 'Ciclo VI';
            }
            return 'Ciclo VII';
        }
        return `Orden #${grade.display_order ?? idxInLevel + 1}`;
    }

    function getLevelCategory(
        level: EducationalLevel,
        index: number,
    ): 'initial' | 'primary' | 'secondary' {
        const normalized =
            `${level.code ?? ''} ${level.name ?? ''}`.toUpperCase();
        if (normalized.includes('INI')) return 'initial';
        if (normalized.includes('PRI')) return 'primary';
        if (normalized.includes('SEC')) return 'secondary';
        if (index === 0) return 'initial';
        if (index === 1) return 'primary';
        return 'secondary';
    }

    function getLevelBadgeClass(
        category: 'initial' | 'primary' | 'secondary',
    ): string {
        if (category === 'initial') {
            return 'bg-[#e6f6f5] text-[#007a78] border-[#b3e5e4] dark:bg-teal-950/60 dark:text-teal-300 dark:border-teal-800';
        }
        if (category === 'primary') {
            return 'bg-[#f4eef2] text-[#714B67] border-[#dcccd7] dark:bg-purple-950/60 dark:text-purple-300 dark:border-purple-800';
        }
        return 'bg-[#eaf2fd] text-[#1f5db0] border-[#c5dbf8] dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800';
    }

    function formatTimeShort(time?: string | null): string {
        return time ? time.substring(0, 5) : '';
    }

    function summarizeGradeShifts(sections: Classroom[]): string {
        const seen = new Map<number, string>();
        let hasUnassigned = false;
        for (const sec of sections) {
            if (sec.shift) {
                const start = formatTimeShort(sec.shift.start_time);
                const end = formatTimeShort(sec.shift.end_time);
                const label =
                    start && end
                        ? `${sec.shift.name} (${start}-${end})`
                        : sec.shift.name;
                seen.set(sec.shift.id, label);
            } else {
                hasUnassigned = true;
            }
        }
        if (seen.size === 0) {
            return sections.length === 0 ? 'Sin secciones' : 'Sin turno asignado';
        }
        const list = [...seen.values()].join(' · ');
        return hasUnassigned ? `${list} · S/T` : list;
    }

    type GradeRow = {
        level: EducationalLevel;
        levelIndex: number;
        category: 'initial' | 'primary' | 'secondary';
        grade: Grade;
        cycle: string;
        sections: Classroom[];
        sectionLetters: string;
        shiftsSummary: string;
        enrolled: number;
        capacity: number;
        vacancies: number;
        occupancyPct: number;
    };

    type LevelGroup = {
        level: EducationalLevel;
        levelIndex: number;
        category: 'initial' | 'primary' | 'secondary';
        rows: GradeRow[];
        sectionsCount: number;
        totalEnrolled: number;
        totalCapacity: number;
        occupancyPct: number;
    };

    const allClassrooms = $derived.by(() => {
        const list: Classroom[] = [];
        for (const lvl of hierarchy) list.push(...getLevelClassrooms(lvl));
        return list;
    });

    const totalGradesCount = $derived(
        hierarchy.reduce((acc, l) => acc + (l.grades?.length ?? 0), 0),
    );
    const activeGradesCount = $derived(
        hierarchy.reduce(
            (acc, l) =>
                acc +
                (l.grades ?? []).filter((g) => g.is_active !== false).length,
            0,
        ),
    );
    const enabledSectionsCount = $derived(
        allClassrooms.filter((c) => c.is_active !== false).length,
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
    const globalOccupancyPct = $derived(
        totalCapacity > 0
            ? Number(((totalEnrollments / totalCapacity) * 100).toFixed(1))
            : 0,
    );
    const shiftsAssignedSectionsPct = $derived(
        allClassrooms.length > 0
            ? Math.round(
                  (allClassrooms.filter((c) => Boolean(c.school_shift_id))
                      .length /
                      allClassrooms.length) *
                      100,
              )
            : 0,
    );

    const selectedLevelObj = $derived(
        selectedLevelId
            ? hierarchy.find((l) => l.id === selectedLevelId) ?? null
            : null,
    );

    const filteredRows = $derived.by((): GradeRow[] => {
        const q = searchQuery.trim().toLowerCase();
        const rows: GradeRow[] = [];

        hierarchy.forEach((level, levelIndex) => {
            if (selectedLevelId !== null && level.id !== selectedLevelId) {
                return;
            }
            const category = getLevelCategory(level, levelIndex);
            const levelGrades = level.grades ?? [];

            levelGrades.forEach((grade, idxInLevel) => {
                const sections = getGradeClassrooms(level, grade);
                const sectionLetters = sections.map((s) => s.section).join(', ');
                const shiftsSummary = summarizeGradeShifts(sections);
                const cycle = inferCnebCycle(level, grade, idxInLevel);

                if (q) {
                    const match =
                        grade.name.toLowerCase().includes(q) ||
                        grade.code.toLowerCase().includes(q) ||
                        level.name.toLowerCase().includes(q) ||
                        cycle.toLowerCase().includes(q) ||
                        sectionLetters.toLowerCase().includes(q) ||
                        shiftsSummary.toLowerCase().includes(q);
                    if (!match) return;
                }

                const capacity = sections.reduce(
                    (acc, c) => acc + (c.capacity ?? 30),
                    0,
                );
                const enrolled = sections.reduce(
                    (acc, c) => acc + (c.active_enrollments_count ?? 0),
                    0,
                );
                const vacancies = Math.max(0, capacity - enrolled);
                const occupancyPct =
                    capacity > 0
                        ? Number(((enrolled / capacity) * 100).toFixed(1))
                        : 0;

                rows.push({
                    level,
                    levelIndex,
                    category,
                    grade,
                    cycle,
                    sections,
                    sectionLetters,
                    shiftsSummary,
                    enrolled,
                    capacity,
                    vacancies,
                    occupancyPct,
                });
            });
        });

        return rows;
    });

    const groupedLevels = $derived.by((): LevelGroup[] => {
        const map = new Map<number, LevelGroup>();

        for (const row of filteredRows) {
            let group = map.get(row.level.id);
            if (!group) {
                group = {
                    level: row.level,
                    levelIndex: row.levelIndex,
                    category: row.category,
                    rows: [],
                    sectionsCount: 0,
                    totalEnrolled: 0,
                    totalCapacity: 0,
                    occupancyPct: 0,
                };
                map.set(row.level.id, group);
            }
            group.rows.push(row);
            group.sectionsCount += row.sections.length;
            group.totalEnrolled += row.enrolled;
            group.totalCapacity += row.capacity;
        }

        const list = [...map.values()];
        for (const g of list) {
            g.occupancyPct =
                g.totalCapacity > 0
                    ? Number(
                          ((g.totalEnrolled / g.totalCapacity) * 100).toFixed(
                              1,
                          ),
                      )
                    : 0;
        }
        return list;
    });

    const expandedGroupsCount = $derived(
        groupedLevels.filter((g) => !collapsedLevels.has(g.level.id)).length,
    );
    const allGroupsCollapsed = $derived(
        groupedLevels.length > 0 && expandedGroupsCount === 0,
    );

    const allVisibleSelected = $derived(
        filteredRows.length > 0 &&
            filteredRows.every((r) => selectedGradeIds.has(r.grade.id)),
    );

    function toggleLevelCollapse(levelId: number) {
        if (collapsedLevels.has(levelId)) collapsedLevels.delete(levelId);
        else collapsedLevels.add(levelId);
    }

    function toggleAllLevelsCollapse() {
        if (allGroupsCollapsed) {
            collapsedLevels.clear();
        } else {
            for (const g of groupedLevels) {
                collapsedLevels.add(g.level.id);
            }
        }
        showActionMenu = false;
    }

    function toggleSelectAllVisible() {
        if (allVisibleSelected) {
            for (const r of filteredRows) selectedGradeIds.delete(r.grade.id);
        } else {
            for (const r of filteredRows) selectedGradeIds.add(r.grade.id);
        }
    }

    function isLevelGroupSelected(group: LevelGroup): boolean {
        return (
            group.rows.length > 0 &&
            group.rows.every((r) => selectedGradeIds.has(r.grade.id))
        );
    }

    function toggleSelectLevelGroup(group: LevelGroup) {
        if (isLevelGroupSelected(group)) {
            for (const r of group.rows) selectedGradeIds.delete(r.grade.id);
        } else {
            for (const r of group.rows) selectedGradeIds.add(r.grade.id);
        }
    }

    function toggleSelectGrade(gradeId: number) {
        if (selectedGradeIds.has(gradeId)) selectedGradeIds.delete(gradeId);
        else selectedGradeIds.add(gradeId);
    }

    function handleWindowKeydown(e: KeyboardEvent) {
        if (e.key !== 'Escape') return;
        if (showActionMenu) showActionMenu = false;
        else if (deletingGrade && !isDeleting) deletingGrade = null;
        else if (showModal && !form.processing) showModal = false;
    }

    function openCreate(levelId?: number) {
        editingGrade = null;
        form.clearErrors();
        const targetLevelId =
            levelId ?? selectedLevelId ?? levels[0]?.id ?? hierarchy[0]?.id ?? 0;
        const levelGrades =
            hierarchy.find((l) => l.id === targetLevelId)?.grades ?? [];
        form.educational_level_id = targetLevelId;
        form.name = '';
        form.code = '';
        form.display_order =
            levelGrades.length > 0
                ? Math.max(...levelGrades.map((g) => g.display_order ?? 0)) + 10
                : 10;
        form.is_active = true;
        showModal = true;
    }

    function openEdit(grade: Grade) {
        editingGrade = grade;
        form.clearErrors();
        form.educational_level_id = grade.educational_level_id;
        form.name = (grade.name || '').toUpperCase();
        form.code = (grade.code || '').toUpperCase();
        form.display_order = grade.display_order ?? 10;
        form.is_active = grade.is_active !== false;
        showModal = true;
    }

    function handleSave(e: Event) {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            name: data.name.trim().toUpperCase(),
            code: data.code.trim().toUpperCase(),
        }));
        if (editingGrade) {
            form.put(
                toUrl(
                    institutionalRoutes.grades.update({
                        grade: editingGrade.id,
                    }),
                ),
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        showModal = false;
                        editingGrade = null;
                    },
                },
            );
        } else {
            form.post(toUrl(institutionalRoutes.grades.store()), {
                preserveScroll: true,
                onSuccess: () => {
                    showModal = false;
                    form.reset();
                },
            });
        }
    }

    function confirmDelete() {
        if (!deletingGrade) return;
        isDeleting = true;
        router.delete(
            toUrl(
                institutionalRoutes.grades.destroy({ grade: deletingGrade.id }),
            ),
            {
                preserveScroll: true,
                onSuccess: () => {
                    deletingGrade = null;
                },
                onFinish: () => {
                    isDeleting = false;
                },
            },
        );
    }
</script>

<svelte:window onkeydown={handleWindowKeydown} />

<AppHead title="Niveles y Grados - Grados Curriculares" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f4f6f8] dark:bg-neutral-950"
>
    <!-- Band 1: Odoo 13 Enterprise Top Action Toolbar -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2 md:px-5 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    onclick={() => openCreate()}
                    class="inline-flex items-center gap-1.5 rounded-[3px] bg-[#714B67] px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#5d3d54]"
                >
                    <Plus class="h-3.5 w-3.5 stroke-[2.5]" />
                    <span>Crear</span>
                </button>

                <Link
                    href={toUrl(studentsRoutes.import.index())}
                    class="inline-flex items-center rounded-[3px] border border-[#ced4da] bg-white px-3 py-1.5 text-xs font-medium text-[#495057] transition hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    Importar
                </Link>

                <!-- Action Dropdown -->
                <div class="relative">
                    <button
                        type="button"
                        aria-expanded={showActionMenu}
                        onclick={() => (showActionMenu = !showActionMenu)}
                        class="inline-flex items-center gap-1.5 rounded-[3px] border border-[#ced4da] bg-white px-2.5 py-1.5 text-xs font-medium text-[#495057] transition hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <Settings class="h-3.5 w-3.5 text-[#6c757d]" />
                        <span>Acción</span>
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
                            class="absolute left-0 z-30 mt-1 w-56 border border-[#dee2e6] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <button
                                type="button"
                                role="menuitem"
                                onclick={() => {
                                    collapsedLevels.clear();
                                    showActionMenu = false;
                                }}
                                class="block w-full px-3 py-1.5 text-left text-[#212529] hover:bg-[#eef7f7] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Expandir todos los niveles
                            </button>
                            <button
                                type="button"
                                role="menuitem"
                                onclick={() => {
                                    for (const g of groupedLevels) {
                                        collapsedLevels.add(g.level.id);
                                    }
                                    showActionMenu = false;
                                }}
                                class="block w-full px-3 py-1.5 text-left text-[#212529] hover:bg-[#eef7f7] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Colapsar todos los niveles
                            </button>
                            {#if selectedGradeIds.size > 0}
                                <div
                                    class="my-1 border-t border-[#eceef0] dark:border-neutral-700"
                                ></div>
                                <button
                                    type="button"
                                    role="menuitem"
                                    onclick={() => {
                                        selectedGradeIds.clear();
                                        showActionMenu = false;
                                    }}
                                    class="block w-full px-3 py-1.5 text-left text-rose-600 hover:bg-rose-50"
                                >
                                    Limpiar selección ({selectedGradeIds.size})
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
                    class="hidden items-center gap-1.5 px-1.5 py-1 text-xs font-semibold text-[#00A09D] hover:text-[#007a78] hover:underline lg:inline-flex"
                >
                    <RefreshCw class="h-3.5 w-3.5" />
                    <span>Años Escolares</span>
                </Link>

                <Link
                    href={toUrl(studentsRoutes.index())}
                    class="hidden items-center gap-1.5 px-1.5 py-1 text-xs font-semibold text-[#00A09D] hover:text-[#007a78] hover:underline lg:inline-flex"
                >
                    <FileSpreadsheet class="h-3.5 w-3.5" />
                    <span>Fichas de Matrícula</span>
                </Link>
            </div>

            <!-- Search, Filter, Counter & View Switcher -->
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div
                    class="flex min-h-[30px] items-center gap-1 rounded-[3px] border border-[#ced4da] bg-[#fbfcfd] px-2 py-0.5 focus-within:border-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800"
                >
                    {#if selectedLevelObj}
                        <span
                            class="inline-flex items-center overflow-hidden border border-[#ced4da] text-[10px]"
                        >
                            <span
                                class="bg-[#714B67] px-1.5 py-0.5 font-semibold text-white"
                            >
                                {selectedLevelObj.code}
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
                    <input
                        type="search"
                        bind:value={searchQuery}
                        oninput={(e) =>
                            (searchQuery = e.currentTarget.value.toUpperCase())}
                        placeholder="Buscar grado, código o ciclo..."
                        class="w-40 bg-transparent text-xs text-[#212529] placeholder:text-[#8f8f8f] focus:outline-none sm:w-48 dark:text-neutral-100"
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
                    class="rounded-[3px] border border-[#ced4da] bg-white px-2 py-1 text-xs text-[#495057] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="">Nivel: Todos</option>
                    {#each hierarchy as lvl (lvl.id)}
                        <option value={String(lvl.id)}>{lvl.name}</option>
                    {/each}
                </select>

                <div
                    class="flex items-center gap-1.5 pl-1 font-medium tabular-nums text-[#495057] dark:text-neutral-300"
                >
                    <span>
                        {filteredRows.length === 0 ? 0 : 1}-{filteredRows.length}
                        / {totalGradesCount}
                    </span>
                    <div
                        class="inline-flex overflow-hidden rounded-[3px] border border-[#ced4da] dark:border-neutral-700"
                    >
                        <button
                            type="button"
                            disabled
                            aria-label="Anterior"
                            class="flex h-7 w-7 items-center justify-center bg-white text-[#495057] disabled:opacity-40 dark:bg-neutral-800"
                        >
                            <ChevronLeft class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            disabled
                            aria-label="Siguiente"
                            class="flex h-7 w-7 items-center justify-center border-l border-[#ced4da] bg-white text-[#495057] disabled:opacity-40 dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <ChevronRight class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <div
                    class="inline-flex overflow-hidden rounded-[3px] border border-[#ced4da] dark:border-neutral-700"
                >
                    <button
                        type="button"
                        onclick={() => (viewMode = 'grouped')}
                        title="Vista Agrupada por Nivel Educativo"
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
                        title="Vista Tarjetas"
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

    <!-- Band 2: 4-Column KPI Summary Strip (Reference Top Stat Strip) -->
    <div
        class="shrink-0 grid grid-cols-1 border-b border-[#dee2e6] bg-[#fbfcfd] sm:grid-cols-2 lg:grid-cols-4 dark:border-neutral-800 dark:bg-neutral-900/80"
    >
        <div
            class="flex items-center justify-between border-b border-[#eceef0] px-4 py-2.5 sm:border-r lg:border-b-0 md:px-5 dark:border-neutral-800"
        >
            <div class="min-w-0">
                <p
                    class="text-[10.5px] font-bold uppercase tracking-wider text-[#6c757d]"
                >
                    NIVELES EDUCATIVOS
                </p>
                <p
                    class="mt-0.5 text-[14px] font-bold text-[#212529] dark:text-white"
                >
                    {hierarchy.length}
                    {hierarchy.length === 1 ? 'Nivel' : 'Niveles'}
                </p>
                <p class="truncate text-[11px] text-[#6c757d]">
                    {hierarchy.map((l) => l.name).join(' · ') ||
                        'Sin niveles registrados'}
                </p>
            </div>
            <Building2 class="h-5 w-5 shrink-0 text-[#495057]" />
        </div>

        <div
            class="flex items-center justify-between border-b border-[#eceef0] px-4 py-2.5 lg:border-r lg:border-b-0 md:px-5 dark:border-neutral-800"
        >
            <div class="min-w-0">
                <p
                    class="text-[10.5px] font-bold uppercase tracking-wider text-[#6c757d]"
                >
                    GRADOS CURRICULARES
                </p>
                <p
                    class="mt-0.5 text-[14px] font-bold text-[#212529] dark:text-white"
                >
                    {totalGradesCount}
                    {totalGradesCount === 1 ? 'Grado' : 'Grados'}
                </p>
                <p class="truncate text-[11px] text-[#6c757d]">
                    {activeGradesCount} activos · Estructura CNEB
                </p>
            </div>
            <BookOpen class="h-5 w-5 shrink-0 text-[#495057]" />
        </div>

        <div
            class="flex items-center justify-between border-b border-[#eceef0] px-4 py-2.5 sm:border-r sm:border-b-0 md:px-5 dark:border-neutral-800"
        >
            <div class="min-w-0">
                <p
                    class="text-[10.5px] font-bold uppercase tracking-wider text-[#6c757d]"
                >
                    AFORO INSTITUCIONAL
                </p>
                <p
                    class="mt-0.5 font-mono text-[14px] font-bold tabular-nums text-[#212529] dark:text-white"
                >
                    {totalEnrollments.toLocaleString('es-PE')} / {totalCapacity.toLocaleString(
                        'es-PE',
                    )}
                </p>
                <p
                    class="truncate text-[11px] font-semibold text-[#212529] dark:text-neutral-300"
                >
                    {globalOccupancyPct}% ocupación efectiva
                </p>
            </div>
            <Users class="h-5 w-5 shrink-0 text-[#495057]" />
        </div>

        <div class="flex items-center justify-between px-4 py-2.5 md:px-5">
            <div class="min-w-0">
                <p
                    class="text-[10.5px] font-bold uppercase tracking-wider text-[#6c757d]"
                >
                    TOTAL SECCIONES
                </p>
                <p
                    class="mt-0.5 text-[14px] font-bold text-[#212529] dark:text-white"
                >
                    {allClassrooms.length}
                    {allClassrooms.length === 1 ? 'Aula' : 'Aulas'}
                </p>
                <p class="truncate text-[11px] text-[#6c757d]">
                    {shiftsAssignedSectionsPct}% con turno asignado
                </p>
            </div>
            <DoorOpen class="h-5 w-5 shrink-0 text-[#495057]" />
        </div>
    </div>

    <!-- Band 3: Group Context Bar -->
    {#if viewMode === 'grouped'}
        <div
            class="shrink-0 flex flex-wrap items-center justify-between gap-2 border-b border-[#dee2e6] bg-white px-4 py-1.5 text-[11.5px] text-[#6c757d] md:px-5 dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div class="flex items-center gap-1.5">
                <Filter class="h-3.5 w-3.5 text-[#868e96]" />
                <span>
                    Vista agrupada por
                    <strong class="text-[#212529] dark:text-white">
                        Nivel Educativo
                    </strong>
                    ({expandedGroupsCount}
                    {expandedGroupsCount === 1
                        ? 'grupo expandido'
                        : 'grupos expandidos'})
                </span>
            </div>

            <div class="flex items-center gap-2.5 text-xs">
                <button
                    type="button"
                    onclick={toggleAllLevelsCollapse}
                    class="inline-flex items-center gap-1 font-medium text-[#495057] hover:text-[#00A09D] dark:text-neutral-300"
                >
                    <Minimize2 class="h-3 w-3" />
                    <span>
                        {allGroupsCollapsed
                            ? 'Expandir Todos'
                            : 'Colapsar Todos'}
                    </span>
                </button>
                <span aria-hidden="true" class="text-[#dee2e6]">|</span>
                <Link
                    href={toUrl(institutionalRoutes.structure.classrooms())}
                    class="inline-flex items-center gap-1 font-medium text-[#212529] hover:text-[#00A09D] dark:text-neutral-200"
                >
                    <RefreshCw class="h-3 w-3" />
                    <span>Secciones & Aulas</span>
                </Link>
            </div>
        </div>
    {/if}

    {#if pageError}
        <div
            role="alert"
            class="flex items-center justify-between border-b border-rose-200 bg-rose-50 px-4 py-2 text-xs text-rose-800 md:px-5"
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

    <!-- Band 4: Main Content -->
    <div class="min-h-0 flex-1 overflow-y-auto">
        {#if viewMode === 'grouped' || viewMode === 'flat'}
            <div class="min-h-full bg-white dark:bg-neutral-900">
                <div
                    role="region"
                    aria-labelledby="grades-table-caption"
                    {...{ tabindex: 0 } as Record<string, number>}
                    class="overflow-x-auto"
                >
                    <table
                        class="w-full min-w-[940px] border-collapse text-left text-[12.5px]"
                    >
                        <caption id="grades-table-caption" class="sr-only">
                            Catálogo de grados curriculares agrupados por nivel
                            educativo con secciones, matrícula, aforo y estado
                        </caption>
                        <thead class="sticky top-0 z-10">
                            <tr
                                class="border-b border-[#d9dee3] bg-[#f8f9fa] text-[11px] font-bold uppercase tracking-wide text-[#495057] dark:border-neutral-800 dark:bg-neutral-800/95 dark:text-neutral-200"
                            >
                                <th scope="col" class="w-9 px-3 py-2.5">
                                    <input
                                        type="checkbox"
                                        aria-label="Seleccionar todos los grados visibles"
                                        checked={allVisibleSelected}
                                        onchange={toggleSelectAllVisible}
                                        class="h-3.5 w-3.5 rounded-[2px] border-[#ced4da] accent-[#714B67]"
                                    />
                                </th>
                                <th scope="col" class="px-3 py-2.5">
                                    CÓDIGO / GRADO CURRICULAR
                                </th>
                                <th scope="col" class="px-3 py-2.5">
                                    CICLO CNEB
                                </th>
                                <th scope="col" class="px-3 py-2.5 text-center">
                                    SECCIONES
                                </th>
                                <th scope="col" class="px-3 py-2.5">
                                    MATRÍCULA / AFORO
                                </th>
                                <th scope="col" class="px-3 py-2.5">
                                    NIVEL / MODALIDAD ACTIVA
                                </th>
                                <th scope="col" class="px-3 py-2.5">
                                    TURNOS HABILITADOS
                                </th>
                                <th scope="col" class="px-3 py-2.5 text-right">
                                    VACANTES
                                </th>
                                <th scope="col" class="px-3 py-2.5 text-center">
                                    ESTADO
                                </th>
                                <th
                                    scope="col"
                                    class="w-24 px-3 py-2.5 text-right"
                                >
                                    ACCIÓN
                                </th>
                            </tr>
                        </thead>

                        <tbody
                            class="divide-y divide-[#eceef0] dark:divide-neutral-800"
                        >
                            {#if viewMode === 'grouped'}
                                {#each groupedLevels as lvlGroup (lvlGroup.level.id)}
                                    {@const isLevelOpen = !collapsedLevels.has(
                                        lvlGroup.level.id,
                                    )}
                                    <!-- Level Group Header Row -->
                                    <tr
                                        class="border-y border-[#dee2e6] bg-[#f1f3f5] text-[#212529] dark:border-neutral-700 dark:bg-neutral-800/90 dark:text-white"
                                    >
                                        <td class="px-3 py-2">
                                            <input
                                                type="checkbox"
                                                aria-label="Seleccionar grados de {lvlGroup
                                                    .level.name}"
                                                checked={isLevelGroupSelected(
                                                    lvlGroup,
                                                )}
                                                onchange={() =>
                                                    toggleSelectLevelGroup(
                                                        lvlGroup,
                                                    )}
                                                class="h-3.5 w-3.5 rounded-[2px] border-[#adb5bd] accent-[#714B67]"
                                            />
                                        </td>
                                        <td colspan="5" class="px-3 py-2">
                                            <button
                                                type="button"
                                                aria-expanded={isLevelOpen}
                                                onclick={() =>
                                                    toggleLevelCollapse(
                                                        lvlGroup.level.id,
                                                    )}
                                                class="flex flex-wrap items-center gap-2 text-left"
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
                                                    class="text-[12.5px] font-bold text-[#212529] dark:text-white"
                                                >
                                                    {lvlGroup.level.name}
                                                    {#if lvlGroup.level.description}
                                                        <span
                                                            class="font-semibold text-[#495057] dark:text-neutral-300"
                                                        >
                                                            ({lvlGroup.level
                                                                .description})
                                                        </span>
                                                    {/if}
                                                </span>
                                                <span
                                                    class="text-xs font-normal text-[#6c757d] dark:text-neutral-400"
                                                >
                                                    {lvlGroup.rows.length}
                                                    {lvlGroup.rows.length === 1
                                                        ? 'Grado'
                                                        : 'Grados'}
                                                </span>
                                            </button>
                                        </td>
                                        <td
                                            colspan="2"
                                            class="px-3 py-2 text-right text-xs text-[#495057] dark:text-neutral-300"
                                        >
                                            <span>
                                                Secciones:
                                                <strong
                                                    class="text-[#212529] dark:text-white"
                                                >
                                                    {lvlGroup.sectionsCount}
                                                </strong>
                                            </span>
                                            <span class="mx-2 text-[#ced4da]">
                                                ·
                                            </span>
                                            <span>
                                                Estudiantes:
                                                <strong
                                                    class="font-mono tabular-nums text-[#212529] dark:text-white"
                                                >
                                                    {lvlGroup.totalEnrolled}
                                                </strong>
                                                <span
                                                    class="font-mono tabular-nums text-[#6c757d]"
                                                >
                                                    / {lvlGroup.totalCapacity}
                                                </span>
                                            </span>
                                        </td>
                                        <td
                                            class="px-3 py-2 text-center font-mono text-xs font-bold tabular-nums text-[#212529] dark:text-white"
                                        >
                                            {lvlGroup.occupancyPct}%
                                        </td>
                                        <td class="px-3 py-2 text-right">
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    openCreate(
                                                        lvlGroup.level.id,
                                                    )}
                                                title="Crear grado en {lvlGroup
                                                    .level.name}"
                                                class="inline-flex rounded-[3px] p-1 text-[#6c757d] hover:bg-white hover:text-[#714B67] dark:hover:bg-neutral-700"
                                            >
                                                <Plus class="h-3.5 w-3.5" />
                                            </button>
                                        </td>
                                    </tr>

                                    {#if isLevelOpen}
                                        {#each lvlGroup.rows as row (row.grade.id)}
                                            <tr
                                                class="group bg-white transition-colors hover:bg-[#f4f8f8] dark:bg-neutral-900 dark:hover:bg-neutral-800/60"
                                            >
                                                <td class="px-3 py-2.5">
                                                    <input
                                                        type="checkbox"
                                                        aria-label="Seleccionar {row
                                                            .grade.name}"
                                                        checked={selectedGradeIds.has(
                                                            row.grade.id,
                                                        )}
                                                        onchange={() =>
                                                            toggleSelectGrade(
                                                                row.grade.id,
                                                            )}
                                                        class="h-3.5 w-3.5 rounded-[2px] border-[#ced4da] accent-[#714B67]"
                                                    />
                                                </td>
                                                <th
                                                    scope="row"
                                                    class="px-3 py-2.5 font-normal text-[#212529] dark:text-white"
                                                >
                                                    <div
                                                        class="flex items-start gap-2.5"
                                                    >
                                                        <span
                                                            aria-hidden="true"
                                                            class="mt-0.5 text-[#6c757d]"
                                                        >
                                                            {#if row.category === 'initial'}
                                                                <Shapes
                                                                    class="h-4 w-4"
                                                                />
                                                            {:else if row.category === 'primary'}
                                                                <BookOpen
                                                                    class="h-4 w-4"
                                                                />
                                                            {:else}
                                                                <GraduationCap
                                                                    class="h-4 w-4"
                                                                />
                                                            {/if}
                                                        </span>
                                                        <div>
                                                            <p
                                                                class="font-bold leading-snug text-[#212529] dark:text-white"
                                                            >
                                                                {row.grade.name}
                                                            </p>
                                                            <p
                                                                class="font-mono text-[11px] text-[#6c757d]"
                                                            >
                                                                Código:
                                                                {row.grade.code}
                                                                · Orden #{row
                                                                    .grade
                                                                    .display_order ??
                                                                    0}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </th>
                                                <td
                                                    class="px-3 py-2.5 text-xs text-[#6c757d] dark:text-neutral-400"
                                                >
                                                    <span
                                                        class="block leading-tight font-medium text-[#495057] dark:text-neutral-300"
                                                    >
                                                        {row.cycle}
                                                    </span>
                                                </td>
                                                <td
                                                    class="px-3 py-2.5 text-center"
                                                >
                                                    {#if row.sections.length > 0}
                                                        <Link
                                                            href={toUrl(
                                                                institutionalRoutes.structure.classrooms(
                                                                    {
                                                                        query: {
                                                                            level_id:
                                                                                row
                                                                                    .level
                                                                                    .id,
                                                                        },
                                                                    },
                                                                ),
                                                            )}
                                                            class="inline-flex flex-col items-center hover:text-[#00A09D]"
                                                        >
                                                            <span
                                                                class="inline-flex items-center gap-1 font-bold text-[#212529] dark:text-white"
                                                            >
                                                                <DoorOpen
                                                                    class="h-3.5 w-3.5 text-[#868e96]"
                                                                />
                                                                {row.sections
                                                                    .length}
                                                                {row.sections
                                                                    .length ===
                                                                1
                                                                    ? 'Sección'
                                                                    : 'Secciones'}
                                                            </span>
                                                            <span
                                                                class="text-[11px] text-[#6c757d]"
                                                            >
                                                                ({row.sectionLetters})
                                                            </span>
                                                        </Link>
                                                    {:else}
                                                        <span
                                                            class="text-xs italic text-[#8f8f8f]"
                                                        >
                                                            0 Secciones
                                                        </span>
                                                    {/if}
                                                </td>
                                                <td class="px-3 py-2.5">
                                                    {#if row.sections.length > 0}
                                                        <div
                                                            class="grid grid-cols-2 items-center gap-2"
                                                        >
                                                            <div
                                                                class="leading-tight"
                                                            >
                                                                <p
                                                                    class="font-mono text-[12.5px] font-bold tabular-nums text-[#212529] dark:text-white"
                                                                >
                                                                    {row.enrolled}
                                                                </p>
                                                                <p
                                                                    class="text-[11px] text-[#6c757d]"
                                                                >
                                                                    matriculados
                                                                </p>
                                                            </div>
                                                            <div
                                                                class="leading-tight"
                                                            >
                                                                {#if row.capacity > 0 && row.enrolled >= row.capacity}
                                                                    <p
                                                                        class="text-[11.5px] font-bold text-[#212529] dark:text-amber-300"
                                                                    >
                                                                        100%
                                                                        (Sin
                                                                        vacantes)
                                                                    </p>
                                                                {:else}
                                                                    <p
                                                                        class="font-mono text-[12px] tabular-nums text-[#495057] dark:text-neutral-300"
                                                                    >
                                                                        {row.capacity}
                                                                        cupos
                                                                    </p>
                                                                    <p
                                                                        class="font-mono text-[11px] tabular-nums text-[#6c757d]"
                                                                    >
                                                                        ({row.occupancyPct}%)
                                                                    </p>
                                                                {/if}
                                                            </div>
                                                        </div>
                                                    {:else}
                                                        <span
                                                            class="text-xs text-[#8f8f8f]"
                                                        >
                                                            Sin aforo asignado
                                                        </span>
                                                    {/if}
                                                </td>
                                                <td
                                                    class="px-3 py-2.5 text-xs text-[#495057] dark:text-neutral-300"
                                                >
                                                    <span
                                                        class="font-medium text-[#212529] dark:text-neutral-200"
                                                    >
                                                        {row.level.name}
                                                    </span>
                                                    <span
                                                        class="block text-[11px] text-[#6c757d]"
                                                    >
                                                        {row.level
                                                            .description ||
                                                            'CNEB Regular Vigente'}
                                                    </span>
                                                </td>
                                                <td
                                                    class="px-3 py-2.5 text-xs text-[#495057] dark:text-neutral-300"
                                                >
                                                    <span
                                                        class="inline-flex items-center gap-1.5"
                                                    >
                                                        <Clock
                                                            class="h-3.5 w-3.5 shrink-0 text-[#868e96]"
                                                        />
                                                        <span>
                                                            {row.shiftsSummary}
                                                        </span>
                                                    </span>
                                                </td>
                                                <td
                                                    class="px-3 py-2.5 text-right font-mono text-xs tabular-nums"
                                                >
                                                    <strong
                                                        class={row.sections
                                                            .length > 0 &&
                                                        row.vacancies === 0
                                                            ? 'text-[#dc3545]'
                                                            : 'text-[#008784] dark:text-teal-400'}
                                                    >
                                                        {row.vacancies}
                                                    </strong>
                                                    <span
                                                        class="block text-[10.5px] text-[#6c757d]"
                                                    >
                                                        libres
                                                    </span>
                                                </td>
                                                <td
                                                    class="px-3 py-2.5 text-center whitespace-nowrap"
                                                >
                                                    {#if row.grade.is_active === false}
                                                        <span
                                                            class="text-xs font-semibold text-[#6c757d]"
                                                        >
                                                            Inactivo
                                                        </span>
                                                    {:else if row.sections.length > 0 && row.vacancies === 0}
                                                        <span
                                                            class="text-xs font-bold text-[#212529] dark:text-amber-300"
                                                        >
                                                            Completo
                                                        </span>
                                                    {:else}
                                                        <span
                                                            class="text-xs font-bold text-[#212529] dark:text-emerald-300"
                                                        >
                                                            Activo
                                                        </span>
                                                    {/if}
                                                </td>
                                                <td
                                                    class="px-3 py-2.5 text-right whitespace-nowrap"
                                                >
                                                    <div
                                                        class="inline-flex items-center justify-end gap-1"
                                                    >
                                                        <button
                                                            type="button"
                                                            onclick={() =>
                                                                openEdit(
                                                                    row.grade,
                                                                )}
                                                            title="Editar grado curricular"
                                                            class="rounded-[3px] p-1 text-[#495057] hover:bg-[#e9ecef] hover:text-[#714B67] dark:text-neutral-300 dark:hover:bg-neutral-800"
                                                        >
                                                            <Pencil
                                                                class="h-3.5 w-3.5"
                                                            />
                                                        </button>
                                                        <Link
                                                            href={toUrl(
                                                                institutionalRoutes.structure.classrooms(
                                                                    {
                                                                        query: {
                                                                            level_id:
                                                                                row
                                                                                    .level
                                                                                    .id,
                                                                        },
                                                                    },
                                                                ),
                                                            )}
                                                            title="Ver secciones y aulas del nivel"
                                                            class="rounded-[3px] p-1 text-[#495057] hover:bg-[#e9ecef] hover:text-[#00A09D] dark:text-neutral-300 dark:hover:bg-neutral-800"
                                                        >
                                                            <BookOpen
                                                                class="h-3.5 w-3.5"
                                                            />
                                                        </Link>
                                                        <button
                                                            type="button"
                                                            onclick={() =>
                                                                (deletingGrade =
                                                                    row.grade)}
                                                            title="Eliminar grado"
                                                            class="rounded-[3px] p-1 text-[#adb5bd] opacity-0 transition group-hover:opacity-100 focus:opacity-100 hover:bg-rose-50 hover:text-rose-600"
                                                        >
                                                            <Trash2
                                                                class="h-3.5 w-3.5"
                                                            />
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        {/each}
                                    {/if}
                                {:else}
                                    <tr>
                                        <td
                                            colspan="10"
                                            class="px-4 py-14 text-center text-xs text-[#6c757d]"
                                        >
                                            No se encontraron grados
                                            curriculares para los criterios
                                            seleccionados.
                                        </td>
                                    </tr>
                                {/each}
                            {:else}
                                <!-- Flat List View -->
                                {#each filteredRows as row (row.grade.id)}
                                    <tr
                                        class="group even:bg-[#fcfcfc] hover:bg-[#f4f8f8] dark:even:bg-neutral-900/60 dark:hover:bg-neutral-800/60"
                                    >
                                        <td class="px-3 py-2.5">
                                            <input
                                                type="checkbox"
                                                aria-label="Seleccionar {row
                                                    .grade.name}"
                                                checked={selectedGradeIds.has(
                                                    row.grade.id,
                                                )}
                                                onchange={() =>
                                                    toggleSelectGrade(
                                                        row.grade.id,
                                                    )}
                                                class="h-3.5 w-3.5 rounded-[2px] border-[#ced4da] accent-[#714B67]"
                                            />
                                        </td>
                                        <th
                                            scope="row"
                                            class="px-3 py-2.5 font-bold text-[#212529] dark:text-white"
                                        >
                                            {row.grade.name}
                                            <span
                                                class="ml-1.5 font-mono text-[11px] font-normal text-[#6c757d]"
                                            >
                                                ({row.grade.code})
                                            </span>
                                        </th>
                                        <td
                                            class="px-3 py-2.5 text-xs text-[#6c757d]"
                                        >
                                            {row.cycle}
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            <strong>
                                                {row.sections.length}
                                            </strong>
                                            {#if row.sectionLetters}
                                                <span
                                                    class="text-[11px] text-[#6c757d]"
                                                >
                                                    ({row.sectionLetters})
                                                </span>
                                            {/if}
                                        </td>
                                        <td
                                            class="px-3 py-2.5 font-mono text-xs tabular-nums"
                                        >
                                            <strong>{row.enrolled}</strong> / {row.capacity}
                                            cupos ({row.occupancyPct}%)
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <span
                                                class="inline-flex border px-2 py-0.5 text-[11px] font-semibold {getLevelBadgeClass(
                                                    row.category,
                                                )}"
                                            >
                                                {row.level.name}
                                            </span>
                                        </td>
                                        <td
                                            class="px-3 py-2.5 text-xs text-[#6c757d]"
                                        >
                                            {row.shiftsSummary}
                                        </td>
                                        <td
                                            class="px-3 py-2.5 text-right font-mono text-xs font-bold tabular-nums text-[#008784]"
                                        >
                                            {row.vacancies}
                                        </td>
                                        <td
                                            class="px-3 py-2.5 text-center text-xs font-bold"
                                        >
                                            {row.grade.is_active === false
                                                ? 'Inactivo'
                                                : row.sections.length > 0 &&
                                                    row.vacancies === 0
                                                  ? 'Completo'
                                                  : 'Activo'}
                                        </td>
                                        <td class="px-3 py-2.5 text-right">
                                            <div
                                                class="inline-flex items-center gap-1"
                                            >
                                                <button
                                                    type="button"
                                                    onclick={() =>
                                                        openEdit(row.grade)}
                                                    title="Editar"
                                                    class="p-1 text-[#495057] hover:text-[#714B67]"
                                                >
                                                    <Pencil
                                                        class="h-3.5 w-3.5"
                                                    />
                                                </button>
                                                <button
                                                    type="button"
                                                    onclick={() =>
                                                        (deletingGrade =
                                                            row.grade)}
                                                    title="Eliminar"
                                                    class="p-1 text-[#868e96] hover:text-rose-600"
                                                >
                                                    <Trash2
                                                        class="h-3.5 w-3.5"
                                                    />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                {:else}
                                    <tr>
                                        <td
                                            colspan="10"
                                            class="px-4 py-14 text-center text-xs text-[#6c757d]"
                                        >
                                            No se encontraron grados.
                                        </td>
                                    </tr>
                                {/each}
                            {/if}
                        </tbody>

                        <!-- Band 5A: Sticky Institutional Summary Row (Σ Total Institucional) -->
                        {#if totalGradesCount > 0}
                            <tfoot class="sticky bottom-0 z-10">
                                <tr
                                    class="border-t-2 border-[#ced4da] bg-[#f8f9fa] text-xs text-[#212529] shadow-[0_-1px_3px_rgba(0,0,0,0.04)] dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                >
                                    <td
                                        class="px-3 py-2.5 text-center font-serif text-sm font-bold text-[#495057] dark:text-neutral-300"
                                    >
                                        Σ
                                    </td>
                                    <td class="px-3 py-2.5 font-bold">
                                        Total Institucional ({totalGradesCount}
                                        {totalGradesCount === 1
                                            ? 'Grado Curricular'
                                            : 'Grados Curriculares'})
                                    </td>
                                    <td
                                        class="px-3 py-2.5 text-[11px] text-[#6c757d]"
                                    >
                                        CNEB Vigente
                                    </td>
                                    <td
                                        class="px-3 py-2.5 text-center font-bold"
                                    >
                                        {enabledSectionsCount} Secciones Habilitadas
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <div
                                            class="grid grid-cols-2 items-center gap-2"
                                        >
                                            <span class="font-bold">
                                                {totalEnrollments.toLocaleString(
                                                    'es-PE',
                                                )} Matriculados
                                            </span>
                                            <span class="font-bold">
                                                {globalOccupancyPct}% Aforo
                                                Total
                                            </span>
                                        </div>
                                    </td>
                                    <td
                                        class="px-3 py-2.5 text-[11.5px] text-[#495057] dark:text-neutral-300"
                                    >
                                        Malla Regular + Niveles Activos
                                    </td>
                                    <td
                                        class="px-3 py-2.5 text-[11.5px] text-[#495057] dark:text-neutral-300"
                                    >
                                        {hierarchy.length}
                                        {hierarchy.length === 1
                                            ? 'Nivel Educativo'
                                            : 'Niveles Educativos'}
                                    </td>
                                    <td
                                        class="px-3 py-2.5 text-right font-mono font-bold tabular-nums text-[#008784] dark:text-teal-400"
                                    >
                                        {Math.max(
                                            0,
                                            totalCapacity - totalEnrollments,
                                        ).toLocaleString('es-PE')}
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        <span
                                            class="inline-flex items-center gap-1 font-bold text-[#212529] dark:text-emerald-300"
                                        >
                                            <CheckCircle2
                                                class="h-3.5 w-3.5 text-[#16a34a]"
                                            />
                                            Conforme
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
                {#each filteredRows as row (row.grade.id)}
                    <article
                        class="flex flex-col justify-between border border-[#dee2e6] bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)] dark:border-neutral-800 dark:bg-neutral-900"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span
                                        class="font-mono text-[10.5px] font-semibold text-[#6c757d]"
                                    >
                                        {row.grade.code} · {row.cycle}
                                    </span>
                                    <h3
                                        class="mt-0.5 text-sm font-bold text-[#212529] dark:text-white"
                                    >
                                        {row.grade.name}
                                    </h3>
                                </div>
                                <span
                                    class="border px-2 py-0.5 text-[10.5px] font-semibold {getLevelBadgeClass(
                                        row.category,
                                    )}"
                                >
                                    {row.level.name}
                                </span>
                            </div>

                            <div
                                class="mt-3 space-y-1.5 border-t border-[#eceef0] pt-2.5 text-xs text-[#495057] dark:border-neutral-800 dark:text-neutral-300"
                            >
                                <p class="flex items-center justify-between">
                                    <span>Secciones:</span>
                                    <strong>
                                        {row.sections.length}
                                        {row.sectionLetters
                                            ? `(${row.sectionLetters})`
                                            : ''}
                                    </strong>
                                </p>
                                <p class="flex items-center justify-between">
                                    <span>Matrícula / Aforo:</span>
                                    <strong class="font-mono tabular-nums">
                                        {row.enrolled} / {row.capacity} ({row.occupancyPct}%)
                                    </strong>
                                </p>
                                <p class="truncate text-[11px] text-[#6c757d]">
                                    Turnos: {row.shiftsSummary}
                                </p>
                            </div>
                        </div>

                        <div
                            class="mt-3 flex items-center justify-between border-t border-[#eceef0] pt-2.5 dark:border-neutral-800"
                        >
                            <Link
                                href={toUrl(
                                    institutionalRoutes.structure.classrooms({
                                        query: { level_id: row.level.id },
                                    }),
                                )}
                                class="text-xs font-semibold text-[#00A09D] hover:underline"
                            >
                                Ver Secciones →
                            </Link>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    onclick={() => openEdit(row.grade)}
                                    title="Editar"
                                    class="p-1 text-[#6c757d] hover:text-[#714B67]"
                                >
                                    <Pencil class="h-3.5 w-3.5" />
                                </button>
                                <button
                                    type="button"
                                    onclick={() => (deletingGrade = row.grade)}
                                    title="Eliminar"
                                    class="p-1 text-[#6c757d] hover:text-rose-600"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                    </article>
                {/each}
            </div>
        {/if}
    </div>

    <!-- Band 5B: Bottom Institutional Validation & Quick Links Bar -->
    <footer
        class="shrink-0 border-t border-[#dee2e6] bg-[#f8f9fa] px-4 py-2 text-[11.5px] text-[#6c757d] md:px-5 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400"
    >
        <div
            class="flex flex-col gap-1.5 sm:flex-row sm:items-center sm:justify-between"
        >
            <span>
                Estructura curricular vinculada al catálogo institucional de
                niveles, secciones y turnos activos.
            </span>

            <div class="flex flex-wrap items-center gap-4 text-[11px] font-bold uppercase tracking-wide text-[#343a40] dark:text-neutral-200">
                <Link
                    href={toUrl(institutionalRoutes.structure.levels())}
                    class="inline-flex items-center gap-1 hover:text-[#714B67]"
                >
                    <ShieldCheck class="h-3.5 w-3.5 text-[#495057]" />
                    <span>NIVELES EDUCATIVOS</span>
                </Link>
                <Link
                    href={toUrl(institutionalRoutes.structure.classrooms())}
                    class="inline-flex items-center gap-1 hover:text-[#00A09D]"
                >
                    <ExternalLink class="h-3.5 w-3.5 text-[#495057]" />
                    <span>VER MATRIZ DE CUPOS</span>
                </Link>
            </div>
        </div>
    </footer>
</div>

<!-- Modal Crear / Editar Grado Curricular -->
{#if showModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (showModal = false)}
            class="fixed inset-0 bg-black/45"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            class="relative z-10 w-full max-w-md border border-[#dee2e6] bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3 dark:border-neutral-800"
            >
                <h3 class="text-sm font-bold text-[#212529] dark:text-white">
                    {editingGrade
                        ? 'Editar Grado Curricular'
                        : 'Crear Grado Curricular'}
                </h3>
                <button type="button" onclick={() => (showModal = false)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <form onsubmit={handleSave} class="space-y-3.5 p-5">
                {#if !editingGrade}
                    <div>
                        <label
                            for="g-level"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Nivel Educativo *
                        </label>
                        <select
                            id="g-level"
                            name="educational_level_id"
                            bind:value={form.educational_level_id}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            {#each levels as lvl (lvl.id)}
                                <option value={lvl.id}>{lvl.name}</option>
                            {/each}
                        </select>
                    </div>
                {/if}
                <div>
                    <label
                        for="g-name"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Nombre del Grado *
                    </label>
                    <input
                        id="g-name"
                        name="name"
                        type="text"
                        required
                        placeholder="EJ. 1.º GRADO DE PRIMARIA"
                        bind:value={form.name}
                        oninput={(e) =>
                            (form.name = e.currentTarget.value.toUpperCase())}
                        class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                    />
                    {#if form.errors.name}
                        <p class="mt-1 text-xs text-rose-600">
                            {form.errors.name}
                        </p>
                    {/if}
                </div>
                <div class="grid grid-cols-2 gap-3">
                    {#if !editingGrade}
                        <div>
                            <label
                                for="g-code"
                                class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                            >
                                Código *
                            </label>
                            <input
                                id="g-code"
                                name="code"
                                type="text"
                                required
                                placeholder="EJ. 1P"
                                bind:value={form.code}
                                oninput={(e) =>
                                    (form.code =
                                        e.currentTarget.value.toUpperCase())}
                                class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 font-mono text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                            />
                            {#if form.errors.code}
                                <p class="mt-1 text-xs text-rose-600">
                                    {form.errors.code}
                                </p>
                            {/if}
                        </div>
                    {/if}
                    <div>
                        <label
                            for="g-order"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Orden Curricular
                        </label>
                        <input
                            id="g-order"
                            name="display_order"
                            type="number"
                            bind:value={form.display_order}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                    </div>
                </div>
                {#if editingGrade}
                    <div class="flex items-center gap-2">
                        <input
                            id="g-active"
                            name="is_active"
                            type="checkbox"
                            bind:checked={form.is_active}
                            class="accent-[#714B67]"
                        />
                        <label
                            for="g-active"
                            class="text-xs text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Grado activo
                        </label>
                    </div>
                {/if}
                <div
                    class="flex gap-2 border-t border-[#dee2e6] pt-3.5 dark:border-neutral-800"
                >
                    <button
                        type="submit"
                        disabled={form.processing}
                        class="bg-[#714B67] px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-[#5d3d54]"
                    >
                        Guardar
                    </button>
                    <button
                        type="button"
                        onclick={() => (showModal = false)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        Descartar
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}

{#if deletingGrade}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (deletingGrade = null)}
            class="fixed inset-0 bg-black/45"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            class="relative z-10 w-full max-w-md border border-[#dee2e6] bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3 dark:border-neutral-800"
            >
                <div class="flex items-center gap-2 text-rose-600">
                    <AlertTriangle class="h-4 w-4" />
                    <h3 class="text-sm font-bold">Eliminar Grado Curricular</h3>
                </div>
                <button type="button" onclick={() => (deletingGrade = null)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <div class="p-5 text-xs">
                <p>
                    ¿Eliminar el grado curricular
                    <strong>{deletingGrade.name}</strong>?
                </p>
                <div
                    class="mt-4 flex gap-2 border-t border-[#dee2e6] pt-3 dark:border-neutral-800"
                >
                    <button
                        type="button"
                        disabled={isDeleting}
                        onclick={confirmDelete}
                        class="bg-rose-600 px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-rose-700"
                    >
                        {isDeleting ? 'Eliminando...' : 'Aceptar'}
                    </button>
                    <button
                        type="button"
                        onclick={() => (deletingGrade = null)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}
