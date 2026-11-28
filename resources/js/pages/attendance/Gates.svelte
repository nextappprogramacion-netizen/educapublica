<script module lang="ts">
    import attendanceRoutes from '@/routes/attendance';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Control de Asistencia',
                href: attendanceRoutes.scan(),
            },
            {
                title: 'Puertas',
                href: attendanceRoutes.gates.index(),
            },
        ],
    };
</script>

<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import DoorOpen from '@lucide/svelte/icons/door-open';
    import MapPin from '@lucide/svelte/icons/map-pin';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Power from '@lucide/svelte/icons/power';
    import Search from '@lucide/svelte/icons/search';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import { toUrl } from '@/lib/utils';
    import type { AttendanceGate } from '@/types/attendance';

    type GateRow = AttendanceGate & { events_count?: number };

    let {
        gates = [],
        filters = {},
        metrics = { total: 0, active: 0, inactive: 0 },
    }: {
        gates: GateRow[];
        filters: Record<string, any>;
        metrics: { total: number; active: number; inactive: number };
    } = $props();

    const flash = $derived(
        page.props.flash as { success?: string; error?: string } | undefined,
    );
    const pageErrors = $derived(
        page.props.errors as Record<string, string> | undefined,
    );

    // Filter state
    let search = $state<string>(filters.search || '');
    let status = $state<string>(filters.status || '');
    const hasActiveFilters = $derived(Boolean(search || status));

    // Create / Edit modal state
    let showModal = $state(false);
    let editingGate = $state<GateRow | null>(null);
    let formName = $state('');
    let formCode = $state('');
    let formLocation = $state('');
    let formIsActive = $state(true);
    let formSubmitting = $state(false);
    let formErrors = $state<Record<string, string>>({});

    // Delete modal state
    let gateToDelete = $state<GateRow | null>(null);
    let deleting = $state(false);

    function applyFilters() {
        router.get(
            toUrl(attendanceRoutes.gates.index()),
            {
                search: search || undefined,
                status: status || undefined,
            },
            { preserveState: true, preserveScroll: true },
        );
    }

    function clearFilters() {
        search = '';
        status = '';
        router.get(toUrl(attendanceRoutes.gates.index()));
    }

    function openCreateModal() {
        editingGate = null;
        formName = '';
        formCode = '';
        formLocation = '';
        formIsActive = true;
        formErrors = {};
        showModal = true;
    }

    function openEditModal(gate: GateRow) {
        editingGate = gate;
        formName = gate.name;
        formCode = gate.code;
        formLocation = gate.location || '';
        formIsActive = gate.is_active;
        formErrors = {};
        showModal = true;
    }

    function closeModal() {
        showModal = false;
        editingGate = null;
        formErrors = {};
    }

    function submitForm(e: Event) {
        e.preventDefault();
        formSubmitting = true;
        formErrors = {};

        const payload = {
            name: formName,
            code: formCode,
            location: formLocation || null,
            is_active: formIsActive,
        };

        if (editingGate) {
            router.put(
                toUrl(attendanceRoutes.gates.update({ gate: editingGate.id })),
                payload,
                {
                    preserveScroll: true,
                    onSuccess: () => closeModal(),
                    onError: (errors) => {
                        formErrors = errors as Record<string, string>;
                    },
                    onFinish: () => {
                        formSubmitting = false;
                    },
                },
            );
        } else {
            router.post(toUrl(attendanceRoutes.gates.store()), payload, {
                preserveScroll: true,
                onSuccess: () => closeModal(),
                onError: (errors) => {
                    formErrors = errors as Record<string, string>;
                },
                onFinish: () => {
                    formSubmitting = false;
                },
            });
        }
    }

    function toggleGate(gate: GateRow) {
        router.patch(
            toUrl(attendanceRoutes.gates.toggle({ gate: gate.id })),
            {},
            { preserveScroll: true },
        );
    }

    function confirmDelete() {
        if (!gateToDelete) return;
        deleting = true;

        router.delete(
            toUrl(attendanceRoutes.gates.destroy({ gate: gateToDelete.id })),
            {
                preserveScroll: true,
                onSuccess: () => {
                    gateToDelete = null;
                },
                onFinish: () => {
                    deleting = false;
                    gateToDelete = null;
                },
            },
        );
    }
</script>

