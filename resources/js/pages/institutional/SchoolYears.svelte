<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión Institucional',
                href: institutionalRoutes.dashboard(),
            },
            {
                title: 'Años Escolares',
                href: institutionalRoutes.schoolYears.index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router, useForm } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import Archive from '@lucide/svelte/icons/archive';
    import Calendar from '@lucide/svelte/icons/calendar';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Lock from '@lucide/svelte/icons/lock';
    import Plus from '@lucide/svelte/icons/plus';
    import ShieldAlert from '@lucide/svelte/icons/shield-alert';
    import Users from '@lucide/svelte/icons/users';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import { formatLocalDate, toUrl } from '@/lib/utils';
    import type { SchoolYear } from '@/types/institutional';

    let {
        years = [],
        currentYear = null,
    }: {
        years: SchoolYear[];
        currentYear?: SchoolYear | null;
    } = $props();

    // Create Modal State
    let showCreateModal = $state<boolean>(false);
    const createForm = useForm({
        name: '',
        code: '',
        starts_at: '',
        ends_at: '',
        enrollment_start_date: '',
        enrollment_end_date: '',
    });

    // Edit Modal State
    let editingYear = $state<SchoolYear | null>(null);
    const editForm = useForm({
        name: '',
        starts_at: '',
        ends_at: '',
        enrollment_start_date: '',
        enrollment_end_date: '',
    });

    // Activation Confirmation Modal State
    let activatingYear = $state<SchoolYear | null>(null);
    let activationReason = $state<string>('');
    let isActivating = $state<boolean>(false);

    function openEditModal(year: SchoolYear) {
        editingYear = year;
        editForm.name = year.name;
        editForm.starts_at = year.starts_at;
        editForm.ends_at = year.ends_at;
        editForm.enrollment_start_date = year.enrollment_start_date || '';
        editForm.enrollment_end_date = year.enrollment_end_date || '';
    }

    function handleCreate(e: Event) {
        e.preventDefault();
        createForm.post(toUrl(institutionalRoutes.schoolYears.store()), {
            preserveScroll: true,
            onSuccess: () => {
                showCreateModal = false;
                createForm.reset();
            },
        });
    }

    function handleUpdate(e: Event) {
        e.preventDefault();
        if (!editingYear) return;

        editForm.put(toUrl(institutionalRoutes.schoolYears.update({ schoolYear: editingYear.id })), {
            preserveScroll: true,
            onSuccess: () => {
                editingYear = null;
            },
        });
    }

    function confirmActivation() {
        if (!activatingYear) return;

        isActivating = true;
        router.patch(toUrl(institutionalRoutes.schoolYears.activate({ schoolYear: activatingYear.id })), {
            reason: activationReason || undefined,
        }, {
            preserveScroll: true,
            onSuccess: () => {
                activatingYear = null;
                activationReason = '';
            },
            onFinish: () => {
                isActivating = false;
            },
        });
    }

    function handleCloseYear(year: SchoolYear) {
        if (!confirm(`¿Está seguro de cerrar el año escolar ${year.name}? Los años cerrados no permiten nuevas matrículas habituales.`)) return;

        router.patch(toUrl(institutionalRoutes.schoolYears.close({ schoolYear: year.id })), {}, {
            preserveScroll: true,
        });
    }

    function handleArchiveYear(year: SchoolYear) {
        if (!confirm(`¿Está seguro de archivar el año escolar ${year.name}?`)) return;

        router.patch(toUrl(institutionalRoutes.schoolYears.archive({ schoolYear: year.id })), {}, {
            preserveScroll: true,
        });
    }
</script>

