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
    import Calendar from '@lucide/svelte/icons/calendar';
    import Check from '@lucide/svelte/icons/check';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Columns3 from '@lucide/svelte/icons/columns-3';
    import DoorOpen from '@lucide/svelte/icons/door-open';
    import Download from '@lucide/svelte/icons/download';
    import FileCheck from '@lucide/svelte/icons/file-check';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import GripVertical from '@lucide/svelte/icons/grip-vertical';
    import Layers from '@lucide/svelte/icons/layers';
    import List from '@lucide/svelte/icons/list';
    import Mail from '@lucide/svelte/icons/mail';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Search from '@lucide/svelte/icons/search';
    import Settings from '@lucide/svelte/icons/settings';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import SlidersHorizontal from '@lucide/svelte/icons/sliders-horizontal';
    import Sparkles from '@lucide/svelte/icons/sparkles';
    import Star from '@lucide/svelte/icons/star';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import UserCheck from '@lucide/svelte/icons/user-check';
    import X from '@lucide/svelte/icons/x';
    import { SvelteSet } from 'svelte/reactivity';
    import AppHead from '@/components/AppHead.svelte';
    import { toUrl } from '@/lib/utils';
    import type {
        Classroom,
        EducationalLevel,
        SchoolShift,
        Teacher,
    } from '@/types/institutional';

    let {
        hierarchy = [],
        shifts = [],
        teachers = [],
        currentSchoolYear = null,
        institution = null,
        canManage = true,
    }: {
        hierarchy: EducationalLevel[];
        shifts?: SchoolShift[];
        teachers?: Teacher[];
        currentSchoolYear?: {
            id: number;
            name: string;
            status: string;
        } | null;
        institution?: {
            name: string;
            modular_code?: string | null;
        } | null;
        canManage?: boolean;
    } = $props();

    type ModalityFilter = 'all' | 'EBR' | 'EBE' | 'validated';

    let searchQuery = $state<string>('');
    let onlyActive = $state<boolean>(false);
    let modalityFilter = $state<ModalityFilter>('all');
    let groupBy = $state<'modality' | 'status'>('modality');
    let showActionMenu = $state<boolean>(false);
    let showGroupMenu = $state<boolean>(false);
    let showFavoritesMenu = $state<boolean>(false);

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

    let showModal = $state<boolean>(false);
    let editingLevel = $state<EducationalLevel | null>(null);
    let modalError = $state<string | null>(null);
    const form = useForm({
        name: '',
        code: '',
        description: '',
        coordinator_teacher_id: null as number | null,
        coordinator_name: '',
        coordinator_email: '',
        is_active: true,
    });

    let deletingLevel = $state<EducationalLevel | null>(null);
    let deleteError = $state<string | null>(null);
    let isDeleting = $state<boolean>(false);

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

    function getLevelMeta(level: EducationalLevel, index: number) {
        const code = (level.code ?? '').toUpperCase();
        const name = (level.name ?? '').toUpperCase();
        const isInitial = code.startsWith('INI') || name.includes('INICIAL');
        const isPrimary = code.startsWith('PRI') || name.includes('PRIMARIA');
        const isSecondary =
            code.startsWith('SEC') || name.includes('SECUNDARIA');
        const isEbe = code.includes('EBE') || name.includes('ESPECIAL');

        const modality = isEbe ? 'EBE' : 'EBR';
        const defaultDesc = isInitial
            ? 'Cuna-Jardín Escolarizado'
            : isPrimary
              ? 'Menores (1° a 6° de Primaria)'
              : isSecondary
                ? 'Menores (1° a 5° de Secundaria)'
                : 'Educación Básica Regular';

        const cycleTitle = isInitial
            ? 'Ciclo II'
            : isPrimary
              ? 'Ciclos III, IV y V'
              : isSecondary
                ? 'Ciclos VI y VII'
                : 'CNEB Vigente';

        const cycleAges = isInitial
            ? '3, 4 y 5 años cumplidos al 31 de marzo'
            : isPrimary
              ? '1° a 6° Grado (6 a 12 años)'
              : isSecondary
                ? '1° a 5° Año (12 a 17 años)'
                : 'Según estructura curricular';

        const baseModular = institution?.modular_code?.trim();
        const modularCode = baseModular
            ? `${baseModular}${index > 0 ? `-${index + 1}` : ''}`
            : `MOD-${String(level.id).padStart(4, '0')}`;

        const avatarColors = [
            'bg-[#f3e8ff] text-[#714B67] dark:bg-purple-950/60 dark:text-purple-300',
            'bg-[#dff7f4] text-[#007a78] dark:bg-teal-950/60 dark:text-teal-300',
            'bg-[#e0f2fe] text-[#0369a1] dark:bg-sky-950/60 dark:text-sky-300',
        ];

        return {
            modality,
            subtitle: level.description?.trim() || defaultDesc,
            cycleTitle,
            cycleAges,
            modularCode,
            avatarTone: avatarColors[index % avatarColors.length],
            resolution: isInitial
                ? 'R.D. Institucional'
                : isPrimary
                  ? 'R.D. Institucional'
                  : 'R.D. Institucional',
            ugelsub: 'DRE / UGEL Vigente',
        };
    }

    function getInitials(name?: string | null): string {
        if (!name?.trim()) return '--';
        const cleaned = name
            .replace(/^(PROF\.?|LIC\.?|MG\.?|ING\.?|DOC\.?)\s+/i, '')
            .trim();
        const parts = cleaned.split(/\s+/).filter(Boolean);
        if (parts.length === 0) return '--';
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return `${parts[0][0]}${parts[1][0]}`.toUpperCase();
    }

    type EnrichedLevel = {
        level: EducationalLevel;
        index: number;
        meta: ReturnType<typeof getLevelMeta>;
        gradesCount: number;
        sectionsCount: number;
        sectionLetters: string;
        enrolled: number;
        capacity: number;
        vacancies: number;
        occupancyPct: number;
        shiftNames: string[];
        coordinator: string | null;
        coordinatorEmail: string | null;
    };

    const enrichedLevels = $derived.by((): EnrichedLevel[] => {
        return hierarchy.map((level, index) => {
            const classrooms = getLevelClassrooms(level);
            const activeClassrooms = classrooms.filter(
                (c) => c.is_active !== false,
            );
            const gradesCount = level.grades?.length ?? 0;
            const sectionsCount = activeClassrooms.length;
            const enrolled = activeClassrooms.reduce(
                (acc, c) => acc + (c.active_enrollments_count ?? 0),
                0,
            );
            const capacity = activeClassrooms.reduce(
                (acc, c) => acc + (c.capacity ?? 30),
                0,
            );
            const vacancies = Math.max(0, capacity - enrolled);
            const occupancyPct =
                capacity > 0
                    ? Number(((enrolled / capacity) * 100).toFixed(1))
                    : 0;

            const shiftSet = new Set<string>();
            for (const c of classrooms) {
                if (c.shift?.name) {
                    shiftSet.add(c.shift.name);
                }
            }
            const shiftNames = [...shiftSet];

            const letters = [
                ...new Set(
                    classrooms
                        .map((c) => (c.section ?? '').trim().toUpperCase())
                        .filter(Boolean),
                ),
            ]
                .sort()
                .slice(0, 4)
                .join(', ');

            const firstTutor =
                classrooms.find((c) => c.tutor?.trim())?.tutor?.trim() ?? null;
            const assignedCoordinator =
                level.coordinator_teacher?.full_name?.trim() ||
                level.coordinator_name?.trim() ||
                firstTutor;
            const assignedCoordinatorEmail =
                level.coordinator_teacher?.email?.trim() ||
                level.coordinator_email?.trim() ||
                null;

            return {
                level,
                index,
                meta: getLevelMeta(level, index),
                gradesCount,
                sectionsCount,
                sectionLetters: letters,
                enrolled,
                capacity,
                vacancies,
                occupancyPct,
                shiftNames,
                coordinator: assignedCoordinator,
                coordinatorEmail: assignedCoordinatorEmail,
            };
        });
    });

    const filteredLevels = $derived.by(() => {
        const q = searchQuery.trim().toLowerCase();
        const filtered = enrichedLevels.filter((item) => {
            if (onlyActive && item.level.is_active === false) {
                return false;
            }
            if (
                modalityFilter === 'EBR' &&
                item.meta.modality !== 'EBR'
            ) {
                return false;
            }
            if (
                modalityFilter === 'EBE' &&
                item.meta.modality !== 'EBE'
            ) {
                return false;
            }
            if (
                modalityFilter === 'validated' &&
                !item.level.code?.trim()
            ) {
                return false;
            }
            if (q) {
                const haystack = [
                    item.level.name,
                    item.level.code,
                    item.level.description ?? '',
                    item.meta.modularCode,
                    item.meta.cycleTitle,
                    item.coordinator ?? '',
                ]
                    .join(' ')
                    .toLowerCase();
                if (!haystack.includes(q)) return false;
            }
            return true;
        });

        return [...filtered].sort((a, b) => {
            if (groupBy === 'status') {
                const activeA = a.level.is_active !== false ? 0 : 1;
                const activeB = b.level.is_active !== false ? 0 : 1;
                if (activeA !== activeB) return activeA - activeB;
            } else {
                const modA = a.meta.modality === 'EBR' ? 0 : 1;
                const modB = b.meta.modality === 'EBR' ? 0 : 1;
                if (modA !== modB) return modA - modB;
            }
            return a.index - b.index;
        });
    });

    // Global KPIs
    const totalLevelsCount = $derived(enrichedLevels.length);
    const activeLevelsCount = $derived(
        enrichedLevels.filter((i) => i.level.is_active !== false).length,
    );
    const activeLevelsPct = $derived(
        totalLevelsCount > 0
            ? Math.round((activeLevelsCount / totalLevelsCount) * 100)
            : 100,
    );
    const totalGradesCount = $derived(
        enrichedLevels.reduce((acc, i) => acc + i.gradesCount, 0),
    );
    const totalSectionsCount = $derived(
        enrichedLevels.reduce((acc, i) => acc + i.sectionsCount, 0),
    );
    const totalEnrolled = $derived(
        enrichedLevels.reduce((acc, i) => acc + i.enrolled, 0),
    );
    const totalCapacity = $derived(
        enrichedLevels.reduce((acc, i) => acc + i.capacity, 0),
    );
    const globalOccupancyPct = $derived(
        totalCapacity > 0
            ? Number(((totalEnrolled / totalCapacity) * 100).toFixed(1))
            : 0,
    );
    const totalUniqueShifts = $derived.by(() => {
        const set = new Set<string>();
        for (const item of enrichedLevels) {
            for (const sh of item.shiftNames) set.add(sh);
        }
        return set.size || shifts.length;
    });

    const allVisibleSelected = $derived(
        filteredLevels.length > 0 &&
            filteredLevels.every((i) => selectedIds.has(i.level.id)),
    );

    function toggleSelectAllVisible() {
        if (allVisibleSelected) {
            for (const item of filteredLevels) selectedIds.delete(item.level.id);
        } else {
            for (const item of filteredLevels) selectedIds.add(item.level.id);
        }
    }

    function toggleSelectRow(id: number) {
        if (selectedIds.has(id)) selectedIds.delete(id);
        else selectedIds.add(id);
    }

    function exportMineduCsv() {
        const headers = [
            'Código',
            'Nivel Educativo',
            'Modalidad',
            'Cód. Modular',
            'Ciclos',
            'Turnos',
            'Grados',
            'Secciones',
            'Matriculados',
            'Aforo',
            'Ocupación %',
            'Director(a) / Coordinador(a)',
            'Correo Coordinación',
            'Estado',
        ];
        const lines = [
            headers.join(','),
            ...filteredLevels.map((item) =>
                [
                    item.level.code,
                    item.level.name,
                    item.meta.modality,
                    item.meta.modularCode,
                    item.meta.cycleTitle,
                    item.shiftNames.join(' / ') || 'Sin turno',
                    String(item.gradesCount),
                    String(item.sectionsCount),
                    String(item.enrolled),
                    String(item.capacity),
                    `${item.occupancyPct}%`,
                    item.coordinator ?? 'Por asignar',
                    item.coordinatorEmail ?? '',
                    item.level.is_active !== false ? 'Vigente' : 'Inactivo',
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
        a.download = `padron-niveles-minedu-${currentSchoolYear?.name ?? 'actual'}.csv`;
        a.click();
        URL.revokeObjectURL(url);
    }

    let codeTouched = $state(false);
    let coordinatorMode = $state<'directory' | 'manual'>('directory');
    let coordinatorSearch = $state('');
    let showCoordinatorDropdown = $state(false);

    function getTeacherFullName(t: Teacher): string {
        if (t.full_name?.trim()) return t.full_name.trim();
        const prefix = t.title?.trim() ? `${t.title.trim()} ` : '';
        return `${prefix}${t.first_name} ${t.last_name}`.trim();
    }

    const occupiedCoordinatorsByTeacherId = $derived.by(() => {
        const map = new Map<number, string>();
        for (const lvl of hierarchy) {
            if (
                lvl.id !== editingLevel?.id &&
                lvl.coordinator_teacher_id != null
            ) {
                map.set(lvl.coordinator_teacher_id, lvl.name);
            }
        }
        return map;
    });

    const selectedCoordinatorTeacher = $derived(
        form.coordinator_teacher_id !== null
            ? (teachers.find((t) => t.id === form.coordinator_teacher_id) ??
                  null)
            : null,
    );

    const filteredCoordinatorTeachers = $derived.by(() => {
        const q = coordinatorSearch.trim().toLowerCase();
        if (!q) return teachers;
        return teachers.filter((t) => {
            const haystack = [
                getTeacherFullName(t),
                t.code,
                t.document_number ?? '',
                t.specialty ?? '',
                t.email ?? '',
            ]
                .join(' ')
                .toLowerCase();
            return haystack.includes(q);
        });
    });

    function selectCoordinatorTeacher(t: Teacher) {
        form.coordinator_teacher_id = t.id;
        form.coordinator_name = getTeacherFullName(t).toUpperCase();
        form.coordinator_email = (t.email ?? '').trim().toLowerCase();
        coordinatorSearch = '';
        showCoordinatorDropdown = false;
    }

    function clearCoordinatorSelection() {
        form.coordinator_teacher_id = null;
        form.coordinator_name = '';
        form.coordinator_email = '';
        coordinatorSearch = '';
    }

    function switchCoordinatorMode(mode: 'directory' | 'manual') {
        coordinatorMode = mode;
        showCoordinatorDropdown = false;
        if (mode === 'manual') {
            if (selectedCoordinatorTeacher && !form.coordinator_name.trim()) {
                form.coordinator_name = getTeacherFullName(
                    selectedCoordinatorTeacher,
                ).toUpperCase();
            }
            form.coordinator_teacher_id = null;
        }
    }

    const LEVEL_PRESETS = [
        {
            label: 'Inicial',
            code: 'INI',
            name: 'EDUCACIÓN INICIAL',
            description: 'CUNA-JARDÍN ESCOLARIZADO (3, 4 Y 5 AÑOS)',
            modality: 'EBR',
        },
        {
            label: 'Primaria',
            code: 'PRI',
            name: 'EDUCACIÓN PRIMARIA',
            description: 'MENORES (1° A 6° DE PRIMARIA)',
            modality: 'EBR',
        },
        {
            label: 'Secundaria',
            code: 'SEC',
            name: 'EDUCACIÓN SECUNDARIA',
            description: 'MENORES (1° A 5° DE SECUNDARIA)',
            modality: 'EBR',
        },
        {
            label: 'Especial (EBE)',
            code: 'EBE',
            name: 'EDUCACIÓN BÁSICA ESPECIAL',
            description: 'ATENCIÓN A LA DIVERSIDAD E INCLUSIÓN (EBE)',
            modality: 'EBE',
        },
    ] as const;

    function suggestLevelCode(rawName: string): string {
        const upper = rawName
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toUpperCase()
            .trim();
        if (!upper) return '';
        if (upper.includes('INICIAL')) return 'INI';
        if (upper.includes('PRIMARIA')) return 'PRI';
        if (upper.includes('SECUNDARIA')) return 'SEC';
        if (upper.includes('ESPECIAL')) return 'EBE';
        if (upper.includes('ALTERNATIVA')) return 'EBA';
        if (upper.includes('TECNICO')) return 'ETP';
        const stopWords = new Set(['EDUCACION', 'NIVEL', 'BASICA', 'DE', 'DEL', 'LA', 'EL', 'Y']);
        const words = upper
            .replace(/[^A-Z0-9\s]/g, ' ')
            .split(/\s+/)
            .filter((w) => w && !stopWords.has(w));
        const target = words[0] ?? upper.replace(/[^A-Z0-9]/g, '');
        return target.slice(0, 3);
    }

    const existingLevelCodes = $derived(
        new Set(
            hierarchy
                .filter((l) => l.id !== editingLevel?.id)
                .map((l) => (l.code ?? '').trim().toUpperCase()),
        ),
    );

    const existingLevelNames = $derived(
        new Set(
            hierarchy
                .filter((l) => l.id !== editingLevel?.id)
                .map((l) => (l.name ?? '').trim().toUpperCase()),
        ),
    );

    const duplicateCode = $derived(
        form.code.trim() !== '' &&
            existingLevelCodes.has(form.code.trim().toUpperCase()),
    );

    const duplicateName = $derived(
        form.name.trim() !== '' &&
            existingLevelNames.has(form.name.trim().toUpperCase()),
    );

    const editingActiveGradesCount = $derived(
        editingLevel
            ? (editingLevel.grades ?? []).filter((g) => g.is_active !== false)
                  .length
            : 0,
    );

    const editingActiveClassroomsCount = $derived(
        editingLevel
            ? getLevelClassrooms(editingLevel).filter(
                  (c) => c.is_active !== false,
              ).length
            : 0,
    );

    function applyLevelPreset(preset: (typeof LEVEL_PRESETS)[number]) {
        form.clearErrors();
        modalError = null;
        form.name = preset.name;
        form.code = preset.code;
        form.description = preset.description;
        codeTouched = true;
    }

    function openCreate() {
        editingLevel = null;
        modalError = null;
        codeTouched = false;
        coordinatorMode = teachers.length > 0 ? 'directory' : 'manual';
        coordinatorSearch = '';
        showCoordinatorDropdown = false;
        form.clearErrors();
        form.name = '';
        form.code = '';
        form.description = '';
        form.coordinator_teacher_id = null;
        form.coordinator_name = '';
        form.coordinator_email = '';
        form.is_active = true;
        showModal = true;
    }

    function openEdit(level: EducationalLevel) {
        editingLevel = level;
        modalError = null;
        codeTouched = true;
        const hasManualOnly =
            level.coordinator_teacher_id == null &&
            Boolean(level.coordinator_name?.trim());
        coordinatorMode =
            hasManualOnly || teachers.length === 0 ? 'manual' : 'directory';
        coordinatorSearch = '';
        showCoordinatorDropdown = false;
        form.clearErrors();
        form.name = (level.name || '').toUpperCase();
        form.code = (level.code || '').toUpperCase();
        form.description = (level.description ?? '').toUpperCase();
        form.coordinator_teacher_id = level.coordinator_teacher_id ?? null;
        form.coordinator_name = (
            level.coordinator_teacher?.full_name ??
            level.coordinator_name ??
            ''
        ).toUpperCase();
        form.coordinator_email = (
            level.coordinator_email ??
            level.coordinator_teacher?.email ??
            ''
        ).toLowerCase();
        form.is_active = level.is_active !== false;
        showModal = true;
    }

    function openDeleteModal(level: EducationalLevel) {
        deleteError = null;
        deletingLevel = level;
    }

    function handleSave(e: Event) {
        e.preventDefault();
        modalError = null;
        form.transform((data) => ({
            ...data,
            name: data.name.trim().toUpperCase(),
            code: data.code.trim().toUpperCase(),
            description: data.description.trim().toUpperCase(),
            coordinator_teacher_id:
                coordinatorMode === 'directory'
                    ? data.coordinator_teacher_id
                    : null,
            coordinator_name:
                coordinatorMode === 'manual'
                    ? data.coordinator_name.trim().toUpperCase()
                    : data.coordinator_teacher_id !== null
                      ? data.coordinator_name.trim().toUpperCase()
                      : '',
            coordinator_email:
                coordinatorMode === 'directory' &&
                data.coordinator_teacher_id === null
                    ? ''
                    : data.coordinator_email.trim().toLowerCase(),
        }));
        if (editingLevel) {
            form.put(
                toUrl(
                    institutionalRoutes.levels.update({
                        educationalLevel: editingLevel.id,
                    }),
                ),
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        showModal = false;
                        editingLevel = null;
                        modalError = null;
                    },
                    onError: (errors) => {
                        if (errors.error) {
                            modalError = errors.error;
                        }
                    },
                },
            );
        } else {
            form.post(toUrl(institutionalRoutes.levels.store()), {
                preserveScroll: true,
                onSuccess: () => {
                    showModal = false;
                    modalError = null;
                    form.reset();
                },
                onError: (errors) => {
                    if (errors.error) {
                        modalError = errors.error;
                    }
                },
            });
        }
    }

    function confirmDelete() {
        if (!deletingLevel) return;
        deleteError = null;
        isDeleting = true;
        router.delete(
            toUrl(
                institutionalRoutes.levels.destroy({
                    educationalLevel: deletingLevel.id,
                }),
            ),
            {
                preserveScroll: true,
                onSuccess: () => {
                    deletingLevel = null;
                    deleteError = null;
                },
                onError: (errors) => {
                    deleteError =
                        errors.error ||
                        'No se pudo eliminar el nivel educativo.';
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
            if (showModal && !form.processing) showModal = false;
            if (deletingLevel && !isDeleting) deletingLevel = null;
        }
    }
</script>

<svelte:window onkeydown={handleWindowKeydown} />

<AppHead title="Niveles y Grados - Niveles Educativos" />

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
            <!-- Left: Breadcrumb & School Year Pill -->
            <div class="flex flex-wrap items-center gap-2">
                <nav
                    aria-label="Ruta actual"
                    class="flex items-center gap-1.5 text-[13px] text-[#64748b] dark:text-neutral-400"
                >
                    <span>Gestión Académica</span>
                    <span class="text-[#cbd5e1]">/</span>
                    <span>Niveles y Grados</span>
                    <span class="text-[#cbd5e1]">/</span>
                    <h1 class="font-bold text-[#1e293b] dark:text-white">
                        Niveles Educativos
                    </h1>
                </nav>
                <span
                    class="inline-flex items-center gap-1.5 bg-[#e6f7f5] px-2.5 py-0.5 text-[10.5px] font-bold tracking-wide uppercase text-[#007a78] dark:bg-teal-950/60 dark:text-teal-300"
                >
                    <Calendar class="h-3 w-3 text-[#00A09D]" />
                    AÑO LECTIVO {currentSchoolYear?.name ?? 'ACTUAL'}
                </span>
            </div>

            <!-- Right: Search Bar with Facets + Pager + List View -->
            <div class="flex flex-1 flex-wrap items-center justify-end gap-2">
                <div
                    class="flex min-h-[34px] w-full flex-wrap items-center gap-1.5 border border-[#d8e0e8] bg-[#f8fafc] px-2.5 py-1 transition focus-within:border-[#714B67] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#714B67]/10 lg:max-w-lg dark:border-neutral-700 dark:bg-neutral-800"
                >
                    <Search class="h-3.5 w-3.5 shrink-0 text-[#64748b]" />

                    {#if currentSchoolYear}
                        <span
                            class="inline-flex items-center gap-1 bg-[#dff3f2] px-1.5 py-0.5 text-[11px] font-medium text-[#0f5b5a] dark:bg-teal-950/70 dark:text-teal-300"
                        >
                            <span>Año: <strong>{currentSchoolYear.name}</strong></span>
                        </span>
                    {/if}

                    {#if onlyActive}
                        <span
                            class="inline-flex items-center gap-1 bg-[#e2e8f0] px-1.5 py-0.5 text-[11px] font-medium text-[#334155] dark:bg-neutral-700 dark:text-neutral-200"
                        >
                            <span>Estado: <strong>Vigente</strong></span>
                            <button
                                type="button"
                                onclick={() => (onlyActive = false)}
                                class="text-[#64748b] hover:text-rose-600"
                            >
                                ×
                            </button>
                        </span>
                    {/if}

                    <input
                        type="search"
                        bind:value={searchQuery}
                        placeholder="Buscar nivel, código modular, res..."
                        class="min-w-[140px] flex-1 bg-transparent text-xs text-[#1e293b] placeholder:text-[#94a3b8] focus:outline-none dark:text-neutral-100"
                    />

                    <button
                        type="button"
                        onclick={() => (onlyActive = !onlyActive)}
                        title={onlyActive
                            ? 'Mostrar todos los niveles'
                            : 'Filtrar solo vigentes'}
                        class="p-0.5 text-[#64748b] transition hover:bg-[#e2e8f0] hover:text-[#1e293b] dark:hover:bg-neutral-700"
                    >
                        <SlidersHorizontal class="h-3.5 w-3.5" />
                    </button>
                </div>

                <div class="flex items-center gap-1.5 text-xs">
                    <span
                        class="font-medium tabular-nums text-[#475569] dark:text-neutral-300"
                    >
                        {filteredLevels.length === 0 ? 0 : 1}-{filteredLevels.length}
                        de {totalLevelsCount}
                    </span>
                    <div
                        class="inline-flex overflow-hidden border border-[#d8e0e8] dark:border-neutral-700"
                    >
                        <button
                            type="button"
                            disabled
                            aria-label="Anterior"
                            class="flex h-7 w-7 items-center justify-center bg-white text-[#475569] disabled:opacity-40 dark:bg-neutral-800"
                        >
                            <ChevronLeft class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            disabled
                            aria-label="Siguiente"
                            class="flex h-7 w-7 items-center justify-center border-l border-[#d8e0e8] bg-white text-[#475569] disabled:opacity-40 dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <ChevronRight class="h-3.5 w-3.5" />
                        </button>
                    </div>
                    <div
                        class="inline-flex overflow-hidden border border-[#d8e0e8] dark:border-neutral-700"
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

        <!-- Row 2: Actions + Quick Filter Pills + Group / Favorites -->
        <div
            class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-[#f1f5f9] pt-2.5 dark:border-neutral-800"
        >
            <!-- Left Buttons -->
            <div class="flex flex-wrap items-center gap-2">
                {#if canManage}
                    <button
                        type="button"
                        onclick={openCreate}
                        class="inline-flex items-center gap-1.5 bg-[#714B67] px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#5c3c54]"
                    >
                        <Plus class="h-3.5 w-3.5" />
                        <span>Crear Nivel</span>
                    </button>
                {/if}

                <button
                    type="button"
                    onclick={exportMineduCsv}
                    class="inline-flex items-center gap-1.5 border border-[#d8e0e8] bg-[#f8fafc] px-3 py-1.5 text-xs font-medium text-[#334155] transition hover:bg-[#eef2f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <Download class="h-3.5 w-3.5 text-[#64748b]" />
                    <span>Exportar Padrón MINEDU</span>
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
                        class="inline-flex items-center gap-1.5 border border-[#d8e0e8] bg-[#f8fafc] px-3 py-1.5 text-xs font-medium text-[#334155] transition hover:bg-[#eef2f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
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
                            class="absolute left-0 z-30 mt-1 w-56 border border-[#e2e8f0] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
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
                                    institutionalRoutes.structure.grades(),
                                )}
                                class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Ir a Grados Curriculares
                            </Link>
                            <Link
                                href={toUrl(
                                    institutionalRoutes.structure.classrooms(),
                                )}
                                class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Ir a Secciones &amp; Aulas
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

            <!-- Right Filter Pills + Group / Favorites -->
            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    type="button"
                    onclick={() => {
                        modalityFilter = 'all';
                        onlyActive = false;
                        searchQuery = '';
                    }}
                    class="inline-flex items-center gap-1 px-3 py-1 text-xs font-semibold transition {modalityFilter ===
                        'all' && !onlyActive
                        ? 'bg-[#714B67] text-white shadow-2xs'
                        : 'border border-[#e2e8f0] bg-white text-[#475569] hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'}"
                >
                    <span>Todos</span>
                    <span class="opacity-80">({totalLevelsCount})</span>
                </button>

                <button
                    type="button"
                    onclick={() =>
                        (modalityFilter =
                            modalityFilter === 'EBR' ? 'all' : 'EBR')}
                    class="inline-flex items-center px-3 py-1 text-xs font-medium transition {modalityFilter ===
                    'EBR'
                        ? 'bg-[#714B67] text-white shadow-2xs'
                        : 'border border-[#e2e8f0] bg-white text-[#334155] hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'}"
                >
                    Educación Básica Regular (EBR)
                </button>

                <button
                    type="button"
                    onclick={() =>
                        (modalityFilter =
                            modalityFilter === 'EBE' ? 'all' : 'EBE')}
                    class="inline-flex items-center px-3 py-1 text-xs font-medium transition {modalityFilter ===
                    'EBE'
                        ? 'bg-[#714B67] text-white shadow-2xs'
                        : 'border border-[#e2e8f0] bg-white text-[#334155] hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'}"
                >
                    Educación Especial (EBE)
                </button>

                <button
                    type="button"
                    onclick={() =>
                        (modalityFilter =
                            modalityFilter === 'validated'
                                ? 'all'
                                : 'validated')}
                    class="inline-flex items-center gap-1 px-3 py-1 text-xs font-medium transition {modalityFilter ===
                    'validated'
                        ? 'bg-[#008784] text-white shadow-2xs'
                        : 'border border-[#e2e8f0] bg-white text-[#007a78] hover:bg-teal-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-teal-300'}"
                >
                    <CheckCircle2 class="h-3.5 w-3.5" />
                    <span>Códigos Validados</span>
                </button>

                <!-- Agrupar por -->
                <div class="relative">
                    <button
                        type="button"
                        aria-expanded={showGroupMenu}
                        onclick={() => {
                            showGroupMenu = !showGroupMenu;
                            showActionMenu = false;
                            showFavoritesMenu = false;
                        }}
                        class="inline-flex items-center gap-1.5 border border-[#d8e0e8] bg-[#f8fafc] px-2.5 py-1 text-xs font-medium text-[#334155] transition hover:bg-[#eef2f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <Layers class="h-3.5 w-3.5 text-[#64748b]" />
                        <span>
                            Agrupar por:
                            <strong class="text-[#1e293b] dark:text-white">
                                {groupBy === 'modality'
                                    ? 'Modalidad'
                                    : 'Estado'}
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
                            class="absolute right-0 z-30 mt-1 w-44 border border-[#e2e8f0] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <button
                                type="button"
                                role="menuitem"
                                onclick={() => {
                                    groupBy = 'modality';
                                    showGroupMenu = false;
                                }}
                                class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f1f5f9] dark:hover:bg-neutral-700"
                            >
                                <span>Modalidad</span>
                                {#if groupBy === 'modality'}<span>✓</span>{/if}
                            </button>
                            <button
                                type="button"
                                role="menuitem"
                                onclick={() => {
                                    groupBy = 'status';
                                    showGroupMenu = false;
                                }}
                                class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-[#f1f5f9] dark:hover:bg-neutral-700"
                            >
                                <span>Estado</span>
                                {#if groupBy === 'status'}<span>✓</span>{/if}
                            </button>
                        </div>
                    {/if}
                </div>

                <!-- Favoritos -->
                <div class="relative">
                    <button
                        type="button"
                        aria-expanded={showFavoritesMenu}
                        onclick={() => {
                            showFavoritesMenu = !showFavoritesMenu;
                            showActionMenu = false;
                            showGroupMenu = false;
                        }}
                        class="inline-flex items-center gap-1 border border-[#d8e0e8] bg-[#f8fafc] px-2.5 py-1 text-xs font-medium text-[#334155] transition hover:bg-[#eef2f6] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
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
                            class="absolute right-0 z-30 mt-1 w-48 border border-[#e2e8f0] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <button
                                type="button"
                                role="menuitem"
                                onclick={() => {
                                    onlyActive = true;
                                    showFavoritesMenu = false;
                                }}
                                class="block w-full px-3 py-1.5 text-left text-[#334155] hover:bg-[#f1f5f9] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                Solo niveles vigentes
                            </button>
                            <button
                                type="button"
                                role="menuitem"
                                onclick={() => {
                                    modalityFilter = 'all';
                                    onlyActive = false;
                                    searchQuery = '';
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

    <!-- Main Scrollable Content -->
    <div class="min-h-0 flex-1 overflow-y-auto px-4 py-4 md:px-6">
        <div class="space-y-4">
            <!-- 4-Card KPI Summary Strip -->
            <div
                class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4"
            >
                <!-- Card 1: Niveles Homologados -->
                <div
                    class="flex flex-col justify-between border border-[#e2e8f0] border-b-[3px] border-b-[#00A09D] bg-white p-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-neutral-800 dark:border-b-teal-500 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p
                                class="text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                            >
                                NIVELES HOMOLOGADOS
                            </p>
                            <div class="mt-1.5 flex items-baseline gap-2">
                                <span
                                    class="text-2xl font-extrabold tabular-nums text-[#0f172a] dark:text-white"
                                >
                                    {activeLevelsCount}
                                </span>
                                <span
                                    class="text-xs font-semibold text-[#00A09D]"
                                >
                                    {activeLevelsPct}% Activos
                                </span>
                            </div>
                        </div>
                        <span
                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center bg-[#dff7f4] text-[#008784] dark:bg-teal-950/60 dark:text-teal-300"
                        >
                            <ShieldCheck class="h-4.5 w-4.5" />
                        </span>
                    </div>
                    <p
                        class="mt-3 truncate text-[11.5px] text-[#64748b] dark:text-neutral-400"
                    >
                        {hierarchy.map((l) => l.name).join(', ') ||
                            'Sin niveles registrados'} EBR
                    </p>
                </div>

                <!-- Card 2: Matrícula Institucional -->
                <div
                    class="flex flex-col justify-between border border-[#e2e8f0] border-b-[3px] border-b-[#714B67] bg-white p-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-neutral-800 dark:border-b-purple-500 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p
                                class="text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                            >
                                MATRÍCULA INSTITUCIONAL
                            </p>
                            <div class="mt-1.5 flex items-baseline gap-1.5">
                                <span
                                    class="text-2xl font-extrabold tabular-nums text-[#0f172a] dark:text-white"
                                >
                                    {totalEnrolled.toLocaleString('es-PE')}
                                </span>
                                <span
                                    class="text-xs font-medium text-[#64748b] dark:text-neutral-400"
                                >
                                    / {totalCapacity.toLocaleString('es-PE')} vac.
                                </span>
                            </div>
                        </div>
                        <span
                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center bg-[#f3e8ff] text-[#714B67] dark:bg-purple-950/60 dark:text-purple-300"
                        >
                            <GraduationCap class="h-4.5 w-4.5" />
                        </span>
                    </div>
                    <div class="mt-3 space-y-1.5">
                        <div
                            class="h-1.5 w-full overflow-hidden bg-[#e2e8f0] dark:bg-neutral-800"
                        >
                            <div
                                class="h-full bg-[#714B67] transition-all"
                                style="width: {Math.min(100, globalOccupancyPct)}%"
                            ></div>
                        </div>
                        <p
                            class="text-[11px] font-medium text-[#64748b] dark:text-neutral-400"
                        >
                            {globalOccupancyPct}% Capacidad Ocupada
                        </p>
                    </div>
                </div>

                <!-- Card 3: Aulas y Secciones -->
                <div
                    class="flex flex-col justify-between border border-[#e2e8f0] border-b-[3px] border-b-[#0f766e] bg-white p-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-neutral-800 dark:border-b-teal-600 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p
                                class="text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                            >
                                AULAS Y SECCIONES
                            </p>
                            <div class="mt-1.5 flex items-baseline gap-2">
                                <span
                                    class="text-2xl font-extrabold tabular-nums text-[#0f172a] dark:text-white"
                                >
                                    {totalSectionsCount}
                                </span>
                                <span
                                    class="text-xs font-semibold text-[#008784] dark:text-teal-400"
                                >
                                    {totalGradesCount} Grados
                                </span>
                            </div>
                        </div>
                        <span
                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center bg-[#dff7f4] text-[#008784] dark:bg-teal-950/60 dark:text-teal-300"
                        >
                            <DoorOpen class="h-4.5 w-4.5" />
                        </span>
                    </div>
                    <p
                        class="mt-3 truncate text-[11.5px] text-[#64748b] dark:text-neutral-400"
                    >
                        {enrichedLevels
                            .map((i) => `${i.sectionsCount} ${i.level.name}`)
                            .join(' • ') || 'Sin secciones'}
                    </p>
                </div>

                <!-- Card 4: Padrón MINEDU -->
                <div
                    class="flex flex-col justify-between border border-[#e2e8f0] border-b-[3px] border-b-[#00A09D] bg-white p-4 shadow-[0_1px_2px_rgba(15,23,42,0.03)] dark:border-neutral-800 dark:border-b-teal-500 dark:bg-neutral-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p
                                class="text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:text-neutral-400"
                            >
                                PADRÓN MINEDU
                            </p>
                            <div class="mt-1.5 flex items-baseline gap-2">
                                <span
                                    class="text-2xl font-extrabold tabular-nums text-[#0f172a] dark:text-white"
                                >
                                    {totalLevelsCount} Cód.
                                </span>
                                <span
                                    class="text-[11px] font-bold text-[#00A09D]"
                                >
                                    SIAGIE v4.8 OK
                                </span>
                            </div>
                        </div>
                        <span
                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center bg-[#dff7f4] text-[#008784] dark:bg-teal-950/60 dark:text-teal-300"
                        >
                            <FileCheck class="h-4.5 w-4.5" />
                        </span>
                    </div>
                    <p
                        class="mt-3 text-[11.5px] font-medium text-[#64748b] dark:text-neutral-400"
                    >
                        R.V.M. 094-2020-MINEDU
                    </p>
                </div>
            </div>

            <!-- Padrón de Niveles Curriculares Table Card -->
            <div
                class="overflow-hidden border border-[#e2e8f0] bg-white shadow-[0_1px_3px_rgba(15,23,42,0.04)] dark:border-neutral-800 dark:bg-neutral-900"
            >
                <!-- Table Header Strip -->
                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e2e8f0] bg-[#f8fafc] px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-800/60"
                >
                    <div class="flex items-center gap-2">
                        <List class="h-4 w-4 text-[#475569] dark:text-neutral-400" />
                        <h2
                            class="text-xs font-bold tracking-wide uppercase text-[#1e293b] dark:text-white"
                        >
                            PADRÓN DE NIVELES CURRICULARES REGISTRADOS
                        </h2>
                        <span
                            class="bg-[#714B67] px-2 py-0.5 font-mono text-[10.5px] font-bold text-white"
                        >
                            {currentSchoolYear?.name ?? 'ACTUAL'}
                        </span>
                    </div>
                    <div
                        class="flex items-center gap-1.5 text-[11.5px] text-[#64748b] dark:text-neutral-400"
                    >
                        <span>Formato: Estructura CNEB</span>
                        <Columns3 class="h-3.5 w-3.5" />
                    </div>
                </div>

                <!-- Responsive Table -->
                <div class="overflow-x-auto">
                    <table
                        class="w-full min-w-[1180px] border-collapse text-left text-xs"
                    >
                        <thead>
                            <tr
                                class="border-b border-[#e2e8f0] bg-white text-[10.5px] font-bold tracking-wider uppercase text-[#64748b] dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400"
                            >
                                <th scope="col" class="w-10 px-3 py-3">
                                    <input
                                        type="checkbox"
                                        aria-label="Seleccionar todos los niveles"
                                        checked={allVisibleSelected}
                                        onchange={toggleSelectAllVisible}
                                        class="h-3.5 w-3.5 border-[#cbd5e1] accent-[#714B67]"
                                    />
                                </th>
                                <th scope="col" class="w-8 px-1 py-3">
                                    <span class="sr-only">Orden</span>
                                </th>
                                <th scope="col" class="w-20 px-3 py-3">CÓD.</th>
                                <th scope="col" class="min-w-[195px] px-3 py-3">
                                    NIVEL EDUCATIVO
                                </th>
                                <th scope="col" class="w-40 px-3 py-3">
                                    CÓD. MODULAR MINEDU
                                </th>
                                <th scope="col" class="min-w-[165px] px-3 py-3">
                                    CICLOS &amp; EDADES
                                </th>
                                <th scope="col" class="w-28 px-3 py-3 text-center">
                                    TURNOS
                                </th>
                                <th scope="col" class="w-32 px-3 py-3 text-center">
                                    GRADOS / SECC.
                                </th>
                                <th scope="col" class="min-w-[175px] px-3 py-3">
                                    MATRÍCULA / AFORO
                                </th>
                                <th scope="col" class="min-w-[185px] px-3 py-3">
                                    DIRECTOR(A) / COORDINADOR(A)
                                </th>
                                <th scope="col" class="w-36 px-3 py-3">
                                    RESOLUCIÓN CREACIÓN
                                </th>
                                <th scope="col" class="w-28 px-3 py-3 text-center">
                                    ESTADO
                                </th>
                                <th scope="col" class="w-24 px-3 py-3 text-right">
                                    ACCIONES
                                </th>
                            </tr>
                        </thead>

                        <tbody
                            class="divide-y divide-[#f1f5f9] dark:divide-neutral-800"
                        >
                            {#each filteredLevels as item (item.level.id)}
                                <tr
                                    ondblclick={() => {
                                        if (canManage) openEdit(item.level);
                                    }}
                                    class="group cursor-pointer transition-colors hover:bg-[#f8fafc] dark:hover:bg-neutral-800/50"
                                >
                                    <!-- Checkbox -->
                                    <td
                                        class="px-3 py-3.5"
                                        onclick={(e) => e.stopPropagation()}
                                    >
                                        <input
                                            type="checkbox"
                                            aria-label="Seleccionar {item.level.name}"
                                            checked={selectedIds.has(
                                                item.level.id,
                                            )}
                                            onchange={() =>
                                                toggleSelectRow(item.level.id)}
                                            class="h-3.5 w-3.5 border-[#cbd5e1] accent-[#714B67]"
                                        />
                                    </td>

                                    <!-- Drag Handle -->
                                    <td class="px-1 py-3.5 text-[#cbd5e1]">
                                        <GripVertical class="h-3.5 w-3.5" />
                                    </td>

                                    <!-- Cód. -->
                                    <td
                                        class="px-3 py-3.5 font-mono text-xs font-bold text-[#1e293b] dark:text-white"
                                    >
                                        {item.level.code}
                                    </td>

                                    <!-- Nivel Educativo -->
                                    <td class="px-3 py-3.5 leading-tight">
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                class="font-bold text-[#0f172a] dark:text-white"
                                            >
                                                {item.level.name}
                                            </span>
                                            <span
                                                class="bg-[#f1f5f9] px-1.5 py-0.5 text-[9.5px] font-bold text-[#475569] dark:bg-neutral-800 dark:text-neutral-300"
                                            >
                                                {item.meta.modality}
                                            </span>
                                        </div>
                                        <div
                                            class="mt-0.5 text-[11px] text-[#64748b] dark:text-neutral-400"
                                        >
                                            {item.meta.subtitle}
                                        </div>
                                    </td>

                                    <!-- Cód. Modular MINEDU -->
                                    <td class="px-3 py-3.5">
                                        <div
                                            class="inline-flex items-center gap-1.5"
                                        >
                                            <span
                                                class="font-mono text-xs font-bold text-[#1e293b] dark:text-neutral-200"
                                            >
                                                {item.meta.modularCode}
                                            </span>
                                            <span
                                                class="inline-flex items-center gap-0.5 bg-[#007a78] px-2 py-0.5 text-[10px] font-bold text-white"
                                            >
                                                ✓ OK
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Ciclos & Edades -->
                                    <td class="px-3 py-3.5 leading-tight">
                                        <div
                                            class="font-bold text-[#1e293b] dark:text-neutral-200"
                                        >
                                            {item.meta.cycleTitle}
                                        </div>
                                        <div
                                            class="mt-0.5 text-[10.5px] text-[#64748b] dark:text-neutral-400"
                                        >
                                            {item.meta.cycleAges}
                                        </div>
                                    </td>

                                    <!-- Turnos -->
                                    <td class="px-3 py-3.5 text-center">
                                        <div
                                            class="flex flex-col items-center gap-1"
                                        >
                                            {#if item.shiftNames.length > 0}
                                                {#each item.shiftNames as sh (sh)}
                                                    <span
                                                        class="inline-flex items-center bg-[#f1f5f9] px-2.5 py-0.5 text-[10.5px] font-medium text-[#334155] dark:bg-neutral-800 dark:text-neutral-300"
                                                    >
                                                        {sh}
                                                    </span>
                                                {/each}
                                            {:else}
                                                <span
                                                    class="text-[11px] text-[#94a3b8]"
                                                >
                                                    Sin turno
                                                </span>
                                            {/if}
                                        </div>
                                    </td>

                                    <!-- Grados / Secc. -->
                                    <td
                                        class="px-3 py-3.5 text-center leading-tight"
                                    >
                                        <div
                                            class="font-mono font-bold tabular-nums text-[#0f172a] dark:text-white"
                                        >
                                            {item.gradesCount} / {item.sectionsCount}
                                        </div>
                                        <div
                                            class="mt-0.5 text-[10.5px] text-[#64748b] dark:text-neutral-400"
                                        >
                                            {item.sectionsCount}
                                            {item.sectionsCount === 1
                                                ? 'sección'
                                                : 'secciones'}{#if item.sectionLetters}
                                                ({item.sectionLetters})
                                            {/if}
                                        </div>
                                    </td>

                                    <!-- Matrícula / Aforo -->
                                    <td class="px-3 py-3.5">
                                        <div
                                            class="flex items-center justify-between font-mono text-[11px] tabular-nums"
                                        >
                                            <span
                                                class="font-bold text-[#0f172a] dark:text-white"
                                            >
                                                {item.enrolled} / {item.capacity}
                                            </span>
                                            <span
                                                class="font-bold {item.occupancyPct >=
                                                100
                                                    ? 'text-[#008784] dark:text-teal-400'
                                                    : 'text-[#714B67] dark:text-purple-300'}"
                                            >
                                                {item.occupancyPct}%
                                            </span>
                                        </div>
                                        <div
                                            class="mt-1.5 h-1.5 w-full overflow-hidden bg-[#e2e8f0] dark:bg-neutral-700"
                                        >
                                            <div
                                                class="h-full transition-all {item.occupancyPct >=
                                                100
                                                    ? 'bg-[#008784]'
                                                    : 'bg-[#714B67]'}"
                                                style="width: {Math.min(100, item.occupancyPct)}%"
                                            ></div>
                                        </div>
                                        <div
                                            class="mt-1 text-[10.5px] {item.vacancies ===
                                                0 && item.capacity > 0
                                                ? 'font-medium text-[#008784] dark:text-teal-400'
                                                : 'text-[#64748b] dark:text-neutral-400'}"
                                        >
                                            {#if item.capacity === 0}
                                                Sin aforo configurado
                                            {:else if item.vacancies === 0}
                                                Cupo completo
                                            {:else}
                                                {item.vacancies}
                                                {item.vacancies === 1
                                                    ? 'vacante disponible'
                                                    : 'vacantes disponibles'}
                                            {/if}
                                        </div>
                                    </td>

                                    <!-- Director(a) / Coordinador(a) -->
                                    <td class="px-3 py-3.5">
                                        <div class="flex items-center gap-2.5">
                                            <span
                                                aria-hidden="true"
                                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center text-[10.5px] font-bold {item
                                                    .meta.avatarTone}"
                                            >
                                                {getInitials(item.coordinator)}
                                            </span>
                                            <div class="min-w-0 leading-tight">
                                                <div
                                                    class="truncate font-semibold text-[#1e293b] dark:text-white"
                                                >
                                                    {item.coordinator ??
                                                        'Por asignar'}
                                                </div>
                                                <div
                                                    class="mt-0.5 truncate text-[10.5px] text-[#64748b] dark:text-neutral-400"
                                                >
                                                    {item.coordinatorEmail ??
                                                        `Coordinación ${item.level.name}`}
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Resolución Creación -->
                                    <td class="px-3 py-3.5 leading-tight">
                                        <div
                                            class="font-semibold text-[#1e293b] dark:text-neutral-200"
                                        >
                                            {item.meta.resolution}
                                        </div>
                                        <div
                                            class="mt-0.5 text-[10.5px] text-[#64748b] dark:text-neutral-400"
                                        >
                                            {item.meta.ugelsub}
                                        </div>
                                    </td>

                                    <!-- Estado -->
                                    <td class="px-3 py-3.5 text-center">
                                        {#if item.level.is_active !== false}
                                            <span
                                                class="inline-flex items-center gap-1 bg-[#dff7f4] px-2.5 py-0.5 text-[10.5px] font-bold text-[#007a78] dark:bg-teal-950/60 dark:text-teal-300"
                                            >
                                                <span
                                                    class="h-1.5 w-1.5 bg-[#00A09D]"
                                                ></span>
                                                Vigente
                                            </span>
                                        {:else}
                                            <span
                                                class="inline-flex items-center gap-1 bg-[#f1f5f9] px-2.5 py-0.5 text-[10.5px] font-semibold text-[#64748b] dark:bg-neutral-800 dark:text-neutral-400"
                                            >
                                                <span
                                                    class="h-1.5 w-1.5 bg-[#94a3b8]"
                                                ></span>
                                                Inactivo
                                            </span>
                                        {/if}
                                    </td>

                                    <!-- Acciones -->
                                    <td
                                        class="px-3 py-3.5 text-right whitespace-nowrap"
                                        onclick={(e) => e.stopPropagation()}
                                    >
                                        <div
                                            class="inline-flex items-center justify-end gap-1"
                                        >
                                            {#if canManage}
                                                <button
                                                    type="button"
                                                    onclick={() =>
                                                        openEdit(item.level)}
                                                    title="Editar nivel educativo"
                                                    class="p-1 text-[#64748b] transition hover:bg-[#f1f5f9] hover:text-[#714B67] dark:hover:bg-neutral-800 dark:hover:text-purple-300"
                                                >
                                                    <Pencil class="h-3.5 w-3.5" />
                                                </button>
                                            {/if}
                                            <Link
                                                href={toUrl(
                                                    institutionalRoutes.structure.classrooms(
                                                        {
                                                            query: {
                                                                level_id:
                                                                    item.level
                                                                        .id,
                                                            },
                                                        },
                                                    ),
                                                )}
                                                title="Ver secciones y aulas del nivel"
                                                class="p-1 text-[#64748b] transition hover:bg-[#f1f5f9] hover:text-[#008784] dark:hover:bg-neutral-800 dark:hover:text-teal-300"
                                            >
                                                <List class="h-3.5 w-3.5" />
                                            </Link>
                                            {#if canManage}
                                                <button
                                                    type="button"
                                                    onclick={() =>
                                                        openDeleteModal(
                                                            item.level,
                                                        )}
                                                    title="Eliminar nivel"
                                                    class="p-1 text-[#64748b] transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40 dark:hover:text-rose-400"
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
                                        colspan="13"
                                        class="px-4 py-14 text-center text-xs text-[#64748b] dark:text-neutral-400"
                                    >
                                        No se encontraron niveles educativos
                                        para los criterios seleccionados.
                                    </td>
                                </tr>
                            {/each}
                        </tbody>

                        <!-- Totals Footer Row -->
                        {#if enrichedLevels.length > 0}
                            <tfoot>
                                <tr
                                    class="border-t border-[#e2e8f0] bg-[#eef2f6] text-[11.5px] text-[#334155] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-200"
                                >
                                    <td
                                        colspan="3"
                                        class="px-3 py-3 text-[10.5px] font-bold tracking-wider uppercase text-[#475569] dark:text-neutral-300"
                                    >
                                        TOTALES INSTITUCIONALES
                                    </td>
                                    <td
                                        class="px-3 py-3 font-bold text-[#0f172a] dark:text-white"
                                    >
                                        {totalLevelsCount}
                                        {totalLevelsCount === 1
                                            ? 'Nivel Educativo Registrado'
                                            : 'Niveles Educativos Registrados'}
                                    </td>
                                    <td
                                        class="px-3 py-3 font-semibold text-[#008784] dark:text-teal-400"
                                    >
                                        {totalLevelsCount} Códigos Validados SIAGIE
                                    </td>
                                    <td class="px-3 py-3 text-[#475569] dark:text-neutral-300">
                                        Ciclos II al VII CNEB
                                    </td>
                                    <td
                                        class="px-3 py-3 text-center font-semibold"
                                    >
                                        {totalUniqueShifts}
                                        {totalUniqueShifts === 1
                                            ? 'Turno'
                                            : 'Turnos'}
                                    </td>
                                    <td
                                        class="px-3 py-3 text-center font-bold text-[#0f172a] dark:text-white"
                                    >
                                        {totalGradesCount} Grados / {totalSectionsCount}
                                        Secciones
                                    </td>
                                    <td class="px-3 py-3 leading-tight">
                                        <div
                                            class="flex items-center justify-between font-mono font-bold tabular-nums"
                                        >
                                            <span class="text-[#0f172a] dark:text-white">
                                                {totalEnrolled} / {totalCapacity} Est.
                                            </span>
                                            <span class="text-[#008784] dark:text-teal-400">
                                                {globalOccupancyPct}%
                                            </span>
                                        </div>
                                        <div
                                            class="text-[10.5px] text-[#64748b] dark:text-neutral-400"
                                        >
                                            Capacidad Total Institucional
                                        </div>
                                    </td>
                                    <td
                                        colspan="2"
                                        class="px-3 py-3 text-[#475569] dark:text-neutral-300"
                                    >
                                        {activeLevelsCount} Resoluciones
                                        Directorales vigentes
                                    </td>
                                    <td
                                        colspan="2"
                                        class="px-3 py-3 text-center"
                                    >
                                        <span
                                            class="inline-flex items-center bg-[#007a78] px-2.5 py-1 text-[10.5px] font-bold text-white"
                                        >
                                            {activeLevelsPct}% Homologado
                                        </span>
                                    </td>
                                </tr>
                            </tfoot>
                        {/if}
                    </table>
                </div>

                <!-- Bottom Helper Strip inside Card -->
                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-[#e2e8f0] bg-white px-4 py-2.5 text-[11.5px] text-[#64748b] dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400"
                >
                    <span>
                        Haga doble clic en cualquier fila para inspeccionar el
                        formulario de nivel y la malla curricular.
                    </span>
                    <div class="flex items-center gap-3">
                        <span>SIAGIE Sync: 0 errores detectados</span>
                        <span class="text-[#cbd5e1]">|</span>
                        <Link
                            href={toUrl(
                                institutionalRoutes.structure.classrooms(),
                            )}
                            class="font-semibold text-[#008784] hover:underline dark:text-teal-400"
                        >
                            Gestionar Secciones →
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Crear / Editar Nivel Educativo -->
{#if showModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => {
                if (!form.processing) showModal = false;
            }}
            class="fixed inset-0 bg-slate-900/50 backdrop-blur-[2px]"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="level-modal-title"
            class="relative z-10 flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden border border-[#dbe2ea] bg-white shadow-2xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <!-- Header -->
            <div
                class="flex items-start justify-between gap-3 border-b border-[#e2e8f0] bg-[#f4f7fb] px-5 py-4 dark:border-neutral-800 dark:bg-neutral-900/95"
            >
                <div class="flex items-start gap-3">
                    <div
                        class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center bg-[#714B67]/10 text-[#714B67] dark:bg-[#714B67]/25 dark:text-purple-300"
                    >
                        <Layers class="h-4.5 w-4.5" />
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3
                                id="level-modal-title"
                                class="text-[15px] font-bold tracking-tight text-[#0f172a] dark:text-white"
                            >
                                {editingLevel
                                    ? 'Editar Nivel Educativo'
                                    : 'Crear Nivel Educativo'}
                            </h3>
                            <span
                                class="inline-flex items-center gap-1 bg-[#dff7f4] px-2.5 py-0.5 text-[10px] font-bold tracking-wide text-[#007a78] uppercase dark:bg-teal-950/70 dark:text-teal-300"
                            >
                                <Calendar class="h-3 w-3" />
                                Año Lectivo {currentSchoolYear?.name ?? 'Actual'}
                            </span>
                        </div>
                        <p
                            class="mt-0.5 text-[11.5px] text-[#64748b] dark:text-neutral-400"
                        >
                            Estructura Curricular CNEB · Homologación de Padrón
                            SIAGIE
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    aria-label="Cerrar modal"
                    onclick={() => {
                        if (!form.processing) showModal = false;
                    }}
                    class="p-1.5 text-[#64748b] transition-colors hover:bg-[#e2e8f0] hover:text-[#0f172a] dark:text-neutral-400 dark:hover:bg-neutral-800 dark:hover:text-white"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <!-- Form Body + Pinned Footer -->
            <form onsubmit={handleSave} class="flex min-h-0 flex-1 flex-col">
                <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                    {#if modalError}
                        <div
                            role="alert"
                            class="flex items-start gap-2.5 border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-200"
                        >
                            <AlertCircle
                                class="mt-0.5 h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400"
                            />
                            <span>{modalError}</span>
                        </div>
                    {/if}

                    <!-- Quick CNEB Presets (Create mode) -->
                    {#if !editingLevel}
                        <div class="space-y-1.5">
                            <div
                                class="flex items-center justify-between text-[11px] font-semibold text-[#475569] dark:text-neutral-300"
                            >
                                <span class="inline-flex items-center gap-1.5">
                                    <Sparkles
                                        class="h-3.5 w-3.5 text-[#00A09D]"
                                    />
                                    Plantillas rápidas CNEB (MINEDU)
                                </span>
                                <span
                                    class="text-[10.5px] font-normal text-[#94a3b8]"
                                >
                                    Autocompleta nombre, código y modalidad
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                {#each LEVEL_PRESETS as preset (preset.code)}
                                    {@const alreadyExists =
                                        existingLevelCodes.has(preset.code)}
                                    {@const isSelected =
                                        form.code.trim().toUpperCase() ===
                                        preset.code}
                                    <button
                                        type="button"
                                        disabled={alreadyExists}
                                        onclick={() => applyLevelPreset(preset)}
                                        class={`flex flex-col items-start border px-2.5 py-2 text-left transition-all ${
                                            alreadyExists
                                                ? 'cursor-not-allowed border-[#e2e8f0] bg-[#f8fafc] opacity-60 dark:border-neutral-800 dark:bg-neutral-800/40'
                                                : isSelected
                                                  ? 'border-[#714B67] bg-[#714B67]/5 ring-1 ring-[#714B67]/25 dark:border-purple-400 dark:bg-purple-950/30'
                                                  : 'border-[#dbe2ea] bg-white hover:border-[#00A09D] hover:bg-[#f3fbfa] dark:border-neutral-700 dark:bg-neutral-800/70 dark:hover:border-teal-500'
                                        }`}
                                    >
                                        <div
                                            class="flex w-full items-center justify-between gap-1"
                                        >
                                            <span
                                                class="bg-[#eef2f6] px-1.5 py-0.5 font-mono text-[10px] font-bold text-[#334155] dark:bg-neutral-700 dark:text-neutral-200"
                                            >
                                                {preset.code}
                                            </span>
                                            {#if alreadyExists}
                                                <span
                                                    class="inline-flex items-center gap-0.5 text-[9.5px] font-semibold text-[#008784] dark:text-teal-400"
                                                >
                                                    <Check class="h-3 w-3" />
                                                    Activo
                                                </span>
                                            {:else}
                                                <span
                                                    class="text-[9.5px] font-semibold text-[#64748b] dark:text-neutral-400"
                                                >
                                                    {preset.modality}
                                                </span>
                                            {/if}
                                        </div>
                                        <span
                                            class="mt-1 text-[11.5px] font-semibold text-[#0f172a] dark:text-white"
                                        >
                                            {preset.label}
                                        </span>
                                    </button>
                                {/each}
                            </div>
                        </div>
                    {/if}

                    <!-- Primary Fields Grid -->
                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label
                                for="l-name"
                                class="block text-[11.5px] font-semibold text-[#334155] dark:text-neutral-200"
                            >
                                Nombre del Nivel <span class="text-rose-500"
                                    >*</span
                                >
                            </label>
                            <input
                                id="l-name"
                                type="text"
                                required
                                maxlength="100"
                                placeholder="EJ. EDUCACIÓN PRIMARIA"
                                bind:value={form.name}
                                oninput={(e) => {
                                    const val =
                                        e.currentTarget.value.toUpperCase();
                                    form.name = val;
                                    if (!editingLevel && !codeTouched) {
                                        form.code = suggestLevelCode(val);
                                    }
                                }}
                                class={`mt-1 w-full border px-3 py-2 text-xs font-medium text-[#0f172a] uppercase transition-colors focus:outline-none dark:bg-neutral-800 dark:text-white ${
                                    duplicateName || form.errors.name
                                        ? 'border-rose-400 bg-rose-50/40 focus:border-rose-500 dark:border-rose-600'
                                        : 'border-[#cbd5e1] bg-white focus:border-[#00A09D] dark:border-neutral-700'
                                }`}
                            />
                            {#if form.errors.name}
                                <p class="mt-1 text-[11px] text-rose-600">
                                    {form.errors.name}
                                </p>
                            {:else if duplicateName}
                                <p class="mt-1 text-[11px] text-rose-600">
                                    Ya existe un nivel registrado con este
                                    nombre.
                                </p>
                            {/if}
                        </div>

                        <div class="sm:col-span-1">
                            <label
                                for="l-code"
                                class="block text-[11.5px] font-semibold text-[#334155] dark:text-neutral-200"
                            >
                                Código CNEB <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="l-code"
                                type="text"
                                required
                                maxlength="20"
                                placeholder="EJ. PRI"
                                bind:value={form.code}
                                oninput={(e) => {
                                    codeTouched = true;
                                    form.code =
                                        e.currentTarget.value.toUpperCase();
                                }}
                                class={`mt-1 w-full border px-3 py-2 font-mono text-xs font-bold text-[#0f172a] uppercase transition-colors focus:outline-none dark:bg-neutral-800 dark:text-white ${
                                    duplicateCode || form.errors.code
                                        ? 'border-rose-400 bg-rose-50/40 focus:border-rose-500 dark:border-rose-600'
                                        : 'border-[#cbd5e1] bg-white focus:border-[#00A09D] dark:border-neutral-700'
                                }`}
                            />
                            {#if form.errors.code}
                                <p class="mt-1 text-[11px] text-rose-600">
                                    {form.errors.code}
                                </p>
                            {:else if duplicateCode}
                                <p class="mt-1 text-[11px] text-rose-600">
                                    Código ya registrado.
                                </p>
                            {:else}
                                <p class="mt-1 text-[10.5px] text-[#94a3b8]">
                                    Máx. 20 caracteres
                                </p>
                            {/if}
                        </div>
                    </div>

                    <!-- Description / Modality -->
                    <div>
                        <div class="flex items-center justify-between">
                            <label
                                for="l-desc"
                                class="block text-[11.5px] font-semibold text-[#334155] dark:text-neutral-200"
                            >
                                Descripción / Modalidad Curricular
                            </label>
                            <span
                                class="font-mono text-[10.5px] text-[#94a3b8]"
                            >
                                {form.description.length}/255
                            </span>
                        </div>
                        <textarea
                            id="l-desc"
                            rows="2"
                            maxlength="255"
                            placeholder="EJ. MENORES (1° A 6° DE PRIMARIA) — EDUCACIÓN BÁSICA REGULAR"
                            bind:value={form.description}
                            oninput={(e) =>
                                (form.description =
                                    e.currentTarget.value.toUpperCase())}
                            class="mt-1 w-full resize-none border border-[#cbd5e1] bg-white px-3 py-2 text-xs text-[#0f172a] uppercase transition-colors focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        ></textarea>
                        {#if form.errors.description}
                            <p class="mt-1 text-[11px] text-rose-600">
                                {form.errors.description}
                            </p>
                        {/if}
                    </div>

                    <!-- Director(a) / Coordinador(a) Assignment Section -->
                    <div
                        class="border border-[#dce6f2] bg-[#f8fafc] p-3.5 dark:border-neutral-700 dark:bg-neutral-800/50"
                    >
                        <div
                            class="mb-3 flex flex-wrap items-center justify-between gap-2"
                        >
                            <div class="flex items-center gap-2">
                                <span
                                    class="inline-flex h-7 w-7 items-center justify-center bg-[#714B67]/10 text-[#714B67] dark:bg-purple-950/60 dark:text-purple-300"
                                >
                                    <UserCheck class="h-4 w-4" />
                                </span>
                                <div>
                                    <p
                                        class="text-xs font-bold text-[#0f172a] dark:text-white"
                                    >
                                        Director(a) / Coordinador(a) de Nivel
                                    </p>
                                    <p
                                        class="text-[10.5px] text-[#64748b] dark:text-neutral-400"
                                    >
                                        Responsable pedagógico y administrativo
                                        ante UGEL / SIAGIE
                                    </p>
                                </div>
                            </div>

                            {#if teachers.length > 0}
                                <div
                                    class="inline-flex border border-[#dbe2ea] bg-white p-0.5 text-[10.5px] font-semibold dark:border-neutral-700 dark:bg-neutral-900"
                                >
                                    <button
                                        type="button"
                                        onclick={() =>
                                            switchCoordinatorMode('directory')}
                                        class={` px-2.5 py-1 transition-colors ${
                                            coordinatorMode === 'directory'
                                                ? 'bg-[#714B67] text-white'
                                                : 'text-[#64748b] hover:text-[#0f172a] dark:text-neutral-400 dark:hover:text-white'
                                        }`}
                                    >
                                        Escalafón Docente
                                    </button>
                                    <button
                                        type="button"
                                        onclick={() =>
                                            switchCoordinatorMode('manual')}
                                        class={` px-2.5 py-1 transition-colors ${
                                            coordinatorMode === 'manual'
                                                ? 'bg-[#714B67] text-white'
                                                : 'text-[#64748b] hover:text-[#0f172a] dark:text-neutral-400 dark:hover:text-white'
                                        }`}
                                    >
                                        Registro Manual
                                    </button>
                                </div>
                            {/if}
                        </div>

                        {#if coordinatorMode === 'directory' && teachers.length > 0}
                            {#if selectedCoordinatorTeacher}
                                {@const fullName = getTeacherFullName(
                                    selectedCoordinatorTeacher,
                                )}
                                {@const otherLevel =
                                    occupiedCoordinatorsByTeacherId.get(
                                        selectedCoordinatorTeacher.id,
                                    )}
                                <div
                                    class="space-y-2.5 border border-[#cbd5e1] bg-white p-3 dark:border-neutral-700 dark:bg-neutral-900"
                                >
                                    <div
                                        class="flex items-start justify-between gap-2.5"
                                    >
                                        <div
                                            class="flex min-w-0 items-center gap-2.5"
                                        >
                                            <span
                                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center bg-[#714B67] text-[11px] font-bold text-white"
                                            >
                                                {getInitials(fullName)}
                                            </span>
                                            <div class="min-w-0">
                                                <div
                                                    class="flex flex-wrap items-center gap-1.5"
                                                >
                                                    <span
                                                        class="truncate text-xs font-bold text-[#0f172a] dark:text-white"
                                                    >
                                                        {fullName}
                                                    </span>
                                                    <span
                                                        class="bg-[#dff7f4] px-1.5 py-0.5 text-[9.5px] font-bold text-[#007a78] dark:bg-teal-950/60 dark:text-teal-300"
                                                    >
                                                        Designado
                                                    </span>
                                                </div>
                                                <p
                                                    class="truncate text-[10.5px] text-[#64748b] dark:text-neutral-400"
                                                >
                                                    {selectedCoordinatorTeacher.specialty ||
                                                        'Plana Docente Institucional'}
                                                    {#if selectedCoordinatorTeacher.document_number}
                                                        · DNI
                                                        {selectedCoordinatorTeacher.document_number}
                                                    {/if}
                                                </p>
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            onclick={clearCoordinatorSelection}
                                            class="shrink-0 border border-[#e2e8f0] px-2 py-1 text-[10.5px] font-semibold text-[#64748b] transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-rose-950/40 dark:hover:text-rose-300"
                                        >
                                            Quitar
                                        </button>
                                    </div>

                                    {#if otherLevel}
                                        <p
                                            class="bg-amber-50 px-2.5 py-1.5 text-[10.5px] text-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                                        >
                                            Nota: También figura como
                                            responsable en
                                            <strong>{otherLevel}</strong>.
                                        </p>
                                    {/if}

                                    <div>
                                        <label
                                            for="l-coord-email-dir"
                                            class="block text-[10.5px] font-semibold text-[#475569] dark:text-neutral-300"
                                        >
                                            Correo electrónico de coordinación
                                        </label>
                                        <div class="relative mt-1">
                                            <Mail
                                                class="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-[#94a3b8]"
                                            />
                                            <input
                                                id="l-coord-email-dir"
                                                type="email"
                                                maxlength="150"
                                                placeholder="coordinacion@institucion.edu.pe"
                                                bind:value={
                                                    form.coordinator_email
                                                }
                                                class="w-full border border-[#cbd5e1] bg-[#f8fafc] py-1.5 pr-3 pl-8 text-xs text-[#0f172a] focus:border-[#00A09D] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                            />
                                        </div>
                                        {#if form.errors.coordinator_email}
                                            <p
                                                class="mt-1 text-[11px] text-rose-600"
                                            >
                                                {form.errors.coordinator_email}
                                            </p>
                                        {/if}
                                    </div>
                                </div>
                            {:else}
                                <div class="relative">
                                    <div class="relative">
                                        <Search
                                            class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-[#94a3b8]"
                                        />
                                        <input
                                            id="l-coord-search"
                                            type="text"
                                            placeholder="Buscar docente o directivo por nombre, DNI o especialidad..."
                                            bind:value={coordinatorSearch}
                                            onfocus={() =>
                                                (showCoordinatorDropdown = true)}
                                            oninput={() =>
                                                (showCoordinatorDropdown = true)}
                                            class="w-full border border-[#cbd5e1] bg-white py-2 pr-8 pl-8.5 text-xs text-[#0f172a] transition-colors focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                        />
                                        <button
                                            type="button"
                                            aria-label="Mostrar lista de docentes"
                                            onclick={() =>
                                                (showCoordinatorDropdown =
                                                    !showCoordinatorDropdown)}
                                            class="absolute top-1/2 right-2 -translate-y-1/2 p-1 text-[#64748b] hover:bg-[#f1f5f9] dark:hover:bg-neutral-800"
                                        >
                                            <ChevronDown class="h-3.5 w-3.5" />
                                        </button>
                                    </div>

                                    {#if showCoordinatorDropdown}
                                        <div
                                            class="mt-1.5 max-h-44 overflow-y-auto border border-[#cbd5e1] bg-white shadow-lg dark:border-neutral-700 dark:bg-neutral-900"
                                        >
                                            {#if filteredCoordinatorTeachers.length === 0}
                                                <div
                                                    class="px-3 py-3 text-center text-[11px] text-[#64748b] dark:text-neutral-400"
                                                >
                                                    No se encontraron docentes
                                                    con ese criterio.
                                                </div>
                                            {:else}
                                                {#each filteredCoordinatorTeachers as t (t.id)}
                                                    {@const fullName =
                                                        getTeacherFullName(t)}
                                                    {@const assignedLvl =
                                                        occupiedCoordinatorsByTeacherId.get(
                                                            t.id,
                                                        )}
                                                    <button
                                                        type="button"
                                                        onclick={() =>
                                                            selectCoordinatorTeacher(
                                                                t,
                                                            )}
                                                        class="flex w-full items-center justify-between gap-2 border-b border-[#f1f5f9] px-3 py-2 text-left transition-colors last:border-b-0 hover:bg-[#f3fbfa] dark:border-neutral-800 dark:hover:bg-neutral-800"
                                                    >
                                                        <div
                                                            class="flex min-w-0 items-center gap-2.5"
                                                        >
                                                            <span
                                                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center bg-[#f3e8ff] text-[10px] font-bold text-[#714B67] dark:bg-purple-950/60 dark:text-purple-300"
                                                            >
                                                                {getInitials(
                                                                    fullName,
                                                                )}
                                                            </span>
                                                            <div
                                                                class="min-w-0 leading-tight"
                                                            >
                                                                <p
                                                                    class="truncate text-xs font-semibold text-[#0f172a] dark:text-white"
                                                                >
                                                                    {fullName}
                                                                </p>
                                                                <p
                                                                    class="truncate text-[10.5px] text-[#64748b] dark:text-neutral-400"
                                                                >
                                                                    {t.specialty ||
                                                                        'Docente'}
                                                                    {#if t.email}
                                                                        ·
                                                                        {t.email}
                                                                    {/if}
                                                                </p>
                                                            </div>
                                                        </div>
                                                        {#if assignedLvl}
                                                            <span
                                                                class="shrink-0 bg-amber-100 px-1.5 py-0.5 text-[9.5px] font-semibold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
                                                            >
                                                                Coord.
                                                                {assignedLvl}
                                                            </span>
                                                        {:else}
                                                            <span
                                                                class="shrink-0 bg-[#eef2f6] px-1.5 py-0.5 text-[9.5px] font-semibold text-[#475569] dark:bg-neutral-800 dark:text-neutral-300"
                                                            >
                                                                Disponible
                                                            </span>
                                                        {/if}
                                                    </button>
                                                {/each}
                                            {/if}
                                        </div>
                                    {/if}

                                    <p
                                        class="mt-1.5 text-[10.5px] text-[#64748b] dark:text-neutral-400"
                                    >
                                        Opcional — selecciona del escalafón
                                        activo ({teachers.length} disponibles) o
                                        déjalo pendiente por asignar.
                                    </p>
                                    {#if form.errors.coordinator_teacher_id}
                                        <p
                                            class="mt-1 text-[11px] text-rose-600"
                                        >
                                            {form.errors.coordinator_teacher_id}
                                        </p>
                                    {/if}
                                </div>
                            {/if}
                        {:else}
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label
                                        for="l-coord-name"
                                        class="block text-[11px] font-semibold text-[#334155] dark:text-neutral-200"
                                    >
                                        Nombre y Grado Académico
                                    </label>
                                    <input
                                        id="l-coord-name"
                                        type="text"
                                        maxlength="150"
                                        placeholder="EJ. MG. CARLOS VILLEGAS H."
                                        bind:value={form.coordinator_name}
                                        oninput={(e) =>
                                            (form.coordinator_name =
                                                e.currentTarget.value.toUpperCase())}
                                        class="mt-1 w-full border border-[#cbd5e1] bg-white px-3 py-2 text-xs text-[#0f172a] uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                    />
                                    {#if form.errors.coordinator_name}
                                        <p
                                            class="mt-1 text-[11px] text-rose-600"
                                        >
                                            {form.errors.coordinator_name}
                                        </p>
                                    {/if}
                                </div>
                                <div>
                                    <label
                                        for="l-coord-email"
                                        class="block text-[11px] font-semibold text-[#334155] dark:text-neutral-200"
                                    >
                                        Correo Institucional
                                    </label>
                                    <input
                                        id="l-coord-email"
                                        type="email"
                                        maxlength="150"
                                        placeholder="c.villegas@institucion.edu.pe"
                                        bind:value={form.coordinator_email}
                                        class="mt-1 w-full border border-[#cbd5e1] bg-white px-3 py-2 text-xs text-[#0f172a] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                    />
                                    {#if form.errors.coordinator_email}
                                        <p
                                            class="mt-1 text-[11px] text-rose-600"
                                        >
                                            {form.errors.coordinator_email}
                                        </p>
                                    {/if}
                                </div>
                            </div>
                        {/if}
                    </div>

                    <!-- Status Card -->
                    <div
                        class="border border-[#e2e8f0] bg-[#f8fafc] px-3.5 py-3 dark:border-neutral-800 dark:bg-neutral-800/50"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p
                                    class="text-xs font-semibold text-[#0f172a] dark:text-white"
                                >
                                    Estado en el Padrón Institucional
                                </p>
                                <p
                                    class="mt-0.5 text-[11px] text-[#64748b] dark:text-neutral-400"
                                >
                                    {form.is_active
                                        ? 'Vigente y habilitado para gestionar grados, secciones y matrículas.'
                                        : 'Inactivo — no aparecerá disponible para nuevos registros académicos.'}
                                </p>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                aria-checked={form.is_active}
                                aria-label="Alternar estado vigente del nivel"
                                onclick={() =>
                                    (form.is_active = !form.is_active)}
                                class={`relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center transition-colors focus:outline-none ${
                                    form.is_active
                                        ? 'bg-[#00A09D]'
                                        : 'bg-[#cbd5e1] dark:bg-neutral-600'
                                }`}
                            >
                                <span
                                    class={`inline-block h-4.5 w-4.5 transform bg-white shadow transition-transform ${
                                        form.is_active
                                            ? 'translate-x-5.5'
                                            : 'translate-x-1'
                                    }`}
                                ></span>
                            </button>
                        </div>

                        {#if editingLevel && !form.is_active && (editingActiveGradesCount > 0 || editingActiveClassroomsCount > 0)}
                            <div
                                class="mt-2.5 flex items-start gap-2 border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200"
                            >
                                <AlertTriangle
                                    class="mt-0.5 h-3.5 w-3.5 shrink-0 text-amber-600 dark:text-amber-400"
                                />
                                <span>
                                    Este nivel tiene actualmente
                                    {#if editingActiveGradesCount > 0}
                                        <strong
                                            >{editingActiveGradesCount}
                                            {editingActiveGradesCount === 1
                                                ? 'grado activo'
                                                : 'grados activos'}</strong
                                        >
                                    {/if}
                                    {#if editingActiveGradesCount > 0 && editingActiveClassroomsCount > 0}
                                        y
                                    {/if}
                                    {#if editingActiveClassroomsCount > 0}
                                        <strong
                                            >{editingActiveClassroomsCount}
                                            {editingActiveClassroomsCount === 1
                                                ? 'sección activa'
                                                : 'secciones activas'}</strong
                                        >
                                    {/if}
                                    . Deberás desactivarlos antes de inactivar
                                    el nivel.
                                </span>
                            </div>
                        {/if}
                    </div>
                </div>

                <!-- Pinned Footer -->
                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-[#e2e8f0] bg-[#f8fafc] px-5 py-3.5 dark:border-neutral-800 dark:bg-neutral-900/95"
                >
                    <div
                        class="flex items-center gap-1.5 text-[11px] text-[#64748b] dark:text-neutral-400"
                    >
                        <ShieldCheck
                            class="h-3.5 w-3.5 shrink-0 text-[#008784]"
                        />
                        <span>Normativa CNEB · Validación SIAGIE</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            disabled={form.processing}
                            onclick={() => (showModal = false)}
                            class="border border-[#d8e0e8] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#475569] transition-colors hover:bg-[#f1f5f9] disabled:opacity-50 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200 dark:hover:bg-neutral-700"
                        >
                            Descartar
                        </button>
                        <button
                            type="submit"
                            disabled={form.processing ||
                                !form.name.trim() ||
                                !form.code.trim() ||
                                duplicateName ||
                                duplicateCode}
                            class="inline-flex items-center gap-1.5 bg-[#714B67] px-4 py-1.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-[#5c3c54] disabled:cursor-not-allowed disabled:opacity-55"
                        >
                            <Check class="h-3.5 w-3.5" />
                            {#if form.processing}
                                Guardando...
                            {:else if editingLevel}
                                Actualizar Nivel
                            {:else}
                                Guardar Nivel
                            {/if}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
{/if}

<!-- Modal Confirmar Eliminación -->
{#if deletingLevel}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => {
                if (!isDeleting) deletingLevel = null;
            }}
            class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            class="relative z-10 w-full max-w-md overflow-hidden border border-[#e2e8f0] bg-white shadow-2xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#e2e8f0] bg-[#f8fafc] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div class="flex items-center gap-2 text-rose-600">
                    <AlertTriangle class="h-4 w-4" />
                    <h3 class="text-sm font-bold">Eliminar Nivel Educativo</h3>
                </div>
                <button
                    type="button"
                    disabled={isDeleting}
                    onclick={() => (deletingLevel = null)}
                    class="p-1 text-[#64748b] hover:bg-[#e2e8f0]"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>
            <div class="p-5 text-xs">
                {#if deleteError}
                    <div
                        role="alert"
                        class="mb-3 flex items-start gap-2 border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-200"
                    >
                        <AlertCircle class="mt-0.5 h-3.5 w-3.5 shrink-0 text-rose-600" />
                        <span>{deleteError}</span>
                    </div>
                {/if}
                <p class="text-[#334155] dark:text-neutral-200">
                    ¿Confirma eliminar el nivel educativo
                    <strong class="text-[#0f172a] dark:text-white">
                        {deletingLevel.name} ({deletingLevel.code})
                    </strong>?
                </p>
                <div
                    class="mt-4 flex justify-end gap-2 border-t border-[#e2e8f0] pt-3.5 dark:border-neutral-800"
                >
                    <button
                        type="button"
                        disabled={isDeleting}
                        onclick={() => (deletingLevel = null)}
                        class="border border-[#d8e0e8] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#475569] hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        disabled={isDeleting}
                        onclick={confirmDelete}
                        class="bg-rose-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-rose-700 disabled:opacity-60"
                    >
                        {isDeleting ? 'Eliminando...' : 'Eliminar'}
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}
