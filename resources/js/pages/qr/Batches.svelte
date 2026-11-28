<script module lang="ts">
    import qrRoutes from '@/routes/qr';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Identificación QR',
                href: qrRoutes.index(),
            },
            {
                title: 'Lotes de Emisión',
                href: qrRoutes.batches.index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Layers from '@lucide/svelte/icons/layers';
    import AppHead from '@/components/AppHead.svelte';
    import type { PaginatedData, QrIssuanceBatch } from '@/types';

    type SortColumn = 'name' | 'status' | 'total' | 'date';
    type SortDirection = 'ascending' | 'descending';

    let {
        batches,
    }: {
        batches: PaginatedData<QrIssuanceBatch>;
    } = $props();

    const textCollator = new Intl.Collator('es', {
        numeric: true,
        sensitivity: 'base',
    });

    let sortColumn = $state<SortColumn | null>(null);
    let sortDirection = $state<SortDirection>('ascending');
    let sortAnnouncement = $state('');

    function toggleSort(column: SortColumn, label: string) {
        if (sortColumn === column) {
            sortDirection =
                sortDirection === 'ascending' ? 'descending' : 'ascending';
        } else {
            sortColumn = column;
            sortDirection = 'ascending';
        }
        sortAnnouncement = `Ordenado por ${label}, ${sortDirection === 'ascending' ? 'ascendente' : 'descendente'}`;
    }

    const sortedBatches = $derived.by(() => {
        if (!sortColumn) return batches.data;
        const factor = sortDirection === 'ascending' ? 1 : -1;
        return [...batches.data].sort((a, b) => {
            if (sortColumn === 'total') {
                return factor * ((a.total_students ?? 0) - (b.total_students ?? 0));
            }
            if (sortColumn === 'status') {
                return factor * textCollator.compare(a.status ?? '', b.status ?? '');
            }
            if (sortColumn === 'date') {
                return (
                    factor *
                    (new Date(a.created_at).getTime() -
                        new Date(b.created_at).getTime())
                );
            }
            return factor * textCollator.compare(a.name ?? '', b.name ?? '');
        });
    });

    function getBatchDot(status: string): string {
        if (status === 'COMPLETED') return 'bg-[#00A09D]';
        if (status === 'PROCESSING' || status === 'PENDING') return 'bg-[#714B67]';
        return 'bg-rose-500';
    }
</script>

<AppHead title="Lotes de Emisión QR" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f8f9fa] dark:bg-neutral-950"
>
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div class="flex flex-wrap items-center justify-between gap-3 pb-2">
            <div>
                <h1
                    class="text-[17px] font-semibold tracking-tight text-[#212529] dark:text-white"
                >
                    Lotes de Emisión Masiva
                </h1>
                <p class="text-[12px] text-[#6c757d]">
                    Historial de procesos de generación de carnets por lotes
                </p>
            </div>

            <span class="text-[12px] font-medium text-[#6c757d]">
                {batches.from || 0}-{batches.to || 0} / {batches.total}
            </span>
        </div>

        <div class="flex items-center gap-2">
            <Link
                href={qrRoutes.bulk.create()}
                class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-3.5 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
            >
                <Layers class="size-3.5" />
                <span>Nueva Emisión</span>
            </Link>
        </div>
    </div>

    <p role="status" class="sr-only-status">{sortAnnouncement}</p>

    <!-- Scrollable Odoo List View -->
    <div
        class="min-h-0 flex-1 overflow-auto bg-white [scrollbar-width:none] [&::-webkit-scrollbar]:hidden dark:bg-neutral-900"
    >
        <div class="min-h-full bg-white dark:bg-neutral-900">
            <div
                class="overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
            >
                <table
                    class="w-full min-w-[740px] border-collapse text-left text-[13px]"
                >
                    <thead class="sticky top-0 z-10">
                        <tr
                            class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-200"
                        >
                            <th
                                scope="col"
                                aria-sort={sortColumn === 'name'
                                    ? sortDirection
                                    : undefined}
                                class="sortable-th"
                            >
                                <button
                                    type="button"
                                    onclick={() => toggleSort('name', 'Lote')}
                                    class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                                >
                                    <span>Lote</span>
                                    <span
                                        aria-hidden="true"
                                        class="sort-indicator"
                                    ></span>
                                </button>
                            </th>
                            <th
                                scope="col"
                                aria-sort={sortColumn === 'status'
                                    ? sortDirection
                                    : undefined}
                                class="sortable-th"
                            >
                                <button
                                    type="button"
                                    onclick={() =>
                                        toggleSort('status', 'Estado')}
                                    class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                                >
                                    <span>Estado</span>
                                    <span
                                        aria-hidden="true"
                                        class="sort-indicator"
                                    ></span>
                                </button>
                            </th>
                            <th
                                scope="col"
                                aria-sort={sortColumn === 'total'
                                    ? sortDirection
                                    : undefined}
                                class="sortable-th"
                            >
                                <button
                                    type="button"
                                    onclick={() =>
                                        toggleSort('total', 'Resumen')}
                                    class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                                >
                                    <span>Resumen</span>
                                    <span
                                        aria-hidden="true"
                                        class="sort-indicator"
                                    ></span>
                                </button>
                            </th>
                            <th scope="col" class="px-4 py-2.5 font-bold">
                                Operador
                            </th>
                            <th
                                scope="col"
                                aria-sort={sortColumn === 'date'
                                    ? sortDirection
                                    : undefined}
                                class="sortable-th"
                            >
                                <button
                                    type="button"
                                    onclick={() => toggleSort('date', 'Fecha')}
                                    class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                                >
                                    <span>Fecha</span>
                                    <span
                                        aria-hidden="true"
                                        class="sort-indicator"
                                    ></span>
                                </button>
                            </th>
                            <th
                                scope="col"
                                class="px-4 py-2.5 text-right font-bold"
                            >
                                Acciones
                            </th>
                        </tr>
                    </thead>
                    <tbody
                        class="divide-y divide-[#eceef0] dark:divide-neutral-800"
                    >
                        {#each sortedBatches as batch (batch.id)}
                            <tr
                                class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60 dark:even:bg-neutral-900/60 dark:hover:bg-neutral-800/50"
                            >
                                <th
                                    scope="row"
                                    class="px-4 py-2.5 font-normal text-[#212529] dark:text-white"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            aria-hidden="true"
                                            class="h-2 w-2 shrink-0 {getBatchDot(
                                                batch.status,
                                            )}"
                                        ></span>
                                        <Link
                                            href={qrRoutes.batches.show({
                                                batch: batch.id,
                                            })}
                                            class="font-semibold text-[#212529] hover:text-[#00A09D] dark:text-white dark:hover:text-teal-400"
                                        >
                                            {batch.name}
                                        </Link>
                                    </div>
                                </th>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center border px-2 py-0.5 text-[11px] font-semibold uppercase {batch.status ===
                                        'COMPLETED'
                                            ? 'border-[#00A09D]/40 bg-[#e6f6f5] text-[#007a78] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300'
                                            : batch.status === 'PROCESSING'
                                              ? 'border-[#714B67]/40 bg-purple-50 text-[#714B67] dark:border-purple-800 dark:bg-purple-950/60 dark:text-purple-300'
                                              : 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300'}"
                                    >
                                        {batch.status}
                                    </span>
                                </td>
                                <td
                                    class="px-4 py-2.5 whitespace-nowrap tabular-nums text-[#4c4c4c] dark:text-neutral-300"
                                >
                                    <strong>{batch.total_students}</strong>
                                    <span class="text-xs text-[#6c757d]">
                                        total
                                    </span>
                                    <span class="mx-1 text-[#adb5bd]">·</span>
                                    <strong class="text-[#00A09D]">
                                        {batch.successful_count}
                                    </strong>
                                    <span class="text-xs text-[#6c757d]">ok</span>
                                    {#if batch.failed_count > 0}
                                        <span class="mx-1 text-[#adb5bd]">
                                            ·
                                        </span>
                                        <strong class="text-rose-600">
                                            {batch.failed_count}
                                        </strong>
                                        <span class="text-xs text-[#6c757d]">
                                            err
                                        </span>
                                    {/if}
                                </td>
                                <td
                                    class="px-4 py-2.5 whitespace-nowrap text-xs text-[#6c757d]"
                                >
                                    {batch.creator?.name || 'Sistema'}
                                </td>
                                <td
                                    class="px-4 py-2.5 whitespace-nowrap tabular-nums text-xs text-[#4c4c4c] dark:text-neutral-300"
                                >
                                    {new Date(
                                        batch.created_at,
                                    ).toLocaleDateString('es-PE')}
                                </td>
                                <td
                                    class="px-4 py-2.5 text-right whitespace-nowrap"
                                >
                                    <Link
                                        href={qrRoutes.batches.show({
                                            batch: batch.id,
                                        })}
                                        class="border border-[#ced4da] bg-white px-2 py-0.5 text-[11px] font-medium text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                    >
                                        Ver lote
                                    </Link>
                                </td>
                            </tr>
                        {:else}
                            <tr>
                                <td
                                    colspan="6"
                                    class="px-4 py-12 text-center text-xs text-[#6c757d]"
                                >
                                    No se han registrado emisiones masivas aún.
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Anchored Odoo Pagination Footer -->
    {#if batches.links && batches.links.length > 3}
        <div
            class="flex shrink-0 items-center justify-between border-t border-[#dee2e6] bg-[#f8f9fa] px-4 py-2 dark:border-neutral-800 dark:bg-neutral-950"
        >
            <span class="text-[12px] text-[#6c757d]">
                Mostrando {batches.from || 0} a {batches.to || 0} de {batches.total} lotes
            </span>
            <div class="flex items-center gap-1">
                {#each batches.links as link}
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

<style>
    .sr-only-status {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip-path: inset(50%);
        white-space: nowrap;
    }

    .sortable-th {
        padding: 0;
    }

    .sort-indicator::before {
        content: '↕';
        font-size: 0.7rem;
        opacity: 0.4;
    }

    th[aria-sort='ascending'] .sort-indicator::before {
        content: '↑';
        opacity: 1;
        color: #00a09d;
    }

    th[aria-sort='descending'] .sort-indicator::before {
        content: '↓';
        opacity: 1;
        color: #00a09d;
    }
</style>
