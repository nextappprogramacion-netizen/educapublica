<script module lang="ts">
    import studentsRoutes from '@/routes/students';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión de Alumnos',
                href: studentsRoutes.index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Download from '@lucide/svelte/icons/download';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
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

<div class="flex h-full flex-1 flex-col gap-6 overflow-x-hidden p-4 md:p-6">
    <!-- Header -->
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-neutral-900 dark:text-white md:text-2xl">
                Importación Masiva de Alumnos
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Carga listas completas desde Excel, valida duplicados y asigna aulas en lotes automáticos
            </p>
        </div>
    </div>

    <!-- Wizard Component -->
    <StudentImportWizard />

    <!-- Historical Import Batches -->
    {#if batches.length > 0}
        <div class="rounded-xl border border-neutral-200/80 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900 mt-2">
            <div class="flex items-center gap-2 mb-4">
                <History class="size-4 text-neutral-400" />
                <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Historial de Lotes de Importación</h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-neutral-600 dark:text-neutral-300">
                    <thead class="border-b border-neutral-200 bg-neutral-50 text-[10px] font-bold uppercase text-neutral-500 dark:border-neutral-800 dark:bg-neutral-800/50 dark:text-neutral-400">
                        <tr>
                            <th class="py-2.5 px-3">Lote #</th>
                            <th class="py-2.5 px-3">Archivo Original</th>
                            <th class="py-2.5 px-3">Total</th>
                            <th class="py-2.5 px-3">Importados</th>
                            <th class="py-2.5 px-3">Rechazados</th>
                            <th class="py-2.5 px-3">Estado</th>
                            <th class="py-2.5 px-3">Importado por</th>
                            <th class="py-2.5 px-3">Fecha</th>
                            <th class="py-2.5 px-3 text-right">Reporte</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        {#each batches as batch}
                            <tr>
                                <td class="py-2.5 px-3 font-mono font-medium text-neutral-900 dark:text-white">#{batch.id}</td>
                                <td class="py-2.5 px-3 font-medium text-neutral-800 dark:text-neutral-200">{batch.original_filename}</td>
                                <td class="py-2.5 px-3">{batch.total_rows}</td>
                                <td class="py-2.5 px-3 text-emerald-600 font-semibold">{batch.imported_rows}</td>
                                <td class="py-2.5 px-3 text-rose-600 font-semibold">{batch.rejected_rows}</td>
                                <td class="py-2.5 px-3">
                                    <span class="rounded px-2 py-0.5 text-[10px] font-semibold {batch.status === 'COMPLETED' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300'}">
                                        {batch.status}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-neutral-500">{batch.imported_by?.name || 'Sistema'}</td>
                                <td class="py-2.5 px-3 text-neutral-400">{String(batch.created_at).slice(0, 16).replace('T', ' ')}</td>
                                <td class="py-2.5 px-3 text-right">
                                    {#if batch.rejected_rows > 0}
                                        <a
                                            href="/students/import/{batch.id}/errors"
                                            class="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400"
                                            title="Descargar Excel de errores"
                                        >
                                            <Download class="size-3.5" />
                                            Errores
                                        </a>
                                    {:else}
                                        <span class="text-neutral-400 text-[11px]">Sin errores</span>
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
