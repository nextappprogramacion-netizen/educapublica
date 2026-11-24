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
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Clock from '@lucide/svelte/icons/clock';
    import Layers from '@lucide/svelte/icons/layers';
    import AppHead from '@/components/AppHead.svelte';
    import type { PaginatedData, QrIssuanceBatch } from '@/types';

    let {
        batches,
    }: {
        batches: PaginatedData<QrIssuanceBatch>;
    } = $props();
</script>

<AppHead title="Lotes de Emisión QR" />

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
                    Lotes de Emisión Masiva
                </h1>
                <p class="text-sm text-neutral-500">
                    Historial de procesos de generación de carnets por lotes.
                </p>
            </div>
        </div>

        <Link
            href={qrRoutes.bulk.create()}
            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-2xs hover:bg-blue-700"
        >
            <Layers class="size-4" />
            <span>Nueva Emisión</span>
        </Link>
    </div>

    <div class="overflow-x-auto rounded-3xl border border-neutral-200/80 bg-white shadow-2xs dark:border-neutral-800 dark:bg-neutral-900">
        <table class="w-full text-left text-sm text-neutral-600 dark:text-neutral-300">
            <thead class="border-b border-neutral-200/80 bg-neutral-50/50 text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:border-neutral-800 dark:bg-neutral-950/50 dark:text-neutral-400">
                <tr>
                    <th class="px-5 py-3.5">Lote</th>
                    <th class="px-5 py-3.5">Estado</th>
                    <th class="px-5 py-3.5">Total</th>
                    <th class="px-5 py-3.5">Exitosos</th>
                    <th class="px-5 py-3.5">Fallidos</th>
                    <th class="px-5 py-3.5">Operador</th>
                    <th class="px-5 py-3.5">Fecha</th>
                    <th class="px-5 py-3.5 text-right">Detalle</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200/70 dark:divide-neutral-800">
                {#if batches.data.length === 0}
                    <tr>
                        <td colspan="8" class="px-5 py-10 text-center text-sm text-neutral-400">
                            No se han registrado emisiones masivas aún.
                        </td>
                    </tr>
                {:else}
                    {#each batches.data as batch (batch.id)}
                        <tr class="hover:bg-neutral-50/50 transition-colors dark:hover:bg-neutral-800/50">
                            <td class="px-5 py-3.5 font-bold text-neutral-900 dark:text-white">
                                {batch.name}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {batch.status === 'COMPLETED'
                                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400'
                                    : batch.status === 'PROCESSING'
                                      ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-400'
                                      : 'bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-400'}">
                                    {batch.status}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-bold">{batch.total_students}</td>
                            <td class="px-5 py-3.5 text-emerald-600 font-bold">{batch.successful_count}</td>
                            <td class="px-5 py-3.5 text-rose-600 font-bold">{batch.failed_count}</td>
                            <td class="px-5 py-3.5 text-xs text-neutral-500">{batch.creator?.name || 'Sistema'}</td>
                            <td class="px-5 py-3.5 text-xs text-neutral-500">
                                {new Date(batch.created_at).toLocaleDateString()}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <Link
                                    href={qrRoutes.batches.show({ batch: batch.id })}
                                    class="text-xs font-bold text-blue-600 hover:text-blue-700"
                                >
                                    Ver Lote
                                </Link>
                            </td>
                        </tr>
                    {/each}
                {/if}
            </tbody>
        </table>
    </div>
</div>
