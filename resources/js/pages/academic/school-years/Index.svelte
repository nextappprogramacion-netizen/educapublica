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
    import Calendar from '@lucide/svelte/icons/calendar';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import Layers from '@lucide/svelte/icons/layers';
    import Plus from '@lucide/svelte/icons/plus';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import academic from '@/routes/academic';
    import students from '@/routes/students';
    import type { SchoolYear } from '@/types';

    let {
        schoolYears = [],
    }: {
        schoolYears: SchoolYear[];
    } = $props();

    const flash = $derived(page.props.flash as { success?: string; error?: string } | undefined);

    let modalOpen = $state(false);
    let name = $state('');
    let startsAt = $state('');
    let endsAt = $state('');
    let isActive = $state(false);
    let isSubmitting = $state(false);
    let formError = $state<string | null>(null);

    function openCreateModal() {
        const nextYear = new Date().getFullYear() + 1;
        name = String(nextYear);
        startsAt = `${nextYear}-03-01`;
        endsAt = `${nextYear}-12-20`;
        isActive = false;
        formError = null;
        modalOpen = true;
    }

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        isSubmitting = true;
        formError = null;

        router.post(
            students.schoolYears.store(),
            {
                name: name.trim(),
                starts_at: startsAt,
                ends_at: endsAt,
                is_active: isActive,
            },
            {
                onSuccess: () => {
                    modalOpen = false;
                    isSubmitting = false;
                },
                onError: (errs) => {
                    formError = Object.values(errs)[0] as string || 'Error al guardar año escolar.';
                    isSubmitting = false;
                },
            }
        );
    }

    function activateYear(year: SchoolYear) {
        if (confirm(`¿Deseas activar el año escolar ${year.name}? Este pasará a ser el periodo vigente para el control de asistencias.`)) {
            router.patch(students.schoolYears.activate({ schoolYear: year.id }), {}, {
                preserveScroll: true,
            });
        }
    }
</script>

<AppHead title="Años Escolares" />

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
                Periodos lectivos y configuración del año escolar activo
            </p>
        </div>

        <button
            type="button"
            onclick={openCreateModal}
            class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-blue-700 cursor-pointer"
        >
            <Plus class="size-4" />
            Nuevo Año Escolar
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
            class="flex items-center gap-1.5 border-b-2 border-transparent px-3 pb-2.5 text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white"
        >
            <Layers class="size-4" />
            Niveles Educativos
        </Link>
        <Link
            href={students.schoolYears.index()}
            class="flex items-center gap-1.5 border-b-2 border-blue-600 px-3 pb-2.5 text-blue-600 dark:border-blue-400 dark:text-blue-400"
        >
            <Calendar class="size-4" />
            Años Escolares
        </Link>
    </div>

    <!-- School Years Table -->
    <div class="overflow-hidden rounded-xl border border-neutral-200/80 bg-white shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <table class="w-full text-left text-xs text-neutral-600 dark:text-neutral-300">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:border-neutral-800 dark:bg-neutral-800/50 dark:text-neutral-400">
                <tr>
                    <th class="py-3 px-4">Periodo / Nombre</th>
                    <th class="py-3 px-4">Fecha de Inicio</th>
                    <th class="py-3 px-4">Fecha de Fin</th>
                    <th class="py-3 px-4">Alumnos Matriculados</th>
                    <th class="py-3 px-4">Estado</th>
                    <th class="py-3 px-4 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                {#each schoolYears as year (year.id)}
                    <tr class="hover:bg-neutral-50/50 dark:hover:bg-neutral-800/40">
                        <td class="py-3 px-4 font-bold text-neutral-900 dark:text-white text-sm">{year.name}</td>
                        <td class="py-3 px-4 text-neutral-700 dark:text-neutral-300">{String(year.starts_at).slice(0, 10)}</td>
                        <td class="py-3 px-4 text-neutral-700 dark:text-neutral-300">{String(year.ends_at).slice(0, 10)}</td>
                        <td class="py-3 px-4 font-medium text-neutral-700 dark:text-neutral-300">{year.enrollments_count || 0} asignaciones</td>
                        <td class="py-3 px-4">
                            {#if year.is_active}
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-600/20 dark:bg-emerald-950/40 dark:text-emerald-400">
                                    <CheckCircle2 class="size-3" />
                                    Año Vigente (Activo)
                                </span>
                            {:else}
                                <span class="rounded-full bg-neutral-100 px-2.5 py-0.5 text-[11px] font-semibold text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400">
                                    Histórico / Inactivo
                                </span>
                            {/if}
                        </td>
                        <td class="py-3 px-4 text-right">
                            {#if !year.is_active}
                                <button
                                    type="button"
                                    onclick={() => activateYear(year)}
                                    class="inline-flex items-center gap-1 rounded-lg border border-neutral-300 bg-white px-2.5 py-1 text-xs font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200"
                                >
                                    Establecer como Activo
                                </button>
                            {:else}
                                <span class="text-[11px] text-neutral-400 font-medium">Periodo actual</span>
                            {/if}
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Create School Year -->
{#if modalOpen}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-xl dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex items-center justify-between border-b border-neutral-100 pb-3 dark:border-neutral-800">
                <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Nuevo Año Escolar</h3>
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
                    <label for="sy_name" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                        Nombre / Año <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="sy_name"
                        type="text"
                        bind:value={name}
                        oninput={(e) => (name = e.currentTarget.value.toUpperCase())}
                        placeholder="EJ. 2027"
                        required
                        class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="sy_starts" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                            Fecha de Inicio <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="sy_starts"
                            type="date"
                            bind:value={startsAt}
                            required
                            class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                        />
                    </div>
                    <div>
                        <label for="sy_ends" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                            Fecha de Fin <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="sy_ends"
                            type="date"
                            bind:value={endsAt}
                            required
                            class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                        />
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input
                        id="sy_active"
                        type="checkbox"
                        bind:checked={isActive}
                        class="size-4 rounded border-neutral-300 text-blue-600 focus:ring-blue-500"
                    />
                    <label for="sy_active" class="text-xs font-medium text-neutral-700 dark:text-neutral-300">
                        Establecer inmediatamente como año escolar activo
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
                        {isSubmitting ? 'Guardando...' : 'Registrar Año'}
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}
