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

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import Building2 from '@lucide/svelte/icons/building-2';
    import Calendar from '@lucide/svelte/icons/calendar';
    import Check from '@lucide/svelte/icons/check';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Layers from '@lucide/svelte/icons/layers';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import academic from '@/routes/academic';
    import students from '@/routes/students';
    import type { EducationalLevel } from '@/types';

    let {
        levels = [],
    }: {
        levels: EducationalLevel[];
    } = $props();

    const flash = $derived(page.props.flash as { success?: string; error?: string } | undefined);

    // Modal state
    let modalOpen = $state(false);
    let editingLevel = $state<EducationalLevel | null>(null);
    let name = $state('');
    let code = $state('');
    let description = $state('');
    let isActive = $state(true);
    let isSubmitting = $state(false);
    let formError = $state<string | null>(null);

    function openCreateModal() {
        editingLevel = null;
        name = '';
        code = '';
        description = '';
        isActive = true;
        formError = null;
        modalOpen = true;
    }

    function openEditModal(level: EducationalLevel) {
        editingLevel = level;
        name = level.name;
        code = level.code;
        description = level.description || '';
        isActive = level.is_active;
        formError = null;
        modalOpen = true;
    }

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        isSubmitting = true;
        formError = null;

        const payload = {
            name: name.trim(),
            code: code.trim().toUpperCase(),
            description: description.trim() || null,
            is_active: isActive,
        };

        if (editingLevel) {
            router.put(students.levels.update({ level: editingLevel.id }), payload, {
                onSuccess: () => {
                    modalOpen = false;
                    isSubmitting = false;
                },
                onError: (errs) => {
                    formError = Object.values(errs)[0] as string || 'Error al actualizar nivel.';
                    isSubmitting = false;
                },
            });
        } else {
            router.post(students.levels.store(), payload, {
                onSuccess: () => {
                    modalOpen = false;
                    isSubmitting = false;
                },
                onError: (errs) => {
                    formError = Object.values(errs)[0] as string || 'Error al guardar nivel.';
                    isSubmitting = false;
                },
            });
        }
    }
</script>

<AppHead title="Niveles Educativos" />

<div class="flex h-full flex-1 flex-col gap-6 overflow-x-hidden p-4 md:p-6">
    <!-- Success Banner -->
    {#if flash?.success}
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300">
            {flash.success}
        </div>
    {/if}

    <!-- Header & Navigation tabs -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-neutral-900 dark:text-white md:text-2xl">
                Estructura Escolar
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Configuración de niveles educativos, grados, secciones y periodos escolares
            </p>
        </div>

        <button
            type="button"
            onclick={openCreateModal}
            class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-blue-700 cursor-pointer"
        >
            <Plus class="size-4" />
            Nuevo Nivel
        </button>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-neutral-200 text-xs font-semibold dark:border-neutral-800">
        <Link
            href={students.classrooms.index()}
            class="flex items-center gap-1.5 border-b-2 border-transparent px-3 pb-2.5 text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white"
        >
            <GraduationCap class="size-4" />
            Aulas (Grados y Secciones)
        </Link>
        <Link
            href={students.levels.index()}
            class="flex items-center gap-1.5 border-b-2 border-blue-600 px-3 pb-2.5 text-blue-600 dark:border-blue-400 dark:text-blue-400"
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

    <!-- Levels List Table -->
    <div class="overflow-hidden rounded-xl border border-neutral-200/80 bg-white shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <table class="w-full text-left text-xs text-neutral-600 dark:text-neutral-300">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:border-neutral-800 dark:bg-neutral-800/50 dark:text-neutral-400">
                <tr>
                    <th class="py-3 px-4">Código</th>
                    <th class="py-3 px-4">Nombre del Nivel</th>
                    <th class="py-3 px-4">Descripción</th>
                    <th class="py-3 px-4">Aulas Registradas</th>
                    <th class="py-3 px-4">Estado</th>
                    <th class="py-3 px-4 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                {#each levels as level (level.id)}
                    <tr class="hover:bg-neutral-50/50 dark:hover:bg-neutral-800/40">
                        <td class="py-3 px-4 font-mono font-bold text-neutral-900 dark:text-white">{level.code}</td>
                        <td class="py-3 px-4 font-semibold text-neutral-800 dark:text-neutral-100">{level.name}</td>
                        <td class="py-3 px-4 text-neutral-500">{level.description || '-'}</td>
                        <td class="py-3 px-4 font-medium text-neutral-700 dark:text-neutral-300">{level.classrooms_count || 0} aulas</td>
                        <td class="py-3 px-4">
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {level.is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400' : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400'}">
                                {level.is_active ? 'Activo' : 'Inactivo'}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <button
                                type="button"
                                onclick={() => openEditModal(level)}
                                class="inline-flex size-7 items-center justify-center rounded-lg text-blue-600 hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-blue-950/40"
                                title="Editar nivel"
                            >
                                <Pencil class="size-3.5" />
                            </button>
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Create / Edit Level -->
{#if modalOpen}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-xl dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex items-center justify-between border-b border-neutral-100 pb-3 dark:border-neutral-800">
                <h3 class="text-sm font-bold text-neutral-900 dark:text-white">
                    {editingLevel ? 'Editar Nivel Educativo' : 'Nuevo Nivel Educativo'}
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
                    <label for="lvl_name" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                        Nombre <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="lvl_name"
                        type="text"
                        bind:value={name}
                        oninput={(e) => (name = e.currentTarget.value.toUpperCase())}
                        placeholder="EJ. PRIMARIA"
                        required
                        class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    />
                </div>

                <div>
                    <label for="lvl_code" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                        Código / Sigla <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="lvl_code"
                        type="text"
                        bind:value={code}
                        oninput={(e) => (code = e.currentTarget.value.toUpperCase())}
                        placeholder="EJ. PRI"
                        required
                        class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 font-mono text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    />
                </div>

                <div>
                    <label for="lvl_desc" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                        Descripción (Opcional)
                    </label>
                    <textarea
                        id="lvl_desc"
                        bind:value={description}
                        oninput={(e) => (description = e.currentTarget.value.toUpperCase())}
                        rows="2"
                        class="mt-1 w-full rounded-lg border border-neutral-300 bg-white p-2 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    ></textarea>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input
                        id="lvl_active"
                        type="checkbox"
                        bind:checked={isActive}
                        class="size-4 rounded border-neutral-300 text-blue-600 focus:ring-blue-500"
                    />
                    <label for="lvl_active" class="text-xs font-medium text-neutral-700 dark:text-neutral-300">
                        Nivel activo y disponible para matrículas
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
                        {isSubmitting ? 'Guardando...' : 'Guardar'}
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}
