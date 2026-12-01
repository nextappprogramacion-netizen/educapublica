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
    import { Link, page, router, useForm } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import Archive from '@lucide/svelte/icons/archive';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import LayoutGrid from '@lucide/svelte/icons/layout-grid';
    import List from '@lucide/svelte/icons/list';
    import Lock from '@lucide/svelte/icons/lock';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Search from '@lucide/svelte/icons/search';
    import Trash2 from '@lucide/svelte/icons/trash-2';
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

    type StatusFilter = 'ALL' | 'ACTIVE' | 'DRAFT' | 'CLOSED' | 'ARCHIVED';
    let statusFilter = $state<StatusFilter>('ALL');
    let searchQuery = $state<string>('');
    let viewMode = $state<'list' | 'kanban'>('list');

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

    // Modals
    let showCreateModal = $state<boolean>(false);
    const createForm = useForm({
        name: '',
        code: '',
        starts_at: '',
        ends_at: '',
        enrollment_start_date: '',
        enrollment_end_date: '',
    });

    let editingYear = $state<SchoolYear | null>(null);
    const editForm = useForm({
        name: '',
        starts_at: '',
        ends_at: '',
        enrollment_start_date: '',
        enrollment_end_date: '',
    });

    let activatingYear = $state<SchoolYear | null>(null);
    let activationReason = $state<string>('');
    let isActivating = $state<boolean>(false);

    let closingYear = $state<SchoolYear | null>(null);
    let closeReason = $state<string>('');
    let isClosing = $state<boolean>(false);

    let archivingYear = $state<SchoolYear | null>(null);
    let isArchiving = $state<boolean>(false);

    let deletingYear = $state<SchoolYear | null>(null);
    let isDeleting = $state<boolean>(false);

    function getStatusStyle(year: SchoolYear) {
        if (year.is_current || year.status === 'ACTIVE') {
            return {
                label: year.is_current ? 'Vigente' : 'Activo',
                badge: 'bg-[#e6f6f5] text-[#007a78] border-[#b3e5e4]',
                borderLeft: 'border-l-[#00A09D]',
            };
        }
        if (year.status === 'DRAFT') {
            return {
                label: 'Borrador',
                badge: 'bg-amber-50 text-amber-800 border-amber-200',
                borderLeft: 'border-l-amber-500',
            };
        }
        if (year.status === 'CLOSED') {
            return {
                label: 'Cerrado',
                badge: 'bg-[#f4eef2] text-[#714B67] border-[#dcccd7]',
                borderLeft: 'border-l-[#714B67]',
            };
        }
        return {
            label: 'Archivado',
            badge: 'bg-[#e9ecef] text-[#6c757d] border-[#ced4da]',
            borderLeft: 'border-l-[#adb5bd]',
        };
    }

    const filteredYears = $derived.by(() => {
        const q = searchQuery.trim().toLowerCase();
        return years.filter((y) => {
            if (statusFilter === 'ACTIVE' && !(y.status === 'ACTIVE' || y.is_current)) {
                return false;
            }
            if (
                statusFilter !== 'ALL' &&
                statusFilter !== 'ACTIVE' &&
                y.status !== statusFilter
            ) {
                return false;
            }
            if (!q) return true;
            return (
                y.name.toLowerCase().includes(q) ||
                (y.code ?? '').toLowerCase().includes(q)
            );
        });
    });

    function handleWindowKeydown(e: KeyboardEvent) {
        if (e.key !== 'Escape') return;
        if (deletingYear && !isDeleting) deletingYear = null;
        else if (activatingYear && !isActivating) activatingYear = null;
        else if (closingYear && !isClosing) closingYear = null;
        else if (archivingYear && !isArchiving) archivingYear = null;
        else if (editingYear && !editForm.processing) editingYear = null;
        else if (showCreateModal && !createForm.processing) showCreateModal = false;
    }

    function canDeleteYear(year: SchoolYear): boolean {
        return (
            !year.is_current &&
            year.status !== 'ACTIVE' &&
            (year.enrollments_count ?? 0) === 0
        );
    }

    function getDeleteDisabledReason(year: SchoolYear): string {
        if (year.is_current || year.status === 'ACTIVE') {
            return 'No se puede eliminar el año escolar vigente';
        }
        if ((year.enrollments_count ?? 0) > 0) {
            return `No se puede eliminar: tiene ${year.enrollments_count} matrícula(s) registrada(s)`;
        }
        return 'Eliminar';
    }

    function openCreateModal() {
        createForm.clearErrors();
        createForm.reset();
        showCreateModal = true;
    }

    function openEditModal(year: SchoolYear) {
        editingYear = year;
        editForm.clearErrors();
        editForm.name = (year.name || '').toUpperCase();
        editForm.starts_at = year.starts_at?.substring(0, 10) ?? '';
        editForm.ends_at = year.ends_at?.substring(0, 10) ?? '';
        editForm.enrollment_start_date =
            year.enrollment_start_date?.substring(0, 10) ?? '';
        editForm.enrollment_end_date =
            year.enrollment_end_date?.substring(0, 10) ?? '';
    }

    function handleCreate(e: Event) {
        e.preventDefault();
        createForm.transform((data) => ({
            ...data,
            name: data.name.trim().toUpperCase(),
            code: data.code.trim().toUpperCase(),
        }));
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
        editForm.transform((data) => ({
            ...data,
            name: data.name.trim().toUpperCase(),
        }));
        editForm.put(
            toUrl(
                institutionalRoutes.schoolYears.update({
                    schoolYear: editingYear.id,
                }),
            ),
            {
                preserveScroll: true,
                onSuccess: () => {
                    editingYear = null;
                },
            },
        );
    }

    function confirmActivation() {
        if (!activatingYear) return;
        isActivating = true;
        router.patch(
            toUrl(
                institutionalRoutes.schoolYears.activate({
                    schoolYear: activatingYear.id,
                }),
            ),
            { reason: activationReason.trim().toUpperCase() || undefined },
            {
                preserveScroll: true,
                onFinish: () => {
                    isActivating = false;
                    activatingYear = null;
                    activationReason = '';
                },
            },
        );
    }

    function confirmCloseYear() {
        if (!closingYear) return;
        isClosing = true;
        router.patch(
            toUrl(
                institutionalRoutes.schoolYears.close({
                    schoolYear: closingYear.id,
                }),
            ),
            { reason: closeReason.trim().toUpperCase() || undefined },
            {
                preserveScroll: true,
                onFinish: () => {
                    isClosing = false;
                    closingYear = null;
                    closeReason = '';
                },
            },
        );
    }

    function confirmArchiveYear() {
        if (!archivingYear) return;
        isArchiving = true;
        router.patch(
            toUrl(
                institutionalRoutes.schoolYears.archive({
                    schoolYear: archivingYear.id,
                }),
            ),
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    isArchiving = false;
                    archivingYear = null;
                },
            },
        );
    }

    function confirmDeleteYear() {
        if (!deletingYear) return;
        isDeleting = true;
        router.delete(
            toUrl(
                institutionalRoutes.schoolYears.destroy({
                    schoolYear: deletingYear.id,
                }),
            ),
            {
                preserveScroll: true,
                onFinish: () => {
                    isDeleting = false;
                    deletingYear = null;
                },
            },
        );
    }
