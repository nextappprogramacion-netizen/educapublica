<script module lang="ts">
    import studentsRoutes from '@/routes/students';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión de Alumnos',
                href: studentsRoutes.index(),
            },
            {
                title: 'Editar Alumno',
                href: '#',
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import StudentForm from '@/components/students/StudentForm.svelte';
    import type { Student, StudentFormData } from '@/types';

    let {
        student,
        formData,
    }: {
        student: Student;
        formData: StudentFormData;
    } = $props();

    let errors = $state<Record<string, string>>({});
    let isSubmitting = $state(false);

    function handleSubmit(data: any) {
        isSubmitting = true;
        errors = {};

        const formPayload = new FormData();
        formPayload.append('_method', 'PUT');

        for (const [key, value] of Object.entries(data)) {
            if (value !== undefined && value !== null) {
                if (key === 'photo' && value instanceof File) {
                    formPayload.append('photo', value);
                } else if (key === 'remove_photo') {
                    formPayload.append('remove_photo', value ? '1' : '0');
                } else if (key !== 'photo') {
                    formPayload.append(key, String(value));
                }
            }
        }

        router.post(studentsRoutes.update({ student: student.id }), formPayload, {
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

<AppHead title={`Editar Alumno - ${student.full_name}`} />

<div class="flex h-full flex-1 flex-col gap-5 overflow-x-hidden p-4 md:p-6">
    <div>
        <h1 class="text-xl font-bold tracking-tight text-neutral-900 dark:text-white md:text-2xl">
            Editar Alumno: {student.full_name}
        </h1>
        <p class="text-xs text-neutral-500 dark:text-neutral-400">
            Actualiza datos personales, información de contacto o fotografía del alumno ({student.code})
        </p>
    </div>

    <StudentForm
        {student}
        {formData}
        {errors}
        {isSubmitting}
        onSubmit={handleSubmit}
    />
</div>
