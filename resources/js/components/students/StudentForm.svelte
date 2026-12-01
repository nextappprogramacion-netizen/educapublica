<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import CalendarCheck from '@lucide/svelte/icons/calendar-check';
    import Camera from '@lucide/svelte/icons/camera';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import CircleX from '@lucide/svelte/icons/circle-x';
    import CreditCard from '@lucide/svelte/icons/credit-card';
    import FileCheck2 from '@lucide/svelte/icons/file-check-2';
    import HeartPulse from '@lucide/svelte/icons/heart-pulse';
    import Home from '@lucide/svelte/icons/home';
    import IdCard from '@lucide/svelte/icons/id-card';
    import Info from '@lucide/svelte/icons/info';
    import MapPin from '@lucide/svelte/icons/map-pin';
    import Paperclip from '@lucide/svelte/icons/paperclip';
    import Pencil from '@lucide/svelte/icons/pencil';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import UserPlus from '@lucide/svelte/icons/user-plus';
    import Users from '@lucide/svelte/icons/users';
    import Wallet from '@lucide/svelte/icons/wallet';
    import X from '@lucide/svelte/icons/x';
    import type { Student, StudentFormData } from '@/types';

    interface FamilyMember {
        id: number;
        relationship: string;
        fullName: string;
        documentNumber: string;
        phone: string;
        email: string;
        occupation: string;
        isLegalGuardian: boolean;
        isFinancialGuardian: boolean;
    }

    let {
        student = null,
        formData,
        suggestedCode = '',
        errors = {},
        isSubmitting = false,
        formId = 'student-form',
        onStageChange,
        onSubmit,
    }: {
        student?: Student | null;
        formData: StudentFormData;
        suggestedCode?: string;
        errors?: Record<string, string>;
        isSubmitting?: boolean;
        showBottomActions?: boolean;
        formId?: string;
        onStageChange?: (stage: string) => void;
        onSubmit: (data: {
            code: string;
            document_type: string;
            document_number: string;
            first_name: string;
            last_name: string;
            birth_date: string;
            gender: string;
            address: string;
            phone: string;
            email: string;
            guardian_name?: string;
            guardian_relationship?: string;
            guardian_phone?: string;
            guardian_document_number?: string;
            guardian_email?: string;
            photo: File | null;
            remove_photo?: boolean;
            classroom_id?: string;
            school_year_id?: string;
            enrolled_at?: string;
        }) => void;
    } = $props();

    type TabId = 'personal' | 'family' | 'academic' | 'payments';
    let activeTab = $state<TabId>('personal');

    // Primary student fields (persisted to backend)
    let code = $state(student?.code || suggestedCode || '');
    let editingCode = $state(false);
    let documentType = $state(student?.document_type || 'DNI');
    let documentNumber = $state(student?.document_number || '');
    let firstName = $state(student?.first_name || '');
    let lastName = $state(student?.last_name || '');
    let birthDate = $state(
        student?.birth_date ? String(student.birth_date).slice(0, 10) : '',
    );
    let gender = $state(student?.gender || 'FEMALE');
    let address = $state(student?.address || '');
    let phone = $state(student?.phone || '');
    let email = $state(student?.email ? student.email.toLowerCase() : '');

    // Photo state
    let photoFileInput = $state<HTMLInputElement | null>(null);
    let photoFile = $state<File | null>(null);
    let photoPreview = $state<string | null>(student?.photo_url ?? null);
    let removePhoto = $state(false);

    // Enrollment fields (persisted to backend)
    const initialClassroom = student?.current_enrollment?.classroom;
    let selectedLevelId = $state(
        initialClassroom?.educational_level_id
            ? String(initialClassroom.educational_level_id)
            : formData.educational_levels[0]
              ? String(formData.educational_levels[0].id)
              : '',
    );
    let selectedClassroomId = $state(
        initialClassroom?.id ? String(initialClassroom.id) : '',
    );
    let selectedYearId = $state(
        student?.current_enrollment?.school_year_id
            ? String(student.current_enrollment.school_year_id)
            : formData.active_year
              ? String(formData.active_year.id)
              : '',
    );
    let enrolledAt = $state(
        student?.current_enrollment?.enrolled_at
            ? String(student.current_enrollment.enrolled_at).slice(0, 10)
            : new Date().toISOString().slice(0, 10),
    );
    let enrollmentCondition = $state('REGULAR_INGRESANTE');

    // Extended Personal & Medical UI fields
    let birthCountry = $state('Perú');
    let nationality = $state('Peruana');
    let department = $state('Lima');
    let province = $state('Lima Metrop.');
    let district = $state('');
    let nativeLanguage = $state('Castellano');
    let religion = $state('Católica');
    let bloodGroup = $state('O Rh (+)');
    let healthInsurance = $state('SIS Escolar (MINSA)');
    let medicalAllergies = $state('');
    let emergencyPhone = $state(student?.guardian_phone || '');
    let clinicalContact = $state('');

    // Family / Guardians table (primary legal guardian syncs to backend guardian_* fields)
    let familyMembers = $state<FamilyMember[]>(
        student?.guardian_name
            ? [
                  {
                      id: 1,
                      relationship: student.guardian_relationship || 'MADRE',
                      fullName: student.guardian_name,
                      documentNumber: student.guardian_document_number || '',
                      phone: student.guardian_phone || '',
                      email: student.guardian_email || '',
                      occupation: '',
                      isLegalGuardian: true,
                      isFinancialGuardian: true,
                  },
              ]
            : [],
    );

    let showFamilyForm = $state(familyMembers.length === 0);
    let editingFamilyId = $state<number | null>(null);
    let famRelationship = $state('PADRE');
    let famFullName = $state('');
    let famDocNumber = $state('');
    let famPhone = $state('');
    let famEmail = $state('');
    let famOccupation = $state('');
    let famIsLegal = $state(true);
    let famIsFinancial = $state(true);

    // Academic History & SIAGIE UI fields
    let originModularCode = $state('');
    let originSchoolName = $state('');
    let lastGradeCompleted = $state('');
    let previousFinalStatus = $state('PROMOVIDO (AD / A)');
    let mineduVerified = $state(false);
    let requiredDocs = $state([
        {
            key: 'cert',
            label: 'Certificado Oficial de Estudios (Firma Digital)',
            meta: 'PDF requerido',
            checked: true,
        },
        {
            key: 'constancia',
            label: `Constancia de Matrícula SIAGIE`,
            meta: 'PDF requerido',
            checked: true,
        },
        {
            key: 'fum',
            label: 'Ficha Única de Matrícula (FUM)',
            meta: 'PDF requerido',
            checked: true,
        },
        {
            key: 'dni',
            label: 'Copia de DNI del Estudiante y Apoderado',
            meta: 'JPG / PDF',
            checked: Boolean(student?.document_number),
        },
    ]);

    // Payment & Services UI state
    let enrollmentFeePaid = $state(true);
    let canteenEnabled = $state(false);
    let transportEnabled = $state(false);

    const activeYearName = $derived(
        formData.school_years.find((y) => String(y.id) === selectedYearId)
            ?.name ??
            formData.active_year?.name ??
            String(new Date().getFullYear()),
    );

    const availableClassrooms = $derived.by(() => {
        if (!selectedLevelId) {
            return formData.educational_levels.flatMap(
                (l) => l.classrooms || [],
            );
        }
        return (
            formData.educational_levels.find(
                (l) => String(l.id) === selectedLevelId,
            )?.classrooms || []
        );
    });

    const isDocumentValid = $derived.by(() => {
        const val = documentNumber.trim();
        if (!val) return false;
        if (documentType === 'DNI') return /^\d{8}$/.test(val);
        return val.length >= 6;
    });

    const checkedDocsCount = $derived(
        requiredDocs.filter((d) => d.checked).length,
    );

    $effect(() => {
        if (
            errors.first_name ||
            errors.last_name ||
            errors.document_number ||
            errors.birth_date ||
            errors.address ||
            errors.email ||
            errors.phone
        ) {
            activeTab = 'personal';
        } else if (
            errors.guardian_name ||
            errors.guardian_phone ||
            errors.guardian_document_number ||
            errors.guardian_email
        ) {
            activeTab = 'family';
        } else if (
            errors.classroom_id ||
            errors.school_year_id ||
            errors.enrolled_at
        ) {
            activeTab = 'academic';
        }
    });

    $effect(() => {
        onStageChange?.(selectedClassroomId ? 'OFFICIAL' : 'PRE_ENROLLED');
    });

    function formatDisplayCase(value?: string | null): string {
        if (!value) return '';
        return value
            .toLowerCase()
            .replace(/(^|\s)\S/g, (char) => char.toUpperCase());
    }

    function handlePhotoSelected(e: Event) {
        const input = e.target as HTMLInputElement;
        const file = input.files?.[0];
        if (!file) return;
        photoFile = file;
        removePhoto = false;
        const reader = new FileReader();
        reader.onload = () => {
            photoPreview = typeof reader.result === 'string' ? reader.result : null;
        };
        reader.readAsDataURL(file);
    }

    function clearPhoto() {
        photoFile = null;
        photoPreview = null;
        removePhoto = true;
        if (photoFileInput) photoFileInput.value = '';
    }

    function openAddFamilyForm() {
        editingFamilyId = null;
        famRelationship = familyMembers.length === 0 ? 'PADRE' : 'MADRE';
        famFullName = '';
        famDocNumber = '';
        famPhone = '';
        famEmail = '';
        famOccupation = '';
        famIsLegal = true;
        famIsFinancial = familyMembers.length === 0;
        showFamilyForm = true;
    }

    function openEditFamilyForm(member: FamilyMember) {
        editingFamilyId = member.id;
        famRelationship = member.relationship;
        famFullName = member.fullName;
        famDocNumber = member.documentNumber;
        famPhone = member.phone;
        famEmail = member.email;
        famOccupation = member.occupation;
        famIsLegal = member.isLegalGuardian;
        famIsFinancial = member.isFinancialGuardian;
        showFamilyForm = true;
    }

    function saveFamilyMember() {
        if (!famFullName.trim()) return;

        if (editingFamilyId !== null) {
            familyMembers = familyMembers.map((m) =>
                m.id === editingFamilyId
                    ? {
                          ...m,
                          relationship: famRelationship,
                          fullName: famFullName.trim(),
                          documentNumber: famDocNumber.trim(),
                          phone: famPhone.trim(),
                          email: famEmail.trim().toLowerCase(),
                          occupation: famOccupation.trim(),
                          isLegalGuardian: famIsLegal,
                          isFinancialGuardian: famIsFinancial,
                      }
                    : m,
            );
        } else {
            const nextId =
                familyMembers.reduce((max, m) => Math.max(max, m.id), 0) + 1;
            familyMembers = [
                ...familyMembers,
                {
                    id: nextId,
                    relationship: famRelationship,
                    fullName: famFullName.trim(),
                    documentNumber: famDocNumber.trim(),
                    phone: famPhone.trim(),
                    email: famEmail.trim().toLowerCase(),
                    occupation: famOccupation.trim(),
                    isLegalGuardian: famIsLegal,
                    isFinancialGuardian: famIsFinancial,
                },
            ];
        }

        if (!emergencyPhone && famPhone.trim()) {
            emergencyPhone = famPhone.trim();
        }

        showFamilyForm = false;
        editingFamilyId = null;
    }

    function removeFamilyMember(id: number) {
        familyMembers = familyMembers.filter((m) => m.id !== id);
    }

    function resolvePrimaryGuardian(): FamilyMember | null {
        if (familyMembers.length > 0) {
            return (
                familyMembers.find((m) => m.isLegalGuardian) ??
                familyMembers[0]
            );
        }
        if (famFullName.trim()) {
            return {
                id: 0,
                relationship: famRelationship,
                fullName: famFullName.trim(),
                documentNumber: famDocNumber.trim(),
                phone: famPhone.trim(),
                email: famEmail.trim().toLowerCase(),
                occupation: famOccupation.trim(),
                isLegalGuardian: famIsLegal,
                isFinancialGuardian: famIsFinancial,
            };
        }
        return null;
    }

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        const primaryGuardian = resolvePrimaryGuardian();

        onSubmit({
            code: code.trim().toUpperCase(),
            document_type: documentType.toUpperCase(),
            document_number: documentNumber.trim().toUpperCase(),
            first_name: firstName.trim().toUpperCase(),
            last_name: lastName.trim().toUpperCase(),
            birth_date: birthDate,
            gender: gender.toUpperCase(),
            address: address.trim().toUpperCase(),
            phone: (phone || emergencyPhone).trim().toUpperCase(),
            email: email.trim().toLowerCase(),
            guardian_name: primaryGuardian?.fullName.toUpperCase() || '',
            guardian_relationship:
                primaryGuardian?.relationship.toUpperCase() || '',
            guardian_phone: primaryGuardian?.phone.toUpperCase() || '',
            guardian_document_number:
                primaryGuardian?.documentNumber.toUpperCase() || '',
            guardian_email: primaryGuardian?.email.toLowerCase() || '',
            photo: photoFile,
            remove_photo: removePhoto,
            classroom_id: selectedClassroomId || undefined,
            school_year_id: selectedYearId || undefined,
            enrolled_at: enrolledAt || undefined,
        });
    }
