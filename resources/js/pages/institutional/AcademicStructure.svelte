<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión Institucional',
                href: institutionalRoutes.dashboard(),
            },
            {
                title: 'Estructura Educativa',
                href: institutionalRoutes.structure.index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router, useForm } from '@inertiajs/svelte';
    import Building2 from '@lucide/svelte/icons/building-2';
    import Clock from '@lucide/svelte/icons/clock';
    import DoorOpen from '@lucide/svelte/icons/door-open';
    import Edit from '@lucide/svelte/icons/edit';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Plus from '@lucide/svelte/icons/plus';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import Users from '@lucide/svelte/icons/users';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import { toUrl } from '@/lib/utils';
    import type { Classroom, EducationalLevel, Grade, SchoolShift } from '@/types/institutional';

    let {
        hierarchy = [],
        levels = [],
        grades = [],
        shifts = [],
    }: {
        hierarchy: EducationalLevel[];
        levels: EducationalLevel[];
        grades: Grade[];
        shifts: SchoolShift[];
    } = $props();

    // Active tab: 'structure' | 'shifts'
    let activeTab = $state<'structure' | 'shifts'>('structure');

    // Create Grade Modal
    let showGradeModal = $state<boolean>(false);
    const gradeForm = useForm(() => ({
        educational_level_id: levels[0]?.id ?? 1,
        name: '',
        code: '',
        display_order: 10,
    }));

    // Create/Edit Classroom Modal
    let showClassroomModal = $state<boolean>(false);
    let editingClassroom = $state<Classroom | null>(null);
    const classroomForm = useForm(() => ({
        educational_level_id: levels[0]?.id ?? 1,
        grade_id: null as number | null,
        school_shift_id: shifts[0]?.id ?? null,
        grade: '',
        section: '',
        capacity: 30,
        description: '',
    }));

    // Create/Edit Shift Modal
    let showShiftModal = $state<boolean>(false);
    let editingShift = $state<SchoolShift | null>(null);
    const shiftForm = useForm({
        name: '',
        code: '',
        start_time: '07:30',
        end_time: '13:30',
        custom_tolerance_minutes: null as number | null,
        custom_early_exit_tolerance_minutes: null as number | null,
        description: '',
    });

    function openCreateClassroom(levelId?: number, gradeId?: number, gradeName?: string) {
        editingClassroom = null;
        classroomForm.educational_level_id = levelId || (levels[0]?.id ?? 1);
        classroomForm.grade_id = gradeId || null;
        classroomForm.grade = gradeName || '';
        classroomForm.section = 'A';
        classroomForm.school_shift_id = shifts[0]?.id ?? null;
        classroomForm.capacity = 30;
        classroomForm.description = '';
        showClassroomModal = true;
    }

    function openEditClassroom(classroom: Classroom) {
        editingClassroom = classroom;
        classroomForm.educational_level_id = classroom.educational_level_id;
        classroomForm.grade_id = classroom.grade_id || null;
        classroomForm.grade = classroom.grade;
        classroomForm.section = classroom.section;
        classroomForm.school_shift_id = classroom.school_shift_id || (shifts[0]?.id ?? null);
        classroomForm.capacity = classroom.capacity || 30;
        classroomForm.description = classroom.description || '';
        showClassroomModal = true;
    }

    function handleSaveClassroom(e: Event) {
        e.preventDefault();
        if (editingClassroom) {
            classroomForm.put(toUrl(institutionalRoutes.classrooms.update({ classroom: editingClassroom.id })), {
                preserveScroll: true,
                onSuccess: () => {
                    showClassroomModal = false;
                },
            });
        } else {
            classroomForm.post(toUrl(institutionalRoutes.classrooms.store()), {
                preserveScroll: true,
                onSuccess: () => {
                    showClassroomModal = false;
                    classroomForm.reset();
                },
            });
        }
    }

    function handleSaveGrade(e: Event) {
        e.preventDefault();
        gradeForm.post(toUrl(institutionalRoutes.grades.store()), {
            preserveScroll: true,
            onSuccess: () => {
                showGradeModal = false;
                gradeForm.reset();
            },
        });
    }

    function handleDeleteGrade(grade: Grade) {
        if (!confirm(`¿Está seguro de eliminar el grado "${grade.name}"?`)) return;

        router.delete(toUrl(institutionalRoutes.grades.destroy({ grade: grade.id })), {
            preserveScroll: true,
        });
    }

    function openCreateShift() {
        editingShift = null;
        shiftForm.name = '';
        shiftForm.code = '';
        shiftForm.start_time = '07:30';
        shiftForm.end_time = '13:30';
        shiftForm.custom_tolerance_minutes = null;
        shiftForm.custom_early_exit_tolerance_minutes = null;
        shiftForm.description = '';
        showShiftModal = true;
    }

    function openEditShift(shift: SchoolShift) {
        editingShift = shift;
        shiftForm.name = shift.name;
        shiftForm.code = shift.code;
        shiftForm.start_time = shift.start_time.substring(0, 5);
        shiftForm.end_time = shift.end_time.substring(0, 5);
        shiftForm.custom_tolerance_minutes = shift.custom_tolerance_minutes ?? null;
        shiftForm.custom_early_exit_tolerance_minutes = shift.custom_early_exit_tolerance_minutes ?? null;
        shiftForm.description = shift.description || '';
        showShiftModal = true;
    }

    function handleSaveShift(e: Event) {
        e.preventDefault();
        if (editingShift) {
            shiftForm.put(toUrl(institutionalRoutes.shifts.update({ schoolShift: editingShift.id })), {
                preserveScroll: true,
                onSuccess: () => {
                    showShiftModal = false;
                },
            });
        } else {
            shiftForm.post(toUrl(institutionalRoutes.shifts.store()), {
                preserveScroll: true,
                onSuccess: () => {
                    showShiftModal = false;
                    shiftForm.reset();
                },
            });
        }
    }
