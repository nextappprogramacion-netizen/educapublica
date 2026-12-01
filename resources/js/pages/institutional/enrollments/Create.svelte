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
    import { Link, router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import Building2 from '@lucide/svelte/icons/building-2';
    import Calendar from '@lucide/svelte/icons/calendar';
    import Camera from '@lucide/svelte/icons/camera';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import CreditCard from '@lucide/svelte/icons/credit-card';
    import Download from '@lucide/svelte/icons/download';
    import FileCheck2 from '@lucide/svelte/icons/file-check-2';
    import FileText from '@lucide/svelte/icons/file-text';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import HeartPulse from '@lucide/svelte/icons/heart-pulse';
    import Lock from '@lucide/svelte/icons/lock';
    import Paperclip from '@lucide/svelte/icons/paperclip';
    import Printer from '@lucide/svelte/icons/printer';
    import Receipt from '@lucide/svelte/icons/receipt';
    import RotateCcw from '@lucide/svelte/icons/rotate-ccw';
    import Save from '@lucide/svelte/icons/save';
    import Settings from '@lucide/svelte/icons/settings';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import Sun from '@lucide/svelte/icons/sun';
    import Upload from '@lucide/svelte/icons/upload';
    import User from '@lucide/svelte/icons/user';
    import Users from '@lucide/svelte/icons/users';
    import Zap from '@lucide/svelte/icons/zap';
    import AppHead from '@/components/AppHead.svelte';
    import type { EducationalLevel, SchoolYear } from '@/types/institutional';

    interface ClassroomOption {
        id: number;
        educational_level_id: number;
        school_shift_id?: number | null;
        grade: string;
        section: string;
        code?: string | null;
        capacity: number;
        enrolled_count: number;
        free_vacancies: number;
        educational_level?: { id: number; name: string; code: string } | null;
        shift?: {
            id: number;
            name: string;
            code: string;
            start_time?: string;
            end_time?: string;
        } | null;
    }

    interface ExistingStudentOption {
        id: number;
        code: string;
        document_type?: string | null;
        document_number?: string | null;
        first_name: string;
        last_name: string;
        birth_date?: string | null;
        gender?: string | null;
        address?: string | null;
        phone?: string | null;
        email?: string | null;
        guardian_name?: string | null;
        guardian_relationship?: string | null;
        guardian_phone?: string | null;
        guardian_document_number?: string | null;
        guardian_email?: string | null;
    }

    let {
        levels = [],
        classrooms = [],
        enrollmentsByYearClassroom = {},
        schoolYears = [],
        selectedYearId = null,
        existingStudents = [],
        institutionName = 'Institución Educativa',
        suggestedSolicitudeCode = 'SOL-MAT-2026-00001',
    }: {
        levels?: EducationalLevel[];
        classrooms?: ClassroomOption[];
        enrollmentsByYearClassroom?: Record<string, number>;
        schoolYears?: SchoolYear[];
        selectedYearId?: number | null;
        existingStudents?: ExistingStudentOption[];
        institutionName?: string;
        suggestedSolicitudeCode?: string;
    } = $props();

    type StageKey = 'DRAFT' | 'DOCS' | 'VALIDATED' | 'OFFICIAL' | 'CANCELLED';
    type TabId = 'parents' | 'docs' | 'health' | 'economics';
    type ApplicantType = 'NEW' | 'CONTINUITY' | 'REENTRY';

    const stages: Array<{ key: StageKey; label: string }> = [
        { key: 'DRAFT', label: 'Borrador' },
        { key: 'DOCS', label: 'Doc. Completa' },
        { key: 'VALIDATED', label: 'Validado Vacante' },
        { key: 'OFFICIAL', label: 'Matriculado Oficial' },
        { key: 'CANCELLED', label: 'Cancelado' },
    ];

    let activeStage = $state<StageKey>('DRAFT');
    let activeTab = $state<TabId>('parents');
    let applicantType = $state<ApplicantType>('NEW');
    let showActionMenu = $state(false);
    let isSubmitting = $state(false);
    let errors = $state<Record<string, string>>({});
    let validationNotice = $state<{
        tone: 'success' | 'warning';
        message: string;
    } | null>(null);

    // Existing student selection (for Continuidad / Reingreso)
    let selectedExistingStudentId = $state<string>('');

    // Student fields (persisted)
    let firstName = $state('');
    let lastName = $state('');
    let documentType = $state('DNI');
    let documentNumber = $state('');
    let reniecVerified = $state(false);
    let birthDate = $state('');
    let gender = $state('FEMALE');
    let nativeLanguage = $state('Castellano');
    let originModularCode = $state('');
    let originSchoolName = $state('');

    // Academic destination (persisted)
    let schoolYearId = $state(
        selectedYearId
            ? String(selectedYearId)
            : schoolYears[0]
              ? String(schoolYears[0].id)
              : '',
    );
    let selectedLevelId = $state(levels[0] ? String(levels[0].id) : '');
    let selectedGrade = $state('');
    let selectedClassroomId = $state('');
    let enrolledAt = $state(new Date().toISOString().slice(0, 10));

    // Tab 1: Parents & Guardians (primary syncs to guardian_* & address)
    let guardianRelationship = $state('MADRE');
    let guardianDocNumber = $state('');
    let guardianName = $state('');
    let guardianPhone = $state('');
    let guardianEmail = $state('');
    let guardianOccupation = $state('');
    let livesWithStudent = $state<'YES' | 'NO'>('YES');
    let address = $state('');

    let secondRelationship = $state('PADRE');
    let secondDocNumber = $state('');
    let secondName = $state('');
    let secondPhone = $state('');
    let secondWorkplace = $state('');

    // Tab 2: Requirements MINEDU
    let photoFile = $state<File | null>(null);
    let photoFileInput = $state<HTMLInputElement | null>(null);
    let docsChecklist = $state([
        {
            key: 'dni',
            label: '1. Copia simple del DNI del estudiante y de ambos padres',
            priority: 'Obligatorio',
            priorityTone: 'rose',
            fileName: '',
            uploaded: false,
        },
        {
            key: 'fum',
            label: '2. Ficha Única de Matrícula (FUM) SIAGIE del colegio de origen',
            priority: 'Obligatorio Traslados',
            priorityTone: 'rose',
            fileName: '',
            uploaded: false,
        },
        {
            key: 'cert',
            label: '3. Certificado oficial de estudios de años previos / Libreta',
            priority: 'Obligatorio',
            priorityTone: 'rose',
            fileName: '',
            uploaded: false,
        },
        {
            key: 'vaccine',
            label: '4. Copia de Cartilla de Vacunación completa (MINSA)',
            priority: 'Regular',
            priorityTone: 'slate',
            fileName: '',
            uploaded: false,
        },
        {
            key: 'nodebt',
            label: '5. Constancia de no adeudo económico del colegio anterior',
            priority: 'Informativo',
            priorityTone: 'slate',
            fileName: '',
            uploaded: false,
        },
    ]);

    // Tab 3: Health, NEE & Emergencies
    let bloodGroup = $state('O Positivo (O+)');
    let healthInsurance = $state('EsSalud');
    let emergencyPhone = $state('');
    let medicalAllergies = $state('');
    let hasConadis = $state<'YES' | 'NO'>('NO');

    // Tab 4: Economics & Signature
    let invoiceType = $state('Boleta Electrónica de Venta');
    let contractSigned = $state(true);

    function formatDisplayCase(value?: string | null): string {
        if (!value) return '';
        return value
            .toLowerCase()
            .replace(/(^|\s)\S/g, (char) => char.toUpperCase());
    }

    const selectedYearObj = $derived(
        schoolYears.find((y) => String(y.id) === schoolYearId) ??
            schoolYears[0] ??
            null,
    );
    const yearName = $derived(
        selectedYearObj?.name ?? String(new Date().getFullYear()),
    );

    const liveClassrooms = $derived.by(() => {
        return classrooms.map((c) => {
            const key = `${schoolYearId}:${c.id}`;
            const enrolled =
                key in enrollmentsByYearClassroom
                    ? enrollmentsByYearClassroom[key]
                    : c.enrolled_count;
            const free = c.capacity > 0 ? Math.max(0, c.capacity - enrolled) : 0;
            return {
                ...c,
                enrolled_count: enrolled,
                free_vacancies: free,
            };
        });
    });

    const classroomsForLevel = $derived.by(() => {
        if (!selectedLevelId) return liveClassrooms;
        return liveClassrooms.filter(
            (c) => String(c.educational_level_id) === selectedLevelId,
        );
    });

    const availableGrades = $derived.by(() => {
        const set = new Set<string>();
        for (const c of classroomsForLevel) {
            set.add(c.grade);
        }
        return Array.from(set);
    });

    const classroomsForGrade = $derived.by(() => {
        if (!selectedGrade) return classroomsForLevel;
        return classroomsForLevel.filter((c) => c.grade === selectedGrade);
    });

    const selectedClassroom = $derived(
        liveClassrooms.find((c) => String(c.id) === selectedClassroomId) ?? null,
    );

    const isSelectedClassroomFull = $derived(
        selectedClassroom !== null &&
            selectedClassroom.capacity > 0 &&
            selectedClassroom.free_vacancies <= 0,
    );

    const duplicateStudentByDoc = $derived.by(() => {
        if (applicantType !== 'NEW') return null;
        const doc = documentNumber.trim().toUpperCase();
        if (!doc) return null;
        return (
            existingStudents.find(
                (s) => (s.document_number ?? '').trim().toUpperCase() === doc,
            ) ?? null
        );
    });

    $effect(() => {
        if (
            selectedGrade &&
            !availableGrades.includes(selectedGrade)
        ) {
            selectedGrade = availableGrades[0] ?? '';
        } else if (!selectedGrade && availableGrades.length > 0) {
            selectedGrade = availableGrades[0];
        }
    });

    $effect(() => {
        if (
            selectedClassroomId &&
            !classroomsForGrade.some(
                (c) => String(c.id) === selectedClassroomId,
            )
        ) {
            selectedClassroomId = classroomsForGrade[0]
                ? String(classroomsForGrade[0].id)
                : '';
        } else if (!selectedClassroomId && classroomsForGrade.length > 0) {
            selectedClassroomId = String(classroomsForGrade[0].id);
        }
    });

    const ageAtMarch31 = $derived.by(() => {
        if (!birthDate) return null;
        const parts = birthDate.split('-').map(Number);
        if (parts.length !== 3 || parts.some(Number.isNaN)) return null;
        const [y, m, d] = parts;
        const targetYear = Number(yearName) || new Date().getFullYear();
        let years = targetYear - y;
        let months = 3 - m;
        if (d > 31) months--;
        if (months < 0) {
            years--;
            months += 12;
        }
        if (years < 0) return null;
        return {
            label: `${years} años, ${months} meses`,
            apt:
                years <= 5
                    ? 'Apto Ini.'
                    : years <= 11
                      ? 'Apto Prim.'
                      : 'Apto Sec.',
        };
    });

    const uploadedDocsCount = $derived(
        docsChecklist.filter((d) => d.uploaded).length + (photoFile ? 1 : 0),
    );

    function handleSelectExistingStudent() {
        const found = existingStudents.find(
            (s) => String(s.id) === selectedExistingStudentId,
        );
        if (!found) return;
        firstName = found.first_name;
        lastName = found.last_name;
        documentType = found.document_type || 'DNI';
        documentNumber = found.document_number || '';
        birthDate = found.birth_date ? String(found.birth_date).slice(0, 10) : '';
        gender = found.gender || 'FEMALE';
        address = found.address || '';
        guardianName = found.guardian_name || '';
        guardianRelationship = found.guardian_relationship || 'MADRE';
        guardianPhone = found.guardian_phone || '';
        guardianDocNumber = found.guardian_document_number || '';
        guardianEmail = found.guardian_email || '';
        emergencyPhone = found.guardian_phone || found.phone || '';
        reniecVerified = Boolean(found.document_number);
    }

    function isValidDocumentFormat(): boolean {
        const doc = documentNumber.trim().toUpperCase();
        if (!doc) return false;
        if (documentType === 'DNI') return /^\d{8}$/.test(doc);
        if (documentType === 'CE') return /^[A-Z0-9]{9,12}$/.test(doc);
        return /^[A-Z0-9]{6,15}$/.test(doc);
    }

    function loadExistingStudentAsContinuity(student: ExistingStudentOption) {
        applicantType = 'CONTINUITY';
        selectedExistingStudentId = String(student.id);
        handleSelectExistingStudent();
        validationNotice = {
            tone: 'success',
            message: `Datos cargados desde el registro existente de ${student.last_name}, ${student.first_name}.`,
        };
    }

    function verifyDocumentInline() {
        validationNotice = null;
        if (!documentNumber.trim()) {
            reniecVerified = false;
            validationNotice = {
                tone: 'warning',
                message: 'Ingrese el número de documento para verificar.',
            };
            return;
        }
        if (!isValidDocumentFormat()) {
            reniecVerified = false;
            validationNotice = {
                tone: 'warning',
                message:
                    documentType === 'DNI'
                        ? 'El DNI debe contener exactamente 8 dígitos numéricos.'
                        : 'El formato del documento no es válido.',
            };
            return;
        }
        if (duplicateStudentByDoc) {
            reniecVerified = false;
            validationNotice = {
                tone: 'warning',
                message: `El documento ${documentNumber.trim()} ya pertenece a ${duplicateStudentByDoc.last_name}, ${duplicateStudentByDoc.first_name}. Use "Continuidad" para matricularlo.`,
            };
            return;
        }
        reniecVerified = true;
        validationNotice = {
            tone: 'success',
            message: `Documento ${documentType} ${documentNumber.trim()} validado y disponible para matrícula.`,
        };
    }

    function validateVacancyAndReniec() {
        validationNotice = null;
        const issues: string[] = [];

        if (applicantType !== 'NEW' && !selectedExistingStudentId) {
            issues.push('seleccione un estudiante existente');
        }
        if (!firstName.trim() || !lastName.trim()) {
            issues.push('complete nombres y apellidos');
        }
        if (documentNumber.trim()) {
            if (!isValidDocumentFormat()) {
                issues.push(
                    documentType === 'DNI'
                        ? 'el DNI debe tener 8 dígitos'
                        : 'el formato del documento no es válido',
                );
            } else if (duplicateStudentByDoc) {
                issues.push(
                    `el documento ${documentNumber.trim()} ya está registrado`,
                );
            } else {
                reniecVerified = true;
            }
        }
        if (!selectedClassroom) {
            issues.push('seleccione una sección destino');
        } else if (isSelectedClassroomFull) {
            issues.push(
                `la sección "${selectedClassroom.section}" no tiene vacantes disponibles`,
            );
        }

        if (issues.length > 0) {
            validationNotice = {
                tone: 'warning',
                message: `Validación incompleta: ${issues.join('; ')}.`,
            };
            return;
        }

        activeStage = 'VALIDATED';
        validationNotice = {
            tone: 'success',
            message: `Vacante confirmada en ${selectedClassroom?.grade} "${selectedClassroom?.section}" (${selectedClassroom?.free_vacancies} libres). Listo para inscribir y matricular.`,
        };
    }

    function handleDocFileSelected(index: number, e: Event) {
        const input = e.target as HTMLInputElement;
        const file = input.files?.[0];
        if (!file) return;
        docsChecklist[index].uploaded = true;
        docsChecklist[index].fileName = `${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)`;
    }

    function handlePhotoSelected(e: Event) {
        const input = e.target as HTMLInputElement;
        const file = input.files?.[0];
        if (file) {
            photoFile = file;
        }
    }

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        errors = {};
        validationNotice = null;

        if (applicantType !== 'NEW' && !selectedExistingStudentId) {
            errors = {
                student_id:
                    'Debe seleccionar un estudiante existente o cambiar a Nuevo Ingreso.',
            };
            return;
        }
        if (!selectedClassroomId) {
            errors = {
                classroom_id: 'Debe seleccionar una sección / aula destino.',
            };
            return;
        }
        if (isSelectedClassroomFull) {
            errors = {
                classroom_id: `El aula seleccionada (${selectedClassroom?.grade} "${selectedClassroom?.section}") no tiene vacantes disponibles.`,
            };
            return;
        }
        if (applicantType === 'NEW' && duplicateStudentByDoc) {
            errors = {
                document_number: `El documento ${documentNumber.trim()} ya pertenece a ${duplicateStudentByDoc.last_name}, ${duplicateStudentByDoc.first_name}.`,
            };
            return;
        }

        isSubmitting = true;

        const payload = new FormData();
        if (applicantType !== 'NEW' && selectedExistingStudentId) {
            payload.append('student_id', selectedExistingStudentId);
        } else {
            payload.append('first_name', firstName.trim().toUpperCase());
            payload.append('last_name', lastName.trim().toUpperCase());
            payload.append('document_type', documentType);
            if (documentNumber.trim()) {
                payload.append(
                    'document_number',
                    documentNumber.trim().toUpperCase(),
                );
            }
            if (birthDate) payload.append('birth_date', birthDate);
            payload.append('gender', gender);
        }

        if (address.trim()) {
            payload.append('address', address.trim().toUpperCase());
        }
        if (emergencyPhone.trim() || guardianPhone.trim()) {
            payload.append('phone', (emergencyPhone || guardianPhone).trim());
        }
        if (guardianName.trim()) {
            payload.append('guardian_name', guardianName.trim().toUpperCase());
        }
        if (guardianRelationship) {
            payload.append(
                'guardian_relationship',
                guardianRelationship.toUpperCase(),
            );
        }
        if (guardianPhone.trim()) {
            payload.append('guardian_phone', guardianPhone.trim());
        }
        if (guardianDocNumber.trim()) {
            payload.append(
                'guardian_document_number',
                guardianDocNumber.trim().toUpperCase(),
            );
        }
        if (guardianEmail.trim()) {
            payload.append('guardian_email', guardianEmail.trim().toLowerCase());
        }
        if (photoFile) {
            payload.append('photo', photoFile);
        }

        payload.append('classroom_id', selectedClassroomId);
        payload.append('school_year_id', schoolYearId);
        if (enrolledAt) payload.append('enrolled_at', enrolledAt);

        router.post(institutionalRoutes.enrollments.store(), payload, {
            forceFormData: true,
            onError: (errs) => {
                errors = errs;
                isSubmitting = false;
            },
            onFinish: () => {
                isSubmitting = false;
            },
        });
    }
