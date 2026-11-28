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
    import { page, router, useForm } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Clock from '@lucide/svelte/icons/clock';
    import LayoutGrid from '@lucide/svelte/icons/layout-grid';
    import List from '@lucide/svelte/icons/list';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Search from '@lucide/svelte/icons/search';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import Users from '@lucide/svelte/icons/users';
    import X from '@lucide/svelte/icons/x';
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
    }: {
        hierarchy: EducationalLevel[];
        levels: EducationalLevel[];
        grades: Grade[];
        shifts: SchoolShift[];
    } = $props();

    // Read initial ?level_id= filter from URL if navigated from Levels page
    function getInitialLevelId(): number | null {
        const query = page.url.includes('?') ? page.url.split('?')[1] : '';
        const val = new URLSearchParams(query).get('level_id');
        return val ? Number(val) : null;
    }

    let searchQuery = $state<string>('');
    let selectedLevelId = $state<number | null>(getInitialLevelId());
    let selectedShiftFilter = $state<string>('');
    let viewMode = $state<'table' | 'kanban'>('table');

    type SortColumn = 'aula' | 'shift' | 'capacity';
    let sortColumn = $state<SortColumn | null>(null);
    let sortDirection = $state<'ascending' | 'descending'>('ascending');
    let sortAnnouncement = $state<string>('');
    let tablePage = $state<number>(1);
    let tablePageSize = $state<number>(15);
    let editingInlineShiftId = $state<number | null>(null);
    let updatingInlineId = $state<number | null>(null);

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

    let showModal = $state<boolean>(false);
    let editingClassroom = $state<Classroom | null>(null);
    const form = useForm({
        educational_level_id: 0,
        grade_id: null as number | null,
        school_shift_id: null as number | null,
        grade: '',
        section: '',
        capacity: 30 as number | null,
        description: '',
    });

    let deletingClassroom = $state<Classroom | null>(null);
    let isDeleting = $state<boolean>(false);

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

    const totalCapacity = $derived(
        allClassrooms.reduce((acc, c) => acc + (c.capacity ?? 30), 0),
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
            for (const grade of level.grades ?? []) {
                for (const section of getGradeClassrooms(level, grade)) {
                    if (shiftIdNum && section.school_shift_id !== shiftIdNum) {
                        continue;
                    }
                    if (q) {
                        const match =
                            section.section.toLowerCase().includes(q) ||
                            grade.name.toLowerCase().includes(q) ||
                            grade.code.toLowerCase().includes(q) ||
                            level.name.toLowerCase().includes(q) ||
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
        });
        return rows;
    });

    const sortedRows = $derived.by((): TableRow[] => {
        if (!sortColumn) return filteredRows;
        const factor = sortDirection === 'ascending' ? 1 : -1;
        return [...filteredRows].sort((a, b) => {
            if (sortColumn === 'capacity') {
                return (
                    factor *
                    ((a.section.capacity ?? 30) - (b.section.capacity ?? 30))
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
            return (
                factor *
                textCollator.compare(
                    `${a.level.name} ${a.grade.name} ${a.section.section}`,
                    `${b.level.name} ${b.grade.name} ${b.section.section}`,
                )
            );
        });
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
            : tablePageSize <= 0
              ? 1
              : (safeTablePage - 1) * tablePageSize + 1,
    );
    const rangeEnd = $derived(
        tablePageSize <= 0
            ? sortedRows.length
            : Math.min(safeTablePage * tablePageSize, sortedRows.length),
    );

    const availableGradesForLevel = $derived.by(() => {
        const levelId = Number(form.educational_level_id);
        return grades
            .filter((g) => g.educational_level_id === levelId)
            .sort((a, b) => (a.display_order ?? 0) - (b.display_order ?? 0));
    });

    $effect(() => {
        void searchQuery;
        void selectedLevelId;
        void selectedShiftFilter;
        tablePage = 1;
    });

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

    function handleInlineShiftChange(classroom: Classroom, shiftStr: string) {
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
                grade_id: classroom.grade_id ?? null,
                school_shift_id: newShiftId,
                grade: classroom.grade,
                section: classroom.section,
                capacity: classroom.capacity ?? 30,
                description: classroom.description ?? '',
            },
            {
                preserveScroll: true,
                onFinish: () => {
                    updatingInlineId = null;
                },
            },
        );
    }

    function handleLevelChange(newLevelId: number) {
        form.educational_level_id = newLevelId;
        const first = grades
            .filter((g) => g.educational_level_id === newLevelId)
            .sort((a, b) => (a.display_order ?? 0) - (b.display_order ?? 0))[0];
        form.grade_id = first?.id ?? null;
        form.grade = first?.name ?? '';
    }

    function handleGradeSelect(gradeIdStr: string) {
        const found = availableGradesForLevel.find(
            (g) => g.id === Number(gradeIdStr),
        );
        form.grade_id = found?.id ?? null;
        form.grade = found?.name ?? '';
    }

    function openCreate(levelId?: number, gradeId?: number, gradeName?: string) {
        editingClassroom = null;
        form.clearErrors();
        const targetLevelId =
            levelId ?? selectedLevelId ?? levels[0]?.id ?? hierarchy[0]?.id ?? 0;
        form.educational_level_id = targetLevelId;
        if (gradeId) {
            form.grade_id = gradeId;
            form.grade = gradeName ?? '';
        } else {
            const first = grades
                .filter((g) => g.educational_level_id === targetLevelId)
                .sort(
                    (a, b) => (a.display_order ?? 0) - (b.display_order ?? 0),
                )[0];
            form.grade_id = first?.id ?? null;
            form.grade = first?.name ?? '';
        }
        form.section = 'A';
        form.school_shift_id = shifts[0]?.id ?? null;
        form.capacity = 30;
        form.description = '';
        showModal = true;
    }

    function openEdit(classroom: Classroom) {
        editingClassroom = classroom;
        form.clearErrors();
        form.educational_level_id = classroom.educational_level_id;
        const match = grades.find(
            (g) =>
                g.id === classroom.grade_id ||
                (g.educational_level_id === classroom.educational_level_id &&
                    g.name.toUpperCase() === classroom.grade.toUpperCase()),
        );
        form.grade_id = match?.id ?? classroom.grade_id ?? null;
        form.grade = (match?.name ?? classroom.grade ?? '').toUpperCase();
        form.section = (classroom.section ?? '').toUpperCase();
        form.school_shift_id = classroom.school_shift_id ?? shifts[0]?.id ?? null;
        form.capacity = classroom.capacity ?? 30;
        form.description = (classroom.description ?? '').toUpperCase();
        showModal = true;
    }

    function handleSave(e: Event) {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            grade: data.grade.trim().toUpperCase(),
            section: data.section.trim().toUpperCase(),
            description: data.description.trim().toUpperCase(),
        }));
        if (editingClassroom) {
            form.put(
                toUrl(
                    institutionalRoutes.classrooms.update({
                        classroom: editingClassroom.id,
                    }),
                ),
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        showModal = false;
                        editingClassroom = null;
                    },
                },
            );
        } else {
            form.post(toUrl(institutionalRoutes.classrooms.store()), {
                preserveScroll: true,
                onSuccess: () => {
                    showModal = false;
                    form.reset();
                },
            });
        }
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

