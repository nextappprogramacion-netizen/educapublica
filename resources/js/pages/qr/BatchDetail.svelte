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
    import Loader2 from '@lucide/svelte/icons/loader-2';
    import AppHead from '@/components/AppHead.svelte';
    import type { QrIssuanceBatch } from '@/types';

    let {
        batch,
    }: {
        batch: QrIssuanceBatch;
    } = $props();

    const isProcessing = $derived(
        batch.status === 'PROCESSING' || batch.status === 'PENDING',
    );
</script>

<AppHead title="Lote: {batch.name}" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f0f2f5] dark:bg-neutral-950"
>
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div class="flex items-center gap-1.5 pb-2 text-[15px]">
            <Link
                href={qrRoutes.batches.index()}
                class="font-medium text-[#00A09D] hover:text-[#008784] hover:underline dark:text-teal-400"
            >
                Lotes de Emisión
            </Link>
            <span class="text-[#adb5bd]">/</span>
            <span class="truncate font-semibold text-[#212529] dark:text-white">
                {batch.name}
            </span>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-1.5">
                <Link
                    href={qrRoutes.index()}
                    class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-3.5 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
                >
                    <span>Volver a Identificaciones</span>
                </Link>
                <Link
                    href={qrRoutes.batches.index()}
                    class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    <ArrowLeft class="size-3.5" />
                    <span>Lotes</span>
                </Link>
            </div>

            <!-- Odoo Statusbar -->
            <div
                class="flex items-center border border-[#dee2e6] bg-[#f8f9fa] text-[11px] font-semibold uppercase tracking-wider dark:border-neutral-700 dark:bg-neutral-950"
            >
                <span
                    class="px-3 py-1.5 {isProcessing
                        ? 'bg-[#714B67] text-white'
                        : 'text-[#6c757d]'}"
                >
                    En Proceso
                </span>
                <span
                    class="border-l border-[#dee2e6] px-3 py-1.5 dark:border-neutral-700 {batch.status ===
                    'COMPLETED'
                        ? 'bg-[#00A09D] text-white'
                        : 'text-[#6c757d]'}"
                >
                    Completado
                </span>
                <span
                    class="border-l border-[#dee2e6] px-3 py-1.5 dark:border-neutral-700 {batch.status ===
                    'FAILED'
                        ? 'bg-rose-600 text-white'
                        : 'text-[#6c757d]'}"
                >
                    Fallido
                </span>
            </div>
        </div>
    </div>

    <!-- Scrollable Odoo Form Sheet -->
    <div class="min-h-0 flex-1 overflow-y-auto p-4 md:p-6">
        <div
            class="mx-auto max-w-4xl border border-[#ced4da] bg-white p-6 shadow-xs dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div class="border-b border-[#eceef0] pb-4 dark:border-neutral-800">
                <h1 class="text-2xl font-bold text-[#212529] dark:text-white">
                    {batch.name}
                </h1>
                <p class="mt-1 text-[13px] text-[#6c757d]">
                    Creado el {new Date(batch.created_at).toLocaleString('es-PE')} por
                    <strong class="font-semibold text-[#4c4c4c] dark:text-neutral-300">
                        {batch.creator?.name || 'Administrador'}
                    </strong>
                </p>
            </div>

            <!-- KPI Strip -->
            <div
                class="mt-6 grid grid-cols-1 divide-y divide-[#dee2e6] border border-[#dee2e6] bg-[#f8f9fa] sm:grid-cols-4 sm:divide-x sm:divide-y-0 dark:divide-neutral-800 dark:border-neutral-800 dark:bg-neutral-950"
            >
                <div class="p-4">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#6c757d]">
                        Estado
                    </span>
                    <div class="mt-1.5 flex items-center gap-2">
                        {#if isProcessing}
                            <Loader2 class="size-4 animate-spin text-[#714B67]" />
                        {:else}
                            <CheckCircle2 class="size-4 text-[#00A09D]" />
                        {/if}
                        <span class="text-[15px] font-bold text-[#212529] dark:text-white">
                            {batch.status}
                        </span>
                    </div>
                </div>

                <div class="p-4">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#6c757d]">
                        Total Alumnos
                    </span>
                    <p class="mt-1.5 text-2xl font-bold text-[#212529] dark:text-white">
                        {batch.total_students}
                    </p>
                </div>

                <div class="p-4">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#007a78]">
                        Carnets Emitidos
                    </span>
                    <p class="mt-1.5 text-2xl font-bold text-[#00A09D]">
                        {batch.successful_count}
                    </p>
                </div>

                <div class="p-4">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-rose-700">
                        Fallidos / Omitidos
                    </span>
                    <p class="mt-1.5 text-2xl font-bold text-rose-600">
                        {batch.failed_count}
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