<AppHead title="Puertas y Puntos de Control - Asistencia" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f8f9fa] dark:bg-neutral-950"
>
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div class="flex flex-wrap items-center justify-between gap-3 pb-2.5">
            <div>
                <h1
                    class="text-[17px] font-semibold tracking-tight text-[#212529] dark:text-white"
                >
                    Puertas y Puntos de Control
                </h1>
                <p class="text-[12px] text-[#6c757d]">
                    Configuración de accesos físicos disponibles en el terminal de escaneo QR
                </p>
            </div>

            <!-- Compact Odoo Stat Strip -->
            <div
                class="flex items-center divide-x divide-[#dee2e6] border border-[#dee2e6] bg-[#f8f9fa] text-[12px] dark:divide-neutral-800 dark:border-neutral-800 dark:bg-neutral-950"
            >
                <div class="px-3 py-1.5">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-[#6c757d]">
                        Total
                    </span>
                    <div class="font-bold text-[#212529] dark:text-white">
                        {metrics.total}
                    </div>
                </div>
                <div class="px-3 py-1.5">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-[#007a78]">
                        Activas
                    </span>
                    <div class="font-bold text-[#00A09D]">
                        {metrics.active}
                    </div>
                </div>
                <div class="px-3 py-1.5">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-[#6c757d]">
                        Inactivas
                    </span>
                    <div class="font-bold text-[#6c757d]">
                        {metrics.inactive}
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <button
                type="button"
                onclick={openCreateModal}
                class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-3.5 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
            >
                <Plus class="size-3.5" />
                <span>Nueva Puerta</span>
            </button>

            <span class="text-[12px] text-[#6c757d]">
                {gates.length} {gates.length === 1 ? 'puerta' : 'puertas'}
            </span>
        </div>
    </div>

    <!-- Flash / Error banners -->
    {#if flash?.success}
        <div
            class="flex shrink-0 items-center gap-2.5 border-b border-[#00A09D]/30 bg-[#e6f6f5] px-4 py-2 text-[13px] font-medium text-[#007a78] dark:border-teal-900 dark:bg-teal-950/60 dark:text-teal-300"
        >
            <CheckCircle2 class="size-4 shrink-0 text-[#00A09D]" />
            <span>{flash.success}</span>
        </div>
    {/if}

    {#if flash?.error || pageErrors?.error}
        <div
            class="flex shrink-0 items-center gap-2.5 border-b border-rose-200 bg-rose-50 px-4 py-2 text-[13px] font-medium text-rose-800 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300"
        >
            <AlertCircle class="size-4 shrink-0 text-rose-600" />
            <span>{flash?.error || pageErrors?.error}</span>
        </div>
    {/if}

    <!-- Inline Odoo Filter Bar -->
    <form
        onsubmit={(e) => {
            e.preventDefault();
            applyFilters();
        }}
        class="flex shrink-0 flex-wrap items-center gap-2 border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-2 dark:border-neutral-800 dark:bg-neutral-950/60"
    >
        <div class="relative min-w-[200px] flex-1 sm:max-w-xs">
            <Search
                class="pointer-events-none absolute left-2.5 top-1/2 size-3.5 -translate-y-1/2 text-[#6c757d]"
            />
            <input
                type="text"
                bind:value={search}
                placeholder="Buscar por nombre, código o ubicación..."
                class="h-8 w-full border border-[#ced4da] bg-white pl-8 pr-3 text-[12px] text-[#212529] placeholder:text-[#6c757d] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
            />
        </div>

        <select
            bind:value={status}
            onchange={applyFilters}
            class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
        >
            <option value="">Estado: Todos</option>
            <option value="active">Activas</option>
            <option value="inactive">Inactivas</option>
        </select>

        <button
            type="submit"
            class="inline-flex h-8 items-center border border-[#00A09D] bg-[#00A09D] px-3 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
        >
            Filtrar
        </button>

        {#if hasActiveFilters}
            <button
                type="button"
                onclick={clearFilters}
                class="inline-flex h-8 items-center gap-1 border border-[#ced4da] bg-white px-2.5 text-[12px] font-medium text-[#4c4c4c] hover:bg-[#f0f2f5] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
            >
                <X class="size-3.5" />
                <span>Limpiar</span>
            </button>
        {/if}
    </form>

    <!-- Scrollable Odoo List View -->
    <div class="min-h-0 flex-1 overflow-auto bg-white dark:bg-neutral-900">
        <table
            class="w-full border-collapse text-left text-[13px] text-[#212529] dark:text-neutral-200"
        >
            <thead
                class="sticky top-0 z-10 border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-950 dark:text-neutral-300"
            >
                <tr>
                    <th class="px-4 py-2.5">Código</th>
                    <th class="px-4 py-2.5">Nombre de Puerta</th>
                    <th class="px-4 py-2.5">Ubicación</th>
                    <th class="px-4 py-2.5">Movimientos</th>
                    <th class="px-4 py-2.5">Estado</th>
                    <th class="px-4 py-2.5 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#eceef0] dark:divide-neutral-800">
                {#if gates.length === 0}
                    <tr>
                        <td
                            colspan="6"
                            class="px-4 py-12 text-center text-[13px] text-[#6c757d]"
                        >
                            No hay puertas de control registradas con los criterios seleccionados.
                        </td>
                    </tr>
                {:else}
                    {#each gates as gate (gate.id)}
                        <tr
                            class="transition-colors hover:bg-[#f0f2f5]/70 dark:hover:bg-neutral-800/60"
                        >
                            <td
                                class="whitespace-nowrap px-4 py-2.5 font-mono text-[12px] font-semibold text-[#714B67] dark:text-purple-300"
                            >
                                {gate.code}
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-2 font-semibold text-[#212529] dark:text-white">
                                    <DoorOpen class="size-4 shrink-0 text-[#00A09D]" />
                                    <span>{gate.name}</span>
                                </div>
                            </td>
                            <td class="px-4 py-2.5 text-[12px] text-[#6c757d]">
                                {#if gate.location}
                                    <span class="inline-flex items-center gap-1">
                                        <MapPin class="size-3.5 shrink-0 text-[#adb5bd]" />
                                        {gate.location}
                                    </span>
                                {:else}
                                    <span class="text-[#adb5bd]">—</span>
                                {/if}
                            </td>
                            <td class="px-4 py-2.5 font-mono text-[12px] text-[#4c4c4c] dark:text-neutral-300">
                                {gate.events_count ?? 0}
                            </td>
                            <td class="px-4 py-2.5">
                                {#if gate.is_active}
                                    <span
                                        class="inline-flex items-center gap-1.5 border border-[#00A09D]/40 bg-[#e6f6f5] px-2 py-0.5 text-[11px] font-semibold text-[#007a78] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300"
                                    >
                                        <span class="size-1.5 bg-[#00A09D]"></span>
                                        Activa
                                    </span>
                                {:else}
                                    <span
                                        class="inline-flex items-center gap-1.5 border border-[#ced4da] bg-[#f8f9fa] px-2 py-0.5 text-[11px] font-medium text-[#6c757d] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-400"
                                    >
                                        <span class="size-1.5 bg-[#adb5bd]"></span>
                                        Inactiva
                                    </span>
                                {/if}
                            </td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <button
                                        type="button"
                                        onclick={() => openEditModal(gate)}
                                        title="Editar puerta"
                                        class="inline-flex size-7 items-center justify-center border border-transparent text-[#4c4c4c] hover:border-[#ced4da] hover:bg-white hover:text-[#00A09D] dark:text-neutral-400 dark:hover:border-neutral-700 dark:hover:bg-neutral-800"
                                    >
                                        <Pencil class="size-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        onclick={() => toggleGate(gate)}
                                        title={gate.is_active
                                            ? 'Desactivar puerta'
                                            : 'Activar puerta'}
                                        class="inline-flex size-7 items-center justify-center border border-transparent text-[#4c4c4c] hover:border-[#ced4da] hover:bg-white hover:text-amber-600 dark:text-neutral-400 dark:hover:border-neutral-700 dark:hover:bg-neutral-800"
                                    >
                                        <Power class="size-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        disabled={(gate.events_count ?? 0) > 0}
                                        onclick={() => (gateToDelete = gate)}
                                        title={(gate.events_count ?? 0) > 0
                                            ? 'No se puede eliminar: tiene movimientos registrados'
                                            : 'Eliminar puerta'}
                                        class="inline-flex size-7 items-center justify-center border border-transparent text-[#4c4c4c] hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-35 dark:text-neutral-400 dark:hover:border-rose-800 dark:hover:bg-rose-950/40"
                                    >
                                        <Trash2 class="size-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    {/each}
                {/if}
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Crear / Editar Puerta -->
{#if showModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div
            class="w-full max-w-md border border-[#ced4da] bg-white shadow-xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3.5 dark:border-neutral-800"
            >
                <div class="flex items-center gap-2">
                    <DoorOpen class="size-4 text-[#00A09D]" />
                    <h3 class="text-[15px] font-semibold text-[#212529] dark:text-white">
                        {editingGate
                            ? 'Editar Puerta de Control'
                            : 'Nueva Puerta de Control'}
                    </h3>
                </div>
                <button
                    type="button"
                    onclick={closeModal}
                    class="text-[#6c757d] hover:text-[#212529] dark:hover:text-white"
                >
                    <X class="size-4" />
                </button>
            </div>

            <form onsubmit={submitForm}>
                <div class="space-y-4 p-5">
                    <div>
                        <label
                            for="gate-code"
                            class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-[#6c757d]"
                        >
                            Código <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="gate-code"
                            type="text"
                            bind:value={formCode}
                            placeholder="Ej. GATE-04"
                            required
                            class="h-9 w-full border border-[#ced4da] bg-white px-3 font-mono text-[13px] uppercase text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                        />
                        {#if formErrors.code}
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">
                                {formErrors.code}
                            </p>
                        {/if}
                    </div>

                    <div>
                        <label
                            for="gate-name"
                            class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-[#6c757d]"
                        >
                            Nombre <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="gate-name"
                            type="text"
                            bind:value={formName}
                            placeholder="Ej. Puerta Principal - Acceso Peatonal"
                            required
                            class="h-9 w-full border border-[#ced4da] bg-white px-3 text-[13px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                        />
                        {#if formErrors.name}
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">
                                {formErrors.name}
                            </p>
                        {/if}
                    </div>

                    <div>
                        <label
                            for="gate-location"
                            class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-[#6c757d]"
                        >
                            Ubicación / Referencia
                        </label>
                        <input
                            id="gate-location"
                            type="text"
                            bind:value={formLocation}
                            placeholder="Ej. Entrada Norte - Av. Principal 123"
                            class="h-9 w-full border border-[#ced4da] bg-white px-3 text-[13px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                        />
                        {#if formErrors.location}
                            <p class="mt-1 text-[11px] font-semibold text-rose-600">
                                {formErrors.location}
                            </p>
                        {/if}
                    </div>

                    <label class="flex cursor-pointer items-center gap-2 text-[13px] text-[#4c4c4c] dark:text-neutral-300">
                        <input
                            type="checkbox"
                            bind:checked={formIsActive}
                            class="size-4 border-[#ced4da] text-[#00A09D] focus:ring-[#00A09D]"
                        />
                        <span>Puerta activa (visible en el terminal de escaneo)</span>
                    </label>
                </div>

                <div
                    class="flex justify-end gap-2 border-t border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-950"
                >
                    <button
                        type="button"
                        onclick={closeModal}
                        disabled={formSubmitting}
                        class="h-8 border border-[#ced4da] bg-white px-3.5 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f0f2f5] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        disabled={formSubmitting}
                        class="h-8 bg-[#00A09D] px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784] disabled:opacity-50"
                    >
                        {formSubmitting
                            ? 'Guardando...'
                            : editingGate
                              ? 'Guardar Cambios'
                              : 'Crear Puerta'}
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}

<!-- Modal: Confirmar Eliminación -->
{#if gateToDelete}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div
            class="w-full max-w-md border border-[#ced4da] bg-white shadow-xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3.5 dark:border-neutral-800"
            >
                <h3 class="text-[15px] font-semibold text-rose-700 dark:text-rose-400">
                    Eliminar Puerta de Control
                </h3>
                <button
                    type="button"
                    onclick={() => (gateToDelete = null)}
                    class="text-[#6c757d] hover:text-[#212529]"
                >
                    <X class="size-4" />
                </button>
            </div>

            <div class="space-y-3 p-5 text-[13px] text-[#4c4c4c] dark:text-neutral-300">
                <p>
                    ¿Estás seguro de eliminar permanentemente la puerta
                    <strong>{gateToDelete.name}</strong> ({gateToDelete.code})?
                </p>
            </div>

            <div
                class="flex justify-end gap-2 border-t border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-950"
            >
                <button
                    type="button"
                    onclick={() => (gateToDelete = null)}
                    disabled={deleting}
                    class="h-8 border border-[#ced4da] bg-white px-3.5 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f0f2f5]"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    onclick={confirmDelete}
                    disabled={deleting}
                    class="h-8 bg-rose-600 px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-rose-700 disabled:opacity-50"
                >
                    {deleting ? 'Eliminando...' : 'Eliminar'}
                </button>
            </div>
        </div>
    </div>
{/if}