<AppHead title="Estructura Educativa - Aulas" />

<div class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f8f9fa] dark:bg-neutral-950">
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div
            class="flex flex-col gap-2.5 md:flex-row md:items-center md:justify-between"
        >
            <div class="flex items-center gap-2 text-[17px]">
                <span class="text-[#777] dark:text-neutral-400">
                    Estructura Educativa
                </span>
                <span class="text-[#adb5bd]">/</span>
                <h1 class="font-medium text-[#4c4c4c] dark:text-white">
                    Aulas
                </h1>
            </div>

            <div
                class="flex min-h-[30px] w-full flex-wrap items-center gap-1 border-b border-[#ced4da] pb-0.5 focus-within:border-[#00A09D] md:max-w-md dark:border-neutral-700"
            >
                {#if selectedLevelObj}
                    <span
                        class="inline-flex items-center overflow-hidden border border-[#ced4da] text-[11px]"
                    >
                        <span
                            class="bg-[#714B67] px-1.5 py-0.5 font-medium text-white"
                        >
                            Nivel
                        </span>
                        <span class="bg-[#f8f9fa] px-1.5 py-0.5 text-[#4c4c4c]">
                            {selectedLevelObj.name}
                        </span>
                        <button
                            type="button"
                            onclick={() => (selectedLevelId = null)}
                            class="bg-[#f8f9fa] px-1 py-0.5 text-[#6c757d] hover:text-rose-600"
                        >
                            ×
                        </button>
                    </span>
                {/if}
                {#if selectedShiftObj}
                    <span
                        class="inline-flex items-center overflow-hidden border border-[#ced4da] text-[11px]"
                    >
                        <span
                            class="bg-[#714B67] px-1.5 py-0.5 font-medium text-white"
                        >
                            Turno
                        </span>
                        <span class="bg-[#f8f9fa] px-1.5 py-0.5 text-[#4c4c4c]">
                            {selectedShiftObj.name}
                        </span>
                        <button
                            type="button"
                            onclick={() => (selectedShiftFilter = '')}
                            class="bg-[#f8f9fa] px-1 py-0.5 text-[#6c757d] hover:text-rose-600"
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
                    placeholder="BUSCAR AULA, GRADO O SECCIÓN..."
                    class="min-w-[120px] flex-1 bg-transparent px-1 py-0.5 text-xs uppercase text-[#4c4c4c] placeholder:text-[#8f8f8f] focus:outline-none dark:text-neutral-100"
                />
                <Search class="h-3.5 w-3.5 text-[#6c757d]" />
            </div>
        </div>

        <div
            class="mt-2.5 flex flex-wrap items-center justify-between gap-2.5"
        >
            <button
                type="button"
                onclick={() => openCreate()}
                class="bg-[#00A09D] px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
            >
                Crear
            </button>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <select
                    aria-label="Filtrar por nivel"
                    value={selectedLevelId ? String(selectedLevelId) : ''}
                    onchange={(e) => {
                        const v = (e.currentTarget as HTMLSelectElement).value;
                        selectedLevelId = v ? Number(v) : null;
                    }}
                    class="border border-[#ced4da] bg-white px-2 py-1 text-xs text-[#4c4c4c] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="">Nivel: Todos</option>
                    {#each hierarchy as lvl (lvl.id)}
                        <option value={String(lvl.id)}>{lvl.name}</option>
                    {/each}
                </select>

                <select
                    aria-label="Filtrar por turno"
                    bind:value={selectedShiftFilter}
                    class="border border-[#ced4da] bg-white px-2 py-1 text-xs text-[#4c4c4c] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="">Turno: Todos</option>
                    {#each shifts as sh (sh.id)}
                        <option value={String(sh.id)}>{sh.name}</option>
                    {/each}
                </select>

                <div class="flex items-center gap-1.5 pl-1 tabular-nums">
                    <span>{rangeStart}-{rangeEnd} / {sortedRows.length}</span>
                    <div
                        class="inline-flex overflow-hidden border border-[#ced4da] dark:border-neutral-700"
                    >
                        <button
                            type="button"
                            disabled={safeTablePage <= 1}
                            onclick={() =>
                                (tablePage = Math.max(1, safeTablePage - 1))}
                            aria-label="Anterior"
                            class="flex h-6 w-6 items-center justify-center bg-white hover:bg-[#f8f9fa] disabled:opacity-40 dark:bg-neutral-800"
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
                            aria-label="Siguiente"
                            class="flex h-6 w-6 items-center justify-center border-l border-[#ced4da] bg-white hover:bg-[#f8f9fa] disabled:opacity-40 dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <ChevronRight class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <div
                    class="inline-flex overflow-hidden border border-[#ced4da] dark:border-neutral-700"
                >
                    <button
                        type="button"
                        onclick={() => (viewMode = 'table')}
                        title="Vista Lista"
                        class="flex h-6 w-7 items-center justify-center {viewMode ===
                        'table'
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

    {#if pageError}
        <div
            role="alert"
            class="flex items-center justify-between border-b border-rose-200 bg-rose-50 px-4 py-2.5 text-xs text-rose-800 md:px-6"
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

    <div class="min-h-0 flex-1 overflow-y-auto">
        {#if viewMode === 'table'}
            <div class="min-h-full bg-white dark:bg-neutral-900">
                <div class="overflow-x-auto">
                    <table
                        class="w-full min-w-[640px] border-collapse text-left text-[13px]"
                    >
                        <thead class="sticky top-0 z-10">
                            <tr
                                class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-200"
                            >
                                <th
                                    scope="col"
                                    aria-sort={sortColumn === 'aula'
                                        ? sortDirection
                                        : undefined}
                                    class="sortable-th"
                                >
                                    <button
                                        type="button"
                                        onclick={() =>
                                            toggleSort('aula', 'Aula')}
                                        class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                                    >
                                        <span>Aula</span>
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
                                        onclick={() =>
                                            toggleSort(
                                                'shift',
                                                'Turno y Horario',
                                            )}
                                        class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                                    >
                                        <span>Turno y Horario</span>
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
                                    class="sortable-th"
                                >
                                    <button
                                        type="button"
                                        onclick={() =>
                                            toggleSort('capacity', 'Aforo')}
                                        class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                                    >
                                        <span>Aforo</span>
                                        <span
                                            aria-hidden="true"
                                            class="sort-indicator"
                                        ></span>
                                    </button>
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-2.5 text-right font-bold"
                                >
                                    Acciones
                                </th>
                            </tr>
                        </thead>
                        <tbody
                            class="divide-y divide-[#eceef0] dark:divide-neutral-800"
                        >
                            {#each paginatedRows as row (row.key)}
                                {@const accent = getLevelAccent(
                                    row.level.code,
                                    row.levelIndex,
                                )}
                                <tr
                                    class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60 dark:even:bg-neutral-900/60 dark:hover:bg-neutral-800/50"
                                >
                                    <th
                                        scope="row"
                                        class="px-4 py-2.5 font-normal text-[#212529] dark:text-white"
                                    >
                                        <div class="flex items-center gap-2.5">
                                            <span
                                                aria-hidden="true"
                                                class="h-2 w-2 shrink-0 {accent.dot}"
                                            ></span>
                                            <div>
                                                <span class="font-semibold">
                                                    {row.grade.name}
                                                </span>
                                                <span
                                                    class="mx-1 text-[#adb5bd]"
                                                >
                                                    ·
                                                </span>
                                                <span
                                                    class="font-semibold text-[#00A09D] dark:text-teal-400"
                                                >
                                                    Sección {row.section
                                                        .section}
                                                </span>
                                                <span
                                                    class="ml-2 text-xs text-[#6c757d]"
                                                >
                                                    {row.level.name}
                                                </span>
                                            </div>
                                        </div>
                                    </th>
                                    <td class="px-4 py-2.5">
                                        {#if editingInlineShiftId === row.section.id}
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
                                                class="border border-[#00A09D] bg-white px-2 py-0.5 text-xs focus:outline-none dark:bg-neutral-800"
                                            >
                                                <option value="">
                                                    Sin turno
                                                </option>
                                                {#each shifts as sh (sh.id)}
                                                    <option
                                                        value={String(sh.id)}
                                                    >
                                                        {sh.name} ({formatTimeShort(
                                                            sh.start_time,
                                                        )}–{formatTimeShort(
                                                            sh.end_time,
                                                        )})
                                                    </option>
                                                {/each}
                                            </select>
                                        {:else}
                                            <button
                                                type="button"
                                                disabled={updatingInlineId ===
                                                    row.section.id}
                                                onclick={() =>
                                                    (editingInlineShiftId =
                                                        row.section.id)}
                                                class="inline-flex items-center gap-1.5 border border-[#dee2e6] bg-[#f8f9fa] px-2.5 py-0.5 text-xs text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                            >
                                                <Clock
                                                    class="h-3 w-3 text-[#714B67]"
                                                />
                                                {#if updatingInlineId === row.section.id}
                                                    <span>Guardando...</span>
                                                {:else if row.section.shift}
                                                    <span>
                                                        {row.section.shift.name}
                                                        · {formatTimeShort(
                                                            row.section.shift
                                                                .start_time,
                                                        )}–{formatTimeShort(
                                                            row.section.shift
                                                                .end_time,
                                                        )}
                                                    </span>
                                                {:else}
                                                    <span>Asignar turno</span>
                                                {/if}
                                            </button>
                                        {/if}
                                    </td>
                                    <td
                                        class="px-4 py-2.5 tabular-nums text-[#4c4c4c] dark:text-neutral-300"
                                    >
                                        <strong>
                                            {row.section.capacity ?? 30}
                                        </strong>
                                        <span class="text-xs text-[#6c757d]">
                                            alumnos
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right">
                                        <div
                                            class="inline-flex items-center gap-1"
                                        >
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    openCreate(
                                                        row.level.id,
                                                        row.grade.id,
                                                        row.grade.name,
                                                    )}
                                                class="border border-[#ced4da] bg-white px-2 py-0.5 text-[11px] font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                            >
                                                + Sección
                                            </button>
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    openEdit(row.section)}
                                                title="Editar"
                                                class="p-1 text-[#6c757d] hover:bg-[#e9ecef] hover:text-[#00A09D]"
                                            >
                                                <Pencil class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    (deletingClassroom =
                                                        row.section)}
                                                title="Eliminar"
                                                class="p-1 text-[#6c757d] hover:bg-rose-50 hover:text-rose-600"
                                            >
                                                <Trash2 class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            {:else}
                                <tr>
                                    <td
                                        colspan="4"
                                        class="px-4 py-12 text-center text-xs text-[#6c757d]"
                                    >
                                        No se encontraron aulas.
                                        {#if hasActiveFilters}
                                            <button
                                                type="button"
                                                onclick={() => {
                                                    searchQuery = '';
                                                    selectedLevelId = null;
                                                    selectedShiftFilter = '';
                                                }}
                                                class="ml-2 font-semibold text-[#00A09D] hover:underline"
                                            >
                                                Limpiar filtros
                                            </button>
                                        {/if}
                                    </td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>
            </div>
        {:else}
            <div
                class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 md:px-6"
            >
                {#each sortedRows as row (row.key)}
                    {@const accent = getLevelAccent(
                        row.level.code,
                        row.levelIndex,
                    )}
                    <article
                        class="flex flex-col justify-between border border-[#dee2e6] border-l-[3px] {accent.borderLeft} bg-white p-3.5 shadow-[0_1px_2px_rgba(0,0,0,0.04)] dark:border-neutral-800 dark:bg-neutral-900"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <h3
                                    class="text-[13px] font-bold text-[#212529] dark:text-white"
                                >
                                    {row.grade.name}
                                    <span class="text-[#00A09D]">
                                        · Sec. {row.section.section}
                                    </span>
                                </h3>
                                <span
                                    class="border px-1.5 py-0.5 text-[10px] font-semibold {accent.tag}"
                                >
                                    {row.level.name}
                                </span>
                            </div>
                            <div
                                class="mt-2 space-y-1 text-xs text-[#6c757d] dark:text-neutral-400"
                            >
                                {#if row.section.shift}
                                    <p class="flex items-center gap-1.5">
                                        <Clock
                                            class="h-3.5 w-3.5 text-[#714B67]"
                                        />
                                        {row.section.shift.name} ({formatTimeShort(
                                            row.section.shift.start_time,
                                        )}–{formatTimeShort(
                                            row.section.shift.end_time,
                                        )})
                                    </p>
                                {/if}
                                <p class="flex items-center gap-1.5">
                                    <Users class="h-3.5 w-3.5" />
                                    Aforo: {row.section.capacity ?? 30} alumnos
                                </p>
                            </div>
                        </div>
                        <div
                            class="mt-3 flex justify-end gap-1 border-t border-[#eceef0] pt-2 dark:border-neutral-800"
                        >
                            <button
                                type="button"
                                onclick={() => openEdit(row.section)}
                                class="px-2 py-0.5 text-[11px] font-medium text-[#00A09D] hover:bg-[#e6f6f5]"
                            >
                                Editar
                            </button>
                            <button
                                type="button"
                                onclick={() =>
                                    (deletingClassroom = row.section)}
                                class="px-2 py-0.5 text-[11px] font-medium text-rose-600 hover:bg-rose-50"
                            >
                                Eliminar
                            </button>
                        </div>
                    </article>
                {/each}
            </div>
        {/if}
    </div>

    <!-- Odoo 13 Footer -->
    <footer
        class="mt-auto flex flex-col gap-2 border-t border-[#dee2e6] bg-white px-4 py-2.5 text-xs text-[#6c757d] sm:flex-row sm:items-center sm:justify-between md:px-6 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400"
    >
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
            <span>
                <strong class="text-[#212529] dark:text-white">
                    {allClassrooms.length}
                </strong> aulas
            </span>
            <span>·</span>
            <span>
                Aforo total:
                <strong class="text-[#00A09D]">
                    {totalCapacity.toLocaleString('es-PE')} alumnos
                </strong>
            </span>
        </div>

        <div class="flex items-center gap-3">
            <span class="tabular-nums">
                Mostrando {rangeStart}–{rangeEnd} de {sortedRows.length}
            </span>
        </div>
    </footer>
</div>

<!-- Modal Crear / Editar Aula -->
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
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3"
            >
                <h3 class="text-sm font-bold text-[#212529] dark:text-white">
                    {editingClassroom ? 'Editar Aula' : 'Crear Aula / Sección'}
                </h3>
                <button type="button" onclick={() => (showModal = false)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <form onsubmit={handleSave} class="space-y-3.5 p-5">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label
                            for="m-level"
                            class="block text-xs font-semibold text-[#4c4c4c]"
                        >
                            Nivel *
                        </label>
                        <select
                            id="m-level"
                            value={form.educational_level_id}
                            onchange={(e) =>
                                handleLevelChange(
                                    Number(
                                        (e.currentTarget as HTMLSelectElement)
                                            .value,
                                    ),
                                )}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            {#each levels as lvl (lvl.id)}
                                <option value={lvl.id}>{lvl.name}</option>
                            {/each}
                        </select>
                    </div>
                    <div>
                        <label
                            for="m-grade"
                            class="block text-xs font-semibold text-[#4c4c4c]"
                        >
                            Grado *
                        </label>
                        <select
                            id="m-grade"
                            value={form.grade_id ? String(form.grade_id) : ''}
                            onchange={(e) =>
                                handleGradeSelect(
                                    (e.currentTarget as HTMLSelectElement).value,
                                )}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            {#each availableGradesForLevel as g (g.id)}
                                <option value={String(g.id)}>{g.name}</option>
                            {/each}
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label
                            for="m-sec"
                            class="block text-xs font-semibold text-[#4c4c4c]"
                        >
                            Sección *
                        </label>
                        <input
                            id="m-sec"
                            type="text"
                            required
                            bind:value={form.section}
                            oninput={(e) =>
                                (form.section =
                                    e.currentTarget.value.toUpperCase())}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                        {#if form.errors.section}
                            <p class="mt-1 text-xs text-rose-600">
                                {form.errors.section}
                            </p>
                        {/if}
                    </div>
                    <div>
                        <label
                            for="m-cap"
                            class="block text-xs font-semibold text-[#4c4c4c]"
                        >
                            Aforo
                        </label>
                        <input
                            id="m-cap"
                            type="number"
                            min="1"
                            bind:value={form.capacity}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                    </div>
                </div>
                <div>
                    <label
                        for="m-shift"
                        class="block text-xs font-semibold text-[#4c4c4c]"
                    >
                        Turno
                    </label>
                    <select
                        id="m-shift"
                        bind:value={form.school_shift_id}
                        class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                    >
                        <option value={null}>Sin turno</option>
                        {#each shifts as sh (sh.id)}
                            <option value={sh.id}>
                                {sh.name} ({formatTimeShort(
                                    sh.start_time,
                                )}–{formatTimeShort(sh.end_time)})
                            </option>
                        {/each}
                    </select>
                </div>
                <div class="flex gap-2 border-t border-[#dee2e6] pt-3.5">
                    <button
                        type="submit"
                        disabled={form.processing}
                        class="bg-[#00A09D] px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-[#008784]"
                    >
                        Guardar
                    </button>
                    <button
                        type="button"
                        onclick={() => (showModal = false)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c]"
                    >
                        Descartar
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}

{#if deletingClassroom}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (deletingClassroom = null)}
            class="fixed inset-0 bg-black/45"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            class="relative z-10 w-full max-w-md border border-[#dee2e6] bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3"
            >
                <div class="flex items-center gap-2 text-rose-600">
                    <AlertTriangle class="h-4 w-4" />
                    <h3 class="text-sm font-bold">Eliminar Aula</h3>
                </div>
                <button
                    type="button"
                    onclick={() => (deletingClassroom = null)}
                >
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <div class="p-5 text-xs">
                <p>
                    ¿Eliminar
                    <strong>
                        {deletingClassroom.grade} - Sección {deletingClassroom.section}
                    </strong>?
                </p>
                <div class="mt-4 flex gap-2 border-t border-[#dee2e6] pt-3">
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
                        onclick={() => (deletingClassroom = null)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c]"
                    >
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}

<style>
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
