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

        router.post(
            studentsRoutes.update({ student: student.id }),
            formPayload,
            {
                forceFormData: true,
                onError: (errs) => {
                    errors = errs;
                    isSubmitting = false;
                },
                onFinish: () => {
                    isSubmitting = false;
                },
            },
        );
    }
</script>

<AppHead title={`Editar Alumno - ${student.full_name}`} />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f0f2f5] dark:bg-neutral-950"
>
    <!-- Odoo 13 Form Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div class="flex items-center gap-2 text-[15px]">
            <Link
                href={studentsRoutes.index()}
                class="text-[#00A09D] hover:underline"
            >
                Alumnos
            </Link>
            <span class="text-[#adb5bd]">/</span>
            <Link
                href={studentsRoutes.show({ student: student.id })}
                class="truncate text-[#00A09D] hover:underline"
            >
                {student.last_name}, {student.first_name}
            </Link>
            <span class="text-[#adb5bd]">/</span>
            <h1 class="font-medium text-[#4c4c4c] dark:text-white">Editar</h1>
        </div>

        <div
            class="mt-2.5 flex flex-wrap items-center justify-between gap-2.5"
        >
            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    form="student-form"
                    disabled={isSubmitting}
                    class="bg-[#00A09D] px-3.5 py-1.5 text-xs font-semibold uppercase tracking-wide text-white hover:bg-[#008784] disabled:opacity-60 cursor-pointer"
                >
                    {isSubmitting ? 'Guardando...' : 'Guardar'}
                </button>
                <Link
                    href={studentsRoutes.show({ student: student.id })}
                    class="border border-[#ced4da] bg-white px-3.5 py-1.5 text-xs font-medium text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                >
                    Descartar
                </Link>
            </div>

            <span
                class="border border-[#dee2e6] bg-[#714B67] px-3 py-1 text-[11px] font-semibold uppercase text-white"
            >
                {student.code}
            </span>
        </div>
    </div>

    <!-- Scrollable Odoo Paper Sheet -->
    <div class="min-h-0 flex-1 overflow-y-auto">
        <div class="mx-auto my-5 w-full max-w-5xl px-3 md:px-6">
            <StudentForm
                {student}
                {formData}
                {errors}
                {isSubmitting}
                showBottomActions={false}
                formId="student-form"
                onSubmit={handleSubmit}
            />
        </div>
    </div>
</div>
