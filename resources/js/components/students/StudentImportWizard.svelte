<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import ArrowRight from '@lucide/svelte/icons/arrow-right';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Download from '@lucide/svelte/icons/download';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import RotateCcw from '@lucide/svelte/icons/rotate-ccw';
    import Upload from '@lucide/svelte/icons/upload';
    import XCircle from '@lucide/svelte/icons/x-circle';
    import studentsRoutes from '@/routes/students';

    let fileInput = $state<HTMLInputElement | null>(null);
    let selectedFile = $state<File | null>(null);
    let isUploading = $state(false);
    let isConfirming = $state(false);
    let uploadError = $state<string | null>(null);

    // Wizard steps: 1: upload & template, 2: preview & error review, 3: result summary
    let currentStep = $state<1 | 2 | 3>(1);

    interface PreviewData {
        temp_path: string;
        original_filename: string;
        total_rows: number;
        valid_rows_count: number;
        error_rows_count: number;
        preview_rows: Array<Record<string, any>>;
        errors: Array<{
            row: number;
            errors: string[];
            row_data: Record<string, any>;
        }>;
    }

    let previewData = $state<PreviewData | null>(null);

    interface ResultData {
        total_rows: number;
        imported_rows: number;
        rejected_rows: number;
        batch_id: number;
    }

    let resultData = $state<ResultData | null>(null);

    function handleFileSelected(e: Event) {
        const input = e.target as HTMLInputElement;
        const file = input.files?.[0];
        uploadError = null;

        if (!file) return;

        if (!file.name.match(/\.(xlsx|xls|csv)$/i)) {
            uploadError = 'El archivo debe ser un Excel (.xlsx, .xls) o CSV válido.';
            return;
        }

        selectedFile = file;
    }

    async function uploadAndPreview() {
        if (!selectedFile) return;

        isUploading = true;
        uploadError = null;

        const formData = new FormData();
        formData.append('file', selectedFile);

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const response = await fetch('/students/import/preview', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: formData,
            });

            if (!response.ok) {
                const data = await response.json();
                uploadError = data.message || 'Error al procesar el archivo.';
                isUploading = false;
                return;
            }

            previewData = await response.json();
            currentStep = 2;
        } catch (err: any) {
            uploadError = err.message || 'Error de conexión con el servidor.';
        } finally {
            isUploading = false;
        }
    }

    async function confirmImport() {
        if (!previewData) return;

        isConfirming = true;
        uploadError = null;

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const response = await fetch('/students/import/confirm', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    temp_path: previewData.temp_path,
                    original_filename: previewData.original_filename,
                }),
            });

            if (!response.ok) {
                const data = await response.json();
                uploadError = data.message || 'Error al confirmar la importación.';
                isConfirming = false;
                return;
            }

            const data = await response.json();
            resultData = {
                total_rows: data.batch.total_rows,
                imported_rows: data.batch.imported_rows,
                rejected_rows: data.batch.rejected_rows,
                batch_id: data.batch.id,
            };
            currentStep = 3;
        } catch (err: any) {
            uploadError = err.message || 'Error durante el procesamiento.';
        } finally {
            isConfirming = false;
        }
    }

    function resetWizard() {
        selectedFile = null;
        previewData = null;
        resultData = null;
        uploadError = null;
        currentStep = 1;
        if (fileInput) fileInput.value = '';
    }
</script>

