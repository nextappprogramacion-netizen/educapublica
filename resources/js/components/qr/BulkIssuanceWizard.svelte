<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import ArrowRight from '@lucide/svelte/icons/arrow-right';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Loader2 from '@lucide/svelte/icons/loader-2';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import { toUrl } from '@/lib/utils';
    import qrRoutes from '@/routes/qr';
    import type {
        Classroom,
        EducationalLevel,
        SchoolShiftSummary,
        SchoolYear,
    } from '@/types';

    let {
        formData,
    }: {
        formData: {
            levels: EducationalLevel[];
            shifts?: SchoolShiftSummary[];
            classrooms: Classroom[];
            schoolYears: SchoolYear[];
            activeYear?: SchoolYear | null;
        };
    } = $props();

    // Wizard steps: 1 to 5
    let currentStep = $state(1);

    // Form inputs
    let selectedSchoolYearId = $state<number | ''>(formData.activeYear?.id || '');
    let selectedLevelId = $state<number | ''>('');
    let selectedShiftId = $state<number | ''>('');
    let selectedClassroomId = $state<number | ''>('');
    let batchName = $state('');

    // Query state
    let loadingCandidates = $state(false);
    let totalSelected = $state(0);
    let withoutQrCount = $state(0);
    let withActiveQrCount = $state(0);
    let eligibleStudents = $state<
        Array<{
            id: number;
            code: string;
            full_name: string;
            classroom_name: string;
            shift_name?: string | null;
            photo_url?: string | null;
            has_photo: boolean;
        }>
    >([]);

    let selectedStudentIds = $state<number[]>([]);
    let isSubmitting = $state(false);
    let submitError = $state<string | null>(null);

    const filteredClassrooms = $derived.by(() => {
        return formData.classrooms.filter((c) => {
            if (selectedLevelId && c.educational_level_id !== Number(selectedLevelId)) {
                return false;
            }
            if (
                selectedShiftId &&
                Number(c.school_shift_id ?? c.shift?.id ?? 0) !== Number(selectedShiftId)
            ) {
                return false;
            }
            return true;
        });
    });

    async function fetchCandidates() {
        loadingCandidates = true;
        try {
            const params = new URLSearchParams();
            if (selectedSchoolYearId)
                params.append('school_year_id', String(selectedSchoolYearId));
            if (selectedLevelId)
                params.append('educational_level_id', String(selectedLevelId));
            if (selectedShiftId)
                params.append('school_shift_id', String(selectedShiftId));
            if (selectedClassroomId)
                params.append('classroom_id', String(selectedClassroomId));

            const res = await fetch(
                `${toUrl(qrRoutes.bulk.candidates())}?${params.toString()}`,
            );
            if (res.ok) {
                const data = await res.json();
                totalSelected = data.total_selected;
                withoutQrCount = data.without_qr_count;
                withActiveQrCount = data.with_active_qr_count;
                eligibleStudents = data.eligible_students;
                selectedStudentIds = data.eligible_students.map(
                    (s: any) => s.id,
                );
            }
        } catch (e) {
            console.error('Error fetching candidates:', e);
        } finally {
            loadingCandidates = false;
        }
    }

    function toggleStudent(id: number) {
        if (selectedStudentIds.includes(id)) {
            selectedStudentIds = selectedStudentIds.filter((x) => x !== id);
        } else {
            selectedStudentIds = [...selectedStudentIds, id];
        }
    }

    function toggleSelectAll() {
        if (selectedStudentIds.length === eligibleStudents.length) {
            selectedStudentIds = [];
        } else {
            selectedStudentIds = eligibleStudents.map((s) => s.id);
        }
    }

    function goToStep(step: number) {
        if (step === 3 && currentStep < 3) {
            fetchCandidates();
        }
        currentStep = step;
    }

    function submitBatch() {
        if (selectedStudentIds.length === 0) {
            submitError = 'Debe seleccionar al menos un alumno para emitir.';
            return;
        }

        isSubmitting = true;
        submitError = null;

        router.post(
            qrRoutes.bulk.store(),
            {
                school_year_id: selectedSchoolYearId || undefined,
                educational_level_id: selectedLevelId || undefined,
                school_shift_id: selectedShiftId || undefined,
                classroom_id: selectedClassroomId || undefined,
                student_ids: selectedStudentIds,
                batch_name: batchName || undefined,
            },
            {
                onError: (errors) => {
                    isSubmitting = false;
                    submitError =
                        (Object.values(errors)[0] as string) ||
                        'Error al procesar la emisión masiva.';
                },
                onFinish: () => {
                    isSubmitting = false;
                },
            },
        );
    }

    const steps = [
        { num: 1, title: 'Año Escolar' },
        { num: 2, title: 'Nivel y Aula' },
        { num: 3, title: 'Alumnos' },
        { num: 4, title: 'Resumen' },
        { num: 5, title: 'Confirmar' },
    ];
