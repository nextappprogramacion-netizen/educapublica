<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import Check from '@lucide/svelte/icons/check';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Image from '@lucide/svelte/icons/image';
    import User from '@lucide/svelte/icons/user';
    import Users from '@lucide/svelte/icons/users';
    import studentsRoutes from '@/routes/students';
    import type { Student, StudentFormData } from '@/types';
    import StudentPhotoUpload from './StudentPhotoUpload.svelte';

    let {
        student = null,
        formData,
        suggestedCode = '',
        errors = {},
        isSubmitting = false,
        showBottomActions = true,
        formId = 'student-form',
        onSubmit,
    }: {
        student?: Student | null;
        formData: StudentFormData;
        suggestedCode?: string;
        errors?: Record<string, string>;
        isSubmitting?: boolean;
        showBottomActions?: boolean;
        formId?: string;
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

    type TabId = 'student' | 'guardian' | 'enrollment';
    let activeTab = $state<TabId>('student');

    const hasStudentErrors = $derived(
        Boolean(
            errors.code ||
            errors.first_name ||
            errors.last_name ||
            errors.document_number ||
            errors.birth_date ||
            errors.email ||
            errors.phone ||
            errors.photo
        )
    );
    const hasGuardianErrors = $derived(
        Boolean(
            errors.guardian_name ||
            errors.guardian_relationship ||
            errors.guardian_phone ||
            errors.guardian_document_number ||
            errors.guardian_email
        )
    );
    const hasEnrollmentErrors = $derived(
        Boolean(
            errors.classroom_id ||
            errors.school_year_id ||
            errors.enrolled_at
        )
    );

    $effect(() => {
        if (hasStudentErrors) {
            activeTab = 'student';
        } else if (hasGuardianErrors) {
            activeTab = 'guardian';
        } else if (hasEnrollmentErrors) {
            activeTab = 'enrollment';
        }
    });

    // Form fields state - Student
    let code = $state(student?.code || suggestedCode || '');
    let documentType = $state(student?.document_type || 'DNI');
    let documentNumber = $state(student?.document_number || '');
    let firstName = $state(student?.first_name || '');
    let lastName = $state(student?.last_name || '');
    let birthDate = $state(student?.birth_date ? String(student.birth_date).slice(0, 10) : '');
    let gender = $state(student?.gender || 'MALE');
    let address = $state(student?.address || '');
    let phone = $state(student?.phone || '');
    let email = $state(student?.email ? student.email.toLowerCase() : '');

    // Form fields state - Apoderado / Tutor
    let guardianName = $state(student?.guardian_name || '');
    let guardianRelationship = $state(student?.guardian_relationship || 'Madre');
    let guardianPhone = $state(student?.guardian_phone || '');
    let guardianDocumentNumber = $state(student?.guardian_document_number || '');
    let guardianEmail = $state(student?.guardian_email ? student.guardian_email.toLowerCase() : '');

    // Photo state
    let photoFile = $state<File | null>(null);
    let removePhoto = $state(false);

    // Initial enrollment (for create mode)
    let selectedLevelId = $state('');
    let selectedClassroomId = $state('');
    let selectedYearId = $state(formData.active_year ? String(formData.active_year.id) : '');
    let enrolledAt = $state(new Date().toISOString().slice(0, 10));

    // Dynamic classroom filter
    const availableClassrooms = $derived(() => {
        if (!selectedLevelId) {
            return [];
        }
        const lvl = formData.educational_levels.find((l) => String(l.id) === selectedLevelId);
        return lvl?.classrooms || [];
    });

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        onSubmit({
            code: code.trim().toUpperCase(),
            document_type: documentType.toUpperCase(),
            document_number: documentNumber.trim().toUpperCase(),
            first_name: firstName.trim().toUpperCase(),
            last_name: lastName.trim().toUpperCase(),
            birth_date: birthDate,
            gender: gender.toUpperCase(),
            address: address.trim().toUpperCase(),
            phone: phone.trim().toUpperCase(),
            email: email.trim().toLowerCase(),
            guardian_name: guardianName.trim().toUpperCase(),
            guardian_relationship: guardianRelationship.trim().toUpperCase(),
            guardian_phone: guardianPhone.trim().toUpperCase(),
            guardian_document_number: guardianDocumentNumber.trim().toUpperCase(),
            guardian_email: guardianEmail.trim().toLowerCase(),
            photo: photoFile,
            remove_photo: removePhoto,
            classroom_id: selectedClassroomId || undefined,
            school_year_id: selectedYearId || undefined,
            enrolled_at: enrolledAt || undefined,
        });
    }
