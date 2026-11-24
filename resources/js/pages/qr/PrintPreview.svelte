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

<div class="space-y-6 p-4 sm:p-6 lg:p-8 print:p-0 print:m-0">
    <!-- Non-print control bar -->
    <div class="flex items-center justify-between rounded-3xl border border-neutral-200/80 bg-white p-5 shadow-xs print:hidden dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex items-center gap-4">
            <Link
                href={qrRoutes.show({ student: student.id })}
                class="inline-flex size-10 items-center justify-center rounded-2xl border border-neutral-200 bg-white text-neutral-600 shadow-2xs hover:bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300"
            >
                <ArrowLeft class="size-5" />
            </Link>
            <div>
                <h1 class="text-lg font-black text-neutral-900 dark:text-white">
                    Vista Previa de Impresión
                </h1>
                <p class="text-xs text-neutral-500">
                    Carnet físico tamaño CR-80 (54mm × 85.6mm)
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick={triggerPrint}
                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold text-white shadow-2xs hover:bg-blue-700"
            >
                <Printer class="size-4" />
                <span>Imprimir Ahora</span>
            </button>

            <a
                href={toUrl(qrRoutes.card.pdf({ student: student.id }))}
                class="inline-flex items-center gap-2 rounded-xl border border-neutral-200 bg-white px-4 py-2.5 text-xs font-bold text-neutral-700 shadow-2xs hover:bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300"
            >
                <FileDown class="size-4" />
                <span>Descargar PDF</span>
            </a>
        </div>
    </div>

    <!-- Card container centered -->
    <div class="flex min-h-[500px] items-center justify-center rounded-3xl border border-dashed border-neutral-200 bg-neutral-100/60 p-12 print:border-none print:bg-white print:p-0 dark:border-neutral-800 dark:bg-neutral-950/40">
        <div class="print:m-0">
            <StudentCardPreview {card} scale={1.1} />
        </div>
    </div>
</div>

<style>
    @media print {
        :global(body) {
            background: white !important;
        }
        :global(nav), :global(aside), :global(header) {
            display: none !important;
        }
    }
</style>
