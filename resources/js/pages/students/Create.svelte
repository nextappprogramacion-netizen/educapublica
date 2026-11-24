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
    import { Link, router } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import Check from '@lucide/svelte/icons/check';
    import AppHead from '@/components/AppHead.svelte';
    import StudentForm from '@/components/students/StudentForm.svelte';
    import type { StudentFormData } from '@/types';

    let {
        formData,
        suggestedCode = '',
    }: {
        formData: StudentFormData;
        suggestedCode?: string;
    } = $props();

    let errors = $state<Record<string, string>>({});
    let isSubmitting = $state(false);

    function handleSubmit(data: any) {
        isSubmitting = true;
        errors = {};

        const formPayload = new FormData();
        for (const [key, value] of Object.entries(data)) {
            if (value !== undefined && value !== null && value !== '') {
                if (key === 'photo' && value instanceof File) {
                    formPayload.append('photo', value);
                } else if (key !== 'photo') {
                    formPayload.append(key, String(value));
                }
            }
        }

        router.post(studentsRoutes.store(), formPayload, {
            forceFormData: true,
            onError: (errs) => {
                errors = errs;
                isSubmitting = false;
            },
            onFinish: () => {
                isSubmitting = false;
            },
        });
    }
</script>

<AppHead title="Registrar Alumno" />

<div class="flex h-full flex-1 flex-col gap-5 overflow-x-hidden p-4 md:p-6">
    <!-- Header with Action Buttons on Top Right -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-neutral-900 dark:text-white md:text-2xl">
                Registrar Nuevo Alumno
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Ingresa los datos personales del alumno, carga su fotografía y asígnalo a su aula correspondiente
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <Link
                href={studentsRoutes.index()}
                class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-4 py-2 text-xs font-semibold text-neutral-700 shadow-xs hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800"
            >
                <ArrowLeft class="size-3.5" />
                Cancelar
            </Link>
            <button
                type="submit"
                form="student-form"
                disabled={isSubmitting}
                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-blue-700 disabled:opacity-60 cursor-pointer"
            >
                <Check class="size-3.5" />
                {isSubmitting ? 'Guardando...' : 'Registrar Alumno'}
            </button>
        </div>
    </div>

    <StudentForm
        {formData}
        {suggestedCode}
        {errors}
        {isSubmitting}
        showBottomActions={false}
        formId="student-form"
        onSubmit={handleSubmit}
    />
</div>
