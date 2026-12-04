<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión de Alumnos',
                href: institutionalRoutes.students.index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Download from '@lucide/svelte/icons/download';
    import History from '@lucide/svelte/icons/history';
    import AppHead from '@/components/AppHead.svelte';
    import StudentImportWizard from '@/components/students/StudentImportWizard.svelte';
    import type { StudentImportBatch } from '@/types';

    let {
        batches = [],
    }: {
        batches?: StudentImportBatch[];
    } = $props();
</script>

<AppHead title="Importar Alumnos desde Excel" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f0f2f5] dark:bg-neutral-950"
>
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div
            class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex items-center gap-2 text-[15px]">
                <Link
                    href={institutionalRoutes.students.index()}
                    class="text-[#00A09D] hover:underline"
                >
                    Alumnos
                </Link>
                <span class="text-[#adb5bd]">/</span>
                <h1 class="font-medium text-[#4c4c4c] dark:text-white">
                    Importación Masiva
                </h1>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href={institutionalRoutes.students.import.template.url()}
                    class="inline-flex items-center gap-1.5 border border-[#00A09D] bg-white px-3 py-1 text-xs font-semibold uppercase text-[#00A09D] hover:bg-[#e6f6f5] dark:bg-neutral-800 dark:text-teal-400"
                >
                    <Download class="h-3.5 w-3.5" />
                    <span>Plantilla Excel</span>
                </a>
                <Link
                    href={institutionalRoutes.students.index()}
                    class="border border-[#ced4da] bg-white px-3 py-1 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    Volver al listado
                </Link>
            </div>
        </div>
    </div>

    <!-- Scrollable Odoo Workspace -->
    <div class="min-h-0 flex-1 overflow-y-auto">
        <div class="mx-auto my-5 w-full max-w-6xl space-y-5 px-3 md:px-6">
            <!-- Wizard Component -->
            <StudentImportWizard />

            <!-- Historical Import Batches -->
            {#if batches.length > 0}
                <div
                    class="border border-[#dee2e6] bg-white shadow-[0_1px_4px_rgba(0,0,0,0.06)] dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div
                        class="flex items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-800/80"
                    >
                        <div class="flex items-center gap-2">
                            <History class="h-4 w-4 text-[#714B67]" />
                            <h3
                                class="text-xs font-bold uppercase tracking-wide text-[#4c4c4c] dark:text-neutral-200"
                            >
                                Historial de Lotes de Importación
                            </h3>
                        </div>
                        <span class="text-[11px] tabular-nums text-[#6c757d]">
                            {batches.length} lotes
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table
                            class="w-full min-w-[720px] border-collapse text-left text-xs"
                        >
                            <thead>
                                <tr
                                    class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[11px] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-800/50 dark:text-neutral-300"
                                >
                                    <th class="px-3 py-2">Lote</th>
                                    <th class="px-3 py-2">Archivo Original</th>
                                    <th class="px-3 py-2">Total</th>
                                    <th class="px-3 py-2">Importados</th>
                                    <th class="px-3 py-2">Rechazados</th>
                                    <th class="px-3 py-2">Estado</th>
                                    <th class="px-3 py-2">Importado por</th>
                                    <th class="px-3 py-2">Fecha</th>
                                    <th class="px-3 py-2 text-right">
                                        Reporte
                                    </th>
                                </tr>
                            </thead>
                            <tbody
                                class="divide-y divide-[#eceef0] dark:divide-neutral-800"
                            >
                                {#each batches as batch (batch.id)}
                                    <tr
                                        class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60 dark:even:bg-neutral-900/60"
                                    >
                                        <td
                                            class="px-3 py-2 font-mono font-semibold text-[#714B67] dark:text-purple-300"
                                        >
                                            #{batch.id}
                                        </td>
                                        <td
                                            class="px-3 py-2 font-medium text-[#212529] dark:text-neutral-200"
                                        >
                                            {batch.original_filename}
                                        </td>
                                        <td class="px-3 py-2 tabular-nums">
                                            {batch.total_rows}
                                        </td>
                                        <td
                                            class="px-3 py-2 font-semibold tabular-nums text-[#007a78]"
                                        >
                                            {batch.imported_rows}
                                        </td>
                                        <td
                                            class="px-3 py-2 font-semibold tabular-nums text-rose-600"
                                        >
                                            {batch.rejected_rows}
                                        </td>
                                        <td class="px-3 py-2">
                                            <span
                                                class="px-2 py-0.5 text-[10px] font-semibold uppercase {batch.status ===
                                                'COMPLETED'
                                                    ? 'bg-[#e6f6f5] text-[#007a78]'
                                                    : 'bg-[#e9ecef] text-[#6c757d]'}"
                                            >
                                                {batch.status}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 text-[#6c757d]">
                                            {batch.imported_by?.name ||
                                                'Sistema'}
                                        </td>
                                        <td
                                            class="px-3 py-2 font-mono text-[11px] text-[#6c757d]"
                                        >
                                            {String(batch.created_at)
                                                .slice(0, 16)
                                                .replace('T', ' ')}
                                        </td>
                                        <td class="px-3 py-2 text-right">
                                            {#if batch.rejected_rows > 0}
                                                <a
                                                    href={institutionalRoutes.students.import.errors.url({ batch: batch.id })}
                                                    class="inline-flex items-center gap-1 font-semibold text-rose-600 hover:underline"
                                                    title="Descargar Excel de errores"
                                                >
                                                    <Download
                                                        class="h-3.5 w-3.5"
                                                    />
                                                    Errores
                                                </a>
                                            {:else}
                                                <span class="text-[#8f8f8f]">
                                                    Sin errores
                                                </span>
                                            {/if}
                                        </td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </div>
                </div>
            {/if}
        </div>
    </div>
</div>
