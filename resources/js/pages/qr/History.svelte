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
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import History from '@lucide/svelte/icons/history';
    import Search from '@lucide/svelte/icons/search';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import QrHistoryTable from '@/components/qr/QrHistoryTable.svelte';
    import type { PaginatedData, StudentQrCode } from '@/types';

    let {
        records,
        filters = {},
    }: {
        records: PaginatedData<StudentQrCode>;
        filters: Record<string, any>;
    } = $props();

    let search = $state(filters.search || '');
    let status = $state(filters.status || '');
    let from_date = $state(filters.from_date || '');
    let to_date = $state(filters.to_date || '');

    function applyFilters() {
        router.get(
            qrRoutes.history(),
            {
                search: search || undefined,
                status: status || undefined,
                from_date: from_date || undefined,
                to_date: to_date || undefined,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    }

    function clearFilters() {
        search = '';
        status = '';
        from_date = '';
        to_date = '';
        router.get(qrRoutes.history(), {}, { preserveScroll: true });
    }
</script>

<AppHead title="Historial Global de Identificaciones QR" />

<div class="space-y-6 p-4 sm:p-6 lg:p-8">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <Link
                href={qrRoutes.index()}
                class="inline-flex size-10 items-center justify-center rounded-2xl border border-neutral-200 bg-white text-neutral-600 shadow-2xs hover:bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300"
            >
                <ArrowLeft class="size-5" />
            </Link>
            <div>
                <h1 class="text-2xl font-black tracking-tight text-neutral-900 dark:text-white">
                    Historial Global de Identificaciones QR
                </h1>
                <p class="text-sm text-neutral-500">
                    Registro de auditoría de todas las emisiones, revocaciones y regeneraciones de códigos QR.
                </p>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="grid grid-cols-1 gap-3 rounded-2xl border border-neutral-200/80 bg-white p-4 shadow-xs sm:grid-cols-5 dark:border-neutral-800 dark:bg-neutral-900">
        <div class="relative sm:col-span-2">
            <Search class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-neutral-400" />
            <input
                type="text"
                bind:value={search}
                onkeydown={(e) => e.key === 'Enter' && applyFilters()}
                placeholder="Buscar alumno o código..."
                class="h-10 w-full rounded-xl border border-neutral-200 bg-neutral-50/50 pl-9 pr-3 text-sm dark:border-neutral-800 dark:bg-neutral-950"
            />
        </div>

        <div>
            <select
                bind:value={status}
                onchange={applyFilters}
                class="h-10 w-full rounded-xl border border-neutral-200 bg-neutral-50/50 px-3 text-sm dark:border-neutral-800 dark:bg-neutral-950"
            >
                <option value="">Todos los estados</option>
                <option value="ACTIVE">Activo</option>
                <option value="REVOKED">Revocado</option>
                <option value="EXPIRED">Expirado</option>
            </select>
        </div>

        <div>
            <input
                type="date"
                bind:value={from_date}
                onchange={applyFilters}
                class="h-10 w-full rounded-xl border border-neutral-200 bg-neutral-50/50 px-3 text-sm dark:border-neutral-800 dark:bg-neutral-950"
            />
        </div>

        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick={applyFilters}
                class="h-10 flex-1 rounded-xl bg-blue-600 px-4 text-xs font-bold text-white hover:bg-blue-700"
            >
                Filtrar
            </button>
            <button
                type="button"
                onclick={clearFilters}
                class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-neutral-200 text-neutral-500 hover:bg-neutral-100 dark:border-neutral-800"
            >
                <X class="size-4" />
            </button>
        </div>
    </div>

    <!-- Table -->
    <QrHistoryTable records={records.data} />

    <!-- Pagination -->
    {#if records.links && records.links.length > 3}
        <div class="flex items-center justify-between rounded-2xl border border-neutral-200/80 bg-white px-4 py-3 dark:border-neutral-800 dark:bg-neutral-900">
            <span class="text-xs text-neutral-500">
                Mostrando {records.from || 0} a {records.to || 0} de {records.total} registros
            </span>
            <div class="flex gap-1">
                {#each records.links as link}
                    {#if link.url}
                        <Link
                            href={link.url}
                            class="rounded-lg px-3 py-1 text-xs font-semibold {link.active
                                ? 'bg-blue-600 text-white'
                                : 'border border-neutral-200 hover:bg-neutral-50 text-neutral-700 dark:border-neutral-800 dark:text-neutral-300'}"
                        >
                            {@html link.label}
                        </Link>
                    {:else}
                        <span class="px-2 py-1 text-xs text-neutral-400">{@html link.label}</span>
                    {/if}
                {/each}
            </div>
        </div>
    {/if}
</div>
