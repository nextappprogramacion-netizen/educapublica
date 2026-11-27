<script module lang="ts">
    import studentsRoutes from '@/routes/students';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión de Alumnos',
                href: studentsRoutes.index(),
            },
        ],
    };
</script>

<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import Calendar from '@lucide/svelte/icons/calendar';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Layers from '@lucide/svelte/icons/layers';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Users from '@lucide/svelte/icons/users';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import academic from '@/routes/academic';
    import students from '@/routes/students';
    import type { Classroom, EducationalLevel } from '@/types';

    let {
        classrooms = [],
        levels = [],
        selectedLevelId = null,
    }: {
        classrooms: Classroom[];
        levels: EducationalLevel[];
        selectedLevelId?: number | null;
    } = $props();

    const flash = $derived(page.props.flash as { success?: string; error?: string } | undefined);

    let filterLevel = $state(selectedLevelId ? String(selectedLevelId) : '');

    function handleFilterLevelChange() {
        router.get(students.classrooms.index(), filterLevel ? { level_id: filterLevel } : {}, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    // Modal state
    let modalOpen = $state(false);
    let editingClassroom = $state<Classroom | null>(null);
    let educationalLevelId = $state(levels[0] ? String(levels[0].id) : '');
    let grade = $state('');
    let section = $state('A');
    let description = $state('');
    let isActive = $state(true);
    let isSubmitting = $state(false);
    let formError = $state<string | null>(null);

    function openCreateModal() {
        editingClassroom = null;
        educationalLevelId = filterLevel || (levels[0] ? String(levels[0].id) : '');
        grade = '';
        section = 'A';
        description = '';
        isActive = true;
        formError = null;
        modalOpen = true;
    }

    function openEditModal(c: Classroom) {
        editingClassroom = c;
        educationalLevelId = String(c.educational_level_id);
        grade = c.grade;
        section = c.section;
        description = c.description || '';
        isActive = c.is_active;
        formError = null;
        modalOpen = true;
    }

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        isSubmitting = true;
        formError = null;

        const payload = {
            educational_level_id: Number(educationalLevelId),
            grade: grade.trim(),
            section: section.trim().toUpperCase(),
            description: description.trim() || null,
            is_active: isActive,
        };

        if (editingClassroom) {
            router.put(students.classrooms.update({ classroom: editingClassroom.id }), payload, {
                onSuccess: () => {
                    modalOpen = false;
                    isSubmitting = false;
                },
                onError: (errs) => {
                    formError = Object.values(errs)[0] as string || 'Error al actualizar aula.';
                    isSubmitting = false;
                },
            });
        } else {
            router.post(students.classrooms.store(), payload, {
                onSuccess: () => {
                    modalOpen = false;
                    isSubmitting = false;
                },
                onError: (errs) => {
                    formError = Object.values(errs)[0] as string || 'Error al registrar aula.';
                    isSubmitting = false;
                },
            });
        }
    }
</script>

<AppHead title="Aulas, Grados y Secciones" />

<div class="flex h-full flex-1 flex-col gap-6 overflow-x-hidden p-4 md:p-6">
    <!-- Success Banner -->
    {#if flash?.success}
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300">
            {flash.success}
        </div>
    {/if}

    <!-- Header & Action button -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-neutral-900 dark:text-white md:text-2xl">
                Estructura Escolar
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Administración de aulas, grados y secciones para la asignación de alumnos
            </p>
        </div>

        <button
            type="button"
            onclick={openCreateModal}
            class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-blue-700 cursor-pointer"
        >
            <Plus class="size-4" />
            Nueva Aula
        </button>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-neutral-200 text-xs font-semibold dark:border-neutral-800">
        <Link
            href={students.classrooms.index()}
            class="flex items-center gap-1.5 border-b-2 border-blue-600 px-3 pb-2.5 text-blue-600 dark:border-blue-400 dark:text-blue-400"
        >
            <GraduationCap class="size-4" />
            Aulas (Grados y Secciones)
        </Link>
        <Link
            href={students.levels.index()}
            class="flex items-center gap-1.5 border-b-2 border-transparent px-3 pb-2.5 text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white"
        >
            <Layers class="size-4" />
            Niveles Educativos
        </Link>
        <Link
            href={students.schoolYears.index()}
            class="flex items-center gap-1.5 border-b-2 border-transparent px-3 pb-2.5 text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white"
        >
            <Calendar class="size-4" />
            Años Escolares
        </Link>
    </div>

    <!-- Filter by Level -->
    <div class="flex items-center gap-3">
        <label for="filter-by-level" class="text-xs font-semibold text-neutral-600 dark:text-neutral-300">
            Filtrar por Nivel:
        </label>
        <select
            id="filter-by-level"
            bind:value={filterLevel}
            onchange={handleFilterLevelChange}
            class="h-8 rounded-lg border border-neutral-300 bg-white px-2.5 text-xs text-neutral-700 focus:border-blue-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 uppercase"
        >
            <option value="">TODOS LOS NIVELES</option>
            {#each levels as lvl (lvl.id)}
                <option value={String(lvl.id)}>{lvl.name.toUpperCase()}</option>
            {/each}
        </select>
    </div>

    <!-- Classrooms Table -->
    <div class="overflow-hidden rounded-xl border border-neutral-200/80 bg-white shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <table class="w-full text-left text-xs text-neutral-600 dark:text-neutral-300">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:border-neutral-800 dark:bg-neutral-800/50 dark:text-neutral-400">
                <tr>
                    <th class="py-3 px-4">Nivel Educativo</th>
                    <th class="py-3 px-4">Grado</th>
                    <th class="py-3 px-4">Sección</th>
                    <th class="py-3 px-4">Descripción</th>
                    <th class="py-3 px-4">Alumnos Activos</th>
                    <th class="py-3 px-4">Estado</th>
                    <th class="py-3 px-4 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                {#if classrooms.length === 0}
                    <tr>
                        <td colspan="7" class="py-8 text-center text-neutral-400">
                            No se encontraron aulas registradas para este nivel.
                        </td>
                    </tr>
                {:else}
                    {#each classrooms as classroom (classroom.id)}
                        <tr class="hover:bg-neutral-50/50 dark:hover:bg-neutral-800/40">
                            <td class="py-3 px-4 font-medium text-neutral-800 dark:text-neutral-200">
                                <span class="rounded bg-neutral-100 px-2 py-0.5 text-[11px] font-semibold dark:bg-neutral-800">
                                    {classroom.educational_level?.name || '-'}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-semibold text-neutral-900 dark:text-white">{classroom.grade}</td>
                            <td class="py-3 px-4 font-bold text-blue-600 dark:text-blue-400">Sección "{classroom.section}"</td>
                            <td class="py-3 px-4 text-neutral-500">{classroom.description || '-'}</td>
                            <td class="py-3 px-4 font-medium text-neutral-700 dark:text-neutral-300">
                                {classroom.enrollments_count || 0} alumnos
                            </td>
                            <td class="py-3 px-4">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {classroom.is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400' : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400'}">
                                    {classroom.is_active ? 'Activa' : 'Inactiva'}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <button
                                    type="button"
                                    onclick={() => openEditModal(classroom)}
                                    class="inline-flex size-7 items-center justify-center rounded-lg text-blue-600 hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-blue-950/40"
                                    title="Editar aula"
                                >
                                    <Pencil class="size-3.5" />
                                </button>
                            </td>
                        </tr>
                    {/each}
                {/if}
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Create / Edit Classroom -->
{#if modalOpen}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-xl dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex items-center justify-between border-b border-neutral-100 pb-3 dark:border-neutral-800">
                <h3 class="text-sm font-bold text-neutral-900 dark:text-white">
                    {editingClassroom ? 'Editar Aula' : 'Nueva Aula'}
                </h3>
                <button
                    type="button"
                    onclick={() => (modalOpen = false)}
                    class="rounded-lg p-1 text-neutral-400 hover:bg-neutral-100 dark:hover:bg-neutral-800"
                >
                    <X class="size-4" />
                </button>
            </div>

            <form onsubmit={handleSubmit} class="py-4 space-y-3.5">
                <div>
                    <label for="c_level" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                        Nivel Educativo <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="c_level"
                        bind:value={educationalLevelId}
                        required
                        class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    >
                        {#each levels as lvl (lvl.id)}
                            <option value={String(lvl.id)}>{lvl.name.toUpperCase()}</option>
                        {/each}
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="c_grade" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                            Grado <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="c_grade"
                            type="text"
                            bind:value={grade}
                            oninput={(e) => (grade = e.currentTarget.value.toUpperCase())}
                            placeholder="EJ. 1.º GRADO, 3 AÑOS"
                            required
                            class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                        />
                    </div>
                    <div>
                        <label for="c_sec" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                            Sección <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="c_sec"
                            type="text"
                            bind:value={section}
                            oninput={(e) => (section = e.currentTarget.value.toUpperCase())}
                            placeholder="EJ. A, B, C"
                            required
                            class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                        />
                    </div>
                </div>

                <div>
                    <label for="c_desc" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                        Descripción (Opcional)
                    </label>
                    <input
                        id="c_desc"
                        type="text"
                        bind:value={description}
                        oninput={(e) => (description = e.currentTarget.value.toUpperCase())}
                        placeholder="EJ. PABELLÓN B - AULA 201"
                        class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    />
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input
                        id="c_active"
                        type="checkbox"
                        bind:checked={isActive}
                        class="size-4 rounded border-neutral-300 text-blue-600 focus:ring-blue-500"
                    />
                    <label for="c_active" class="text-xs font-medium text-neutral-700 dark:text-neutral-300">
                        Aula activa y disponible para asignaciones
                    </label>
                </div>

                {#if formError}
                    <p class="text-xs text-rose-600">{formError}</p>
                {/if}

                <div class="flex items-center justify-end gap-2 border-t border-neutral-100 pt-3 dark:border-neutral-800">
                    <button
                        type="button"
                        onclick={() => (modalOpen = false)}
                        class="rounded-lg border border-neutral-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        disabled={isSubmitting}
                        class="rounded-lg bg-blue-600 px-4 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-blue-700 disabled:opacity-50 cursor-pointer"
                    >
                        {isSubmitting ? 'Guardando...' : 'Guardar Aula'}
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}
