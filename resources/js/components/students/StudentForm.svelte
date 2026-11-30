<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link } from '@inertiajs/svelte';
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
                errors.photo,
        ),
    );
    const hasGuardianErrors = $derived(
        Boolean(
            errors.guardian_name ||
                errors.guardian_relationship ||
                errors.guardian_phone ||
                errors.guardian_document_number ||
                errors.guardian_email,
        ),
    );
    const hasEnrollmentErrors = $derived(
        Boolean(
            errors.classroom_id ||
                errors.school_year_id ||
                errors.enrolled_at,
        ),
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
    let birthDate = $state(
        student?.birth_date ? String(student.birth_date).slice(0, 10) : '',
    );
    let gender = $state(student?.gender || 'MALE');
    let address = $state(student?.address || '');
    let phone = $state(student?.phone || '');
    let email = $state(student?.email ? student.email.toLowerCase() : '');

    // Form fields state - Apoderado / Tutor
    let guardianName = $state(student?.guardian_name || '');
    let guardianRelationship = $state(
        student?.guardian_relationship || 'MADRE',
    );
    let guardianPhone = $state(student?.guardian_phone || '');
    let guardianDocumentNumber = $state(
        student?.guardian_document_number || '',
    );
    let guardianEmail = $state(
        student?.guardian_email ? student.guardian_email.toLowerCase() : '',
    );

    // Photo state
    let photoFile = $state<File | null>(null);
    let removePhoto = $state(false);

    // Initial enrollment (for create mode)
    let selectedLevelId = $state('');
    let selectedShiftId = $state('');
    let selectedClassroomId = $state('');
    let selectedYearId = $state(
        formData.active_year ? String(formData.active_year.id) : '',
    );
    let enrolledAt = $state(new Date().toISOString().slice(0, 10));

    const availableClassrooms = $derived(() => {
        if (!selectedLevelId) {
            return [];
        }
        const lvl = formData.educational_levels.find(
            (l) => String(l.id) === selectedLevelId,
        );
        const list = lvl?.classrooms || [];
        if (!selectedShiftId) {
            return list;
        }
        return list.filter(
            (c) => String(c.school_shift_id ?? c.shift?.id ?? '') === selectedShiftId,
        );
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
            guardian_document_number: guardianDocumentNumber
                .trim()
                .toUpperCase(),
            guardian_email: guardianEmail.trim().toLowerCase(),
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
    class="border border-[#dee2e6] bg-white shadow-[0_1px_4px_rgba(0,0,0,0.08)] dark:border-neutral-800 dark:bg-neutral-900"
>
    <div class="p-5 md:p-7">
        <!-- Top Header: Photo + Main Identity -->
        <div
            class="flex flex-col gap-5 border-b border-[#eceef0] pb-6 md:flex-row md:items-start dark:border-neutral-800"
        >
            <div class="shrink-0">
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
                    <p class="mt-1.5 text-xs text-rose-600">{errors.photo}</p>
                {/if}
            </div>

            <div class="grid flex-1 grid-cols-1 gap-3.5 sm:grid-cols-2">
                <div>
                    <label
                        for="last_name"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Apellidos <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="last_name"
                        type="text"
                        bind:value={lastName}
                        oninput={(e) =>
                            (lastName = e.currentTarget.value.toUpperCase())}
                        placeholder="EJ. PÉREZ GÓMEZ"
                        required
                        class="mt-1 h-9 w-full border {errors.last_name
                            ? 'border-rose-500'
                            : 'border-[#ced4da]'} bg-white px-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                    {#if errors.last_name}
                        <p class="mt-1 text-xs text-rose-600">
                            {errors.last_name}
                        </p>
                    {/if}
                </div>

                <div>
                    <label
                        for="first_name"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Nombres <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="first_name"
                        type="text"
                        bind:value={firstName}
                        oninput={(e) =>
                            (firstName = e.currentTarget.value.toUpperCase())}
                        placeholder="EJ. JUAN CARLOS"
                        required
                        class="mt-1 h-9 w-full border {errors.first_name
                            ? 'border-rose-500'
                            : 'border-[#ced4da]'} bg-white px-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                    {#if errors.first_name}
                        <p class="mt-1 text-xs text-rose-600">
                            {errors.first_name}
                        </p>
                    {/if}
                </div>

                <div class="sm:col-span-2">
                    <label
                        for="code"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Código de Alumno <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="code"
                        type="text"
                        bind:value={code}
                        oninput={(e) =>
                            (code = e.currentTarget.value.toUpperCase())}
                        placeholder="Ej. ALU-2026-00001"
                        required
                        class="mt-1 h-9 w-full border {errors.code
                            ? 'border-rose-500'
                            : 'border-[#ced4da]'} bg-white px-2.5 font-mono text-xs uppercase text-[#714B67] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-purple-300"
                    />
                    {#if errors.code}
                        <p class="mt-1 text-xs text-rose-600">{errors.code}</p>
                    {:else}
                        <p class="mt-1 text-[11px] text-[#8f8f8f]">
                            Generado automáticamente según el año escolar en curso
                        </p>
                    {/if}
                </div>
            </div>
        </div>

        <!-- Odoo 13 Notebook Tabs -->
        <div class="mt-5 border-b border-[#dee2e6] dark:border-neutral-800">
            <div class="flex flex-wrap gap-1" role="tablist">
                <button
                    type="button"
                    role="tab"
                    aria-selected={activeTab === 'student'}
                    onclick={() => (activeTab = 'student')}
                    class="odoo-sheet-tab inline-flex items-center gap-1.5 px-4 py-2 text-xs font-medium cursor-pointer"
                >
                    <span>Datos del Alumno</span>
                    {#if hasStudentErrors}
                        <span class="h-1.5 w-1.5 bg-rose-600"></span>
                    {/if}
                </button>
                <button
                    type="button"
                    role="tab"
                    aria-selected={activeTab === 'guardian'}
                    onclick={() => (activeTab = 'guardian')}
                    class="odoo-sheet-tab inline-flex items-center gap-1.5 px-4 py-2 text-xs font-medium cursor-pointer"
                >
                    <span>Apoderado / Contacto</span>
                    {#if hasGuardianErrors}
                        <span class="h-1.5 w-1.5 bg-rose-600"></span>
                    {/if}
                </button>
                {#if !student}
                    <button
                        type="button"
                        role="tab"
                        aria-selected={activeTab === 'enrollment'}
                        onclick={() => (activeTab = 'enrollment')}
                        class="odoo-sheet-tab inline-flex items-center gap-1.5 px-4 py-2 text-xs font-medium cursor-pointer"
                    >
                        <span>Asignación Inicial (Opcional)</span>
                        {#if hasEnrollmentErrors}
                            <span class="h-1.5 w-1.5 bg-rose-600"></span>
                        {/if}
                    </button>
                {/if}
            </div>
        </div>

        <!-- TAB 1: Student Details -->
        <div class={activeTab === 'student' ? 'pt-5' : 'hidden'}>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label
                        for="document_type"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Tipo de Documento
                    </label>
                    <select
                        id="document_type"
                        bind:value={documentType}
                        class="mt-1 h-9 w-full border border-[#ced4da] bg-white px-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    >
                        <option value="DNI">DNI</option>
                        <option value="CE">CE (CARNÉ DE EXTRANJERÍA)</option>
                        <option value="PASSPORT">PASAPORTE</option>
                        <option value="OTHER">OTRO</option>
                    </select>
                </div>

                <div>
                    <label
                        for="document_number"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Número de Documento
                    </label>
                    <input
                        id="document_number"
                        type="text"
                        bind:value={documentNumber}
                        oninput={(e) =>
                            (documentNumber =
                                e.currentTarget.value.toUpperCase())}
                        placeholder="8 DÍGITOS (OPCIONAL)"
                        class="mt-1 h-9 w-full border {errors.document_number
                            ? 'border-rose-500'
                            : 'border-[#ced4da]'} bg-white px-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                    {#if errors.document_number}
                        <p class="mt-1 text-xs text-rose-600">
                            {errors.document_number}
                        </p>
                    {/if}
                </div>

                <div>
                    <label
                        for="birth_date"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Fecha de Nacimiento
                    </label>
                    <input
                        id="birth_date"
                        type="date"
                        bind:value={birthDate}
                        class="mt-1 h-9 w-full border {errors.birth_date
                            ? 'border-rose-500'
                            : 'border-[#ced4da]'} bg-white px-2.5 text-xs text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                    {#if errors.birth_date}
                        <p class="mt-1 text-xs text-rose-600">
                            {errors.birth_date}
                        </p>
                    {/if}
                </div>

                <div>
                    <label
                        for="gender"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Sexo / Género
                    </label>
                    <select
                        id="gender"
                        bind:value={gender}
                        class="mt-1 h-9 w-full border border-[#ced4da] bg-white px-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    >
                        <option value="MALE">MASCULINO</option>
                        <option value="FEMALE">FEMENINO</option>
                    </select>
                </div>

                <div>
                    <label
                        for="phone"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Teléfono (Opcional)
                    </label>
                    <input
                        id="phone"
                        type="tel"
                        bind:value={phone}
                        oninput={(e) =>
                            (phone = e.currentTarget.value.toUpperCase())}
                        placeholder="EJ. 987654321"
                        class="mt-1 h-9 w-full border border-[#ced4da] bg-white px-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <div>
                    <label
                        for="email"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Correo Electrónico (Opcional)
                    </label>
                    <input
                        id="email"
                        type="email"
                        bind:value={email}
                        oninput={(e) =>
                            (email = e.currentTarget.value.toLowerCase())}
                        placeholder="alumno@ejemplo.com"
                        class="mt-1 h-9 w-full border {errors.email
                            ? 'border-rose-500'
                            : 'border-[#ced4da]'} bg-white px-2.5 text-xs lowercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                    {#if errors.email}
                        <p class="mt-1 text-xs text-rose-600">{errors.email}</p>
                    {/if}
                </div>

                <div class="md:col-span-2 lg:col-span-3">
                    <label
                        for="address"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Dirección de Residencia
                    </label>
                    <input
                        id="address"
                        type="text"
                        bind:value={address}
                        oninput={(e) =>
                            (address = e.currentTarget.value.toUpperCase())}
                        placeholder="AV. / JR. / CALLE, N.°, URBANIZACIÓN O DISTRITO"
                        class="mt-1 h-9 w-full border border-[#ced4da] bg-white px-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>
            </div>
        </div>

        <!-- TAB 2: Guardian Details -->
        <div class={activeTab === 'guardian' ? 'pt-5' : 'hidden'}>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label
                        for="guardian_name"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Nombres y Apellidos del Apoderado
                    </label>
                    <input
                        id="guardian_name"
                        type="text"
                        bind:value={guardianName}
                        oninput={(e) =>
                            (guardianName =
                                e.currentTarget.value.toUpperCase())}
                        placeholder="EJ. ROBERTO MORALES TORRES"
                        class="mt-1 h-9 w-full border border-[#ced4da] bg-white px-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <div>
                    <label
                        for="guardian_relationship"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Parentesco
                    </label>
                    <select
                        id="guardian_relationship"
                        bind:value={guardianRelationship}
                        class="mt-1 h-9 w-full border border-[#ced4da] bg-white px-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    >
                        <option value="MADRE">MADRE</option>
                        <option value="PADRE">PADRE</option>
                        <option value="TUTOR LEGAL">TUTOR LEGAL</option>
                        <option value="ABUELO/A">ABUELO / ABUELA</option>
                        <option value="TÍO/A">TÍO / TÍA</option>
                        <option value="OTRO">OTRO FAMILIAR</option>
                    </select>
                </div>

                <div>
                    <label
                        for="guardian_document_number"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        DNI del Apoderado
                    </label>
                    <input
                        id="guardian_document_number"
                        type="text"
                        bind:value={guardianDocumentNumber}
                        oninput={(e) =>
                            (guardianDocumentNumber =
                                e.currentTarget.value.toUpperCase())}
                        placeholder="8 DÍGITOS"
                        class="mt-1 h-9 w-full border border-[#ced4da] bg-white px-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <div>
                    <label
                        for="guardian_phone"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Teléfono / Celular
                    </label>
                    <input
                        id="guardian_phone"
                        type="tel"
                        bind:value={guardianPhone}
                        oninput={(e) =>
                            (guardianPhone =
                                e.currentTarget.value.toUpperCase())}
                        placeholder="EJ. 987654321"
                        class="mt-1 h-9 w-full border border-[#ced4da] bg-white px-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>

                <div class="md:col-span-2">
                    <label
                        for="guardian_email"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Correo Electrónico del Apoderado
                    </label>
                    <input
                        id="guardian_email"
                        type="email"
                        bind:value={guardianEmail}
                        oninput={(e) =>
                            (guardianEmail =
                                e.currentTarget.value.toLowerCase())}
                        placeholder="apoderado@ejemplo.com"
                        class="mt-1 h-9 w-full border border-[#ced4da] bg-white px-2.5 text-xs lowercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    />
                </div>
            </div>
        </div>

        <!-- TAB 3: Initial Enrollment (Create Mode Only) -->
        {#if !student}
            <div class={activeTab === 'enrollment' ? 'pt-5' : 'hidden'}>
                <div
                    class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-5"
                >
                    <div>
                        <label
                            for="school_year_id"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Año Escolar
                        </label>
                        <select
                            id="school_year_id"
                            bind:value={selectedYearId}
                            class="mt-1 h-9 w-full border border-[#ced4da] bg-white px-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        >
                            {#each formData.school_years as year (year.id)}
                                <option value={String(year.id)}>
                                    {year.name.toUpperCase()}
                                    {year.is_active ? '(ACTIVO)' : ''}
                                </option>
                            {/each}
                        </select>
                    </div>

                    <div>
                        <label
                            for="educational_level_id"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Nivel Educativo
                        </label>
                        <select
                            id="educational_level_id"
                            bind:value={selectedLevelId}
                            onchange={() => (selectedClassroomId = '')}
                            class="mt-1 h-9 w-full border border-[#ced4da] bg-white px-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        >
                            <option value="">SELECCIONE NIVEL...</option>
                            {#each formData.educational_levels as level (level.id)}
                                <option value={String(level.id)}>
                                    {level.name.toUpperCase()}
                                </option>
                            {/each}
                        </select>
                    </div>

                    <div>
                        <label
                            for="school_shift_id"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Turno Escolar
                        </label>
                        <select
                            id="school_shift_id"
                            bind:value={selectedShiftId}
                            onchange={() => (selectedClassroomId = '')}
                            class="mt-1 h-9 w-full border border-[#ced4da] bg-white px-2.5 text-xs uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        >
                            <option value="">TODOS LOS TURNOS</option>
                            {#each formData.shifts ?? [] as shift (shift.id)}
                                <option value={String(shift.id)}>
                                    {shift.name.toUpperCase()}
                                </option>
                            {/each}
                        </select>
                    </div>

                    <div>
                        <label
                            for="classroom_id"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Grado y Sección
                        </label>
                        <select
                            id="classroom_id"
                            bind:value={selectedClassroomId}
                            disabled={!selectedLevelId}
                            class="mt-1 h-9 w-full border border-[#ced4da] bg-white px-2.5 text-xs uppercase text-[#212529] disabled:opacity-50 focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        >
                            <option value="">SELECCIONE AULA...</option>
                            {#each availableClassrooms() as classroom (classroom.id)}
                                <option value={String(classroom.id)}>
                                    {classroom.grade.toUpperCase()} - SECCIÓN
                                    {classroom.section.toUpperCase()}{classroom.shift ? ` · ${classroom.shift.name.toUpperCase()}` : ''}
                                </option>
                            {/each}
                        </select>
                    </div>

                    <div>
                        <label
                            for="enrolled_at"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Fecha de Asignación
                        </label>
                        <input
                            id="enrolled_at"
                            type="date"
                            bind:value={enrolledAt}
                            class="mt-1 h-9 w-full border border-[#ced4da] bg-white px-2.5 text-xs text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        />
                    </div>
                </div>
            </div>
        {/if}

        {#if showBottomActions}
            <div
                class="mt-6 flex items-center gap-2 border-t border-[#dee2e6] pt-4 dark:border-neutral-800"
            >
                <button
                    type="submit"
                    disabled={isSubmitting}
                    class="bg-[#00A09D] px-4 py-1.5 text-xs font-semibold uppercase text-white hover:bg-[#008784] disabled:opacity-60 cursor-pointer"
                >
                    {isSubmitting
                        ? 'Guardando...'
                        : student
                          ? 'Guardar'
                          : 'Registrar'}
                </button>
                <Link
                    href={studentsRoutes.index()}
                    class="border border-[#ced4da] bg-white px-4 py-1.5 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa]"
                >
                    Descartar
                </Link>
            </div>
        {/if}
    </div>
</form>

<style>
    .odoo-sheet-tab {
        color: #6c757d;
        border: 1px solid transparent;
        border-bottom: none;
        margin-bottom: -1px;
    }

    .odoo-sheet-tab[aria-selected='true'] {
        background: #ffffff;
        color: #212529;
        border-color: #dee2e6;
        border-top: 2px solid #00a09d;
        font-weight: 600;
    }

    :global(.dark) .odoo-sheet-tab[aria-selected='true'] {
        background: #171717;
        color: #ffffff;
        border-color: #262626;
        border-top-color: #00a09d;
    }
</style>
