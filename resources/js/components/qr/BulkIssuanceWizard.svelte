<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import ArrowRight from '@lucide/svelte/icons/arrow-right';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import FileDown from '@lucide/svelte/icons/file-down';
    import Loader2 from '@lucide/svelte/icons/loader-2';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import Users from '@lucide/svelte/icons/users';
    import qrRoutes from '@/routes/qr';
    import type { EducationalLevel, Classroom, SchoolYear } from '@/types';

    let {
        formData,
    }: {
        formData: {
            levels: EducationalLevel[];
            classrooms: Classroom[];
            schoolYears: SchoolYear[];
            activeYear?: SchoolYear | null;
        };
    } = $props();

    // Wizard steps: 1 to 7
    let currentStep = $state(1);

    // Form inputs
    let selectedSchoolYearId = $state<number | ''>(formData.activeYear?.id || '');
    let selectedLevelId = $state<number | ''>('');
    let selectedClassroomId = $state<number | ''>('');
    let batchName = $state('');

    // Query state
    let loadingCandidates = $state(false);
    let totalSelected = $state(0);
    let withoutQrCount = $state(0);
    let withActiveQrCount = $state(0);
    let eligibleStudents = $state<Array<{
        id: number;
        code: string;
        full_name: string;
        classroom_name: string;
        photo_url?: string | null;
        has_photo: boolean;
    }>>([]);

    let selectedStudentIds = $state<number[]>([]);
    let isSubmitting = $state(false);
    let submitError = $state<string | null>(null);

    const filteredClassrooms = $derived(
        selectedLevelId
            ? formData.classrooms.filter(c => c.educational_level_id === Number(selectedLevelId))
            : formData.classrooms
    );

    async function fetchCandidates() {
        loadingCandidates = true;
        try {
            const params = new URLSearchParams();
            if (selectedSchoolYearId) params.append('school_year_id', String(selectedSchoolYearId));
            if (selectedLevelId) params.append('educational_level_id', String(selectedLevelId));
            if (selectedClassroomId) params.append('classroom_id', String(selectedClassroomId));

            const res = await fetch(`${qrRoutes.bulk.candidates()}?${params.toString()}`);
            if (res.ok) {
                const data = await res.json();
                totalSelected = data.total_selected;
                withoutQrCount = data.without_qr_count;
                withActiveQrCount = data.with_active_qr_count;
                eligibleStudents = data.eligible_students;
                // Pre-select all eligible students (without QR)
                selectedStudentIds = data.eligible_students.map((s: any) => s.id);
            }
        } catch (e) {
            console.error('Error fetching candidates:', e);
        } finally {
            loadingCandidates = false;
        }
    }

    function toggleStudent(id: number) {
        if (selectedStudentIds.includes(id)) {
            selectedStudentIds = selectedStudentIds.filter(x => x !== id);
        } else {
            selectedStudentIds = [...selectedStudentIds, id];
        }
    }

    function toggleSelectAll() {
        if (selectedStudentIds.length === eligibleStudents.length) {
            selectedStudentIds = [];
        } else {
            selectedStudentIds = eligibleStudents.map(s => s.id);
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
                classroom_id: selectedClassroomId || undefined,
                student_ids: selectedStudentIds,
                batch_name: batchName || undefined,
            },
            {
                onError: (errors) => {
                    isSubmitting = false;
                    submitError = Object.values(errors)[0] as string || 'Error al procesar la emisión masiva.';
                },
                onFinish: () => {
                    isSubmitting = false;
                },
            }
        );
    }
</script>