</script>

<form
    id={formId}
    onsubmit={handleSubmit}
    class="overflow-hidden rounded-[8px] border border-[#e2e6ef] bg-white shadow-[0_2px_10px_rgba(15,23,42,0.05)] dark:border-neutral-800 dark:bg-neutral-900"
>
    <div class="p-5 md:p-6">
        <!-- Top Sheet Section: Photo + Identity + 4 Smart Stat Buttons -->
        <div
            class="grid grid-cols-1 gap-5 lg:grid-cols-[136px_minmax(0,1fr)_224px]"
        >
            <!-- Left: Photo Carnet Upload -->
            <div class="flex flex-col items-center">
                <input
                    bind:this={photoFileInput}
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="hidden"
                    onchange={handlePhotoSelected}
                />
                <div
                    role="button"
                    tabindex="0"
                    onclick={() => photoFileInput?.click()}
                    onkeydown={(e) =>
                        e.key === 'Enter' && photoFileInput?.click()}
                    class="group relative flex h-36 w-32 cursor-pointer flex-col items-center justify-center overflow-hidden rounded-[6px] border border-dashed border-[#cbd5e1] bg-[#eef2f6] text-center transition hover:border-[#714B67] dark:border-neutral-700 dark:bg-neutral-800"
                >
                    {#if photoPreview}
                        <img
                            src={photoPreview}
                            alt="Foto carnet del estudiante"
                            class="h-full w-full object-cover"
                        />
                        <button
                            type="button"
                            onclick={(e) => {
                                e.stopPropagation();
                                clearPhoto();
                            }}
                            title="Quitar foto"
                            class="absolute top-1.5 right-1.5 inline-flex h-6 w-6 items-center justify-center rounded-full bg-black/65 text-white opacity-0 transition group-hover:opacity-100"
                        >
                            <X class="h-3.5 w-3.5" />
                        </button>
                    {:else}
                        <Camera
                            class="mb-2 h-6 w-6 text-[#64748b] transition group-hover:text-[#714B67]"
                        />
                        <span
                            class="px-2 text-[11px] font-semibold text-[#475569] dark:text-neutral-300"
                        >
                            Subir Foto Carnet
                        </span>
                        <span class="mt-0.5 text-[10px] text-[#94a3b8]">
                            JPG/PNG máx 2MB
                        </span>
                    {/if}
                </div>
                {#if errors.photo}
                    <p class="mt-1.5 text-center text-[11px] text-rose-600">
                        {errors.photo}
                    </p>
                {/if}
            </div>

            <!-- Center: Code + Name + Document + Birth Date -->
            <div class="min-w-0 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    {#if editingCode}
                        <input
                            type="text"
                            bind:value={code}
                            onblur={() => (editingCode = false)}
                            onkeydown={(e) =>
                                e.key === 'Enter' && (editingCode = false)}
                            placeholder="ALU-2026-00001"
                            class="w-40 rounded-[4px] border border-[#714B67] bg-white px-2 py-0.5 font-mono text-[11px] font-bold text-[#334155] uppercase focus:outline-none dark:bg-neutral-800 dark:text-white"
                        />
                    {:else}
                        <button
                            type="button"
                            onclick={() => (editingCode = true)}
                            title="Clic para editar código modular"
                            class="rounded-[4px] bg-[#eef0f7] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#4b5563] transition hover:bg-[#e2e6f3] dark:bg-neutral-800 dark:text-neutral-200"
                        >
                            {code || suggestedCode || 'AUTO-GENERADO'}
                        </button>
                    {/if}

                    {#if selectedClassroomId}
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#d1f5f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#0f766e] dark:bg-teal-950/60 dark:text-teal-300"
                        >
                            <span
                                class="h-1.5 w-1.5 rounded-full bg-[#14b8a6]"
                            ></span>
                            <span>Matrícula Oficial Confirmada</span>
                        </span>
                    {:else}
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#fef3c7] px-2.5 py-0.5 text-[11px] font-semibold text-[#92400e] dark:bg-amber-950/60 dark:text-amber-300"
                        >
                            <span
                                class="h-1.5 w-1.5 rounded-full bg-[#f59e0b]"
                            ></span>
                            <span>Pre-Registro (Sin Aula Asignada)</span>
                        </span>
                    {/if}
                    {#if errors.code}
                        <span class="text-[11px] text-rose-600">
                            {errors.code}
                        </span>
                    {/if}
                </div>

                <!-- Large Name Inputs (Nombres & Apellidos) -->
                <div>
                    <p
                        class="mb-1 text-[10.5px] font-bold tracking-wide text-[#64748b] uppercase dark:text-neutral-400"
                    >
                        Nombre Completo del Estudiante *
                    </p>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <div>
                            <input
                                id="student-first-name"
                                type="text"
                                required
                                bind:value={firstName}
                                placeholder="Nombres (ej. Sofía Valentina)"
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-3 py-2 text-lg font-bold text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                            {#if errors.first_name}
                                <p class="mt-0.5 text-[11px] text-rose-600">
                                    {errors.first_name}
                                </p>
                            {/if}
                        </div>
                        <div>
                            <input
                                id="student-last-name"
                                type="text"
                                required
                                bind:value={lastName}
                                placeholder="Apellidos (ej. Huamán Benavides)"
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-3 py-2 text-lg font-bold text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                            {#if errors.last_name}
                                <p class="mt-0.5 text-[11px] text-rose-600">
                                    {errors.last_name}
                                </p>
                            {/if}
                        </div>
                    </div>
                </div>

                <!-- Document Type, Document Number, Birth Date -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label
                            for="student-doc-type"
                            class="mb-1 block text-[11px] font-medium text-[#64748b] dark:text-neutral-400"
                        >
                            Tipo Documento
                        </label>
                        <select
                            id="student-doc-type"
                            bind:value={documentType}
                            class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                        >
                            <option value="DNI">
                                DNI (Nacional de Identidad)
                            </option>
                            <option value="CE">
                                CE (Carnet de Extranjería)
                            </option>
                            <option value="PASAPORTE">Pasaporte</option>
                            <option value="OTRO">Otro Documento</option>
                        </select>
                    </div>

                    <div>
                        <label
                            for="student-doc-number"
                            class="mb-1 block text-[11px] font-medium text-[#64748b] dark:text-neutral-400"
                        >
                            N° Documento *
                        </label>
                        <div class="relative">
                            <input
                                id="student-doc-number"
                                type="text"
                                bind:value={documentNumber}
                                placeholder="72849103"
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] py-2 pr-8 pl-2.5 font-mono text-xs font-semibold text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                            {#if isDocumentValid}
                                <CheckCircle2
                                    class="pointer-events-none absolute top-1/2 right-2.5 h-3.5 w-3.5 -translate-y-1/2 text-[#00A09D]"
                                />
                            {/if}
                        </div>
                        {#if errors.document_number}
                            <p class="mt-0.5 text-[11px] text-rose-600">
                                {errors.document_number}
                            </p>
                        {/if}
                    </div>

                    <div>
                        <label
                            for="student-birth-date"
                            class="mb-1 block text-[11px] font-medium text-[#64748b] dark:text-neutral-400"
                        >
                            Fecha Nacimiento
                        </label>
                        <input
                            id="student-birth-date"
                            type="date"
                            bind:value={birthDate}
                            class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                        />
                        {#if errors.birth_date}
                            <p class="mt-0.5 text-[11px] text-rose-600">
                                {errors.birth_date}
                            </p>
                        {/if}
                    </div>
                </div>
            </div>

            <!-- Right: 4 Odoo Smart Stat Buttons -->
            <div class="flex flex-col gap-1.5">
                <button
                    type="button"
                    onclick={() => (activeTab = 'academic')}
                    class="flex cursor-pointer items-center justify-between rounded-[5px] border border-[#e5e7eb] bg-[#f8fafc] px-3 py-2 text-left transition hover:border-[#714B67]/50 hover:bg-[#f4edf2]/40 dark:border-neutral-800 dark:bg-neutral-800/60"
                >
                    <div class="flex items-center gap-2.5">
                        <ShieldCheck
                            class="h-4 w-4 shrink-0 text-[#00A09D]"
                        />
                        <div class="min-w-0">
                            <p
                                class="flex items-center gap-1 text-[11.5px] font-bold text-[#0f766e] dark:text-teal-300"
                            >
                                <span
                                    class="h-1.5 w-1.5 rounded-full bg-[#14b8a6]"
                                ></span>
                                <span>
                                    {selectedClassroomId
                                        ? 'Matriculado'
                                        : 'Pre-Registro'}
                                </span>
                            </p>
                            <p class="text-[10px] text-[#64748b]">
                                Homologado SIAGIE
                            </p>
                        </div>
                    </div>
                    <ChevronRight class="h-3.5 w-3.5 text-[#cbd5e1]" />
                </button>

                <button
                    type="button"
                    onclick={() => (activeTab = 'academic')}
                    class="flex cursor-pointer items-center justify-between rounded-[5px] border border-[#e5e7eb] bg-[#f8fafc] px-3 py-2 text-left transition hover:border-[#714B67]/50 hover:bg-[#f4edf2]/40 dark:border-neutral-800 dark:bg-neutral-800/60"
                >
                    <div class="flex items-center gap-2.5">
                        <CalendarCheck
                            class="h-4 w-4 shrink-0 text-[#714B67]"
                        />
                        <div class="min-w-0">
                            <p
                                class="text-[11.5px] font-bold text-[#111827] dark:text-white"
                            >
                                100% Asistencia
                            </p>
                            <p class="text-[10px] text-[#64748b]">
                                0 Inasistencias Prev.
                            </p>
                        </div>
                    </div>
                    <ChevronRight class="h-3.5 w-3.5 text-[#cbd5e1]" />
                </button>

                <button
                    type="button"
                    onclick={() => (activeTab = 'payments')}
                    class="flex cursor-pointer items-center justify-between rounded-[5px] border border-[#e5e7eb] bg-[#f8fafc] px-3 py-2 text-left transition hover:border-[#714B67]/50 hover:bg-[#f4edf2]/40 dark:border-neutral-800 dark:bg-neutral-800/60"
                >
                    <div class="flex items-center gap-2.5">
                        <Wallet class="h-4 w-4 shrink-0 text-[#00A09D]" />
                        <div class="min-w-0">
                            <p
                                class="text-[11.5px] font-bold text-[#111827] dark:text-white"
                            >
                                {enrollmentFeePaid
                                    ? 'Matrícula Pagada'
                                    : 'Matrícula Pendiente'}
                            </p>
                            <p class="text-[10px] text-[#64748b]">
                                Año {activeYearName}
                            </p>
                        </div>
                    </div>
                    <ChevronRight class="h-3.5 w-3.5 text-[#cbd5e1]" />
                </button>

                <button
                    type="button"
                    onclick={() => (activeTab = 'academic')}
                    class="flex cursor-pointer items-center justify-between rounded-[5px] border border-[#e5e7eb] bg-[#f8fafc] px-3 py-2 text-left transition hover:border-[#714B67]/50 hover:bg-[#f4edf2]/40 dark:border-neutral-800 dark:bg-neutral-800/60"
                >
                    <div class="flex items-center gap-2.5">
                        <Paperclip class="h-4 w-4 shrink-0 text-[#64748b]" />
                        <div class="min-w-0">
                            <p
                                class="text-[11.5px] font-bold text-[#111827] dark:text-white"
                            >
                                {checkedDocsCount} Archivos
                            </p>
                            <p class="text-[10px] text-[#64748b]">
                                DNI, FUM, Cert.
                            </p>
                        </div>
                    </div>
                    <ChevronRight class="h-3.5 w-3.5 text-[#cbd5e1]" />
                </button>
            </div>
        </div>

        <!-- Middle Strip: Sexo / Nivel Académico / Grado & Sección Destino / Condición de Matrícula -->
        <div
            class="mt-5 grid grid-cols-1 gap-3.5 rounded-[6px] border border-[#e5e7eb] bg-[#f8fafc] p-3.5 md:grid-cols-2 lg:grid-cols-4 dark:border-neutral-800 dark:bg-neutral-800/50"
        >
            <div>
                <span
                    class="mb-1.5 block text-[11px] font-medium text-[#64748b] dark:text-neutral-400"
                >
                    Sexo / Género
                </span>
                <div class="flex items-center gap-4 pt-1">
                    <label
                        class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-[#111827] dark:text-neutral-200"
                    >
                        <input
                            type="radio"
                            name="gender"
                            value="FEMALE"
                            bind:group={gender}
                            class="h-3.5 w-3.5 accent-[#2563eb]"
                        />
                        <span>Femenino</span>
                    </label>
                    <label
                        class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-[#111827] dark:text-neutral-200"
                    >
                        <input
                            type="radio"
                            name="gender"
                            value="MALE"
                            bind:group={gender}
                            class="h-3.5 w-3.5 accent-[#2563eb]"
                        />
                        <span>Masculino</span>
                    </label>
                </div>
            </div>

            <div>
                <label
                    for="student-level"
                    class="mb-1 block text-[11px] font-medium text-[#64748b] dark:text-neutral-400"
                >
                    Nivel Académico (EBR) *
                </label>
                <select
                    id="student-level"
                    bind:value={selectedLevelId}
                    onchange={() => (selectedClassroomId = '')}
                    class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                >
                    <option value="">Todos los niveles</option>
                    {#each formData.educational_levels as lvl (lvl.id)}
                        <option value={String(lvl.id)}>
                            {formatDisplayCase(lvl.name)}
                        </option>
                    {/each}
                </select>
            </div>

            <div>
                <label
                    for="student-classroom"
                    class="mb-1 block text-[11px] font-medium text-[#64748b] dark:text-neutral-400"
                >
                    Grado &amp; Sección Destino *
                </label>
                <select
                    id="student-classroom"
                    bind:value={selectedClassroomId}
                    class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                >
                    <option value="">Sin asignar (solo registro)</option>
                    {#each availableClassrooms as cls (cls.id)}
                        <option value={String(cls.id)}>
                            {cls.grade} · Sección "{cls.section}"{cls.shift
                                ? ` (${formatDisplayCase(cls.shift.name)})`
                                : ''}
                        </option>
                    {/each}
                </select>
                {#if errors.classroom_id}
                    <p class="mt-0.5 text-[11px] text-rose-600">
                        {errors.classroom_id}
                    </p>
                {/if}
            </div>

            <div>
                <label
                    for="student-condition"
                    class="mb-1 block text-[11px] font-medium text-[#64748b] dark:text-neutral-400"
                >
                    Condición de Matrícula *
                </label>
                <select
                    id="student-condition"
                    bind:value={enrollmentCondition}
                    class="w-full rounded-[4px] border border-[#e2e8f0] bg-white px-2.5 py-1.5 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                >
                    <option value="REGULAR_INGRESANTE">
                        Regular (Ingresante)
                    </option>
                    <option value="REGULAR_CONTINUIDAD">
                        Regular (Continuidad)
                    </option>
                    <option value="TRASLADO">Traslado</option>
                    <option value="BECA">Beca / Convenio</option>
                </select>
            </div>
        </div>

        <!-- 4-Tab Notebook Header -->
        <div
            class="mt-5 flex items-center gap-1 overflow-x-auto rounded-t-[6px] border-b border-[#e2e6ef] bg-[#f1f5f9] px-1.5 pt-1.5 dark:border-neutral-800 dark:bg-neutral-800/70"
            role="tablist"
        >
            <button
                type="button"
                role="tab"
                aria-selected={activeTab === 'personal'}
                onclick={() => (activeTab = 'personal')}
                class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-t-[5px] px-3.5 py-2 text-xs font-semibold transition {activeTab ===
                'personal'
                    ? '-mb-px border border-b-white border-[#e2e6ef] bg-white text-[#111827] dark:border-neutral-700 dark:border-b-neutral-900 dark:bg-neutral-900 dark:text-white'
                    : 'text-[#64748b] hover:text-[#111827] dark:text-neutral-400 dark:hover:text-white'}"
            >
                <IdCard class="h-3.5 w-3.5" />
                <span>Datos Personales y Residencia</span>
            </button>

            <button
                type="button"
                role="tab"
                aria-selected={activeTab === 'family'}
                onclick={() => (activeTab = 'family')}
                class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-t-[5px] px-3.5 py-2 text-xs font-semibold transition {activeTab ===
                'family'
                    ? '-mb-px border border-b-white border-[#e2e6ef] bg-white text-[#111827] dark:border-neutral-700 dark:border-b-neutral-900 dark:bg-neutral-900 dark:text-white'
                    : 'text-[#64748b] hover:text-[#111827] dark:text-neutral-400 dark:hover:text-white'}"
            >
                <Users class="h-3.5 w-3.5" />
                <span>Apoderados &amp; Padres</span>
                <span
                    class="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-[#00A09D] px-1 text-[10px] font-bold text-white"
                >
                    {familyMembers.length}
                </span>
            </button>

            <button
                type="button"
                role="tab"
                aria-selected={activeTab === 'academic'}
                onclick={() => (activeTab = 'academic')}
                class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-t-[5px] px-3.5 py-2 text-xs font-semibold transition {activeTab ===
                'academic'
                    ? '-mb-px border border-b-white border-[#e2e6ef] bg-white text-[#111827] dark:border-neutral-700 dark:border-b-neutral-900 dark:bg-neutral-900 dark:text-white'
                    : 'text-[#64748b] hover:text-[#111827] dark:text-neutral-400 dark:hover:text-white'}"
            >
                <FileCheck2 class="h-3.5 w-3.5" />
                <span>Historial Académico &amp; SIAGIE</span>
            </button>

            <button
                type="button"
                role="tab"
                aria-selected={activeTab === 'payments'}
                onclick={() => (activeTab = 'payments')}
                class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-t-[5px] px-3.5 py-2 text-xs font-semibold transition {activeTab ===
                'payments'
                    ? '-mb-px border border-b-white border-[#e2e6ef] bg-white text-[#111827] dark:border-neutral-700 dark:border-b-neutral-900 dark:bg-neutral-900 dark:text-white'
                    : 'text-[#64748b] hover:text-[#111827] dark:text-neutral-400 dark:hover:text-white'}"
            >
                <CreditCard class="h-3.5 w-3.5" />
                <span>Compromisos de Pago &amp; Servicios</span>
            </button>
        </div>

        <!-- TAB 1: Datos Personales y Residencia -->
        {#if activeTab === 'personal'}
            <div class="grid grid-cols-1 gap-6 pt-5 lg:grid-cols-2">
                <!-- Left: Ubicación, Nacimiento y Procedencia -->
                <div class="space-y-3.5">
                    <h3
                        class="flex items-center gap-1.5 border-b border-[#eef0f5] pb-2 text-[11px] font-bold tracking-wide text-[#475569] uppercase dark:border-neutral-800 dark:text-neutral-300"
                    >
                        <MapPin class="h-3.5 w-3.5 text-[#714B67]" />
                        <span>Ubicación, Nacimiento y Procedencia</span>
                    </h3>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label
                                for="birth-country"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                País de Nacimiento
                            </label>
                            <input
                                id="birth-country"
                                type="text"
                                bind:value={birthCountry}
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                        </div>
                        <div>
                            <label
                                for="nationality"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Nacionalidad
                            </label>
                            <input
                                id="nationality"
                                type="text"
                                bind:value={nationality}
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5">
                        <div>
                            <label
                                for="department"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Departamento
                            </label>
                            <input
                                id="department"
                                type="text"
                                bind:value={department}
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                        </div>
                        <div>
                            <label
                                for="province"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Provincia
                            </label>
                            <input
                                id="province"
                                type="text"
                                bind:value={province}
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                        </div>
                        <div>
                            <label
                                for="district"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Distrito Domicilio
                            </label>
                            <input
                                id="district"
                                type="text"
                                bind:value={district}
                                placeholder="San Juan de Lurigancho"
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                        </div>
                    </div>

                    <div>
                        <label
                            for="student-address"
                            class="mb-1 block text-[11px] font-medium text-[#64748b]"
                        >
                            Dirección Actual Domiciliaria *
                        </label>
                        <input
                            id="student-address"
                            type="text"
                            bind:value={address}
                            placeholder="Av. Las Flores de Primavera 1248, Urb. San Carlos"
                            class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                        />
                        {#if errors.address}
                            <p class="mt-0.5 text-[11px] text-rose-600">
                                {errors.address}
                            </p>
                        {/if}
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label
                                for="student-phone"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Teléfono / Celular
                            </label>
                            <input
                                id="student-phone"
                                type="text"
                                bind:value={phone}
                                placeholder="984 123 891"
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                        </div>
                        <div>
                            <label
                                for="student-email"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Correo Electrónico
                            </label>
                            <input
                                id="student-email"
                                type="email"
                                bind:value={email}
                                placeholder="estudiante@colegio.edu.pe"
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                            {#if errors.email}
                                <p class="mt-0.5 text-[11px] text-rose-600">
                                    {errors.email}
                                </p>
                            {/if}
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label
                                for="native-language"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Lengua Materna
                            </label>
                            <select
                                id="native-language"
                                bind:value={nativeLanguage}
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            >
                                <option value="Castellano">Castellano</option>
                                <option value="Quechua">Quechua</option>
                                <option value="Aymara">Aymara</option>
                                <option value="Inglés">Inglés</option>
                                <option value="Otra">Otra</option>
                            </select>
                        </div>
                        <div>
                            <label
                                for="religion"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Confesión Religiosa
                            </label>
                            <select
                                id="religion"
                                bind:value={religion}
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            >
                                <option value="Católica">Católica</option>
                                <option value="Cristiana / Evangélica">
                                    Cristiana / Evangélica
                                </option>
                                <option value="Exonerado">
                                    Exoneración Formación Religiosa
                                </option>
                                <option value="Otra">Otra</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Right: Condición Médica & Protocolo de Urgencia -->
                <div class="space-y-3.5">
                    <h3
                        class="flex items-center gap-1.5 border-b border-[#eef0f5] pb-2 text-[11px] font-bold tracking-wide text-[#475569] uppercase dark:border-neutral-800 dark:text-neutral-300"
                    >
                        <HeartPulse class="h-3.5 w-3.5 text-[#714B67]" />
                        <span>Condición Médica &amp; Protocolo de Urgencia</span>
                    </h3>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label
                                for="blood-group"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Grupo Sanguíneo &amp; Rh
                            </label>
                            <select
                                id="blood-group"
                                bind:value={bloodGroup}
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-semibold text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            >
                                <option value="O Rh (+)">O Rh (+)</option>
                                <option value="O Rh (-)">O Rh (-)</option>
                                <option value="A Rh (+)">A Rh (+)</option>
                                <option value="A Rh (-)">A Rh (-)</option>
                                <option value="B Rh (+)">B Rh (+)</option>
                                <option value="AB Rh (+)">AB Rh (+)</option>
                                <option value="Por confirmar">
                                    Por confirmar
                                </option>
                            </select>
                        </div>
                        <div>
                            <label
                                for="health-insurance"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Seguro de Salud Vigente
                            </label>
                            <select
                                id="health-insurance"
                                bind:value={healthInsurance}
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            >
                                <option value="SIS Escolar (MINSA)">
                                    SIS Escolar (MINSA)
                                </option>
                                <option value="EsSalud">EsSalud</option>
                                <option value="Seguro Privado">
                                    Seguro Privado / EPS
                                </option>
                                <option value="Sin seguro">Sin seguro</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label
                            for="medical-allergies"
                            class="mb-1 block text-[11px] font-medium text-[#64748b]"
                        >
                            Alergias / Condiciones Médicas Restrictivas
                        </label>
                        <input
                            id="medical-allergies"
                            type="text"
                            bind:value={medicalAllergies}
                            placeholder="Ninguna alergia alimentaria ni farmacológica reportada. Apto para Educación Física."
                            class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label
                                for="emergency-phone"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Teléfono Inmediato de Emergencia
                            </label>
                            <input
                                id="emergency-phone"
                                type="text"
                                bind:value={emergencyPhone}
                                placeholder="+51 984 123 891"
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 font-mono text-xs font-bold text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                        </div>
                        <div>
                            <label
                                for="clinical-contact"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Contacto Clínico / Pediatra
                            </label>
                            <input
                                id="clinical-contact"
                                type="text"
                                bind:value={clinicalContact}
                                placeholder="Dr. Morales (Pediatra de Cabecera)"
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                        </div>
                    </div>

                    <div
                        class="flex items-start gap-2 rounded-[5px] border border-[#e2e8f0] bg-[#f8fafc] p-3 text-[11px] leading-relaxed text-[#475569] dark:border-neutral-800 dark:bg-neutral-800/60 dark:text-neutral-300"
                    >
                        <Info
                            class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#00A09D]"
                        />
                        <span>
                            El protocolo del colegio autoriza únicamente
                            administración de primeros auxilios con
                            consentimiento expreso del apoderado titular.
                        </span>
                    </div>
                </div>
            </div>
        {/if}

        <!-- TAB 2: Apoderados & Padres -->
        {#if activeTab === 'family'}
            <div class="space-y-4 pt-5">
                <div class="flex items-center justify-between gap-2">
                    <h3
                        class="text-sm font-bold text-[#111827] dark:text-white"
                    >
                        Núcleo Familiar y Apoderados Legales
                    </h3>
                    <button
                        type="button"
                        onclick={openAddFamilyForm}
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-[#f8fafc] px-3 py-1.5 text-xs font-semibold text-[#334155] transition hover:border-[#714B67] hover:text-[#714B67] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                    >
                        <UserPlus class="h-3.5 w-3.5" />
                        <span>Agregar Familiar</span>
                    </button>
                </div>

                {#if showFamilyForm}
                    <div
                        class="rounded-[6px] border border-[#d8dce8] bg-[#f8fafc] p-4 dark:border-neutral-700 dark:bg-neutral-800/60"
                    >
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label
                                    for="fam-rel"
                                    class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                >
                                    Parentesco
                                </label>
                                <select
                                    id="fam-rel"
                                    bind:value={famRelationship}
                                    class="w-full rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                >
                                    <option value="PADRE">Padre</option>
                                    <option value="MADRE">Madre</option>
                                    <option value="APODERADO">Apoderado</option>
                                    <option value="TUTOR">Tutor Legal</option>
                                    <option value="ABUELO/A">Abuelo/a</option>
                                    <option value="HERMANO/A">Hermano/a</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label
                                    for="fam-name"
                                    class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                >
                                    Apellidos y Nombres *
                                </label>
                                <input
                                    id="fam-name"
                                    type="text"
                                    bind:value={famFullName}
                                    placeholder="Juan Carlos Huamán Quispe"
                                    class="w-full rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                />
                            </div>
                            <div>
                                <label
                                    for="fam-dni"
                                    class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                >
                                    DNI / CE
                                </label>
                                <input
                                    id="fam-dni"
                                    type="text"
                                    bind:value={famDocNumber}
                                    placeholder="42198034"
                                    class="w-full rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1.5 font-mono text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                />
                            </div>
                            <div>
                                <label
                                    for="fam-phone"
                                    class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                >
                                    Teléfono Celular
                                </label>
                                <input
                                    id="fam-phone"
                                    type="text"
                                    bind:value={famPhone}
                                    placeholder="+51 984 123 891"
                                    class="w-full rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                />
                            </div>
                            <div>
                                <label
                                    for="fam-occ"
                                    class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                >
                                    Ocupación / Empleo
                                </label>
                                <input
                                    id="fam-occ"
                                    type="text"
                                    bind:value={famOccupation}
                                    placeholder="Ingeniero de Sistemas"
                                    class="w-full rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                />
                            </div>
                            <div>
                                <label
                                    for="fam-email"
                                    class="mb-1 block text-[11px] font-medium text-[#64748b]"
                                >
                                    Correo Electrónico
                                </label>
                                <input
                                    id="fam-email"
                                    type="email"
                                    bind:value={famEmail}
                                    placeholder="apoderado@correo.com"
                                    class="w-full rounded-[4px] border border-[#d1d5db] bg-white px-2.5 py-1.5 text-xs text-[#111827] dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                                />
                            </div>
                            <div
                                class="flex items-end gap-4 pb-1 sm:col-span-2"
                            >
                                <label
                                    class="inline-flex items-center gap-1.5 text-xs text-[#334155] dark:text-neutral-200"
                                >
                                    <input
                                        type="checkbox"
                                        bind:checked={famIsLegal}
                                        class="h-3.5 w-3.5 accent-[#00A09D]"
                                    />
                                    <span>Apoderado Legal</span>
                                </label>
                                <label
                                    class="inline-flex items-center gap-1.5 text-xs text-[#334155] dark:text-neutral-200"
                                >
                                    <input
                                        type="checkbox"
                                        bind:checked={famIsFinancial}
                                        class="h-3.5 w-3.5 accent-[#00A09D]"
                                    />
                                    <span>Apoderado Económico</span>
                                </label>
                            </div>
                        </div>

                        <div class="mt-3 flex items-center justify-end gap-2">
                            {#if familyMembers.length > 0}
                                <button
                                    type="button"
                                    onclick={() => (showFamilyForm = false)}
                                    class="cursor-pointer rounded-[4px] border border-[#d1d5db] bg-white px-3 py-1 text-xs font-medium text-[#475569] hover:bg-[#f1f5f9]"
                                >
                                    Cancelar
                                </button>
                            {/if}
                            <button
                                type="button"
                                onclick={saveFamilyMember}
                                disabled={!famFullName.trim()}
                                class="cursor-pointer rounded-[4px] bg-[#00A09D] px-3 py-1 text-xs font-semibold text-white hover:bg-[#008784] disabled:opacity-50"
                            >
                                {editingFamilyId !== null
                                    ? 'Actualizar Familiar'
                                    : 'Añadir a la Lista'}
                            </button>
                        </div>
                    </div>
                {/if}

                <div
                    class="overflow-x-auto rounded-[6px] border border-[#e5e7eb] dark:border-neutral-800"
                >
                    <table
                        class="w-full min-w-[720px] border-collapse text-left text-xs"
                    >
                        <thead
                            class="border-b border-[#e2e6ef] bg-[#f1f5f9] text-[10.5px] font-bold tracking-wide text-[#475569] uppercase dark:border-neutral-800 dark:bg-neutral-800 dark:text-neutral-300"
                        >
                            <tr>
                                <th class="px-3 py-2.5">Parentesco</th>
                                <th class="px-3 py-2.5">
                                    Apellidos y Nombres
                                </th>
                                <th class="px-3 py-2.5">DNI / CE</th>
                                <th class="px-3 py-2.5">Teléfono Celular</th>
                                <th class="px-3 py-2.5">Ocupación / Empleo</th>
                                <th class="px-3 py-2.5 text-center">
                                    Apoderado Legal
                                </th>
                                <th class="px-3 py-2.5 text-center">
                                    Apoderado Económico
                                </th>
                                <th class="px-3 py-2.5 text-center">
                                    Acciones
                                </th>
                            </tr>
                        </thead>
                        <tbody
                            class="divide-y divide-[#eef0f5] bg-white dark:divide-neutral-800 dark:bg-neutral-900"
                        >
                            {#each familyMembers as member (member.id)}
                                <tr
                                    class="hover:bg-[#f8fafc] dark:hover:bg-neutral-800/40"
                                >
                                    <td
                                        class="px-3 py-2.5 font-semibold text-[#111827] dark:text-white"
                                    >
                                        {formatDisplayCase(member.relationship)}
                                    </td>
                                    <td
                                        class="px-3 py-2.5 font-medium text-[#111827] dark:text-neutral-200"
                                    >
                                        {member.fullName}
                                    </td>
                                    <td
                                        class="px-3 py-2.5 font-mono text-[#334155] dark:text-neutral-300"
                                    >
                                        {member.documentNumber || '—'}
                                    </td>
                                    <td
                                        class="px-3 py-2.5 font-mono text-[#334155] dark:text-neutral-300"
                                    >
                                        {member.phone || '—'}
                                    </td>
                                    <td
                                        class="px-3 py-2.5 text-[#475569] dark:text-neutral-400"
                                    >
                                        {member.occupation || '—'}
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        {#if member.isLegalGuardian}
                                            <CheckCircle2
                                                class="mx-auto h-4 w-4 text-[#00A09D]"
                                            />
                                        {:else}
                                            <CircleX
                                                class="mx-auto h-4 w-4 text-[#cbd5e1]"
                                            />
                                        {/if}
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        {#if member.isFinancialGuardian}
                                            <CheckCircle2
                                                class="mx-auto h-4 w-4 text-[#00A09D]"
                                            />
                                        {:else}
                                            <CircleX
                                                class="mx-auto h-4 w-4 text-[#cbd5e1]"
                                            />
                                        {/if}
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        <div
                                            class="inline-flex items-center gap-1"
                                        >
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    openEditFamilyForm(member)}
                                                title="Editar familiar"
                                                class="p-1 text-[#64748b] hover:text-[#714B67]"
                                            >
                                                <Pencil class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    removeFamilyMember(
                                                        member.id,
                                                    )}
                                                title="Quitar familiar"
                                                class="p-1 text-[#64748b] hover:text-rose-600"
                                            >
                                                <Trash2 class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            {:else}
                                <tr>
                                    <td
                                        colspan="8"
                                        class="px-4 py-6 text-center text-xs text-[#64748b]"
                                    >
                                        Aún no se han agregado apoderados o
                                        padres. Complete el formulario superior
                                        y haga clic en «Añadir a la Lista».
                                    </td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>

                <!-- Convivencia Estudiantil Banner -->
                <div
                    class="flex flex-wrap items-center justify-between gap-2 rounded-[5px] border border-[#e2e8f0] bg-[#f8fafc] px-4 py-2.5 text-xs dark:border-neutral-800 dark:bg-neutral-800/60"
                >
                    <div class="flex items-center gap-2.5">
                        <Home class="h-4 w-4 text-[#714B67]" />
                        <div>
                            <p
                                class="font-semibold text-[#111827] dark:text-white"
                            >
                                Convivencia Estudiantil: Apoderados autorizados
                            </p>
                            <p class="text-[11px] text-[#64748b]">
                                Autorizados para retiro diario del estudiante al
                                finalizar la jornada de clases.
                            </p>
                        </div>
                    </div>
                    <span
                        class="rounded-[4px] bg-[#d1f5f0] px-2.5 py-1 text-[11px] font-semibold text-[#0f766e] dark:bg-teal-950/60 dark:text-teal-300"
                    >
                        Vínculo Familiar Registrado
                    </span>
                </div>
            </div>
        {/if}

        <!-- TAB 3: Historial Académico & SIAGIE -->
        {#if activeTab === 'academic'}
            <div class="grid grid-cols-1 gap-6 pt-5 lg:grid-cols-2">
                <!-- Left: Institución Educativa de Procedencia -->
                <div class="space-y-3.5">
                    <h3
                        class="text-sm font-bold text-[#111827] dark:text-white"
                    >
                        Institución Educativa de Procedencia
                    </h3>

                    <div>
                        <label
                            for="origin-modular"
                            class="mb-1 block text-[11px] font-medium text-[#64748b]"
                        >
                            Código Modular SIAGIE Origen
                        </label>
                        <div class="flex items-center gap-2">
                            <input
                                id="origin-modular"
                                type="text"
                                bind:value={originModularCode}
                                placeholder="0349281"
                                class="flex-1 rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 font-mono text-xs font-semibold text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                            <button
                                type="button"
                                onclick={() => (mineduVerified = true)}
                                class="cursor-pointer rounded-[4px] border border-[#d1d5db] bg-[#f8fafc] px-3 py-2 text-xs font-semibold text-[#334155] transition hover:border-[#00A09D] hover:text-[#0f766e] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                            >
                                {mineduVerified
                                    ? 'Verificado ✓'
                                    : 'Verificar MINEDU'}
                            </button>
                        </div>
                    </div>

                    <div>
                        <label
                            for="origin-school"
                            class="mb-1 block text-[11px] font-medium text-[#64748b]"
                        >
                            Nombre de Colegio Anterior
                        </label>
                        <input
                            id="origin-school"
                            type="text"
                            bind:value={originSchoolName}
                            placeholder="I.E. 0083 San Juan Bautista"
                            class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label
                                for="last-grade"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Último Grado Cursado
                            </label>
                            <input
                                id="last-grade"
                                type="text"
                                bind:value={lastGradeCompleted}
                                placeholder="6° Primaria (2025)"
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] placeholder:font-normal placeholder:text-[#94a3b8] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                        </div>
                        <div>
                            <label
                                for="prev-status"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Situación Final Anterior
                            </label>
                            <select
                                id="prev-status"
                                bind:value={previousFinalStatus}
                                class="w-full rounded-[4px] border border-transparent bg-[#d1f5f0]/70 px-2.5 py-2 text-xs font-bold text-[#0f766e] focus:border-[#00A09D] focus:outline-none dark:bg-teal-950/60 dark:text-teal-300"
                            >
                                <option value="PROMOVIDO (AD / A)">
                                    PROMOVIDO (AD / A)
                                </option>
                                <option value="RECUPERACIÓN">
                                    RECUPERACIÓN
                                </option>
                                <option value="INGRESANTE">INGRESANTE</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <div>
                            <label
                                for="school-year-id"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Año Escolar de Matrícula
                            </label>
                            <select
                                id="school-year-id"
                                bind:value={selectedYearId}
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            >
                                {#each formData.school_years as yr (yr.id)}
                                    <option value={String(yr.id)}>
                                        Año {yr.name}{yr.is_active
                                            ? ' (Vigente)'
                                            : ''}
                                    </option>
                                {/each}
                            </select>
                        </div>
                        <div>
                            <label
                                for="enrolled-at"
                                class="mb-1 block text-[11px] font-medium text-[#64748b]"
                            >
                                Fecha de Matrícula
                            </label>
                            <input
                                id="enrolled-at"
                                type="date"
                                bind:value={enrolledAt}
                                class="w-full rounded-[4px] border border-transparent bg-[#eef2f7] px-2.5 py-2 text-xs font-medium text-[#111827] focus:border-[#714B67] focus:bg-white focus:outline-none dark:bg-neutral-800 dark:text-white"
                            />
                        </div>
                    </div>
                </div>

                <!-- Right: Validación de Documentos Requeridos -->
                <div class="space-y-3">
                    <h3
                        class="text-sm font-bold text-[#111827] dark:text-white"
                    >
                        Validación de Documentos Requeridos
                    </h3>

                    <div class="space-y-2.5">
                        {#each requiredDocs as doc (doc.key)}
                            <label
                                class="flex cursor-pointer items-center justify-between gap-3 rounded-[6px] border px-3.5 py-3 transition {doc.checked
                                    ? 'border-[#b3e5e4] bg-[#f4fbfa] dark:border-teal-900 dark:bg-teal-950/30'
                                    : 'border-[#e5e7eb] bg-[#f8fafc] dark:border-neutral-800 dark:bg-neutral-800/50'}"
                            >
                                <div class="flex items-center gap-2.5">
                                    <input
                                        type="checkbox"
                                        bind:checked={doc.checked}
                                        class="h-4 w-4 accent-[#00A09D]"
                                    />
                                    <span
                                        class="text-xs font-semibold text-[#1f2937] dark:text-neutral-200"
                                    >
                                        {doc.label}
                                    </span>
                                </div>
                                <span
                                    class="shrink-0 font-mono text-[11px] text-[#64748b]"
                                >
                                    {doc.checked ? 'Validado' : doc.meta}
                                </span>
                            </label>
                        {/each}
                    </div>
                </div>
            </div>
        {/if}

        <!-- TAB 4: Compromisos de Pago & Servicios -->
        {#if activeTab === 'payments'}
            <div class="grid grid-cols-1 gap-4 pt-5 md:grid-cols-3">
                <!-- Card 1: Plan de Pensiones -->
                <div
                    class="flex flex-col justify-between rounded-[6px] border border-[#e2e8f0] bg-[#f8fafc] p-4 dark:border-neutral-800 dark:bg-neutral-800/60"
                >
                    <div>
                        <h4
                            class="text-xs font-bold text-[#714B67] dark:text-purple-300"
                        >
                            Plan de Pensiones {activeYearName}
                        </h4>
                        <div class="mt-2 flex items-baseline gap-1">
                            <span
                                class="text-2xl font-bold text-[#111827] dark:text-white"
                            >
                                S/ 450.00
                            </span>
                            <span class="text-[11px] text-[#64748b]">
                                / mensual (10 cuotas)
                            </span>
                        </div>
                        <p
                            class="mt-2.5 text-[11px] leading-relaxed text-[#64748b] dark:text-neutral-400"
                        >
                            Vencimiento los días 30 de cada mes (Marzo a
                            Diciembre {activeYearName}). Incluye seguro de
                            accidentes escolares.
                        </p>
                    </div>
                    <label
                        class="mt-4 inline-flex cursor-pointer items-center gap-1.5 text-[11px] font-semibold text-[#0f766e] dark:text-teal-300"
                    >
                        <input
                            type="checkbox"
                            bind:checked={enrollmentFeePaid}
                            class="h-3.5 w-3.5 accent-[#00A09D]"
                        />
                        <span>Matrícula S/ 450.00 Cancelada</span>
                    </label>
                </div>

                <!-- Card 2: Servicio de Comedor Escolar -->
                <div
                    class="flex flex-col justify-between rounded-[6px] border p-4 transition {canteenEnabled
                        ? 'border-[#00A09D] bg-[#f4fbfa] dark:border-teal-700 dark:bg-teal-950/30'
                        : 'border-[#e2e8f0] bg-[#f8fafc] dark:border-neutral-800 dark:bg-neutral-800/60'}"
                >
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h4
                                    class="text-xs font-bold text-[#111827] dark:text-white"
                                >
                                    Servicio de Comedor Escolar
                                </h4>
                                <p class="mt-0.5 text-[11px] text-[#64748b]">
                                    Almuerzo Nutricional
                                </p>
                            </div>
                            <input
                                type="checkbox"
                                bind:checked={canteenEnabled}
                                aria-label="Activar servicio de comedor escolar"
                                class="mt-0.5 h-4 w-4 cursor-pointer accent-[#2563eb]"
                            />
                        </div>
                        <div class="mt-2 flex items-baseline gap-1">
                            <span
                                class="text-xl font-bold text-[#111827] dark:text-white"
                            >
                                S/ 240.00
                            </span>
                            <span class="text-[11px] text-[#64748b]">/ mes</span>
                        </div>
                        <p
                            class="mt-2.5 text-[11px] leading-relaxed text-[#64748b] dark:text-neutral-400"
                        >
                            Supervisado por nutricionista colegiada. Menú
                            balanceado con opciones especiales.
                        </p>
                    </div>
                </div>

                <!-- Card 3: Movilidad / Transporte -->
                <div
                    class="flex flex-col justify-between rounded-[6px] border p-4 transition {transportEnabled
                        ? 'border-[#00A09D] bg-[#f4fbfa] dark:border-teal-700 dark:bg-teal-950/30'
                        : 'border-[#e2e8f0] bg-[#f8fafc] dark:border-neutral-800 dark:bg-neutral-800/60'}"
                >
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h4
                                    class="text-xs font-bold text-[#111827] dark:text-white"
                                >
                                    Movilidad / Transporte
                                </h4>
                                <p class="mt-0.5 text-[11px] text-[#64748b]">
                                    Ruta Escolar - Sede
                                </p>
                            </div>
                            <input
                                type="checkbox"
                                bind:checked={transportEnabled}
                                aria-label="Activar servicio de movilidad"
                                class="mt-0.5 h-4 w-4 cursor-pointer accent-[#2563eb]"
                            />
                        </div>
                        <div class="mt-2 flex items-baseline gap-1">
                            <span
                                class="text-xl font-bold text-[#111827] dark:text-white"
                            >
                                S/ 180.00
                            </span>
                            <span class="text-[11px] text-[#64748b]">/ mes</span>
                        </div>
                        <p
                            class="mt-2.5 text-[11px] leading-relaxed text-[#64748b] dark:text-neutral-400"
                        >
                            Monitoreo GPS en tiempo real para padres de familia
                            y asistente de embarque.
                        </p>
                    </div>
                </div>
            </div>
        {/if}
    </div>
</form>
