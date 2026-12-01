<script lang="ts">
    import { Link, page, useForm } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import Building2 from '@lucide/svelte/icons/building-2';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import CirclePlus from '@lucide/svelte/icons/circle-plus';
    import Clock from '@lucide/svelte/icons/clock';
    import ExternalLink from '@lucide/svelte/icons/external-link';
    import Eye from '@lucide/svelte/icons/eye';
    import FileText from '@lucide/svelte/icons/file-text';
    import Info from '@lucide/svelte/icons/info';
    import Phone from '@lucide/svelte/icons/phone';
    import RotateCcw from '@lucide/svelte/icons/rotate-ccw';
    import Save from '@lucide/svelte/icons/save';
    import Search from '@lucide/svelte/icons/search';
    import Sun from '@lucide/svelte/icons/sun';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import UserPlus from '@lucide/svelte/icons/user-plus';
    import Users from '@lucide/svelte/icons/users';
    import X from '@lucide/svelte/icons/x';
    import { toUrl } from '@/lib/utils';
    import institutionalRoutes from '@/routes/institutional';
    import studentsRoutes from '@/routes/students';
    import type {
        AvailableClassroomStudent,
        Classroom,
        ClassroomEnrolledStudent,
        ClassroomScheduleCell,
        ClassroomScheduleColor,
        ClassroomScheduleSlot,
        EducationalLevel,
        Grade,
        SchoolShift,
    } from '@/types/institutional';

    export interface ClassroomInitialDefaults {
        level_id?: number | null;
        grade_id?: number | null;
        grade?: string | null;
        shift_id?: number | null;
        capacity?: number | null;
        section?: string | null;
    }

    let {
        mode,
        classroom = null,
        hierarchy = [],
        levels = [],
        grades = [],
        shifts = [],
        allShifts = [],
        currentSchoolYear = null,
        institutionTolerances = {
            entry_tolerance_minutes: 10,
            early_exit_tolerance_minutes: 15,
        },
        classroomStudents = [],
        availableStudents = [],
        initialDefaults = {},
    }: {
        mode: 'create' | 'edit';
        classroom?: Classroom | null;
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
        institutionTolerances?: {
            entry_tolerance_minutes: number;
            early_exit_tolerance_minutes: number;
        };
        classroomStudents?: ClassroomEnrolledStudent[];
        availableStudents?: AvailableClassroomStudent[];
        initialDefaults?: ClassroomInitialDefaults;
    } = $props();

    type ModalTab = 'general' | 'students' | 'schedule' | 'notes';
    type ClassroomStatusValue = 'ACTIVE' | 'ENROLLING' | 'CLOSED';
    let activeTab = $state<ModalTab>(
        untrack(() => (mode === 'create' ? 'general' : 'students')),
    );
    let sectionTouched = $state<boolean>(false);
    let studentSortDirection = $state<'ascending' | 'descending'>('ascending');
    let studentSearchQuery = $state<string>('');
    let tablistEl = $state<HTMLDivElement | null>(null);

    let assignedStudents = $state<ClassroomEnrolledStudent[]>(
        untrack(() => [...classroomStudents]),
    );
    let addStudentModalOpen = $state<boolean>(false);
    let modalSearchQuery = $state<string>('');
    let modalFilter = $state<'all' | 'unassigned'>('all');
    let modalVisibleLimit = $state<number>(60);
    let modalSelectedIds = $state<number[]>([]);

    const studentNameCollator = new Intl.Collator('es', {
        numeric: true,
        sensitivity: 'base',
    });

    function normalizeSearchText(value: string): string {
        return value
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    const assignedStudentIdSet = $derived(
        new Set(assignedStudents.map((st) => st.id)),
    );

    const sortedClassroomStudents = $derived.by(() => {
        const dir = studentSortDirection === 'ascending' ? 1 : -1;
        const term = normalizeSearchText(studentSearchQuery);

        const filtered = term
            ? assignedStudents.filter((st) => {
                  const haystack = normalizeSearchText(
                      `${st.last_name ?? ''} ${st.first_name ?? ''} ${st.code ?? ''} ${st.document_number ?? ''}`,
                  );
                  return haystack.includes(term);
              })
            : [...assignedStudents];

        return filtered.sort((a, b) => {
            const lastCmp = studentNameCollator.compare(
                (a.last_name ?? '').trim(),
                (b.last_name ?? '').trim(),
            );
            if (lastCmp !== 0) return lastCmp * dir;
            return (
                studentNameCollator.compare(
                    (a.first_name ?? '').trim(),
                    (b.first_name ?? '').trim(),
                ) * dir
            );
        });
    });

    const modalEligibleStudents = $derived.by(() => {
        return availableStudents.filter(
            (st) => !assignedStudentIdSet.has(st.id),
        );
    });

    const modalUnassignedCount = $derived(
        modalEligibleStudents.filter((st) => !st.current_classroom_label)
            .length,
    );

    const modalAllCount = $derived(modalEligibleStudents.length);

    const selectableStudents = $derived.by(() => {
        const term = normalizeSearchText(modalSearchQuery);

        return modalEligibleStudents
            .filter((st) => {
                if (modalFilter === 'unassigned' && st.current_classroom_label) {
                    return false;
                }
                if (!term) return true;
                const haystack = normalizeSearchText(
                    `${st.last_name ?? ''} ${st.first_name ?? ''} ${st.code ?? ''} ${st.document_number ?? ''}`,
                );
                return haystack.includes(term);
            })
            .sort((a, b) => {
                const lastCmp = studentNameCollator.compare(
                    (a.last_name ?? '').trim(),
                    (b.last_name ?? '').trim(),
                );
                if (lastCmp !== 0) return lastCmp;
                return studentNameCollator.compare(
                    (a.first_name ?? '').trim(),
                    (b.first_name ?? '').trim(),
                );
            });
    });

    const visibleSelectableStudents = $derived(
        selectableStudents.slice(0, modalVisibleLimit),
    );

    function openAddStudentModal() {
        modalSearchQuery = '';
        modalSelectedIds = [];
        modalVisibleLimit = 60;
        const hasUnassigned = availableStudents.some(
            (st) =>
                !assignedStudentIdSet.has(st.id) && !st.current_classroom_label,
        );
        modalFilter = hasUnassigned ? 'unassigned' : 'all';
        addStudentModalOpen = true;
    }

    function setModalFilter(next: 'all' | 'unassigned') {
        modalFilter = next;
        modalVisibleLimit = 60;
    }

    function closeAddStudentModal() {
        addStudentModalOpen = false;
        modalSelectedIds = [];
    }

    function toggleModalStudent(studentId: number) {
        if (modalSelectedIds.includes(studentId)) {
            modalSelectedIds = modalSelectedIds.filter(
                (id) => id !== studentId,
            );
            return;
        }
        if (modalSelectedIds.length >= vacancies) {
            return;
        }
        modalSelectedIds = [...modalSelectedIds, studentId];
    }

    function confirmAddStudents() {
        if (modalSelectedIds.length === 0) {
            closeAddStudentModal();
            return;
        }

        const today = new Date().toISOString().slice(0, 10);
        const selectedSet = new Set(modalSelectedIds);
        const toAdd: ClassroomEnrolledStudent[] = availableStudents
            .filter(
                (st) =>
                    selectedSet.has(st.id) && !assignedStudentIdSet.has(st.id),
            )
            .map((st) => ({
                id: st.id,
                enrollment_id: -st.id,
                code: st.code,
                document_number: st.document_number ?? null,
                first_name: st.first_name,
                last_name: st.last_name,
                photo_url: st.photo_url ?? null,
                gender: st.gender ?? null,
                age: st.age ?? null,
                status: 'ACTIVE',
                enrolled_at: today,
                enrollment_condition: st.enrollment_condition ?? 'REGULAR',
                guardian_name: st.guardian_name ?? null,
                guardian_relationship: st.guardian_relationship ?? null,
                guardian_phone: st.guardian_phone ?? null,
                payment_status: st.payment_status ?? 'AL DÍA',
            }));

        assignedStudents = [...assignedStudents, ...toAdd];
        closeAddStudentModal();
    }

    function assignSingleStudent(st: AvailableClassroomStudent) {
        if (vacancies <= 0 || assignedStudentIdSet.has(st.id)) {
            return;
        }

        const today = new Date().toISOString().slice(0, 10);
        assignedStudents = [
            ...assignedStudents,
            {
                id: st.id,
                enrollment_id: -st.id,
                code: st.code,
                document_number: st.document_number ?? null,
                first_name: st.first_name,
                last_name: st.last_name,
                photo_url: st.photo_url ?? null,
                gender: st.gender ?? null,
                age: st.age ?? null,
                status: 'ACTIVE',
                enrolled_at: today,
                enrollment_condition: st.enrollment_condition ?? 'REGULAR',
                guardian_name: st.guardian_name ?? null,
                guardian_relationship: st.guardian_relationship ?? null,
                guardian_phone: st.guardian_phone ?? null,
                payment_status: st.payment_status ?? 'AL DÍA',
            },
        ];

        if (modalSelectedIds.includes(st.id)) {
            modalSelectedIds = modalSelectedIds.filter((id) => id !== st.id);
        }
    }

    function removeAssignedStudent(studentId: number) {
        assignedStudents = assignedStudents.filter((st) => st.id !== studentId);
    }

    function handleModalKeydown(e: KeyboardEvent) {
        if (e.key === 'Escape') {
            if (editingCell !== null) {
                e.preventDefault();
                closeCellEditor();
            } else if (addStudentModalOpen) {
                e.preventDefault();
                closeAddStudentModal();
            }
        }
    }

    function toggleStudentNameSort() {
        studentSortDirection =
            studentSortDirection === 'ascending' ? 'descending' : 'ascending';
    }

    const rawPageError = $derived(
        (page.props.errors as Record<string, string> | undefined)?.error ?? null,
    );

    function findExistingSections(
        levelId: number,
        gradeId: number | null,
        gradeName: string,
        shiftId: number | null,
    ): string[] {
        const level = hierarchy.find((l) => l.id === levelId);
        if (!level) return [];

        const normalizedGrade = gradeName.trim().toUpperCase();
        const gradeRooms =
            (gradeId
                ? level.grades?.find((g) => g.id === gradeId)?.classrooms
                : undefined) ??
            (level.classrooms ?? []).filter(
                (c) => (c.grade ?? '').trim().toUpperCase() === normalizedGrade,
            );

        return (gradeRooms ?? [])
            .filter((c) => (c.school_shift_id ?? null) === (shiftId ?? null))
            .map((c) => (c.section ?? '').trim().toUpperCase())
            .filter(Boolean);
    }

    function suggestNextFreeSection(
        levelId: number,
        gradeId: number | null,
        gradeName: string,
        shiftId: number | null,
    ): string {
        const used = new Set(
            findExistingSections(levelId, gradeId, gradeName, shiftId),
        );
        for (let code = 65; code <= 90; code++) {
            const letter = String.fromCharCode(code);
            if (!used.has(letter)) return letter;
        }
        return 'A';
    }

    function buildInitialFormData() {
        if (mode === 'edit' && classroom) {
            const match = grades.find(
                (g) =>
                    g.id === classroom.grade_id ||
                    (g.educational_level_id === classroom.educational_level_id &&
                        g.name.toUpperCase() === classroom.grade.toUpperCase()),
            );
            return {
                educational_level_id: classroom.educational_level_id,
                grade_id: match?.id ?? classroom.grade_id ?? null,
                school_shift_id: classroom.school_shift_id ?? null,
                grade: (match?.name ?? classroom.grade ?? '').toUpperCase(),
                section: (classroom.section ?? '').toUpperCase(),
                code: (classroom.code ?? '').toUpperCase(),
                capacity: (classroom.capacity ?? 30) as number | null,
                description: (classroom.description ?? '').toUpperCase(),
                tutor: (classroom.tutor ?? '').toUpperCase(),
                co_tutor: (classroom.co_tutor ?? '').toUpperCase(),
                is_active: classroom.is_active !== false,
                status: (classroom.status ??
                    (classroom.is_active === false
                        ? 'CLOSED'
                        : 'ACTIVE')) as ClassroomStatusValue,
                save_and_new: false,
            };
        }

        const targetLevelId =
            initialDefaults.level_id ?? levels[0]?.id ?? hierarchy[0]?.id ?? 0;

        let targetGradeId: number | null = null;
        let targetGradeName = '';

        if (initialDefaults.grade_id) {
            const matched = grades.find(
                (g) => g.id === initialDefaults.grade_id,
            );
            targetGradeId = initialDefaults.grade_id;
            targetGradeName = (
                initialDefaults.grade ??
                matched?.name ??
                ''
            ).toUpperCase();
        } else if (initialDefaults.grade) {
            const matched = grades.find(
                (g) =>
                    g.educational_level_id === targetLevelId &&
                    g.name.toUpperCase() ===
                        initialDefaults.grade?.toUpperCase(),
            );
            targetGradeId = matched?.id ?? null;
            targetGradeName = initialDefaults.grade.toUpperCase();
        } else {
            const first = grades
                .filter((g) => g.educational_level_id === targetLevelId)
                .sort(
                    (a, b) => (a.display_order ?? 0) - (b.display_order ?? 0),
                )[0];
            targetGradeId = first?.id ?? null;
            targetGradeName = (first?.name ?? '').toUpperCase();
        }

        const targetShiftId =
            initialDefaults.shift_id ?? shifts[0]?.id ?? null;
        const targetSection = initialDefaults.section
            ? initialDefaults.section.toUpperCase()
            : suggestNextFreeSection(
                  targetLevelId,
                  targetGradeId,
                  targetGradeName,
                  targetShiftId,
              );

        return {
            educational_level_id: targetLevelId,
            grade_id: targetGradeId,
            school_shift_id: targetShiftId,
            grade: targetGradeName,
            section: targetSection,
            code: '',
            capacity: (initialDefaults.capacity ?? 30) as number | null,
            description: '',
            tutor: '',
            co_tutor: '',
            is_active: true,
            status: 'ACTIVE' as ClassroomStatusValue,
            save_and_new: false,
        };
    }

    const form = useForm(untrack(() => buildInitialFormData()));

    const isEditing = $derived(mode === 'edit' && classroom !== null);

    const existingSectionsForCombo = $derived(
        findExistingSections(
            Number(form.educational_level_id),
            form.grade_id,
            form.grade,
            form.school_shift_id,
        ),
    );

    function formatTimeShort(time?: string | null): string {
        if (!time) return '—';
        return time.slice(0, 5);
    }

    const availableLevels = $derived.by((): EducationalLevel[] => {
        const list = [...levels];
        if (isEditing && classroom) {
            const currentLvl = hierarchy.find(
                (l) => l.id === classroom.educational_level_id,
            );
            if (currentLvl && !list.some((l) => l.id === currentLvl.id)) {
                list.push(currentLvl);
            }
        }
        return list;
    });

    const availableGradesForLevel = $derived.by((): Grade[] => {
        const levelId = Number(form.educational_level_id);
        const list = grades
            .filter((g) => g.educational_level_id === levelId)
            .sort((a, b) => (a.display_order ?? 0) - (b.display_order ?? 0));
        if (isEditing && classroom?.grade_id) {
            const hierarchyLevel = hierarchy.find((l) => l.id === levelId);
            const inactiveMatch = hierarchyLevel?.grades?.find(
                (g) => g.id === classroom?.grade_id,
            );
            if (
                inactiveMatch &&
                !list.some((g) => g.id === inactiveMatch.id)
            ) {
                return [...list, inactiveMatch];
            }
        }
        return list;
    });

    const availableShifts = $derived.by((): SchoolShift[] => {
        const list = [...shifts];
        if (isEditing && classroom?.school_shift_id) {
            const currentShiftId = classroom.school_shift_id;
            if (!list.some((s) => s.id === currentShiftId)) {
                const inactiveShift =
                    allShifts.find((s) => s.id === currentShiftId) ??
                    classroom.shift ??
                    null;
                if (inactiveShift) {
                    list.push(inactiveShift);
                }
            }
        }
        return list;
    });

    const selectedLevel = $derived(
        availableLevels.find(
            (l) => l.id === Number(form.educational_level_id),
        ) ??
            hierarchy.find((l) => l.id === Number(form.educational_level_id)) ??
            null,
    );

    const selectedGradeObj = $derived(
        availableGradesForLevel.find((g) => g.id === Number(form.grade_id)) ??
            null,
    );

    const selectedShift = $derived(
        form.school_shift_id
            ? (availableShifts.find(
                  (s) => s.id === Number(form.school_shift_id),
              ) ??
                  allShifts.find(
                      (s) => s.id === Number(form.school_shift_id),
                  ) ??
                  classroom?.shift ??
                  null)
            : null,
    );

    const enrolledCount = $derived(assignedStudents.length);

    const capacityNum = $derived(Math.max(1, Number(form.capacity) || 30));
    const vacancies = $derived(Math.max(0, capacityNum - enrolledCount));
    const occupancyPct = $derived(
        capacityNum > 0
            ? Math.min(100, Math.round((enrolledCount / capacityNum) * 100))
            : 0,
    );

    const computedInternalCode = $derived.by(() => {
        const customCode = form.code.trim().toUpperCase();
        if (customCode) return customCode;
        const lvlCode = (selectedLevel?.code ?? 'GEN').toUpperCase().slice(0, 4);
        const ord = selectedGradeObj?.display_order ?? 1;
        const ordPad = String(ord).padStart(2, '0');
        const sec = (form.section.trim() || 'A').toUpperCase();
        return `${ordPad}-${lvlCode}-${sec}`;
    });

    const effectiveEntryTolerance = $derived(
        selectedShift?.custom_tolerance_minutes ??
            institutionTolerances.entry_tolerance_minutes ??
            10,
    );

    const effectiveExitTolerance = $derived(
        selectedShift?.custom_early_exit_tolerance_minutes ??
            institutionTolerances.early_exit_tolerance_minutes ??
            15,
    );

    const SCHEDULE_DAY_NAMES = [
        'LUNES',
        'MARTES',
        'MIÉRCOLES',
        'JUEVES',
        'VIERNES',
    ] as const;

    const SCHEDULE_COLOR_STYLES: Record<ClassroomScheduleColor, string> = {
        plum: 'border-l-[#714B67] bg-[#f4eff3] text-[#4a2e43] dark:bg-purple-950/40 dark:text-purple-200',
        amber: 'border-l-[#d97706] bg-[#fef7e6] text-[#78350f] dark:bg-amber-950/40 dark:text-amber-200',
        emerald:
            'border-l-[#16a34a] bg-[#eafaf1] text-[#065f46] dark:bg-emerald-950/40 dark:text-emerald-200',
        sky: 'border-l-[#0284c7] bg-[#edf6fc] text-[#0c4a6e] dark:bg-sky-950/40 dark:text-sky-200',
        rose: 'border-l-[#e11d48] bg-[#fdf0f3] text-[#881337] dark:bg-rose-950/40 dark:text-rose-200',
        slate: 'border-l-[#64748b] bg-[#f1f5f9] text-[#334155] dark:bg-neutral-800 dark:text-neutral-200',
    };

    const SCHEDULE_COLOR_OPTIONS: Array<{
        value: ClassroomScheduleColor;
        label: string;
        swatch: string;
    }> = [
        { value: 'plum', label: 'MORADO', swatch: 'bg-[#714B67]' },
        { value: 'amber', label: 'ÁMBAR', swatch: 'bg-[#d97706]' },
        { value: 'emerald', label: 'VERDE', swatch: 'bg-[#16a34a]' },
        { value: 'sky', label: 'AZUL', swatch: 'bg-[#0284c7]' },
        { value: 'rose', label: 'ROSA', swatch: 'bg-[#e11d48]' },
        { value: 'slate', label: 'GRIS', swatch: 'bg-[#64748b]' },
    ];

    function parseMinutes(hhmm?: string | null, fallback = 465): number {
        if (!hhmm) return fallback;
        const [hStr, mStr] = hhmm.split(':');
        const h = Number(hStr);
        const m = Number(mStr);
        if (Number.isNaN(h) || Number.isNaN(m)) return fallback;
        return h * 60 + m;
    }

    function minutesToTime(totalMin: number): string {
        const clamped = ((totalMin % 1440) + 1440) % 1440;
        const h = String(Math.floor(clamped / 60)).padStart(2, '0');
        const m = String(clamped % 60).padStart(2, '0');
        return `${h}:${m}`;
    }

    function getCnebAreasForLevel(
        lvlCode: string,
    ): Array<{ area: string; teacher: string; color: ClassroomScheduleColor }> {
        if (lvlCode.includes('INI')) {
            return [
                {
                    area: 'COMUNICACIÓN INTEGRAL',
                    teacher: 'CNEB CICLO II',
                    color: 'plum',
                },
                {
                    area: 'PSICOMOTRICIDAD',
                    teacher: 'DESARROLLO CORPORAL',
                    color: 'emerald',
                },
                {
                    area: 'DESCUBRIMIENTO DEL MUNDO',
                    teacher: 'INDAGACIÓN INICIAL',
                    color: 'amber',
                },
                {
                    area: 'PERSONAL SOCIAL',
                    teacher: 'IDENTIDAD Y CONVIVENCIA',
                    color: 'sky',
                },
                {
                    area: 'JUEGO EN SECTORES',
                    teacher: 'ACTIVIDAD AUTÓNOMA',
                    color: 'rose',
                },
                {
                    area: 'TALLER GRÁFICO-PLÁSTICO',
                    teacher: 'EXPRESIÓN ARTÍSTICA',
                    color: 'slate',
                },
            ];
        }

        if (lvlCode.includes('SEC')) {
            return [
                {
                    area: 'MATEMÁTICA',
                    teacher: 'COMPETENCIAS CNEB',
                    color: 'amber',
                },
                {
                    area: 'COMUNICACIÓN',
                    teacher: 'LECTURA Y ESCRITURA',
                    color: 'plum',
                },
                {
                    area: 'CIENCIA Y TECNOL.',
                    teacher: 'INDAGACIÓN CIENTÍFICA',
                    color: 'emerald',
                },
                {
                    area: 'CIENCIAS SOCIALES',
                    teacher: 'HISTORIA Y GEOGRAFÍA',
                    color: 'sky',
                },
                {
                    area: 'INGLÉS',
                    teacher: 'LENGUA EXTRANJERA',
                    color: 'slate',
                },
                {
                    area: 'EDUCACIÓN FÍSICA',
                    teacher: 'VIDA SALUDABLE',
                    color: 'rose',
                },
                {
                    area: 'EDUC. PARA EL TRABAJO',
                    teacher: 'GESTIÓN DE PROYECTOS',
                    color: 'emerald',
                },
                {
                    area: 'TUTORÍA Y DPCC',
                    teacher: 'ORIENTACIÓN EDUCATIVA',
                    color: 'plum',
                },
            ];
        }

        return [
            {
                area: 'COMUNICACIÓN',
                teacher: 'CNEB REGULAR',
                color: 'plum',
            },
            {
                area: 'MATEMÁTICA',
                teacher: 'RESOLUCIÓN PROBLEMAS',
                color: 'amber',
            },
            {
                area: 'CIENCIA Y TECNOL.',
                teacher: 'INDAGACIÓN Y AMBIENTE',
                color: 'emerald',
            },
            {
                area: 'PERSONAL SOCIAL',
                teacher: 'CIUDADANÍA ACTIVA',
                color: 'amber',
            },
            {
                area: 'INGLÉS',
                teacher: 'COMUNICACIÓN ORAL',
                color: 'sky',
            },
            {
                area: 'EDUCACIÓN FÍSICA',
                teacher: 'CORPOREIDAD',
                color: 'rose',
            },
            {
                area: 'ARTE Y CULTURA',
                teacher: 'LENGUAJES ARTÍSTICOS',
                color: 'slate',
            },
            {
                area: 'TUTORÍA Y O.E.',
                teacher: 'ACOMPAÑAMIENTO',
                color: 'plum',
            },
        ];
    }

    function buildCnebTemplate(
        shift: SchoolShift | null,
        level: EducationalLevel | null,
    ): ClassroomScheduleSlot[] {
        const startMin = parseMinutes(shift?.start_time, 465);
        const rawEndMin = parseMinutes(shift?.end_time, 795);
        const endMin = rawEndMin > startMin ? rawEndMin : startMin + 300;
        const areasPool = getCnebAreasForLevel(
            (level?.code ?? '').toUpperCase(),
        );

        const slots: ClassroomScheduleSlot[] = [];
        let cursor = startMin;
        let classBlocksCount = 0;

        while (cursor + 40 <= endMin && classBlocksCount < 8) {
            if (classBlocksCount === 2 && cursor + 60 <= endMin) {
                const brkEnd = cursor + 15;
                slots.push({
                    kind: 'break',
                    start_time: minutesToTime(cursor),
                    end_time: minutesToTime(brkEnd),
                    title: 'RECREO / LONCHERA NUTRITIVA',
                });
                cursor = brkEnd;
            } else if (classBlocksCount === 4 && cursor + 60 <= endMin) {
                const brkEnd = cursor + 15;
                slots.push({
                    kind: 'break',
                    start_time: minutesToTime(cursor),
                    end_time: minutesToTime(brkEnd),
                    title: 'RECREO / PAUSA ACTIVA',
                });
                cursor = brkEnd;
            }

            if (cursor + 40 > endMin) break;
            const blockEnd = Math.min(endMin, cursor + 45);
            const rowIdx = Math.floor(classBlocksCount / 2);
            const cells: ClassroomScheduleCell[] = [0, 1, 2, 3, 4].map(
                (dayIdx) => {
                    const preset =
                        areasPool[(rowIdx * 2 + dayIdx) % areasPool.length];
                    return {
                        area: preset.area,
                        teacher: preset.teacher,
                        color: preset.color,
                    };
                },
            );

            slots.push({
                kind: 'class',
                start_time: minutesToTime(cursor),
                end_time: minutesToTime(blockEnd),
                cells,
            });

            cursor = blockEnd;
            classBlocksCount += 1;
        }

        return slots;
    }

    function cloneScheduleSlots(
        raw?: ClassroomScheduleSlot[] | null,
    ): ClassroomScheduleSlot[] {
        if (!Array.isArray(raw)) return [];
        return raw.map((slot) => {
            if (slot.kind === 'break') {
                return {
                    kind: 'break',
                    start_time: slot.start_time || '10:00',
                    end_time: slot.end_time || '10:15',
                    title: (slot.title || 'RECREO').toUpperCase(),
                };
            }
            const cells = [0, 1, 2, 3, 4].map((idx) => {
                const c = slot.cells?.[idx];
                return {
                    area: (c?.area ?? '').toUpperCase(),
                    teacher: (c?.teacher ?? '').toUpperCase(),
                    color: (c?.color ?? 'plum') as ClassroomScheduleColor,
                };
            });
            return {
                kind: 'class',
                start_time: slot.start_time || '08:00',
                end_time: slot.end_time || '08:45',
                cells,
            };
        });
    }

    let scheduleSlots = $state<ClassroomScheduleSlot[]>(
        untrack(() => {
            if (
                isEditing &&
                classroom?.schedule &&
                Array.isArray(classroom.schedule) &&
                classroom.schedule.length > 0
            ) {
                return cloneScheduleSlots(classroom.schedule);
            }
            return selectedShift
                ? buildCnebTemplate(selectedShift, selectedLevel)
                : [];
        }),
    );

    const cnebPresetAreas = $derived(
        getCnebAreasForLevel((selectedLevel?.code ?? '').toUpperCase()),
    );

    const totalWeeklyHours = $derived.by(() => {
        let count = 0;
        for (const slot of scheduleSlots) {
            if (slot.kind === 'class') {
                for (const cell of slot.cells) {
                    if (cell.area.trim() !== '') {
                        count += 1;
                    }
                }
            }
        }
        return count;
    });

    const areaHoursSummary = $derived.by(() => {
        const map = new Map<
            string,
            { area: string; hours: number; color: ClassroomScheduleColor }
        >();
        for (const slot of scheduleSlots) {
            if (slot.kind !== 'class') continue;
            for (const cell of slot.cells) {
                const key = cell.area.trim().toUpperCase();
                if (!key) continue;
                const existing = map.get(key);
                if (existing) {
                    existing.hours += 1;
                } else {
                    map.set(key, {
                        area: key,
                        hours: 1,
                        color: cell.color,
                    });
                }
            }
        }
        return [...map.values()].sort((a, b) => b.hours - a.hours);
    });

    function nextSlotStartMinutes(): number {
        if (scheduleSlots.length > 0) {
            const last = scheduleSlots[scheduleSlots.length - 1];
            return parseMinutes(last.end_time, 465);
        }
        return parseMinutes(selectedShift?.start_time, 465);
    }

    function addClassBlock() {
        const startMin = nextSlotStartMinutes();
        const endMin = startMin + 45;
        scheduleSlots = [
            ...scheduleSlots,
            {
                kind: 'class',
                start_time: minutesToTime(startMin),
                end_time: minutesToTime(endMin),
                cells: [0, 1, 2, 3, 4].map(() => ({
                    area: '',
                    teacher: '',
                    color: 'plum' as ClassroomScheduleColor,
                })),
            },
        ];
    }

    function addBreakBlock() {
        const startMin = nextSlotStartMinutes();
        const endMin = startMin + 15;
        scheduleSlots = [
            ...scheduleSlots,
            {
                kind: 'break',
                start_time: minutesToTime(startMin),
                end_time: minutesToTime(endMin),
                title: 'RECREO / PAUSA ACTIVA',
            },
        ];
    }

    function regenerateCnebSchedule() {
        scheduleSlots = buildCnebTemplate(selectedShift, selectedLevel);
    }

    function clearSchedule() {
        scheduleSlots = [];
    }

    function removeScheduleSlot(slotIdx: number) {
        scheduleSlots = scheduleSlots.filter((_, idx) => idx !== slotIdx);
    }

    function updateSlotTime(
        slotIdx: number,
        field: 'start_time' | 'end_time',
        value: string,
    ) {
        scheduleSlots = scheduleSlots.map((slot, idx) =>
            idx === slotIdx ? { ...slot, [field]: value } : slot,
        );
    }

    function updateBreakTitle(slotIdx: number, value: string) {
        scheduleSlots = scheduleSlots.map((slot, idx) =>
            idx === slotIdx && slot.kind === 'break'
                ? { ...slot, title: value.toUpperCase() }
                : slot,
        );
    }

    let editingCell = $state<{ slotIdx: number; dayIdx: number } | null>(null);
    let cellDraftArea = $state<string>('');
    let cellDraftTeacher = $state<string>('');
    let cellDraftColor = $state<ClassroomScheduleColor>('plum');
    let cellApplyEntireRow = $state<boolean>(false);

    function openCellEditor(slotIdx: number, dayIdx: number) {
        const slot = scheduleSlots[slotIdx];
        if (!slot || slot.kind !== 'class') return;
        const cell = slot.cells[dayIdx];
        editingCell = { slotIdx, dayIdx };
        cellDraftArea = cell?.area ?? '';
        cellDraftTeacher = cell?.teacher || form.tutor.trim().toUpperCase();
        cellDraftColor = cell?.color ?? 'plum';
        cellApplyEntireRow = false;
    }

    function closeCellEditor() {
        editingCell = null;
    }

    function saveCellEditor() {
        if (!editingCell) return;
        const { slotIdx, dayIdx } = editingCell;
        const updatedCell: ClassroomScheduleCell = {
            area: cellDraftArea.trim().toUpperCase(),
            teacher: cellDraftTeacher.trim().toUpperCase(),
            color: cellDraftColor,
        };

        scheduleSlots = scheduleSlots.map((slot, idx) => {
            if (idx !== slotIdx || slot.kind !== 'class') return slot;
            const nextCells = slot.cells.map((c, dIdx) =>
                cellApplyEntireRow || dIdx === dayIdx ? { ...updatedCell } : c,
            );
            return { ...slot, cells: nextCells };
        });

        closeCellEditor();
    }

    function clearEditingCell() {
        if (!editingCell) return;
        const { slotIdx, dayIdx } = editingCell;
        scheduleSlots = scheduleSlots.map((slot, idx) => {
            if (idx !== slotIdx || slot.kind !== 'class') return slot;
            const nextCells = slot.cells.map((c, dIdx) =>
                cellApplyEntireRow || dIdx === dayIdx
                    ? { area: '', teacher: '', color: 'slate' as ClassroomScheduleColor }
                    : c,
            );
            return { ...slot, cells: nextCells };
        });
        closeCellEditor();
    }

    function handleLevelChange(newLevelId: number) {
        form.educational_level_id = newLevelId;
        form.clearErrors('educational_level_id', 'grade', 'grade_id');
        const first = grades
            .filter((g) => g.educational_level_id === newLevelId)
            .sort((a, b) => (a.display_order ?? 0) - (b.display_order ?? 0))[0];
        form.grade_id = first?.id ?? null;
        form.grade = (first?.name ?? '').toUpperCase();
        if (!isEditing && !sectionTouched) {
            form.section = suggestNextFreeSection(
                newLevelId,
                form.grade_id,
                form.grade,
                form.school_shift_id,
            );
        }
    }

    function handleGradeSelect(gradeIdStr: string) {
        const found = availableGradesForLevel.find(
            (g) => g.id === Number(gradeIdStr),
        );
        form.clearErrors('grade', 'grade_id');
        form.grade_id = found?.id ?? null;
        form.grade = (found?.name ?? '').toUpperCase();
        if (!isEditing && !sectionTouched) {
            form.section = suggestNextFreeSection(
                Number(form.educational_level_id),
                form.grade_id,
                form.grade,
                form.school_shift_id,
            );
        }
    }

    function handleShiftSelect(shiftIdStr: string) {
        form.clearErrors('school_shift_id');
        form.school_shift_id = shiftIdStr ? Number(shiftIdStr) : null;
        if (!isEditing && !sectionTouched) {
            form.section = suggestNextFreeSection(
                Number(form.educational_level_id),
                form.grade_id,
                form.grade,
                form.school_shift_id,
            );
        }
    }

    function handleTabKeydown(e: KeyboardEvent) {
        const order: ModalTab[] = ['general', 'students', 'schedule', 'notes'];
        const idx = order.indexOf(activeTab);
        let nextIdx = idx;
        if (e.key === 'ArrowRight') nextIdx = (idx + 1) % order.length;
        else if (e.key === 'ArrowLeft')
            nextIdx = (idx - 1 + order.length) % order.length;
        else if (e.key === 'Home') nextIdx = 0;
        else if (e.key === 'End') nextIdx = order.length - 1;
        else return;

        e.preventDefault();
        const nextTab = order[nextIdx];
        activeTab = nextTab;
        const btn = tablistEl?.querySelector<HTMLButtonElement>(
            `#classroom-tab-${nextTab}`,
        );
        btn?.focus();
        btn?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }

    function handleSubmit(e: Event) {
        e.preventDefault();

        form.transform((data) => ({
            ...data,
            grade: data.grade.trim().toUpperCase(),
            section: data.section.trim().toUpperCase(),
            code: data.code.trim().toUpperCase(),
            description: data.description.trim().toUpperCase(),
            tutor: data.tutor.trim().toUpperCase(),
            co_tutor: data.co_tutor.trim().toUpperCase(),
            is_active: data.status !== 'CLOSED',
            schedule: scheduleSlots,
            student_ids: assignedStudents.map((st) => st.id),
            save_and_new: false,
        }));

        if (isEditing && classroom) {
            form.put(
                toUrl(
                    institutionalRoutes.classrooms.update({
                        classroom: classroom.id,
                    }),
                ),
                {
                    preserveScroll: true,
                    onError: () => {
                        activeTab = 'general';
                    },
                },
            );
        } else {
            form.post(toUrl(institutionalRoutes.classrooms.store()), {
                preserveScroll: true,
                onError: () => {
                    activeTab = 'general';
                },
            });
        }
    }
</script>

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f4f6f8] uppercase dark:bg-neutral-950"
>
    <!-- Odoo 13 Standalone Form Control Panel -->
    <header
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="submit"
                    form="classroom-standalone-form"
                    disabled={form.processing}
                    class="inline-flex items-center gap-1.5 rounded-[4px] bg-[#714B67] px-4 py-1.5 text-xs font-bold uppercase text-white shadow-xs transition hover:bg-[#5d3d54] disabled:opacity-60"
                >
                    <Save aria-hidden="true" class="h-3.5 w-3.5" />
                    <span>
                        {form.processing
                            ? 'GUARDANDO...'
                            : 'GUARDAR Y CERRAR'}
                    </span>
                </button>

                <Link
                    href={toUrl(institutionalRoutes.structure.classrooms())}
                    class="px-2.5 py-1.5 text-xs font-semibold uppercase text-[#6c757d] transition hover:text-[#212529] dark:text-neutral-400 dark:hover:text-white"
                >
                    DESCARTAR
                </Link>
            </div>

            <div
                class="text-[11px] font-medium text-[#6c757d] dark:text-neutral-400"
            >
                PERÍODO LECTIVO {currentSchoolYear?.name ?? 'ACTUAL'} ·
                <span class="font-semibold text-[#495057] dark:text-neutral-300">
                    GESTIÓN INSTITUCIONAL
                </span>
            </div>
        </div>
    </header>

    <!-- Full-Viewport Odoo Form Sheet Container (Scroll Delegated to Tab Table) -->
    <div
        class="flex min-h-0 flex-1 flex-col overflow-hidden bg-white dark:bg-neutral-900"
    >
        <form
            id="classroom-standalone-form"
            novalidate
            onsubmit={handleSubmit}
            aria-label={isEditing ? 'Editar sección' : 'Crear sección'}
            class="flex min-h-0 w-full flex-1 flex-col overflow-hidden bg-white text-[#212529] dark:bg-neutral-900 dark:text-neutral-100"
        >
            {#if rawPageError}
                <div
                    role="alert"
                    class="mx-6 mt-4 flex shrink-0 items-center gap-2 rounded-[4px] border border-rose-300 bg-rose-50 px-3.5 py-2 text-xs font-medium text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-200"
                >
                    <AlertCircle class="h-4 w-4 shrink-0 text-rose-600" />
                    <span>{rawPageError.toUpperCase()}</span>
                </div>
            {/if}

            <!-- Odoo Notebook Tabs -->
            <div class="flex min-h-0 flex-1 flex-col overflow-hidden">
                <div
                    bind:this={tablistEl}
                    role="tablist"
                    tabindex="-1"
                    aria-label="Detalles de la sección"
                    onkeydown={handleTabKeydown}
                    class="flex shrink-0 overflow-x-auto border-b border-[#dee2e6] bg-[#fafbfc] px-6 dark:border-neutral-800 dark:bg-neutral-900/60"
                >
                    <button
                        type="button"
                        role="tab"
                        id="classroom-tab-general"
                        aria-selected={activeTab === 'general'}
                        tabindex={activeTab === 'general' ? 0 : -1}
                        onclick={() => (activeTab = 'general')}
                        class="notebook-tab inline-flex flex-none items-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold whitespace-nowrap uppercase text-[#6c757d] transition hover:text-[#212529] dark:text-neutral-400 dark:hover:text-white"
                    >
                        <Info aria-hidden="true" class="h-3.5 w-3.5" />
                        <span>INFORMACIÓN GENERAL</span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        id="classroom-tab-students"
                        aria-selected={activeTab === 'students'}
                        tabindex={activeTab === 'students' ? 0 : -1}
                        onclick={() => (activeTab = 'students')}
                        class="notebook-tab inline-flex flex-none items-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold whitespace-nowrap uppercase text-[#6c757d] transition hover:text-[#212529] dark:text-neutral-400 dark:hover:text-white"
                    >
                        <Users aria-hidden="true" class="h-3.5 w-3.5" />
                        <span>ALUMNOS ASIGNADOS ({enrolledCount})</span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        id="classroom-tab-schedule"
                        aria-selected={activeTab === 'schedule'}
                        tabindex={activeTab === 'schedule' ? 0 : -1}
                        onclick={() => (activeTab = 'schedule')}
                        class="notebook-tab inline-flex flex-none items-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold whitespace-nowrap uppercase text-[#6c757d] transition hover:text-[#212529] dark:text-neutral-400 dark:hover:text-white"
                    >
                        <CalendarDays aria-hidden="true" class="h-3.5 w-3.5" />
                        <span>HORARIO ESCOLAR &amp; CARGA LECTIVA</span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        id="classroom-tab-notes"
                        aria-selected={activeTab === 'notes'}
                        tabindex={activeTab === 'notes' ? 0 : -1}
                        onclick={() => (activeTab = 'notes')}
                        class="notebook-tab inline-flex flex-none items-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold whitespace-nowrap uppercase text-[#6c757d] transition hover:text-[#212529] dark:text-neutral-400 dark:hover:text-white"
                    >
                        <FileText aria-hidden="true" class="h-3.5 w-3.5" />
                        <span>NOTAS &amp; OBSERVACIONES SIAGIE</span>
                    </button>
                </div>

                <!-- Tab Panels Container -->
                <div class="flex min-h-0 flex-1 flex-col overflow-hidden">
                    <!-- Panel 0: Información General -->
                    <div
                        role="tabpanel"
                        aria-labelledby="classroom-tab-general"
                        {...(activeTab === 'general'
                            ? {}
                            : { hidden: 'until-found' }) as Record<
                            string,
                            string
                        >}
                        onbeforematch={() => (activeTab = 'general')}
                        class={activeTab === 'general'
                            ? 'min-h-0 flex-1 overflow-y-auto'
                            : ''}
                    >
                        <div class="space-y-5 px-6 py-5">
                            <!-- Hero Row: Section Title Input + Odoo Smart Stat Buttons -->
                            <div
                                class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start"
                            >
                                <!-- Left: Denominación / Letra de la Sección -->
                                <div class="min-w-0 flex-1">
                                    <label
                                        for="m-sec"
                                        class="block text-[11px] font-bold tracking-wider uppercase text-[#6c757d] dark:text-neutral-400"
                                    >
                                        DENOMINACIÓN / LETRA DE LA SECCIÓN
                                        <span
                                            aria-hidden="true"
                                            class="text-rose-600">*</span
                                        >
                                    </label>
                                    <div
                                        class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1.5"
                                    >
                                        <div
                                            class="flex w-full max-w-[270px] items-center rounded-[4px] border bg-white px-3 py-1.5 shadow-2xs transition focus-within:border-[#714B67] focus-within:ring-2 focus-within:ring-[#714B67]/15 dark:bg-neutral-800 {form
                                                .errors.section
                                                ? 'border-rose-500'
                                                : 'border-[#ced4da] dark:border-neutral-700'}"
                                        >
                                            <span
                                                aria-hidden="true"
                                                class="mr-2 select-none text-sm font-bold text-[#6c757d] dark:text-neutral-400"
                                            >
                                                SECCIÓN
                                            </span>
                                            <input
                                                id="m-sec"
                                                name="section"
                                                type="text"
                                                required
                                                maxlength="50"
                                                autocorrect="off"
                                                autocapitalize="characters"
                                                spellcheck="false"
                                                aria-invalid={form.errors
                                                    .section
                                                    ? 'true'
                                                    : undefined}
                                                aria-describedby={form.errors
                                                    .section
                                                    ? 'm-sec-error'
                                                    : 'm-sec-hint'}
                                                bind:value={form.section}
                                                oninput={(e) => {
                                                    sectionTouched = true;
                                                    form.section =
                                                        e.currentTarget.value.toUpperCase();
                                                    if (form.errors.section) {
                                                        form.clearErrors(
                                                            'section',
                                                        );
                                                    }
                                                }}
                                                placeholder="A"
                                                class="w-full min-w-0 border-0 bg-transparent p-0 text-base font-extrabold uppercase text-[#212529] focus:ring-0 focus:outline-none dark:text-white"
                                            />
                                        </div>

                                        <span
                                            id="m-sec-hint"
                                            class="font-mono text-[11.5px] italic text-[#6c757d] dark:text-neutral-400"
                                        >
                                            (CÓDIGO MINEDU / INTERNO: {computedInternalCode}){#if !isEditing && existingSectionsForCombo.length > 0}
                                                · EXISTENTES: {existingSectionsForCombo.join(
                                                    ', ',
                                                )}
                                            {/if}
                                        </span>
                                    </div>
                                    {#if form.errors.section}
                                        <p
                                            id="m-sec-error"
                                            role="alert"
                                            class="mt-1 text-[11.5px] font-semibold text-rose-600 dark:text-rose-400"
                                        >
                                            {form.errors.section.toUpperCase()}
                                        </p>
                                    {/if}
                                </div>

                                <!-- Right: Odoo Smart Stat Boxes (oe_button_box) -->
                                <div
                                    class="flex shrink-0 flex-wrap items-stretch gap-2.5"
                                >
                                    <button
                                        type="button"
                                        onclick={() => (activeTab = 'students')}
                                        class="flex min-w-[168px] items-center gap-2.5 rounded-[4px] border border-[#dee2e6] bg-white px-3 py-2 text-left shadow-2xs transition hover:border-[#adb5bd] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:hover:bg-neutral-750"
                                    >
                                        <Users
                                            aria-hidden="true"
                                            class="h-5 w-5 shrink-0 text-[#16a34a]"
                                        />
                                        <div class="min-w-0 leading-tight">
                                            <div
                                                class="font-mono text-xs font-bold tabular-nums text-[#212529] dark:text-white"
                                            >
                                                {enrolledCount} / {capacityNum}
                                                ALUMNOS
                                            </div>
                                            {#if enrolledCount >= capacityNum && capacityNum > 0}
                                                <div
                                                    class="mt-0.5 text-[10.5px] font-semibold text-[#dc3545] dark:text-rose-400"
                                                >
                                                    ● COMPLETO (100%)
                                                </div>
                                            {:else if isEditing}
                                                <div
                                                    class="mt-0.5 text-[10.5px] font-semibold text-[#16a34a] dark:text-emerald-400"
                                                >
                                                    ● {vacancies}
                                                    {vacancies === 1
                                                        ? 'LIBRE'
                                                        : 'LIBRES'} ({occupancyPct}%)
                                                </div>
                                            {:else}
                                                <div
                                                    class="mt-0.5 text-[10.5px] font-semibold text-[#008784] dark:text-teal-400"
                                                >
                                                    ● {capacityNum} CUPOS NUEVOS
                                                </div>
                                            {/if}
                                        </div>
                                    </button>

                                    <div
                                        class="flex min-w-[168px] items-center gap-2.5 rounded-[4px] border border-[#dee2e6] bg-white px-3 py-2 text-left shadow-2xs dark:border-neutral-700 dark:bg-neutral-800"
                                    >
                                        <Building2
                                            aria-hidden="true"
                                            class="h-5 w-5 shrink-0 text-[#00A09D]"
                                        />
                                        <div class="min-w-0 leading-tight">
                                            <div
                                                class="max-w-[140px] truncate text-xs font-bold text-[#212529] dark:text-white"
                                            >
                                                {form.description.trim() ||
                                                    'SIN PABELLÓN'}
                                            </div>
                                            <div
                                                class="mt-0.5 max-w-[140px] truncate font-mono text-[10.5px] text-[#6c757d] dark:text-neutral-400"
                                            >
                                                {form.code.trim()
                                                    ? `AULA ${form.code.trim()}`
                                                    : 'SIN CÓD. DE AULA'}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Two-Column Odoo Form Sheet -->
                            <div
                                class="grid grid-cols-1 gap-x-8 gap-y-3 md:grid-cols-2"
                            >
                                <!-- Left Column: Nivel, Grado, Turno, Espacio -->
                                <div class="space-y-3">
                                    <!-- Nivel Educativo -->
                                    <div
                                        class="flex flex-col gap-1 sm:flex-row sm:items-center sm:gap-3"
                                    >
                                        <label
                                            for="m-level"
                                            class="w-36 shrink-0 text-xs font-semibold text-[#495057] dark:text-neutral-300"
                                        >
                                            NIVEL EDUCATIVO:
                                        </label>
                                        <div
                                            class="flex min-w-0 flex-1 items-center gap-1.5"
                                        >
                                            <select
                                                id="m-level"
                                                name="educational_level_id"
                                                value={form.educational_level_id
                                                    ? String(
                                                          form.educational_level_id,
                                                      )
                                                    : ''}
                                                disabled={Boolean(
                                                    isEditing &&
                                                        enrolledCount > 0,
                                                )}
                                                onchange={(e) =>
                                                    handleLevelChange(
                                                        Number(
                                                            (
                                                                e.currentTarget as HTMLSelectElement
                                                            ).value,
                                                        ),
                                                    )}
                                                class="min-w-0 flex-1 rounded-[4px] border bg-white px-2.5 py-1.5 text-xs font-medium uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none disabled:cursor-not-allowed disabled:bg-[#f1f3f5] disabled:text-[#6c757d] dark:bg-neutral-800 dark:text-white {form
                                                    .errors.educational_level_id
                                                    ? 'border-rose-500'
                                                    : 'border-[#ced4da] dark:border-neutral-700'}"
                                            >
                                                {#if availableLevels.length === 0}
                                                    <option value=""
                                                        >SIN NIVELES ACTIVOS</option
                                                    >
                                                {/if}
                                                {#each availableLevels as lvl (lvl.id)}
                                                    <option
                                                        value={String(lvl.id)}
                                                    >
                                                        {(
                                                            lvl.name ?? ''
                                                        ).toUpperCase()}{lvl.is_active ===
                                                        false
                                                            ? ' (INACTIVO)'
                                                            : ''}
                                                    </option>
                                                {/each}
                                            </select>
                                            <Link
                                                href={toUrl(
                                                    institutionalRoutes.structure.levels(),
                                                )}
                                                title="Gestionar niveles educativos"
                                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-[4px] border border-transparent text-[#00A09D] transition hover:border-[#b3e5e4] hover:bg-[#e6f6f5] dark:hover:bg-teal-950/60"
                                            >
                                                <ExternalLink
                                                    class="h-3.5 w-3.5"
                                                />
                                            </Link>
                                        </div>
                                    </div>
                                    {#if form.errors.educational_level_id}
                                        <p
                                            role="alert"
                                            class="text-[11px] font-semibold text-rose-600 sm:pl-[9.75rem] dark:text-rose-400"
                                        >
                                            {form.errors.educational_level_id.toUpperCase()}
                                        </p>
                                    {/if}

                                    <!-- Grado Curricular -->
                                    <div
                                        class="flex flex-col gap-1 sm:flex-row sm:items-center sm:gap-3"
                                    >
                                        <label
                                            for="m-grade"
                                            class="w-36 shrink-0 text-xs font-semibold text-[#495057] dark:text-neutral-300"
                                        >
                                            GRADO CURRICULAR:
                                        </label>
                                        <div
                                            class="flex min-w-0 flex-1 items-center gap-1.5"
                                        >
                                            {#if availableGradesForLevel.length > 0}
                                                <select
                                                    id="m-grade"
                                                    name="grade_id"
                                                    value={form.grade_id
                                                        ? String(form.grade_id)
                                                        : ''}
                                                    disabled={Boolean(
                                                        isEditing &&
                                                            enrolledCount > 0,
                                                    )}
                                                    onchange={(e) =>
                                                        handleGradeSelect(
                                                            (
                                                                e.currentTarget as HTMLSelectElement
                                                            ).value,
                                                        )}
                                                    class="min-w-0 flex-1 rounded-[4px] border bg-white px-2.5 py-1.5 text-xs font-medium uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none disabled:cursor-not-allowed disabled:bg-[#f1f3f5] disabled:text-[#6c757d] dark:bg-neutral-800 dark:text-white {form
                                                        .errors.grade ||
                                                    form.errors.grade_id
                                                        ? 'border-rose-500'
                                                        : 'border-[#ced4da] dark:border-neutral-700'}"
                                                >
                                                    {#each availableGradesForLevel as g (g.id)}
                                                        <option
                                                            value={String(g.id)}
                                                        >
                                                            {(
                                                                g.name ?? ''
                                                            ).toUpperCase()}{g.code &&
                                                            g.code !== '—'
                                                                ? ` (${g.code.toUpperCase()})`
                                                                : ''}{g.is_active ===
                                                            false
                                                                ? ' (INACTIVO)'
                                                                : ''}
                                                        </option>
                                                    {/each}
                                                </select>
                                            {:else}
                                                <input
                                                    id="m-grade"
                                                    name="grade"
                                                    type="text"
                                                    required
                                                    maxlength="50"
                                                    placeholder="EJ. 1.° GRADO"
                                                    bind:value={form.grade}
                                                    oninput={(e) => {
                                                        form.grade =
                                                            e.currentTarget.value.toUpperCase();
                                                        if (form.errors.grade) {
                                                            form.clearErrors(
                                                                'grade',
                                                            );
                                                        }
                                                    }}
                                                    class="min-w-0 flex-1 rounded-[4px] border bg-white px-2.5 py-1.5 text-xs font-medium uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:bg-neutral-800 dark:text-white {form
                                                        .errors.grade
                                                        ? 'border-rose-500'
                                                        : 'border-[#ced4da] dark:border-neutral-700'}"
                                                />
                                            {/if}
                                            <Link
                                                href={toUrl(
                                                    institutionalRoutes.structure.grades(),
                                                )}
                                                title="Gestionar grados curriculares"
                                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-[4px] border border-transparent text-[#00A09D] transition hover:border-[#b3e5e4] hover:bg-[#e6f6f5] dark:hover:bg-teal-950/60"
                                            >
                                                <ExternalLink
                                                    class="h-3.5 w-3.5"
                                                />
                                            </Link>
                                        </div>
                                    </div>
                                    {#if form.errors.grade || form.errors.grade_id}
                                        <p
                                            role="alert"
                                            class="text-[11px] font-semibold text-rose-600 sm:pl-[9.75rem] dark:text-rose-400"
                                        >
                                            {(
                                                form.errors.grade ||
                                                form.errors.grade_id ||
                                                ''
                                            ).toUpperCase()}
                                        </p>
                                    {/if}

                                    <!-- Turno de Clases -->
                                    <div
                                        class="flex flex-col gap-1 sm:flex-row sm:items-center sm:gap-3"
                                    >
                                        <label
                                            for="m-shift"
                                            class="w-36 shrink-0 text-xs font-semibold text-[#495057] dark:text-neutral-300"
                                        >
                                            TURNO DE CLASES:
                                        </label>
                                        <div
                                            class="flex min-w-0 flex-1 items-center gap-1.5"
                                        >
                                            <select
                                                id="m-shift"
                                                name="school_shift_id"
                                                value={form.school_shift_id
                                                    ? String(
                                                          form.school_shift_id,
                                                      )
                                                    : ''}
                                                onchange={(e) =>
                                                    handleShiftSelect(
                                                        (
                                                            e.currentTarget as HTMLSelectElement
                                                        ).value,
                                                    )}
                                                class="min-w-0 flex-1 rounded-[4px] border bg-white px-2.5 py-1.5 text-xs font-medium uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:bg-neutral-800 dark:text-white {form
                                                    .errors.school_shift_id
                                                    ? 'border-rose-500'
                                                    : 'border-[#ced4da] dark:border-neutral-700'}"
                                            >
                                                <option value=""
                                                    >SIN TURNO ASIGNADO</option
                                                >
                                                {#each availableShifts as sh (sh.id)}
                                                    <option
                                                        value={String(sh.id)}
                                                    >
                                                        {(
                                                            sh.name ?? ''
                                                        ).toUpperCase()} ({formatTimeShort(
                                                            sh.start_time,
                                                        )} - {formatTimeShort(
                                                            sh.end_time,
                                                        )}){sh.is_active ===
                                                        false
                                                            ? ' (INACTIVO)'
                                                            : ''}
                                                    </option>
                                                {/each}
                                            </select>
                                            <Link
                                                href={toUrl(
                                                    institutionalRoutes.structure.shifts(),
                                                )}
                                                title="Gestionar turnos escolares"
                                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-[4px] border border-transparent text-[#00A09D] transition hover:border-[#b3e5e4] hover:bg-[#e6f6f5] dark:hover:bg-teal-950/60"
                                            >
                                                <ExternalLink
                                                    class="h-3.5 w-3.5"
                                                />
                                            </Link>
                                        </div>
                                    </div>
                                    {#if form.errors.school_shift_id}
                                        <p
                                            role="alert"
                                            class="text-[11px] font-semibold text-rose-600 sm:pl-[9.75rem] dark:text-rose-400"
                                        >
                                            {form.errors.school_shift_id.toUpperCase()}
                                        </p>
                                    {/if}

                                    <!-- Aula / Espacio Físico -->
                                    <div
                                        class="flex flex-col gap-1 sm:flex-row sm:items-center sm:gap-3"
                                    >
                                        <label
                                            for="m-desc"
                                            class="w-36 shrink-0 text-xs font-semibold text-[#495057] dark:text-neutral-300"
                                        >
                                            AULA / ESPACIO:
                                        </label>
                                        <input
                                            id="m-desc"
                                            name="description"
                                            type="text"
                                            maxlength="255"
                                            placeholder="EJ. PAB. CENTRAL 201 (2DO PISO)"
                                            bind:value={form.description}
                                            oninput={(e) => {
                                                form.description =
                                                    e.currentTarget.value.toUpperCase();
                                                if (form.errors.description) {
                                                    form.clearErrors(
                                                        'description',
                                                    );
                                                }
                                            }}
                                            class="min-w-0 flex-1 rounded-[4px] border bg-white px-2.5 py-1.5 text-xs font-medium uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:bg-neutral-800 dark:text-white {form
                                                .errors.description
                                                ? 'border-rose-500'
                                                : 'border-[#ced4da] dark:border-neutral-700'}"
                                        />
                                    </div>
                                    {#if form.errors.description}
                                        <p
                                            role="alert"
                                            class="text-[11px] font-semibold text-rose-600 sm:pl-[9.75rem] dark:text-rose-400"
                                        >
                                            {form.errors.description.toUpperCase()}
                                        </p>
                                    {/if}
                                </div>

                                <!-- Right Column: Tutor de Aula, Co-Tutor / Asistente, Aforo Normativo, Estado Sección -->
                                <div class="space-y-3">
                                    <!-- Tutor de Aula -->
                                    <div
                                        class="flex flex-col gap-1 sm:flex-row sm:items-center sm:gap-3"
                                    >
                                        <label
                                            for="m-tutor"
                                            class="w-36 shrink-0 text-xs font-semibold text-[#495057] dark:text-neutral-300"
                                        >
                                            TUTOR DE AULA:
                                        </label>
                                        <input
                                            id="m-tutor"
                                            name="tutor"
                                            type="text"
                                            maxlength="150"
                                            placeholder="EJ. PROF. JUAN PÉREZ"
                                            bind:value={form.tutor}
                                            oninput={(e) => {
                                                form.tutor =
                                                    e.currentTarget.value.toUpperCase();
                                                if (form.errors.tutor) {
                                                    form.clearErrors('tutor');
                                                }
                                            }}
                                            class="min-w-0 flex-1 rounded-[4px] border bg-white px-2.5 py-1.5 text-xs font-medium uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:bg-neutral-800 dark:text-white {form
                                                .errors.tutor
                                                ? 'border-rose-500'
                                                : 'border-[#ced4da] dark:border-neutral-700'}"
                                        />
                                    </div>
                                    {#if form.errors.tutor}
                                        <p
                                            role="alert"
                                            class="text-[11px] font-semibold text-rose-600 sm:pl-[9.75rem] dark:text-rose-400"
                                        >
                                            {form.errors.tutor.toUpperCase()}
                                        </p>
                                    {/if}

                                    <!-- Co-Tutor / Asistente -->
                                    <div
                                        class="flex flex-col gap-1 sm:flex-row sm:items-center sm:gap-3"
                                    >
                                        <label
                                            for="m-co-tutor"
                                            class="w-36 shrink-0 text-xs font-semibold text-[#495057] dark:text-neutral-300"
                                        >
                                            CO-TUTOR / ASIST.:
                                        </label>
                                        <input
                                            id="m-co-tutor"
                                            name="co_tutor"
                                            type="text"
                                            maxlength="150"
                                            placeholder="EJ. PROF. MARÍA LÓPEZ"
                                            bind:value={form.co_tutor}
                                            oninput={(e) => {
                                                form.co_tutor =
                                                    e.currentTarget.value.toUpperCase();
                                                if (form.errors.co_tutor) {
                                                    form.clearErrors(
                                                        'co_tutor',
                                                    );
                                                }
                                            }}
                                            class="min-w-0 flex-1 rounded-[4px] border bg-white px-2.5 py-1.5 text-xs font-medium uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:bg-neutral-800 dark:text-white {form
                                                .errors.co_tutor
                                                ? 'border-rose-500'
                                                : 'border-[#ced4da] dark:border-neutral-700'}"
                                        />
                                    </div>
                                    {#if form.errors.co_tutor}
                                        <p
                                            role="alert"
                                            class="text-[11px] font-semibold text-rose-600 sm:pl-[9.75rem] dark:text-rose-400"
                                        >
                                            {form.errors.co_tutor.toUpperCase()}
                                        </p>
                                    {/if}

                                    <!-- Aforo Normativo -->
                                    <div
                                        class="flex flex-col gap-1 sm:flex-row sm:items-center sm:gap-3"
                                    >
                                        <label
                                            for="m-cap"
                                            class="w-36 shrink-0 text-xs font-semibold text-[#495057] dark:text-neutral-300"
                                        >
                                            AFORO NORMATIVO:
                                        </label>
                                        <div
                                            class="flex min-w-0 flex-1 items-center gap-2.5"
                                        >
                                            <input
                                                id="m-cap"
                                                name="capacity"
                                                type="number"
                                                min={Math.max(1, enrolledCount)}
                                                max="500"
                                                aria-invalid={form.errors
                                                    .capacity
                                                    ? 'true'
                                                    : undefined}
                                                bind:value={form.capacity}
                                                oninput={() => {
                                                    if (form.errors.capacity) {
                                                        form.clearErrors(
                                                            'capacity',
                                                        );
                                                    }
                                                }}
                                                class="w-28 rounded-[4px] border bg-white px-2.5 py-1.5 text-right font-mono text-xs font-bold tabular-nums text-[#212529] focus:border-[#00A09D] focus:outline-none dark:bg-neutral-800 dark:text-white {form
                                                    .errors.capacity
                                                    ? 'border-rose-500'
                                                    : 'border-[#ced4da] dark:border-neutral-700'}"
                                            />
                                            <span
                                                class="text-[11.5px] text-[#6c757d] dark:text-neutral-400"
                                            >
                                                ESTUDIANTES MÁX.
                                            </span>
                                        </div>
                                    </div>
                                    {#if form.errors.capacity}
                                        <p
                                            role="alert"
                                            class="text-[11px] font-semibold text-rose-600 sm:pl-[9.75rem] dark:text-rose-400"
                                        >
                                            {form.errors.capacity.toUpperCase()}
                                        </p>
                                    {/if}

                                    <!-- Estado Sección (Radio Group) -->
                                    <div
                                        role="radiogroup"
                                        aria-labelledby="m-state-label"
                                        class="flex flex-col gap-1 sm:flex-row sm:items-center sm:gap-3"
                                    >
                                        <span
                                            id="m-state-label"
                                            class="w-36 shrink-0 text-xs font-semibold text-[#495057] dark:text-neutral-300"
                                        >
                                            ESTADO SECCIÓN:
                                        </span>
                                        <div
                                            class="flex min-w-0 flex-1 flex-wrap items-center gap-x-4 gap-y-1.5"
                                        >
                                            <div
                                                class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap"
                                            >
                                                <input
                                                    id="m-state-active"
                                                    name="status_choice"
                                                    type="radio"
                                                    checked={form.status ===
                                                        'ACTIVE'}
                                                    onchange={() =>
                                                        (form.status =
                                                            'ACTIVE')}
                                                    class="h-3.5 w-3.5 accent-[#714B67]"
                                                />
                                                <label
                                                    for="m-state-active"
                                                    class="cursor-pointer text-xs font-semibold text-[#212529] dark:text-white"
                                                >
                                                    ACTIVA
                                                </label>
                                            </div>
                                            <div
                                                class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap"
                                            >
                                                <input
                                                    id="m-state-enrolling"
                                                    name="status_choice"
                                                    type="radio"
                                                    checked={form.status ===
                                                        'ENROLLING'}
                                                    onchange={() =>
                                                        (form.status =
                                                            'ENROLLING')}
                                                    class="h-3.5 w-3.5 accent-[#714B67]"
                                                />
                                                <label
                                                    for="m-state-enrolling"
                                                    class="cursor-pointer text-xs font-semibold text-[#212529] dark:text-white"
                                                >
                                                    EN MATRÍCULA
                                                </label>
                                            </div>
                                            <div
                                                class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap"
                                            >
                                                <input
                                                    id="m-state-closed"
                                                    name="status_choice"
                                                    type="radio"
                                                    disabled={enrolledCount > 0}
                                                    checked={form.status ===
                                                        'CLOSED'}
                                                    onchange={() =>
                                                        (form.status =
                                                            'CLOSED')}
                                                    class="h-3.5 w-3.5 accent-[#714B67] disabled:cursor-not-allowed"
                                                />
                                                <label
                                                    for="m-state-closed"
                                                    class="cursor-pointer text-xs font-medium text-[#6c757d] dark:text-neutral-300"
                                                >
                                                    CLAUSURADA
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Panel 1: Alumnos Asignados (Odoo 13 One2many List View) -->
                    <div
                        role="tabpanel"
                        aria-labelledby="classroom-tab-students"
                        {...(activeTab === 'students'
                            ? {}
                            : { hidden: 'until-found' }) as Record<
                            string,
                            string
                        >}
                        onbeforematch={() => (activeTab = 'students')}
                        class={activeTab === 'students'
                            ? 'flex min-h-0 flex-1 flex-col overflow-hidden'
                            : ''}
                    >
                        <!-- Top Action Bar -->
                        <div
                            class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-b border-[#dee2e6] bg-white px-4 py-2 dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <!-- Left: Search Input -->
                            <div
                                class="flex min-w-0 flex-1 flex-wrap items-center gap-2.5"
                            >
                                <div class="relative w-full max-w-xs">
                                    <Search
                                        aria-hidden="true"
                                        class="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-[#6c757d] dark:text-neutral-400"
                                    />
                                    <input
                                        type="search"
                                        aria-label="Buscar estudiante en la sección"
                                        placeholder="BUSCAR ESTUDIANTE (APELLIDOS, DNI, CÓD.)..."
                                        bind:value={studentSearchQuery}
                                        class="w-full rounded-[3px] border border-[#ced4da] bg-white py-1 pr-7 pl-8 text-[11px] uppercase text-[#212529] placeholder:text-[#868e96] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:placeholder:text-neutral-400"
                                    />
                                    {#if studentSearchQuery.trim() !== ''}
                                        <button
                                            type="button"
                                            onclick={() =>
                                                (studentSearchQuery = '')}
                                            title="Limpiar búsqueda"
                                            class="absolute top-1/2 right-1.5 -translate-y-1/2 rounded-[2px] p-0.5 text-[#6c757d] transition hover:bg-[#e9ecef] hover:text-[#212529] dark:text-neutral-400 dark:hover:bg-neutral-700 dark:hover:text-white"
                                        >
                                            <X class="h-3 w-3" />
                                        </button>
                                    {/if}
                                </div>

                                {#if !isEditing && assignedStudents.length === 0}
                                    <span
                                        class="hidden text-[11px] text-[#6c757d] xl:inline dark:text-neutral-400"
                                    >
                                        LOS ESTUDIANTES AGREGADOS SE MATRICULARÁN
                                        AL GUARDAR LA SECCIÓN
                                    </span>
                                {/if}
                            </div>

                            <button
                                type="button"
                                onclick={openAddStudentModal}
                                disabled={vacancies === 0}
                                title={vacancies === 0
                                    ? 'Aforo completo'
                                    : 'Agregar estudiantes a esta sección'}
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-[3px] border border-[#b3e5e4] bg-[#e6f6f5] px-2.5 py-1 text-[11px] font-semibold uppercase text-[#007a78] transition hover:bg-[#d2efee] disabled:cursor-not-allowed disabled:opacity-50 dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300"
                            >
                                <CirclePlus class="h-3.5 w-3.5" />
                                <span>AGREGAR ESTUDIANTE</span>
                            </button>
                        </div>

                            <!-- Odoo 13 One2many Table -->
                            <div
                                class="min-h-0 w-full flex-1 overflow-auto"
                            >
                                <table
                                    class="w-full min-w-[1280px] border-collapse text-left text-xs"
                                >
                                    <thead
                                        class="sticky top-0 z-10 border-b border-[#dee2e6] bg-[#f8f9fa] text-[11px] font-bold tracking-wide text-[#495057] dark:border-neutral-800 dark:bg-neutral-800 dark:text-neutral-200"
                                    >
                                        <tr>
                                            <th
                                                scope="col"
                                                class="w-12 border-r border-[#e9ecef] px-3 py-2.5 text-center dark:border-neutral-800"
                                            >
                                                N°
                                            </th>
                                            <th
                                                scope="col"
                                                class="w-14 border-r border-[#e9ecef] px-2 py-2.5 text-center dark:border-neutral-800"
                                            >
                                                FOTO
                                            </th>
                                            <th
                                                scope="col"
                                                class="w-32 border-r border-[#e9ecef] px-3 py-2.5 dark:border-neutral-800"
                                            >
                                                CÓD. ESTUDIANTE
                                            </th>
                                            <th
                                                scope="col"
                                                class="w-28 border-r border-[#e9ecef] px-3 py-2.5 dark:border-neutral-800"
                                            >
                                                DNI / DOC.
                                            </th>
                                            <th
                                                scope="col"
                                                aria-sort={studentSortDirection}
                                                class="min-w-[200px] border-r border-[#e9ecef] p-0 dark:border-neutral-800"
                                            >
                                                <button
                                                    type="button"
                                                    onclick={toggleStudentNameSort}
                                                    title="Ordenar por apellidos"
                                                    class="flex w-full items-center justify-between gap-1.5 px-3 py-2.5 text-left text-[11px] font-bold tracking-wide uppercase transition hover:bg-[#e9ecef]/70 dark:hover:bg-neutral-800"
                                                >
                                                    <span>
                                                        APELLIDOS Y NOMBRES
                                                    </span>
                                                    <span
                                                        aria-hidden="true"
                                                        class="text-[11px] text-[#00A09D] dark:text-teal-400"
                                                    >
                                                        {studentSortDirection ===
                                                        'ascending'
                                                            ? '↑'
                                                            : '↓'}
                                                    </span>
                                                </button>
                                            </th>
                                            <th
                                                scope="col"
                                                class="w-24 border-r border-[#e9ecef] px-3 py-2.5 text-center dark:border-neutral-800"
                                            >
                                                GÉNERO
                                            </th>
                                            <th
                                                scope="col"
                                                class="w-24 border-r border-[#e9ecef] px-3 py-2.5 text-center dark:border-neutral-800"
                                            >
                                                EDAD
                                            </th>
                                            <th
                                                scope="col"
                                                class="w-28 border-r border-[#e9ecef] px-3 py-2.5 text-center dark:border-neutral-800"
                                            >
                                                F. MATRÍCULA
                                            </th>
                                            <th
                                                scope="col"
                                                class="w-36 border-r border-[#e9ecef] px-3 py-2.5 text-center dark:border-neutral-800"
                                            >
                                                CONDICIÓN MATRÍCULA
                                            </th>
                                            <th
                                                scope="col"
                                                class="min-w-[210px] border-r border-[#e9ecef] px-3 py-2.5 dark:border-neutral-800"
                                            >
                                                APODERADO TITULAR &amp; CONTACTO
                                            </th>
                                            <th
                                                scope="col"
                                                class="w-32 border-r border-[#e9ecef] px-3 py-2.5 text-center dark:border-neutral-800"
                                            >
                                                ESTADO DE PAGO
                                            </th>
                                            <th
                                                scope="col"
                                                class="w-36 border-r border-[#e9ecef] px-3 py-2.5 text-center dark:border-neutral-800"
                                            >
                                                ESTADO MATRÍCULA
                                            </th>
                                            <th
                                                scope="col"
                                                class="w-20 px-3 py-2.5 text-right"
                                            >
                                                ACCIONES
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        class="divide-y divide-[#e9ecef] bg-white dark:divide-neutral-800 dark:bg-neutral-900"
                                    >
                                        {#each sortedClassroomStudents as st, idx (st.enrollment_id)}
                                            {@const genderRaw = (
                                                st.gender ?? ''
                                            ).toUpperCase()}
                                            {@const isFemale =
                                                genderRaw === 'F' ||
                                                genderRaw.startsWith('FEM')}
                                            {@const isMale =
                                                genderRaw === 'M' ||
                                                genderRaw.startsWith('MASC')}
                                            {@const conditionLabel = (
                                                st.enrollment_condition ??
                                                'REGULAR'
                                            ).toUpperCase()}
                                            {@const paymentLabel = (
                                                st.payment_status ?? 'AL DÍA'
                                            ).toUpperCase()}
                                            <tr
                                                class="odd:bg-white even:bg-[#fafbfc] hover:bg-[#eef7f7] dark:odd:bg-neutral-900 dark:even:bg-neutral-900/60 dark:hover:bg-teal-950/30"
                                            >
                                                <td
                                                    class="border-r border-[#f1f3f5] px-3 py-2 text-center font-mono text-[11px] tabular-nums text-[#6c757d] dark:border-neutral-800/70"
                                                >
                                                    {String(idx + 1).padStart(
                                                        2,
                                                        '0',
                                                    )}
                                                </td>
                                                <td
                                                    class="border-r border-[#f1f3f5] px-2 py-1.5 text-center dark:border-neutral-800/70"
                                                >
                                                    {#if st.photo_url}
                                                        <img
                                                            src={st.photo_url}
                                                            alt="{st.last_name}, {st.first_name}"
                                                            class="mx-auto h-7 w-7 rounded-full border border-[#dee2e6] object-cover dark:border-neutral-700"
                                                        />
                                                    {:else}
                                                        <span
                                                            aria-hidden="true"
                                                            class="mx-auto inline-flex h-7 w-7 items-center justify-center rounded-full border border-[#dee2e6] bg-[#f1f3f5] text-[10px] font-bold text-[#6c757d] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                                        >
                                                            {(
                                                                st.last_name?.[0] ??
                                                                ''
                                                            ).toUpperCase()}{(
                                                                st.first_name?.[0] ??
                                                                ''
                                                            ).toUpperCase()}
                                                        </span>
                                                    {/if}
                                                </td>
                                                <td
                                                    class="border-r border-[#f1f3f5] px-3 py-2 font-mono text-[11.5px] font-medium text-[#495057] dark:border-neutral-800/70 dark:text-neutral-300"
                                                >
                                                    {st.code}
                                                </td>
                                                <td
                                                    class="border-r border-[#f1f3f5] px-3 py-2 font-mono text-[11.5px] text-[#495057] dark:border-neutral-800/70 dark:text-neutral-300"
                                                >
                                                    {st.document_number ?? '—'}
                                                </td>
                                                <td
                                                    class="border-r border-[#f1f3f5] px-3 py-2 font-semibold text-[#212529] dark:border-neutral-800/70 dark:text-white"
                                                >
                                                    {st.last_name}, {st.first_name}
                                                </td>
                                                <td
                                                    class="border-r border-[#f1f3f5] px-3 py-2 text-center dark:border-neutral-800/70"
                                                >
                                                    {#if isFemale}
                                                        <span
                                                            class="inline-flex items-center rounded-[3px] bg-pink-50 px-2 py-0.5 text-[10.5px] font-semibold text-pink-700 dark:bg-pink-950/50 dark:text-pink-300"
                                                        >
                                                            FEMENINO
                                                        </span>
                                                    {:else if isMale}
                                                        <span
                                                            class="inline-flex items-center rounded-[3px] bg-sky-50 px-2 py-0.5 text-[10.5px] font-semibold text-sky-700 dark:bg-sky-950/50 dark:text-sky-300"
                                                        >
                                                            MASCULINO
                                                        </span>
                                                    {:else if genderRaw}
                                                        <span
                                                            class="inline-flex items-center rounded-[3px] bg-[#f1f3f5] px-2 py-0.5 text-[10.5px] font-semibold text-[#495057] dark:bg-neutral-800 dark:text-neutral-300"
                                                        >
                                                            {genderRaw}
                                                        </span>
                                                    {:else}
                                                        <span
                                                            class="text-[11px] text-[#adb5bd]"
                                                        >
                                                            —
                                                        </span>
                                                    {/if}
                                                </td>
                                                <td
                                                    class="border-r border-[#f1f3f5] px-3 py-2 text-center font-mono text-[11px] tabular-nums text-[#495057] dark:border-neutral-800/70 dark:text-neutral-300"
                                                >
                                                    {st.age != null
                                                        ? `${st.age} AÑOS`
                                                        : '—'}
                                                </td>
                                                <td
                                                    class="border-r border-[#f1f3f5] px-3 py-2 text-center font-mono text-[11px] text-[#6c757d] dark:border-neutral-800/70 dark:text-neutral-400"
                                                >
                                                    {st.enrolled_at ?? '—'}
                                                </td>
                                                <td
                                                    class="border-r border-[#f1f3f5] px-3 py-2 text-center dark:border-neutral-800/70"
                                                >
                                                    <span
                                                        class="inline-flex items-center rounded-[3px] px-2 py-0.5 text-[10.5px] font-semibold {conditionLabel ===
                                                        'CONTINUIDAD'
                                                            ? 'bg-[#e6f6f5] text-[#007a78] dark:bg-teal-950/60 dark:text-teal-300'
                                                            : 'bg-[#f4eff3] text-[#714B67] dark:bg-purple-950/50 dark:text-purple-300'}"
                                                    >
                                                        {conditionLabel}
                                                    </span>
                                                </td>
                                                <td
                                                    class="border-r border-[#f1f3f5] px-3 py-2 dark:border-neutral-800/70"
                                                >
                                                    {#if st.guardian_name || st.guardian_phone}
                                                        <div
                                                            class="leading-tight"
                                                        >
                                                            <div
                                                                class="truncate font-semibold text-[11px] text-[#212529] dark:text-white"
                                                            >
                                                                {st.guardian_name ??
                                                                    'SIN NOMBRE'}{#if st.guardian_relationship}
                                                                    <span
                                                                        class="font-normal text-[#6c757d] dark:text-neutral-400"
                                                                    >
                                                                        ({st.guardian_relationship})
                                                                    </span>
                                                                {/if}
                                                            </div>
                                                            {#if st.guardian_phone}
                                                                <div
                                                                    class="mt-0.5 inline-flex items-center gap-1 font-mono text-[10.5px] text-[#6c757d] dark:text-neutral-400"
                                                                >
                                                                    <Phone
                                                                        aria-hidden="true"
                                                                        class="h-2.5 w-2.5 shrink-0 text-[#00A09D]"
                                                                    />
                                                                    <span>
                                                                        {st.guardian_phone}
                                                                    </span>
                                                                </div>
                                                            {/if}
                                                        </div>
                                                    {:else}
                                                        <span
                                                            class="text-[11px] text-[#adb5bd]"
                                                        >
                                                            SIN APODERADO
                                                        </span>
                                                    {/if}
                                                </td>
                                                <td
                                                    class="border-r border-[#f1f3f5] px-3 py-2 text-center dark:border-neutral-800/70"
                                                >
                                                    <span
                                                        class="inline-flex items-center rounded-[3px] px-2 py-0.5 text-[10.5px] font-semibold {paymentLabel ===
                                                        'AL DÍA'
                                                            ? 'bg-[#def7ec] text-[#046c4e] dark:bg-emerald-950/60 dark:text-emerald-300'
                                                            : 'bg-amber-50 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300'}"
                                                    >
                                                        {paymentLabel}
                                                    </span>
                                                </td>
                                                <td
                                                    class="border-r border-[#f1f3f5] px-3 py-2 text-center dark:border-neutral-800/70"
                                                >
                                                    <span
                                                        class="inline-flex items-center rounded-[3px] bg-[#def7ec] px-2 py-0.5 text-[10.5px] font-semibold text-[#046c4e] dark:bg-emerald-950/60 dark:text-emerald-300"
                                                    >
                                                        CONFIRMADO SIAGIE
                                                    </span>
                                                </td>
                                                <td class="px-3 py-2 text-right">
                                                    <div
                                                        class="inline-flex items-center justify-end gap-1"
                                                    >
                                                        <Link
                                                            href={toUrl(
                                                                institutionalRoutes.students.show(
                                                                    {
                                                                        student:
                                                                            st.id,
                                                                    },
                                                                ),
                                                            )}
                                                            title="Ver ficha del estudiante"
                                                            class="inline-flex items-center justify-center rounded-[3px] p-1 text-[#6c757d] transition hover:bg-[#e9ecef] hover:text-[#714B67] dark:hover:bg-neutral-800 dark:hover:text-purple-300"
                                                        >
                                                            <Eye
                                                                class="h-3.5 w-3.5"
                                                            />
                                                        </Link>
                                                        <button
                                                            type="button"
                                                            onclick={() =>
                                                                removeAssignedStudent(
                                                                    st.id,
                                                                )}
                                                            title="Quitar de la sección"
                                                            class="inline-flex items-center justify-center rounded-[3px] p-1 text-[#6c757d] transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40 dark:hover:text-rose-400"
                                                        >
                                                            <Trash2
                                                                class="h-3.5 w-3.5"
                                                            />
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        {/each}

                                        <!-- No Search Matches -->
                                        {#if assignedStudents.length > 0 && sortedClassroomStudents.length === 0}
                                            <tr>
                                                <td
                                                    colspan="13"
                                                    class="px-4 py-6 text-center text-xs text-[#6c757d] dark:text-neutral-400"
                                                >
                                                    SIN COINCIDENCIAS PARA "{studentSearchQuery
                                                        .trim()
                                                        .toUpperCase()}".
                                                </td>
                                            </tr>
                                        {/if}

                                        <!-- Odoo 13 Empty Grid Filler Rows when no students yet -->
                                        {#if assignedStudents.length === 0}
                                            {#each Array.from({ length: 12 }, (_, i) => i) as emptyIdx (emptyIdx)}
                                                <tr
                                                    aria-hidden="true"
                                                    class="h-9 odd:bg-white even:bg-[#fafbfc] dark:odd:bg-neutral-900 dark:even:bg-neutral-900/50"
                                                >
                                                    <td
                                                        class="border-r border-[#f1f3f5] dark:border-neutral-800/70"
                                                    ></td>
                                                    <td
                                                        class="border-r border-[#f1f3f5] dark:border-neutral-800/70"
                                                    ></td>
                                                    <td
                                                        class="border-r border-[#f1f3f5] dark:border-neutral-800/70"
                                                    ></td>
                                                    <td
                                                        class="border-r border-[#f1f3f5] dark:border-neutral-800/70"
                                                    ></td>
                                                    <td
                                                        class="border-r border-[#f1f3f5] dark:border-neutral-800/70"
                                                    ></td>
                                                    <td
                                                        class="border-r border-[#f1f3f5] dark:border-neutral-800/70"
                                                    ></td>
                                                    <td
                                                        class="border-r border-[#f1f3f5] dark:border-neutral-800/70"
                                                    ></td>
                                                    <td
                                                        class="border-r border-[#f1f3f5] dark:border-neutral-800/70"
                                                    ></td>
                                                    <td
                                                        class="border-r border-[#f1f3f5] dark:border-neutral-800/70"
                                                    ></td>
                                                    <td
                                                        class="border-r border-[#f1f3f5] dark:border-neutral-800/70"
                                                    ></td>
                                                    <td
                                                        class="border-r border-[#f1f3f5] dark:border-neutral-800/70"
                                                    ></td>
                                                    <td
                                                        class="border-r border-[#f1f3f5] dark:border-neutral-800/70"
                                                    ></td>
                                                    <td></td>
                                                </tr>
                                            {/each}
                                        {/if}
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pinned Odoo 13 Summary Footer -->
                            <div
                                class="shrink-0 border-t-2 border-[#dee2e6] bg-[#f8f9fa] px-4 py-2 text-[11px] font-semibold text-[#495057] dark:border-neutral-800 dark:bg-neutral-800 dark:text-neutral-300"
                            >
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <span>
                                        TOTAL MATRICULADOS:
                                        <strong
                                            class="font-mono text-[#212529] dark:text-white"
                                        >
                                            {enrolledCount} / {capacityNum}
                                        </strong>
                                    </span>
                                    <div
                                        class="flex flex-wrap items-center gap-4 font-mono"
                                    >
                                        <span>
                                            VACANTES:
                                            <strong
                                                class={vacancies === 0
                                                    ? 'text-rose-600 dark:text-rose-400'
                                                    : 'text-[#008784] dark:text-teal-400'}
                                            >
                                                {vacancies}
                                            </strong>
                                        </span>
                                        <span>
                                            OCUPACIÓN:
                                            <strong
                                                class="text-[#212529] dark:text-white"
                                            >
                                                {occupancyPct}%
                                            </strong>
                                        </span>
                                    </div>
                                </div>
                            </div>
                    </div>

                    <!-- Panel 2: Horario Escolar & Carga Lectiva -->
                    <div
                        role="tabpanel"
                        aria-labelledby="classroom-tab-schedule"
                        {...(activeTab === 'schedule'
                            ? {}
                            : { hidden: 'until-found' }) as Record<
                            string,
                            string
                        >}
                        onbeforematch={() => (activeTab = 'schedule')}
                        class={activeTab === 'schedule'
                            ? 'flex min-h-0 flex-1 flex-col overflow-hidden'
                            : ''}
                    >
                        <!-- Schedule KPI & Action Toolbar -->
                        <div
                            class="shrink-0 space-y-2 border-b border-[#dee2e6] bg-[#fafbfc] px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900/70"
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <div
                                    class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px]"
                                >
                                    <span
                                        class="inline-flex items-center gap-1.5 text-[#495057] dark:text-neutral-200"
                                    >
                                        <Clock
                                            aria-hidden="true"
                                            class="h-3.5 w-3.5 text-[#714B67]"
                                        />
                                        <span>
                                            CARGA SEMANAL:
                                            <strong
                                                class="font-mono text-[#212529] dark:text-white"
                                            >
                                                {totalWeeklyHours} HRS
                                            </strong>
                                        </span>
                                    </span>

                                    <span
                                        aria-hidden="true"
                                        class="text-[#ced4da]"
                                    >
                                        |
                                    </span>

                                    <span
                                        class="inline-flex items-center gap-1 text-[#046c4e] dark:text-emerald-400"
                                    >
                                        <CheckCircle2
                                            aria-hidden="true"
                                            class="h-3.5 w-3.5"
                                        />
                                        <span>
                                            TOLERANCIA:
                                            <strong>
                                                {effectiveEntryTolerance}M
                                            </strong>
                                            /
                                            <strong>
                                                {effectiveExitTolerance}M
                                            </strong>
                                        </span>
                                    </span>

                                    <span
                                        aria-hidden="true"
                                        class="text-[#ced4da]"
                                    >
                                        |
                                    </span>

                                    <span
                                        class="inline-flex items-center gap-1 text-[#495057] dark:text-neutral-200"
                                    >
                                        <Sun
                                            aria-hidden="true"
                                            class="h-3.5 w-3.5 text-amber-500"
                                        />
                                        <span>
                                            {#if selectedShift}
                                                <strong>
                                                    {selectedShift.name.toUpperCase()}
                                                </strong>
                                                ({formatTimeShort(
                                                    selectedShift.start_time,
                                                )}–{formatTimeShort(
                                                    selectedShift.end_time,
                                                )})
                                            {:else}
                                                SIN TURNO
                                            {/if}
                                        </span>
                                    </span>
                                </div>

                                <div
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <button
                                        type="button"
                                        onclick={addClassBlock}
                                        class="inline-flex items-center gap-1 rounded-[3px] border border-[#b3e5e4] bg-[#e6f6f5] px-2.5 py-1 text-[10.5px] font-semibold uppercase text-[#007a78] transition hover:bg-[#d2efee] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300"
                                    >
                                        <CirclePlus class="h-3 w-3" />
                                        <span>+ BLOQUE CLASE</span>
                                    </button>

                                    <button
                                        type="button"
                                        onclick={addBreakBlock}
                                        class="inline-flex items-center gap-1 rounded-[3px] border border-[#ced4da] bg-white px-2.5 py-1 text-[10.5px] font-semibold uppercase text-[#495057] transition hover:bg-[#e9ecef] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200 dark:hover:bg-neutral-700"
                                    >
                                        <span>+ RECREO</span>
                                    </button>

                                    <button
                                        type="button"
                                        onclick={regenerateCnebSchedule}
                                        title="Generar plantilla CNEB según nivel y turno"
                                        class="inline-flex items-center gap-1 rounded-[3px] border border-[#ced4da] bg-white px-2.5 py-1 text-[10.5px] font-semibold uppercase text-[#714B67] transition hover:bg-[#f4eff3] dark:border-neutral-700 dark:bg-neutral-800 dark:text-purple-300 dark:hover:bg-neutral-700"
                                    >
                                        <RotateCcw class="h-3 w-3" />
                                        <span>PLANTILLA CNEB</span>
                                    </button>

                                    {#if scheduleSlots.length > 0}
                                        <button
                                            type="button"
                                            onclick={clearSchedule}
                                            class="inline-flex items-center gap-1 rounded-[3px] border border-rose-200 bg-rose-50 px-2 py-1 text-[10.5px] font-semibold uppercase text-rose-700 transition hover:bg-rose-100 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300"
                                        >
                                            <Trash2 class="h-3 w-3" />
                                            <span>LIMPIAR</span>
                                        </button>
                                    {/if}

                                    <Link
                                        href={toUrl(
                                            institutionalRoutes.structure.shifts(),
                                        )}
                                        class="inline-flex items-center gap-1 rounded-[3px] border border-[#ced4da] bg-white px-2 py-1 text-[10.5px] font-semibold uppercase text-[#6c757d] transition hover:bg-[#e9ecef] hover:text-[#212529] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                    >
                                        <ExternalLink class="h-3 w-3" />
                                        <span>TURNOS</span>
                                    </Link>
                                </div>
                            </div>

                            {#if areaHoursSummary.length > 0}
                                <div
                                    class="flex flex-wrap items-center gap-1.5 pt-0.5"
                                >
                                    <span
                                        class="text-[10px] font-bold text-[#6c757d] dark:text-neutral-400"
                                    >
                                        DISTRIBUCIÓN:
                                    </span>
                                    {#each areaHoursSummary as item (item.area)}
                                        <span
                                            class="inline-flex items-center gap-1 rounded-[3px] border-l-2 px-2 py-0.5 text-[10px] font-semibold {SCHEDULE_COLOR_STYLES[
                                                item.color
                                            ]}"
                                        >
                                            <span>{item.area}</span>
                                            <strong class="font-mono">
                                                {item.hours}H
                                            </strong>
                                        </span>
                                    {/each}
                                </div>
                            {/if}
                        </div>

                        <!-- Interactive Weekly Schedule Grid -->
                        <div class="min-h-0 flex-1 overflow-auto bg-white dark:bg-neutral-900">
                            {#if scheduleSlots.length > 0}
                                <table
                                    class="w-full min-w-[780px] border-collapse text-left text-[11px]"
                                >
                                    <thead
                                        class="sticky top-0 z-10 border-b border-[#dee2e6] bg-[#f8f9fa] font-bold text-[#495057] dark:border-neutral-800 dark:bg-neutral-800 dark:text-neutral-200"
                                    >
                                        <tr>
                                            <th
                                                scope="col"
                                                class="w-44 border-r border-[#dee2e6] px-2.5 py-2 dark:border-neutral-800"
                                            >
                                                BLOQUE HORARIO
                                            </th>
                                            {#each SCHEDULE_DAY_NAMES as dayName (dayName)}
                                                <th
                                                    scope="col"
                                                    class="border-r border-[#e9ecef] px-2 py-2 text-center dark:border-neutral-800"
                                                >
                                                    {dayName}
                                                </th>
                                            {/each}
                                            <th
                                                scope="col"
                                                class="w-10 px-2 py-2 text-center"
                                            >
                                                <span class="sr-only">
                                                    ELIMINAR
                                                </span>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        class="divide-y divide-[#eceef0] bg-white dark:divide-neutral-800 dark:bg-neutral-900"
                                    >
                                        {#each scheduleSlots as slot, sIdx (sIdx)}
                                            {#if slot.kind === 'break'}
                                                <tr
                                                    class="bg-[#f8fafc] dark:bg-neutral-800/70"
                                                >
                                                    <td
                                                        class="border-r border-[#eceef0] px-2 py-1.5 dark:border-neutral-800"
                                                    >
                                                        <div
                                                            class="flex items-center gap-1 font-mono text-[10.5px]"
                                                        >
                                                            <input
                                                                type="time"
                                                                aria-label="Hora inicio recreo"
                                                                value={slot.start_time}
                                                                oninput={(e) =>
                                                                    updateSlotTime(
                                                                        sIdx,
                                                                        'start_time',
                                                                        e
                                                                            .currentTarget
                                                                            .value,
                                                                    )}
                                                                class="w-[72px] rounded-[2px] border border-[#ced4da] bg-white px-1 py-0.5 text-[10.5px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                                            />
                                                            <span
                                                                class="text-[#6c757d]"
                                                            >
                                                                -
                                                            </span>
                                                            <input
                                                                type="time"
                                                                aria-label="Hora fin recreo"
                                                                value={slot.end_time}
                                                                oninput={(e) =>
                                                                    updateSlotTime(
                                                                        sIdx,
                                                                        'end_time',
                                                                        e
                                                                            .currentTarget
                                                                            .value,
                                                                    )}
                                                                class="w-[72px] rounded-[2px] border border-[#ced4da] bg-white px-1 py-0.5 text-[10.5px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                                            />
                                                        </div>
                                                    </td>
                                                    <td
                                                        colspan="5"
                                                        class="border-r border-[#eceef0] px-3 py-1.5 dark:border-neutral-800"
                                                    >
                                                        <input
                                                            type="text"
                                                            aria-label="Título del recreo o pausa"
                                                            value={slot.title}
                                                            oninput={(e) =>
                                                                updateBreakTitle(
                                                                    sIdx,
                                                                    e
                                                                        .currentTarget
                                                                        .value,
                                                                )}
                                                            class="w-full rounded-[2px] border border-transparent bg-transparent px-2 py-0.5 text-center text-[10.5px] font-semibold italic uppercase text-[#008784] focus:border-[#00A09D] focus:bg-white focus:outline-none dark:text-teal-400 dark:focus:bg-neutral-900"
                                                        />
                                                    </td>
                                                    <td
                                                        class="px-2 py-1.5 text-center"
                                                    >
                                                        <button
                                                            type="button"
                                                            onclick={() =>
                                                                removeScheduleSlot(
                                                                    sIdx,
                                                                )}
                                                            title="Eliminar bloque"
                                                            class="inline-flex items-center justify-center rounded-[3px] p-1 text-[#6c757d] transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40 dark:hover:text-rose-400"
                                                        >
                                                            <Trash2
                                                                class="h-3.5 w-3.5"
                                                            />
                                                        </button>
                                                    </td>
                                                </tr>
                                            {:else}
                                                <tr>
                                                    <td
                                                        class="border-r border-[#eceef0] px-2 py-1.5 align-middle dark:border-neutral-800"
                                                    >
                                                        <div
                                                            class="flex items-center gap-1 font-mono text-[10.5px]"
                                                        >
                                                            <input
                                                                type="time"
                                                                aria-label="Hora inicio bloque"
                                                                value={slot.start_time}
                                                                oninput={(e) =>
                                                                    updateSlotTime(
                                                                        sIdx,
                                                                        'start_time',
                                                                        e
                                                                            .currentTarget
                                                                            .value,
                                                                    )}
                                                                class="w-[72px] rounded-[2px] border border-[#ced4da] bg-white px-1 py-0.5 text-[10.5px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                                            />
                                                            <span
                                                                class="text-[#6c757d]"
                                                            >
                                                                -
                                                            </span>
                                                            <input
                                                                type="time"
                                                                aria-label="Hora fin bloque"
                                                                value={slot.end_time}
                                                                oninput={(e) =>
                                                                    updateSlotTime(
                                                                        sIdx,
                                                                        'end_time',
                                                                        e
                                                                            .currentTarget
                                                                            .value,
                                                                    )}
                                                                class="w-[72px] rounded-[2px] border border-[#ced4da] bg-white px-1 py-0.5 text-[10.5px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                                            />
                                                        </div>
                                                    </td>
                                                    {#each slot.cells as cell, cIdx (cIdx)}
                                                        <td
                                                            class="border-r border-[#f1f3f5] p-1 align-top dark:border-neutral-800/70"
                                                        >
                                                            <button
                                                                type="button"
                                                                onclick={() =>
                                                                    openCellEditor(
                                                                        sIdx,
                                                                        cIdx,
                                                                    )}
                                                                title="Clic para editar curso y docente"
                                                                class="block w-full rounded-[3px] px-2 py-1.5 text-left transition {cell.area.trim() !==
                                                                ''
                                                                    ? `border-l-[3px] hover:brightness-95 ${SCHEDULE_COLOR_STYLES[cell.color]}`
                                                                    : 'border border-dashed border-[#dee2e6] bg-[#fafbfc] text-[#868e96] hover:border-[#00A09D] hover:text-[#007a78] dark:border-neutral-700 dark:bg-neutral-800/40 dark:hover:border-teal-600'}"
                                                            >
                                                                {#if cell.area.trim() !== ''}
                                                                    <div
                                                                        class="truncate text-[10.5px] font-bold"
                                                                    >
                                                                        {cell.area}
                                                                    </div>
                                                                    <div
                                                                        class="truncate text-[9.5px] opacity-80"
                                                                    >
                                                                        {cell.teacher ||
                                                                            'SIN DOCENTE'}
                                                                    </div>
                                                                {:else}
                                                                    <div
                                                                        class="py-1 text-center text-[10px] font-medium"
                                                                    >
                                                                        + ASIGNAR
                                                                    </div>
                                                                {/if}
                                                            </button>
                                                        </td>
                                                    {/each}
                                                    <td
                                                        class="px-2 py-1.5 text-center align-middle"
                                                    >
                                                        <button
                                                            type="button"
                                                            onclick={() =>
                                                                removeScheduleSlot(
                                                                    sIdx,
                                                                )}
                                                            title="Eliminar fila de horario"
                                                            class="inline-flex items-center justify-center rounded-[3px] p-1 text-[#6c757d] transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40 dark:hover:text-rose-400"
                                                        >
                                                            <Trash2
                                                                class="h-3.5 w-3.5"
                                                            />
                                                        </button>
                                                    </td>
                                                </tr>
                                            {/if}
                                        {/each}
                                    </tbody>
                                </table>
                            {:else}
                                <div class="p-6">
                                    <div
                                        class="rounded-[4px] border border-dashed border-[#ced4da] bg-[#f8f9fa] px-4 py-8 text-center dark:border-neutral-700 dark:bg-neutral-800/40"
                                    >
                                        <p
                                            class="text-xs font-semibold text-[#495057] dark:text-neutral-300"
                                        >
                                            NO HAY BLOQUES EN EL HORARIO
                                            ESCOLAR. USE "+ BLOQUE CLASE" O
                                            "PLANTILLA CNEB" PARA CONFIGURAR LA
                                            CARGA LECTIVA DE LUNES A VIERNES.
                                        </p>
                                    </div>
                                </div>
                            {/if}
                        </div>
                    </div>

                    <!-- Panel 3: Notas & Observaciones SIAGIE -->
                    <div
                        role="tabpanel"
                        aria-labelledby="classroom-tab-notes"
                        {...(activeTab === 'notes'
                            ? {}
                            : { hidden: 'until-found' }) as Record<
                            string,
                            string
                        >}
                        onbeforematch={() => (activeTab = 'notes')}
                        class={activeTab === 'notes'
                            ? 'min-h-0 flex-1 overflow-y-auto'
                            : ''}
                    >
                        <div class="space-y-3 px-6 py-4">
                            <div>
                                <label
                                    for="m-notes-desc"
                                    class="block text-[11px] font-bold text-[#495057] dark:text-neutral-300"
                                >
                                    DETALLE DE INFRAESTRUCTURA / OBSERVACIÓN DE
                                    AULA (SE GUARDA EN ESPACIO FÍSICO):
                                </label>
                                <textarea
                                    id="m-notes-desc"
                                    name="description_notes"
                                    rows="3"
                                    maxlength="255"
                                    placeholder="EJ. PABELLÓN CENTRAL · AULA 201 (2DO PISO) · PROYECTOR MULTIMEDIA HABILITADO"
                                    bind:value={form.description}
                                    oninput={(e) =>
                                        (form.description =
                                            e.currentTarget.value.toUpperCase())}
                                    class="mt-1.5 w-full rounded-[4px] border border-[#ced4da] bg-white px-3 py-2 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                ></textarea>
                            </div>

                            <div
                                class="grid grid-cols-1 gap-2.5 rounded-[4px] border border-[#dee2e6] bg-[#f8f9fa] p-3 text-[11px] sm:grid-cols-3 dark:border-neutral-800 dark:bg-neutral-800/50"
                            >
                                <div>
                                    <span class="block text-[#6c757d]">
                                        CÓDIGO INTERNO / SIAGIE
                                    </span>
                                    <strong
                                        class="font-mono text-[#212529] dark:text-white"
                                    >
                                        {computedInternalCode}
                                    </strong>
                                </div>
                                <div>
                                    <span class="block text-[#6c757d]">
                                        PERÍODO DE VIGENCIA
                                    </span>
                                    <strong
                                        class="text-[#212529] dark:text-white"
                                    >
                                        {currentSchoolYear?.name ??
                                            'ESTRUCTURA GENERAL'}
                                    </strong>
                                </div>
                                <div>
                                    <span class="block text-[#6c757d]">
                                        REGLA DE UNICIDAD
                                    </span>
                                    <strong
                                        class="text-[#046c4e] dark:text-emerald-400"
                                    >
                                        NIVEL + GRADO + SECCIÓN + TURNO
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<svelte:window onkeydown={handleModalKeydown} />

{#if addStudentModalOpen}
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 uppercase backdrop-blur-[1px]"
        role="presentation"
        onclick={(e) => {
            if (e.target === e.currentTarget) closeAddStudentModal();
        }}
    >
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="add-student-modal-title"
            class="flex max-h-[85dvh] w-full max-w-4xl flex-col overflow-hidden rounded-[4px] border border-[#ced4da] bg-white shadow-xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <!-- Modal Header -->
            <div
                class="flex shrink-0 items-center justify-between gap-3 border-b border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-800/80"
            >
                <div class="flex items-center gap-2">
                    <UserPlus class="h-4 w-4 text-[#714B67] dark:text-purple-400" />
                    <h2
                        id="add-student-modal-title"
                        class="text-xs font-bold tracking-wide text-[#212529] dark:text-white"
                    >
                        AGREGAR ESTUDIANTES A LA SECCIÓN
                    </h2>
                </div>
                <button
                    type="button"
                    onclick={closeAddStudentModal}
                    title="Cerrar"
                    class="rounded-[3px] p-1 text-[#6c757d] transition hover:bg-[#e9ecef] hover:text-[#212529] dark:text-neutral-400 dark:hover:bg-neutral-700 dark:hover:text-white"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <!-- Modal Search & Filter Toolbar -->
            <div
                class="flex shrink-0 flex-wrap items-center justify-between gap-2.5 border-b border-[#dee2e6] bg-white px-5 py-2.5 dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                    <div class="relative w-full max-w-sm">
                        <Search
                            aria-hidden="true"
                            class="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-[#6c757d] dark:text-neutral-400"
                        />
                        <input
                            type="search"
                            aria-label="Buscar estudiante disponible"
                            placeholder="BUSCAR POR APELLIDOS, NOMBRES, DNI O CÓDIGO..."
                            bind:value={modalSearchQuery}
                            oninput={() => (modalVisibleLimit = 60)}
                            class="w-full rounded-[3px] border border-[#ced4da] bg-white py-1.5 pr-7 pl-8 text-[11px] uppercase text-[#212529] placeholder:text-[#868e96] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white dark:placeholder:text-neutral-400"
                        />
                        {#if modalSearchQuery.trim() !== ''}
                            <button
                                type="button"
                                onclick={() => {
                                    modalSearchQuery = '';
                                    modalVisibleLimit = 60;
                                }}
                                title="Limpiar búsqueda"
                                class="absolute top-1/2 right-1.5 -translate-y-1/2 rounded-[2px] p-0.5 text-[#6c757d] hover:bg-[#e9ecef] hover:text-[#212529] dark:text-neutral-400 dark:hover:bg-neutral-700 dark:hover:text-white"
                            >
                                <X class="h-3 w-3" />
                            </button>
                        {/if}
                    </div>

                    <div
                        role="group"
                        aria-label="Filtrar estudiantes por asignación de aula"
                        class="inline-flex overflow-hidden rounded-[3px] border border-[#ced4da] text-[11px] font-semibold dark:border-neutral-700"
                    >
                        <button
                            type="button"
                            aria-pressed={modalFilter === 'unassigned'}
                            onclick={() => setModalFilter('unassigned')}
                            class="px-2.5 py-1 transition {modalFilter ===
                            'unassigned'
                                ? 'bg-[#714B67] text-white'
                                : 'bg-white text-[#495057] hover:bg-[#f1f3f5] dark:bg-neutral-800 dark:text-neutral-300 dark:hover:bg-neutral-700'}"
                        >
                            SIN AULA ({modalUnassignedCount})
                        </button>
                        <button
                            type="button"
                            aria-pressed={modalFilter === 'all'}
                            onclick={() => setModalFilter('all')}
                            class="border-l border-[#ced4da] px-2.5 py-1 transition dark:border-neutral-700 {modalFilter ===
                            'all'
                                ? 'bg-[#714B67] text-white'
                                : 'bg-white text-[#495057] hover:bg-[#f1f3f5] dark:bg-neutral-800 dark:text-neutral-300 dark:hover:bg-neutral-700'}"
                        >
                            TODOS ({modalAllCount})
                        </button>
                    </div>
                </div>

                <Link
                    href={toUrl(institutionalRoutes.students.create())}
                    class="inline-flex shrink-0 items-center gap-1 rounded-[3px] border border-[#ced4da] bg-[#f8f9fa] px-2.5 py-1 text-[11px] font-semibold text-[#495057] transition hover:bg-[#e9ecef] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200 dark:hover:bg-neutral-700"
                >
                    <ExternalLink class="h-3 w-3" />
                    <span>NUEVO ESTUDIANTE</span>
                </Link>
            </div>

            <!-- Modal Student List -->
            <div class="min-h-0 flex-1 overflow-auto">
                <table
                    class="w-full min-w-[640px] border-collapse text-left text-xs"
                >
                    <thead
                        class="sticky top-0 z-10 border-b border-[#dee2e6] bg-[#f8f9fa] text-[11px] font-bold text-[#495057] dark:border-neutral-800 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <tr>
                            <th scope="col" class="w-10 px-3 py-2 text-center">
                                SEL.
                            </th>
                            <th scope="col" class="w-14 px-2 py-2 text-center">
                                FOTO
                            </th>
                            <th scope="col" class="px-3 py-2">
                                APELLIDOS Y NOMBRES
                            </th>
                            <th scope="col" class="w-20 px-3 py-2 text-center">
                                EDAD
                            </th>
                            <th scope="col" class="w-48 px-3 py-2 text-center">
                                ESTADO ACTUAL
                            </th>
                            <th scope="col" class="w-28 px-3 py-2 text-right">
                                ACCIONES
                            </th>
                        </tr>
                    </thead>
                    <tbody
                        class="divide-y divide-[#e9ecef] bg-white dark:divide-neutral-800 dark:bg-neutral-900"
                    >
                        {#each visibleSelectableStudents as st (st.id)}
                            {@const isSelected = modalSelectedIds.includes(
                                st.id,
                            )}
                            {@const isCapReached =
                                !isSelected &&
                                modalSelectedIds.length >= vacancies}
                            <tr
                                onclick={() => {
                                    if (!isCapReached)
                                        toggleModalStudent(st.id);
                                }}
                                class="cursor-pointer transition {isSelected
                                    ? 'bg-[#f4edf2] dark:bg-purple-950/30'
                                    : 'odd:bg-white even:bg-[#fafbfc] hover:bg-[#eef7f7] dark:odd:bg-neutral-900 dark:even:bg-neutral-900/60 dark:hover:bg-teal-950/30'} {isCapReached
                                    ? 'cursor-not-allowed opacity-50'
                                    : ''}"
                            >
                                <td class="px-3 py-2 text-center">
                                    <input
                                        type="checkbox"
                                        checked={isSelected}
                                        disabled={isCapReached}
                                        onclick={(e) => e.stopPropagation()}
                                        onchange={() =>
                                            toggleModalStudent(st.id)}
                                        aria-label="Seleccionar {st.last_name}, {st.first_name}"
                                        class="h-3.5 w-3.5 rounded-[2px] border-[#ced4da] accent-[#714B67]"
                                    />
                                </td>
                                <td class="px-2 py-1.5 text-center">
                                    {#if st.photo_url}
                                        <img
                                            src={st.photo_url}
                                            alt="{st.last_name}, {st.first_name}"
                                            class="mx-auto h-7 w-7 rounded-full border border-[#dee2e6] object-cover dark:border-neutral-700"
                                        />
                                    {:else}
                                        <span
                                            aria-hidden="true"
                                            class="mx-auto inline-flex h-7 w-7 items-center justify-center rounded-full border border-[#dee2e6] bg-[#f1f3f5] text-[10px] font-bold text-[#6c757d] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                        >
                                            {(
                                                st.last_name?.[0] ?? ''
                                            ).toUpperCase()}{(
                                                st.first_name?.[0] ?? ''
                                            ).toUpperCase()}
                                        </span>
                                    {/if}
                                </td>
                                <td class="px-3 py-2">
                                    <div
                                        class="font-semibold leading-tight text-[#212529] dark:text-white"
                                    >
                                        {st.last_name}, {st.first_name}
                                    </div>
                                    <div
                                        class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 font-mono text-[10.5px] text-[#6c757d] dark:text-neutral-400"
                                    >
                                        <span>CÓD: {st.code}</span>
                                        <span aria-hidden="true">·</span>
                                        <span>
                                            DNI: {st.document_number ?? '—'}
                                        </span>
                                    </div>
                                </td>
                                <td
                                    class="px-3 py-2 text-center font-mono text-[11px] tabular-nums text-[#495057] dark:text-neutral-300"
                                >
                                    {st.age != null ? `${st.age} AÑOS` : '—'}
                                </td>
                                <td class="px-3 py-2 text-center">
                                    {#if st.current_classroom_label}
                                        <span
                                            title="Se trasladará desde esta sección al guardar"
                                            class="inline-flex items-center rounded-[3px] bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
                                        >
                                            {st.current_classroom_label}
                                        </span>
                                    {:else}
                                        <span
                                            class="inline-flex items-center rounded-[3px] bg-[#e6f6f5] px-2 py-0.5 text-[10px] font-semibold text-[#007a78] dark:bg-teal-950/60 dark:text-teal-300"
                                        >
                                            SIN AULA ASIGNADA
                                        </span>
                                    {/if}
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <button
                                        type="button"
                                        onclick={(e) => {
                                            e.stopPropagation();
                                            assignSingleStudent(st);
                                        }}
                                        disabled={vacancies === 0}
                                        title={vacancies === 0
                                            ? 'Aforo completo'
                                            : 'Asignar estudiante a esta sección'}
                                        class="inline-flex items-center gap-1 rounded-[3px] border border-[#b3e5e4] bg-[#e6f6f5] px-2 py-1 text-[10.5px] font-semibold whitespace-nowrap uppercase text-[#007a78] transition hover:bg-[#d2efee] disabled:cursor-not-allowed disabled:opacity-50 dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300"
                                    >
                                        + ASIGNAR
                                    </button>
                                </td>
                            </tr>
                        {:else}
                            <tr>
                                <td
                                    colspan="6"
                                    class="px-4 py-8 text-center text-xs text-[#6c757d] dark:text-neutral-400"
                                >
                                    {#if modalSearchQuery.trim() !== ''}
                                        NO SE ENCONTRARON ESTUDIANTES PARA "{modalSearchQuery
                                            .trim()
                                            .toUpperCase()}".
                                    {:else if modalFilter === 'unassigned'}
                                        ACTUALMENTE TODOS LOS ESTUDIANTES ACTIVOS
                                        ({modalAllCount}) YA TIENEN UN AULA
                                        ASIGNADA EN EL PERÍODO {currentSchoolYear?.name ??
                                            'ACTUAL'}. USE
                                        <button
                                            type="button"
                                            onclick={() =>
                                                setModalFilter('all')}
                                            class="font-bold text-[#714B67] underline hover:text-[#5d3d54] dark:text-purple-300"
                                        >
                                            TODOS ({modalAllCount})
                                        </button>
                                        PARA TRASLADAR ESTUDIANTES O REGISTRE UN
                                        NUEVO ESTUDIANTE.
                                    {:else}
                                        NO HAY ESTUDIANTES ACTIVOS DISPONIBLES
                                        PARA AGREGAR.
                                    {/if}
                                </td>
                            </tr>
                        {/each}

                        {#if selectableStudents.length > modalVisibleLimit}
                            <tr>
                                <td
                                    colspan="6"
                                    class="bg-[#fafbfc] px-4 py-2.5 text-center dark:bg-neutral-900/70"
                                >
                                    <button
                                        type="button"
                                        onclick={() =>
                                            (modalVisibleLimit += 60)}
                                        class="inline-flex items-center gap-1.5 rounded-[3px] border border-[#ced4da] bg-white px-3 py-1 text-[11px] font-semibold text-[#495057] transition hover:bg-[#e9ecef] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200 dark:hover:bg-neutral-700"
                                    >
                                        MOSTRAR MÁS ({visibleSelectableStudents.length}
                                        DE {selectableStudents.length})
                                    </button>
                                </td>
                            </tr>
                        {/if}
                    </tbody>
                </table>
            </div>

            <!-- Modal Footer -->
            <div
                class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-t border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-800/80"
            >
                <div
                    class="flex flex-wrap items-center gap-3 font-mono text-[11px] text-[#495057] dark:text-neutral-300"
                >
                    <span>
                        SELECCIONADOS:
                        <strong class="text-[#714B67] dark:text-purple-300">
                            {modalSelectedIds.length}
                        </strong>
                    </span>
                    <span aria-hidden="true">·</span>
                    <span>
                        VACANTES RESTANTES:
                        <strong
                            class={vacancies - modalSelectedIds.length === 0
                                ? 'text-rose-600 dark:text-rose-400'
                                : 'text-[#008784] dark:text-teal-400'}
                        >
                            {Math.max(0, vacancies - modalSelectedIds.length)}
                        </strong>
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        onclick={closeAddStudentModal}
                        class="rounded-[4px] border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-semibold uppercase text-[#495057] transition hover:bg-[#e9ecef] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200 dark:hover:bg-neutral-700"
                    >
                        CANCELAR
                    </button>
                    <button
                        type="button"
                        onclick={confirmAddStudents}
                        disabled={modalSelectedIds.length === 0}
                        class="inline-flex items-center gap-1.5 rounded-[4px] bg-[#714B67] px-4 py-1.5 text-xs font-bold uppercase text-white shadow-xs transition hover:bg-[#5d3d54] disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <CirclePlus class="h-3.5 w-3.5" />
                        <span>
                            AGREGAR ({modalSelectedIds.length})
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}

{#if editingCell !== null}
    {@const activeSlot = scheduleSlots[editingCell.slotIdx]}
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 uppercase backdrop-blur-[1px]"
        role="presentation"
        onclick={(e) => {
            if (e.target === e.currentTarget) closeCellEditor();
        }}
    >
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="schedule-cell-modal-title"
            class="flex w-full max-w-lg flex-col overflow-hidden rounded-[4px] border border-[#ced4da] bg-white shadow-xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between gap-2 border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-800/80"
            >
                <div class="flex items-center gap-2">
                    <CalendarDays
                        class="h-4 w-4 text-[#714B67] dark:text-purple-400"
                    />
                    <h2
                        id="schedule-cell-modal-title"
                        class="text-xs font-bold tracking-wide text-[#212529] dark:text-white"
                    >
                        EDITAR BLOQUE · {SCHEDULE_DAY_NAMES[
                            editingCell.dayIdx
                        ]}
                        {#if activeSlot}
                            ({activeSlot.start_time} - {activeSlot.end_time})
                        {/if}
                    </h2>
                </div>
                <button
                    type="button"
                    onclick={closeCellEditor}
                    title="Cerrar"
                    class="rounded-[3px] p-1 text-[#6c757d] transition hover:bg-[#e9ecef] hover:text-[#212529] dark:text-neutral-400 dark:hover:bg-neutral-700 dark:hover:text-white"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <div class="space-y-3.5 p-4">
                <!-- Quick CNEB Presets -->
                <div>
                    <span
                        class="block text-[10.5px] font-bold text-[#6c757d] dark:text-neutral-400"
                    >
                        ÁREAS CNEB SUGERIDAS (CLIC PARA COMPLETAR):
                    </span>
                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                        {#each cnebPresetAreas as preset (preset.area)}
                            <button
                                type="button"
                                onclick={() => {
                                    cellDraftArea = preset.area;
                                    if (!cellDraftTeacher.trim()) {
                                        cellDraftTeacher = preset.teacher;
                                    }
                                    cellDraftColor = preset.color;
                                }}
                                class="rounded-[3px] border-l-2 px-2 py-1 text-[10px] font-semibold transition hover:brightness-95 {SCHEDULE_COLOR_STYLES[
                                    preset.color
                                ]}"
                            >
                                {preset.area}
                            </button>
                        {/each}
                    </div>
                </div>

                <!-- Area / Course Input -->
                <div>
                    <label
                        for="schedule-cell-area"
                        class="block text-[11px] font-bold text-[#495057] dark:text-neutral-300"
                    >
                        ÁREA CURRICULAR / CURSO:
                    </label>
                    <input
                        id="schedule-cell-area"
                        type="text"
                        maxlength="100"
                        placeholder="EJ. MATEMÁTICA, COMUNICACIÓN..."
                        bind:value={cellDraftArea}
                        oninput={(e) =>
                            (cellDraftArea =
                                e.currentTarget.value.toUpperCase())}
                        class="mt-1 w-full rounded-[3px] border border-[#ced4da] bg-white px-2.5 py-1.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <!-- Teacher / Subtitle Input -->
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label
                            for="schedule-cell-teacher"
                            class="block text-[11px] font-bold text-[#495057] dark:text-neutral-300"
                        >
                            DOCENTE / SUBTÍTULO:
                        </label>
                        {#if form.tutor.trim() !== ''}
                            <button
                                type="button"
                                onclick={() =>
                                    (cellDraftTeacher = form.tutor
                                        .trim()
                                        .toUpperCase())}
                                class="text-[10px] font-semibold text-[#007a78] underline hover:text-[#005f5d] dark:text-teal-400"
                            >
                                USAR TUTOR ({form.tutor.trim().toUpperCase()})
                            </button>
                        {/if}
                    </div>
                    <input
                        id="schedule-cell-teacher"
                        type="text"
                        maxlength="120"
                        placeholder="EJ. PROF. JUAN PÉREZ O CNEB REGULAR"
                        bind:value={cellDraftTeacher}
                        oninput={(e) =>
                            (cellDraftTeacher =
                                e.currentTarget.value.toUpperCase())}
                        class="mt-1 w-full rounded-[3px] border border-[#ced4da] bg-white px-2.5 py-1.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <!-- Color Picker -->
                <div>
                    <span
                        class="block text-[11px] font-bold text-[#495057] dark:text-neutral-300"
                    >
                        COLOR DEL BLOQUE:
                    </span>
                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                        {#each SCHEDULE_COLOR_OPTIONS as opt (opt.value)}
                            <button
                                type="button"
                                onclick={() => (cellDraftColor = opt.value)}
                                class="inline-flex items-center gap-1.5 rounded-[3px] border px-2 py-1 text-[10px] font-semibold transition {cellDraftColor ===
                                opt.value
                                    ? 'border-[#714B67] bg-[#f4eff3] text-[#4a2e43] ring-1 ring-[#714B67] dark:border-purple-400 dark:bg-purple-950/50 dark:text-purple-200'
                                    : 'border-[#ced4da] bg-white text-[#495057] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300'}"
                            >
                                <span
                                    class="h-2.5 w-2.5 rounded-full {opt.swatch}"
                                ></span>
                                <span>{opt.label}</span>
                            </button>
                        {/each}
                    </div>
                </div>

                <label
                    class="inline-flex cursor-pointer items-center gap-2 text-[11px] font-semibold text-[#495057] dark:text-neutral-300"
                >
                    <input
                        type="checkbox"
                        bind:checked={cellApplyEntireRow}
                        class="h-3.5 w-3.5 rounded-[2px] border-[#ced4da] accent-[#714B67]"
                    />
                    <span>APLICAR A TODA LA FILA (LUNES A VIERNES)</span>
                </label>
            </div>

            <div
                class="flex flex-wrap items-center justify-between gap-2 border-t border-[#dee2e6] bg-[#f8f9fa] px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-800/80"
            >
                <button
                    type="button"
                    onclick={clearEditingCell}
                    class="inline-flex items-center gap-1 rounded-[4px] border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[11px] font-semibold uppercase text-rose-700 transition hover:bg-rose-100 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300"
                >
                    <Trash2 class="h-3.5 w-3.5" />
                    <span>VACIAR</span>
                </button>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        onclick={closeCellEditor}
                        class="rounded-[4px] border border-[#ced4da] bg-white px-3 py-1.5 text-[11px] font-semibold uppercase text-[#495057] transition hover:bg-[#e9ecef] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        CANCELAR
                    </button>
                    <button
                        type="button"
                        onclick={saveCellEditor}
                        class="inline-flex items-center gap-1.5 rounded-[4px] bg-[#714B67] px-3.5 py-1.5 text-[11px] font-bold uppercase text-white transition hover:bg-[#5d3d54]"
                    >
                        <Save class="h-3.5 w-3.5" />
                        <span>APLICAR</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}

<style>
    .notebook-tab {
        position: relative;
    }

    .notebook-tab[aria-selected='true'] {
        color: #714b67;
    }

    :global(.dark) .notebook-tab[aria-selected='true'] {
        color: #e9d5ff;
    }

    .notebook-tab[aria-selected='true']::after {
        content: '';
        position: absolute;
        inset: auto 0 0;
        border-block-end: 2.5px solid #714b67;
    }

    :global(.dark) .notebook-tab[aria-selected='true']::after {
        border-block-end-color: #c084fc;
    }
</style>