<div class="mx-auto max-w-4xl space-y-8">
    <!-- Stepper indicator -->
    <div class="rounded-2xl border border-neutral-200/80 bg-white p-4 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex items-center justify-between overflow-x-auto">
            {#each [
                { num: 1, title: 'Año' },
                { num: 2, title: 'Aula' },
                { num: 3, title: 'Alumnos' },
                { num: 4, title: 'Resumen' },
                { num: 5, title: 'Confirmar' }
            ] as s}
                <div class="flex items-center gap-2">
                    <span
                        class="flex size-7 items-center justify-center rounded-full text-xs font-bold {currentStep === s.num
                            ? 'bg-blue-600 text-white'
                            : currentStep > s.num
                              ? 'bg-emerald-500 text-white'
                              : 'bg-neutral-100 text-neutral-500 dark:bg-neutral-800'}"
                    >
                        {currentStep > s.num ? '✓' : s.num}
                    </span>
                    <span class="text-xs font-semibold {currentStep === s.num ? 'text-neutral-900 dark:text-white' : 'text-neutral-400'}">
                        {s.title}
                    </span>
                    {#if s.num < 5}
                        <div class="h-0.5 w-6 sm:w-12 bg-neutral-200 dark:bg-neutral-800"></div>
                    {/if}
                </div>
            {/each}
        </div>
    </div>

    {#if submitError}
        <div class="flex items-center gap-3 rounded-2xl bg-rose-50 p-4 text-sm text-rose-700 dark:bg-rose-950/50 dark:text-rose-300">
            <AlertCircle class="size-5 shrink-0" />
            <span>{submitError}</span>
        </div>
    {/if}

    <!-- STEP 1: Año Escolar -->
    {#if currentStep === 1}
        <div class="space-y-6 rounded-2xl border border-neutral-200/80 bg-white p-6 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <div>
                <h3 class="text-lg font-bold text-neutral-900 dark:text-white">Paso 1: Seleccionar Año Escolar</h3>
                <p class="text-sm text-neutral-500">Selecciona el periodo académico para la emisión de identificaciones escolares.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                {#each formData.schoolYears as year (year.id)}
                    <button
                        type="button"
                        onclick={() => (selectedSchoolYearId = year.id)}
                        class="flex flex-col items-start gap-1 rounded-2xl border-2 p-5 text-left transition-all {selectedSchoolYearId === year.id
                            ? 'border-blue-600 bg-blue-50/50 dark:border-blue-500 dark:bg-blue-950/30'
                            : 'border-neutral-200 hover:border-neutral-300 dark:border-neutral-800 dark:hover:border-neutral-700'}"
                    >
                        <div class="flex w-full items-center justify-between">
                            <span class="text-base font-bold text-neutral-900 dark:text-white">
                                Año Académico {year.name}
                            </span>
                            {#if year.is_active}
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                    Año Activo
                                </span>
                            {/if}
                        </div>
                        <span class="text-xs text-neutral-400">
                            Desde {new Date(year.starts_at).toLocaleDateString()} hasta {new Date(year.ends_at).toLocaleDateString()}
                        </span>
                    </button>
                {/each}
            </div>

            <div class="flex justify-end pt-4">
                <button
                    type="button"
                    onclick={() => goToStep(2)}
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-2xs hover:bg-blue-700"
                >
                    <span>Siguiente: Nivel y Aula</span>
                    <ArrowRight class="size-4" />
                </button>
            </div>
        </div>
    {/if}

    <!-- STEP 2: Nivel y Aula -->
    {#if currentStep === 2}
        <div class="space-y-6 rounded-2xl border border-neutral-200/80 bg-white p-6 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <div>
                <h3 class="text-lg font-bold text-neutral-900 dark:text-white">Paso 2: Filtrar por Nivel Educativo y Aula</h3>
                <p class="text-sm text-neutral-500">Puedes seleccionar toda la institución, un nivel específico o un aula determinada.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="wizard-level-select" class="block text-xs font-bold uppercase tracking-wider text-neutral-500 mb-2">
                        Nivel Educativo
                    </label>
                    <select
                        id="wizard-level-select"
                        bind:value={selectedLevelId}
                        onchange={() => (selectedClassroomId = '')}
                        class="h-11 w-full rounded-xl border border-neutral-200 bg-neutral-50/50 px-3 text-sm text-neutral-900 focus:border-blue-500 focus:bg-white focus:outline-none dark:border-neutral-800 dark:bg-neutral-950 dark:text-white"
                    >
                        <option value="">Todos los niveles educativos</option>
                        {#each formData.levels as level (level.id)}
                            <option value={level.id}>{level.name}</option>
                        {/each}
                    </select>
                </div>

                <div>
                    <label for="wizard-classroom-select" class="block text-xs font-bold uppercase tracking-wider text-neutral-500 mb-2">
                        Aula (Grado y Sección)
                    </label>
                    <select
                        id="wizard-classroom-select"
                        bind:value={selectedClassroomId}
                        class="h-11 w-full rounded-xl border border-neutral-200 bg-neutral-50/50 px-3 text-sm text-neutral-900 focus:border-blue-500 focus:bg-white focus:outline-none dark:border-neutral-800 dark:bg-neutral-950 dark:text-white"
                    >
                        <option value="">Todas las aulas</option>
                        {#each filteredClassrooms as room (room.id)}
                            <option value={room.id}>{room.full_name || `${room.grade} - ${room.section}`}</option>
                        {/each}
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-between pt-4">
                <button
                    type="button"
                    onclick={() => goToStep(1)}
                    class="inline-flex items-center gap-2 rounded-xl border border-neutral-200 px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-800 dark:text-neutral-300"
                >
                    <ArrowLeft class="size-4" />
                    <span>Atrás</span>
                </button>
                <button
                    type="button"
                    onclick={() => goToStep(3)}
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-2xs hover:bg-blue-700"
                >
                    <span>Siguiente: Consultar Alumnos</span>
                    <ArrowRight class="size-4" />
                </button>
            </div>
        </div>
    {/if}

    <!-- STEP 3: Selección de Alumnos -->
    {#if currentStep === 3}
        <div class="space-y-6 rounded-2xl border border-neutral-200/80 bg-white p-6 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <div>
                <h3 class="text-lg font-bold text-neutral-900 dark:text-white">Paso 3: Selección de Alumnos para Emisión</h3>
                <p class="text-sm text-neutral-500">Solo se emitirán identificaciones para alumnos que actualmente NO tengan un código QR activo.</p>
            </div>

            <!-- Stats Bar -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-xl bg-neutral-50 p-4 border border-neutral-200/60 dark:bg-neutral-950/60 dark:border-neutral-800">
                    <span class="text-xs font-semibold text-neutral-500">Total Alumnos Consultados</span>
                    <p class="text-2xl font-black text-neutral-900 dark:text-white">{totalSelected}</p>
                </div>
                <div class="rounded-xl bg-emerald-50 p-4 border border-emerald-200/60 dark:bg-emerald-950/40 dark:border-emerald-800">
                    <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">Elegibles (Sin QR Activo)</span>
                    <p class="text-2xl font-black text-emerald-700 dark:text-emerald-400">{withoutQrCount}</p>
                </div>
                <div class="rounded-xl bg-blue-50 p-4 border border-blue-200/60 dark:bg-blue-950/40 dark:border-blue-800">
                    <span class="text-xs font-semibold text-blue-700 dark:text-blue-400">Ya Cuentan con QR Activo</span>
                    <p class="text-2xl font-black text-blue-700 dark:text-blue-400">{withActiveQrCount}</p>
                </div>
            </div>

            {#if loadingCandidates}
                <div class="flex flex-col items-center justify-center py-12 text-neutral-400">
                    <Loader2 class="size-8 animate-spin" />
                    <span class="mt-3 text-sm">Consultando alumnos elegibles...</span>
                </div>
            {:else if eligibleStudents.length === 0}
                <div class="rounded-xl bg-amber-50 p-6 text-center text-sm text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                    Todos los alumnos del grupo seleccionado ya cuentan con una identificación QR activa. No hay carnets pendientes por emitir.
                </div>
            {:else}
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 cursor-pointer text-sm font-semibold text-neutral-700 dark:text-neutral-300">
                            <input
                                type="checkbox"
                                checked={selectedStudentIds.length === eligibleStudents.length}
                                onchange={toggleSelectAll}
                                class="size-4 rounded-md border-neutral-300 text-blue-600 focus:ring-blue-500"
                            />
                            <span>Seleccionar todos ({selectedStudentIds.length} seleccionados)</span>
                        </label>
                    </div>

                    <div class="max-h-72 overflow-y-auto divide-y divide-neutral-200 rounded-xl border border-neutral-200 dark:divide-neutral-800 dark:border-neutral-800">
                        {#each eligibleStudents as student (student.id)}
                            <div class="flex items-center justify-between p-3 hover:bg-neutral-50 dark:hover:bg-neutral-800/50">
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        checked={selectedStudentIds.includes(student.id)}
                                        onchange={() => toggleStudent(student.id)}
                                        class="size-4 rounded-md border-neutral-300 text-blue-600 focus:ring-blue-500"
                                    />
                                    <div>
                                        <p class="text-sm font-bold text-neutral-900 dark:text-white">{student.full_name}</p>
                                        <p class="text-xs text-neutral-500">{student.code} • {student.classroom_name}</p>
                                    </div>
                                </label>
                                {#if !student.has_photo}
                                    <span class="text-[10px] font-bold text-amber-600 bg-amber-50 px-2 py-0.5 rounded-md dark:bg-amber-950/60 dark:text-amber-400">
                                        Foto pendiente
                                    </span>
                                {/if}
                            </div>
                        {/each}
                    </div>
                </div>
            {/if}

            <div class="flex items-center justify-between pt-4">
                <button
                    type="button"
                    onclick={() => goToStep(2)}
                    class="inline-flex items-center gap-2 rounded-xl border border-neutral-200 px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-800 dark:text-neutral-300"
                >
                    <ArrowLeft class="size-4" />
                    <span>Atrás</span>
                </button>
                <button
                    type="button"
                    disabled={selectedStudentIds.length === 0}
                    onclick={() => goToStep(4)}
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-2xs hover:bg-blue-700 disabled:opacity-50"
                >
                    <span>Siguiente: Ver Resumen</span>
                    <ArrowRight class="size-4" />
                </button>
            </div>
        </div>
    {/if}

    <!-- STEP 4: Resumen de Emisión -->
    {#if currentStep === 4}
        <div class="space-y-6 rounded-2xl border border-neutral-200/80 bg-white p-6 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <div>
                <h3 class="text-lg font-bold text-neutral-900 dark:text-white">Paso 4: Resumen de la Emisión Masiva</h3>
                <p class="text-sm text-neutral-500">Verifica los parámetros antes de confirmar la generación criptográfica de tokens QR.</p>
            </div>

            <div class="rounded-xl border border-neutral-200/80 bg-neutral-50/50 p-5 space-y-3 dark:border-neutral-800 dark:bg-neutral-950/50">
                <div class="flex justify-between text-sm">
                    <span class="text-neutral-500">Año Académico:</span>
                    <span class="font-bold text-neutral-900 dark:text-white">
                        {formData.schoolYears.find(y => y.id === selectedSchoolYearId)?.name || 'Todos'}
                    </span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-neutral-500">Nivel Educativo:</span>
                    <span class="font-bold text-neutral-900 dark:text-white">
                        {formData.levels.find(l => l.id === selectedLevelId)?.name || 'Todos los niveles'}
                    </span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-neutral-500">Aula:</span>
                    <span class="font-bold text-neutral-900 dark:text-white">
                        {formData.classrooms.find(c => c.id === selectedClassroomId)?.full_name || 'Todas las aulas'}
                    </span>
                </div>
                <div class="flex justify-between text-sm border-t border-neutral-200 pt-3 dark:border-neutral-800">
                    <span class="font-bold text-neutral-900 dark:text-white">Total Identificaciones a Emitir:</span>
                    <span class="text-lg font-black text-blue-600 dark:text-blue-400">{selectedStudentIds.length} carnets</span>
                </div>
            </div>

            <div>
                <label for="wizard-batch-name" class="block text-xs font-bold uppercase tracking-wider text-neutral-500 mb-2">
                    Nombre o Etiqueta del Lote (Opcional)
                </label>
                <input
                    id="wizard-batch-name"
                    type="text"
                    bind:value={batchName}
                    placeholder="Ej. Carnets Inicial y Primaria - Marzo 2026"
                    class="h-11 w-full rounded-xl border border-neutral-200 bg-neutral-50/50 px-3 text-sm text-neutral-900 focus:border-blue-500 focus:bg-white focus:outline-none dark:border-neutral-800 dark:bg-neutral-950 dark:text-white"
                />
            </div>

            <div class="flex items-center justify-between pt-4">
                <button
                    type="button"
                    onclick={() => goToStep(3)}
                    class="inline-flex items-center gap-2 rounded-xl border border-neutral-200 px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-800 dark:text-neutral-300"
                >
                    <ArrowLeft class="size-4" />
                    <span>Atrás</span>
                </button>
                <button
                    type="button"
                    onclick={() => goToStep(5)}
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-2xs hover:bg-blue-700"
                >
                    <span>Siguiente: Confirmar Emisión</span>
                    <ArrowRight class="size-4" />
                </button>
            </div>
        </div>
    {/if}

    <!-- STEP 5: Confirmar -->
    {#if currentStep === 5}
        <div class="space-y-6 rounded-2xl border border-neutral-200/80 bg-white p-6 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex items-start gap-4">
                <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400">
                    <CheckCircle2 class="size-6" />
                </div>
                <div>
                    <h3 class="text-lg font-bold text-neutral-900 dark:text-white">Confirmación Final de Emisión</h3>
                    <p class="mt-1 text-sm text-neutral-500">
                        Estás a punto de emitir {selectedStudentIds.length} identificaciones QR seguras.
                        Cada carnet se generará con un token criptográfico único con hash SHA-256 almacenado y el código QR de alta resolución listo para imprimir.
                    </p>
                </div>
            </div>

            <div class="flex items-center justify-between pt-6 border-t border-neutral-200/80 dark:border-neutral-800">
                <button
                    type="button"
                    onclick={() => goToStep(4)}
                    disabled={isSubmitting}
                    class="inline-flex items-center gap-2 rounded-xl border border-neutral-200 px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-800 dark:text-neutral-300"
                >
                    <ArrowLeft class="size-4" />
                    <span>Atrás</span>
                </button>
                <button
                    type="button"
                    disabled={isSubmitting}
                    onclick={submitBatch}
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-bold text-white shadow-md hover:bg-blue-700 disabled:opacity-50"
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