</script>

<form id={formId} onsubmit={handleSubmit} class="space-y-6">
    <!-- Tabs Header -->
    <div class="border-b border-neutral-200 dark:border-neutral-800">
        <nav class="-mb-px flex flex-wrap gap-2 md:gap-4" aria-label="Pestañas del formulario">
            <!-- Tab 1: Datos del Alumno -->
            <button
                type="button"
                onclick={() => (activeTab = 'student')}
                class="group inline-flex items-center gap-2 border-b-2 px-3.5 py-2.5 text-xs font-semibold transition-all cursor-pointer {activeTab === 'student'
                    ? 'border-blue-600 text-blue-600 dark:border-blue-400 dark:text-blue-400'
                    : 'border-transparent text-neutral-500 hover:border-neutral-300 hover:text-neutral-700 dark:text-neutral-400 dark:hover:border-neutral-700 dark:hover:text-neutral-200'}"
            >
                <User class="size-4 {activeTab === 'student' ? 'text-blue-600 dark:text-blue-400' : 'text-neutral-400 group-hover:text-neutral-600 dark:group-hover:text-neutral-300'}" />
                <span>Datos del Alumno</span>
                {#if hasStudentErrors}
                    <span class="size-2 rounded-full bg-rose-500" title="Hay errores en esta pestaña"></span>
                {/if}
            </button>

            <!-- Tab 2: Datos del Apoderado / Contacto de Emergencia -->
            <button
                type="button"
                onclick={() => (activeTab = 'guardian')}
                class="group inline-flex items-center gap-2 border-b-2 px-3.5 py-2.5 text-xs font-semibold transition-all cursor-pointer {activeTab === 'guardian'
                    ? 'border-blue-600 text-blue-600 dark:border-blue-400 dark:text-blue-400'
                    : 'border-transparent text-neutral-500 hover:border-neutral-300 hover:text-neutral-700 dark:text-neutral-400 dark:hover:border-neutral-700 dark:hover:text-neutral-200'}"
            >
                <Users class="size-4 {activeTab === 'guardian' ? 'text-blue-600 dark:text-blue-400' : 'text-neutral-400 group-hover:text-neutral-600 dark:group-hover:text-neutral-300'}" />
                <span>Datos del Apoderado / Contacto de Emergencia</span>
                {#if hasGuardianErrors}
                    <span class="size-2 rounded-full bg-rose-500" title="Hay errores en esta pestaña"></span>
                {/if}
            </button>

            <!-- Tab 3: Asignación Escolar Inicial (Opcional) -->
            {#if !student}
                <button
                    type="button"
                    onclick={() => (activeTab = 'enrollment')}
                    class="group inline-flex items-center gap-2 border-b-2 px-3.5 py-2.5 text-xs font-semibold transition-all cursor-pointer {activeTab === 'enrollment'
                        ? 'border-blue-600 text-blue-600 dark:border-blue-400 dark:text-blue-400'
                        : 'border-transparent text-neutral-500 hover:border-neutral-300 hover:text-neutral-700 dark:text-neutral-400 dark:hover:border-neutral-700 dark:hover:text-neutral-200'}"
                >
                    <GraduationCap class="size-4 {activeTab === 'enrollment' ? 'text-blue-600 dark:text-blue-400' : 'text-neutral-400 group-hover:text-neutral-600 dark:group-hover:text-neutral-300'}" />
                    <span>Asignación Escolar Inicial (Opcional)</span>
                    {#if hasEnrollmentErrors}
                        <span class="size-2 rounded-full bg-rose-500" title="Hay errores en esta pestaña"></span>
                    {/if}
                </button>
            {/if}
        </nav>
    </div>

    <!-- TAB 1: Datos del Alumno -->
    <div class={activeTab === 'student' ? 'space-y-6' : 'hidden'}>
        <!-- Section 1: Personal Information -->
    <div class="rounded-xl border border-neutral-200/80 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <div class="mb-5 flex items-center gap-2 border-b border-neutral-100 pb-3 dark:border-neutral-800">
            <span class="rounded-lg bg-blue-50 p-2 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                <User class="size-4.5" />
            </span>
            <div>
                <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Datos del Alumno</h3>
                <p class="text-xs text-neutral-500">Información básica y de identificación del estudiante</p>
            </div>
        </div>

        <!-- Fotografía del Alumno -->
        <div class="mb-6 rounded-xl border border-neutral-200/80 bg-neutral-50/50 p-4 dark:border-neutral-800 dark:bg-neutral-950/40">
            <div class="mb-3 flex items-center gap-2 border-b border-neutral-200/60 pb-2 dark:border-neutral-800">
                <span class="rounded-lg bg-emerald-50 p-1.5 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400">
                    <Image class="size-4" />
                </span>
                <div>
                    <h4 class="text-xs font-bold text-neutral-900 dark:text-white">Fotografía del Alumno</h4>
                    <p class="text-[11px] text-neutral-500 dark:text-neutral-400">Se utilizará para validación visual en el escaneo de asistencia QR</p>
                </div>
            </div>

            <StudentPhotoUpload
                photoUrl={student?.photo_url}
                name="{lastName} {firstName}"
                onPhotoChange={(file) => {
                    photoFile = file;
                    removePhoto = false;
                }}
                onPhotoRemove={() => {
                    photoFile = null;
                    removePhoto = true;
                }}
            />

            {#if errors.photo}
                <p class="mt-2 text-xs text-rose-500">{errors.photo}</p>
            {/if}
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            <!-- Student Code -->
            <div>
                <label for="code" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Código de Alumno <span class="text-rose-500">*</span>
                </label>
                <div class="mt-1">
                    <input
                        id="code"
                        type="text"
                        bind:value={code}
                        oninput={(e) => (code = e.currentTarget.value.toUpperCase())}
                        placeholder="Ej. ALU-2026-00001"
                        required
                        class="h-9 w-full rounded-lg border {errors.code ? 'border-rose-400' : 'border-neutral-300'} bg-white px-3 font-mono text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    />
                </div>
                {#if errors.code}
                    <p class="mt-1 text-xs text-rose-500">{errors.code}</p>
                {:else}
                    <p class="mt-1 text-[11px] text-neutral-400">Generado automáticamente según el año en curso</p>
                {/if}
            </div>

            <!-- Document Type -->
            <div>
                <label for="document_type" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Tipo de Documento
                </label>
                <div class="mt-1">
                    <select
                        id="document_type"
                        bind:value={documentType}
                        class="h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    >
                        <option value="DNI">DNI (DOCUMENTO NACIONAL DE IDENTIDAD)</option>
                        <option value="CE">CE (CARNÉ DE EXTRANJERÍA)</option>
                        <option value="PASSPORT">PASAPORTE</option>
                        <option value="OTHER">OTRO</option>
                    </select>
                </div>
            </div>

            <!-- Document Number -->
            <div>
                <label for="document_number" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Número de Documento
                </label>
                <div class="mt-1">
                    <input
                        id="document_number"
                        type="text"
                        bind:value={documentNumber}
                        oninput={(e) => (documentNumber = e.currentTarget.value.toUpperCase())}
                        placeholder="8 DÍGITOS (OPCIONAL)"
                        class="h-9 w-full rounded-lg border {errors.document_number ? 'border-rose-400' : 'border-neutral-300'} bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    />
                </div>
                {#if errors.document_number}
                    <p class="mt-1 text-xs text-rose-500">{errors.document_number}</p>
                {/if}
            </div>

            <!-- First Name -->
            <div>
                <label for="first_name" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Nombres del Alumno <span class="text-rose-500">*</span>
                </label>
                <div class="mt-1">
                    <input
                        id="first_name"
                        type="text"
                        bind:value={firstName}
                        oninput={(e) => (firstName = e.currentTarget.value.toUpperCase())}
                        placeholder="EJ. JUAN CARLOS"
                        required
                        class="h-9 w-full rounded-lg border {errors.first_name ? 'border-rose-400' : 'border-neutral-300'} bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    />
                </div>
                {#if errors.first_name}
                    <p class="mt-1 text-xs text-rose-500">{errors.first_name}</p>
                {/if}
            </div>

            <!-- Last Name -->
            <div>
                <label for="last_name" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Apellidos del Alumno <span class="text-rose-500">*</span>
                </label>
                <div class="mt-1">
                    <input
                        id="last_name"
                        type="text"
                        bind:value={lastName}
                        oninput={(e) => (lastName = e.currentTarget.value.toUpperCase())}
                        placeholder="EJ. PÉREZ GÓMEZ"
                        required
                        class="h-9 w-full rounded-lg border {errors.last_name ? 'border-rose-400' : 'border-neutral-300'} bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    />
                </div>
                {#if errors.last_name}
                    <p class="mt-1 text-xs text-rose-500">{errors.last_name}</p>
                {/if}
            </div>

            <!-- Birth Date -->
            <div>
                <label for="birth_date" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Fecha de Nacimiento
                </label>
                <div class="mt-1">
                    <input
                        id="birth_date"
                        type="date"
                        bind:value={birthDate}
                        class="h-9 w-full rounded-lg border {errors.birth_date ? 'border-rose-400' : 'border-neutral-300'} bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                    />
                </div>
                {#if errors.birth_date}
                    <p class="mt-1 text-xs text-rose-500">{errors.birth_date}</p>
                {/if}
            </div>

            <!-- Gender -->
            <div>
                <label for="gender" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Sexo / Género
                </label>
                <div class="mt-1">
                    <select
                        id="gender"
                        bind:value={gender}
                        class="h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    >
                        <option value="MALE">MASCULINO</option>
                        <option value="FEMALE">FEMENINO</option>
                    </select>
                </div>
            </div>

            <!-- Phone -->
            <div>
                <label for="phone" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Teléfono del Alumno (Opcional)
                </label>
                <div class="mt-1">
                    <input
                        id="phone"
                        type="tel"
                        bind:value={phone}
                        oninput={(e) => (phone = e.currentTarget.value.toUpperCase())}
                        placeholder="EJ. 987654321"
                        class="h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    />
                </div>
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Correo del Alumno (Opcional)
                </label>
                <div class="mt-1">
                    <input
                        id="email"
                        type="email"
                        bind:value={email}
                        oninput={(e) => (email = e.currentTarget.value.toLowerCase())}
                        placeholder="alumno@ejemplo.com"
                        class="h-9 w-full rounded-lg border {errors.email ? 'border-rose-400' : 'border-neutral-300'} bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white lowercase"
                    />
                </div>
                {#if errors.email}
                    <p class="mt-1 text-xs text-rose-500">{errors.email}</p>
                {/if}
            </div>

            <!-- Address (Full width) -->
            <div class="md:col-span-2 lg:col-span-3">
                <label for="address" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Dirección de Residencia
                </label>
                <div class="mt-1">
                    <input
                        id="address"
                        type="text"
                        bind:value={address}
                        oninput={(e) => (address = e.currentTarget.value.toUpperCase())}
                        placeholder="AV. / JR. / CALLE, N.°, URBANIZACIÓN O DISTRITO"
                        class="h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    />
                </div>
            </div>
        </div>
    </div>
</div>

<!-- TAB 2: Datos del Apoderado / Contacto de Emergencia -->
<div class={activeTab === 'guardian' ? 'space-y-6' : 'hidden'}>
    <!-- Section 2: Guardian / Apoderado Information -->
    <div class="rounded-xl border border-neutral-200/80 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <div class="mb-5 flex items-center gap-2 border-b border-neutral-100 pb-3 dark:border-neutral-800">
            <span class="rounded-lg bg-purple-50 p-2 text-purple-600 dark:bg-purple-950/50 dark:text-purple-400">
                <Users class="size-4.5" />
            </span>
            <div>
                <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Datos del Apoderado / Contacto de Emergencia</h3>
                <p class="text-xs text-neutral-500">Padre, madre o tutor responsable para avisos de control de asistencia</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            <!-- Guardian Full Name -->
            <div class="md:col-span-2 lg:col-span-1">
                <label for="guardian_name" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Nombres y Apellidos del Apoderado
                </label>
                <div class="mt-1">
                    <input
                        id="guardian_name"
                        type="text"
                        bind:value={guardianName}
                        oninput={(e) => (guardianName = e.currentTarget.value.toUpperCase())}
                        placeholder="EJ. ROBERTO MORALES TORRES"
                        class="h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    />
                </div>
            </div>

            <!-- Guardian Relationship -->
            <div>
                <label for="guardian_relationship" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Parentesco con el Alumno
                </label>
                <div class="mt-1">
                    <select
                        id="guardian_relationship"
                        bind:value={guardianRelationship}
                        class="h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    >
                        <option value="MADRE">MADRE</option>
                        <option value="PADRE">PADRE</option>
                        <option value="TUTOR LEGAL">TUTOR LEGAL</option>
                        <option value="ABUELO/A">ABUELO / ABUELA</option>
                        <option value="TÍO/A">TÍO / TÍA</option>
                        <option value="OTRO">OTRO FAMILIAR</option>
                    </select>
                </div>
            </div>

            <!-- Guardian Document Number -->
            <div>
                <label for="guardian_document_number" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    DNI / Documento del Apoderado
                </label>
                <div class="mt-1">
                    <input
                        id="guardian_document_number"
                        type="text"
                        bind:value={guardianDocumentNumber}
                        oninput={(e) => (guardianDocumentNumber = e.currentTarget.value.toUpperCase())}
                        placeholder="8 DÍGITOS"
                        class="h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    />
                </div>
            </div>

            <!-- Guardian Phone (Important for attendance alerts) -->
            <div>
                <label for="guardian_phone" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Teléfono / Celular del Apoderado
                </label>
                <div class="mt-1">
                    <input
                        id="guardian_phone"
                        type="tel"
                        bind:value={guardianPhone}
                        oninput={(e) => (guardianPhone = e.currentTarget.value.toUpperCase())}
                        placeholder="EJ. 987654321"
                        class="h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    />
                </div>
                <p class="mt-1 text-[10px] text-neutral-400">Contacto principal para notificaciones de ingreso y salida</p>
            </div>

            <!-- Guardian Email -->
            <div class="md:col-span-2">
                <label for="guardian_email" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Correo Electrónico del Apoderado
                </label>
                <div class="mt-1">
                    <input
                        id="guardian_email"
                        type="email"
                        bind:value={guardianEmail}
                        oninput={(e) => (guardianEmail = e.currentTarget.value.toLowerCase())}
                        placeholder="apoderado@ejemplo.com"
                        class="h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white lowercase"
                    />
                </div>
            </div>
        </div>
    </div>
</div>

<!-- TAB 3: Asignación Escolar Inicial (Opcional) -->
{#if !student}
    <div class={activeTab === 'enrollment' ? 'space-y-6' : 'hidden'}>
        <div class="rounded-xl border border-neutral-200/80 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <div class="mb-5 flex items-center gap-2 border-b border-neutral-100 pb-3 dark:border-neutral-800">
                <span class="rounded-lg bg-indigo-50 p-2 text-indigo-600 dark:bg-indigo-950/50 dark:text-indigo-400">
                    <GraduationCap class="size-4.5" />
                </span>
                <div>
                    <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Asignación Escolar Inicial (Opcional)</h3>
                    <p class="text-xs text-neutral-500">Asigna inmediatamente el alumno a su grado y sección</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <!-- School Year -->
                <div>
                    <label for="school_year_id" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                        Año Escolar
                    </label>
                    <select
                        id="school_year_id"
                        bind:value={selectedYearId}
                        class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    >
                        {#each formData.school_years as year (year.id)}
                            <option value={String(year.id)}>
                                {year.name.toUpperCase()} {year.is_active ? '(ACTIVO)' : ''}
                            </option>
                        {/each}
                    </select>
                </div>

                <!-- Educational Level -->
                <div>
                    <label for="educational_level_id" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                        Nivel Educativo
                    </label>
                    <select
                        id="educational_level_id"
                        bind:value={selectedLevelId}
                        onchange={() => (selectedClassroomId = '')}
                        class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    >
                        <option value="">SELECCIONE NIVEL...</option>
                        {#each formData.educational_levels as level (level.id)}
                            <option value={String(level.id)}>{level.name.toUpperCase()}</option>
                        {/each}
                    </select>
                </div>

                <!-- Grade and Section -->
                <div>
                    <label for="classroom_id" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                        Grado y Sección
                    </label>
                    <select
                        id="classroom_id"
                        bind:value={selectedClassroomId}
                        disabled={!selectedLevelId}
                        class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 disabled:opacity-50 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    >
                        <option value="">SELECCIONE AULA...</option>
                        {#each availableClassrooms() as classroom (classroom.id)}
                            <option value={String(classroom.id)}>
                                {classroom.grade.toUpperCase()} - SECCIÓN {classroom.section.toUpperCase()}
                            </option>
                        {/each}
                    </select>
                </div>

                <!-- Assignment Date -->
                <div>
                    <label for="enrolled_at" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                        Fecha de Asignación
                    </label>
                    <input
                        id="enrolled_at"
                        type="date"
                        bind:value={enrolledAt}
                        class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                    />
                </div>
            </div>
        </div>
    </div>
{/if}

    {#if showBottomActions}
        <!-- Submit buttons -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <Link
                href={studentsRoutes.index()}
                class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-4 py-2 text-xs font-semibold text-neutral-700 shadow-xs hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800"
            >
                <ArrowLeft class="size-3.5" />
                Cancelar
            </Link>
            <button
                type="submit"
                disabled={isSubmitting}
                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-blue-700 disabled:opacity-60 cursor-pointer"
            >
                <Check class="size-3.5" />
                {isSubmitting ? 'Guardando...' : student ? 'Actualizar Alumno' : 'Registrar Alumno'}
            </button>
        </div>
    {/if}
</form>
