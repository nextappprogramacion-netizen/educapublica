<script module lang="ts">
    import qrRoutes from '@/routes/qr';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Identificación QR',
                href: qrRoutes.index(),
            },
            {
                title: 'Historial Global',
                href: qrRoutes.history(),
            },
        ],
    };
</script>

<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import Search from '@lucide/svelte/icons/search';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import QrHistoryTable from '@/components/qr/QrHistoryTable.svelte';
    import type {
        PaginatedData,
        SchoolShiftSummary,
        StudentQrCode,
    } from '@/types';

    let {
        records,
        filters = {},
        shifts = [],
    }: {
        records: PaginatedData<StudentQrCode>;
        filters: Record<string, any>;
        shifts?: SchoolShiftSummary[];
    } = $props();

    let search = $state(filters.search || '');
    let status = $state(filters.status || '');
    let school_shift_id = $state(filters.school_shift_id || '');
    let from_date = $state(filters.from_date || '');
    let to_date = $state(filters.to_date || '');

    const hasActiveFilters = $derived(
        Boolean(search || status || school_shift_id || from_date || to_date),
    );

    function applyFilters() {
        router.get(
            qrRoutes.history(),
            {
                search: search || undefined,
                status: status || undefined,
                school_shift_id: school_shift_id || undefined,
                from_date: from_date || undefined,
                to_date: to_date || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
            },
        );
    }

    function clearFilters() {
        search = '';
        status = '';
        school_shift_id = '';
        from_date = '';
        to_date = '';
        router.get(qrRoutes.history(), {}, { preserveScroll: true });
    }
</script>

<AppHead title="Historial Global de Identificaciones QR" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f8f9fa] dark:bg-neutral-950"
>
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1
                    class="text-[17px] font-semibold tracking-tight text-[#212529] dark:text-white"
                >
                    Historial Global de Identificaciones QR
                </h1>
                <p class="text-[12px] text-[#6c757d]">
                    Registro de auditoría de todas las emisiones, revocaciones y regeneraciones de códigos QR
                </p>
            </div>

            <span class="text-[12px] font-medium text-[#6c757d]">
                {records.from || 0}-{records.to || 0} / {records.total}
            </span>
        </div>
    </div>

    <!-- Inline Odoo Filter Bar -->
    <div
        class="flex shrink-0 flex-wrap items-center gap-2 border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-2 dark:border-neutral-800 dark:bg-neutral-950/60"
    >
        <div class="relative min-w-[200px] flex-1 sm:max-w-xs">
            <Search
                class="pointer-events-none absolute left-2.5 top-1/2 size-3.5 -translate-y-1/2 text-[#6c757d]"
            />
            <input
                type="text"
                bind:value={search}
                onkeydown={(e) => e.key === 'Enter' && applyFilters()}
                placeholder="Buscar alumno o código..."
                class="h-8 w-full border border-[#ced4da] bg-white pl-8 pr-3 text-[13px] text-[#212529] placeholder:text-[#6c757d] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
            />
        </div>

        <select
            aria-label="Filtrar por turno"
            bind:value={school_shift_id}
            onchange={applyFilters}
            class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
        >
            <option value="">Turno: Todos</option>
            {#each shifts as shift (shift.id)}
                <option value={shift.id}>{shift.name}</option>
            {/each}
        </select>

        <select
            bind:value={status}
            onchange={applyFilters}
            class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
        >
            <option value="">Estado: Todos</option>
            <option value="ACTIVE">Activo</option>
            <option value="REVOKED">Revocado</option>
            <option value="EXPIRED">Expirado</option>
        </select>

        <input
            type="date"
            bind:value={from_date}
            onchange={applyFilters}
            aria-label="Fecha desde"
            class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
        />

        <input
            type="date"
            bind:value={to_date}
            onchange={applyFilters}
            aria-label="Fecha hasta"
            class="h-8 border border-[#ced4da] bg-white px-2.5 text-[12px] text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
        />

        <div class="flex items-center gap-1.5">
            <button
                type="button"
                onclick={applyFilters}
                class="inline-flex h-8 items-center border border-[#00A09D] bg-[#00A09D] px-3 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
            >
                Filtrar
            </button>
            {#if hasActiveFilters}
                <button
                    type="button"
                    onclick={clearFilters}
                    title="Limpiar filtros"
                    class="inline-flex h-8 items-center gap-1 border border-[#ced4da] bg-white px-2.5 text-[12px] font-medium text-[#4c4c4c] hover:bg-[#f0f2f5] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    <X class="size-3.5" />
                    <span>Limpiar</span>
                </button>
            {/if}
        </div>
    </div>

    <!-- Scrollable Odoo Table -->
    <div
        class="min-h-0 flex-1 overflow-auto bg-white [scrollbar-width:none] [&::-webkit-scrollbar]:hidden dark:bg-neutral-900"
    >
        <QrHistoryTable records={records.data} />
    </div>

    <!-- Anchored Odoo Pagination Footer -->
    {#if records.links && records.links.length > 3}
        <div
            class="flex shrink-0 items-center justify-between border-t border-[#dee2e6] bg-[#f8f9fa] px-4 py-2 dark:border-neutral-800 dark:bg-neutral-950"
        >
            <span class="text-[12px] text-[#6c757d]">
                Mostrando {records.from || 0} a {records.to || 0} de {records.total} registros
            </span>
            <div class="flex items-center gap-1">
                {#each records.links as link}
                    {#if link.url}
                        <Link
                            href={link.url}
                            class="border px-2.5 py-1 text-[12px] font-medium transition-colors {link.active
                                ? 'border-[#00A09D] bg-[#00A09D] text-white'
                                : 'border-[#ced4da] bg-white text-[#4c4c4c] hover:bg-[#f0f2f5] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'}"
                        >
                            {@html link.label}
                        </Link>
                    {:else}
                        <span class="px-2 py-1 text-[12px] text-[#adb5bd]">
                            {@html link.label}
                        </span>
                    {/if}
                {/each}
            </div>
        </div>
    {/if}
</div>