</script>

<div
    class="mx-auto max-w-4xl border border-[#ced4da] bg-white shadow-xs dark:border-neutral-800 dark:bg-neutral-900"
>
    <!-- Odoo 13 Pipeline Stepper Bar -->
    <div
        class="flex flex-wrap items-center border-b border-[#dee2e6] bg-[#f8f9fa] dark:border-neutral-800 dark:bg-neutral-950"
    >
        {#each steps as s (s.num)}
            <div
                class="flex flex-1 items-center justify-center gap-2 border-r border-[#dee2e6] px-3 py-2.5 text-[12px] font-semibold uppercase tracking-wide last:border-r-0 dark:border-neutral-800 {currentStep ===
                s.num
                    ? 'bg-[#00A09D] text-white'
                    : currentStep > s.num
                      ? 'bg-[#e6f6f5] text-[#007a78] dark:bg-teal-950/60 dark:text-teal-300'
                      : 'text-[#6c757d] dark:text-neutral-500'}"
            >
                <span class="font-mono text-[11px]">
                    {currentStep > s.num ? '✓' : s.num}.
                </span>
                <span class="truncate">{s.title}</span>
            </div>
        {/each}
    </div>

    {#if submitError}
        <div
            class="flex items-center gap-2.5 border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-[13px] font-medium text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-300"
        >
            <AlertCircle class="size-4 shrink-0 text-rose-600" />
            <span>{submitError}</span>
        </div>
    {/if}

    <!-- STEP 1: Año Escolar -->
    {#if currentStep === 1}
        <div class="space-y-5 p-6">
            <div class="border-b border-[#eceef0] pb-3 dark:border-neutral-800">
                <h3 class="text-[16px] font-semibold text-[#212529] dark:text-white">
                    Paso 1: Seleccionar Año Escolar
                </h3>
                <p class="mt-0.5 text-[13px] text-[#6c757d]">
                    Selecciona el periodo académico para la emisión de identificaciones escolares.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                {#each formData.schoolYears as year (year.id)}
                    <button
                        type="button"
                        onclick={() => (selectedSchoolYearId = year.id)}
                        class="flex flex-col items-start gap-1 border p-4 text-left transition-colors {selectedSchoolYearId ===
                        year.id
                            ? 'border-[#00A09D] bg-[#e6f6f5]/60 dark:border-teal-500 dark:bg-teal-950/30'
                            : 'border-[#dee2e6] bg-white hover:border-[#adb5bd] dark:border-neutral-800 dark:bg-neutral-900 dark:hover:border-neutral-700'}"
                    >
                        <div class="flex w-full items-center justify-between gap-2">
                            <span class="text-[14px] font-semibold text-[#212529] dark:text-white">
                                Año Académico {year.name}
                            </span>
                            {#if year.is_active}
                                <span
                                    class="border border-[#00A09D]/40 bg-[#e6f6f5] px-2 py-0.5 text-[10px] font-bold uppercase text-[#007a78] dark:bg-teal-950 dark:text-teal-300"
                                >
                                    Activo
                                </span>
                            {/if}
                        </div>
                        <span class="text-[12px] text-[#6c757d]">
                            Desde {new Date(year.starts_at).toLocaleDateString('es-PE')} hasta
                            {new Date(year.ends_at).toLocaleDateString('es-PE')}
                        </span>
                    </button>
                {/each}
            </div>

            <div
                class="flex justify-end border-t border-[#eceef0] pt-4 dark:border-neutral-800"
            >
                <button
                    type="button"
                    onclick={() => goToStep(2)}
                    class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
                >
                    <span>Siguiente: Nivel y Aula</span>
                    <ArrowRight class="size-3.5" />
                </button>
            </div>
        </div>
    {/if}

    <!-- STEP 2: Nivel y Aula -->
    {#if currentStep === 2}
        <div class="space-y-5 p-6">
            <div class="border-b border-[#eceef0] pb-3 dark:border-neutral-800">
                <h3 class="text-[16px] font-semibold text-[#212529] dark:text-white">
                    Paso 2: Filtrar por Nivel Educativo y Aula
                </h3>
                <p class="mt-0.5 text-[13px] text-[#6c757d]">
                    Puedes seleccionar toda la institución, un nivel específico o un aula determinada.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <div>
                    <label
                        for="wizard-level-select"
                        class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-[#6c757d]"
                    >
                        Nivel Educativo
                    </label>
                    <select
                        id="wizard-level-select"
                        bind:value={selectedLevelId}
                        onchange={() => (selectedClassroomId = '')}
                        class="h-9 w-full border border-[#ced4da] bg-white px-3 text-[13px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                    >
                        <option value="">Todos los niveles educativos</option>
                        {#each formData.levels as level (level.id)}
                            <option value={level.id}>{level.name}</option>
                        {/each}
                    </select>
                </div>

                <div>
                    <label
                        for="wizard-shift-select"
                        class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-[#6c757d]"
                    >
                        Turno Escolar
                    </label>
                    <select
                        id="wizard-shift-select"
                        bind:value={selectedShiftId}
                        onchange={() => (selectedClassroomId = '')}
                        class="h-9 w-full border border-[#ced4da] bg-white px-3 text-[13px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                    >
                        <option value="">Todos los turnos</option>
                        {#each formData.shifts ?? [] as shift (shift.id)}
                            <option value={shift.id}>{shift.name}</option>
                        {/each}
                    </select>
                </div>

                <div>
                    <label
                        for="wizard-classroom-select"
                        class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-[#6c757d]"
                    >
                        Aula (Grado y Sección)
                    </label>
                    <select
                        id="wizard-classroom-select"
                        bind:value={selectedClassroomId}
                        class="h-9 w-full border border-[#ced4da] bg-white px-3 text-[13px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                    >
                        <option value="">Todas las aulas</option>
                        {#each filteredClassrooms as room (room.id)}
                            <option value={room.id}>
                                {room.full_name || `${room.grade} - ${room.section}`}{room.shift ? ` (${room.shift.name})` : ''}
                            </option>
                        {/each}
                    </select>
                </div>
            </div>

            <div
                class="flex items-center justify-between border-t border-[#eceef0] pt-4 dark:border-neutral-800"
            >
                <button
                    type="button"
                    onclick={() => goToStep(1)}
                    class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3.5 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    <ArrowLeft class="size-3.5" />
                    <span>Atrás</span>
                </button>
                <button
                    type="button"
                    onclick={() => goToStep(3)}
                    class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
                >
                    <span>Siguiente: Consultar Alumnos</span>
                    <ArrowRight class="size-3.5" />
                </button>
            </div>
        </div>
    {/if}

    <!-- STEP 3: Selección de Alumnos -->
    {#if currentStep === 3}
        <div class="space-y-5 p-6">
            <div class="border-b border-[#eceef0] pb-3 dark:border-neutral-800">
                <h3 class="text-[16px] font-semibold text-[#212529] dark:text-white">
                    Paso 3: Selección de Alumnos para Emisión
                </h3>
                <p class="mt-0.5 text-[13px] text-[#6c757d]">
                    Solo se emitirán identificaciones para alumnos que actualmente NO tengan un código QR activo.
                </p>
            </div>

            <!-- Stats Strip -->
            <div
                class="grid grid-cols-1 divide-y divide-[#dee2e6] border border-[#dee2e6] bg-[#f8f9fa] sm:grid-cols-3 sm:divide-x sm:divide-y-0 dark:divide-neutral-800 dark:border-neutral-800 dark:bg-neutral-950"
            >
                <div class="p-3.5">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#6c757d]">
                        Total Consultados
                    </span>
                    <p class="mt-0.5 text-xl font-bold text-[#212529] dark:text-white">
                        {totalSelected}
                    </p>
                </div>
                <div class="p-3.5">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#007a78] dark:text-teal-400">
                        Elegibles (Sin QR Activo)
                    </span>
                    <p class="mt-0.5 text-xl font-bold text-[#00A09D] dark:text-teal-400">
                        {withoutQrCount}
                    </p>
                </div>
                <div class="p-3.5">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#714B67] dark:text-purple-400">
                        Ya Cuentan con QR
                    </span>
                    <p class="mt-0.5 text-xl font-bold text-[#714B67] dark:text-purple-400">
                        {withActiveQrCount}
                    </p>
                </div>
            </div>

            {#if loadingCandidates}
                <div class="flex flex-col items-center justify-center py-10 text-[#6c757d]">
                    <Loader2 class="size-7 animate-spin text-[#00A09D]" />
                    <span class="mt-2.5 text-[13px]">Consultando alumnos elegibles...</span>
                </div>
            {:else if eligibleStudents.length === 0}
                <div
                    class="border border-amber-300 bg-amber-50 p-5 text-center text-[13px] text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300"
                >
                    Todos los alumnos del grupo seleccionado ya cuentan con una identificación QR activa. No hay carnets pendientes por emitir.
                </div>
            {:else}
                <div class="space-y-2.5">
                    <label
                        class="flex cursor-pointer items-center gap-2 text-[13px] font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        <input
                            type="checkbox"
                            checked={selectedStudentIds.length === eligibleStudents.length}
                            onchange={toggleSelectAll}
                            class="size-4 border-[#ced4da] text-[#00A09D] focus:ring-[#00A09D]"
                        />
                        <span>
                            Seleccionar todos ({selectedStudentIds.length} seleccionados)
                        </span>
                    </label>

                    <div
                        class="max-h-72 divide-y divide-[#eceef0] overflow-y-auto border border-[#dee2e6] dark:divide-neutral-800 dark:border-neutral-800"
                    >
                        {#each eligibleStudents as student (student.id)}
                            <div
                                class="flex items-center justify-between px-3.5 py-2.5 hover:bg-[#f8f9fa] dark:hover:bg-neutral-800/50"
                            >
                                <label class="flex cursor-pointer items-center gap-3">
                                    <input
                                        type="checkbox"
                                        checked={selectedStudentIds.includes(student.id)}
                                        onchange={() => toggleStudent(student.id)}
                                        class="size-4 border-[#ced4da] text-[#00A09D] focus:ring-[#00A09D]"
                                    />
                                    <div>
                                        <p class="text-[13px] font-semibold text-[#212529] dark:text-white">
                                            {student.full_name}
                                        </p>
                                        <p class="text-[11px] text-[#6c757d]">
                                            {student.code} • {student.classroom_name}{#if student.shift_name} • Turno {student.shift_name}{/if}
                                        </p>
                                    </div>
                                </label>
                                {#if !student.has_photo}
                                    <span
                                        class="border border-amber-300 bg-amber-50 px-2 py-0.5 text-[10px] font-bold uppercase text-amber-800 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
                                    >
                                        Foto pendiente
                                    </span>
                                {/if}
                            </div>
                        {/each}
                    </div>
                </div>
            {/if}

            <div
                class="flex items-center justify-between border-t border-[#eceef0] pt-4 dark:border-neutral-800"
            >
                <button
                    type="button"
                    onclick={() => goToStep(2)}
                    class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3.5 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    <ArrowLeft class="size-3.5" />
                    <span>Atrás</span>
                </button>
                <button
                    type="button"
                    disabled={selectedStudentIds.length === 0}
                    onclick={() => goToStep(4)}
                    class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784] disabled:opacity-50"
                >
                    <span>Siguiente: Ver Resumen</span>
                    <ArrowRight class="size-3.5" />
                </button>
            </div>
        </div>
    {/if}

    <!-- STEP 4: Resumen de Emisión -->
    {#if currentStep === 4}
        <div class="space-y-5 p-6">
            <div class="border-b border-[#eceef0] pb-3 dark:border-neutral-800">
                <h3 class="text-[16px] font-semibold text-[#212529] dark:text-white">
                    Paso 4: Resumen de la Emisión Masiva
                </h3>
                <p class="mt-0.5 text-[13px] text-[#6c757d]">
                    Verifica los parámetros antes de confirmar la generación criptográfica de tokens QR.
                </p>
            </div>

            <div
                class="space-y-2.5 border border-[#dee2e6] bg-[#f8f9fa] p-4 text-[13px] dark:border-neutral-800 dark:bg-neutral-950"
            >
                <div class="flex justify-between">
                    <span class="text-[#6c757d]">Año Académico:</span>
                    <span class="font-semibold text-[#212529] dark:text-white">
                        {formData.schoolYears.find((y) => y.id === selectedSchoolYearId)
                            ?.name || 'Todos'}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#6c757d]">Nivel Educativo:</span>
                    <span class="font-semibold text-[#212529] dark:text-white">
                        {formData.levels.find((l) => l.id === selectedLevelId)?.name ||
                            'Todos los niveles'}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#6c757d]">Turno Escolar:</span>
                    <span class="font-semibold text-[#212529] dark:text-white">
                        {(formData.shifts ?? []).find((s) => s.id === selectedShiftId)
                            ?.name || 'Todos los turnos'}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#6c757d]">Aula:</span>
                    <span class="font-semibold text-[#212529] dark:text-white">
                        {formData.classrooms.find((c) => c.id === selectedClassroomId)
                            ?.full_name || 'Todas las aulas'}
                    </span>
                </div>
                <div
                    class="flex justify-between border-t border-[#dee2e6] pt-2.5 dark:border-neutral-800"
                >
                    <span class="font-bold text-[#212529] dark:text-white">
                        Total Identificaciones a Emitir:
                    </span>
                    <span class="text-[15px] font-bold text-[#00A09D] dark:text-teal-400">
                        {selectedStudentIds.length} carnets
                    </span>
                </div>
            </div>

            <div>
                <label
                    for="wizard-batch-name"
                    class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-[#6c757d]"
                >
                    Nombre o Etiqueta del Lote (Opcional)
                </label>
                <input
                    id="wizard-batch-name"
                    type="text"
                    bind:value={batchName}
                    placeholder="Ej. Carnets Inicial y Primaria - Marzo 2026"
                    class="h-9 w-full border border-[#ced4da] bg-white px-3 text-[13px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                />
            </div>

            <div
                class="flex items-center justify-between border-t border-[#eceef0] pt-4 dark:border-neutral-800"
            >
                <button
                    type="button"
                    onclick={() => goToStep(3)}
                    class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3.5 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    <ArrowLeft class="size-3.5" />
                    <span>Atrás</span>
                </button>
                <button
                    type="button"
                    onclick={() => goToStep(5)}
                    class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
                >
                    <span>Siguiente: Confirmar Emisión</span>
                    <ArrowRight class="size-3.5" />
                </button>
            </div>
        </div>
    {/if}

    <!-- STEP 5: Confirmar -->
    {#if currentStep === 5}
        <div class="space-y-5 p-6">
            <div class="flex items-start gap-3.5">
                <div
                    class="flex size-10 shrink-0 items-center justify-center border border-[#00A09D]/40 bg-[#e6f6f5] text-[#00A09D] dark:bg-teal-950/60 dark:text-teal-400"
                >
                    <CheckCircle2 class="size-5" />
                </div>
                <div>
                    <h3 class="text-[16px] font-semibold text-[#212529] dark:text-white">
                        Confirmación Final de Emisión
                    </h3>
                    <p class="mt-1 text-[13px] text-[#4c4c4c] dark:text-neutral-400">
                        Estás a punto de emitir <strong>{selectedStudentIds.length}</strong> identificaciones QR seguras.
                        Cada carnet se generará con un token criptográfico único con hash SHA-256 almacenado y el código QR de alta resolución listo para imprimir.
                    </p>
                </div>
            </div>

            <div
                class="flex items-center justify-between border-t border-[#eceef0] pt-4 dark:border-neutral-800"
            >
                <button
                    type="button"
                    onclick={() => goToStep(4)}
                    disabled={isSubmitting}
                    class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3.5 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    <ArrowLeft class="size-3.5" />
                    <span>Atrás</span>
                </button>
                <button
                    type="button"
                    disabled={isSubmitting}
                    onclick={submitBatch}
                    class="inline-flex h-9 items-center gap-2 bg-[#00A09D] px-5 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784] disabled:opacity-50"
                >
                    {#if isSubmitting}
                        <Loader2 class="size-4 animate-spin" />
                        <span>Procesando Emisión...</span>
                    {:else}
                        <QrCode class="size-4" />
                        <span>Emitir {selectedStudentIds.length} Carnets Ahora</span>
                    {/if}
                </button>
            </div>
        </div>
    {/if}
</div>
