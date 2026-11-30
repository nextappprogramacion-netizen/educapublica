<script module lang="ts">
    import qrRoutes from '@/routes/qr';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Identificación QR',
                href: qrRoutes.index(),
            },
            {
                title: 'Emisión Masiva',
                href: qrRoutes.bulk.create(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import AppHead from '@/components/AppHead.svelte';
    import BulkIssuanceWizard from '@/components/qr/BulkIssuanceWizard.svelte';
    import type {
        Classroom,
        EducationalLevel,
        SchoolShiftSummary,
        SchoolYear,
    } from '@/types';

    let {
        formData,
    }: {
        formData: {
            levels: EducationalLevel[];
            shifts?: SchoolShiftSummary[];
            classrooms: Classroom[];
            schoolYears: SchoolYear[];
            activeYear?: SchoolYear | null;
        };
    } = $props();
</script>

<AppHead title="Emisión Masiva de Carnets Escolares" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f0f2f5] dark:bg-neutral-950"
>
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900"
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
                    <span class="font-semibold text-[#212529] dark:text-white">
                        Asistente de Emisión Masiva
                    </span>
                </div>
                <p class="text-[12px] text-[#6c757d]">
                    Genera identificaciones QR y prepara carnets escolares para múltiples alumnos simultáneamente.
                </p>
            </div>

            <Link
                href={qrRoutes.index()}
                class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
            >
                <ArrowLeft class="size-3.5" />
                <span>Volver</span>
            </Link>
        </div>
    </div>

    <!-- Scrollable Wizard Sheet Workspace -->
    <div class="min-h-0 flex-1 overflow-y-auto p-4 md:p-6">
        <BulkIssuanceWizard {formData} />
    </div>
</div>
