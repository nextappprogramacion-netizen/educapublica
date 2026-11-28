<script module lang="ts">
    import qrRoutes from '@/routes/qr';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Identificación QR',
                href: qrRoutes.index(),
            },
            {
                title: 'Vista de Impresión',
                href: '#',
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import FileDown from '@lucide/svelte/icons/file-down';
    import Printer from '@lucide/svelte/icons/printer';
    import AppHead from '@/components/AppHead.svelte';
    import StudentCardPreview from '@/components/qr/StudentCardPreview.svelte';
    import { toUrl } from '@/lib/utils';
    import type { Student, StudentCardData } from '@/types';

    let {
        student,
        card,
    }: {
        student: Student;
        card: StudentCardData;
    } = $props();

    function triggerPrint() {
        window.print();
    }
</script>

<AppHead title="Impresión de Carnet - {student.full_name}" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f0f2f5] print:block print:h-auto print:overflow-visible print:bg-white dark:bg-neutral-950"
>
    <!-- Odoo 13 Control Panel (hidden on print) -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 print:hidden dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-1.5 text-[15px]">
                    <Link
                        href={qrRoutes.index()}
                        class="font-medium text-[#00A09D] hover:text-[#008784] hover:underline dark:text-teal-400"
                    >
                        Identificaciones QR
                    </Link>
                    <span class="text-[#adb5bd]">/</span>
                    <Link
                        href={qrRoutes.show({ student: student.id })}
                        class="font-medium text-[#00A09D] hover:text-[#008784] hover:underline dark:text-teal-400"
                    >
                        {student.full_name}
                    </Link>
                    <span class="text-[#adb5bd]">/</span>
                    <span class="font-semibold text-[#212529] dark:text-white">
                        Impresión
                    </span>
                </div>
                <p class="text-[12px] text-[#6c757d]">
                    Carnet físico tamaño CR-80 (54mm × 85.6mm)
                </p>
            </div>

            <div class="flex items-center gap-1.5">
                <Link
                    href={qrRoutes.show({ student: student.id })}
                    class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    <ArrowLeft class="size-3.5" />
                    <span>Volver</span>
                </Link>

                <button
                    type="button"
                    onclick={triggerPrint}
                    class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-3.5 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
                >
                    <Printer class="size-3.5" />
                    <span>Imprimir Ahora</span>
                </button>

                <a
                    href={toUrl(qrRoutes.card.pdf({ student: student.id }))}
                    class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    <FileDown class="size-3.5" />
                    <span>Descargar PDF</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Centered Print Canvas -->
    <div
        class="flex min-h-0 flex-1 items-center justify-center overflow-y-auto p-6 print:overflow-visible print:p-0"
    >
        <div
            class="flex min-h-[420px] w-full max-w-3xl items-center justify-center border border-dashed border-[#ced4da] bg-white p-10 print:min-h-0 print:border-none print:bg-white print:p-0 dark:border-neutral-800 dark:bg-neutral-900"
        >
            <div class="print:m-0">
                <StudentCardPreview {card} scale={1.1} />
            </div>
        </div>
    </div>
</div>

<style>
    @media print {
        :global(body) {
            background: white !important;
        }
        :global(nav),
        :global(aside),
        :global(header) {
            display: none !important;
        }
    }
</style>
