<script module lang="ts">
    import studentsRoutes from '@/routes/students';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión de Alumnos',
                href: studentsRoutes.index(),
            },
            {
                title: 'Nuevo Alumno',
                href: studentsRoutes.create(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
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
    <div>
        <h1 class="text-xl font-bold tracking-tight text-neutral-900 dark:text-white md:text-2xl">
            Registrar Nuevo Alumno
        </h1>
        <p class="text-xs text-neutral-500 dark:text-neutral-400">
            Ingresa los datos personales del alumno, carga su fotografía y asígnalo a su aula correspondiente
        </p>
    </div>

    <StudentForm
        {formData}
        {suggestedCode}
        {errors}
        {isSubmitting}
        onSubmit={handleSubmit}
    />
</div>
