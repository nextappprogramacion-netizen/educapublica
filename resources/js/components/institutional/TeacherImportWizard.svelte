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
    import institutionalRoutes from '@/routes/institutional';

    let fileInput = $state<HTMLInputElement | null>(null);
    let selectedFile = $state<File | null>(null);
    let isUploading = $state(false);
    let isConfirming = $state(false);
    let uploadError = $state<string | null>(null);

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
            const csrfToken =
                document
                    .querySelector('meta[name="csrf-token"]')
                    ?.getAttribute('content') || '';
            const response = await fetch('/institutional/teachers/import/preview', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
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
            const csrfToken =
                document
                    .querySelector('meta[name="csrf-token"]')
                    ?.getAttribute('content') || '';
            const response = await fetch('/institutional/teachers/import/confirm', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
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

<div class="space-y-4">
    <!-- Odoo 13 Pipeline Stepper -->
    <div
        class="flex flex-wrap items-center justify-between gap-2 border border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <span
            class="text-xs font-bold tracking-wide text-[#4c4c4c] uppercase dark:text-neutral-200"
        >
            Asistente de Importación de Docentes
        </span>
        <div
            class="inline-flex items-center overflow-hidden border border-[#dee2e6] text-[11px] font-semibold uppercase dark:border-neutral-700"
        >
            <span
                class="px-3 py-1 {currentStep === 1
                    ? 'bg-[#714B67] text-white'
                    : currentStep > 1
                      ? 'bg-[#e6f6f5] text-[#007a78]'
                      : 'bg-[#f8f9fa] text-[#6c757d]'}"
            >
                1. Archivo
            </span>
            <span
                class="border-l border-[#dee2e6] px-3 py-1 dark:border-neutral-700 {currentStep ===
                2
                    ? 'bg-[#714B67] text-white'
                    : currentStep > 2
                      ? 'bg-[#e6f6f5] text-[#007a78]'
                      : 'bg-[#f8f9fa] text-[#6c757d]'}"
            >
                2. Validación
            </span>
            <span
                class="border-l border-[#dee2e6] px-3 py-1 dark:border-neutral-700 {currentStep ===
                3
                    ? 'bg-[#00A09D] text-white'
                    : 'bg-[#f8f9fa] text-[#6c757d]'}"
            >
                3. Resultado
            </span>
        </div>
    </div>

    <!-- STEP 1: Upload & Template -->
    {#if currentStep === 1}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <!-- Left: Template Download Instructions -->
            <div
                class="border border-[#dee2e6] bg-white p-5 md:col-span-1 dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div
                    class="mb-3 flex items-center gap-2 border-b border-[#eceef0] pb-2 dark:border-neutral-800"
                >
                    <FileSpreadsheet class="size-4 text-[#00A09D]" />
                    <h3
                        class="text-xs font-bold tracking-wide text-[#4c4c4c] uppercase dark:text-white"
                    >
                        Plantilla Oficial
                    </h3>
                </div>
                <p class="mb-4 text-xs leading-relaxed text-[#6c757d]">
                    Descarga la plantilla con las columnas estandarizadas y
                    ejemplos reales para completar la nómina de docentes.
                </p>

                <a
                    href="/institutional/teachers/import/template"
                    class="inline-flex w-full items-center justify-center gap-2 bg-[#00A09D] px-4 py-2 text-xs font-semibold text-white uppercase transition-colors hover:bg-[#008784]"
                >
                    <Download class="size-3.5" />
                    Descargar Plantilla
                </a>

                <div
                    class="mt-5 border-t border-[#eceef0] pt-4 text-xs text-[#6c757d] dark:border-neutral-800"
                >
                    <p
                        class="mb-2 font-semibold text-[#4c4c4c] dark:text-neutral-300"
                    >
                        Columnas principales:
                    </p>
                    <ul class="list-inside list-disc space-y-1 text-[11px]">
                        <li>
                            <span
                                class="font-mono text-[#714B67] dark:text-purple-300"
                                >nombres</span
                            >
                            y
                            <span
                                class="font-mono text-[#714B67] dark:text-purple-300"
                                >apellidos</span
                            >
                            (obligatorios)
                        </li>
                        <li>
                            <span
                                class="font-mono text-[#714B67] dark:text-purple-300"
                                >codigo</span
                            >
                            (autogenerado si se omite)
                        </li>
                        <li>
                            <span
                                class="font-mono text-[#714B67] dark:text-purple-300"
                                >tipo_documento</span
                            >
                            y
                            <span
                                class="font-mono text-[#714B67] dark:text-purple-300"
                                >numero_documento</span
                            >
                        </li>
                        <li>
                            <span
                                class="font-mono text-[#714B67] dark:text-purple-300"
                                >especialidad</span
                            >,
                            <span
                                class="font-mono text-[#714B67] dark:text-purple-300"
                                >nivel</span
                            >,
                            <span
                                class="font-mono text-[#714B67] dark:text-purple-300"
                                >turno</span
                            >
                        </li>
                        <li>
                            <span
                                class="font-mono text-[#714B67] dark:text-purple-300"
                                >tipo_contrato</span
                            >
                            (NOMBRADO, CONTRATADO, DESTACADO)
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Right: Upload Dropzone -->
            <div
                class="flex flex-col justify-between border border-[#dee2e6] bg-white p-5 md:col-span-2 dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div>
                    <h3
                        class="mb-1 text-xs font-bold tracking-wide text-[#4c4c4c] uppercase dark:text-white"
                    >
                        Subir Archivo Excel o CSV
                    </h3>
                    <p class="mb-4 text-xs text-[#6c757d]">
                        Selecciona el archivo completado para validar su
                        contenido antes de importar.
                    </p>

                    <div
                        class="relative flex cursor-pointer flex-col items-center justify-center border border-dashed border-[#ced4da] bg-[#f8f9fa] p-8 text-center transition-colors hover:border-[#00A09D] dark:border-neutral-700 dark:bg-neutral-950/50"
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

                        <div
                            class="mb-3 bg-[#e6f6f5] p-3 text-[#00A09D] dark:bg-teal-950/50"
                        >
                            <Upload class="size-5" />
                        </div>

                        {#if selectedFile}
                            <p
                                class="text-xs font-semibold text-[#212529] dark:text-white"
                            >
                                {selectedFile.name}
                            </p>
                            <p class="mt-1 text-[11px] text-[#6c757d]">
                                {(selectedFile.size / 1024).toFixed(1)} KB
                            </p>
                            <p class="mt-2 text-xs font-semibold text-[#00A09D]">
                                Haz clic para cambiar el archivo
                            </p>
                        {:else}
                            <p
                                class="text-xs font-semibold text-[#212529] dark:text-white"
                            >
                                Arrastra tu archivo o haz clic para
                                seleccionarlo
                            </p>
                            <p class="mt-1 text-[11px] text-[#8f8f8f]">
                                Formatos soportados: .xlsx, .xls, .csv (máximo
                                10 MB)
                            </p>
                        {/if}
                    </div>

                    {#if uploadError}
                        <div
                            class="mt-4 flex items-center gap-2 border-l-2 border-l-rose-600 bg-rose-50 p-3 text-xs text-rose-700 dark:bg-rose-950/50 dark:text-rose-400"
                        >
                            <AlertCircle class="size-4 shrink-0" />
                            <span>{uploadError}</span>
                        </div>
                    {/if}
                </div>

                <div
                    class="mt-6 flex justify-end border-t border-[#eceef0] pt-4 dark:border-neutral-800"
                >
                    <button
                        type="button"
                        disabled={!selectedFile || isUploading}
                        onclick={uploadAndPreview}
                        class="inline-flex cursor-pointer items-center gap-2 bg-[#00A09D] px-4 py-2 text-xs font-semibold text-white uppercase transition-colors hover:bg-[#008784] disabled:opacity-50"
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
        <div class="space-y-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div
                    class="border border-[#dee2e6] border-l-[3px] border-l-[#714B67] bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <p class="text-xs text-[#6c757d]">Total de Filas Leídas</p>
                    <p
                        class="mt-1 text-2xl font-bold text-[#212529] tabular-nums dark:text-white"
                    >
                        {previewData.total_rows}
                    </p>
                </div>
                <div
                    class="border border-[#dee2e6] border-l-[3px] border-l-[#00A09D] bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <p class="text-xs font-medium text-[#007a78]">
                        Registros Válidos Listos
                    </p>
                    <p
                        class="mt-1 text-2xl font-bold text-[#007a78] tabular-nums"
                    >
                        {previewData.valid_rows_count}
                    </p>
                </div>
                <div
                    class="border border-[#dee2e6] border-l-[3px] border-l-rose-600 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <p class="text-xs font-medium text-rose-700">
                        Filas con Errores
                    </p>
                    <p
                        class="mt-1 text-2xl font-bold text-rose-700 tabular-nums"
                    >
                        {previewData.error_rows_count}
                    </p>
                </div>
            </div>

            {#if previewData.error_rows_count > 0}
                <div
                    class="border border-rose-200 bg-white p-4 dark:border-rose-900/50 dark:bg-neutral-900"
                >
                    <div class="mb-3 flex items-center gap-2 text-rose-600">
                        <AlertCircle class="size-4" />
                        <h4
                            class="text-xs font-bold tracking-wider uppercase"
                        >
                            Filas que serán omitidas por inconsistencias
                        </h4>
                    </div>
                    <div
                        class="max-h-56 divide-y divide-[#eceef0] overflow-y-auto text-xs dark:divide-neutral-800"
                    >
                        {#each previewData.errors as err}
                            <div class="flex items-start gap-3 py-2">
                                <span
                                    class="bg-rose-100 px-1.5 py-0.5 font-mono text-[11px] font-bold text-rose-800 dark:bg-rose-900/60 dark:text-rose-200"
                                >
                                    Fila {err.row}
                                </span>
                                <div class="flex-1">
                                    <p
                                        class="font-medium text-[#212529] dark:text-neutral-200"
                                    >
                                        {err.row_data.apellidos || ''}
                                        {err.row_data.nombres || ''}
                                        {#if err.row_data.numero_documento}
                                            <span
                                                class="font-normal text-[#6c757d]"
                                            >
                                                ({err.row_data.numero_documento})
                                            </span>
                                        {/if}
                                    </p>
                                    <ul
                                        class="mt-0.5 list-inside list-disc text-[11px] text-rose-600 dark:text-rose-400"
                                    >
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

            {#if uploadError}
                <div
                    class="flex items-center gap-2 border-l-2 border-l-rose-600 bg-rose-50 p-3 text-xs text-rose-700 dark:bg-rose-950/50 dark:text-rose-400"
                >
                    <AlertCircle class="size-4 shrink-0" />
                    <span>{uploadError}</span>
                </div>
            {/if}

            <div
                class="overflow-hidden border border-[#dee2e6] bg-white dark:border-neutral-800 dark:bg-neutral-900"
            >
                <div
                    class="border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-800/60"
                >
                    <h4
                        class="text-xs font-bold tracking-wide text-[#4c4c4c] uppercase dark:text-neutral-200"
                    >
                        Previsualización de registros (primeras 15 filas)
                    </h4>
                </div>
                <div class="overflow-x-auto">
                    <table
                        class="w-full border-collapse text-left text-xs text-[#4c4c4c] dark:text-neutral-300"
                    >
                        <thead
                            class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[11px] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <tr>
                                <th class="px-3 py-2">Fila</th>
                                <th class="px-3 py-2">Código</th>
                                <th class="px-3 py-2">Apellidos y Nombres</th>
                                <th class="px-3 py-2">Documento</th>
                                <th class="px-3 py-2">Especialidad</th>
                                <th class="px-3 py-2">Nivel / Turno</th>
                                <th class="px-3 py-2">Contrato</th>
                                <th class="px-3 py-2">Estado Fila</th>
                            </tr>
                        </thead>
                        <tbody
                            class="divide-y divide-[#eceef0] dark:divide-neutral-800/50"
                        >
                            {#each previewData.preview_rows as row}
                                <tr
                                    class={row.errors.length > 0
                                        ? 'bg-rose-50/40 dark:bg-rose-950/20'
                                        : 'even:bg-[#fcfcfc]'}
                                >
                                    <td class="px-3 py-2 font-mono text-[11px]">
                                        {row.row}
                                    </td>
                                    <td
                                        class="px-3 py-2 font-mono font-medium text-[#714B67] dark:text-purple-300"
                                    >
                                        {row.codigo || '(Auto)'}
                                    </td>
                                    <td class="px-3 py-2">
                                        {row.apellidos}, {row.nombres}
                                    </td>
                                    <td class="px-3 py-2">
                                        {row.numero_documento || '-'}
                                    </td>
                                    <td class="px-3 py-2">
                                        {row.especialidad || '-'}
                                    </td>
                                    <td class="px-3 py-2">
                                        {row.nivel || '-'}{row.turno
                                            ? ` · ${row.turno}`
                                            : ''}
                                    </td>
                                    <td class="px-3 py-2">
                                        {row.tipo_contrato || 'CONTRATADO'}
                                    </td>
                                    <td class="px-3 py-2">
                                        {#if row.errors.length > 0}
                                            <span
                                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-600"
                                            >
                                                <XCircle class="size-3" />
                                                Error
                                            </span>
                                        {:else}
                                            <span
                                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#007a78]"
                                            >
                                                <CheckCircle2 class="size-3" />
                                                Válido
                                            </span>
                                        {/if}
                                    </td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex items-center justify-between pt-1">
                <button
                    type="button"
                    onclick={resetWizard}
                    class="inline-flex cursor-pointer items-center gap-1.5 border border-[#ced4da] bg-white px-3.5 py-2 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200"
                >
                    <RotateCcw class="size-3.5" />
                    Cancelar y Cambiar Archivo
                </button>

                <button
                    type="button"
                    disabled={isConfirming || previewData.valid_rows_count === 0}
                    onclick={confirmImport}
                    class="inline-flex cursor-pointer items-center gap-2 bg-[#00A09D] px-4 py-2 text-xs font-semibold text-white uppercase transition-colors hover:bg-[#008784] disabled:opacity-50"
                >
                    <CheckCircle2 class="size-4" />
                    {isConfirming
                        ? 'Procesando registros...'
                        : `Confirmar e Importar ${previewData.valid_rows_count} Docentes`}
                </button>
            </div>
        </div>
    {/if}

    <!-- STEP 3: Result Summary -->
    {#if currentStep === 3 && resultData}
        <div
            class="border border-[#dee2e6] bg-white p-8 text-center dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div
                class="mx-auto mb-4 flex size-12 items-center justify-center bg-[#e6f6f5] text-[#00A09D] dark:bg-teal-950/60"
            >
                <CheckCircle2 class="size-7" />
            </div>

            <h3 class="text-base font-bold text-[#212529] dark:text-white">
                Importación Masiva Completada
            </h3>
            <p class="mx-auto mt-1 max-w-md text-xs text-[#6c757d]">
                Los docentes válidos han sido registrados en el directorio
                institucional.
            </p>

            <div class="mx-auto my-6 grid max-w-lg grid-cols-3 gap-3">
                <div
                    class="border border-[#dee2e6] bg-[#f8f9fa] p-3 dark:border-neutral-800 dark:bg-neutral-800"
                >
                    <p class="text-xs text-[#6c757d]">Total Filas</p>
                    <p
                        class="text-xl font-bold text-[#212529] tabular-nums dark:text-white"
                    >
                        {resultData.total_rows}
                    </p>
                </div>
                <div
                    class="border border-[#b3e5e4] bg-[#e6f6f5] p-3 dark:border-teal-900 dark:bg-teal-950/40"
                >
                    <p class="text-xs font-medium text-[#007a78]">Importados</p>
                    <p
                        class="text-xl font-bold text-[#007a78] tabular-nums"
                    >
                        {resultData.imported_rows}
                    </p>
                </div>
                <div
                    class="border border-rose-200 bg-rose-50 p-3 dark:border-rose-900 dark:bg-rose-950/40"
                >
                    <p class="text-xs font-medium text-rose-700">Rechazados</p>
                    <p class="text-xl font-bold text-rose-700 tabular-nums">
                        {resultData.rejected_rows}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-2.5">
                {#if resultData.rejected_rows > 0}
                    <a
                        href="/institutional/teachers/import/{resultData.batch_id}/errors"
                        class="inline-flex items-center gap-1.5 border border-rose-300 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                    >
                        <Download class="size-3.5" />
                        Descargar Reporte de Errores (.xlsx)
                    </a>
                {/if}

                <button
                    type="button"
                    onclick={resetWizard}
                    class="inline-flex cursor-pointer items-center gap-1.5 border border-[#ced4da] bg-white px-3.5 py-2 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa]"
                >
                    <RotateCcw class="size-3.5" />
                    Importar Otro Archivo
                </button>

                <button
                    type="button"
                    onclick={() =>
                        router.visit(institutionalRoutes.teachers.index())}
                    class="inline-flex cursor-pointer items-center gap-1.5 bg-[#00A09D] px-4 py-2 text-xs font-semibold text-white uppercase hover:bg-[#008784]"
                >
                    Ir al Registro de Docentes
                    <ArrowRight class="size-3.5" />
                </button>
            </div>
        </div>
    {/if}
</div>
