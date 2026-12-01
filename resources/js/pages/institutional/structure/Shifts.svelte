<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión Institucional',
                href: institutionalRoutes.structure.classrooms(),
            },
        ],
    };
</script>

<script lang="ts">
    import { page, router, useForm } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import Search from '@lucide/svelte/icons/search';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import { toUrl } from '@/lib/utils';
    import type { EducationalLevel, SchoolShift } from '@/types/institutional';

    let {
        hierarchy = [],
        shifts = [],
        allShifts = [],
    }: {
        hierarchy: EducationalLevel[];
        shifts: SchoolShift[];
        allShifts?: SchoolShift[];
    } = $props();

    const shiftCatalog = $derived(allShifts.length > 0 ? allShifts : shifts);

    let searchQuery = $state<string>('');
    let dismissedError = $state<string | null>(null);
    const rawPageError = $derived(
        (page.props.errors as Record<string, string> | undefined)?.error ?? null,
    );
    const pageError = $derived(
        rawPageError && rawPageError !== dismissedError ? rawPageError : null,
    );
    $effect(() => {
        if (!rawPageError) dismissedError = null;
    });

    let showModal = $state<boolean>(false);
    let editingShift = $state<SchoolShift | null>(null);
    let deletingShift = $state<SchoolShift | null>(null);
    let isDeleting = $state<boolean>(false);
    const form = useForm({
        name: '',
        code: '',
        start_time: '07:30',
        end_time: '13:30',
        custom_tolerance_minutes: null as number | null,
        custom_early_exit_tolerance_minutes: null as number | null,
        description: '',
        is_active: true,
    });

    function formatTimeShort(time?: string | null): string {
        return time ? time.substring(0, 5) : '—';
    }

    const classroomCountByShift = $derived.by(() => {
        const map: Record<number, number> = {};
        for (const lvl of hierarchy) {
            for (const c of lvl.classrooms ?? []) {
                if (c.school_shift_id) {
                    map[c.school_shift_id] = (map[c.school_shift_id] ?? 0) + 1;
                }
            }
        }
        return map;
    });

    const filteredShifts = $derived.by(() => {
        const q = searchQuery.trim().toLowerCase();
        if (!q) return shiftCatalog;
        return shiftCatalog.filter(
            (s) =>
                s.name.toLowerCase().includes(q) ||
                s.code.toLowerCase().includes(q) ||
                (s.description ?? '').toLowerCase().includes(q),
        );
    });

    function openCreate() {
        editingShift = null;
        form.clearErrors();
        form.name = '';
        form.code = '';
        form.start_time = '07:30';
        form.end_time = '13:30';
        form.custom_tolerance_minutes = null;
        form.custom_early_exit_tolerance_minutes = null;
        form.description = '';
        form.is_active = true;
        showModal = true;
    }

    function openEdit(shift: SchoolShift) {
        editingShift = shift;
        form.clearErrors();
        form.name = (shift.name || '').toUpperCase();
        form.code = (shift.code || '').toUpperCase();
        form.start_time = shift.start_time.substring(0, 5);
        form.end_time = shift.end_time.substring(0, 5);
        form.custom_tolerance_minutes = shift.custom_tolerance_minutes ?? null;
        form.custom_early_exit_tolerance_minutes =
            shift.custom_early_exit_tolerance_minutes ?? null;
        form.description = (shift.description ?? '').toUpperCase();
        form.is_active = shift.is_active !== false;
        showModal = true;
    }

    function handleSave(e: Event) {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            name: data.name.trim().toUpperCase(),
            code: data.code.trim().toUpperCase(),
            description: data.description.trim().toUpperCase(),
            custom_tolerance_minutes:
                data.custom_tolerance_minutes === null ||
                String(data.custom_tolerance_minutes) === ''
                    ? null
                    : Number(data.custom_tolerance_minutes),
            custom_early_exit_tolerance_minutes:
                data.custom_early_exit_tolerance_minutes === null ||
                String(data.custom_early_exit_tolerance_minutes) === ''
                    ? null
                    : Number(data.custom_early_exit_tolerance_minutes),
        }));

        if (editingShift) {
            form.put(
                toUrl(
                    institutionalRoutes.shifts.update({
                        schoolShift: editingShift.id,
                    }),
                ),
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        showModal = false;
                        editingShift = null;
                    },
                },
            );
        } else {
            form.post(toUrl(institutionalRoutes.shifts.store()), {
                preserveScroll: true,
                onSuccess: () => {
                    showModal = false;
                    form.reset();
                },
            });
        }
    }

    function confirmDelete() {
        if (!deletingShift) return;
        isDeleting = true;
        router.delete(
            toUrl(
                institutionalRoutes.shifts.destroy({
                    schoolShift: deletingShift.id,
                }),
            ),
            {
                preserveScroll: true,
                onSuccess: () => {
                    deletingShift = null;
                },
                onFinish: () => {
                    isDeleting = false;
                },
            },
        );
    }