<div class="space-y-6">
    <!-- Stepper indicator -->
    <div class="flex items-center justify-between max-w-xl mx-auto px-4 py-2">
        <div class="flex items-center gap-2">
            <span class="flex size-7 items-center justify-center rounded-full text-xs font-bold {currentStep >= 1 ? 'bg-blue-600 text-white' : 'bg-neutral-200 text-neutral-600 dark:bg-neutral-800'}">
                1
            </span>
            <span class="text-xs font-semibold {currentStep >= 1 ? 'text-neutral-900 dark:text-white' : 'text-neutral-400'}">
                Carga de Archivo
            </span>
        </div>
        <div class="h-0.5 w-12 {currentStep >= 2 ? 'bg-blue-600' : 'bg-neutral-200 dark:bg-neutral-800'}"></div>
        <div class="flex items-center gap-2">
            <span class="flex size-7 items-center justify-center rounded-full text-xs font-bold {currentStep >= 2 ? 'bg-blue-600 text-white' : 'bg-neutral-200 text-neutral-600 dark:bg-neutral-800'}">
                2
            </span>
            <span class="text-xs font-semibold {currentStep >= 2 ? 'text-neutral-900 dark:text-white' : 'text-neutral-400'}">
                Validación & Errores
            </span>
        </div>
        <div class="h-0.5 w-12 {currentStep >= 3 ? 'bg-blue-600' : 'bg-neutral-200 dark:bg-neutral-800'}"></div>
        <div class="flex items-center gap-2">
            <span class="flex size-7 items-center justify-center rounded-full text-xs font-bold {currentStep >= 3 ? 'bg-emerald-600 text-white' : 'bg-neutral-200 text-neutral-600 dark:bg-neutral-800'}">
                3
            </span>
            <span class="text-xs font-semibold {currentStep >= 3 ? 'text-neutral-900 dark:text-white' : 'text-neutral-400'}">
                Resultado
            </span>
        </div>
    </div>

    <!-- STEP 1: Upload & Template -->
    {#if currentStep === 1}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Left: Template Download Instructions -->
            <div class="rounded-xl border border-neutral-200/80 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900 md:col-span-1">
                <div class="flex items-center gap-2 mb-3">
                    <span class="rounded-lg bg-emerald-50 p-2 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400">
                        <FileSpreadsheet class="size-5" />
                    </span>
                    <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Plantilla Oficial</h3>
                </div>
                <p class="text-xs text-neutral-500 mb-4 leading-relaxed">
                    Descarga la plantilla con las columnas estandarizadas y ejemplos reales de registros para completar tu lista de alumnos.
                </p>

                <a
                    href="/students/import/template"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700 transition-colors"
                >
                    <Download class="size-4" />
                    Descargar Plantilla Excel
                </a>

                <div class="mt-6 border-t border-neutral-100 pt-4 text-xs text-neutral-500 dark:border-neutral-800">
                    <p class="font-semibold text-neutral-700 dark:text-neutral-300 mb-2">Columnas requeridas:</p>
                    <ul class="space-y-1 text-[11px] list-disc list-inside text-neutral-500">
                        <li><span class="font-mono text-neutral-700 dark:text-neutral-300">nombres</span> y <span class="font-mono text-neutral-700 dark:text-neutral-300">apellidos</span> (obligatorios)</li>
                        <li><span class="font-mono text-neutral-700 dark:text-neutral-300">codigo</span> (se autogenera si se omite)</li>
                        <li><span class="font-mono text-neutral-700 dark:text-neutral-300">numero_documento</span> (DNI único)</li>
                        <li><span class="font-mono text-neutral-700 dark:text-neutral-300">nivel</span>, <span class="font-mono text-neutral-700 dark:text-neutral-300">grado</span>, <span class="font-mono text-neutral-700 dark:text-neutral-300">seccion</span></li>
                        <li><span class="font-mono text-neutral-700 dark:text-neutral-300">anio_escolar</span></li>
                    </ul>
                </div>
            </div>

            <!-- Right: Upload Dropzone -->
            <div class="rounded-xl border border-neutral-200/80 bg-white p-5 shadow-xs dark:border-neutral-800 dark:bg-neutral-900 md:col-span-2 flex flex-col justify-between">
                <div>
                    <h3 class="text-sm font-bold text-neutral-900 dark:text-white mb-1">Subir Archivo Excel o CSV</h3>
                    <p class="text-xs text-neutral-500 mb-4">Selecciona el archivo completado para validar su contenido antes de importar.</p>

                    <div
                        class="relative flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-neutral-300 bg-neutral-50/60 p-8 text-center transition-colors hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-950/50 dark:hover:bg-neutral-900 cursor-pointer"
                        onclick={() => fileInput?.click()}
                        role="button"
                        tabindex="0"
                        onkeydown={(e) => e.key === 'Enter' && fileInput?.click()}
                    >
                        <input
                            bind:this={fileInput}
                            type="file"
                            accept=".xlsx,.xls,.csv"
                            class="hidden"
                            onchange={handleFileSelected}
                        />

                        <div class="rounded-full bg-blue-50 p-3 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400 mb-3">
                            <Upload class="size-6" />
                        </div>

                        {#if selectedFile}
                            <p class="text-xs font-semibold text-neutral-900 dark:text-white">
                                {selectedFile.name}
                            </p>
                            <p class="text-[11px] text-neutral-500 mt-1">
                                {(selectedFile.size / 1024).toFixed(1)} KB
                            </p>
                            <p class="text-xs font-medium text-blue-600 mt-2">Haz clic para cambiar el archivo</p>
                        {:else}
                            <p class="text-xs font-semibold text-neutral-900 dark:text-white">
                                Arrastra tu archivo o haz clic para seleccionarlo
                            </p>
                            <p class="text-[11px] text-neutral-400 mt-1">
                                Formatos soportados: .xlsx, .xls, .csv (máximo 10 MB)
                            </p>
                        {/if}
                    </div>

                    {#if uploadError}
                        <div class="mt-4 flex items-center gap-2 rounded-lg bg-rose-50 p-3 text-xs text-rose-700 dark:bg-rose-950/50 dark:text-rose-400">
                            <AlertCircle class="size-4 shrink-0" />
                            <span>{uploadError}</span>
                        </div>
                    {/if}
                </div>

                <div class="mt-6 flex justify-end">
                    <button
                        type="button"
                        disabled={!selectedFile || isUploading}
                        onclick={uploadAndPreview}
                        class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-blue-700 disabled:opacity-50 cursor-pointer transition-colors"
                    >
                        {#if isUploading}
                            Analizando archivo...
                        {:else}
                            Continuar a Validación
                            <ArrowRight class="size-3.5" />
                        {/if}
                    </button>
                </div>
            </div>
        </div>
    {/if}

    <!-- STEP 2: Preview & Error Review -->
    {#if currentStep === 2 && previewData}
        <div class="space-y-5">
            <!-- Stats overview cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
                    <p class="text-xs text-neutral-500">Total de Filas Leídas</p>
                    <p class="text-2xl font-bold text-neutral-900 dark:text-white mt-1">{previewData.total_rows}</p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 dark:border-emerald-900/50 dark:bg-emerald-950/20">
                    <p class="text-xs text-emerald-700 dark:text-emerald-400 font-medium">Registros Válidos Listos</p>
                    <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-400 mt-1">{previewData.valid_rows_count}</p>
                </div>
                <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-4 dark:border-rose-900/50 dark:bg-rose-950/20">
                    <p class="text-xs text-rose-700 dark:text-rose-400 font-medium">Filas con Errores</p>
                    <p class="text-2xl font-bold text-rose-700 dark:text-rose-400 mt-1">{previewData.error_rows_count}</p>
                </div>
            </div>

            <!-- Errors table if any -->
            {#if previewData.error_rows_count > 0}
                <div class="rounded-xl border border-rose-200 bg-white p-4 dark:border-rose-900/50 dark:bg-neutral-900">
                    <div class="flex items-center gap-2 text-rose-600 mb-3">
                        <AlertCircle class="size-4" />
                        <h4 class="text-xs font-bold uppercase tracking-wider">Filas que serán omitidas por inconsistencias</h4>
                    </div>
                    <div class="max-h-56 overflow-y-auto divide-y divide-neutral-100 text-xs dark:divide-neutral-800">
                        {#each previewData.errors as err}
                            <div class="py-2 flex items-start gap-3">
                                <span class="rounded bg-rose-100 px-1.5 py-0.5 font-mono text-[11px] font-bold text-rose-800 dark:bg-rose-900/60 dark:text-rose-200">
                                    Fila {err.row}
                                </span>
                                <div class="flex-1">
                                    <p class="font-medium text-neutral-800 dark:text-neutral-200">
                                        {err.row_data.apellidos || ''} {err.row_data.nombres || ''}
                                        {#if err.row_data.numero_documento}
                                            <span class="text-neutral-400 font-normal">({err.row_data.numero_documento})</span>
                                        {/if}
                                    </p>
                                    <ul class="text-[11px] text-rose-600 dark:text-rose-400 list-disc list-inside mt-0.5">
                                        {#each err.errors as msg}
                                            <li>{msg}</li>
                                        {/each}
                                    </ul>
                                </div>
                            </div>
                        {/each}
                    </div>
                </div>
            {/if}

            <!-- Preview table (first 15 rows) -->
            <div class="rounded-xl border border-neutral-200 bg-white overflow-hidden dark:border-neutral-800 dark:bg-neutral-900">
                <div class="bg-neutral-50 px-4 py-3 border-b border-neutral-200 dark:bg-neutral-800/60 dark:border-neutral-800">
                    <h4 class="text-xs font-bold text-neutral-700 dark:text-neutral-200">Previsualización de registros (primeras 15 filas)</h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-neutral-600 dark:text-neutral-300">
                        <thead class="border-b border-neutral-200 bg-neutral-50/50 text-[10px] uppercase font-bold text-neutral-500 dark:border-neutral-800 dark:bg-neutral-900">
                            <tr>
                                <th class="py-2.5 px-3">Fila</th>
                                <th class="py-2.5 px-3">Código</th>
                                <th class="py-2.5 px-3">Apellidos y Nombres</th>
                                <th class="py-2.5 px-3">Documento</th>
                                <th class="py-2.5 px-3">Nivel</th>
                                <th class="py-2.5 px-3">Grado & Sec.</th>
                                <th class="py-2.5 px-3">Año</th>
                                <th class="py-2.5 px-3">Estado Fila</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200/60 dark:divide-neutral-800/50">
                            {#each previewData.preview_rows as row}
                                <tr class={row.errors.length > 0 ? 'bg-rose-50/30 dark:bg-rose-950/20' : ''}>
                                    <td class="py-2 px-3 font-mono text-[11px]">{row.row}</td>
                                    <td class="py-2 px-3 font-mono font-medium text-neutral-800 dark:text-neutral-200">{row.codigo || '(Auto)'}</td>
                                    <td class="py-2 px-3">{row.apellidos}, {row.nombres}</td>
                                    <td class="py-2 px-3">{row.numero_documento || '-'}</td>
                                    <td class="py-2 px-3">{row.nivel || '-'}</td>
                                    <td class="py-2 px-3">{row.grado || '-'} {row.seccion ? `Sec. ${row.seccion}` : ''}</td>
                                    <td class="py-2 px-3">{row.anio_escolar || '(Activo)'}</td>
                                    <td class="py-2 px-3">
                                        {#if row.errors.length > 0}
                                            <span class="inline-flex items-center gap-1 text-[11px] text-rose-600 font-semibold">
                                                <XCircle class="size-3" /> Error
                                            </span>
                                        {:else}
                                            <span class="inline-flex items-center gap-1 text-[11px] text-emerald-600 font-semibold">
                                                <CheckCircle2 class="size-3" /> Válido
                                            </span>
                                        {/if}
                                    </td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Action buttons -->
            <div class="flex items-center justify-between pt-2">
                <button
                    type="button"
                    onclick={resetWizard}
                    class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-4 py-2 text-xs font-semibold text-neutral-700 shadow-xs hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200"
                >
                    <RotateCcw class="size-3.5" />
                    Cancelar y Cambiar Archivo
                </button>

                <button
                    type="button"
                    disabled={isConfirming || previewData.valid_rows_count === 0}
                    onclick={confirmImport}
                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700 disabled:opacity-50 cursor-pointer transition-colors"
                >
                    <CheckCircle2 class="size-4" />
                    {isConfirming ? 'Procesando registros en base de datos...' : `Confirmar e Importar ${previewData.valid_rows_count} Alumnos`}
                </button>
            </div>
        </div>
    {/if}

    <!-- STEP 3: Result Summary -->
    {#if currentStep === 3 && resultData}
        <div class="rounded-xl border border-neutral-200 bg-white p-8 text-center shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
            <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400 mb-4">
                <CheckCircle2 class="size-8" />
            </div>

            <h3 class="text-lg font-bold text-neutral-900 dark:text-white">¡Importación Masiva Completada!</h3>
            <p class="text-xs text-neutral-500 mt-1 max-w-md mx-auto">
                Los registros válidos han sido creados de manera segura y están listos para el control de asistencia.
            </p>

            <div class="my-6 grid grid-cols-3 gap-4 max-w-lg mx-auto">
                <div class="rounded-lg bg-neutral-50 p-3 dark:bg-neutral-800">
                    <p class="text-xs text-neutral-400">Total Filas</p>
                    <p class="text-xl font-bold text-neutral-900 dark:text-white">{resultData.total_rows}</p>
                </div>
                <div class="rounded-lg bg-emerald-50 p-3 dark:bg-emerald-950/40">
                    <p class="text-xs text-emerald-600 dark:text-emerald-400 font-medium">Importados</p>
                    <p class="text-xl font-bold text-emerald-700 dark:text-emerald-400">{resultData.imported_rows}</p>
                </div>
                <div class="rounded-lg bg-rose-50 p-3 dark:bg-rose-950/40">
                    <p class="text-xs text-rose-600 dark:text-rose-400 font-medium">Rechazados</p>
                    <p class="text-xl font-bold text-rose-700 dark:text-rose-400">{resultData.rejected_rows}</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-3">
                {#if resultData.rejected_rows > 0}
                    <a
                        href="/students/import/{resultData.batch_id}/errors"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-rose-300 bg-rose-50 px-4 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-400"
                    >
                        <Download class="size-3.5" />
                        Descargar Reporte de Errores (.xlsx)
                    </a>
                {/if}

                <button
                    type="button"
                    onclick={resetWizard}
                    class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-4 py-2 text-xs font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200"
                >
                    <RotateCcw class="size-3.5" />
                    Importar Otro Archivo
                </button>

                <button
                    type="button"
                    onclick={() => router.visit(studentsRoutes.index())}
                    class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-blue-700"
                >
                    Ir al Listado de Alumnos
                    <ArrowRight class="size-3.5" />
                </button>
            </div>
        </div>
    {/if}
</div>
