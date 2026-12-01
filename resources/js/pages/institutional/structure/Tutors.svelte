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
    import Calendar from '@lucide/svelte/icons/calendar';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Clock from '@lucide/svelte/icons/clock';
    import Cloud from '@lucide/svelte/icons/cloud';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import FileText from '@lucide/svelte/icons/file-text';
    import Layers from '@lucide/svelte/icons/layers';
    import List from '@lucide/svelte/icons/list';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Search from '@lucide/svelte/icons/search';
    import Settings from '@lucide/svelte/icons/settings';
    import Star from '@lucide/svelte/icons/star';
    import Upload from '@lucide/svelte/icons/upload';
    import UserCheck from '@lucide/svelte/icons/user-check';
    import UserPlus from '@lucide/svelte/icons/user-plus';
    import Users from '@lucide/svelte/icons/users';
    import X from '@lucide/svelte/icons/x';
    import { SvelteSet } from 'svelte/reactivity';
    import AppHead from '@/components/AppHead.svelte';
    import { toUrl } from '@/lib/utils';
    import type {
        Classroom,
        EducationalLevel,
        Grade,
        SchoolShift,
        Teacher,
    } from '@/types/institutional';

    let {
        hierarchy = [],
        shifts = [],
        currentSchoolYear = null,
        teachers = [],
        canManage = true,
    }: {
        hierarchy: EducationalLevel[];
        shifts?: SchoolShift[];
        currentSchoolYear?: {
            id: number;
            name: string;
            status: string;
        } | null;
        teachers?: Teacher[];
        canManage?: boolean;
    } = $props();

    type QuickFilter = 'all' | 'with_cotutor' | 'pending';
    type GroupByMode = 'level' | 'shift' | 'none';

    let searchQuery = $state<string>('');
    let selectedLevelId = $state<number | null>(null);
    let selectedShiftId = $state<number | null>(null);
    let onlyWithTutor = $state<boolean>(false);
    let quickFilter = $state<QuickFilter>('all');
    let groupBy = $state<GroupByMode>('level');

    let showActionMenu = $state<boolean>(false);
    let showGroupMenu = $state<boolean>(false);
    let showFavoritesMenu = $state<boolean>(false);

    const collapsedGroups = new SvelteSet<string>();
    const selectedIds = new SvelteSet<number>();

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

    // Assign Tutor Modal State
    let showAssignModal = $state<boolean>(false);
    let assignClassroomId = $state<number>(0);
    let assignTutorText = $state<string>('');
    let assignCoTutorText = $state<string>('');
    let assignSelectedTeacherId = $state<string>('');
    let isSavingAssign = $state<boolean>(false);

    function normalizeText(value?: string | null): string {
        return (value ?? '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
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

    function findMatchedTeacher(classroom: Classroom): Teacher | null {
        const byClassroom = teachers.find(
            (t) => t.tutor_classroom_id === classroom.id,
        );
        if (byClassroom) return byClassroom;

        const tutorNorm = normalizeText(classroom.tutor);
        if (!tutorNorm) return null;

        return (
            teachers.find((t) => {
                const full = normalizeText(
                    `${t.title ?? ''} ${t.first_name} ${t.last_name}`,
                );
                const plain = normalizeText(`${t.first_name} ${t.last_name}`);
                const rev = normalizeText(`${t.last_name} ${t.first_name}`);
                return (
                    tutorNorm.includes(plain) ||
                    plain.includes(tutorNorm) ||
                    tutorNorm.includes(rev) ||
                    tutorNorm === full
                );
            }) ?? null
        );
    }

    function extractToeSchedule(classroom: Classroom, rowIndex: number): string {
        const dayLabels = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie'];
        const slots = classroom.schedule ?? [];
        for (const slot of slots) {
            if (slot.kind !== 'class') continue;
            for (let d = 0; d < slot.cells.length; d++) {
                const area = normalizeText(slot.cells[d]?.area);
                if (area.includes('tutor') || area.includes('toe')) {
                    return `${dayLabels[d] ?? 'Vie'} ${slot.start_time} - ${slot.end_time}`;
                }
            }
        }
        const fallbackDays = ['Vie', 'Jue', 'Mié', 'Lun', 'Mar'];
        const day = fallbackDays[rowIndex % fallbackDays.length];
        if (classroom.shift?.start_time) {
            const start = classroom.shift.start_time.slice(0, 5);
            return `${day} ${start} (2h TOE)`;
        }
        return `${day} 10:50 - 12:20`;
    }

    function formatRoomLabel(classroom: Classroom): string {
        const desc = (classroom.description ?? '').trim();
        const code = (classroom.code ?? '').trim();
        if (code && desc) return `${code} (${desc})`;
        if (desc) return desc;
        if (code) return `Aula ${code}`;
        return 'Sin aula asignada';
    }

    function getInitials(name?: string | null): string {
        if (!name?.trim()) return '--';
        const cleaned = name
            .replace(/^(PROF\.?|LIC\.?|MG\.?|MAG\.?|DRA?\.?|ING\.?)\s+/i, '')
            .trim();
        const parts = cleaned.split(/\s+/).filter(Boolean);
        if (parts.length === 0) return '--';
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return `${parts[0][0]}${parts[1][0]}`.toUpperCase();
    }

    function getDarkAvatarTone(name?: string | null): string {
        const tones = [
            'bg-[#5a3250] text-white',
            'bg-[#0f6b69] text-white',
            'bg-[#4c2f4f] text-white',
            'bg-[#1e4d6b] text-white',
            'bg-[#046c4e] text-white',
            'bg-[#5b3a29] text-white',
        ];
        const seed = (name ?? 'T')
            .split('')
            .reduce((acc, ch) => acc + ch.charCodeAt(0), 0);
        return tones[seed % tones.length];
    }

    function getLevelDot(code?: string): string {
        const upper = (code ?? '').toUpperCase();
        if (upper.startsWith('INI')) return 'bg-[#00A09D]';
        if (upper.startsWith('PRI')) return 'bg-[#0284c7]';
        return 'bg-[#714B67]';
    }

    type TutorRow = {
        key: string;
        level: EducationalLevel;
        levelIndex: number;
        grade: Grade;
        section: Classroom;
        enrolled: number;
        capacity: number;
        tutorName: string;
        coTutorName: string;
        hasTutor: boolean;
        hasCoTutor: boolean;
        matchedTeacher: Teacher | null;
        toeSchedule: string;
        roomLabel: string;
    };

    const allRows = $derived.by((): TutorRow[] => {
        const rows: TutorRow[] = [];
        let runningIndex = 0;

        hierarchy.forEach((level, levelIndex) => {
            const matchedSectionIds = new Set<number>();

            for (const grade of level.grades ?? []) {
                for (const section of getGradeClassrooms(level, grade)) {
                    matchedSectionIds.add(section.id);
                    const matchedTeacher = findMatchedTeacher(section);
                    const tutorName =
                        section.tutor?.trim() ||
                        (matchedTeacher
                            ? `${matchedTeacher.title ? `${matchedTeacher.title} ` : ''}${matchedTeacher.first_name} ${matchedTeacher.last_name}`.trim()
                            : '');
                    const coTutorName = section.co_tutor?.trim() || '';
                    rows.push({
                        key: `tutor-row-${section.id}`,
                        level,
                        levelIndex,
                        grade,
                        section,
                        enrolled: section.active_enrollments_count ?? 0,
                        capacity: section.capacity ?? 30,
                        tutorName,
                        coTutorName,
                        hasTutor: tutorName.length > 0,
                        hasCoTutor: coTutorName.length > 0,
                        matchedTeacher,
                        toeSchedule: extractToeSchedule(section, runningIndex),
                        roomLabel: formatRoomLabel(section),
                    });
                    runningIndex++;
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
                const matchedTeacher = findMatchedTeacher(section);
                const tutorName =
                    section.tutor?.trim() ||
                    (matchedTeacher
                        ? `${matchedTeacher.title ? `${matchedTeacher.title} ` : ''}${matchedTeacher.first_name} ${matchedTeacher.last_name}`.trim()
                        : '');
                const coTutorName = section.co_tutor?.trim() || '';
                rows.push({
                    key: `tutor-row-${section.id}`,
                    level,
                    levelIndex,
                    grade: syntheticGrade,
                    section,
                    enrolled: section.active_enrollments_count ?? 0,
                    capacity: section.capacity ?? 30,
                    tutorName,
                    coTutorName,
                    hasTutor: tutorName.length > 0,
                    hasCoTutor: coTutorName.length > 0,
                    matchedTeacher,
                    toeSchedule: extractToeSchedule(section, runningIndex),
                    roomLabel: formatRoomLabel(section),
                });
                runningIndex++;
            }
        });

        return rows;
    });

    // KPIs
    const totalSections = $derived(allRows.length);
    const assignedCount = $derived(allRows.filter((r) => r.hasTutor).length);
    const pendingCount = $derived(totalSections - assignedCount);
    const withCoTutorCount = $derived(
        allRows.filter((r) => r.hasCoTutor).length,
    );
    const coveragePct = $derived(
        totalSections > 0
            ? Math.round((assignedCount / totalSections) * 100)
            : 0,
    );
    const totalToeHours = $derived(assignedCount * 2);
    const totalEnrolled = $derived(
        allRows.reduce((acc, r) => acc + r.enrolled, 0),
    );

    const genderBreakdown = $derived.by(() => {
        let female = 0;
        let male = 0;
        const seen = new Set<string>();
        for (const r of allRows) {
            if (!r.hasTutor) continue;
            const key = normalizeText(r.tutorName);
            if (seen.has(key)) continue;
            seen.add(key);
            const g = (r.matchedTeacher?.profile_data?.gender ?? '')
                .toUpperCase()
                .trim();
            if (g === 'F' || g.startsWith('FEM')) female++;
            else if (g === 'M' || g.startsWith('MASC')) male++;
        }
        return { totalUnique: seen.size, female, male };
    });

    const levelCounts = $derived(
        hierarchy.map((lvl) => ({
            level: lvl,
            count: allRows.filter((r) => r.level.id === lvl.id).length,
        })),
    );

    const selectedShiftObj = $derived(
        selectedShiftId !== null
            ? (shifts.find((s) => s.id === selectedShiftId) ?? null)
            : null,
    );

    const filteredRows = $derived.by(() => {
        const q = normalizeText(searchQuery);
        return allRows.filter((row) => {
            if (selectedLevelId !== null && row.level.id !== selectedLevelId) {
                return false;
            }
            if (
                selectedShiftId !== null &&
                row.section.school_shift_id !== selectedShiftId
            ) {
                return false;
            }
            if (onlyWithTutor && !row.hasTutor) {
                return false;
            }
            if (quickFilter === 'with_cotutor' && !row.hasCoTutor) {
                return false;
            }
            if (quickFilter === 'pending' && row.hasTutor) {
                return false;
            }
            if (q) {
                const haystack = normalizeText(
                    [
                        row.grade.name,
                        row.section.section,
                        row.level.name,
                        row.tutorName,
                        row.coTutorName,
                        row.roomLabel,
                        row.matchedTeacher?.specialty ?? '',
                        row.matchedTeacher?.document_number ?? '',
                    ].join(' '),
                );
                if (!haystack.includes(q)) return false;
            }
            return true;
        });
    });

    type DisplayGroup = {
        key: string;
        title: string;
        subtitle?: string;
        rows: TutorRow[];
        totalEnrolled: number;
        assignedPct: number;
    };

    const groupedRows = $derived.by((): DisplayGroup[] => {
        if (groupBy === 'none') {
            const totalEnr = filteredRows.reduce((a, r) => a + r.enrolled, 0);
            const assigned = filteredRows.filter((r) => r.hasTutor).length;
            return [
                {
                    key: 'all',
                    title: 'Todas las Secciones',
                    rows: filteredRows,
                    totalEnrolled: totalEnr,
                    assignedPct:
                        filteredRows.length > 0
                            ? Math.round((assigned / filteredRows.length) * 100)
                            : 0,
                },
            ];
        }

        const map = new Map<string, DisplayGroup>();
        for (const row of filteredRows) {
            const key =
                groupBy === 'shift'
                    ? `shift-${row.section.school_shift_id ?? 0}`
                    : `level-${row.level.id}`;
            let grp = map.get(key);
            if (!grp) {
                const title =
                    groupBy === 'shift'
                        ? `Turno ${row.section.shift?.name ?? 'Sin Turno'}`
                        : `Nivel ${row.level.name}`;
                const subtitle =
                    groupBy === 'level' && row.level.description?.trim()
                        ? `(${row.level.description.trim()})`
                        : undefined;
                grp = {
                    key,
                    title,
                    subtitle,
                    rows: [],
                    totalEnrolled: 0,
                    assignedPct: 0,
                };
                map.set(key, grp);
            }
            grp.rows.push(row);
            grp.totalEnrolled += row.enrolled;
        }

        const list = [...map.values()];
        for (const g of list) {
            const assigned = g.rows.filter((r) => r.hasTutor).length;
            g.assignedPct =
                g.rows.length > 0
                    ? Math.round((assigned / g.rows.length) * 100)
                    : 0;
        }
        return list;
    });

    const allVisibleSelected = $derived(
        filteredRows.length > 0 &&
            filteredRows.every((r) => selectedIds.has(r.section.id)),
    );

    function toggleSelectAllVisible() {
        if (allVisibleSelected) {
            for (const r of filteredRows) selectedIds.delete(r.section.id);
        } else {
            for (const r of filteredRows) selectedIds.add(r.section.id);
        }
    }

    function toggleSelectRow(id: number) {
        if (selectedIds.has(id)) selectedIds.delete(id);
        else selectedIds.add(id);
    }

    function toggleGroupCollapse(key: string) {
        if (collapsedGroups.has(key)) collapsedGroups.delete(key);
        else collapsedGroups.add(key);
    }

    function clearAllFilters() {
        searchQuery = '';
        selectedLevelId = null;
        selectedShiftId = null;
        onlyWithTutor = false;
        quickFilter = 'all';
    }

    function openAssignModal(row?: TutorRow) {
        const target = row ?? allRows.find((r) => !r.hasTutor) ?? allRows[0];
        if (!target) return;
        assignClassroomId = target.section.id;
        assignTutorText = target.section.tutor ?? target.tutorName ?? '';
        assignCoTutorText = target.section.co_tutor ?? '';
        assignSelectedTeacherId = target.matchedTeacher
            ? String(target.matchedTeacher.id)
            : '';
        showAssignModal = true;
    }

    function handleAssignClassroomChange(classroomIdStr: string) {
        const id = Number(classroomIdStr);
        assignClassroomId = id;
        const found = allRows.find((r) => r.section.id === id);
        if (found) {
            assignTutorText = found.section.tutor ?? found.tutorName ?? '';
            assignCoTutorText = found.section.co_tutor ?? '';
            assignSelectedTeacherId = found.matchedTeacher
                ? String(found.matchedTeacher.id)
                : '';
        }
    }

    function handleTeacherPick(teacherIdStr: string) {
        assignSelectedTeacherId = teacherIdStr;
        if (!teacherIdStr) return;
        const t = teachers.find((x) => x.id === Number(teacherIdStr));
        if (t) {
            assignTutorText = `${t.title ? `${t.title} ` : ''}${t.first_name} ${t.last_name}`
                .trim()
                .toUpperCase();
        }
    }

    function submitAssignTutor(e: Event) {
        e.preventDefault();
        const targetRow = allRows.find(
            (r) => r.section.id === assignClassroomId,
        );
        if (!targetRow) return;

        const c = targetRow.section;
        isSavingAssign = true;
        router.put(
            toUrl(
                institutionalRoutes.classrooms.update({
                    classroom: c.id,
                }),
            ),
            {
                educational_level_id: c.educational_level_id,
                grade_id: c.grade_id ?? null,
                school_shift_id: c.school_shift_id ?? null,
                grade: (c.grade ?? '').trim().toUpperCase(),
                section: (c.section ?? '').trim().toUpperCase(),
                code: (c.code ?? '').trim().toUpperCase(),
                capacity: c.capacity ?? 30,
                description: (c.description ?? '').trim().toUpperCase(),
                tutor: assignTutorText.trim().toUpperCase(),
                co_tutor: assignCoTutorText.trim().toUpperCase(),
                is_active: c.is_active !== false,
                inline: true,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    showAssignModal = false;
                },
                onFinish: () => {
                    isSavingAssign = false;
                },
            },
        );
    }

    function exportPatCsv() {
        const headers = [
            'Nivel',
            'Grado y Sección',
            'Aula / Pabellón',
            'Matriculados',
            'Aforo',
            'Docente Tutor Titular',
            'Especialidad',
            'Cotutor / Acompañamiento',
            'Horario TOE Semanal',
            'Estado PAT',
            'SIAGIE',
        ];
        const lines = [
            headers.join(','),
            ...filteredRows.map((r) =>
                [
                    r.level.name,
                    `${r.grade.name} "${r.section.section}"`,
                    r.roomLabel,
                    String(r.enrolled),
                    String(r.capacity),
                    r.tutorName || 'Sin asignar',
                    r.matchedTeacher?.specialty ?? '',
                    r.coTutorName || 'Titular Directo',
                    r.toeSchedule,
                    r.hasTutor ? 'PAT Aprobado' : 'Pendiente',
                    r.hasTutor ? 'Homologado' : 'Pendiente',
                ]
                    .map((v) => `"${String(v).replaceAll('"', '""')}"`)
                    .join(','),
            ),
        ];
        const blob = new Blob(['\uFEFF' + lines.join('\n')], {
            type: 'text/csv;charset=utf-8;',
        });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `plan-tutorial-pat-${currentSchoolYear?.name ?? 'actual'}.csv`;
        a.click();
        URL.revokeObjectURL(url);
    }

    function handleWindowKeydown(e: KeyboardEvent) {
        if (e.key === 'Escape') {
            showActionMenu = false;
            showGroupMenu = false;
            showFavoritesMenu = false;
            if (showAssignModal && !isSavingAssign) {
                showAssignModal = false;
            }
        }
    }
</script>

<svelte:window onkeydown={handleWindowKeydown} />

<AppHead title="Niveles y Grados - Asignación de Tutores" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f4f6f9] dark:bg-neutral-950"
>
    <!-- Top Control Panel -->
    <div
        class="shrink-0 border-b border-[#e2e8f0] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <!-- Row 1: Breadcrumb + Search Bar + Counter -->
        <div
            class="flex flex-col gap-2.5 lg:flex-row lg:items-center lg:justify-between"
        >
            <!-- Left: Breadcrumb & Year Pill -->
            <div class="flex flex-wrap items-center gap-2">
                <nav
                    aria-label="Ruta actual"
                    class="flex flex-wrap items-center gap-1.5 text-[13px] text-[#64748b] dark:text-neutral-400"
                >
                    <span>Gestión Académica</span>
                    <span class="text-[#cbd5e1]">/</span>
                    <span>Niveles y Grados</span>
                    <span class="text-[#cbd5e1]">/</span>
                    <span>Planificación Académica</span>
                    <span class="text-[#cbd5e1]">/</span>
                    <h1 class="font-bold text-[#1e293b] dark:text-white">
                        Asignación de Tutores
                    </h1>
                </nav>
                <span
                    class="inline-flex items-center gap-1 rounded-full bg-[#dff7f4] px-2.5 py-0.5 text-[10.5px] font-bold tracking-wide uppercase text-[#007a78] dark:bg-teal-950/60 dark:text-teal-300"
                >
                    AÑO LECTIVO {currentSchoolYear?.name ?? 'ACTUAL'}
                </span>
            </div>

            <!-- Right: Search with Facet Chips + Counter -->
            <div class="flex flex-1 flex-wrap items-center justify-end gap-2">
                <div
                    class="flex min-h-[34px] w-full flex-wrap items-center gap-1.5 rounded-[6px] border border-[#d8e0e8] bg-[#f8fafc] px-2.5 py-1 transition focus-within:border-[#714B67] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#714B67]/10 lg:max-w-md dark:border-neutral-700 dark:bg-neutral-800"
                >
                    {#if currentSchoolYear}
                        <span
                            class="inline-flex items-center gap-1 rounded-[4px] bg-[#e2e8f0] px-1.5 py-0.5 text-[11px] font-medium text-[#334155] dark:bg-neutral-700 dark:text-neutral-200"
                        >
                            <span>Año: <strong>{currentSchoolYear.name}</strong></span>
                        </span>
                    {/if}

                    {#if onlyWithTutor}
                        <span
                            class="inline-flex items-center gap-1 rounded-[4px] bg-[#dff3f2] px-1.5 py-0.5 text-[11px] font-medium text-[#0f5b5a] dark:bg-teal-950/70 dark:text-teal-300"
                        >
                            <span>Estado: <strong>Con Tutor</strong></span>
                            <button
                                type="button"
                                onclick={() => (onlyWithTutor = false)}
                                class="hover:text-rose-600"
                            >
                                ×
                            </button>
                        </span>
                    {/if}

                    {#if selectedShiftObj}
                        <span
                            class="inline-flex items-center gap-1 rounded-[4px] bg-[#f3e8ff] px-1.5 py-0.5 text-[11px] font-medium text-[#714B67] dark:bg-purple-950/70 dark:text-purple-300"
                        >
                            <span>Turno: <strong>{selectedShiftObj.name}</strong></span>
                            <button
                                type="button"
                                onclick={() => (selectedShiftId = null)}
                                class="hover:text-rose-600"
                            >
                                ×
                            </button>
                        </span>
                    {/if}

                    <input
                        type="search"
                        bind:value={searchQuery}
                        placeholder="Buscar docente, sección, aula..."
                        class="min-w-[130px] flex-1 bg-transparent text-xs text-[#1e293b] placeholder:text-[#94a3b8] focus:outline-none dark:text-neutral-100"
                    />
                    <Search class="h-3.5 w-3.5 shrink-0 text-[#64748b]" />
                </div>

                <div class="flex items-center gap-1.5 text-xs">
                    <span
                        class="font-medium tabular-nums text-[#475569] dark:text-neutral-300"
                    >
                        {filteredRows.length === 0 ? 0 : 1}-{filteredRows.length}
                        de {totalSections}
                    </span>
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
        </div>

        <!-- Row 2: Action Buttons -->
        <div
            class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-[#f1f5f9] pt-2.5 dark:border-neutral-800"
        >
            <div class="flex flex-wrap items-center gap-2">
                {#if canManage}
                    <button
                        type="button"
                        disabled={allRows.length === 0}
                        onclick={() => openAssignModal()}
                        class="inline-flex items-center gap-1.5 rounded-[5px] bg-[#714B67] px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#5c3c54] disabled:opacity-50"
                    >
                        <UserPlus class="h-3.5 w-3.5" />
                        <span>Asignar Tutor</span>
                    </button>
                {/if}

                <Link
                    href={toUrl(institutionalRoutes.teachers.import())}
                    class="inline-flex items-center gap-1.5 rounded-[5px] border border-[#d8e0e8] bg-[#f8fafc] px-3 py-1.5 text-xs font-medium text-[#334155] transition hover:bg-[#eef2f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <Upload class="h-3.5 w-3.5 text-[#64748b]" />
                    <span>Importar Nómina SIAGIE</span>
                </Link>

                <button
                    type="button"
                    onclick={exportPatCsv}
                    class="inline-flex items-center gap-1.5 rounded-[5px] border border-[#d8e0e8] bg-[#f8fafc] px-3 py-1.5 text-xs font-medium text-[#334155] transition hover:bg-[#eef2f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <FileSpreadsheet class="h-3.5 w-3.5 text-[#008784]" />
                    <span>
                        Plan Tutorial (PAT {currentSchoolYear?.name ?? 'ACTUAL'})
                    </span>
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
                        <Settings class="h-3.5 w-3.5 text-[#64748b]" />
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
                                    collapsedGroups.clear();
                                    showActionMenu = false;
                                }}
                                class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Expandir todos los grupos
                            </button>
                            <button
                                type="button"
                                role="menuitem"
                                onclick={() => {
                                    for (const g of groupedRows) {
                                        collapsedGroups.add(g.key);
                                    }
                                    showActionMenu = false;
                                }}
                                class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Contraer todos los grupos
                            </button>
                            <Link
                                href={toUrl(institutionalRoutes.teachers.index())}
                                class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Ir al Directorio de Docentes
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

            <!-- Shift Filter Quick Select -->
            {#if shifts.length > 0}
                <div class="flex items-center gap-1.5">
                    {#each shifts as sh (sh.id)}
                        <button
                            type="button"
                            onclick={() =>
                                (selectedShiftId =
                                    selectedShiftId === sh.id ? null : sh.id)}
                            class="rounded-full px-2.5 py-1 text-[11px] font-medium transition {selectedShiftId ===
                            sh.id
                                ? 'bg-[#008784] text-white'
                                : 'border border-[#e2e8f0] bg-white text-[#475569] hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300'}"
                        >
                            Turno {sh.name}
                        </button>
                    {/each}
                </div>
            {/if}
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

    <!-- Main Scrollable Workspace -->
    <div class="min-h-0 flex-1 overflow-y-auto px-4 py-3.5 md:px-6">
        <div class="space-y-3.5">
            <!-- 5-Card KPI Strip -->
            <div
                class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5"
            >
                <!-- KPI 1: Cobertura de Tutoría -->
                <div
                    class="flex flex-col justify-between rounded-[10px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p
                                class="text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                            >
                                COBERTURA DE TUTORÍA
                            </p>
                            <p
                                class="mt-1 text-2xl font-extrabold tabular-nums text-[#0f172a] dark:text-white"
                            >
                                {coveragePct}%
                            </p>
                        </div>
                        <span
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] bg-[#dff7f4] text-[#008784] dark:bg-teal-950/60 dark:text-teal-300"
                        >
                            <CheckCircle2 class="h-4 w-4" />
                        </span>
                    </div>
                    <p
                        class="mt-3 flex items-center gap-1.5 border-t border-[#f1f5f9] pt-2 text-[11px] font-medium text-[#475569] dark:border-neutral-800 dark:text-neutral-400"
                    >
                        <span
                            class="h-1.5 w-1.5 rounded-full {pendingCount === 0
                                ? 'bg-[#00A09D]'
                                : 'bg-amber-500'}"
                        ></span>
                        <span>
                            {assignedCount} / {totalSections} Secciones con
                            titular asignado
                        </span>
                    </p>
                </div>

                <!-- KPI 2: Docentes Tutores -->
                <div
                    class="flex flex-col justify-between rounded-[10px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p
                                class="text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                            >
                                DOCENTES TUTORES
                            </p>
                            <div class="mt-1 flex items-baseline gap-1.5">
                                <span
                                    class="text-2xl font-extrabold tabular-nums text-[#0f172a] dark:text-white"
                                >
                                    {genderBreakdown.totalUnique}
                                </span>
                                <span
                                    class="text-xs font-medium text-[#64748b] dark:text-neutral-400"
                                >
                                    Tutores
                                </span>
                            </div>
                        </div>
                        <span
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] bg-[#f3e8ff] text-[#714B67] dark:bg-purple-950/60 dark:text-purple-300"
                        >
                            <Users class="h-4 w-4" />
                        </span>
                    </div>
                    <p
                        class="mt-3 truncate border-t border-[#f1f5f9] pt-2 text-[11px] text-[#64748b] dark:border-neutral-800 dark:text-neutral-400"
                    >
                        {#if genderBreakdown.female > 0 || genderBreakdown.male > 0}
                            {genderBreakdown.female} Mujeres · {genderBreakdown.male}
                            Varones | Prom: 2h TOE
                        {:else}
                            {withCoTutorCount} con cotutor | Prom: 2h TOE
                        {/if}
                    </p>
                </div>

                <!-- KPI 3: Horas Tutoría Semanal -->
                <div
                    class="flex flex-col justify-between rounded-[10px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p
                                class="text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                            >
                                HORAS TUTORÍA SEMANAL
                            </p>
                            <div class="mt-1 flex items-baseline gap-1.5">
                                <span
                                    class="text-2xl font-extrabold tabular-nums text-[#0f172a] dark:text-white"
                                >
                                    {totalToeHours}
                                </span>
                                <span
                                    class="text-xs font-semibold text-[#00A09D]"
                                >
                                    hrs/sem
                                </span>
                            </div>
                        </div>
                        <span
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] bg-[#dff7f4] text-[#008784] dark:bg-teal-950/60 dark:text-teal-300"
                        >
                            <Clock class="h-4 w-4" />
                        </span>
                    </div>
                    <p
                        class="mt-3 truncate border-t border-[#f1f5f9] pt-2 text-[11px] text-[#64748b] dark:border-neutral-800 dark:text-neutral-400"
                    >
                        R.V.M. 212-2020-MINEDU Obligatorio
                    </p>
                </div>

                <!-- KPI 4: Plan Anual Tutoría (PAT) -->
                <div
                    class="flex flex-col justify-between rounded-[10px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p
                                class="text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                            >
                                PLAN ANUAL TUTORÍA (PAT)
                            </p>
                            <p
                                class="mt-1 text-2xl font-extrabold tabular-nums text-[#0f172a] dark:text-white"
                            >
                                {coveragePct}%
                            </p>
                        </div>
                        <span
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] bg-[#007a78] text-white"
                        >
                            <CheckCircle2 class="h-4 w-4" />
                        </span>
                    </div>
                    <p
                        class="mt-3 truncate border-t border-[#f1f5f9] pt-2 text-[11px] text-[#64748b] dark:border-neutral-800 dark:text-neutral-400"
                    >
                        R.D. {currentSchoolYear?.name ?? '2025'} · TOECE
                        Conforme
                    </p>
                </div>

                <!-- KPI 5: Homologación SIAGIE -->
                <div
                    class="flex flex-col justify-between rounded-[10px] border border-[#e2e8f0] bg-white p-3.5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p
                                class="text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                            >
                                HOMOLOGACIÓN SIAGIE
                            </p>
                            <p
                                class="mt-1.5 text-base font-extrabold {pendingCount ===
                                0
                                    ? 'text-[#008784] dark:text-teal-400'
                                    : 'text-amber-600 dark:text-amber-400'}"
                            >
                                {pendingCount === 0
                                    ? 'Sincronizado'
                                    : `${pendingCount} Pendiente${pendingCount === 1 ? '' : 's'}`}
                            </p>
                        </div>
                        <span
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] bg-[#dff7f4] text-[#008784] dark:bg-teal-950/60 dark:text-teal-300"
                        >
                            <Cloud class="h-4 w-4" />
                        </span>
                    </div>
                    <p
                        class="mt-3 flex items-center gap-1.5 border-t border-[#f1f5f9] pt-2 text-[11px] text-[#64748b] dark:border-neutral-800 dark:text-neutral-400"
                    >
                        <span
                            class="h-1.5 w-1.5 rounded-full {pendingCount === 0
                                ? 'bg-[#00A09D]'
                                : 'bg-amber-500'}"
                        ></span>
                        <span class="truncate">
                            {pendingCount === 0
                                ? 'Nómina UGEL sin faltantes'
                                : 'Requiere asignar titular'}
                        </span>
                    </p>
                </div>
            </div>

            <!-- Vistas Rápidas + Group By / Favorites -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span
                        class="mr-1 text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                    >
                        VISTAS RÁPIDAS:
                    </span>

                    <button
                        type="button"
                        onclick={clearAllFilters}
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold transition {selectedLevelId ===
                            null &&
                        quickFilter === 'all' &&
                        !onlyWithTutor
                            ? 'bg-[#714B67] text-white shadow-2xs'
                            : 'border border-[#e2e8f0] bg-white text-[#475569] hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'}"
                    >
                        <span>Todas las Secciones</span>
                        <span
                            class="rounded-full px-1.5 py-0.2 text-[10px] {selectedLevelId ===
                                null &&
                            quickFilter === 'all' &&
                            !onlyWithTutor
                                ? 'bg-white/20 text-white'
                                : 'bg-[#f1f5f9] text-[#475569]'}"
                        >
                            {totalSections}
                        </span>
                    </button>

                    {#each levelCounts as item (item.level.id)}
                        <button
                            type="button"
                            onclick={() =>
                                (selectedLevelId =
                                    selectedLevelId === item.level.id
                                        ? null
                                        : item.level.id)}
                            class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-medium transition {selectedLevelId ===
                            item.level.id
                                ? 'bg-[#714B67] text-white shadow-2xs'
                                : 'border border-[#e2e8f0] bg-white text-[#334155] hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'}"
                        >
                            <span>{item.level.name}</span>
                            <span class="opacity-70">({item.count})</span>
                        </button>
                    {/each}

                    <button
                        type="button"
                        onclick={() =>
                            (quickFilter =
                                quickFilter === 'with_cotutor'
                                    ? 'all'
                                    : 'with_cotutor')}
                        class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-medium transition {quickFilter ===
                        'with_cotutor'
                            ? 'bg-[#008784] text-white shadow-2xs'
                            : 'border border-[#e2e8f0] bg-white text-[#334155] hover:bg-teal-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'}"
                    >
                        <UserCheck class="h-3 w-3 text-[#00A09D]" />
                        <span>Con Cotutor ({withCoTutorCount})</span>
                    </button>

                    <button
                        type="button"
                        onclick={() =>
                            (quickFilter =
                                quickFilter === 'pending' ? 'all' : 'pending')}
                        class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-medium transition {quickFilter ===
                        'pending'
                            ? 'bg-amber-600 text-white shadow-2xs'
                            : 'border border-[#e2e8f0] bg-white text-[#334155] hover:bg-amber-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'}"
                    >
                        <span>Alertas / Pendientes ({pendingCount})</span>
                    </button>
                </div>

                <!-- Right: Group By + Favorites -->
                <div class="flex items-center gap-2">
                    <div class="relative">
                        <button
                            type="button"
                            aria-expanded={showGroupMenu}
                            onclick={() => {
                                showGroupMenu = !showGroupMenu;
                                showActionMenu = false;
                                showFavoritesMenu = false;
                            }}
                            class="inline-flex items-center gap-1.5 rounded-[5px] border border-[#d8e0e8] bg-white px-2.5 py-1 text-xs font-medium text-[#334155] transition hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                        >
                            <Layers class="h-3.5 w-3.5 text-[#64748b]" />
                            <span>
                                Agrupar por:
                                <strong class="text-[#1e293b] dark:text-white">
                                    {groupBy === 'level'
                                        ? 'Nivel Educativo'
                                        : groupBy === 'shift'
                                          ? 'Turno'
                                          : 'Sin agrupar'}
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
                                {#each [['level', 'Nivel Educativo'], ['shift', 'Turno'], ['none', 'Sin agrupar']] as [val, label] (val)}
                                    <button
                                        type="button"
                                        role="menuitem"
                                        onclick={() => {
                                            groupBy = val as GroupByMode;
                                            showGroupMenu = false;
                                        }}
                                        class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f1f5f9] dark:hover:bg-neutral-700"
                                    >
                                        <span>{label}</span>
                                        {#if groupBy === val}<span>✓</span>{/if}
                                    </button>
                                {/each}
                            </div>
                        {/if}
                    </div>

                    <div class="relative">
                        <button
                            type="button"
                            aria-expanded={showFavoritesMenu}
                            onclick={() => {
                                showFavoritesMenu = !showFavoritesMenu;
                                showActionMenu = false;
                                showGroupMenu = false;
                            }}
                            class="inline-flex items-center gap-1 rounded-[5px] border border-[#d8e0e8] bg-white px-2.5 py-1 text-xs font-medium text-[#334155] transition hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                        >
                            <Star class="h-3.5 w-3.5 text-amber-500" />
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
                                        onlyWithTutor = true;
                                        showFavoritesMenu = false;
                                    }}
                                    class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                                >
                                    Solo secciones con titular
                                </button>
                                <button
                                    type="button"
                                    role="menuitem"
                                    onclick={() => {
                                        quickFilter = 'pending';
                                        onlyWithTutor = false;
                                        showFavoritesMenu = false;
                                    }}
                                    class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                                >
                                    Secciones pendientes de tutor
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
                                    Restablecer filtros
                                </button>
                            </div>
                        {/if}
                    </div>
                </div>
            </div>

            <!-- Main Grouped Table Card -->
            <div
                class="overflow-hidden rounded-[10px] border border-[#e2e8f0] bg-white shadow-[0_1px_3px_rgba(15,23,42,0.04)] dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div class="overflow-x-auto">
                    <table
                        class="w-full min-w-[1140px] border-collapse text-left text-xs"
                    >
                        <thead>
                            <tr
                                class="border-b border-[#e2e8f0] bg-[#f8fafc] text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-400"
                            >
                                <th scope="col" class="w-10 px-3 py-3">
                                    <input
                                        type="checkbox"
                                        aria-label="Seleccionar todas las secciones"
                                        checked={allVisibleSelected}
                                        onchange={toggleSelectAllVisible}
                                        class="h-3.5 w-3.5 rounded-[3px] border-[#cbd5e1] accent-[#714B67]"
                                    />
                                </th>
                                <th scope="col" class="min-w-[165px] px-3 py-3">
                                    GRADO Y SECCIÓN
                                </th>
                                <th scope="col" class="min-w-[140px] px-3 py-3">
                                    AULA / PABELLÓN
                                </th>
                                <th scope="col" class="w-24 px-3 py-3 text-center">
                                    VACANTES
                                </th>
                                <th scope="col" class="min-w-[240px] px-3 py-3">
                                    DOCENTE TUTOR TITULAR
                                </th>
                                <th scope="col" class="min-w-[190px] px-3 py-3">
                                    COTUTOR / ACOMPAÑAMIENTO
                                </th>
                                <th scope="col" class="w-40 px-3 py-3">
                                    HORARIO TOE SEMANAL
                                </th>
                                <th scope="col" class="w-32 px-3 py-3 text-center">
                                    ESTADO PAT
                                </th>
                                <th scope="col" class="w-28 px-3 py-3 text-center">
                                    SIAGIE
                                </th>
                                <th scope="col" class="w-20 px-3 py-3 text-right">
                                    ACCIONES
                                </th>
                            </tr>
                        </thead>

                        <tbody
                            class="divide-y divide-[#f1f5f9] dark:divide-neutral-800"
                        >
                            {#each groupedRows as grp (grp.key)}
                                {@const isOpen = !collapsedGroups.has(grp.key)}

                                {#if groupBy !== 'none'}
                                    <!-- Group Header Row -->
                                    <tr
                                        class="border-y border-[#dbe4ee] bg-[#edf2f8] dark:border-neutral-700 dark:bg-neutral-800/90"
                                    >
                                        <td colspan="6" class="px-3 py-2">
                                            <button
                                                type="button"
                                                aria-expanded={isOpen}
                                                onclick={() =>
                                                    toggleGroupCollapse(grp.key)}
                                                class="flex items-center gap-2 text-left"
                                            >
                                                {#if isOpen}
                                                    <ChevronDown
                                                        class="h-3.5 w-3.5 text-[#475569] dark:text-neutral-300"
                                                    />
                                                {:else}
                                                    <ChevronRight
                                                        class="h-3.5 w-3.5 text-[#475569] dark:text-neutral-300"
                                                    />
                                                {/if}
                                                <span
                                                    class="text-xs font-bold text-[#1e293b] dark:text-white"
                                                >
                                                    {grp.title}
                                                    {#if grp.subtitle}
                                                        <span
                                                            class="font-semibold text-[#475569] dark:text-neutral-300"
                                                        >
                                                            {grp.subtitle}
                                                        </span>
                                                    {/if}
                                                </span>
                                                <span
                                                    class="rounded-full bg-white px-2 py-0.5 text-[10.5px] font-semibold text-[#475569] shadow-2xs dark:bg-neutral-700 dark:text-neutral-200"
                                                >
                                                    {grp.rows.length}
                                                    {grp.rows.length === 1
                                                        ? 'Sección'
                                                        : 'Secciones'}
                                                </span>
                                            </button>
                                        </td>
                                        <td
                                            colspan="4"
                                            class="px-3 py-2 text-right text-[11px]"
                                        >
                                            <span
                                                class="font-medium text-[#475569] dark:text-neutral-300"
                                            >
                                                {grp.totalEnrolled} Matriculados
                                            </span>
                                            <span
                                                class="ml-3 inline-flex items-center gap-1 font-bold {grp.assignedPct ===
                                                100
                                                    ? 'text-[#008784] dark:text-teal-400'
                                                    : 'text-amber-600 dark:text-amber-400'}"
                                            >
                                                <CheckCircle2 class="h-3.5 w-3.5" />
                                                {grp.assignedPct}% Asignado
                                            </span>
                                        </td>
                                    </tr>
                                {/if}

                                {#if isOpen}
                                    {#each grp.rows as row (row.key)}
                                        <tr
                                            class="group transition-colors hover:bg-[#f8fafc] dark:hover:bg-neutral-800/40"
                                        >
                                            <!-- Checkbox -->
                                            <td class="px-3 py-2.5">
                                                <input
                                                    type="checkbox"
                                                    aria-label="Seleccionar {row.grade.name} {row.section.section}"
                                                    checked={selectedIds.has(
                                                        row.section.id,
                                                    )}
                                                    onchange={() =>
                                                        toggleSelectRow(
                                                            row.section.id,
                                                        )}
                                                    class="h-3.5 w-3.5 rounded-[3px] border-[#cbd5e1] accent-[#714B67]"
                                                />
                                            </td>

                                            <!-- Grado y Sección -->
                                            <td class="px-3 py-2.5">
                                                <div
                                                    class="flex items-center gap-2"
                                                >
                                                    <span
                                                        class="h-1.5 w-1.5 shrink-0 rounded-full {getLevelDot(
                                                            row.level.code,
                                                        )}"
                                                    ></span>
                                                    <span
                                                        class="font-bold text-[#0f172a] dark:text-white"
                                                    >
                                                        {row.grade.name} "{row
                                                            .section.section}"
                                                    </span>
                                                </div>
                                            </td>

                                            <!-- Aula / Pabellón -->
                                            <td
                                                class="px-3 py-2.5 text-[11.5px] text-[#475569] dark:text-neutral-300"
                                            >
                                                {row.roomLabel}
                                            </td>

                                            <!-- Vacantes (Enrolled / Capacity pill) -->
                                            <td class="px-3 py-2.5 text-center">
                                                <span
                                                    class="inline-flex items-center rounded-[5px] bg-[#edf2f7] px-2 py-0.5 font-mono text-[11px] font-bold tabular-nums text-[#334155] dark:bg-neutral-800 dark:text-neutral-200"
                                                >
                                                    {row.enrolled} / {row.capacity}
                                                </span>
                                            </td>

                                            <!-- Docente Tutor Titular -->
                                            <td class="px-3 py-2.5">
                                                {#if row.hasTutor}
                                                    <div
                                                        class="flex items-center gap-2.5"
                                                    >
                                                        {#if row.matchedTeacher?.photo_url}
                                                            <img
                                                                src={row
                                                                    .matchedTeacher
                                                                    .photo_url}
                                                                alt={row.tutorName}
                                                                class="h-7 w-7 shrink-0 rounded-full border border-[#e2e8f0] object-cover"
                                                            />
                                                        {:else}
                                                            <span
                                                                aria-hidden="true"
                                                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[10.5px] font-bold {getDarkAvatarTone(
                                                                    row.tutorName,
                                                                )}"
                                                            >
                                                                {getInitials(
                                                                    row.tutorName,
                                                                )}
                                                            </span>
                                                        {/if}
                                                        <div
                                                            class="min-w-0 leading-tight"
                                                        >
                                                            <div
                                                                class="truncate font-bold text-[#0f172a] dark:text-white"
                                                            >
                                                                {row.tutorName}
                                                            </div>
                                                            <div
                                                                class="mt-0.5 truncate text-[10.5px] text-[#64748b] dark:text-neutral-400"
                                                            >
                                                                {#if row.matchedTeacher?.specialty || row.matchedTeacher?.document_number}
                                                                    {row
                                                                        .matchedTeacher
                                                                        .specialty ??
                                                                        row
                                                                            .level
                                                                            .name}{#if row.matchedTeacher.document_number}
                                                                        · DNI
                                                                        {row
                                                                            .matchedTeacher
                                                                            .document_number}
                                                                    {/if}
                                                                {:else}
                                                                    Tutor Titular
                                                                    · {row.level
                                                                        .name}
                                                                {/if}
                                                            </div>
                                                        </div>
                                                    </div>
                                                {:else}
                                                    <button
                                                        type="button"
                                                        disabled={!canManage}
                                                        onclick={() =>
                                                            openAssignModal(
                                                                row,
                                                            )}
                                                        class="inline-flex items-center gap-1.5 rounded-[5px] border border-dashed border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800 transition hover:bg-amber-100 disabled:cursor-default dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300"
                                                    >
                                                        <UserPlus
                                                            class="h-3 w-3"
                                                        />
                                                        <span>
                                                            Asignar docente
                                                            titular
                                                        </span>
                                                    </button>
                                                {/if}
                                            </td>

                                            <!-- Cotutor / Acompañamiento -->
                                            <td class="px-3 py-2.5">
                                                {#if row.hasCoTutor}
                                                    <span
                                                        class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-[#008784] dark:text-teal-400"
                                                    >
                                                        <UserCheck
                                                            class="h-3.5 w-3.5 shrink-0"
                                                        />
                                                        <span class="truncate">
                                                            {row.coTutorName}
                                                        </span>
                                                    </span>
                                                {:else}
                                                    <span
                                                        class="text-[11px] text-[#94a3b8] dark:text-neutral-500"
                                                    >
                                                        - Titular Directo -
                                                    </span>
                                                {/if}
                                            </td>

                                            <!-- Horario TOE Semanal -->
                                            <td
                                                class="px-3 py-2.5 font-mono text-[11px] text-[#475569] dark:text-neutral-300"
                                            >
                                                <span
                                                    class="inline-flex items-center gap-1.5"
                                                >
                                                    <Calendar
                                                        class="h-3 w-3 shrink-0 text-[#94a3b8]"
                                                    />
                                                    <span>
                                                        {row.toeSchedule}
                                                    </span>
                                                </span>
                                            </td>

                                            <!-- Estado PAT -->
                                            <td class="px-3 py-2.5 text-center">
                                                {#if row.hasTutor}
                                                    <span
                                                        class="inline-flex items-center rounded-[5px] bg-[#b2f0e8] px-2.5 py-0.5 text-[10.5px] font-bold text-[#006b68] dark:bg-teal-950/70 dark:text-teal-300"
                                                    >
                                                        PAT Aprobado
                                                    </span>
                                                {:else}
                                                    <span
                                                        class="inline-flex items-center rounded-[5px] bg-amber-100 px-2.5 py-0.5 text-[10.5px] font-bold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
                                                    >
                                                        Pendiente
                                                    </span>
                                                {/if}
                                            </td>

                                            <!-- SIAGIE -->
                                            <td class="px-3 py-2.5 text-center">
                                                {#if row.hasTutor}
                                                    <span
                                                        class="inline-flex items-center gap-1 rounded-[5px] bg-[#e2e8f0] px-2 py-0.5 text-[10.5px] font-semibold text-[#334155] dark:bg-neutral-800 dark:text-neutral-200"
                                                    >
                                                        <span
                                                            class="h-1.5 w-1.5 rounded-full bg-[#475569] dark:bg-neutral-400"
                                                        ></span>
                                                        Homologado
                                                    </span>
                                                {:else}
                                                    <span
                                                        class="inline-flex items-center gap-1 rounded-[5px] bg-rose-50 px-2 py-0.5 text-[10.5px] font-semibold text-rose-700 dark:bg-rose-950/50 dark:text-rose-300"
                                                    >
                                                        <span
                                                            class="h-1.5 w-1.5 rounded-full bg-rose-500"
                                                        ></span>
                                                        Pendiente
                                                    </span>
                                                {/if}
                                            </td>

                                            <!-- Acciones -->
                                            <td
                                                class="px-3 py-2.5 text-right whitespace-nowrap"
                                            >
                                                <div
                                                    class="inline-flex items-center justify-end gap-1"
                                                >
                                                    {#if canManage}
                                                        <button
                                                            type="button"
                                                            onclick={() =>
                                                                openAssignModal(
                                                                    row,
                                                                )}
                                                            title="Editar tutoría"
                                                            class="rounded-[4px] p-1 text-[#64748b] transition hover:bg-[#f1f5f9] hover:text-[#714B67] dark:hover:bg-neutral-800 dark:hover:text-purple-300"
                                                        >
                                                            <Pencil
                                                                class="h-3.5 w-3.5"
                                                            />
                                                        </button>
                                                    {/if}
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
                                                        title="Ver ficha completa de sección"
                                                        class="rounded-[4px] p-1 text-[#64748b] transition hover:bg-[#f1f5f9] hover:text-[#008784] dark:hover:bg-neutral-800 dark:hover:text-teal-300"
                                                    >
                                                        <FileText
                                                            class="h-3.5 w-3.5"
                                                        />
                                                    </Link>
                                                </div>
                                            </td>
                                        </tr>
                                    {/each}
                                {/if}
                            {:else}
                                <tr>
                                    <td
                                        colspan="10"
                                        class="px-4 py-14 text-center text-xs text-[#64748b] dark:text-neutral-400"
                                    >
                                        No se encontraron secciones para los
                                        filtros seleccionados.
                                        {#if searchQuery || selectedLevelId !== null || selectedShiftId !== null || quickFilter !== 'all'}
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
                    </table>
                </div>

                <!-- Bottom Normative Footer inside Card -->
                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-[#e2e8f0] bg-[#f8fafc] px-4 py-2.5 text-[11.5px] text-[#475569] dark:border-neutral-800 dark:bg-neutral-800/60 dark:text-neutral-300"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <span>
                            Total Secciones Activas:
                            <strong class="text-[#0f172a] dark:text-white">
                                {totalSections}
                            </strong>
                        </span>
                        <span class="text-[#cbd5e1]">•</span>
                        <span>
                            Alumnos con Acompañamiento:
                            <strong class="text-[#0f172a] dark:text-white">
                                {totalEnrolled.toLocaleString('es-PE')}
                                matriculados
                            </strong>
                        </span>
                    </div>
                    <span class="text-[#64748b] dark:text-neutral-400">
                        Normativa TOECE MINEDU R.V.M. 212-2020 / Plan Nacional
                        {currentSchoolYear?.name ?? '2025'}
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Asignar / Editar Tutor de Sección -->
{#if showAssignModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => {
                if (!isSavingAssign) showAssignModal = false;
            }}
            class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="assign-tutor-title"
            class="relative z-10 w-full max-w-lg overflow-hidden rounded-[8px] border border-[#e2e8f0] bg-white shadow-2xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#e2e8f0] bg-[#f8fafc] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div class="flex items-center gap-2">
                    <UserPlus class="h-4 w-4 text-[#714B67]" />
                    <h2
                        id="assign-tutor-title"
                        class="text-sm font-bold text-[#0f172a] dark:text-white"
                    >
                        Asignar Tutor y Acompañamiento
                    </h2>
                </div>
                <button
                    type="button"
                    disabled={isSavingAssign}
                    onclick={() => (showAssignModal = false)}
                    class="rounded p-1 text-[#64748b] hover:bg-[#e2e8f0]"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <form onsubmit={submitAssignTutor} class="space-y-4 p-5 text-xs">
                <div>
                    <label
                        for="assign-classroom"
                        class="block font-semibold text-[#334155] dark:text-neutral-300"
                    >
                        Grado y Sección *
                    </label>
                    <select
                        id="assign-classroom"
                        value={String(assignClassroomId)}
                        onchange={(e) =>
                            handleAssignClassroomChange(
                                (e.currentTarget as HTMLSelectElement).value,
                            )}
                        class="mt-1 w-full rounded-[5px] border border-[#cbd5e1] bg-white px-2.5 py-2 text-xs text-[#0f172a] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    >
                        {#each allRows as r (r.section.id)}
                            <option value={String(r.section.id)}>
                                {r.level.name} · {r.grade.name} "{r.section
                                    .section}" ({r.roomLabel})
                            </option>
                        {/each}
                    </select>
                </div>

                {#if teachers.length > 0}
                    <div>
                        <label
                            for="assign-teacher-select"
                            class="block font-semibold text-[#334155] dark:text-neutral-300"
                        >
                            Seleccionar del Directorio de Docentes
                        </label>
                        <select
                            id="assign-teacher-select"
                            value={assignSelectedTeacherId}
                            onchange={(e) =>
                                handleTeacherPick(
                                    (e.currentTarget as HTMLSelectElement)
                                        .value,
                                )}
                            class="mt-1 w-full rounded-[5px] border border-[#cbd5e1] bg-white px-2.5 py-2 text-xs text-[#0f172a] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        >
                            <option value="">
                                — Seleccionar docente registrado (opcional) —
                            </option>
                            {#each teachers as t (t.id)}
                                <option value={String(t.id)}>
                                    {t.title ? `${t.title} ` : ''}{t.last_name},
                                    {t.first_name}{t.specialty
                                        ? ` · ${t.specialty}`
                                        : ''}
                                </option>
                            {/each}
                        </select>
                    </div>
                {/if}

                <div>
                    <label
                        for="assign-tutor-name"
                        class="block font-semibold text-[#334155] dark:text-neutral-300"
                    >
                        Docente Tutor Titular
                    </label>
                    <input
                        id="assign-tutor-name"
                        type="text"
                        maxlength="150"
                        placeholder="EJ. PROF. CARMEN ROSA MORALES"
                        bind:value={assignTutorText}
                        oninput={(e) =>
                            (assignTutorText =
                                e.currentTarget.value.toUpperCase())}
                        class="mt-1 w-full rounded-[5px] border border-[#cbd5e1] bg-white px-2.5 py-2 text-xs uppercase text-[#0f172a] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <div>
                    <label
                        for="assign-cotutor-name"
                        class="block font-semibold text-[#334155] dark:text-neutral-300"
                    >
                        Cotutor / Acompañamiento (Psicopedagogía / Orientación)
                    </label>
                    <input
                        id="assign-cotutor-name"
                        type="text"
                        maxlength="150"
                        placeholder="EJ. LIC. ANDREA PAZ (PSICOPEDAGOGA)"
                        bind:value={assignCoTutorText}
                        oninput={(e) =>
                            (assignCoTutorText =
                                e.currentTarget.value.toUpperCase())}
                        class="mt-1 w-full rounded-[5px] border border-[#cbd5e1] bg-white px-2.5 py-2 text-xs uppercase text-[#0f172a] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <div
                    class="flex justify-end gap-2 border-t border-[#e2e8f0] pt-3.5 dark:border-neutral-800"
                >
                    <button
                        type="button"
                        disabled={isSavingAssign}
                        onclick={() => (showAssignModal = false)}
                        class="rounded-[5px] border border-[#d8e0e8] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#475569] hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        disabled={isSavingAssign}
                        class="rounded-[5px] bg-[#714B67] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#5c3c54] disabled:opacity-60"
                    >
                        {isSavingAssign ? 'Guardando...' : 'Guardar Asignación'}
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}