<AppHead title="Años Escolares - Gestión Institucional" />

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">
                Años Escolares
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Periodos lectivos académicos. Solo puede existir un único año escolar vigente a la vez.
            </p>
        </div>
        <button
            type="button"
            onclick={() => showCreateModal = true}
            class="inline-flex items-center gap-1.5 rounded-xl bg-neutral-900 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-neutral-800 dark:bg-white dark:text-neutral-950 dark:hover:bg-neutral-100"
        >
            <Plus class="h-4 w-4" />
            <span>Crear Año Escolar</span>
        </button>
    </div>

    <!-- Active Year Alert Banner -->
    {#if currentYear}
        <div class="flex items-center justify-between rounded-xl border border-emerald-300 bg-emerald-50/70 p-4 dark:border-emerald-900/60 dark:bg-emerald-950/30">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-xs">
                    <CheckCircle2 class="h-5 w-5" />
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-black uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                            Año Escolar Vigente
                        </span>
                        <span class="rounded-full bg-emerald-600 px-2 py-0.5 text-[10px] font-bold text-white">
                            Activo
                        </span>
                    </div>
                    <h3 class="text-lg font-black text-emerald-950 dark:text-emerald-100">
                        {currentYear.name} ({formatLocalDate(currentYear.starts_at)} al {formatLocalDate(currentYear.ends_at)})
                    </h3>
                </div>
            </div>
            <div class="text-right text-xs text-emerald-800 dark:text-emerald-400 font-medium hidden sm:block">
                Matrículas registradas: <strong>{currentYear.enrollments_count || 0} alumnos</strong>
            </div>
        </div>
    {:else}
        <div class="flex items-center gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
            <AlertCircle class="h-5 w-5 text-amber-600 shrink-0" />
            <span>No hay ningún año escolar marcado como vigente actualmente. Active uno de los años del listado para habilitar operaciones lectivas.</span>
        </div>
    {/if}

    <!-- Years Table / Cards -->
    <div class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:border-neutral-800 dark:bg-neutral-800/50 dark:text-neutral-400">
                <tr>
                    <th class="px-4 py-3">Año / Nombre</th>
                    <th class="px-4 py-3">Periodo Lectivo</th>
                    <th class="px-4 py-3">Matrículas</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3">Vigencia</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                {#if years.length === 0}
                    <tr>
                        <td colspan="6" class="py-12 text-center text-neutral-400">
                            No se han registrado años escolares.
                        </td>
                    </tr>
                {:else}
                    {#each years as year (year.id)}
                        <tr class="transition-colors hover:bg-neutral-50/50 dark:hover:bg-neutral-800/30 {year.is_current ? 'bg-emerald-50/20 dark:bg-emerald-950/10 font-medium' : ''}">
                            <!-- Name -->
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-sm text-neutral-900 dark:text-white">
                                    {year.name}
                                </div>
                                {#if year.code && year.code !== year.name}
                                    <span class="text-[10px] font-mono text-neutral-400">Cód: {year.code}</span>
                                {/if}
                            </td>

                            <!-- Periodo -->
                            <td class="px-4 py-3.5">
                                <div class="font-medium text-neutral-900 dark:text-white">
                                    {formatLocalDate(year.starts_at)} al {formatLocalDate(year.ends_at)}
                                </div>
                                {#if year.enrollment_start_date}
                                    <div class="text-[10px] text-neutral-500 dark:text-neutral-400">
                                        Matrículas: {formatLocalDate(year.enrollment_start_date)} al {formatLocalDate(year.enrollment_end_date)}
                                    </div>
                                {/if}
                            </td>

                            <!-- Matrículas -->
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-1.5 text-neutral-700 dark:text-neutral-300">
                                    <Users class="h-3.5 w-3.5 text-neutral-400" />
                                    <span>{year.enrollments_count || 0} alumnos</span>
                                </div>
                            </td>

                            <!-- Estado -->
                            <td class="px-4 py-3.5">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {year.status === 'ACTIVE'
                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                                    : year.status === 'DRAFT'
                                    ? 'bg-neutral-100 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300'
                                    : 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300'}">
                                    {year.status}
                                </span>
                            </td>

                            <!-- Vigencia -->
                            <td class="px-4 py-3.5">
                                {#if year.is_current}
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-2 py-0.5 text-[10px] font-black uppercase text-white shadow-xs">
                                        <CheckCircle2 class="h-3 w-3" />
                                        VIGENTE
                                    </span>
                                {:else}
                                    <span class="text-[11px] text-neutral-400">No vigente</span>
                                {/if}
                            </td>

                            <!-- Actions -->
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    {#if !year.is_current && year.status !== 'CLOSED' && year.status !== 'ARCHIVED'}
                                        <button
                                            type="button"
                                            onclick={() => activatingYear = year}
                                            class="rounded-md bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white shadow-xs hover:bg-emerald-700"
                                        >
                                            Activar Vigencia
                                        </button>
                                    {/if}

                                    <button
                                        type="button"
                                        onclick={() => openEditModal(year)}
                                        class="rounded-md border border-neutral-200 px-2.5 py-1 text-[11px] font-medium text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300"
                                    >
                                        Editar
                                    </button>

                                    {#if year.status === 'ACTIVE' && !year.is_current}
                                        <button
                                            type="button"
                                            onclick={() => handleCloseYear(year)}
                                            class="rounded-md border border-neutral-200 px-2 py-1 text-[11px] text-neutral-600 hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-400"
                                            title="Cerrar Año"
                                        >
                                            <Lock class="h-3.5 w-3.5" />
                                        </button>
                                    {/if}

                                    {#if year.status === 'CLOSED'}
                                        <button
                                            type="button"
                                            onclick={() => handleArchiveYear(year)}
                                            class="rounded-md border border-neutral-200 px-2 py-1 text-[11px] text-neutral-600 hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-400"
                                            title="Archivar Año"
                                        >
                                            <Archive class="h-3.5 w-3.5" />
                                        </button>
                                    {/if}
                                </div>
                            </td>
                        </tr>
                    {/each}
                {/if}
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Crear Año Escolar -->
{#if showCreateModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="relative w-full max-w-lg rounded-2xl border border-neutral-200 bg-white p-6 shadow-2xl dark:border-neutral-800 dark:bg-neutral-900">
            <button
                type="button"
                onclick={() => showCreateModal = false}
                class="absolute top-4 right-4 text-neutral-400 hover:text-neutral-600 dark:hover:text-neutral-200"
            >
                <X class="h-5 w-5" />
            </button>

            <h3 class="text-base font-bold text-neutral-900 dark:text-white">
                Crear Nuevo Año Escolar
            </h3>
            <p class="text-xs text-neutral-500 mb-4">
                El sistema creará automáticamente un calendario académico asociado.
            </p>

            <form onsubmit={handleCreate} class="space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="create-year-name" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                            Nombre del Año <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="create-year-name"
                            type="text"
                            bind:value={createForm.name}
                            placeholder="Ej: 2027"
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            required
                        />
                        {#if createForm.errors.name}
                            <p class="mt-1 text-xs text-rose-600 font-medium">{createForm.errors.name}</p>
                        {/if}
                    </div>

                    <div>
                        <label for="create-year-code" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                            Código / Abreviatura
                        </label>
                        <input
                            id="create-year-code"
                            type="text"
                            bind:value={createForm.code}
                            placeholder="Ej: 2027"
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="create-year-starts" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                            Inicio de Clases <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="create-year-starts"
                            type="date"
                            bind:value={createForm.starts_at}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            required
                        />
                        {#if createForm.errors.starts_at}
                            <p class="mt-1 text-xs text-rose-600 font-medium">{createForm.errors.starts_at}</p>
                        {/if}
                    </div>

                    <div>
                        <label for="create-year-ends" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                            Fin de Clases <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="create-year-ends"
                            type="date"
                            bind:value={createForm.ends_at}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            required
                        />
                        {#if createForm.errors.ends_at}
                            <p class="mt-1 text-xs text-rose-600 font-medium">{createForm.errors.ends_at}</p>
                        {/if}
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="create-enroll-start" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                            Inicio de Matrículas
                        </label>
                        <input
                            id="create-enroll-start"
                            type="date"
                            bind:value={createForm.enrollment_start_date}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        />
                    </div>

                    <div>
                        <label for="create-enroll-end" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                            Fin de Matrículas
                        </label>
                        <input
                            id="create-enroll-end"
                            type="date"
                            bind:value={createForm.enrollment_end_date}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        />
                    </div>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button
                        type="button"
                        onclick={() => showCreateModal = false}
                        class="rounded-lg border border-neutral-200 px-3 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        disabled={createForm.processing}
                        class="rounded-lg bg-neutral-900 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-neutral-800 dark:bg-white dark:text-neutral-950"
                    >
                        {createForm.processing ? 'Creando...' : 'Crear Año Escolar'}
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}

<!-- Modal: Editar Año Escolar -->
{#if editingYear}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="relative w-full max-w-lg rounded-2xl border border-neutral-200 bg-white p-6 shadow-2xl dark:border-neutral-800 dark:bg-neutral-900">
            <button
                type="button"
                onclick={() => editingYear = null}
                class="absolute top-4 right-4 text-neutral-400 hover:text-neutral-600 dark:hover:text-neutral-200"
            >
                <X class="h-5 w-5" />
            </button>

            <h3 class="text-base font-bold text-neutral-900 dark:text-white">
                Editar Año Escolar {editingYear.name}
            </h3>

            <form onsubmit={handleUpdate} class="mt-4 space-y-4">
                <div>
                    <label for="edit-year-name" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Nombre <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="edit-year-name"
                        type="text"
                        bind:value={editForm.name}
                        class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        required
                    />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="edit-year-starts" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                            Inicio de Clases
                        </label>
                        <input
                            id="edit-year-starts"
                            type="date"
                            bind:value={editForm.starts_at}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            required
                        />
                    </div>
                    <div>
                        <label for="edit-year-ends" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                            Fin de Clases
                        </label>
                        <input
                            id="edit-year-ends"
                            type="date"
                            bind:value={editForm.ends_at}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                            required
                        />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="edit-enroll-start" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                            Inicio de Matrículas
                        </label>
                        <input
                            id="edit-enroll-start"
                            type="date"
                            bind:value={editForm.enrollment_start_date}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        />
                    </div>
                    <div>
                        <label for="edit-enroll-end" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                            Fin de Matrículas
                        </label>
                        <input
                            id="edit-enroll-end"
                            type="date"
                            bind:value={editForm.enrollment_end_date}
                            class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                        />
                    </div>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button
                        type="button"
                        onclick={() => editingYear = null}
                        class="rounded-lg border border-neutral-200 px-3 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        disabled={editForm.processing}
                        class="rounded-lg bg-neutral-900 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-neutral-800 dark:bg-white dark:text-neutral-950"
                    >
                        {editForm.processing ? 'Guardando...' : 'Guardar Cambios'}
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}

<!-- Modal: Confirmar Activación Transaccional -->
{#if activatingYear}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="relative w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-2xl dark:border-neutral-800 dark:bg-neutral-900">
            <button
                type="button"
                onclick={() => activatingYear = null}
                class="absolute top-4 right-4 text-neutral-400 hover:text-neutral-600 dark:hover:text-neutral-200"
            >
                <X class="h-5 w-5" />
            </button>

            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                    <ShieldAlert class="h-6 w-6" />
                </div>
                <div>
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white">
                        Activar Año Escolar {activatingYear.name}
                    </h3>
                    <p class="text-xs text-neutral-500">
                        Esta acción pasará a ser el año vigente de la institución.
                    </p>
                </div>
            </div>

            <div class="mt-4 rounded-xl bg-neutral-50 p-3.5 text-xs text-neutral-600 dark:bg-neutral-800/60 dark:text-neutral-300 space-y-1.5">
                <p>• El año anterior actualmente vigente pasará a estado no vigente.</p>
                <p>• Las matrículas y asistencias históricas se conservarán intactas.</p>
                <p>• La operación se ejecutará bajo una transacción PostgreSQL auditable.</p>
            </div>

            <div class="mt-4">
                <label for="activation-reason" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300">
                    Motivo o Justificación (Opcional)
                </label>
                <input
                    id="activation-reason"
                    type="text"
                    bind:value={activationReason}
                    placeholder="Ej: Inicio formal del año académico"
                    class="mt-1 w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-white"
                />
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <button
                    type="button"
                    onclick={() => activatingYear = null}
                    disabled={isActivating}
                    class="rounded-lg border border-neutral-200 px-3 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    onclick={confirmActivation}
                    disabled={isActivating}
                    class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-emerald-700"
                >
                    {isActivating ? 'Activando...' : 'Confirmar Activación'}
                </button>
            </div>
        </div>
    </div>
{/if}