</script>

<AppHead title="Niveles y Grados - Turnos" />

<div class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f8f9fa] dark:bg-neutral-950">
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div
            class="flex flex-col gap-2.5 md:flex-row md:items-center md:justify-between"
        >
            <div class="flex items-center gap-2 text-[17px]">
                <span class="text-[#777] dark:text-neutral-400">
                    Niveles y Grados
                </span>
                <span class="text-[#adb5bd]">/</span>
                <h1 class="font-medium text-[#4c4c4c] dark:text-white">
                    Turnos
                </h1>
            </div>

            <div
                class="flex min-h-[30px] w-full items-center gap-1 border-b border-[#ced4da] pb-0.5 focus-within:border-[#00A09D] md:max-w-md dark:border-neutral-700"
            >
                <input
                    type="search"
                    bind:value={searchQuery}
                    oninput={(e) =>
                        (searchQuery = e.currentTarget.value.toUpperCase())}
                    placeholder="BUSCAR TURNO O CÓDIGO..."
                    class="flex-1 bg-transparent px-1 py-0.5 text-xs uppercase text-[#4c4c4c] placeholder:text-[#8f8f8f] focus:outline-none dark:text-neutral-100"
                />
                <Search class="h-3.5 w-3.5 text-[#6c757d]" />
            </div>
        </div>

        <div class="mt-2.5 flex items-center justify-between gap-2.5">
            <button
                type="button"
                onclick={openCreate}
                class="bg-[#00A09D] px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
            >
                Crear
            </button>
            <span class="text-xs tabular-nums text-[#6c757d]">
                {filteredShifts.length} turnos
            </span>
        </div>
    </div>

    {#if pageError}
        <div
            role="alert"
            class="flex items-center justify-between border-b border-rose-200 bg-rose-50 px-4 py-2.5 text-xs text-rose-800 md:px-6"
        >
            <div class="flex items-center gap-2">
                <AlertCircle class="h-4 w-4 text-rose-600" />
                <span>{pageError}</span>
            </div>
            <button
                type="button"
                onclick={() => (dismissedError = rawPageError)}
            >
                <X class="h-4 w-4" />
            </button>
        </div>
    {/if}

    <div class="min-h-0 flex-1 overflow-y-auto bg-white dark:bg-neutral-900">
        <div class="overflow-x-auto">
            <table
                class="w-full min-w-[640px] border-collapse text-left text-[13px]"
            >
                <thead class="sticky top-0 z-10">
                    <tr
                        class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-200"
                    >
                        <th class="px-4 py-2.5">Turno</th>
                        <th class="px-4 py-2.5">Código</th>
                        <th class="px-4 py-2.5">Horario</th>
                        <th class="px-4 py-2.5">Tolerancia Ingreso</th>
                        <th class="px-4 py-2.5">Salida Anticipada</th>
                        <th class="px-4 py-2.5">Aulas</th>
                        <th class="px-4 py-2.5 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody
                    class="divide-y divide-[#eceef0] dark:divide-neutral-800"
                >
                    {#each filteredShifts as shift (shift.id)}
                        <tr
                            class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60 dark:even:bg-neutral-900/60 dark:hover:bg-neutral-800/50"
                        >
                            <td
                                class="px-4 py-2.5 font-semibold text-[#212529] dark:text-white"
                            >
                                <span>{shift.name}</span>
                                {#if shift.is_active === false}
                                    <span
                                        class="ml-1.5 border border-[#ced4da] bg-[#e9ecef] px-1.5 py-0.5 text-[10px] font-semibold text-[#6c757d]"
                                    >
                                        Inactivo
                                    </span>
                                {/if}
                            </td>
                            <td
                                class="px-4 py-2.5 font-mono text-xs text-[#6c757d]"
                            >
                                {shift.code}
                            </td>
                            <td
                                class="px-4 py-2.5 font-mono text-xs font-semibold text-[#714B67] dark:text-purple-300"
                            >
                                {formatTimeShort(shift.start_time)} – {formatTimeShort(
                                    shift.end_time,
                                )}
                            </td>
                            <td class="px-4 py-2.5 text-xs">
                                {#if shift.custom_tolerance_minutes !== null && shift.custom_tolerance_minutes !== undefined}
                                    <span
                                        class="bg-[#e6f6f5] px-2 py-0.5 font-semibold text-[#007a78]"
                                    >
                                        {shift.custom_tolerance_minutes} min
                                    </span>
                                {:else}
                                    <span class="text-[#6c757d]">General</span>
                                {/if}
                            </td>
                            <td class="px-4 py-2.5 text-xs">
                                {#if shift.custom_early_exit_tolerance_minutes !== null && shift.custom_early_exit_tolerance_minutes !== undefined}
                                    <span
                                        class="bg-[#f4eef2] px-2 py-0.5 font-semibold text-[#714B67]"
                                    >
                                        {shift.custom_early_exit_tolerance_minutes}
                                        min
                                    </span>
                                {:else}
                                    <span class="text-[#6c757d]">General</span>
                                {/if}
                            </td>
                            <td class="px-4 py-2.5 tabular-nums text-xs">
                                {classroomCountByShift[shift.id] ?? 0} aulas
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                <div
                                    class="inline-flex items-center justify-end gap-1.5"
                                >
                                    <button
                                        type="button"
                                        onclick={() => openEdit(shift)}
                                        class="border border-[#ced4da] bg-white px-2.5 py-1 text-xs font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                                    >
                                        Editar
                                    </button>
                                    <button
                                        type="button"
                                        onclick={() => (deletingShift = shift)}
                                        title="Eliminar turno"
                                        class="p-1.5 text-[#6c757d] hover:bg-rose-50 hover:text-rose-600"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    </div>

    <footer
        class="mt-auto flex items-center justify-between border-t border-[#dee2e6] bg-white px-4 py-2.5 text-xs text-[#6c757d] md:px-6 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400"
    >
        <span>
            <strong class="text-[#212529] dark:text-white">
                {filteredShifts.length}
            </strong> turnos configurados
        </span>
        <span>Gestión Institucional · Turnos</span>
    </footer>
</div>

{#if showModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (showModal = false)}
            class="fixed inset-0 bg-black/45"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            class="relative z-10 w-full max-w-md border border-[#dee2e6] bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3"
            >
                <h3 class="text-sm font-bold text-[#212529] dark:text-white">
                    {editingShift ? 'Editar Turno' : 'Crear Turno'}
                </h3>
                <button type="button" onclick={() => (showModal = false)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <form onsubmit={handleSave} class="space-y-3.5 p-5">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label
                            for="s-name"
                            class="block text-xs font-semibold text-[#4c4c4c]"
                        >
                            Nombre *
                        </label>
                        <input
                            id="s-name"
                            type="text"
                            required
                            bind:value={form.name}
                            oninput={(e) =>
                                (form.name =
                                    e.currentTarget.value.toUpperCase())}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                    </div>
                    {#if !editingShift}
                        <div>
                            <label
                                for="s-code"
                                class="block text-xs font-semibold text-[#4c4c4c]"
                            >
                                Código *
                            </label>
                            <input
                                id="s-code"
                                type="text"
                                required
                                bind:value={form.code}
                                oninput={(e) =>
                                    (form.code =
                                        e.currentTarget.value.toUpperCase())}
                                class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 font-mono text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                            />
                        </div>
                    {/if}
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label
                            for="s-start"
                            class="block text-xs font-semibold text-[#4c4c4c]"
                        >
                            Hora Inicio *
                        </label>
                        <input
                            id="s-start"
                            type="time"
                            required
                            bind:value={form.start_time}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                    </div>
                    <div>
                        <label
                            for="s-end"
                            class="block text-xs font-semibold text-[#4c4c4c]"
                        >
                            Hora Fin *
                        </label>
                        <input
                            id="s-end"
                            type="time"
                            required
                            bind:value={form.end_time}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                        {#if form.errors.end_time}
                            <p class="mt-1 text-xs text-rose-600">
                                {form.errors.end_time}
                            </p>
                        {/if}
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label
                            for="s-tol"
                            class="block text-xs font-semibold text-[#4c4c4c]"
                        >
                            Tolerancia Ingreso (min)
                        </label>
                        <input
                            id="s-tol"
                            type="number"
                            min="0"
                            max="120"
                            placeholder="Heredar"
                            bind:value={form.custom_tolerance_minutes}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                    </div>
                    <div>
                        <label
                            for="s-exit"
                            class="block text-xs font-semibold text-[#4c4c4c]"
                        >
                            Salida Anticipada (min)
                        </label>
                        <input
                            id="s-exit"
                            type="number"
                            min="0"
                            max="120"
                            placeholder="Heredar"
                            bind:value={
                                form.custom_early_exit_tolerance_minutes
                            }
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                    </div>
                </div>
                {#if editingShift}
                    <div class="flex items-center gap-2">
                        <input
                            id="s-active"
                            name="is_active"
                            type="checkbox"
                            bind:checked={form.is_active}
                            class="accent-[#00A09D]"
                        />
                        <label
                            for="s-active"
                            class="text-xs text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Activo
                        </label>
                    </div>
                {/if}
                <div class="flex gap-2 border-t border-[#dee2e6] pt-3.5">
                    <button
                        type="submit"
                        disabled={form.processing}
                        class="bg-[#00A09D] px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-[#008784]"
                    >
                        Guardar
                    </button>
                    <button
                        type="button"
                        onclick={() => (showModal = false)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c]"
                    >
                        Descartar
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}

{#if deletingShift}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (deletingShift = null)}
            class="fixed inset-0 bg-black/45"
        ></button>
        <div
            role="dialog"
            aria-modal="true"
            class="relative z-10 w-full max-w-md border border-[#dee2e6] bg-white shadow-xl dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3 dark:border-neutral-800"
            >
                <div class="flex items-center gap-2 text-rose-600">
                    <AlertTriangle class="h-4 w-4" />
                    <h3 class="text-sm font-bold">Eliminar Turno</h3>
                </div>
                <button type="button" onclick={() => (deletingShift = null)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <div class="space-y-3 p-5 text-xs">
                <p>
                    ¿Eliminar el turno <strong>{deletingShift.name}</strong>? No
                    podrá eliminarse si tiene aulas asignadas.
                </p>
                <div class="flex gap-2 border-t border-[#dee2e6] pt-3">
                    <button
                        type="button"
                        disabled={isDeleting}
                        onclick={confirmDelete}
                        class="bg-rose-600 px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-rose-700 disabled:opacity-60"
                    >
                        {isDeleting ? 'Eliminando...' : 'Eliminar'}
                    </button>
                    <button
                        type="button"
                        onclick={() => (deletingShift = null)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c]"
                    >
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}
