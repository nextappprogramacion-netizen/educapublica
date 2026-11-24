<script module lang="ts">
    import qrRoutes from '@/routes/qr';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Identificación QR',
                href: qrRoutes.index(),
            },
            {
                title: 'Lotes',
                href: qrRoutes.batches.index(),
            },
            {
                title: 'Detalle de Lote',
                href: '#',
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import FileDown from '@lucide/svelte/icons/file-down';
    import Loader2 from '@lucide/svelte/icons/loader-2';
    import AppHead from '@/components/AppHead.svelte';
    import type { QrIssuanceBatch } from '@/types';

    let {
        batch,
    }: {
        batch: QrIssuanceBatch;
    } = $props();

    const isProcessing = $derived(batch.status === 'PROCESSING' || batch.status === 'PENDING');
</script>

<AppHead title="Lote: {batch.name}" />

<div class="space-y-6 p-4 sm:p-6 lg:p-8">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <Link
                href={qrRoutes.batches.index()}
                class="inline-flex size-10 items-center justify-center rounded-2xl border border-neutral-200 bg-white text-neutral-600 shadow-2xs hover:bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300"
            >
                <ArrowLeft class="size-5" />
            </Link>
            <div>
                <h1 class="text-2xl font-black tracking-tight text-neutral-900 dark:text-white">
                    {batch.name}
                </h1>
                <p class="text-sm text-neutral-500">
                    Creado el {new Date(batch.created_at).toLocaleString()} por {batch.creator?.name || 'Administrador'}
                </p>
            </div>
        </div>

        <Link
            href={qrRoutes.index()}
            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-2xs hover:bg-blue-700"
        >
            <span>Volver a Identificaciones</span>
        </Link>
    </div>

    <!-- Status Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
        <div class="rounded-2xl border border-neutral-200/80 bg-white p-5 dark:border-neutral-800 dark:bg-neutral-900">
            <span class="text-xs font-bold uppercase text-neutral-400">Estado</span>
            <div class="mt-2 flex items-center gap-2">
                {#if isProcessing}
                    <Loader2 class="size-4 animate-spin text-blue-600" />
                {:else}
                    <CheckCircle2 class="size-4 text-emerald-600" />
                {/if}
                <span class="text-lg font-black text-neutral-900 dark:text-white">{batch.status}</span>
            </div>
        </div>

        <div class="rounded-2xl border border-neutral-200/80 bg-white p-5 dark:border-neutral-800 dark:bg-neutral-900">
            <span class="text-xs font-bold uppercase text-neutral-400">Total Alumnos</span>
            <p class="mt-2 text-2xl font-black text-neutral-900 dark:text-white">{batch.total_students}</p>
        </div>

        <div class="rounded-2xl border border-neutral-200/80 bg-white p-5 dark:border-neutral-800 dark:bg-neutral-900">
            <span class="text-xs font-bold uppercase text-emerald-600">Carnets Emitidos</span>
            <p class="mt-2 text-2xl font-black text-emerald-600">{batch.successful_count}</p>
        </div>

        <div class="rounded-2xl border border-neutral-200/80 bg-white p-5 dark:border-neutral-800 dark:bg-neutral-900">
            <span class="text-xs font-bold uppercase text-rose-600">Fallidos / Omitidos</span>
            <p class="mt-2 text-2xl font-black text-rose-600">{batch.failed_count}</p>
        </div>
    </div>
</div>
