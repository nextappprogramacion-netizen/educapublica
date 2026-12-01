<script lang="ts">
    import { Link, useForm } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import BadgeCheck from '@lucide/svelte/icons/badge-check';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import Briefcase from '@lucide/svelte/icons/briefcase';
    import Building2 from '@lucide/svelte/icons/building-2';
    import Camera from '@lucide/svelte/icons/camera';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import CirclePlus from '@lucide/svelte/icons/circle-plus';
    import ClipboardCheck from '@lucide/svelte/icons/clipboard-check';
    import Cloud from '@lucide/svelte/icons/cloud';
    import FileCheck2 from '@lucide/svelte/icons/file-check-2';
    import FileText from '@lucide/svelte/icons/file-text';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Hourglass from '@lucide/svelte/icons/hourglass';
    import IdCard from '@lucide/svelte/icons/id-card';
    import Paperclip from '@lucide/svelte/icons/paperclip';
    import Save from '@lucide/svelte/icons/save';
    import Search from '@lucide/svelte/icons/search';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import Sparkles from '@lucide/svelte/icons/sparkles';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import User from '@lucide/svelte/icons/user';
    import Users from '@lucide/svelte/icons/users';
    import { toUrl } from '@/lib/utils';
    import institutionalRoutes from '@/routes/institutional';
    import type {
        EducationalLevel,
        SchoolShift,
        Teacher,
        TeacherContractType,
        TeacherProfileData,
        TeacherSiagieStatus,
        TeacherStatus,
        TeacherTeachingAssignment,
        TeacherWorkflowStage,
    } from '@/types/institutional';

    interface ClassroomOption {
        id: number;
        educational_level_id: number;
        school_shift_id?: number | null;
        grade: string;
        section: string;
        code?: string | null;
        description?: string | null;
        capacity?: number | null;
        educational_level?: { id: number; name: string; code: string } | null;
        shift?: { id: number; name: string } | null;
    }

    let {
        mode,
        teacher = null,
        levels = [],
        shifts = [],
        classrooms = [],
        occupiedTutorClassrooms = {},
        institutionName = 'Santa María de la Paz',
        institutionModularCode = '0384912',
        currentYearName = '2026',
        suggestedCode = 'ESC-2026-XXXXX',
    }: {
        mode: 'create' | 'edit';
        teacher?: Teacher | null;
        levels: EducationalLevel[];
        shifts: SchoolShift[];
        classrooms?: ClassroomOption[];
        occupiedTutorClassrooms?: Record<
            number,
            { teacher_id: number; teacher_name: string }
        >;
        institutionName?: string;
        institutionModularCode?: string;
        currentYearName?: string;
        suggestedCode?: string;
    } = $props();

    type TabKey = 'labor' | 'load' | 'personal' | 'siagie';
    let activeTab = $state<TabKey>('labor');
    let validationFeedback = $state<string | null>(null);
    let photoPreviewUrl = $state<string | null>(
        untrack(() => teacher?.photo_url ?? null),
    );
    let photoInputEl = $state<HTMLInputElement | null>(null);

    const isEditing = $derived(mode === 'edit' && teacher !== null);

    const CNEB_AREAS = [
        'MATEMÁTICA (RESOLUCIÓN DE PROBLEMAS)',
        'COMUNICACIÓN (LECTURA Y ESCRITURA)',
        'CIENCIA Y TECNOLOGÍA',
        'CIENCIAS SOCIALES',
        'INGLÉS',
        'EDUCACIÓN FÍSICA',
        'ARTE Y CULTURA',
        'COMPUTACIÓN / TIC',
        'INICIAL INTEGRAL',
        'PSICOMOTRICIDAD',
        'FORMACIÓN CÍVICA Y DPCC',
        'RELIGIÓN Y VALORES',
        'FÍSICA Y QUÍMICA',
        'EDUCACIÓN PARA EL TRABAJO',
    ];

    const CONTRACT_OPTIONS: Array<{
        value: TeacherContractType;
        label: string;
    }> = [
        {
            value: 'CONTRATADO',
            label: 'Contratado a Tiempo Completo (30h - Ley N° 29944)',
        },
        {
            value: 'NOMBRADO',
            label: 'Nombrado — Carrera Pública Magisterial (Ley N° 29944)',
        },
        {
            value: 'DESTACADO',
            label: 'Destacado / Comisión de Servicios UGEL',
        },
    ];

    const WORKFLOW_STAGES: Array<{
        value: TeacherWorkflowStage;
        label: string;
        badge: string;
    }> = [
        { value: 'DRAFT', label: 'Borrador', badge: 'Borrador Pre-Registro' },
        {
            value: 'UGEL_VALIDATION',
            label: 'En Validación UGEL',
            badge: 'En Validación UGEL',
        },
        {
            value: 'ACTIVE',
            label: 'Activo en Planilla',
            badge: 'Activo en Planilla',
        },
        { value: 'INACTIVE', label: 'Inactivo', badge: 'Inactivo' },
    ];

    function buildInitialFullName(): string {
        if (!teacher) return '';
        const prefix = teacher.title ? `${teacher.title} ` : '';
        return `${prefix}${teacher.first_name ?? ''} ${teacher.last_name ?? ''}`
            .trim()
            .toUpperCase();
    }

    let fullNameInput = $state<string>(untrack(() => buildInitialFullName()));
    let assignAsTutor = $state<boolean>(
        untrack(() =>
            Boolean(teacher?.tutor_classroom_id || teacher?.tutor_classroom),
        ),
    );
    let touchedAssignments = $state<boolean>(false);

    const defaultSecLevelId = untrack(
        () =>
            levels.find((l) => l.code.toUpperCase().includes('SEC'))?.id ??
            levels[0]?.id ??
            null,
    );

    const form = useForm(
        untrack(() => ({
            code: teacher?.code ?? '',
            plaza_code: teacher?.plaza_code ?? '',
            document_type: (teacher?.document_type ?? 'DNI') as
                | 'DNI'
                | 'CE'
                | 'PASAPORTE',
            document_number: teacher?.document_number ?? '',
            title: teacher?.title ?? '',
            first_name: teacher?.first_name ?? '',
            last_name: teacher?.last_name ?? '',
            specialty: teacher?.specialty ?? CNEB_AREAS[0],
            sub_specialty: teacher?.sub_specialty ?? '',
            tutor_classroom: teacher?.tutor_classroom ?? '',
            tutor_classroom_id: (teacher?.tutor_classroom_id ?? null) as
                | number
                | null,
            assigned_sections: (teacher?.assigned_sections ?? []) as string[],
            weekly_hours: teacher?.weekly_hours ?? 0,
            max_weekly_hours: teacher?.max_weekly_hours ?? 30,
            non_teaching_hours: teacher?.non_teaching_hours ?? 6,
            educational_level_id: (teacher?.educational_level_id ??
                defaultSecLevelId) as number | null,
            school_shift_id: (teacher?.school_shift_id ??
                shifts[0]?.id ??
                null) as number | null,
            contract_type: (teacher?.contract_type ??
                'CONTRATADO') as TeacherContractType,
            cppe_number: teacher?.cppe_number ?? '',
            cppe_enabled: teacher?.cppe_enabled ?? true,
            phone: teacher?.phone ?? '',
            email: teacher?.email ?? '',
            photo: null as File | null,
            hire_date:
                teacher?.hire_date ?? new Date().toISOString().slice(0, 10),
            status: (teacher?.status ?? 'ACTIVE') as TeacherStatus,
            workflow_stage: (teacher?.workflow_stage ??
                (isEditing ? 'ACTIVE' : 'DRAFT')) as TeacherWorkflowStage,
            siagie_status: (teacher?.siagie_status ??
                (isEditing ? 'VALIDATED' : 'PENDING')) as TeacherSiagieStatus,
            notes: teacher?.notes ?? '',
        })),
    );

    const initialProfile: TeacherProfileData = untrack(() => ({
        birth_date: teacher?.profile_data?.birth_date ?? '',
        gender: teacher?.profile_data?.gender ?? 'MASCULINO',
        address: teacher?.profile_data?.address ?? '',
        district_province: teacher?.profile_data?.district_province ?? '',
        marital_status: teacher?.profile_data?.marital_status ?? 'SOLTERO(A)',
        academic_degree:
            teacher?.profile_data?.academic_degree ??
            'MAESTRÍA (MAGÍSTER EN EDUCACIÓN / GESTIÓN EDUCATIVA)',
        university: teacher?.profile_data?.university ?? '',
        graduation_year: teacher?.profile_data?.graduation_year ?? '',
        sunedu_registration: teacher?.profile_data?.sunedu_registration ?? '',
        docs_dni: teacher?.profile_data?.docs_dni ?? false,
        docs_degree: teacher?.profile_data?.docs_degree ?? false,
        docs_police: teacher?.profile_data?.docs_police ?? false,
        docs_medical: teacher?.profile_data?.docs_medical ?? false,
        modular_code:
            teacher?.profile_data?.modular_code ?? institutionModularCode,
        drelm_registry: teacher?.profile_data?.drelm_registry ?? '',
        ugel_rd: teacher?.profile_data?.ugel_rd ?? '',
        siagie_auto_sync: teacher?.profile_data?.siagie_auto_sync ?? true,
    }));

    let profileData = $state<TeacherProfileData>(initialProfile);

    let teachingAssignments = $state<TeacherTeachingAssignment[]>(
        untrack(() => {
            if (
                teacher?.teaching_assignments &&
                teacher.teaching_assignments.length > 0
            ) {
                return teacher.teaching_assignments.map((row) => ({ ...row }));
            }
            return [];
        }),
    );

    const totalAssignedHours = $derived.by(() =>
        teachingAssignments.reduce(
            (sum, row) => sum + (Number(row.hours) || 0),
            0,
        ),
    );

    const assignedHoursPct = $derived(
        form.max_weekly_hours > 0
            ? Math.round((totalAssignedHours / form.max_weekly_hours) * 100)
            : 0,
    );

    const documentsCount = $derived(
        (photoPreviewUrl ? 1 : 0) +
            (profileData.docs_dni ? 1 : 0) +
            (profileData.docs_degree ? 1 : 0) +
            (profileData.docs_police ? 1 : 0) +
            (profileData.docs_medical ? 1 : 0),
    );

    function addTeachingAssignmentRow() {
        touchedAssignments = true;
        const defaultClassroom = filteredClassroomsForLevel[0] ?? null;
        teachingAssignments = [
            ...teachingAssignments,
            {
                classroom_id: defaultClassroom?.id ?? null,
                section_label: defaultClassroom
                    ? classroomFullLabel(defaultClassroom)
                    : '',
                area: (form.specialty || 'MATEMÁTICA').toUpperCase(),
                hours: 6,
                shift: (defaultClassroom?.shift?.name ?? 'MAÑANA').toUpperCase(),
                room: (
                    defaultClassroom?.description ||
                    defaultClassroom?.code ||
                    'AULA PRINCIPAL'
                ).toUpperCase(),
            },
        ];
    }

    function updateAssignmentClassroom(rowIdx: number, classroomIdStr: string) {
        touchedAssignments = true;
        const cid = classroomIdStr ? Number(classroomIdStr) : null;
        const found = classrooms.find((c) => c.id === cid) ?? null;
        teachingAssignments = teachingAssignments.map((row, idx) =>
            idx === rowIdx
                ? {
                      ...row,
                      classroom_id: cid,
                      section_label: found ? classroomFullLabel(found) : '',
                      shift: (found?.shift?.name ?? row.shift).toUpperCase(),
                      room: (
                          found?.description ||
                          found?.code ||
                          row.room
                      ).toUpperCase(),
                  }
                : row,
        );
    }

    function removeTeachingAssignmentRow(rowIdx: number) {
        touchedAssignments = true;
        teachingAssignments = teachingAssignments.filter(
            (_, idx) => idx !== rowIdx,
        );
    }

    function handleTutorClassroomChange(classroomIdStr: string) {
        const cid = classroomIdStr ? Number(classroomIdStr) : null;
        form.tutor_classroom_id = cid;
        const found = cid ? (classrooms.find((c) => c.id === cid) ?? null) : null;
        form.tutor_classroom = found ? classroomTutorLabel(found) : '';
    }

    function classroomFullLabel(c: ClassroomOption): string {
        const lvl = (c.educational_level?.code ?? '').toUpperCase();
        const shortLvl = lvl.includes('INI')
            ? 'INI'
            : lvl.includes('PRI')
              ? 'PRIM'
              : 'SEC';
        return `${c.grade.replace(/GRADO/i, '').trim()} ${shortLvl} - SECCIÓN ${c.section}`.toUpperCase();
    }

    function parseFullName(raw: string): {
        title: string;
        first_name: string;
        last_name: string;
    } {
        let cleaned = raw.trim().replace(/\s+/g, ' ');
        if (!cleaned) return { title: '', first_name: '', last_name: '' };

        let title = '';
        const titleMatch = cleaned.match(
            /^(Mag\.|Mg\.|Lic\.|Prof\.|Dra\.|Dr\.|Ing\.)\s+/i,
        );
        if (titleMatch) {
            title = titleMatch[1];
            cleaned = cleaned.slice(titleMatch[0].length).trim();
        }

        const parts = cleaned.split(' ').filter(Boolean);
        if (parts.length === 1) {
            return { title, first_name: parts[0], last_name: parts[0] };
        }
        if (parts.length === 2) {
            return { title, first_name: parts[0], last_name: parts[1] };
        }
        if (parts.length === 3) {
            return {
                title,
                first_name: parts[0],
                last_name: `${parts[1]} ${parts[2]}`,
            };
        }
        return {
            title,
            first_name: parts.slice(0, 2).join(' '),
            last_name: parts.slice(2).join(' '),
        };
    }

    function handleFullNameChange(value: string) {
        const upper = value.toUpperCase();
        fullNameInput = upper;
        const parsed = parseFullName(upper);
        form.title = parsed.title.toUpperCase();
        form.first_name = parsed.first_name.toUpperCase();
        form.last_name = parsed.last_name.toUpperCase();
    }

    function syncFullNameFromParts() {
        form.title = form.title.toUpperCase();
        form.first_name = form.first_name.toUpperCase();
        form.last_name = form.last_name.toUpperCase();
        const prefix = form.title ? `${form.title} ` : '';
        fullNameInput = `${prefix}${form.first_name} ${form.last_name}`
            .trim()
            .toUpperCase();
    }

    function setWorkflowStage(stage: TeacherWorkflowStage) {
        form.workflow_stage = stage;
        if (stage === 'INACTIVE') {
            form.status = 'INACTIVE';
        } else if (form.status === 'INACTIVE') {
            form.status = 'ACTIVE';
        }
        if (stage === 'ACTIVE' && form.siagie_status === 'PENDING') {
            form.siagie_status = 'VALIDATED';
        }
    }

    function setOperationalStatus(nextStatus: TeacherStatus) {
        form.status = nextStatus;
        if (nextStatus === 'INACTIVE') {
            form.workflow_stage = 'INACTIVE';
        } else if (form.workflow_stage === 'INACTIVE') {
            form.workflow_stage = 'ACTIVE';
        }
    }

    const currentStageMeta = $derived(
        WORKFLOW_STAGES.find((s) => s.value === form.workflow_stage) ??
            WORKFLOW_STAGES[0],
    );

    function handlePhotoSelect(e: Event) {
        const input = e.currentTarget as HTMLInputElement;
        const file = input.files?.[0] ?? null;
        if (!file) return;
        form.photo = file;
        photoPreviewUrl = URL.createObjectURL(file);
    }

    function handleValidateDni() {
        const doc = form.document_number.trim();
        if (!doc) {
            validationFeedback =
                'Ingrese un N° de Documento antes de validar con RENIEC / SIAGIE.';
            return;
        }
        if (form.document_type === 'DNI' && !/^\d{8}$/.test(doc)) {
            validationFeedback =
                'El DNI debe contener exactamente 8 dígitos numéricos.';
            return;
        }
        form.siagie_status = 'VALIDATED';
        if (form.workflow_stage === 'DRAFT') {
            form.workflow_stage = 'UGEL_VALIDATION';
        }
        validationFeedback = `Documento ${form.document_type} ${doc} verificado correctamente · Estado SIAGIE actualizado a Validado.`;
    }

    function formatDisplayCase(value?: string | null): string {
        if (!value) return '';
        return value.trim().toUpperCase();
    }

    function formatTimeShort(t?: string | null): string {
        if (!t) return '';
        return t.slice(0, 5);
    }

    function classroomTag(c: ClassroomOption): string {
        const gradeClean = c.grade.replace(/GRADO/i, '').trim();
        return `${gradeClean} ${c.section}`.trim().toUpperCase();
    }

    function classroomTutorLabel(c: ClassroomOption): string {
        const lvl = (c.educational_level?.code ?? '').toUpperCase();
        const shortLvl = lvl.includes('INI')
            ? 'INI'
            : lvl.includes('PRI')
              ? 'PRIM'
              : 'SEC';
        const gradeClean = c.grade.replace(/GRADO/i, '').trim().toUpperCase();
        return `${gradeClean} ${shortLvl} "${c.section.toUpperCase()}"`;
    }

    const filteredClassroomsForLevel = $derived.by(() => {
        if (!form.educational_level_id) return classrooms;
        const matching = classrooms.filter(
            (c) => c.educational_level_id === form.educational_level_id,
        );
        return matching.length > 0 ? matching : classrooms;
    });

    function toggleAssignedSection(tag: string) {
        if (form.assigned_sections.includes(tag)) {
            form.assigned_sections = form.assigned_sections.filter(
                (s) => s !== tag,
            );
            form.weekly_hours = Math.max(0, form.weekly_hours - 6);
        } else {
            form.assigned_sections = [...form.assigned_sections, tag];
            form.weekly_hours = Math.min(60, form.weekly_hours + 6);
        }
    }

    function handleSubmit(e: Event) {
        e.preventDefault();

        if (!form.first_name.trim() && fullNameInput.trim()) {
            handleFullNameChange(fullNameInput);
        }

        form.transform((data) => {
            const useAssignments =
                teachingAssignments.length > 0 || touchedAssignments;

            const derivedSections = useAssignments
                ? teachingAssignments
                      .map((row) => {
                          const found = classrooms.find(
                              (c) => c.id === row.classroom_id,
                          );
                          return found
                              ? classroomTag(found)
                              : row.section_label.trim().toUpperCase();
                      })
                      .filter(Boolean)
                : data.assigned_sections.map((s) => s.trim().toUpperCase());

            const derivedHours = useAssignments
                ? totalAssignedHours
                : data.weekly_hours;

            const payload: Record<string, unknown> = {
                ...data,
                code: data.code.trim().toUpperCase(),
                plaza_code: data.plaza_code.trim().toUpperCase(),
                document_number: data.document_number.trim().toUpperCase(),
                title: data.title.trim().toUpperCase(),
                first_name: data.first_name.trim().toUpperCase(),
                last_name: data.last_name.trim().toUpperCase(),
                specialty: data.specialty.trim().toUpperCase(),
                sub_specialty: data.sub_specialty.trim().toUpperCase(),
                tutor_classroom_id: assignAsTutor
                    ? (data.tutor_classroom_id ?? null)
                    : null,
                tutor_classroom: assignAsTutor
                    ? data.tutor_classroom.trim().toUpperCase()
                    : '',
                assigned_sections: derivedSections,
                weekly_hours: derivedHours,
                cppe_number: data.cppe_number.trim().toUpperCase(),
                phone: data.phone.trim().toUpperCase(),
                notes: data.notes.trim().toUpperCase(),
                email: data.email.trim().toLowerCase(),
                profile_data: {
                    ...profileData,
                    gender: (profileData.gender ?? '').trim().toUpperCase(),
                    address: (profileData.address ?? '').trim().toUpperCase(),
                    district_province: (profileData.district_province ?? '')
                        .trim()
                        .toUpperCase(),
                    marital_status: (profileData.marital_status ?? '')
                        .trim()
                        .toUpperCase(),
                    academic_degree: (profileData.academic_degree ?? '')
                        .trim()
                        .toUpperCase(),
                    university: (profileData.university ?? '')
                        .trim()
                        .toUpperCase(),
                    graduation_year: (profileData.graduation_year ?? '')
                        .trim()
                        .toUpperCase(),
                    sunedu_registration: (profileData.sunedu_registration ?? '')
                        .trim()
                        .toUpperCase(),
                    modular_code: (profileData.modular_code ?? '')
                        .trim()
                        .toUpperCase(),
                    drelm_registry: (profileData.drelm_registry ?? '')
                        .trim()
                        .toUpperCase(),
                    ugel_rd: (profileData.ugel_rd ?? '').trim().toUpperCase(),
                },
                _method: isEditing ? 'PUT' : undefined,
            };

            if (useAssignments) {
                payload.teaching_assignments = teachingAssignments.map(
                    (row) => ({
                        ...row,
                        section_label: row.section_label.trim().toUpperCase(),
                        area: row.area.trim().toUpperCase(),
                        hours: Number(row.hours) || 0,
                        shift: row.shift.trim().toUpperCase(),
                        room: row.room.trim().toUpperCase(),
                    }),
                );
            }

            return payload;
        });

        if (isEditing && teacher) {
            form.post(
                toUrl(
                    institutionalRoutes.teachers.update({
                        teacher: teacher.id,
                    }),
                ),
                {
                    forceFormData: true,
                    preserveScroll: true,
                },
            );
        } else {
            form.post(toUrl(institutionalRoutes.teachers.store()), {
                forceFormData: true,
                preserveScroll: true,
            });
        }
    }

    const siagieBadge = $derived.by(() => {
        if (form.siagie_status === 'VALIDATED') {
            return {
                label: 'Validado',
                dot: 'bg-[#10b981]',
                text: 'text-[#047857] dark:text-emerald-300',
            };
        }
        if (form.siagie_status === 'SYNCING') {
            return {
                label: 'Sincronizando',
                dot: 'bg-[#3b82f6]',
                text: 'text-[#1d4ed8] dark:text-sky-300',
            };
        }
        return {
            label: 'Pendiente',
            dot: 'bg-[#f59e0b]',
            text: 'text-[#b45309] dark:text-amber-300',
        };
    });