</script>

<svelte:window onkeydown={handleWindowKeydown} />

<AppHead title="Años Escolares" />

<div class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f8f9fa] dark:bg-neutral-950">
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div
            class="flex flex-col gap-2.5 md:flex-row md:items-center md:justify-between"
        >
            <div class="flex items-center gap-2 text-[17px]">
                <h1 class="font-medium text-[#4c4c4c] dark:text-white">
                    Años Escolares
                </h1>
                {#if currentYear}
                    <span
                        class="bg-[#e6f6f5] px-2 py-0.5 text-[11px] font-semibold text-[#007a78]"
                    >
                        Vigente: {currentYear.name}
                    </span>
                {/if}
            </div>

            <!-- Odoo Search View -->
            <div
                class="flex min-h-[30px] w-full flex-wrap items-center gap-1 border-b border-[#ced4da] pb-0.5 focus-within:border-[#00A09D] md:max-w-md dark:border-neutral-700"
            >
                {#if statusFilter !== 'ALL'}
                    <span
                        class="inline-flex items-center overflow-hidden border border-[#ced4da] text-[11px]"
                    >
                        <span
                            class="bg-[#714B67] px-1.5 py-0.5 font-medium text-white"
                        >
                            Estado
                        </span>
                        <span class="bg-[#f8f9fa] px-1.5 py-0.5 text-[#4c4c4c]">
                            {statusFilter}
                        </span>
                        <button
                            type="button"
                            onclick={() => (statusFilter = 'ALL')}
                            class="bg-[#f8f9fa] px-1 py-0.5 text-[#6c757d] hover:text-rose-600"
                        >
                            ×
                        </button>
                    </span>
                {/if}
                <input
                    type="search"
                    bind:value={searchQuery}
                    oninput={(e) =>
                        (searchQuery = e.currentTarget.value.toUpperCase())}
                    placeholder="BUSCAR AÑO ESCOLAR..."
                    class="min-w-[120px] flex-1 bg-transparent px-1 py-0.5 text-xs uppercase text-[#4c4c4c] placeholder:text-[#8f8f8f] focus:outline-none dark:text-neutral-100"
                />
                <Search class="h-3.5 w-3.5 text-[#6c757d]" />
            </div>
        </div>

        <div
            class="mt-2.5 flex flex-wrap items-center justify-between gap-2.5"
        >
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    onclick={openCreateModal}
                    class="bg-[#00A09D] px-3 py-1.5 text-xs font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
                >
                    Crear
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <select
                    aria-label="Filtrar por estado"
                    bind:value={statusFilter}
                    class="border border-[#ced4da] bg-white px-2 py-1 text-xs text-[#4c4c4c] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    <option value="ALL">Estado: Todos ({years.length})</option>
                    <option value="ACTIVE">Vigente / Activos</option>
                    <option value="DRAFT">Borrador</option>
                    <option value="CLOSED">Cerrados</option>
                    <option value="ARCHIVED">Archivados</option>
                </select>

                <span class="tabular-nums text-[#6c757d]">
                    {filteredYears.length} / {years.length}
                </span>

                <div
                    class="inline-flex overflow-hidden border border-[#ced4da] dark:border-neutral-700"
                >
                    <button
                        type="button"
                        onclick={() => (viewMode = 'list')}
                        title="Vista Lista"
                        class="flex h-6 w-7 items-center justify-center {viewMode ===
                        'list'
                            ? 'bg-[#e9ecef] text-[#4c4c4c] dark:bg-neutral-700 dark:text-white'
                            : 'bg-white text-[#6c757d] dark:bg-neutral-800'}"
                    >
                        <List class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        onclick={() => (viewMode = 'kanban')}
                        title="Vista Kanban"
                        class="flex h-6 w-7 items-center justify-center border-l border-[#ced4da] dark:border-neutral-700 {viewMode ===
                        'kanban'
                            ? 'bg-[#e9ecef] text-[#4c4c4c] dark:bg-neutral-700 dark:text-white'
                            : 'bg-white text-[#6c757d] dark:bg-neutral-800'}"
                    >
                        <LayoutGrid class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </div>
    </div>

    {#if pageError}
        <div
            role="alert"
            class="flex items-center justify-between gap-3 border-b border-rose-200 bg-rose-50 px-4 py-2.5 text-xs text-rose-800 md:px-6"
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

    <!-- Content -->
    <div class="min-h-0 flex-1 overflow-y-auto">
        {#if viewMode === 'list'}
            <div class="min-h-full bg-white dark:bg-neutral-900">
                <div class="overflow-x-auto">
                    <table
                        class="w-full min-w-[720px] border-collapse text-left text-[13px]"
                    >
                        <thead class="sticky top-0 z-10">
                        <tr
                            class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-200"
                        >
                            <th class="px-4 py-2.5">Año Escolar</th>
                            <th class="px-4 py-2.5">Periodo Lectivo</th>
                            <th class="px-4 py-2.5">Matrícula</th>
                            <th class="px-4 py-2.5">Matrículas</th>
                            <th class="px-4 py-2.5">Estado</th>
                            <th class="px-4 py-2.5 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody
                        class="divide-y divide-[#eceef0] dark:divide-neutral-800"
                    >
                        {#each filteredYears as sy (sy.id)}
                            {@const st = getStatusStyle(sy)}
                            <tr
                                class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60 dark:even:bg-neutral-900/60 dark:hover:bg-neutral-800/50"
                            >
                                <td
                                    class="px-4 py-2.5 font-bold text-[#212529] dark:text-white"
                                >
                                    {sy.name}
                                    {#if sy.code && sy.code !== sy.name}
                                        <span
                                            class="ml-1.5 font-mono text-xs font-normal text-[#6c757d]"
                                        >
                                            ({sy.code})
                                        </span>
                                    {/if}
                                </td>
                                <td class="px-4 py-2.5 text-xs text-[#4c4c4c] dark:text-neutral-300">
                                    {formatLocalDate(sy.starts_at)} – {formatLocalDate(
                                        sy.ends_at,
                                    )}
                                </td>
                                <td class="px-4 py-2.5 text-xs text-[#6c757d]">
                                    {#if sy.enrollment_start_date}
                                        {formatLocalDate(
                                            sy.enrollment_start_date,
                                        )} – {formatLocalDate(
                                            sy.enrollment_end_date,
                                        )}
                                    {:else}
                                        —
                                    {/if}
                                </td>
                                <td class="px-4 py-2.5 tabular-nums text-xs">
                                    <strong>{sy.enrollments_count ?? 0}</strong>
                                </td>
                                <td class="px-4 py-2.5">
                                    <span
                                        class="inline-flex border px-2 py-0.5 text-[11px] font-semibold {st.badge}"
                                    >
                                        {st.label}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <div
                                        class="inline-flex flex-wrap items-center justify-end gap-1"
                                    >
                                        <Link
                                            href={toUrl(
                                                institutionalRoutes.calendar.index(
                                                    {
                                                        query: {
                                                            school_year_id:
                                                                sy.id,
                                                        },
                                                    },
                                                ),
                                            )}
                                            class="border border-[#ced4da] bg-white px-2 py-0.5 text-[11px] font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                        >
                                            Calendario
                                        </Link>
                                        {#if sy.status === 'DRAFT' || sy.status === 'CLOSED'}
                                            <button
                                                type="button"
                                                onclick={() => {
                                                    activationReason = '';
                                                    activatingYear = sy;
                                                }}
                                                class="bg-[#00A09D] px-2 py-0.5 text-[11px] font-semibold text-white hover:bg-[#008784]"
                                            >
                                                {sy.status === 'CLOSED'
                                                    ? 'Reactivar'
                                                    : 'Activar'}
                                            </button>
                                        {/if}
                                        {#if sy.is_current || sy.status === 'ACTIVE'}
                                            <button
                                                type="button"
                                                onclick={() => {
                                                    closeReason = '';
                                                    closingYear = sy;
                                                }}
                                                class="border border-[#dcccd7] bg-[#f4eef2] px-2 py-0.5 text-[11px] font-semibold text-[#714B67] hover:bg-[#ebe0e8]"
                                            >
                                                Cerrar
                                            </button>
                                        {/if}
                                        {#if sy.status === 'CLOSED'}
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    (archivingYear = sy)}
                                                class="border border-[#ced4da] bg-white px-2 py-0.5 text-[11px] font-medium text-[#6c757d] hover:text-[#212529]"
                                            >
                                                Archivar
                                            </button>
                                        {/if}
                                        {#if sy.status !== 'ARCHIVED'}
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    openEditModal(sy)}
                                                title="Editar"
                                                class="p-1 text-[#6c757d] hover:bg-[#e9ecef] hover:text-[#00A09D]"
                                            >
                                                <Pencil class="h-3.5 w-3.5" />
                                            </button>
                                        {/if}
                                        <button
                                            type="button"
                                            disabled={!canDeleteYear(sy)}
                                            onclick={() => (deletingYear = sy)}
                                            title={getDeleteDisabledReason(sy)}
                                            class="p-1 text-[#6c757d] hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-35 disabled:hover:bg-transparent disabled:hover:text-[#6c757d]"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        {:else}
                            <tr>
                                <td
                                    colspan="6"
                                    class="px-4 py-12 text-center text-xs text-[#6c757d]"
                                >
                                    No se encontraron años escolares.
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        </div>
    {:else}
        <div
            class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3 md:px-6"
        >
            {#each filteredYears as sy (sy.id)}
                {@const st = getStatusStyle(sy)}
                <article
                    class="flex flex-col justify-between border border-[#dee2e6] border-l-[3px] {st.borderLeft} bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)] dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <h3
                                class="text-base font-bold text-[#212529] dark:text-white"
                            >
                                Año Escolar {sy.name}
                            </h3>
                            <span
                                class="border px-2 py-0.5 text-[11px] font-semibold {st.badge}"
                            >
                                {st.label}
                            </span>
                        </div>
                        <p class="mt-2 flex items-center gap-1.5 text-xs text-[#4c4c4c] dark:text-neutral-300">
                            <CalendarDays class="h-3.5 w-3.5 text-[#714B67]" />
                            {formatLocalDate(sy.starts_at)} – {formatLocalDate(
                                sy.ends_at,
                            )}
                        </p>
                        <p class="mt-1 text-xs text-[#6c757d]">
                            Matrículas registradas:
                            <strong>{sy.enrollments_count ?? 0}</strong>
                        </p>
                    </div>
                    <div
                        class="mt-3 flex flex-wrap items-center justify-end gap-1.5 border-t border-[#eceef0] pt-2.5 dark:border-neutral-800"
                    >
                        <Link
                            href={toUrl(
                                institutionalRoutes.calendar.index({
                                    query: { school_year_id: sy.id },
                                }),
                            )}
                            class="border border-[#ced4da] bg-white px-2.5 py-1 text-xs font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                        >
                            Calendario
                        </Link>
                        {#if sy.status === 'DRAFT' || sy.status === 'CLOSED'}
                            <button
                                type="button"
                                onclick={() => {
                                    activationReason = '';
                                    activatingYear = sy;
                                }}
                                class="bg-[#00A09D] px-2.5 py-1 text-xs font-semibold text-white hover:bg-[#008784]"
                            >
                                {sy.status === 'CLOSED'
                                    ? 'Reactivar'
                                    : 'Activar'}
                            </button>
                        {/if}
                        {#if sy.is_current || sy.status === 'ACTIVE'}
                            <button
                                type="button"
                                onclick={() => {
                                    closeReason = '';
                                    closingYear = sy;
                                }}
                                class="border border-[#dcccd7] bg-[#f4eef2] px-2.5 py-1 text-xs font-semibold text-[#714B67] hover:bg-[#ebe0e8]"
                            >
                                Cerrar
                            </button>
                        {/if}
                        {#if sy.status === 'CLOSED'}
                            <button
                                type="button"
                                onclick={() => (archivingYear = sy)}
                                class="border border-[#ced4da] bg-white px-2.5 py-1 text-xs font-medium text-[#6c757d] hover:text-[#212529]"
                            >
                                Archivar
                            </button>
                        {/if}
                        {#if sy.status !== 'ARCHIVED'}
                            <button
                                type="button"
                                onclick={() => openEditModal(sy)}
                                class="border border-[#ced4da] bg-white px-2.5 py-1 text-xs font-medium text-[#4c4c4c] hover:border-[#00A09D]"
                            >
                                Editar
                            </button>
                        {/if}
                        <button
                            type="button"
                            disabled={!canDeleteYear(sy)}
                            onclick={() => (deletingYear = sy)}
                            title={getDeleteDisabledReason(sy)}
                            class="p-1 text-[#6c757d] hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-35 disabled:hover:bg-transparent disabled:hover:text-[#6c757d]"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </article>
            {/each}
        </div>
        {/if}
    </div>
</div>

<!-- Odoo 13 Dialogs -->
{#if showCreateModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (showCreateModal = false)}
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
                <h3 class="text-sm font-bold text-[#212529] dark:text-white">
                    Crear Año Escolar
                </h3>
                <button
                    type="button"
                    onclick={() => (showCreateModal = false)}
                >
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <form onsubmit={handleCreate} class="space-y-3.5 p-5">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label
                            for="sy-name"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Nombre *
                        </label>
                        <input
                            id="sy-name"
                            type="text"
                            required
                            placeholder="EJ. 2028"
                            bind:value={createForm.name}
                            oninput={(e) =>
                                (createForm.name =
                                    e.currentTarget.value.toUpperCase())}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                        {#if createForm.errors.name}
                            <p class="mt-1 text-xs text-rose-600">
                                {createForm.errors.name}
                            </p>
                        {/if}
                    </div>
                    <div>
                        <label
                            for="sy-code"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Código
                        </label>
                        <input
                            id="sy-code"
                            type="text"
                            placeholder="2028"
                            bind:value={createForm.code}
                            oninput={(e) =>
                                (createForm.code =
                                    e.currentTarget.value.toUpperCase())}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label
                            for="sy-start"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Inicio Lectivo *
                        </label>
                        <input
                            id="sy-start"
                            type="date"
                            required
                            bind:value={createForm.starts_at}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                        {#if createForm.errors.starts_at}
                            <p class="mt-1 text-xs text-rose-600">
                                {createForm.errors.starts_at}
                            </p>
                        {/if}
                    </div>
                    <div>
                        <label
                            for="sy-end"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Fin Lectivo *
                        </label>
                        <input
                            id="sy-end"
                            type="date"
                            required
                            bind:value={createForm.ends_at}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                        {#if createForm.errors.ends_at}
                            <p class="mt-1 text-xs text-rose-600">
                                {createForm.errors.ends_at}
                            </p>
                        {/if}
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label
                            for="sy-enr-start"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Inicio Matrícula
                        </label>
                        <input
                            id="sy-enr-start"
                            type="date"
                            bind:value={createForm.enrollment_start_date}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                        {#if createForm.errors.enrollment_start_date}
                            <p class="mt-1 text-xs text-rose-600">
                                {createForm.errors.enrollment_start_date}
                            </p>
                        {/if}
                    </div>
                    <div>
                        <label
                            for="sy-enr-end"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Fin Matrícula
                        </label>
                        <input
                            id="sy-enr-end"
                            type="date"
                            bind:value={createForm.enrollment_end_date}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                        {#if createForm.errors.enrollment_end_date}
                            <p class="mt-1 text-xs text-rose-600">
                                {createForm.errors.enrollment_end_date}
                            </p>
                        {/if}
                    </div>
                </div>
                <div
                    class="flex gap-2 border-t border-[#dee2e6] pt-3.5 dark:border-neutral-800"
                >
                    <button
                        type="submit"
                        disabled={createForm.processing}
                        class="bg-[#00A09D] px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-[#008784]"
                    >
                        Guardar
                    </button>
                    <button
                        type="button"
                        onclick={() => (showCreateModal = false)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa]"
                    >
                        Descartar
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}

{#if editingYear}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (editingYear = null)}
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
                <h3 class="text-sm font-bold text-[#212529] dark:text-white">
                    Editar Año Escolar {editingYear.name}
                </h3>
                <button type="button" onclick={() => (editingYear = null)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <form onsubmit={handleUpdate} class="space-y-3.5 p-5">
                <div>
                    <label
                        for="edit-sy-name"
                        class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Nombre *
                    </label>
                    <input
                        id="edit-sy-name"
                        type="text"
                        required
                        bind:value={editForm.name}
                        oninput={(e) =>
                            (editForm.name =
                                e.currentTarget.value.toUpperCase())}
                        class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                    />
                    {#if editForm.errors.name}
                        <p class="mt-1 text-xs text-rose-600">
                            {editForm.errors.name}
                        </p>
                    {/if}
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label
                            for="edit-sy-start"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Inicio Lectivo *
                        </label>
                        <input
                            id="edit-sy-start"
                            type="date"
                            required
                            bind:value={editForm.starts_at}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                        {#if editForm.errors.starts_at}
                            <p class="mt-1 text-xs text-rose-600">
                                {editForm.errors.starts_at}
                            </p>
                        {/if}
                    </div>
                    <div>
                        <label
                            for="edit-sy-end"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Fin Lectivo *
                        </label>
                        <input
                            id="edit-sy-end"
                            type="date"
                            required
                            bind:value={editForm.ends_at}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                        {#if editForm.errors.ends_at}
                            <p class="mt-1 text-xs text-rose-600">
                                {editForm.errors.ends_at}
                            </p>
                        {/if}
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label
                            for="edit-enr-start"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Inicio Matrícula
                        </label>
                        <input
                            id="edit-enr-start"
                            type="date"
                            bind:value={editForm.enrollment_start_date}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                        {#if editForm.errors.enrollment_start_date}
                            <p class="mt-1 text-xs text-rose-600">
                                {editForm.errors.enrollment_start_date}
                            </p>
                        {/if}
                    </div>
                    <div>
                        <label
                            for="edit-enr-end"
                            class="block text-xs font-semibold text-[#4c4c4c] dark:text-neutral-300"
                        >
                            Fin Matrícula
                        </label>
                        <input
                            id="edit-enr-end"
                            type="date"
                            bind:value={editForm.enrollment_end_date}
                            class="mt-1 w-full border border-[#ced4da] px-2.5 py-1.5 text-xs focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                        />
                        {#if editForm.errors.enrollment_end_date}
                            <p class="mt-1 text-xs text-rose-600">
                                {editForm.errors.enrollment_end_date}
                            </p>
                        {/if}
                    </div>
                </div>
                <div
                    class="flex gap-2 border-t border-[#dee2e6] pt-3.5 dark:border-neutral-800"
                >
                    <button
                        type="submit"
                        disabled={editForm.processing}
                        class="bg-[#00A09D] px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-[#008784]"
                    >
                        Guardar
                    </button>
                    <button
                        type="button"
                        onclick={() => (editingYear = null)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c]"
                    >
                        Descartar
                    </button>
                </div>
            </form>
        </div>
    </div>
{/if}

{#if activatingYear}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (activatingYear = null)}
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
                <div class="flex items-center gap-2 text-[#00A09D]">
                    <CheckCircle2 class="h-4 w-4" />
                    <h3 class="text-sm font-bold">
                        Activar Año Escolar {activatingYear.name}
                    </h3>
                </div>
                <button type="button" onclick={() => (activatingYear = null)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <div class="space-y-3 p-5 text-xs">
                <p class="text-[#4c4c4c] dark:text-neutral-300">
                    Al activar <strong>{activatingYear.name}</strong>, el año
                    escolar vigente actual pasará automáticamente a estado
                    <strong>Cerrado</strong>.
                </p>
                <input
                    type="text"
                    bind:value={activationReason}
                    oninput={(e) =>
                        (activationReason =
                            e.currentTarget.value.toUpperCase())}
                    placeholder="MOTIVO DE ACTIVACIÓN (OPCIONAL)"
                    class="w-full border border-[#ced4da] px-2.5 py-1.5 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                />
                <div class="flex gap-2 border-t border-[#dee2e6] pt-3">
                    <button
                        type="button"
                        disabled={isActivating}
                        onclick={confirmActivation}
                        class="bg-[#00A09D] px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-[#008784]"
                    >
                        {isActivating ? 'Activando...' : 'Confirmar Activación'}
                    </button>
                    <button
                        type="button"
                        onclick={() => (activatingYear = null)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c]"
                    >
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}

{#if closingYear}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (closingYear = null)}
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
                <div class="flex items-center gap-2 text-[#714B67]">
                    <Lock class="h-4 w-4" />
                    <h3 class="text-sm font-bold">
                        Cerrar Año Escolar {closingYear.name}
                    </h3>
                </div>
                <button type="button" onclick={() => (closingYear = null)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <div class="space-y-3 p-5 text-xs">
                <p class="text-[#4c4c4c] dark:text-neutral-300">
                    El año escolar dejará de ser el periodo vigente del sistema.
                </p>
                <input
                    type="text"
                    bind:value={closeReason}
                    oninput={(e) =>
                        (closeReason = e.currentTarget.value.toUpperCase())}
                    placeholder="MOTIVO DE CIERRE (OPCIONAL)"
                    class="w-full border border-[#ced4da] px-2.5 py-1.5 text-xs uppercase focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-800"
                />
                <div class="flex gap-2 border-t border-[#dee2e6] pt-3">
                    <button
                        type="button"
                        disabled={isClosing}
                        onclick={confirmCloseYear}
                        class="bg-[#714B67] px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-[#5D3D54]"
                    >
                        {isClosing ? 'Cerrando...' : 'Confirmar Cierre'}
                    </button>
                    <button
                        type="button"
                        onclick={() => (closingYear = null)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c]"
                    >
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}

{#if archivingYear}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (archivingYear = null)}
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
                <div class="flex items-center gap-2 text-[#4c4c4c]">
                    <Archive class="h-4 w-4" />
                    <h3 class="text-sm font-bold">
                        Archivar Año Escolar {archivingYear.name}
                    </h3>
                </div>
                <button type="button" onclick={() => (archivingYear = null)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <div class="space-y-3 p-5 text-xs">
                <p class="text-[#4c4c4c] dark:text-neutral-300">
                    El año escolar <strong>{archivingYear.name}</strong> pasará
                    a modo solo lectura histórico.
                </p>
                <div class="flex gap-2 border-t border-[#dee2e6] pt-3">
                    <button
                        type="button"
                        disabled={isArchiving}
                        onclick={confirmArchiveYear}
                        class="bg-[#714B67] px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-[#5D3D54]"
                    >
                        {isArchiving ? 'Archivando...' : 'Archivar'}
                    </button>
                    <button
                        type="button"
                        onclick={() => (archivingYear = null)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c]"
                    >
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}

{#if deletingYear}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            tabindex="-1"
            aria-label="Cerrar"
            onclick={() => (deletingYear = null)}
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
                    <h3 class="text-sm font-bold">
                        Eliminar Año Escolar {deletingYear.name}
                    </h3>
                </div>
                <button type="button" onclick={() => (deletingYear = null)}>
                    <X class="h-4 w-4 text-[#6c757d]" />
                </button>
            </div>
            <div class="space-y-3 p-5 text-xs">
                <p class="text-[#4c4c4c] dark:text-neutral-300">
                    ¿Está seguro de eliminar el año escolar
                    <strong>{deletingYear.name}</strong> y su calendario
                    asociado? Esta acción no se puede deshacer.
                </p>
                <div class="flex gap-2 border-t border-[#dee2e6] pt-3 dark:border-neutral-800">
                    <button
                        type="button"
                        disabled={isDeleting}
                        onclick={confirmDeleteYear}
                        class="bg-rose-600 px-3.5 py-1.5 text-xs font-semibold uppercase text-white hover:bg-rose-700 disabled:opacity-60"
                    >
                        {isDeleting ? 'Eliminando...' : 'Eliminar'}
                    </button>
                    <button
                        type="button"
                        onclick={() => (deletingYear = null)}
                        class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c]"
                    >
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}