</script>

<AppHead title="Nueva Solicitud de Matrícula" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f4f6f9] dark:bg-neutral-950"
>
    <!-- Top Control Panel + 5-Stage Pipeline -->
    <div
        class="shrink-0 border-b border-[#e2e6ef] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <!-- Breadcrumb Row -->
        <div class="mb-2 flex items-center gap-1.5 text-[12px] text-[#64748b]">
            <span>EduGestión</span>
            <span>/</span>
            <span>Módulo Operativo</span>
            <span>/</span>
            <Link
                href={institutionalRoutes.enrollments.index()}
                class="font-medium text-[#334155] hover:text-[#714B67] dark:text-neutral-300"
            >
                Matrículas
            </Link>
            <span>/</span>
            <span class="font-bold text-[#111827] dark:text-white">
                {activeStage === 'VALIDATED'
                    ? `${suggestedSolicitudeCode} (Validado Vacante)`
                    : 'Nueva Solicitud (Borrador)'}
            </span>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <!-- Left Actions -->
            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    type="submit"
                    form="enrollment-create-form"
                    disabled={isSubmitting}
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] bg-[#714B67] px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-[#5e3d55] disabled:opacity-60"
                >
                    <Save class="h-3.5 w-3.5" />
                    <span>
                        {isSubmitting
                            ? 'Procesando...'
                            : activeStage === 'VALIDATED'
                              ? 'Confirmar e Inscribir (Matricular)'
                              : 'Guardar'}
                    </span>
                </button>

                <Link
                    href={institutionalRoutes.enrollments.index()}
                    class="rounded-[4px] border border-[#d1d5db] bg-white px-3 py-1.5 text-xs font-medium text-[#374151] transition hover:bg-[#f8f9fb] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    Descartar
                </Link>

                <button
                    type="button"
                    onclick={validateVacancyAndReniec}
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] px-3 py-1.5 text-xs font-semibold transition {activeStage ===
                    'VALIDATED'
                        ? 'border border-[#99f6e4] bg-[#e6f6f5] text-[#0f766e] hover:bg-[#ccf0ec]'
                        : 'bg-[#006D6B] text-white hover:bg-[#005957]'}"
                >
                    <Zap class="h-3.5 w-3.5" />
                    <span>
                        {activeStage === 'VALIDATED'
                            ? 'Revalidar SIAGIE'
                            : 'Validar Vacante & RENIEC'}
                    </span>
                </button>

                <div class="relative">
                    <button
                        type="button"
                        onclick={() => (showActionMenu = !showActionMenu)}
                        class="inline-flex cursor-pointer items-center gap-1 rounded-[4px] border border-[#d1d5db] bg-[#eef2f6] px-2.5 py-1.5 text-xs font-medium text-[#374151] hover:bg-[#e2e8f0] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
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
                            class="absolute left-0 z-30 mt-1 w-52 rounded-[4px] border border-[#d1d5db] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            <button
                                type="button"
                                onclick={() => {
                                    showActionMenu = false;
                                    window.print();
                                }}
                                class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-[#374151] hover:bg-[#f3f4f6] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                <Printer class="h-3.5 w-3.5 text-[#00A09D]" />
                                <span>Imprimir Ficha Resumen</span>
                            </button>
                            <button
                                type="button"
                                onclick={() => {
                                    showActionMenu = false;
                                    router.reload();
                                }}
                                class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-[#374151] hover:bg-[#f3f4f6] dark:text-neutral-200 dark:hover:bg-neutral-700"
                            >
                                <RotateCcw class="h-3.5 w-3.5 text-[#6b7280]" />
                                <span>Limpiar solicitud</span>
                            </button>
                        </div>
                    {/if}
                </div>

                <button
                    type="button"
                    onclick={() => window.print()}
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] border border-transparent px-2.5 py-1.5 text-xs font-medium text-[#475569] hover:bg-[#f1f5f9] dark:text-neutral-300"
                >
                    <Printer class="h-3.5 w-3.5" />
                    <span>Imprimir Solicitud Preliminar</span>
                </button>
            </div>

            <!-- Right: 5-Stage Pipeline Statusbar -->
            <div
                class="inline-flex items-center overflow-hidden rounded-[4px] border border-[#e2e6ef] bg-[#f1f5f9] text-[11px] font-semibold dark:border-neutral-700 dark:bg-neutral-800"
            >
                {#each stages as st, idx (st.key)}
                    {#if idx > 0}
                        <ChevronRight
                            class="h-3.5 w-3.5 shrink-0 text-[#cbd5e1] dark:text-neutral-600"
                        />
                    {/if}
                    <button
                        type="button"
                        onclick={() => (activeStage = st.key)}
                        class="cursor-pointer px-2.5 py-1.5 transition {activeStage ===
                        st.key
                            ? 'bg-[#714B67] text-white'
                            : 'text-[#64748b] hover:text-[#111827] dark:text-neutral-400 dark:hover:text-white'}"
                    >
                        {st.label}
                    </button>
                {/each}
            </div>
        </div>
    </div>

    <!-- Scrollable Paper Sheet (Left-aligned full width) -->
    <div class="min-h-0 flex-1 overflow-y-auto">
        <div class="w-full p-4 md:px-6">
            <form
                id="enrollment-create-form"
                onsubmit={handleSubmit}
                class="overflow-hidden rounded-[8px] border border-[#e2e6ef] bg-white p-5 shadow-[0_2px_10px_rgba(15,23,42,0.05)] md:p-6 dark:border-neutral-800 dark:bg-neutral-900"
            >
                <!-- Sheet Header: Solicitude Code + 4 Smart Stat Pills -->
                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-b border-[#eef0f5] pb-4 dark:border-neutral-800"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="rounded-[4px] bg-[#f5d0e6]/70 px-2.5 py-1 font-mono text-xs font-bold text-[#714B67] dark:bg-purple-950/70 dark:text-purple-200"
                        >
                            {suggestedSolicitudeCode}
                        </span>
                        {#if activeStage === 'VALIDATED'}
                            <span
                                class="inline-flex items-center gap-1 rounded-[4px] bg-[#7ceae3]/70 px-2.5 py-1 text-[11px] font-bold text-[#0f766e] uppercase"
                            >
                                <CheckCircle2 class="h-3.5 w-3.5" />
                                <span>Validado Vacante</span>
                            </span>
                        {:else}
                            <span
                                class="rounded-[4px] bg-[#7ceae3]/60 px-2.5 py-1 text-[11px] font-bold text-[#0f766e] uppercase"
                            >
                                En Proceso
                            </span>
                        {/if}
                    </div>

                    <!-- 4 Smart Stat Pills -->
                    <div class="flex flex-wrap items-center gap-2">
                        <div
                            class="flex items-center gap-2 rounded-[5px] border border-[#e5e7eb] bg-[#f8fafc] px-2.5 py-1.5 text-[11px] dark:border-neutral-800 dark:bg-neutral-800/60"
                        >
                            <CheckCircle2
                                class="h-4 w-4 shrink-0 text-[#00A09D]"
                            />
                            <div>
                                <p
                                    class="font-bold text-[#111827] dark:text-white"
                                >
                                    {selectedClassroom
                                        ? `${selectedClassroom.free_vacancies} Libres`
                                        : 'Sin aula'}
                                </p>
                                <p class="text-[10px] text-[#64748b]">
                                    {selectedClassroom
                                        ? `${selectedClassroom.grade} "${selectedClassroom.section}"`
                                        : 'Seleccione sección'}
                                </p>
                            </div>
                        </div>

                        <div
                            class="flex items-center gap-2 rounded-[5px] border border-[#e5e7eb] bg-[#f8fafc] px-2.5 py-1.5 text-[11px] dark:border-neutral-800 dark:bg-neutral-800/60"
                        >
                            <ShieldCheck
                                class="h-4 w-4 shrink-0 {reniecVerified
                                    ? 'text-[#00A09D]'
                                    : 'text-rose-500'}"
                            />
                            <div>
                                <p
                                    class="font-bold {reniecVerified
                                        ? 'text-[#0f766e]'
                                        : 'text-rose-600'}"
                                >
                                    {reniecVerified
                                        ? 'Conforme - RENIEC'
                                        : 'Pendiente'}
                                </p>
                                <p class="text-[10px] text-[#64748b]">
                                    {reniecVerified
                                        ? `DNI ${documentNumber} Validado`
                                        : 'Validación RENIEC'}
                                </p>
                            </div>
                        </div>

                        <div
                            class="flex items-center gap-2 rounded-[5px] border border-[#e5e7eb] bg-[#f8fafc] px-2.5 py-1.5 text-[11px] dark:border-neutral-800 dark:bg-neutral-800/60"
                        >
                            <FileCheck2
                                class="h-4 w-4 shrink-0 text-[#00A09D]"
                            />
                            <div>
                                <p
                                    class="font-bold text-[#111827] dark:text-white"
                                >
                                    Sin Inconsistencias
                                </p>
                                <p class="text-[10px] text-[#64748b]">
                                    SIAGIE MINEDU
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            onclick={() => (activeTab = 'docs')}
                            class="flex cursor-pointer items-center gap-2 rounded-[5px] border border-[#e5e7eb] bg-[#f8fafc] px-2.5 py-1.5 text-left text-[11px] hover:border-[#714B67]/40 dark:border-neutral-800 dark:bg-neutral-800/60"
                        >
                            <Paperclip
                                class="h-4 w-4 shrink-0 text-[#64748b]"
                            />
                            <div>
                                <p
                                    class="font-bold text-[#111827] dark:text-white"
                                >
                                    {uploadedDocsCount} / 6 Subidos
                                </p>
                                <p class="text-[10px] text-[#64748b]">
                                    Expediente Digital
                                </p>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- Applicant Type + School Year + Campus Strip -->
                <div
                    class="mt-4 grid grid-cols-1 gap-3 rounded-[6px] border border-[#e5e7eb] bg-[#f8fafc] p-3 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)] dark:border-neutral-800 dark:bg-neutral-800/50"
                >
                    <div>
                        <span
                            class="mb-1.5 block text-[10.5px] font-bold tracking-wide text-[#64748b] uppercase"
                        >
                            Tipo de Postulante / Matrícula *
                        </span>
                        <div class="grid grid-cols-3 gap-2">
                            {#each [['NEW', 'Nuevo Ingreso'], ['CONTINUITY', 'Continuidad'], ['REENTRY', 'Reingreso']] as [val, label] (val)}
                                <label
                                    class="flex cursor-pointer items-center justify-center gap-1.5 rounded-[4px] border px-2.5 py-1.5 text-xs font-medium transition {applicantType ===
                                    val
                                        ? 'border-[#714B67] bg-white font-semibold text-[#111827] shadow-2xs dark:bg-neutral-900 dark:text-white'
                                        : 'border-transparent bg-transparent text-[#475569] hover:bg-white/60 dark:text-neutral-300'}"
                                >
                                    <input
                                        type="radio"
                                        name="applicant_type"
                                        value={val}
                                        bind:group={applicantType}
                                        onchange={() => {
                                            if (val === 'NEW') {
                                                selectedExistingStudentId = '';
                                            }
                                        }}
                                        class="h-3.5 w-3.5 accent-[#714B67]"
                                    />
                                    <span>{label}</span>
                                </label>
                            {/each}
                        </div>
                    </div>

                    <div>
                        <label
                            for="enr-school-year"
                            class="mb-1.5 block text-[10.5px] font-bold tracking-wide text-[#64748b] uppercase"
                        >
                            Año Lectivo (Cierre SIAGIE)
                        </label>
                        <div class="relative">
                            <Calendar
                                class="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-[#475569]"
                            />
                            <select
                                id="enr-school-year"
                                bind:value={schoolYearId}
                                class="w-full rounded-[4px] border border-[#e2e8f0] bg-white py-1.5 pr-2.5 pl-8 text-xs font-semibold text-[#111827] focus:border-[#714B67] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                            >
                                {#each schoolYears as yr (yr.id)}
                                    <option value={String(yr.id)}>
                                        {yr.name} - Período Regular
                                    </option>
                                {/each}
                            </select>
                        </div>
                    </div>

                    <div>
                        <span
                            class="mb-1.5 block text-[10.5px] font-bold tracking-wide text-[#64748b] uppercase"
                        >
                            Sede / Campus Destino
                        </span>
                        <div
                            class="flex items-center gap-2 rounded-[4px] border border-[#e2e8f0] bg-[#eef2f6] px-2.5 py-1.5 text-xs font-semibold text-[#111827] dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        >
                            <Building2
                                class="h-3.5 w-3.5 shrink-0 text-[#00A09D]"
                            />
                            <span class="truncate">{institutionName}</span>
                        </div>
                    </div>
                </div>

                {#if applicantType !== 'NEW'}
                    <div
                        class="mt-3 rounded-[6px] border border-[#b3e5e4] bg-[#e6f6f5]/60 p-3 dark:border-teal-900 dark:bg-teal-950/30"
                    >
                        <label
                            for="existing-student-select"
                            class="mb-1 block text-xs font-semibold text-[#0f766e] dark:text-teal-300"
                        >
                            Seleccionar Estudiante Existente (Continuidad /
                            Reingreso)
                        </label>
                        <select
                            id="existing-student-select"
                            bind:value={selectedExistingStudentId}
                            onchange={handleSelectExistingStudent}
                            class="w-full rounded-[4px] border border-[#99f6e4] bg-white px-2.5 py-1.5 text-xs font-medium text-[#111827] focus:border-[#00A09D] focus:outline-none dark:border-teal-800 dark:bg-neutral-900 dark:text-white"
                        >
                            <option value="">
                                — Seleccione un estudiante registrado —
                            </option>
                            {#each existingStudents as st (st.id)}
                                <option value={String(st.id)}>
                                    {st.last_name}, {st.first_name} — {st.code}{st.document_number
                                        ? ` (DNI: ${st.document_number})`
                                        : ''}
                                </option>
                            {/each}
                        </select>
                    </div>
                {/if}

                {#if validationNotice}
                    <div
                        class="mt-3 flex items-center justify-between gap-2 rounded-[5px] border p-3 text-xs {validationNotice.tone ===
                        'success'
                            ? 'border-[#b3e5e4] bg-[#e6f6f5] text-[#0f766e] dark:border-teal-900 dark:bg-teal-950/40 dark:text-teal-300'
                            : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300'}"
                    >
                        <div class="flex items-center gap-2">
                            {#if validationNotice.tone === 'success'}
                                <CheckCircle2 class="h-4 w-4 shrink-0" />
                            {:else}
                                <AlertCircle class="h-4 w-4 shrink-0" />
                            {/if}
                            <span>{validationNotice.message}</span>
                        </div>
                    </div>
                {/if}

                {#if Object.keys(errors).length > 0}
                    <div
                        class="mt-3 flex items-start gap-2 rounded-[5px] border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300"
                    >
                        <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                        <ul class="list-inside list-disc space-y-0.5">
                            {#each Object.values(errors) as errMsg}
                                <li>{errMsg}</li>
                            {/each}
                        </ul>
                    </div>
                {/if}

                <!-- Main 2-Column Section: Datos del Estudiante | Destino Académico & Vacante -->
                <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <!-- Left Column: Datos del Estudiante Postulante -->
                    <div
                        class="space-y-3 rounded-[6px] border border-[#eef0f5] bg-[#fcfdff] p-4 dark:border-neutral-800 dark:bg-neutral-900/50"
                    >
                        <h2
                            class="flex items-center gap-1.5 border-b border-[#e5e7eb] pb-2 text-xs font-bold text-[#714B67] dark:border-neutral-800 dark:text-purple-300"
                        >
                            <User class="h-4 w-4" />
                            <span>Datos del Estudiante Postulante</span>
                        </h2>

                        <div>
                            <div class="mb-1 flex items-center justify-between">
                                <span
                                    class="text-[11px] font-semibold text-[#475569] dark:text-neutral-300"
                                >
                                    Nombres y Apellidos del Estudiante *
                                </span>
                                <span class="text-[10px] text-[#94a3b8]">
                                    Tal como figura en DNI
                                </span>
                            </div>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <input
                                    type="text"
                                    required
                                    bind:value={firstName}
                                    placeholder="Nombres (ej. Sofía Valentina)"
                                    class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-2 text-xs font-semibold text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                />
                                <input
                                    type="text"
                                    required
                                    bind:value={lastName}
                                    placeholder="Apellidos (ej. Huamán Benavides)"
                                    class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-2 text-xs font-semibold text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                />
                            </div>
                        </div>

                        <div
                            class="grid grid-cols-1 gap-2.5 sm:grid-cols-[140px_minmax(0,1fr)]"
                        >
                            <div>
                                <label
                                    for="enr-doc-type"
                                    class="mb-1 block text-[11px] font-semibold text-[#475569]"
                                >
                                    Tipo Documento *
                                </label>
                                <select
                                    id="enr-doc-type"
                                    bind:value={documentType}
                                    class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                >
                                    <option value="DNI">DNI (Nacional)</option>
                                    <option value="CE">CE</option>
                                    <option value="PASAPORTE">Pasaporte</option>
                                </select>
                            </div>
                            <div>
                                <div
                                    class="mb-1 flex items-center justify-between"
                                >
                                    <label
                                        for="enr-doc-num"
                                        class="text-[11px] font-semibold text-[#475569]"
                                    >
                                        N° Documento Identidad *
                                    </label>
                                    {#if reniecVerified}
                                        <span
                                            class="text-[10px] font-bold text-[#00A09D]"
                                        >
                                            ✓ RENIEC OK
                                        </span>
                                    {/if}
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <input
                                        id="enr-doc-num"
                                        type="text"
                                        bind:value={documentNumber}
                                        oninput={() => (reniecVerified = false)}
                                        placeholder="72849103"
                                        class="min-w-0 flex-1 rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-2 font-mono text-xs font-semibold text-[#111827] focus:border-[#714B67] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                    />
                                    <button
                                        type="button"
                                        onclick={verifyDocumentInline}
                                        class="shrink-0 cursor-pointer rounded-[4px] px-3 py-2 text-[11px] font-bold text-white transition {reniecVerified
                                            ? 'bg-[#006D6B]'
                                            : 'bg-[#714B67] hover:bg-[#5e3d55]'}"
                                    >
                                        {reniecVerified
                                            ? '✓ Verificado'
                                            : 'RENIEC'}
                                    </button>
                                </div>
                                {#if duplicateStudentByDoc}
                                    <div
                                        class="mt-1.5 flex flex-wrap items-center justify-between gap-2 rounded-[4px] border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-[11px] text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300"
                                    >
                                        <span>
                                            Ya existe: {duplicateStudentByDoc.last_name},
                                            {duplicateStudentByDoc.first_name}
                                        </span>
                                        <button
                                            type="button"
                                            onclick={() =>
                                                loadExistingStudentAsContinuity(
                                                    duplicateStudentByDoc,
                                                )}
                                            class="cursor-pointer font-bold text-[#714B67] underline hover:text-[#5e3d55]"
                                        >
                                            Cargar como Continuidad
                                        </button>
                                    </div>
                                {/if}
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div>
                                <label
                                    for="enr-birth"
                                    class="mb-1 block text-[11px] font-semibold text-[#475569]"
                                >
                                    Fecha de Nacimiento *
                                </label>
                                <input
                                    id="enr-birth"
                                    type="date"
                                    bind:value={birthDate}
                                    class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                />
                            </div>
                            <div>
                                <span
                                    class="mb-1 block text-[11px] font-semibold text-[#475569]"
                                >
                                    Edad al 31 de Marzo
                                </span>
                                <div
                                    class="flex items-center justify-between rounded-[4px] border border-[#e2e8f0] bg-[#eef2f6] px-2.5 py-2 text-xs dark:border-neutral-700 dark:bg-neutral-800"
                                >
                                    <span
                                        class="font-semibold text-[#111827] dark:text-white"
                                    >
                                        {ageAtMarch31?.label ?? '—'}
                                    </span>
                                    {#if ageAtMarch31}
                                        <span
                                            class="rounded-[3px] bg-[#d1f5f0] px-1.5 py-0.5 text-[10px] font-bold text-[#0f766e]"
                                        >
                                            {ageAtMarch31.apt}
                                        </span>
                                    {/if}
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div>
                                <span
                                    class="mb-1 block text-[11px] font-semibold text-[#475569]"
                                >
                                    Sexo / Género *
                                </span>
                                <div class="grid grid-cols-2 gap-1.5">
                                    <label
                                        class="flex cursor-pointer items-center justify-center gap-1.5 rounded-[4px] border px-2 py-1.5 text-xs font-medium {gender ===
                                        'MALE'
                                            ? 'border-[#714B67] bg-white font-semibold text-[#111827]'
                                            : 'border-[#e2e8f0] bg-[#f8fafc] text-[#475569]'}"
                                    >
                                        <input
                                            type="radio"
                                            name="enr_gender"
                                            value="MALE"
                                            bind:group={gender}
                                            class="accent-[#714B67]"
                                        />
                                        <span>Masculino</span>
                                    </label>
                                    <label
                                        class="flex cursor-pointer items-center justify-center gap-1.5 rounded-[4px] border px-2 py-1.5 text-xs font-medium {gender ===
                                        'FEMALE'
                                            ? 'border-[#714B67] bg-white font-semibold text-[#111827]'
                                            : 'border-[#e2e8f0] bg-[#f8fafc] text-[#475569]'}"
                                    >
                                        <input
                                            type="radio"
                                            name="enr_gender"
                                            value="FEMALE"
                                            bind:group={gender}
                                            class="accent-[#714B67]"
                                        />
                                        <span>Femenino</span>
                                    </label>
                                </div>
                            </div>

                            <div>
                                <label
                                    for="enr-lang"
                                    class="mb-1 block text-[11px] font-semibold text-[#475569]"
                                >
                                    Lengua Materna
                                </label>
                                <select
                                    id="enr-lang"
                                    bind:value={nativeLanguage}
                                    class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                >
                                    <option value="Castellano">
                                        Castellano
                                    </option>
                                    <option value="Quechua">Quechua</option>
                                    <option value="Aymara">Aymara</option>
                                    <option value="Inglés">Inglés</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <span
                                class="mb-1 block text-[11px] font-semibold text-[#475569]"
                            >
                                Colegio de Procedencia (I.E. Anterior)
                            </span>
                            <div
                                class="grid grid-cols-1 gap-2 sm:grid-cols-[120px_minmax(0,1fr)]"
                            >
                                <input
                                    type="text"
                                    bind:value={originModularCode}
                                    placeholder="Cód. Modular"
                                    class="rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-2 font-mono text-xs text-[#111827] focus:border-[#714B67] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                />
                                <input
                                    type="text"
                                    bind:value={originSchoolName}
                                    placeholder="Nombre completo de la Institución Educativa de origen"
                                    class="rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-2 text-xs text-[#111827] focus:border-[#714B67] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Destino Académico & Vacante -->
                    <div
                        class="space-y-3 rounded-[6px] border border-[#eef0f5] bg-[#fcfdff] p-4 dark:border-neutral-800 dark:bg-neutral-900/50"
                    >
                        <h2
                            class="flex items-center gap-1.5 border-b border-[#00A09D]/40 pb-2 text-xs font-bold text-[#006D6B] dark:text-teal-300"
                        >
                            <GraduationCap class="h-4 w-4" />
                            <span>Destino Académico &amp; Vacante</span>
                        </h2>

                        <div>
                            <label
                                for="enr-level"
                                class="mb-1 block text-[11px] font-semibold text-[#475569]"
                            >
                                Nivel Educativo *
                            </label>
                            <select
                                id="enr-level"
                                bind:value={selectedLevelId}
                                class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-2 text-xs font-semibold text-[#111827] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            >
                                {#each levels as lvl (lvl.id)}
                                    <option value={String(lvl.id)}>
                                        {formatDisplayCase(lvl.name)}
                                    </option>
                                {/each}
                            </select>
                        </div>

                        <div>
                            <label
                                for="enr-grade"
                                class="mb-1 block text-[11px] font-semibold text-[#475569]"
                            >
                                Grado Curricular *
                            </label>
                            <select
                                id="enr-grade"
                                bind:value={selectedGrade}
                                class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-2 text-xs font-semibold text-[#111827] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            >
                                {#each availableGrades as gr (gr)}
                                    <option value={gr}>{gr}</option>
                                {/each}
                            </select>
                        </div>

                        <div>
                            <div class="mb-1 flex items-center justify-between">
                                <label
                                    for="enr-classroom"
                                    class="text-[11px] font-semibold text-[#475569]"
                                >
                                    Sección Asignada / Deseada *
                                </label>
                                {#if selectedClassroom}
                                    <span
                                        class="inline-flex items-center gap-1 text-[10.5px] font-bold {selectedClassroom.free_vacancies >
                                        0
                                            ? 'text-[#007a78]'
                                            : 'text-rose-600'}"
                                    >
                                        {#if activeStage === 'VALIDATED'}
                                            <Lock class="h-3 w-3" />
                                            <span>
                                                Cupo Bloqueado / Vacante
                                                Asignada
                                            </span>
                                        {:else}
                                            <span>
                                                Aforo: {selectedClassroom.enrolled_count}/{selectedClassroom.capacity}
                                                alumnos
                                            </span>
                                        {/if}
                                    </span>
                                {/if}
                            </div>
                            <select
                                id="enr-classroom"
                                required
                                bind:value={selectedClassroomId}
                                class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-2 text-xs font-semibold text-[#111827] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            >
                                {#each classroomsForGrade as cls (cls.id)}
                                    <option value={String(cls.id)}>
                                        Sección "{cls.section}"{cls.shift
                                            ? ` (Turno ${formatDisplayCase(cls.shift.name)})`
                                            : ''} — {cls.free_vacancies} vacantes
                                        disponibles
                                    </option>
                                {:else}
                                    <option value="">
                                        No hay aulas activas en este grado
                                    </option>
                                {/each}
                            </select>
                        </div>

                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div>
                                <span
                                    class="mb-1 block text-[11px] font-semibold text-[#475569]"
                                >
                                    Turno de Clases
                                </span>
                                <div
                                    class="flex items-center gap-1.5 rounded-[4px] border border-[#e2e8f0] bg-[#eef2f6] px-2.5 py-2 text-xs font-medium text-[#111827] dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                >
                                    <Sun class="h-3.5 w-3.5 text-[#00A09D]" />
                                    <span>
                                        {selectedClassroom?.shift
                                            ? `${formatDisplayCase(selectedClassroom.shift.name)}${selectedClassroom.shift.start_time ? ` (${selectedClassroom.shift.start_time.slice(0, 5)} - ${selectedClassroom.shift.end_time?.slice(0, 5) ?? ''})` : ''}`
                                            : 'Turno Regular'}
                                    </span>
                                </div>
                            </div>
                            <div>
                                <label
                                    for="enr-date"
                                    class="mb-1 block text-[11px] font-semibold text-[#475569]"
                                >
                                    Fecha de Radicación
                                </label>
                                <input
                                    id="enr-date"
                                    type="date"
                                    bind:value={enrolledAt}
                                    class="w-full rounded-[4px] border border-[#e2e8f0] bg-[#eef2f6] px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#00A09D] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                />
                            </div>
                        </div>

                        <!-- Estructura Tarifaria Asignada -->
                        <div>
                            <span
                                class="mb-1 block text-[11px] font-semibold text-[#475569]"
                            >
                                Estructura Tarifaria Asignada
                            </span>
                            <div
                                class="rounded-[5px] border border-[#b3e5e4] bg-[#e6f6f5]/80 px-3 py-2.5 text-xs dark:border-teal-900 dark:bg-teal-950/40"
                            >
                                <p
                                    class="font-bold text-[#0f766e] dark:text-teal-300"
                                >
                                    Pensión Regular {yearName} · S/ 450.00 / mes
                                </p>
                                <p
                                    class="mt-0.5 text-[11px] text-[#0f766e]/80 dark:text-teal-400"
                                >
                                    Matrícula anual: S/ 350.00 (Cuota de Ingreso
                                    Exonerada por Convenio Institucional)
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4-Tab Notebook -->
                <div
                    class="mt-5 flex items-center gap-1 overflow-x-auto border-b border-[#e2e6ef] pt-1 dark:border-neutral-800"
                    role="tablist"
                >
                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeTab === 'parents'}
                        onclick={() => (activeTab = 'parents')}
                        class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 border-b-2 px-3.5 py-2.5 text-xs font-semibold transition {activeTab ===
                        'parents'
                            ? 'border-[#714B67] text-[#111827] dark:text-white'
                            : 'border-transparent text-[#64748b] hover:text-[#111827]'}"
                    >
                        <Users class="h-3.5 w-3.5" />
                        <span>Padres &amp; Apoderados Legales</span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeTab === 'docs'}
                        onclick={() => (activeTab = 'docs')}
                        class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 border-b-2 px-3.5 py-2.5 text-xs font-semibold transition {activeTab ===
                        'docs'
                            ? 'border-[#714B67] text-[#111827] dark:text-white'
                            : 'border-transparent text-[#64748b] hover:text-[#111827]'}"
                    >
                        <FileText class="h-3.5 w-3.5" />
                        <span>Requisitos MINEDU (Documentos)</span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeTab === 'health'}
                        onclick={() => (activeTab = 'health')}
                        class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 border-b-2 px-3.5 py-2.5 text-xs font-semibold transition {activeTab ===
                        'health'
                            ? 'border-[#714B67] text-[#111827] dark:text-white'
                            : 'border-transparent text-[#64748b] hover:text-[#111827]'}"
                    >
                        <HeartPulse class="h-3.5 w-3.5" />
                        <span>Salud, NEE &amp; Emergencias</span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeTab === 'economics'}
                        onclick={() => (activeTab = 'economics')}
                        class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 border-b-2 px-3.5 py-2.5 text-xs font-semibold transition {activeTab ===
                        'economics'
                            ? 'border-[#714B67] text-[#111827] dark:text-white'
                            : 'border-transparent text-[#64748b] hover:text-[#111827]'}"
                    >
                        <CreditCard class="h-3.5 w-3.5" />
                        <span>Condiciones Económicas &amp; Firma</span>
                    </button>
                </div>

                <!-- TAB 1: Padres & Apoderados Legales -->
                {#if activeTab === 'parents'}
                    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <!-- Apoderado Titular / Económico -->
                        <div
                            class="space-y-3 rounded-[6px] border border-[#e5e7eb] bg-[#f8fafc] p-4 dark:border-neutral-800 dark:bg-neutral-800/50"
                        >
                            <div class="flex items-center justify-between">
                                <h3
                                    class="text-xs font-bold text-[#111827] dark:text-white"
                                >
                                    Apoderado Titular / Económico *
                                </h3>
                                <span
                                    class="rounded-[3px] bg-[#714B67] px-2 py-0.5 text-[10px] font-bold text-white"
                                >
                                    Firma Contrato
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label
                                        for="g-rel"
                                        class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                    >
                                        Parentesco *
                                    </label>
                                    <select
                                        id="g-rel"
                                        bind:value={guardianRelationship}
                                        class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                    >
                                        <option value="MADRE">Madre</option>
                                        <option value="PADRE">Padre</option>
                                        <option value="APODERADO">
                                            Apoderado Legal
                                        </option>
                                        <option value="TUTOR">Tutor</option>
                                    </select>
                                </div>
                                <div>
                                    <label
                                        for="g-dni"
                                        class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                    >
                                        N° DNI Titular *
                                    </label>
                                    <input
                                        id="g-dni"
                                        type="text"
                                        bind:value={guardianDocNumber}
                                        placeholder="42981055"
                                        class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 font-mono text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                    />
                                </div>
                            </div>

                            <div>
                                <label
                                    for="g-name"
                                    class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                >
                                    Nombres y Apellidos Completos *
                                </label>
                                <input
                                    id="g-name"
                                    type="text"
                                    bind:value={guardianName}
                                    placeholder="Ej. Rosa Elena Paredes Castillo"
                                    class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                />
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label
                                        for="g-phone"
                                        class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                    >
                                        Teléfono Celular *
                                    </label>
                                    <input
                                        id="g-phone"
                                        type="text"
                                        bind:value={guardianPhone}
                                        placeholder="+51 984 123 456"
                                        class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label
                                        for="g-email"
                                        class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                    >
                                        Correo Electrónico *
                                    </label>
                                    <input
                                        id="g-email"
                                        type="email"
                                        bind:value={guardianEmail}
                                        placeholder="apoderado@empresa.pe"
                                        class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label
                                        for="g-occ"
                                        class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                    >
                                        Ocupación / Profesión
                                    </label>
                                    <input
                                        id="g-occ"
                                        type="text"
                                        bind:value={guardianOccupation}
                                        placeholder="Contadora Pública"
                                        class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <span
                                        class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                    >
                                        ¿Vive con el Estudiante?
                                    </span>
                                    <div class="flex items-center gap-4 pt-1">
                                        <label
                                            class="inline-flex items-center gap-1.5 text-xs"
                                        >
                                            <input
                                                type="radio"
                                                name="lives_with"
                                                value="YES"
                                                bind:group={livesWithStudent}
                                                class="accent-[#714B67]"
                                            />
                                            <span>Sí</span>
                                        </label>
                                        <label
                                            class="inline-flex items-center gap-1.5 text-xs"
                                        >
                                            <input
                                                type="radio"
                                                name="lives_with"
                                                value="NO"
                                                bind:group={livesWithStudent}
                                                class="accent-[#714B67]"
                                            />
                                            <span>No</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label
                                    for="g-addr"
                                    class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                >
                                    Dirección Domiciliaria Exacta
                                </label>
                                <input
                                    id="g-addr"
                                    type="text"
                                    bind:value={address}
                                    placeholder="Av. Los Fresnos 340, Urb. Residencial Santa Anita, Lima"
                                    class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                />
                            </div>
                        </div>

                        <!-- Segundo Padre / Apoderado -->
                        <div
                            class="flex flex-col justify-between space-y-3 rounded-[6px] border border-[#e5e7eb] bg-[#f8fafc] p-4 dark:border-neutral-800 dark:bg-neutral-800/50"
                        >
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <h3
                                        class="text-xs font-bold text-[#111827] dark:text-white"
                                    >
                                        Segundo Padre / Apoderado
                                    </h3>
                                    <span
                                        class="rounded-[3px] border border-[#d1d5db] bg-white px-2 py-0.5 text-[10px] font-semibold text-[#64748b]"
                                    >
                                        Contacto Alterno
                                    </span>
                                </div>

                                <div class="grid grid-cols-2 gap-2.5">
                                    <div>
                                        <label
                                            for="s-rel"
                                            class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                        >
                                            Parentesco
                                        </label>
                                        <select
                                            id="s-rel"
                                            bind:value={secondRelationship}
                                            class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                        >
                                            <option value="PADRE">Padre</option>
                                            <option value="MADRE">Madre</option>
                                            <option value="FAMILIAR">
                                                Familiar
                                            </option>
                                        </select>
                                    </div>
                                    <div>
                                        <label
                                            for="s-dni"
                                            class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                        >
                                            N° DNI
                                        </label>
                                        <input
                                            id="s-dni"
                                            type="text"
                                            bind:value={secondDocNumber}
                                            placeholder="10294857"
                                            class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 font-mono text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                        />
                                    </div>
                                </div>

                                <div>
                                    <label
                                        for="s-name"
                                        class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                    >
                                        Nombres y Apellidos Completos
                                    </label>
                                    <input
                                        id="s-name"
                                        type="text"
                                        bind:value={secondName}
                                        placeholder="Ej. Carlos Mendoza Aguirre"
                                        class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                    />
                                </div>

                                <div class="grid grid-cols-2 gap-2.5">
                                    <div>
                                        <label
                                            for="s-phone"
                                            class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                        >
                                            Teléfono de Contacto
                                        </label>
                                        <input
                                            id="s-phone"
                                            type="text"
                                            bind:value={secondPhone}
                                            placeholder="+51 991 765 432"
                                            class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            for="s-work"
                                            class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                        >
                                            Lugar de Trabajo / Empresa
                                        </label>
                                        <input
                                            id="s-work"
                                            type="text"
                                            bind:value={secondWorkplace}
                                            placeholder="Empresa / Institución"
                                            class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div
                                class="rounded-[5px] border border-[#e2e8f0] bg-white p-3 text-[11px] text-[#64748b] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-400"
                            >
                                Ambos padres podrán recibir notificaciones de
                                asistencia y comunicaciones escolares del
                                estudiante.
                            </div>
                        </div>
                    </div>
                {/if}

                <!-- TAB 2: Requisitos MINEDU (Documentos) -->
                {#if activeTab === 'docs'}
                    <div class="mt-4 space-y-3">
                        <div
                            class="flex flex-wrap items-center justify-between gap-2 rounded-[5px] bg-[#f8fafc] px-3.5 py-2 text-xs dark:bg-neutral-800/60"
                        >
                            <span
                                class="font-bold text-[#111827] dark:text-white"
                            >
                                Lista de Documentación Normativa para Expediente
                                Físico y SIAGIE
                            </span>
                            <span class="text-[11px] text-[#64748b]">
                                Formatos admitidos: PDF, JPG, PNG (Máx 10 MB)
                            </span>
                        </div>

                        <div
                            class="overflow-x-auto rounded-[6px] border border-[#e5e7eb] dark:border-neutral-800"
                        >
                            <table
                                class="w-full min-w-[680px] border-collapse text-left text-xs"
                            >
                                <thead
                                    class="border-b border-[#e5e7eb] bg-[#f8fafc] text-[10.5px] font-bold text-[#64748b] uppercase dark:border-neutral-800 dark:bg-neutral-800"
                                >
                                    <tr>
                                        <th class="w-16 px-3 py-2 text-center">
                                            Estado
                                        </th>
                                        <th class="px-3 py-2">
                                            Documento Requerido
                                        </th>
                                        <th class="w-40 px-3 py-2">Carácter</th>
                                        <th class="w-44 px-3 py-2">
                                            Archivo Adjunto
                                        </th>
                                        <th class="w-32 px-3 py-2 text-right">
                                            Acción
                                        </th>
                                    </tr>
                                </thead>
                                <tbody
                                    class="divide-y divide-[#eef0f5] bg-white dark:divide-neutral-800 dark:bg-neutral-900"
                                >
                                    {#each docsChecklist as doc, idx (doc.key)}
                                        <tr>
                                            <td class="px-3 py-2.5 text-center">
                                                <input
                                                    type="checkbox"
                                                    bind:checked={doc.uploaded}
                                                    class="h-4 w-4 accent-[#00A09D]"
                                                />
                                            </td>
                                            <td
                                                class="px-3 py-2.5 font-medium text-[#111827] dark:text-neutral-200"
                                            >
                                                {doc.label}
                                            </td>
                                            <td class="px-3 py-2.5">
                                                <span
                                                    class="rounded-[3px] px-2 py-0.5 text-[10.5px] font-semibold {doc.priorityTone ===
                                                    'rose'
                                                        ? 'bg-rose-50 text-rose-700'
                                                        : 'bg-slate-100 text-slate-600'}"
                                                >
                                                    {doc.priority}
                                                </span>
                                            </td>
                                            <td
                                                class="px-3 py-2.5 text-[11px] text-[#64748b]"
                                            >
                                                {doc.uploaded
                                                    ? doc.fileName ||
                                                      'Verificado en expediente'
                                                    : 'Sin archivo cargado'}
                                            </td>
                                            <td class="px-3 py-2.5 text-right">
                                                <label
                                                    class="inline-flex cursor-pointer items-center gap-1 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1 text-[11px] font-medium text-[#374151] hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                                                >
                                                    <input
                                                        type="file"
                                                        accept=".pdf,.jpg,.jpeg,.png"
                                                        class="hidden"
                                                        onchange={(e) =>
                                                            handleDocFileSelected(
                                                                idx,
                                                                e,
                                                            )}
                                                    />
                                                    <Upload class="h-3 w-3" />
                                                    <span>
                                                        {doc.uploaded
                                                            ? 'Cambiar ✓'
                                                            : 'Subir PDF'}
                                                    </span>
                                                </label>
                                            </td>
                                        </tr>
                                    {/each}

                                    <!-- Row 6: Real Student Photo Upload -->
                                    <tr>
                                        <td class="px-3 py-2.5 text-center">
                                            <input
                                                type="checkbox"
                                                checked={Boolean(photoFile)}
                                                disabled
                                                class="h-4 w-4 accent-[#00A09D]"
                                            />
                                        </td>
                                        <td
                                            class="px-3 py-2.5 font-medium text-[#111827] dark:text-neutral-200"
                                        >
                                            6. Fotografía tamaño carnet con
                                            fondo blanco (Formato digital)
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <span
                                                class="rounded-[3px] bg-rose-50 px-2 py-0.5 text-[10.5px] font-semibold text-rose-700"
                                            >
                                                Obligatorio
                                            </span>
                                        </td>
                                        <td
                                            class="px-3 py-2.5 text-[11px] text-[#64748b]"
                                        >
                                            {photoFile
                                                ? photoFile.name
                                                : 'Sin foto'}
                                        </td>
                                        <td class="px-3 py-2.5 text-right">
                                            <input
                                                bind:this={photoFileInput}
                                                type="file"
                                                accept="image/jpeg,image/png,image/webp"
                                                class="hidden"
                                                onchange={handlePhotoSelected}
                                            />
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    photoFileInput?.click()}
                                                class="inline-flex cursor-pointer items-center gap-1 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1 text-[11px] font-medium text-[#374151] hover:bg-[#f8fafc] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                                            >
                                                <Camera class="h-3 w-3" />
                                                <span>Subir Imagen</span>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                {/if}

                <!-- TAB 3: Salud, NEE & Emergencias -->
                {#if activeTab === 'health'}
                    <div class="mt-4 space-y-4">
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                            <div>
                                <label
                                    for="enr-blood"
                                    class="mb-1 block text-[11px] font-semibold text-[#475569]"
                                >
                                    Grupo Sanguíneo y Factor RH
                                </label>
                                <select
                                    id="enr-blood"
                                    bind:value={bloodGroup}
                                    class="w-full rounded-[4px] border border-[#e2e8f0] bg-[#eef2f6] px-2.5 py-2 text-xs font-medium text-[#111827] dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                >
                                    <option value="O Positivo (O+)">
                                        O Positivo (O+)
                                    </option>
                                    <option value="O Negativo (O-)">
                                        O Negativo (O-)
                                    </option>
                                    <option value="A Positivo (A+)">
                                        A Positivo (A+)
                                    </option>
                                    <option value="B Positivo (B+)">
                                        B Positivo (B+)
                                    </option>
                                    <option value="AB Positivo (AB+)">
                                        AB Positivo (AB+)
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label
                                    for="enr-ins"
                                    class="mb-1 block text-[11px] font-semibold text-[#475569]"
                                >
                                    Seguro Médico Escolar Activo
                                </label>
                                <select
                                    id="enr-ins"
                                    bind:value={healthInsurance}
                                    class="w-full rounded-[4px] border border-[#e2e8f0] bg-[#eef2f6] px-2.5 py-2 text-xs font-medium text-[#111827] dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                >
                                    <option value="EsSalud">EsSalud</option>
                                    <option value="SIS Escolar (MINSA)">
                                        SIS Escolar (MINSA)
                                    </option>
                                    <option value="Seguro Privado / EPS">
                                        Seguro Privado / EPS
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label
                                    for="enr-emg-phone"
                                    class="mb-1 block text-[11px] font-semibold text-[#475569]"
                                >
                                    Teléfono de Emergencia Médica
                                </label>
                                <input
                                    id="enr-emg-phone"
                                    type="text"
                                    bind:value={emergencyPhone}
                                    placeholder="+51 984 000 111"
                                    class="w-full rounded-[4px] border border-[#e2e8f0] bg-[#eef2f6] px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                                />
                            </div>
                        </div>

                        <div>
                            <label
                                for="enr-allergies"
                                class="mb-1 block text-[11px] font-semibold text-[#475569]"
                            >
                                Alergias Conocidas o Tratamientos Médicos
                                Activos
                            </label>
                            <textarea
                                id="enr-allergies"
                                rows="3"
                                bind:value={medicalAllergies}
                                placeholder="Describa alergias a medicamentos (penicilina, etc.), alimentos, o si requiere medicación preventiva en tópico escolar..."
                                class="w-full rounded-[4px] border border-[#e2e8f0] bg-[#eef2f6] p-2.5 text-xs text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            ></textarea>
                        </div>

                        <div
                            class="flex flex-wrap items-center justify-between gap-3 rounded-[6px] border border-[#e5e7eb] bg-[#f8fafc] p-3.5 dark:border-neutral-800 dark:bg-neutral-800/50"
                        >
                            <div>
                                <p
                                    class="text-xs font-bold text-[#111827] dark:text-white"
                                >
                                    ¿El estudiante presenta Carnet de CONADIS o
                                    Necesidad Educativa Especial (NEE / DUA)?
                                </p>
                                <p class="mt-0.5 text-[11px] text-[#64748b]">
                                    En cumplimiento de la Ley N° 30797 y
                                    normativas MINEDU, el colegio dispone de 2
                                    vacantes inclusivas por aula con
                                    acompañamiento psicopedagógico
                                    especializado.
                                </p>
                            </div>
                            <div class="flex items-center gap-4 text-xs">
                                <label class="inline-flex items-center gap-1.5">
                                    <input
                                        type="radio"
                                        name="conadis"
                                        value="YES"
                                        bind:group={hasConadis}
                                        class="accent-[#714B67]"
                                    />
                                    <span>Sí</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5">
                                    <input
                                        type="radio"
                                        name="conadis"
                                        value="NO"
                                        bind:group={hasConadis}
                                        class="accent-[#714B67]"
                                    />
                                    <span>No</span>
                                </label>
                            </div>
                        </div>
                    </div>
                {/if}

                <!-- TAB 4: Condiciones Económicas & Firma -->
                {#if activeTab === 'economics'}
                    <div class="mt-4 space-y-4">
                        <!-- 4 Economic Mini KPIs -->
                        <div
                            class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4"
                        >
                            <div
                                class="rounded-[6px] border border-[#e5e7eb] bg-[#f8fafc] p-3.5 dark:border-neutral-800 dark:bg-neutral-800/50"
                            >
                                <p class="text-[11px] text-[#64748b]">
                                    Cuota de Ingreso
                                </p>
                                <p
                                    class="mt-1 text-lg font-bold text-[#111827] dark:text-white"
                                >
                                    S/ 0.00
                                </p>
                                <p class="mt-0.5 text-[10.5px] text-[#64748b]">
                                    Exonerada por Convenio Institucional
                                </p>
                            </div>
                            <div
                                class="rounded-[6px] border border-[#b3e5e4] bg-[#e6f6f5]/70 p-3.5 dark:border-teal-900 dark:bg-teal-950/30"
                            >
                                <p class="text-[11px] text-[#0f766e]">
                                    Matrícula Anual {yearName}
                                </p>
                                <p class="mt-1 text-lg font-bold text-[#0f766e]">
                                    S/ 350.00
                                </p>
                                <p class="mt-0.5 text-[10.5px] text-[#0f766e]">
                                    Validado Caja · Conforme
                                </p>
                            </div>
                            <div
                                class="rounded-[6px] border border-[#e5e7eb] bg-[#f8fafc] p-3.5 dark:border-neutral-800 dark:bg-neutral-800/50"
                            >
                                <p class="text-[11px] text-[#64748b]">
                                    Pensión Mensual (10 cuotas)
                                </p>
                                <p
                                    class="mt-1 text-lg font-bold text-[#111827] dark:text-white"
                                >
                                    S/ 450.00
                                    <span class="text-xs font-normal">/ mes</span>
                                </p>
                                <p class="mt-0.5 text-[10.5px] text-[#64748b]">
                                    Total Anual: S/ 4,500.00 (Mar - Dic)
                                </p>
                            </div>
                            <div
                                class="rounded-[6px] border border-[#e5e7eb] bg-[#f8fafc] p-3.5 dark:border-neutral-800 dark:bg-neutral-800/50"
                            >
                                <p class="text-[11px] text-[#64748b]">
                                    Beneficio Pronto Pago (10%)
                                </p>
                                <p
                                    class="mt-1 text-lg font-bold text-[#111827] dark:text-white"
                                >
                                    S/ 405.00
                                    <span class="text-xs font-normal">/ mes</span>
                                </p>
                                <p class="mt-0.5 text-[10.5px] text-[#64748b]">
                                    Abonando antes del día 05
                                </p>
                            </div>
                        </div>

                        <!-- Cronograma Oficial -->
                        <div
                            class="overflow-hidden rounded-[6px] border border-[#e5e7eb] dark:border-neutral-800"
                        >
                            <div
                                class="flex items-center justify-between border-b border-[#e5e7eb] bg-[#f8fafc] px-3.5 py-2 dark:border-neutral-800 dark:bg-neutral-800/60"
                            >
                                <span
                                    class="text-xs font-bold text-[#111827] dark:text-white"
                                >
                                    Cronograma Oficial de Cuotas y Vencimientos
                                    {yearName}
                                </span>
                                <button
                                    type="button"
                                    onclick={() => window.print()}
                                    class="inline-flex cursor-pointer items-center gap-1 rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1 text-[11px] font-medium text-[#374151] hover:bg-[#f3f4f6]"
                                >
                                    <Download class="h-3 w-3" />
                                    <span>Descargar Cronograma</span>
                                </button>
                            </div>
                            <div class="overflow-x-auto">
                                <table
                                    class="w-full min-w-[640px] border-collapse text-left text-xs"
                                >
                                    <thead
                                        class="border-b border-[#e5e7eb] bg-[#eef0f7] text-[10.5px] font-bold text-[#4b5563] uppercase"
                                    >
                                        <tr>
                                            <th class="px-3 py-2">N°</th>
                                            <th class="px-3 py-2">Concepto</th>
                                            <th class="px-3 py-2">
                                                Fecha Vencimiento
                                            </th>
                                            <th class="px-3 py-2 text-right">
                                                Monto Ord.
                                            </th>
                                            <th class="px-3 py-2 text-right">
                                                Pronto Pago
                                            </th>
                                            <th class="px-3 py-2 text-center">
                                                Estado
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        class="divide-y divide-[#eef0f5] bg-white dark:divide-neutral-800 dark:bg-neutral-900"
                                    >
                                        <tr>
                                            <td class="px-3 py-2 font-mono">00</td>
                                            <td class="px-3 py-2 font-semibold">
                                                Matrícula {yearName}
                                            </td>
                                            <td class="px-3 py-2">
                                                15/01/{yearName}
                                            </td>
                                            <td
                                                class="px-3 py-2 text-right tabular-nums"
                                            >
                                                S/ 350.00
                                            </td>
                                            <td
                                                class="px-3 py-2 text-right tabular-nums"
                                            >
                                                S/ 350.00
                                            </td>
                                            <td class="px-3 py-2 text-center">
                                                <span
                                                    class="rounded-full bg-[#006D6B] px-2.5 py-0.5 text-[10px] font-semibold text-white"
                                                >
                                                    ✓ Pagado
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="px-3 py-2 font-mono">01</td>
                                            <td class="px-3 py-2">
                                                Pensión Marzo {yearName}
                                            </td>
                                            <td class="px-3 py-2">
                                                31/03/{yearName}
                                            </td>
                                            <td
                                                class="px-3 py-2 text-right tabular-nums"
                                            >
                                                S/ 450.00
                                            </td>
                                            <td
                                                class="px-3 py-2 text-right font-semibold text-[#0f766e] tabular-nums"
                                            >
                                                S/ 405.00
                                            </td>
                                            <td class="px-3 py-2 text-center">
                                                <span
                                                    class="rounded-full bg-sky-50 px-2.5 py-0.5 text-[10px] font-semibold text-sky-700"
                                                >
                                                    Programado
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="px-3 py-2 font-mono">02</td>
                                            <td class="px-3 py-2">
                                                Pensión Abril {yearName}
                                            </td>
                                            <td class="px-3 py-2">
                                                30/04/{yearName}
                                            </td>
                                            <td
                                                class="px-3 py-2 text-right tabular-nums"
                                            >
                                                S/ 450.00
                                            </td>
                                            <td
                                                class="px-3 py-2 text-right font-semibold text-[#0f766e] tabular-nums"
                                            >
                                                S/ 405.00
                                            </td>
                                            <td class="px-3 py-2 text-center">
                                                <span
                                                    class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-semibold text-slate-600"
                                                >
                                                    Pendiente
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="px-3 py-2 font-mono">
                                                ...
                                            </td>
                                            <td
                                                class="px-3 py-2 text-[#64748b] italic"
                                            >
                                                Cuotas Mayo a Diciembre (03 a
                                                10) según calendario escolar
                                                anual
                                            </td>
                                            <td class="px-3 py-2">—</td>
                                            <td
                                                class="px-3 py-2 text-right tabular-nums"
                                            >
                                                S/ 3,600.00
                                            </td>
                                            <td
                                                class="px-3 py-2 text-right font-semibold text-[#0f766e] tabular-nums"
                                            >
                                                S/ 3,240.00
                                            </td>
                                            <td class="px-3 py-2 text-center">
                                                <span
                                                    class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-semibold text-slate-600"
                                                >
                                                    8 Cuotas Pendientes
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Bottom 2 Cards: Facturación + Compromiso & Firma -->
                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            <div
                                class="space-y-2.5 rounded-[6px] border border-[#e5e7eb] bg-[#f8fafc] p-4 dark:border-neutral-800 dark:bg-neutral-800/50"
                            >
                                <div class="flex items-center justify-between">
                                    <h4
                                        class="flex items-center gap-1.5 text-xs font-bold text-[#111827] dark:text-white"
                                    >
                                        <Receipt
                                            class="h-4 w-4 text-[#714B67]"
                                        />
                                        <span>
                                            Facturación Electrónica &amp; Débito
                                        </span>
                                    </h4>
                                    <span
                                        class="rounded-[3px] bg-[#7ceae3]/70 px-2 py-0.5 text-[10px] font-bold text-[#0f766e]"
                                    >
                                        SUNAT OK
                                    </span>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-xs">
                                    <div>
                                        <p class="text-[10.5px] text-[#64748b]">
                                            Tipo de Comprobante
                                        </p>
                                        <p class="font-semibold">
                                            {invoiceType}
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-[10.5px] text-[#64748b]">
                                            DNI / RUC Receptor
                                        </p>
                                        <p class="font-mono font-semibold">
                                            {guardianDocNumber || '—'}
                                        </p>
                                    </div>
                                </div>
                                <div class="text-xs">
                                    <p class="text-[10.5px] text-[#64748b]">
                                        Titular de Facturación
                                    </p>
                                    <p class="font-semibold">
                                        {guardianName ||
                                            'Complete datos del Apoderado Titular'}
                                    </p>
                                </div>
                            </div>

                            <div
                                class="space-y-2.5 rounded-[6px] border border-[#e5e7eb] bg-[#f8fafc] p-4 dark:border-neutral-800 dark:bg-neutral-800/50"
                            >
                                <div class="flex items-center justify-between">
                                    <h4
                                        class="text-xs font-bold text-[#111827] dark:text-white"
                                    >
                                        Compromiso de Pago &amp; Firma Digital
                                    </h4>
                                    <span
                                        class="rounded-[3px] bg-[#006D6B] px-2 py-0.5 text-[10px] font-bold text-white"
                                    >
                                        {contractSigned
                                            ? 'Suscrito'
                                            : 'Pendiente'}
                                    </span>
                                </div>
                                <p class="text-[11px] text-[#64748b]">
                                    Suscripción sujeta a la Ley N° 26549 y
                                    R.V.M. N° 094-2020-MINEDU sobre pago de
                                    pensiones y servicios educativos prestados.
                                </p>
                                <label
                                    class="flex cursor-pointer items-center justify-between rounded-[5px] border border-[#b3e5e4] bg-white p-2.5 text-xs dark:border-teal-900 dark:bg-neutral-900"
                                >
                                    <span
                                        class="inline-flex items-center gap-2 font-semibold text-[#111827] dark:text-white"
                                    >
                                        <input
                                            type="checkbox"
                                            bind:checked={contractSigned}
                                            class="h-4 w-4 accent-[#00A09D]"
                                        />
                                        <span>
                                            Compromiso aceptado por el apoderado
                                        </span>
                                    </span>
                                    <span
                                        class="text-[10px] font-bold text-[#00A09D] uppercase"
                                    >
                                        {contractSigned
                                            ? 'Validado'
                                            : 'Sin firmar'}
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>
                {/if}
            </form>
        </div>
    </div>
</div>