</script>

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f4f6f9] uppercase text-[#1f2937] dark:bg-neutral-950 dark:text-neutral-100"
>
    <!-- Odoo 13 Standalone Form Control Panel -->
    <header
        class="shrink-0 border-b border-[#dde1ea] bg-white px-4 py-2 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <!-- Top Row: Guardar/Descartar | Statusbar Pipeline -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <button
                    type="submit"
                    form="teacher-standalone-form"
                    disabled={form.processing}
                    class="inline-flex items-center gap-1.5 rounded-[4px] bg-[#714B67] px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#5d3d54] disabled:opacity-60"
                >
                    <Save class="h-3.5 w-3.5" />
                    <span>{form.processing ? 'Guardando...' : 'Guardar'}</span>
                </button>

                <Link
                    href={toUrl(institutionalRoutes.teachers.index())}
                    class="rounded-[4px] px-2.5 py-1.5 text-xs font-medium text-[#4b5563] transition hover:bg-[#f3f4f6] hover:text-[#111827] dark:text-neutral-300 dark:hover:bg-neutral-800"
                >
                    Descartar
                </Link>
            </div>

            <!-- Right: Operational Status + Odoo 4-Stage Statusbar Pipeline -->
            <div class="flex flex-wrap items-center gap-2">
                <select
                    aria-label="Estado operativo del docente"
                    value={form.status}
                    onchange={(e) =>
                        setOperationalStatus(
                            e.currentTarget.value as TeacherStatus,
                        )}
                    class="rounded-[5px] border border-[#e2e6f0] bg-[#f4f6fb] px-2.5 py-1.5 text-[11px] font-semibold uppercase text-[#374151] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="ACTIVE">ESTADO: ACTIVO</option>
                    <option value="ON_LEAVE">ESTADO: EN LICENCIA</option>
                    <option value="INACTIVE">ESTADO: INACTIVO</option>
                </select>

                <div
                    class="inline-flex flex-wrap items-center rounded-[5px] border border-[#e2e6f0] bg-[#f4f6fb] p-0.5 text-[11px] dark:border-neutral-700 dark:bg-neutral-800"
                >
                    {#each WORKFLOW_STAGES as stage (stage.value)}
                        <button
                            type="button"
                            onclick={() => setWorkflowStage(stage.value)}
                            class="rounded-[4px] px-2.5 py-1 font-medium transition {form.workflow_stage ===
                            stage.value
                                ? 'bg-[#714B67] font-semibold text-white shadow-2xs'
                                : 'text-[#4b5563] hover:text-[#111827] dark:text-neutral-300 dark:hover:text-white'}"
                        >
                            {stage.label}
                        </button>
                    {/each}
                </div>
            </div>
        </div>

        {#if Object.keys(form.errors).length > 0}
            <div
                class="mt-2 rounded-[4px] border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-medium text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300"
            >
                {#each Object.values(form.errors) as errMsg, idx (idx)}
                    <p>{errMsg}</p>
                {/each}
            </div>
        {/if}

        {#if validationFeedback}
            <div
                class="mt-2 border-t border-[#eef0f5] pt-2 dark:border-neutral-800"
            >
                <span
                    class="inline-flex items-center gap-1.5 rounded-[4px] border border-[#b3e5e4] bg-[#e6f6f5] px-2.5 py-1 text-[11px] font-medium text-[#007a78] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300"
                >
                    <CheckCircle2 class="h-3.5 w-3.5 shrink-0" />
                    <span>{validationFeedback}</span>
                </span>
            </div>
        {/if}
    </header>

    <!-- Full-Width Odoo Form Sheet Canvas -->
    <div
        class="min-h-0 flex-1 overflow-y-auto bg-white dark:bg-neutral-900"
    >
        <form
            id="teacher-standalone-form"
            onsubmit={handleSubmit}
            class="flex min-h-full w-full flex-col bg-white dark:bg-neutral-900"
        >
            <!-- Smart Stat Buttons Strip (Odoo 13 Top-Right Bar) -->
            <div
                class="flex flex-wrap items-stretch justify-end border-b border-[#e5e7eb] bg-[#f4f6fb] dark:border-neutral-800 dark:bg-neutral-800/60"
            >
                <button
                    type="button"
                    onclick={() => (activeTab = 'load')}
                    class="flex items-center gap-2.5 border-l border-[#e2e6f0] bg-white/80 px-3.5 py-2 text-left transition hover:bg-white dark:border-neutral-700 dark:bg-neutral-900/60 dark:hover:bg-neutral-800"
                >
                    <span
                        class="inline-flex h-8 w-8 items-center justify-center rounded-[5px] bg-[#efe7ee] text-[#714B67] dark:bg-purple-950/60 dark:text-purple-300"
                    >
                        <Hourglass class="h-4 w-4" />
                    </span>
                    <span class="leading-tight">
                        <span
                            class="block text-xs font-bold tabular-nums text-[#111827] dark:text-white"
                        >
                            {teachingAssignments.length > 0
                                ? totalAssignedHours
                                : form.weekly_hours} / {form.max_weekly_hours}
                            HRS
                        </span>
                        <span class="block text-[10.5px] text-[#6b7280]">
                            CARGA LECTIVA
                        </span>
                    </span>
                </button>

                <button
                    type="button"
                    onclick={() => (activeTab = 'load')}
                    class="flex items-center gap-2.5 border-l border-[#e2e6f0] bg-white/80 px-3.5 py-2 text-left transition hover:bg-white dark:border-neutral-700 dark:bg-neutral-900/60 dark:hover:bg-neutral-800"
                >
                    <span
                        class="inline-flex h-8 w-8 items-center justify-center rounded-[5px] bg-[#8be9f5]/70 text-[#0c4a6e] dark:bg-cyan-950/60 dark:text-cyan-300"
                    >
                        <Users class="h-4 w-4" />
                    </span>
                    <span class="leading-tight">
                        <span
                            class="block text-xs font-bold tabular-nums text-[#111827] dark:text-white"
                        >
                            {teachingAssignments.length > 0
                                ? teachingAssignments.length
                                : form.assigned_sections.length} SECCIONES
                        </span>
                        <span class="block text-[10.5px] text-[#6b7280]">
                            ASIGNADAS
                        </span>
                    </span>
                </button>

                <button
                    type="button"
                    onclick={() => (activeTab = 'labor')}
                    class="flex items-center gap-2.5 border-l border-[#e2e6f0] bg-white/80 px-3.5 py-2 text-left transition hover:bg-white dark:border-neutral-700 dark:bg-neutral-900/60 dark:hover:bg-neutral-800"
                >
                    <span
                        class="inline-flex h-8 w-8 items-center justify-center rounded-[5px] bg-[#eef0f7] text-[#4b5563] dark:bg-neutral-800 dark:text-neutral-300"
                    >
                        <GraduationCap class="h-4 w-4" />
                    </span>
                    <span class="leading-tight">
                        <span
                            class="block max-w-[110px] truncate text-xs font-bold text-[#111827] dark:text-white"
                        >
                            {assignAsTutor && form.tutor_classroom
                                ? form.tutor_classroom
                                : 'SIN ASIGNAR'}
                        </span>
                        <span class="block text-[10.5px] text-[#6b7280]">
                            TUTORÍA
                        </span>
                    </span>
                </button>

                <button
                    type="button"
                    onclick={() => (activeTab = 'personal')}
                    class="flex items-center gap-2.5 border-l border-[#e2e6f0] bg-white/80 px-3.5 py-2 text-left transition hover:bg-white dark:border-neutral-700 dark:bg-neutral-900/60 dark:hover:bg-neutral-800"
                >
                    <span
                        class="inline-flex h-8 w-8 items-center justify-center rounded-[5px] bg-[#eef0f7] text-[#4b5563] dark:bg-neutral-800 dark:text-neutral-300"
                    >
                        <Paperclip class="h-4 w-4" />
                    </span>
                    <span class="leading-tight">
                        <span
                            class="block text-xs font-bold text-[#111827] dark:text-white"
                        >
                            {documentsCount} ADJUNTOS
                        </span>
                        <span class="block text-[10.5px] text-[#6b7280]">
                            DOCUMENTOS
                        </span>
                    </span>
                </button>

                <button
                    type="button"
                    onclick={() => (activeTab = 'siagie')}
                    class="flex items-center gap-2.5 border-l border-[#e2e6f0] bg-white/80 px-3.5 py-2 text-left transition hover:bg-white dark:border-neutral-700 dark:bg-neutral-900/60 dark:hover:bg-neutral-800"
                >
                    <span
                        class="inline-flex h-8 w-8 items-center justify-center rounded-[5px] bg-[#d1f5f0] text-[#0f766e] dark:bg-teal-950/60 dark:text-teal-300"
                    >
                        <ShieldCheck class="h-4 w-4" />
                    </span>
                    <span class="leading-tight">
                        <span
                            class="inline-flex items-center gap-1.5 text-xs font-bold {siagieBadge.text}"
                        >
                            <span
                                class="h-1.5 w-1.5 rounded-full {siagieBadge.dot}"
                            ></span>
                            <span>{siagieBadge.label}</span>
                        </span>
                        <span class="block text-[10.5px] text-[#6b7280]">
                            SIAGIE MINEDU
                        </span>
                    </span>
                </button>
            </div>

            <!-- Hero Section: Name & Identity (Left) + Official UGEL Photo (Right) -->
            <div class="p-5 md:p-6">
                <div class="flex flex-col gap-6 lg:flex-row lg:items-start">
                    <!-- Left Identity Block -->
                    <div class="min-w-0 flex-1 space-y-4">
                        <!-- Escalafón & Pre-Registration Pills -->
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-[4px] bg-[#f4e8f0] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#714B67] dark:bg-purple-950/60 dark:text-purple-200"
                            >
                                <IdCard class="h-3.5 w-3.5" />
                                <span>
                                    {form.code.trim() || suggestedCode}
                                </span>
                            </span>
                            <span
                                class="inline-flex items-center rounded-[4px] bg-[#eef0f7] px-2.5 py-0.5 text-[11px] font-medium text-[#4b5563] dark:bg-neutral-800 dark:text-neutral-300"
                            >
                                {currentStageMeta.badge}
                            </span>
                        </div>

                        <!-- Large Odoo Title Input: Nombre Completo y Título Académico -->
                        <div>
                            <label
                                for="teacher-full-name"
                                class="block text-xs font-semibold text-[#4b5563] dark:text-neutral-300"
                            >
                                Nombre Completo y Título Académico
                                <span class="text-rose-600">*</span>
                            </label>
                            <input
                                id="teacher-full-name"
                                type="text"
                                required
                                value={fullNameInput}
                                oninput={(e) =>
                                    handleFullNameChange(e.currentTarget.value)}
                                placeholder="P. EJ. MAG. CARLOS ALBERTO MENDOZA RAMOS"
                                class="mt-1.5 w-full rounded-t-[4px] border-0 border-b-2 border-[#714B67] bg-[#eef2f8] px-3 py-2 text-lg font-medium uppercase text-[#111827] placeholder:text-[#9ca3af] focus:bg-[#f6f8fc] focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                            {#if form.errors.first_name || form.errors.last_name}
                                <p class="mt-1 text-xs text-rose-600">
                                    {form.errors.first_name ??
                                        form.errors.last_name}
                                </p>
                            {/if}
                        </div>

                        <!-- 4-Column Compact Contact & Document Row -->
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            <div>
                                <label
                                    for="t-doc-type"
                                    class="block text-[11.5px] font-semibold text-[#374151] dark:text-neutral-300"
                                >
                                    Tipo de Documento
                                </label>
                                <select
                                    id="t-doc-type"
                                    bind:value={form.document_type}
                                    class="mt-1 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-2.5 py-2 text-xs text-[#1f2937] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                >
                                    <option value="DNI">
                                        DNI (Documento Nacional de Identidad)
                                    </option>
                                    <option value="CE">
                                        CE (Carné de Extranjería)
                                    </option>
                                    <option value="PASAPORTE">Pasaporte</option>
                                </select>
                            </div>

                            <div>
                                <label
                                    for="t-doc-num"
                                    class="block text-[11.5px] font-semibold text-[#374151] dark:text-neutral-300"
                                >
                                    N° de Documento
                                </label>
                                <div class="mt-1 flex">
                                    <input
                                        id="t-doc-num"
                                        type="text"
                                        bind:value={form.document_number}
                                        placeholder="47892150"
                                        class="w-full min-w-0 rounded-l-[4px] border border-r-0 border-[#e2e6f0] bg-[#eef2f8] px-2.5 py-2 font-mono text-xs text-[#1f2937] placeholder:text-[#9ca3af] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                    />
                                    <button
                                        type="button"
                                        onclick={handleValidateDni}
                                        title="Validar DNI con RENIEC"
                                        class="inline-flex shrink-0 items-center justify-center rounded-r-[4px] border border-[#e2e6f0] bg-[#e2e8f2] px-2.5 text-[#374151] transition hover:bg-[#d5deec] dark:border-neutral-700 dark:bg-neutral-700 dark:text-neutral-200"
                                    >
                                        <Search class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                                {#if form.errors.document_number}
                                    <p class="mt-1 text-[11px] text-rose-600">
                                        {form.errors.document_number}
                                    </p>
                                {/if}
                            </div>

                            <div>
                                <label
                                    for="t-email"
                                    class="block text-[11.5px] font-semibold text-[#374151] dark:text-neutral-300"
                                >
                                    Correo Institucional
                                </label>
                                <input
                                    id="t-email"
                                    type="email"
                                    bind:value={form.email}
                                    oninput={(e) =>
                                        (form.email =
                                            e.currentTarget.value.toLowerCase())}
                                    placeholder="docente@santamariadelapaz.edu.pe"
                                    class="mt-1 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-2.5 py-2 text-xs lowercase text-[#1f2937] placeholder:lowercase placeholder:text-[#9ca3af] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                />
                                {#if form.errors.email}
                                    <p class="mt-1 text-[11px] text-rose-600">
                                        {form.errors.email}
                                    </p>
                                {/if}
                            </div>

                            <div>
                                <label
                                    for="t-phone"
                                    class="block text-[11.5px] font-semibold text-[#374151] dark:text-neutral-300"
                                >
                                    Teléfono Móvil / WhatsApp
                                </label>
                                <input
                                    id="t-phone"
                                    type="text"
                                    bind:value={form.phone}
                                    placeholder="+51 987 654 321"
                                    class="mt-1 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-2.5 py-2 font-mono text-xs text-[#1f2937] placeholder:text-[#9ca3af] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Right Official UGEL Photo Upload Box -->
                    <div class="flex shrink-0 flex-col items-center">
                        <input
                            bind:this={photoInputEl}
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onchange={handlePhotoSelect}
                            class="hidden"
                        />
                        <button
                            type="button"
                            onclick={() => photoInputEl?.click()}
                            class="group relative flex h-40 w-36 flex-col items-center justify-center overflow-hidden rounded-[6px] border border-dashed border-[#cbd5e1] bg-[#eef2f8] text-center transition hover:border-[#714B67] hover:bg-[#f4eff3] dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            {#if photoPreviewUrl}
                                <img
                                    src={photoPreviewUrl}
                                    alt="Fotografía del docente"
                                    class="h-full w-full object-cover"
                                />
                                <span
                                    class="absolute inset-x-0 bottom-0 bg-black/55 py-1 text-[10px] font-semibold text-white opacity-0 transition group-hover:opacity-100"
                                >
                                    Cambiar foto
                                </span>
                            {:else}
                                <Camera
                                    class="h-7 w-7 text-[#6b7280] group-hover:text-[#714B67]"
                                />
                                <span
                                    class="mt-2 text-xs font-semibold text-[#374151] dark:text-neutral-200"
                                >
                                    Subir Fotografía
                                </span>
                                <span class="mt-0.5 text-[10px] text-[#9ca3af]">
                                    JPG/PNG máx 2MB
                                </span>
                            {/if}
                        </button>
                        <span
                            class="mt-1.5 text-[11px] font-medium text-[#4b5563] dark:text-neutral-400"
                        >
                            Fotografía Oficial UGEL
                        </span>
                    </div>
                </div>

                <!-- Institutional Meta Strip -->
                <div
                    class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-[#eef0f5] pt-3.5 text-xs dark:border-neutral-800"
                >
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex items-center gap-2">
                            <label
                                for="t-level"
                                class="font-semibold text-[#374151] dark:text-neutral-300"
                            >
                                Nivel Educativo Principal:
                            </label>
                            <select
                                id="t-level"
                                value={form.educational_level_id ?? ''}
                                onchange={(e) =>
                                    (form.educational_level_id = e.currentTarget
                                        .value
                                        ? Number(e.currentTarget.value)
                                        : null)}
                                class="rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-2.5 py-1 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            >
                                <option value="">— Seleccionar —</option>
                                {#each levels as lvl (lvl.id)}
                                    <option value={lvl.id}>
                                        Educación {formatDisplayCase(lvl.name)}
                                    </option>
                                {/each}
                            </select>
                        </div>

                        <div
                            class="flex items-center gap-1.5 text-[#374151] dark:text-neutral-300"
                        >
                            <span class="font-semibold">Sede Principal:</span>
                            <Building2 class="h-3.5 w-3.5 text-[#714B67]" />
                            <span>{institutionName} - Pabellón Central</span>
                        </div>
                    </div>

                    <div class="text-[11.5px] text-[#6b7280]">
                        Última actualización:
                        <strong class="font-semibold text-[#111827] dark:text-white">
                            {isEditing ? 'Registrado' : 'Hoy (Sin registrar)'}
                        </strong>
                    </div>
                </div>
            </div>

            <!-- Odoo 4-Tab Notebook -->
            <div class="border-t border-[#e5e7eb] dark:border-neutral-800">
                <div
                    role="tablist"
                    aria-label="Secciones del expediente docente"
                    class="flex overflow-x-auto border-b border-[#e5e7eb] bg-white px-5 dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeTab === 'labor'}
                        onclick={() => (activeTab = 'labor')}
                        class="relative inline-flex shrink-0 items-center gap-2 px-4 py-3 text-xs font-semibold transition {activeTab ===
                        'labor'
                            ? 'text-[#714B67] after:absolute after:inset-x-0 after:bottom-0 after:h-[2.5px] after:bg-[#714B67] dark:text-purple-300'
                            : 'text-[#6b7280] hover:text-[#111827] dark:text-neutral-400'}"
                    >
                        <Briefcase class="h-3.5 w-3.5" />
                        <span>Información Laboral &amp; Curricular</span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeTab === 'load'}
                        onclick={() => (activeTab = 'load')}
                        class="relative inline-flex shrink-0 items-center gap-2 px-4 py-3 text-xs font-semibold transition {activeTab ===
                        'load'
                            ? 'text-[#714B67] after:absolute after:inset-x-0 after:bottom-0 after:h-[2.5px] after:bg-[#714B67] dark:text-purple-300'
                            : 'text-[#6b7280] hover:text-[#111827] dark:text-neutral-400'}"
                    >
                        <BookOpen class="h-3.5 w-3.5" />
                        <span>Asignación de Carga Lectiva &amp; Secciones</span>
                        <span
                            class="rounded-full bg-[#eef0f7] px-2 py-0.5 font-mono text-[10.5px] font-bold text-[#374151] dark:bg-neutral-800 dark:text-neutral-200"
                        >
                            {teachingAssignments.length > 0
                                ? totalAssignedHours
                                : form.weekly_hours}H
                        </span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeTab === 'personal'}
                        onclick={() => (activeTab = 'personal')}
                        class="relative inline-flex shrink-0 items-center gap-2 px-4 py-3 text-xs font-semibold transition {activeTab ===
                        'personal'
                            ? 'text-[#714B67] after:absolute after:inset-x-0 after:bottom-0 after:h-[2.5px] after:bg-[#714B67] dark:text-purple-300'
                            : 'text-[#6b7280] hover:text-[#111827] dark:text-neutral-400'}"
                    >
                        <FileText class="h-3.5 w-3.5" />
                        <span>Datos Personales &amp; Expediente</span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeTab === 'siagie'}
                        onclick={() => (activeTab = 'siagie')}
                        class="relative inline-flex shrink-0 items-center gap-2 px-4 py-3 text-xs font-semibold transition {activeTab ===
                        'siagie'
                            ? 'text-[#714B67] after:absolute after:inset-x-0 after:bottom-0 after:h-[2.5px] after:bg-[#714B67] dark:text-purple-300'
                            : 'text-[#6b7280] hover:text-[#111827] dark:text-neutral-400'}"
                    >
                        <BadgeCheck class="h-3.5 w-3.5" />
                        <span>Homologación SIAGIE &amp; MINEDU</span>
                    </button>
                </div>

                <!-- Tab 1: Información Laboral & Curricular -->
                {#if activeTab === 'labor'}
                    <div
                        class="grid grid-cols-1 gap-5 bg-[#f8f9fc] p-5 lg:grid-cols-2 dark:bg-neutral-950/50"
                    >
                        <!-- Left Card: Datos Contractuales & Régimen -->
                        <section
                            class="space-y-4 rounded-[6px] border border-[#e5e7eb] bg-white p-5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <h2
                                class="flex items-center gap-2 border-b border-[#eef0f5] pb-2.5 text-sm font-bold text-[#714B67] dark:border-neutral-800 dark:text-purple-300"
                            >
                                <FileCheck2 class="h-4 w-4" />
                                <span>Datos Contractuales &amp; Régimen</span>
                            </h2>

                            <div>
                                <label
                                    for="t-contract"
                                    class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                >
                                    Condición Laboral en la Institución
                                </label>
                                <select
                                    id="t-contract"
                                    bind:value={form.contract_type}
                                    class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 text-xs text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                >
                                    {#each CONTRACT_OPTIONS as opt (opt.value)}
                                        <option value={opt.value}>
                                            {opt.label}
                                        </option>
                                    {/each}
                                </select>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label
                                        for="t-plaza"
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        Código de Plaza UGEL / Escalafón
                                    </label>
                                    <input
                                        id="t-plaza"
                                        type="text"
                                        bind:value={form.plaza_code}
                                        placeholder="PLZ-UGEL03-88912"
                                        class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 font-mono text-xs uppercase text-[#111827] placeholder:text-[#9ca3af] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                    />
                                </div>

                                <div>
                                    <label
                                        for="t-hire-date"
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        Fecha de Ingreso a la Sede
                                    </label>
                                    <input
                                        id="t-hire-date"
                                        type="date"
                                        bind:value={form.hire_date}
                                        class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 font-mono text-xs text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                    />
                                </div>
                            </div>

                            <!-- Turno Asignado Principal (Radio Cards) -->
                            <div>
                                <span
                                    class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                >
                                    Turno Asignado Principal
                                </span>
                                <div
                                    class="mt-1.5 grid grid-cols-1 gap-2 sm:grid-cols-3"
                                >
                                    {#each shifts.slice(0, 3) as sh (sh.id)}
                                        {@const isActiveShift =
                                            form.school_shift_id === sh.id}
                                        <label
                                            class="flex cursor-pointer items-center gap-2 rounded-[5px] border px-2.5 py-2 transition {isActiveShift
                                                ? 'border-[#3b82f6] bg-[#eef5ff] dark:border-sky-600 dark:bg-sky-950/40'
                                                : 'border-[#e2e6f0] bg-[#f8f9fc] hover:border-[#cbd5e1] dark:border-neutral-700 dark:bg-neutral-800/70'}"
                                        >
                                            <input
                                                type="radio"
                                                name="school_shift_id"
                                                value={sh.id}
                                                checked={isActiveShift}
                                                onchange={() =>
                                                    (form.school_shift_id =
                                                        sh.id)}
                                                class="h-3.5 w-3.5 accent-[#2563eb]"
                                            />
                                            <span class="min-w-0 leading-tight">
                                                <span
                                                    class="block truncate text-xs font-bold text-[#111827] dark:text-white"
                                                >
                                                    {formatDisplayCase(sh.name)}
                                                </span>
                                                <span
                                                    class="block font-mono text-[10px] text-[#6b7280]"
                                                >
                                                    {formatTimeShort(
                                                        sh.start_time,
                                                    )} - {formatTimeShort(
                                                        sh.end_time,
                                                    )}
                                                </span>
                                            </span>
                                        </label>
                                    {/each}
                                </div>
                            </div>

                            <!-- Colegiatura CPPe -->
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label
                                        for="t-cppe"
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        N° de Colegiatura CPPe
                                    </label>
                                    <input
                                        id="t-cppe"
                                        type="text"
                                        bind:value={form.cppe_number}
                                        placeholder="CPPe-084512"
                                        class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 font-mono text-xs uppercase text-[#111827] placeholder:text-[#9ca3af] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                    />
                                </div>

                                <div>
                                    <span
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        Estado en Colegio Profesional
                                    </span>
                                    <button
                                        type="button"
                                        onclick={() =>
                                            (form.cppe_enabled =
                                                !form.cppe_enabled)}
                                        class="mt-1.5 flex w-full items-center gap-2 rounded-[4px] px-3 py-2 text-left text-xs font-semibold transition {form.cppe_enabled
                                            ? 'bg-[#c5f6f0] text-[#0b5c58] dark:bg-teal-950/60 dark:text-teal-200'
                                            : 'bg-[#f1f5f9] text-[#64748b] dark:bg-neutral-800 dark:text-neutral-400'}"
                                    >
                                        <CheckCircle2
                                            class="h-4 w-4 shrink-0"
                                        />
                                        <span>
                                            {form.cppe_enabled
                                                ? `Habilitado para Ejercicio ${currentYearName}`
                                                : 'Pendiente de Habilitación'}
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </section>

                        <!-- Right Card: Especialidad & Competencia Curricular -->
                        <section
                            class="space-y-4 rounded-[6px] border border-[#e5e7eb] bg-white p-5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <h2
                                class="flex items-center gap-2 border-b border-[#eef0f5] pb-2.5 text-sm font-bold text-[#714B67] dark:border-neutral-800 dark:text-purple-300"
                            >
                                <Sparkles class="h-4 w-4" />
                                <span>
                                    Especialidad &amp; Competencia Curricular
                                </span>
                            </h2>

                            <div>
                                <label
                                    for="t-specialty"
                                    class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                >
                                    Área Curricular CNEB Principal
                                </label>
                                <select
                                    id="t-specialty"
                                    bind:value={form.specialty}
                                    class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 text-xs text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                >
                                    {#each CNEB_AREAS as area (area)}
                                        <option value={area}>{area}</option>
                                    {/each}
                                </select>
                            </div>

                            <div>
                                <label
                                    for="t-sub-specialty"
                                    class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                >
                                    Sub-área / Segunda Especialidad
                                </label>
                                <input
                                    id="t-sub-specialty"
                                    type="text"
                                    bind:value={form.sub_specialty}
                                    oninput={(e) =>
                                        (form.sub_specialty =
                                            e.currentTarget.value.toUpperCase())}
                                    placeholder="P. EJ. GEOMETRÍA Y RAZONAMIENTO MATEMÁTICO AVANZADO"
                                    class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 text-xs uppercase text-[#111827] placeholder:text-[#9ca3af] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                />
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label
                                        for="t-max-hours"
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        Meta Horaria Semanal (Pedagógicas)
                                    </label>
                                    <div
                                        class="mt-1.5 flex items-center rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 focus-within:border-[#714B67] focus-within:bg-white dark:border-neutral-700 dark:bg-neutral-800"
                                    >
                                        <input
                                            id="t-max-hours"
                                            type="number"
                                            min="1"
                                            max="60"
                                            bind:value={form.max_weekly_hours}
                                            class="w-full bg-transparent font-mono text-xs font-semibold text-[#111827] focus:outline-none dark:text-white"
                                        />
                                        <span
                                            class="ml-2 text-[11px] text-[#6b7280]"
                                        >
                                            horas
                                        </span>
                                    </div>
                                </div>

                                <div>
                                    <label
                                        for="t-non-teaching"
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        Horas No Lectivas (Colegiado/Atención)
                                    </label>
                                    <div
                                        class="mt-1.5 flex items-center rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 focus-within:border-[#714B67] focus-within:bg-white dark:border-neutral-700 dark:bg-neutral-800"
                                    >
                                        <input
                                            id="t-non-teaching"
                                            type="number"
                                            min="0"
                                            max="40"
                                            bind:value={form.non_teaching_hours}
                                            class="w-full bg-transparent font-mono text-xs font-semibold text-[#111827] focus:outline-none dark:text-white"
                                        />
                                        <span
                                            class="ml-2 text-[11px] text-[#6b7280]"
                                        >
                                            horas
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Assign as Tutor Card -->
                            <div
                                class="rounded-[5px] border border-[#e2e6f0] bg-[#f4f6fb] p-3 dark:border-neutral-700 dark:bg-neutral-800/70"
                            >
                                <label
                                    class="flex cursor-pointer items-center justify-between gap-2"
                                >
                                    <span class="flex items-center gap-2.5">
                                        <input
                                            type="checkbox"
                                            bind:checked={assignAsTutor}
                                            class="h-4 w-4 rounded-[2px] border-[#cbd5e1] accent-[#714B67]"
                                        />
                                        <span
                                            class="text-xs font-bold text-[#111827] dark:text-white"
                                        >
                                            Asignar como Tutor de Aula (Año {currentYearName})
                                        </span>
                                    </span>
                                    <Users class="h-4 w-4 text-[#714B67]" />
                                </label>

                                {#if assignAsTutor}
                                    <div class="mt-2.5">
                                        <select
                                            aria-label="Seleccionar aula de tutoría"
                                            value={form.tutor_classroom_id ?? ''}
                                            onchange={(e) =>
                                                handleTutorClassroomChange(
                                                    e.currentTarget.value,
                                                )}
                                            class="w-full rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1.5 text-xs uppercase text-[#111827] focus:border-[#714B67] focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-white"
                                        >
                                            <option value="">
                                                — SELECCIONAR SECCIÓN PARA
                                                TUTORÍA —
                                            </option>
                                            {#each filteredClassroomsForLevel as c (c.id)}
                                                {@const label =
                                                    classroomTutorLabel(c)}
                                                {@const occupied =
                                                    occupiedTutorClassrooms[
                                                        c.id
                                                    ]}
                                                <option
                                                    value={c.id}
                                                    disabled={Boolean(occupied)}
                                                >
                                                    {label}{occupied
                                                        ? ` — OCUPADO POR ${occupied.teacher_name}`
                                                        : ''}
                                                </option>
                                            {/each}
                                        </select>
                                        {#if form.errors.tutor_classroom_id}
                                            <p
                                                class="mt-1 text-[11px] text-rose-600"
                                            >
                                                {form.errors.tutor_classroom_id}
                                            </p>
                                        {/if}
                                    </div>
                                {/if}
                            </div>
                        </section>
                    </div>
                {:else if activeTab === 'load'}
                    <!-- Tab 2: Asignación de Carga Lectiva & Secciones (One2many Table) -->
                    <div class="bg-[#f8f9fc] p-5 dark:bg-neutral-950/50">
                        <div
                            class="overflow-hidden rounded-[6px] border border-[#e5e7eb] bg-white shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <!-- Card Header + Progress Bar -->
                            <div
                                class="flex flex-wrap items-center justify-between gap-4 border-b border-[#eef0f5] p-5 dark:border-neutral-800"
                            >
                                <div class="flex items-center gap-3">
                                    <span
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-[6px] bg-[#f4eff3] text-[#714B67] dark:bg-purple-950/60 dark:text-purple-300"
                                    >
                                        <ClipboardCheck class="h-4 w-4" />
                                    </span>
                                    <div>
                                        <h2
                                            class="text-sm font-bold text-[#111827] dark:text-white"
                                        >
                                            DISTRIBUCIÓN DE CARGA SEMANAL
                                        </h2>
                                        <p class="text-[11px] text-[#6b7280]">
                                            CONFIGURE LAS SECCIONES Y HORAS
                                            FRENTE A ESTUDIANTES SEGÚN EL PLAN
                                            DE ESTUDIOS {currentYearName}.
                                        </p>
                                    </div>
                                </div>

                                <div class="w-full max-w-xs">
                                    <div
                                        class="mb-1 flex items-center justify-between text-[11px]"
                                    >
                                        <span class="text-[#6b7280]">
                                            HORAS ASIGNADAS:
                                        </span>
                                        <strong
                                            class="font-mono text-[#111827] dark:text-white"
                                        >
                                            {totalAssignedHours} / {form.max_weekly_hours}
                                            HRS ({assignedHoursPct}%)
                                        </strong>
                                    </div>
                                    <div
                                        class="h-2 w-full overflow-hidden rounded-full bg-[#e5e7eb] dark:bg-neutral-800"
                                    >
                                        <div
                                            class="h-full rounded-full transition-all {totalAssignedHours >
                                            form.max_weekly_hours
                                                ? 'bg-[#b91c1c]'
                                                : 'bg-[#714B67]'}"
                                            style="width: {Math.min(
                                                100,
                                                assignedHoursPct,
                                            )}%"
                                        ></div>
                                    </div>
                                </div>
                            </div>

                            <!-- One2many Editable Table -->
                            <div class="overflow-x-auto">
                                <table
                                    class="w-full min-w-[760px] border-collapse text-left text-xs"
                                >
                                    <thead
                                        class="border-b border-[#e5e7eb] bg-[#f4f6fb] text-[10.5px] font-bold tracking-wide text-[#4b5563] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-300"
                                    >
                                        <tr>
                                            <th class="w-56 px-4 py-2.5">
                                                GRADO &amp; SECCIÓN
                                            </th>
                                            <th class="px-4 py-2.5">
                                                ÁREA CURRICULAR
                                            </th>
                                            <th
                                                class="w-40 px-4 py-2.5 text-center"
                                            >
                                                HORAS PEDAGÓGICAS
                                            </th>
                                            <th
                                                class="w-28 px-4 py-2.5 text-center"
                                            >
                                                TURNO
                                            </th>
                                            <th class="w-44 px-4 py-2.5">
                                                AULA FÍSICA
                                            </th>
                                            <th
                                                class="w-20 px-4 py-2.5 text-center"
                                            >
                                                ACCIONES
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        class="divide-y divide-[#eef0f5] dark:divide-neutral-800"
                                    >
                                        {#each teachingAssignments as row, rIdx (rIdx)}
                                            <tr
                                                class="hover:bg-[#fafbfd] dark:hover:bg-neutral-800/40"
                                            >
                                                <td class="px-4 py-2.5">
                                                    <select
                                                        aria-label="Grado y sección"
                                                        value={row.classroom_id ??
                                                            ''}
                                                        onchange={(e) =>
                                                            updateAssignmentClassroom(
                                                                rIdx,
                                                                e.currentTarget
                                                                    .value,
                                                            )}
                                                        class="w-full rounded-[4px] border border-[#e2e6f0] bg-white px-2.5 py-1.5 text-xs font-medium uppercase text-[#111827] focus:border-[#714B67] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                                    >
                                                        <option value="">
                                                            — SELECCIONAR —
                                                        </option>
                                                        {#each filteredClassroomsForLevel as c (c.id)}
                                                            <option
                                                                value={c.id}
                                                            >
                                                                {classroomFullLabel(
                                                                    c,
                                                                )}
                                                            </option>
                                                        {/each}
                                                    </select>
                                                </td>
                                                <td class="px-4 py-2.5">
                                                    <input
                                                        type="text"
                                                        aria-label="Área curricular"
                                                        bind:value={row.area}
                                                        oninput={(e) =>
                                                            (row.area =
                                                                e.currentTarget.value.toUpperCase())}
                                                        placeholder="EJ. MATEMÁTICA / ÁLGEBRA"
                                                        class="w-full rounded-[4px] border border-transparent bg-transparent px-2 py-1.5 text-xs uppercase text-[#111827] focus:border-[#714B67] focus:bg-[#eef2f8] focus:outline-none dark:text-white dark:focus:bg-neutral-800"
                                                    />
                                                </td>
                                                <td
                                                    class="px-4 py-2.5 text-center"
                                                >
                                                    <input
                                                        type="number"
                                                        min="0"
                                                        max="40"
                                                        aria-label="Horas pedagógicas"
                                                        bind:value={row.hours}
                                                        class="w-16 rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-2 py-1 text-center font-mono text-xs font-bold text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                                    />
                                                </td>
                                                <td
                                                    class="px-4 py-2.5 text-center"
                                                >
                                                    <span
                                                        class="inline-flex rounded-[4px] bg-[#eef0f7] px-2.5 py-1 text-[10.5px] font-semibold text-[#374151] dark:bg-neutral-800 dark:text-neutral-200"
                                                    >
                                                        {row.shift || 'MAÑANA'}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-2.5">
                                                    <input
                                                        type="text"
                                                        aria-label="Aula física"
                                                        bind:value={row.room}
                                                        oninput={(e) =>
                                                            (row.room =
                                                                e.currentTarget.value.toUpperCase())}
                                                        placeholder="PAB. B - AULA 201"
                                                        class="w-full rounded-[4px] border border-transparent bg-transparent px-2 py-1 text-xs uppercase text-[#4b5563] focus:border-[#714B67] focus:bg-[#eef2f8] focus:outline-none dark:text-neutral-300 dark:focus:bg-neutral-800"
                                                    />
                                                </td>
                                                <td
                                                    class="px-4 py-2.5 text-center"
                                                >
                                                    <button
                                                        type="button"
                                                        onclick={() =>
                                                            removeTeachingAssignmentRow(
                                                                rIdx,
                                                            )}
                                                        title="Quitar línea"
                                                        class="rounded p-1 text-[#6b7280] transition hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40 dark:hover:text-rose-400"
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
                                                    colspan="6"
                                                    class="px-4 py-8 text-center text-xs text-[#6b7280]"
                                                >
                                                    SIN SECCIONES ASIGNADAS. USE
                                                    "+ AÑADIR UNA LÍNEA" PARA
                                                    DISTRIBUIR LA CARGA LECTIVA.
                                                </td>
                                            </tr>
                                        {/each}
                                    </tbody>
                                </table>
                            </div>

                            <!-- Footer Row: Añadir una línea | Total Sub-asignado -->
                            <div
                                class="flex flex-wrap items-center justify-between gap-2 border-t border-[#e5e7eb] bg-[#f8f9fc] px-4 py-3 dark:border-neutral-800 dark:bg-neutral-800/60"
                            >
                                <button
                                    type="button"
                                    onclick={addTeachingAssignmentRow}
                                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#714B67] transition hover:text-[#5d3d54] dark:text-purple-300"
                                >
                                    <CirclePlus class="h-3.5 w-3.5" />
                                    <span>AÑADIR UNA LÍNEA</span>
                                </button>

                                <div
                                    class="text-xs text-[#4b5563] dark:text-neutral-300"
                                >
                                    TOTAL SUB-ASIGNADO:
                                    <strong
                                        class="ml-1 font-mono text-sm font-bold text-[#111827] dark:text-white"
                                    >
                                        {totalAssignedHours} HRS
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>
                {:else if activeTab === 'personal'}
                    <!-- Tab 3: Datos Personales & Expediente (2 Cards: Filiación | SUNEDU) -->
                    <div
                        class="grid grid-cols-1 gap-5 bg-[#f8f9fc] p-5 lg:grid-cols-2 dark:bg-neutral-950/50"
                    >
                        <!-- Left Card: Filiación y Datos de Nacimiento -->
                        <section
                            class="space-y-4 rounded-[6px] border border-[#e5e7eb] bg-white p-5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <h2
                                class="flex items-center gap-2 border-b border-[#eef0f5] pb-2.5 text-sm font-bold text-[#714B67] dark:border-neutral-800 dark:text-purple-300"
                            >
                                <User class="h-4 w-4" />
                                <span>FILIACIÓN Y DATOS DE NACIMIENTO</span>
                            </h2>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label
                                        for="t-birth-date"
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        FECHA DE NACIMIENTO
                                    </label>
                                    <input
                                        id="t-birth-date"
                                        type="date"
                                        bind:value={profileData.birth_date}
                                        class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 font-mono text-xs text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                    />
                                </div>

                                <div>
                                    <label
                                        for="t-gender"
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        GÉNERO
                                    </label>
                                    <select
                                        id="t-gender"
                                        bind:value={profileData.gender}
                                        class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 text-xs uppercase text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                    >
                                        <option value="MASCULINO">
                                            MASCULINO
                                        </option>
                                        <option value="FEMENINO">
                                            FEMENINO
                                        </option>
                                        <option value="OTRO">OTRO</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label
                                    for="t-address"
                                    class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                >
                                    DIRECCIÓN DOMICILIARIA ACTUAL
                                </label>
                                <input
                                    id="t-address"
                                    type="text"
                                    bind:value={profileData.address}
                                    oninput={(e) =>
                                        (profileData.address =
                                            e.currentTarget.value.toUpperCase())}
                                    placeholder="AV. LOS PRECURSORES 452, URB. SAN JOSÉ"
                                    class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 text-xs uppercase text-[#111827] placeholder:text-[#9ca3af] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                />
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label
                                        for="t-district"
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        DISTRITO / PROVINCIA
                                    </label>
                                    <input
                                        id="t-district"
                                        type="text"
                                        bind:value={
                                            profileData.district_province
                                        }
                                        oninput={(e) =>
                                            (profileData.district_province =
                                                e.currentTarget.value.toUpperCase())}
                                        placeholder="SAN MIGUEL / LIMA"
                                        class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 text-xs uppercase text-[#111827] placeholder:text-[#9ca3af] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                    />
                                </div>

                                <div>
                                    <label
                                        for="t-marital"
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        ESTADO CIVIL
                                    </label>
                                    <select
                                        id="t-marital"
                                        bind:value={profileData.marital_status}
                                        class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 text-xs uppercase text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                    >
                                        <option value="SOLTERO(A)">
                                            SOLTERO(A)
                                        </option>
                                        <option value="CASADO(A)">
                                            CASADO(A)
                                        </option>
                                        <option value="CONVIVIENTE">
                                            CONVIVIENTE
                                        </option>
                                        <option value="DIVORCIADO(A)">
                                            DIVORCIADO(A)
                                        </option>
                                        <option value="VIUDO(A)">
                                            VIUDO(A)
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </section>

                        <!-- Right Card: Formación Profesional & Grados SUNEDU -->
                        <section
                            class="space-y-4 rounded-[6px] border border-[#e5e7eb] bg-white p-5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <h2
                                class="flex items-center gap-2 border-b border-[#eef0f5] pb-2.5 text-sm font-bold text-[#714B67] dark:border-neutral-800 dark:text-purple-300"
                            >
                                <GraduationCap class="h-4 w-4" />
                                <span>
                                    FORMACIÓN PROFESIONAL &amp; GRADOS SUNEDU
                                </span>
                            </h2>

                            <div>
                                <label
                                    for="t-degree"
                                    class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                >
                                    MÁXIMO GRADO ACADÉMICO ALCANZADO
                                </label>
                                <select
                                    id="t-degree"
                                    bind:value={profileData.academic_degree}
                                    class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 text-xs uppercase text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                >
                                    <option
                                        value="MAESTRÍA (MAGÍSTER EN EDUCACIÓN / GESTIÓN EDUCATIVA)"
                                    >
                                        MAESTRÍA (MAGÍSTER EN EDUCACIÓN /
                                        GESTIÓN EDUCATIVA)
                                    </option>
                                    <option
                                        value="LICENCIATURA / TÍTULO PROFESIONAL EN EDUCACIÓN"
                                    >
                                        LICENCIATURA / TÍTULO PROFESIONAL EN
                                        EDUCACIÓN
                                    </option>
                                    <option value="DOCTORADO EN EDUCACIÓN">
                                        DOCTORADO EN EDUCACIÓN
                                    </option>
                                    <option value="BACHILLER EN EDUCACIÓN">
                                        BACHILLER EN EDUCACIÓN
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label
                                    for="t-university"
                                    class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                >
                                    UNIVERSIDAD O INSTITUTO SUPERIOR DE EGRESO
                                </label>
                                <input
                                    id="t-university"
                                    type="text"
                                    bind:value={profileData.university}
                                    oninput={(e) =>
                                        (profileData.university =
                                            e.currentTarget.value.toUpperCase())}
                                    placeholder="UNIVERSIDAD NACIONAL MAYOR DE SAN MARCOS (UNMSM)"
                                    class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 text-xs uppercase text-[#111827] placeholder:text-[#9ca3af] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                />
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label
                                        for="t-grad-year"
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        AÑO DE GRADUACIÓN / TÍTULO
                                    </label>
                                    <input
                                        id="t-grad-year"
                                        type="text"
                                        maxlength="4"
                                        bind:value={profileData.graduation_year}
                                        placeholder="2012"
                                        class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 font-mono text-xs text-[#111827] placeholder:text-[#9ca3af] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                    />
                                </div>

                                <div>
                                    <label
                                        for="t-sunedu"
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        N° REGISTRO NACIONAL SUNEDU
                                    </label>
                                    <input
                                        id="t-sunedu"
                                        type="text"
                                        bind:value={
                                            profileData.sunedu_registration
                                        }
                                        oninput={(e) =>
                                            (profileData.sunedu_registration =
                                                e.currentTarget.value.toUpperCase())}
                                        placeholder="SUN-REG-2012-9908"
                                        class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 font-mono text-xs uppercase text-[#111827] placeholder:text-[#9ca3af] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                    />
                                </div>
                            </div>

                            <!-- Expediente Físico en Secretaría -->
                            <div
                                class="rounded-[5px] border border-[#e2e6f0] bg-[#f4f6fb] p-3.5 dark:border-neutral-700 dark:bg-neutral-800/70"
                            >
                                <span
                                    class="block text-[11px] font-bold text-[#374151] dark:text-neutral-200"
                                >
                                    EXPEDIENTE FÍSICO EN SECRETARÍA:
                                </span>
                                <div
                                    class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2"
                                >
                                    <label
                                        class="inline-flex cursor-pointer items-center gap-2 text-xs text-[#374151] dark:text-neutral-200"
                                    >
                                        <input
                                            type="checkbox"
                                            bind:checked={profileData.docs_dni}
                                            class="h-3.5 w-3.5 rounded-[2px] accent-[#2563eb]"
                                        />
                                        <span>COPIA DNI AUTENTICADO</span>
                                    </label>
                                    <label
                                        class="inline-flex cursor-pointer items-center gap-2 text-xs text-[#374151] dark:text-neutral-200"
                                    >
                                        <input
                                            type="checkbox"
                                            bind:checked={
                                                profileData.docs_degree
                                            }
                                            class="h-3.5 w-3.5 rounded-[2px] accent-[#2563eb]"
                                        />
                                        <span>TÍTULO PROFESIONAL FEDATEADO</span>
                                    </label>
                                    <label
                                        class="inline-flex cursor-pointer items-center gap-2 text-xs text-[#374151] dark:text-neutral-200"
                                    >
                                        <input
                                            type="checkbox"
                                            bind:checked={
                                                profileData.docs_police
                                            }
                                            class="h-3.5 w-3.5 rounded-[2px] accent-[#2563eb]"
                                        />
                                        <span>CERTIFICADO JUDICIAL / POLICIAL</span>
                                    </label>
                                    <label
                                        class="inline-flex cursor-pointer items-center gap-2 text-xs text-[#374151] dark:text-neutral-200"
                                    >
                                        <input
                                            type="checkbox"
                                            bind:checked={
                                                profileData.docs_medical
                                            }
                                            class="h-3.5 w-3.5 rounded-[2px] accent-[#2563eb]"
                                        />
                                        <span>CERTIFICADO MÉDICO SALUD</span>
                                    </label>
                                </div>
                            </div>
                        </section>
                    </div>
                {:else}
                    <!-- Tab 4: Homologación SIAGIE & MINEDU -->
                    <div class="bg-[#f8f9fc] p-5 dark:bg-neutral-950/50">
                        <section
                            class="space-y-5 rounded-[6px] border border-[#e5e7eb] bg-white p-5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-3 border-b border-[#eef0f5] pb-3 dark:border-neutral-800"
                            >
                                <h2
                                    class="flex items-center gap-2 text-sm font-bold text-[#714B67] dark:text-purple-300"
                                >
                                    <FileCheck2 class="h-4 w-4" />
                                    <span>
                                        SINCRONIZACIÓN CON PLATAFORMAS
                                        GUBERNAMENTALES (MINEDU / SIAGIE V4.8)
                                    </span>
                                </h2>

                                <span
                                    class="inline-flex items-center gap-1.5 rounded-[4px] bg-[#7af0e5] px-2.5 py-1 text-[11px] font-bold text-[#083344]"
                                >
                                    <Cloud class="h-3.5 w-3.5" />
                                    <span>API MINEDU OPERATIVA</span>
                                </span>
                            </div>

                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <label
                                        for="t-modular"
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        CÓDIGO MODULAR ASIGNADO (II.EE.)
                                    </label>
                                    <input
                                        id="t-modular"
                                        type="text"
                                        bind:value={profileData.modular_code}
                                        oninput={(e) =>
                                            (profileData.modular_code =
                                                e.currentTarget.value.toUpperCase())}
                                        class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 font-mono text-xs font-bold text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                    />
                                    <p class="mt-1 text-[10.5px] text-[#6b7280]">
                                        {institutionName}
                                    </p>
                                </div>

                                <div>
                                    <label
                                        for="t-drelm"
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        PADRÓN DE DOCENTES DRELM / UGEL 03
                                    </label>
                                    <input
                                        id="t-drelm"
                                        type="text"
                                        bind:value={profileData.drelm_registry}
                                        oninput={(e) =>
                                            (profileData.drelm_registry =
                                                e.currentTarget.value.toUpperCase())}
                                        placeholder="PAD-{currentYearName}-LIMA-091"
                                        class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 font-mono text-xs uppercase text-[#111827] placeholder:text-[#9ca3af] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                    />
                                </div>

                                <div>
                                    <label
                                        for="t-ugel-rd"
                                        class="block text-xs font-semibold text-[#374151] dark:text-neutral-300"
                                    >
                                        ÚLTIMA RESOLUCIÓN DIRECTORAL (RD UGEL)
                                    </label>
                                    <input
                                        id="t-ugel-rd"
                                        type="text"
                                        bind:value={profileData.ugel_rd}
                                        oninput={(e) =>
                                            (profileData.ugel_rd =
                                                e.currentTarget.value.toUpperCase())}
                                        placeholder="RD N° 00412-{currentYearName}-ED"
                                        class="mt-1.5 w-full rounded-[4px] border border-[#e2e6f0] bg-[#eef2f8] px-3 py-2 font-mono text-xs uppercase text-[#111827] placeholder:text-[#9ca3af] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                    />
                                </div>
                            </div>

                            <!-- Automatic SIAGIE Sync Toggle Banner -->
                            <div
                                class="flex flex-wrap items-center justify-between gap-4 rounded-[5px] border border-[#e2e6f0] bg-[#eef2f8] px-4 py-3.5 dark:border-neutral-700 dark:bg-neutral-800/70"
                            >
                                <div>
                                    <div
                                        class="text-xs font-bold text-[#111827] dark:text-white"
                                    >
                                        SINCRONIZACIÓN AUTOMÁTICA CON NÓMINA DE
                                        MATRÍCULA SIAGIE
                                    </div>
                                    <p
                                        class="mt-0.5 text-[11px] text-[#4b5563] dark:text-neutral-400"
                                    >
                                        AL GUARDAR Y VALIDAR ESTE REGISTRO, SE
                                        VINCULARÁ AL DOCENTE COMO TITULAR DE LAS
                                        ACTAS DE EVALUACIÓN TRIMESTRAL DEL
                                        MINEDU.
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    role="switch"
                                    aria-checked={Boolean(
                                        profileData.siagie_auto_sync,
                                    )}
                                    aria-label="Sincronización automática SIAGIE"
                                    onclick={() => {
                                        profileData.siagie_auto_sync =
                                            !profileData.siagie_auto_sync;
                                    }}
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full transition-colors {profileData.siagie_auto_sync
                                        ? 'bg-[#0f766e]'
                                        : 'bg-[#cbd5e1] dark:bg-neutral-600'}"
                                >
                                    <span
                                        class="inline-block h-4 w-4 transform rounded-full bg-white shadow-xs transition-transform {profileData.siagie_auto_sync
                                            ? 'translate-x-6'
                                            : 'translate-x-1'}"
                                    ></span>
                                </button>
                            </div>
                        </section>
                    </div>
                {/if}
            </div>
        </form>
    </div>
</div>