</script>

<AppHead title="Estructura Educativa - Niveles, Grados, Secciones y Turnos" />

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">
                Estructura Educativa y Turnos
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Organización jerárquica de Niveles → Grados → Secciones con sus correspondientes turnos y capacidades.
            </p>
        </div>

        <div class="flex items-center gap-2">
            {#if activeTab === 'structure'}
                <button
                    type="button"
                    onclick={() => showGradeModal = true}
                    class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <Plus class="h-3.5 w-3.5" />
                    <span>Nuevo Grado</span>
                </button>
                <button
                    type="button"
                    onclick={() => openCreateClassroom()}
                    class="inline-flex items-center gap-1.5 rounded-lg bg-neutral-900 px-3.5 py-2 text-xs font-bold text-white shadow-xs hover:bg-neutral-800 dark:bg-white dark:text-neutral-950"
                >
                    <Plus class="h-3.5 w-3.5" />
                    <span>Nueva Sección / Aula</span>
                </button>
            {:else}
                <button
                    type="button"
                    onclick={openCreateShift}
                    class="inline-flex items-center gap-1.5 rounded-lg bg-neutral-900 px-3.5 py-2 text-xs font-bold text-white shadow-xs hover:bg-neutral-800 dark:bg-white dark:text-neutral-950"
                >
                    <Plus class="h-3.5 w-3.5" />
                    <span>Nuevo Turno</span>
                </button>
            {/if}
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-neutral-200 dark:border-neutral-800">
        <button
            type="button"
            onclick={() => activeTab = 'structure'}
            class="flex items-center gap-2 border-b-2 py-3 px-4 text-xs font-bold transition-all {activeTab === 'structure'
                ? 'border-neutral-900 text-neutral-900 dark:border-white dark:text-white'
                : 'border-transparent text-neutral-500 hover:text-neutral-700 dark:text-neutral-400'}"
        >
            <GraduationCap class="h-4 w-4" />
            <span>Jerarquía Académica (Niveles, Grados, Secciones)</span>
        </button>

        <button
            type="button"
            onclick={() => activeTab = 'shifts'}
            class="flex items-center gap-2 border-b-2 py-3 px-4 text-xs font-bold transition-all {activeTab === 'shifts'
                ? 'border-neutral-900 text-neutral-900 dark:border-white dark:text-white'
                : 'border-transparent text-neutral-500 hover:text-neutral-700 dark:text-neutral-400'}"
        >
            <Clock class="h-4 w-4" />
            <span>Catálogo de Turnos Horarios</span>
        </button>
    </div>

    {#if activeTab === 'structure'}
        <!-- Hierarchy Tree Layout -->
        <div class="space-y-6">
            {#each hierarchy as level (level.id)}
                <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
                    <!-- Level Header -->
                    <div class="flex items-center justify-between border-b border-neutral-100 pb-3 dark:border-neutral-800">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-neutral-100 text-neutral-800 dark:bg-neutral-800 dark:text-neutral-200 font-black">
                                {level.code}
                            </div>
                            <div>
                                <h3 class="text-base font-black text-neutral-900 dark:text-white">
                                    Nivel {level.name}
                                </h3>
                                <p class="text-xs text-neutral-500">
                                    {level.grades?.length || 0} grados configurados • {level.classrooms?.length || 0} aulas registradas
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            onclick={() => openCreateClassroom(level.id)}
                            class="text-xs font-bold text-neutral-700 hover:text-neutral-900 dark:text-neutral-300 dark:hover:text-white inline-flex items-center gap-1"
                        >
                            <Plus class="h-3.5 w-3.5" />
                            <span>Añadir Aula a {level.name}</span>
                        </button>
                    </div>

                    <!-- Grades and their Sections -->
                    <div class="mt-4 space-y-4">
                        {#if !level.grades || level.grades.length === 0}
                            <p class="py-6 text-center text-xs text-neutral-400">
                                No hay grados registrados en este nivel.
                            </p>
                        {:else}
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                {#each level.grades as grade (grade.id)}
                                    <div class="rounded-xl border border-neutral-200 bg-neutral-50/50 p-3.5 dark:border-neutral-700/60 dark:bg-neutral-800/40">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center gap-2">
                                                <span class="rounded bg-neutral-200 px-1.5 py-0.5 text-[10px] font-mono font-bold text-neutral-700 dark:bg-neutral-700 dark:text-neutral-200">
                                                    {grade.code}
                                                </span>
                                                <h4 class="text-sm font-bold text-neutral-900 dark:text-white">
                                                    {grade.name}
                                                </h4>
                                            </div>

                                            <button
                                                type="button"
                                                onclick={() => handleDeleteGrade(grade)}
                                                class="text-neutral-400 hover:text-rose-600"
                                                title="Eliminar grado"
                                            >
                                                <Trash2 class="h-3.5 w-3.5" />
                                            </button>
                                        </div>

                                        <!-- Classrooms in this grade -->
                                        <div class="mt-3 space-y-1.5">
                                            {#each (level.classrooms || []).filter(c => c.grade === grade.name || c.grade_id === grade.id) as section (section.id)}
                                                <div class="flex items-center justify-between rounded-lg border border-neutral-200 bg-white p-2 text-xs shadow-2xs dark:border-neutral-700 dark:bg-neutral-900">
                                                    <div class="flex items-center gap-2">
                                                        <span class="flex h-6 w-6 items-center justify-center rounded-md bg-neutral-100 font-black text-neutral-800 dark:bg-neutral-800 dark:text-neutral-200 text-xs">
                                                            {section.section}
                                                        </span>
                                                        <div>
                                                            <div class="font-bold text-neutral-900 dark:text-white">
                                                                Sección {section.section}
                                                            </div>
                                                            <div class="text-[10px] text-neutral-400">
                                                                Cap: {section.capacity || 30} {section.shift ? `• Turno ${section.shift.name}` : ''}
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <button
                                                        type="button"
                                                        onclick={() => openEditClassroom(section)}
                                                        class="rounded p-1 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-700 dark:hover:bg-neutral-800"
                                                        title="Editar aula"
                                                    >
                                                        <Edit class="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            {/each}

                                            <button
                                                type="button"
                                                onclick={() => openCreateClassroom(level.id, grade.id, grade.name)}
                                                class="w-full rounded-lg border border-dashed border-neutral-300 py-1.5 text-center text-[11px] font-medium text-neutral-500 hover:border-neutral-400 hover:bg-white dark:border-neutral-700 dark:hover:bg-neutral-800"
                                            >
                                                + Añadir sección
                                            </button>
                                        </div>
                                    </div>
                                {/each}
                            </div>
                        {/if}
                    </div>
                </div>
            {/each}
        </div>
    {:else}
        <!-- Shifts Management View -->
        <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <h3 class="text-base font-bold text-neutral-900 dark:text-white mb-2">
                Turnos Horarios Escolares
            </h3>
            <p class="text-xs text-neutral-500 mb-6">
                Horarios oficiales referenciales asignados a cada sección para el control de asistencia.
            </p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                {#each shifts as shift (shift.id)}
                    <div class="rounded-xl border border-neutral-200 bg-neutral-50/60 p-4 shadow-xs dark:border-neutral-700 dark:bg-neutral-800/40">
                        <div class="flex items-center justify-between">
                            <span class="rounded bg-neutral-200 px-2 py-0.5 text-xs font-mono font-bold text-neutral-800 dark:bg-neutral-700 dark:text-neutral-200">
                                {shift.code}
                            </span>
                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                Activo
                            </span>
                        </div>

                        <h4 class="mt-2 text-lg font-black text-neutral-900 dark:text-white">
                            Turno {shift.name}
                        </h4>

                        <div class="mt-1 flex items-center gap-1.5 text-sm font-mono font-bold text-neutral-700 dark:text-neutral-300">
                            <Clock class="h-4 w-4 text-neutral-400" />
                            <span>{shift.start_time.substring(0, 5)} - {shift.end_time.substring(0, 5)}</span>
                        </div>

                        {#if shift.description}
                            <p class="mt-2 text-xs text-neutral-500">
                                {shift.description}
                            </p>
                        {/if}

                        <div class="mt-4 pt-3 border-t border-neutral-200 dark:border-neutral-700 flex justify-end">
                            <button
                                type="button"
                                onclick={() => openEditShift(shift)}
                                class="text-xs font-bold text-neutral-700 hover:text-neutral-900 dark:text-neutral-300 dark:hover:text-white"
                            >
                                Modificar Horario
                            </button>
                        </div>
                    </div>
                {/each}
            </div>
        </div>
    {/if}
</div>

<!-- Modal: Grado -->
{#if showGradeModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="relative w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-2xl dark:border-neutral-800 dark:bg-neutral-900">
            <button type="button" onclick={() => showGradeModal = false} class="absolute top-4 right-4 text-neutral-400 hover:text-neutral-600">
                <X class="h-5 w-5" />
            </button>

            <h3 class="text-base font-bold text-neutral-900 dark:text-white">Registrar Grado Académico</h3>

            <form onsubmit={handleSaveGrade} class="mt-4 space-y-4">
                <div>
                    <label for="grade-level" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Nivel Educativo</label>
                    <select
                        id="grade-level"
                        bind:value={gradeForm.educational_level_id}
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    >
                        {#each levels as lvl}
                            <option value={lvl.id}>{lvl.name}</option>
                        {/each}
                    </select>
                </div>

                <div>
                    <label for="grade-name" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Nombre del Grado</label>
                    <input
                        id="grade-name"
                        type="text"
                        bind:value={gradeForm.name}
                        placeholder="Ej: 1.º grado"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        required
                    />
                </div>

                <div>
                    <label for="grade-code" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Código Único</label>
                    <input
                        id="grade-code"
                        type="text"
                        bind:value={gradeForm.code}
                        placeholder="Ej: 1P"
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        required
                    />
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" onclick={() => showGradeModal = false} class="rounded-lg border border-neutral-200 px-3 py-2 text-xs font-medium">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-neutral-900 px-4 py-2 text-xs font-bold text-white dark:bg-white dark:text-neutral-900">Crear Grado</button>
                </div>
            </form>
        </div>
    </div>
{/if}

<!-- Modal: Aula / Sección -->
{#if showClassroomModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="relative w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-2xl dark:border-neutral-800 dark:bg-neutral-900">
            <button type="button" onclick={() => showClassroomModal = false} class="absolute top-4 right-4 text-neutral-400 hover:text-neutral-600">
                <X class="h-5 w-5" />
            </button>

            <h3 class="text-base font-bold text-neutral-900 dark:text-white">
                {editingClassroom ? 'Editar Aula / Sección' : 'Registrar Aula / Sección'}
            </h3>

            <form onsubmit={handleSaveClassroom} class="mt-4 space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="class-level" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Nivel</label>
                        <select
                            id="class-level"
                            bind:value={classroomForm.educational_level_id}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        >
                            {#each levels as lvl}
                                <option value={lvl.id}>{lvl.name}</option>
                            {/each}
                        </select>
                    </div>

                    <div>
                        <label for="class-grade-select" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Grado</label>
                        <input
                            id="class-grade-select"
                            type="text"
                            bind:value={classroomForm.grade}
                            placeholder="Ej: 1.º grado"
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            required
                        />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="class-section" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Sección</label>
                        <input
                            id="class-section"
                            type="text"
                            bind:value={classroomForm.section}
                            placeholder="A"
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            required
                        />
                    </div>

                    <div>
                        <label for="class-capacity" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Capacidad Máxima</label>
                        <input
                            id="class-capacity"
                            type="number"
                            min="1"
                            bind:value={classroomForm.capacity}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        />
                    </div>
                </div>

                <div>
                    <label for="class-shift" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Turno Horario</label>
                    <select
                        id="class-shift"
                        bind:value={classroomForm.school_shift_id}
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                    >
                        {#each shifts as shift}
                            <option value={shift.id}>Turno {shift.name} ({shift.start_time.substring(0, 5)} - {shift.end_time.substring(0, 5)})</option>
                        {/each}
                    </select>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" onclick={() => showClassroomModal = false} class="rounded-lg border border-neutral-200 px-3 py-2 text-xs font-medium">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-neutral-900 px-4 py-2 text-xs font-bold text-white dark:bg-white dark:text-neutral-900">
                        {editingClassroom ? 'Guardar Cambios' : 'Registrar Aula'}
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}

<!-- Modal: Turno Horario -->
{#if showShiftModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="relative w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-2xl dark:border-neutral-800 dark:bg-neutral-900">
            <button type="button" onclick={() => showShiftModal = false} class="absolute top-4 right-4 text-neutral-400 hover:text-neutral-600">
                <X class="h-5 w-5" />
            </button>

            <h3 class="text-base font-bold text-neutral-900 dark:text-white">
                {editingShift ? 'Modificar Turno' : 'Crear Turno Horario'}
            </h3>

            <form onsubmit={handleSaveShift} class="mt-4 space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="shift-name" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Nombre</label>
                        <input
                            id="shift-name"
                            type="text"
                            bind:value={shiftForm.name}
                            placeholder="Ej: Mañana"
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            required
                        />
                    </div>
                    <div>
                        <label for="shift-code" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Código</label>
                        <input
                            id="shift-code"
                            type="text"
                            bind:value={shiftForm.code}
                            placeholder="MORNING"
                            disabled={Boolean(editingShift)}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs font-mono text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white disabled:bg-neutral-100"
                            required
                        />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="shift-start" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Hora Inicio</label>
                        <input
                            id="shift-start"
                            type="time"
                            bind:value={shiftForm.start_time}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            required
                        />
                    </div>
                    <div>
                        <label for="shift-end" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">Hora Fin</label>
                        <input
                            id="shift-end"
                            type="time"
                            bind:value={shiftForm.end_time}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            required
                        />
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3">
                    <div>
                        <label for="shift-tolerance" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                            Tolerancia Ingreso
                        </label>
                        <input
                            id="shift-tolerance"
                            type="number"
                            min="0"
                            max="120"
                            placeholder="Por defecto (colegio)"
                            bind:value={shiftForm.custom_tolerance_minutes}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        />
                    </div>
                    <div>
                        <label for="shift-early-exit" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                            Anticipación Salida
                        </label>
                        <input
                            id="shift-early-exit"
                            type="number"
                            min="0"
                            max="120"
                            placeholder="Por defecto (colegio)"
                            bind:value={shiftForm.custom_early_exit_tolerance_minutes}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        />
                    </div>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" onclick={() => showShiftModal = false} class="rounded-lg border border-neutral-200 px-3 py-2 text-xs font-medium">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-neutral-900 px-4 py-2 text-xs font-bold text-white dark:bg-white dark:text-neutral-900">
                        {editingShift ? 'Guardar Cambios' : 'Crear Turno'}
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}
