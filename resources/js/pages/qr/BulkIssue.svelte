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
    import Layers from '@lucide/svelte/icons/layers';
    import AppHead from '@/components/AppHead.svelte';
    import BulkIssuanceWizard from '@/components/qr/BulkIssuanceWizard.svelte';
    import type { EducationalLevel, Classroom, SchoolYear } from '@/types';

    let {
        formData,
    }: {
        formData: {
            levels: EducationalLevel[];
            classrooms: Classroom[];
            schoolYears: SchoolYear[];
            activeYear?: SchoolYear | null;
        };
    } = $props();
</script>

<AppHead title="Emisión Masiva de Carnets Escolares" />

<div class="space-y-6 p-4 sm:p-6 lg:p-8">
    <div class="flex items-center gap-4">
        <Link
            href={qrRoutes.index()}
            class="inline-flex size-10 items-center justify-center rounded-2xl border border-neutral-200 bg-white text-neutral-600 shadow-2xs hover:bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300 dark:hover:bg-neutral-800"
        >
            <ArrowLeft class="size-5" />
        </Link>
        <div>
            <h1 class="text-2xl font-black tracking-tight text-neutral-900 dark:text-white">
                Asistente de Emisión Masiva
            </h1>
            <p class="text-sm text-neutral-500">
                Genera identificaciones QR y prepara carnets escolares para múltiples alumnos simultáneamente.
            </p>
        </div>
    </div>

    <BulkIssuanceWizard {formData} />
</div>
