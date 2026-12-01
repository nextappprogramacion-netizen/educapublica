<script module lang="ts">
    import institutionalRoutes from '@/routes/institutional';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Gestión Institucional',
                href: institutionalRoutes.students.index(),
            },
        ],
    };
</script>

<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import ChevronDown from '@lucide/svelte/icons/chevron-down';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Printer from '@lucide/svelte/icons/printer';
    import RotateCcw from '@lucide/svelte/icons/rotate-ccw';
    import Save from '@lucide/svelte/icons/save';
    import Settings from '@lucide/svelte/icons/settings';
    import AppHead from '@/components/AppHead.svelte';
    import StudentForm from '@/components/students/StudentForm.svelte';
    import studentsRoutes from '@/routes/students';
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
    let showActionMenu = $state(false);
    let activeStage = $state<string>(
        student.status === 'WITHDRAWN'
            ? 'WITHDRAWN'
            : student.current_enrollment?.classroom
              ? 'OFFICIAL'
              : 'PRE_ENROLLED',
    );

    const stages = [
        { key: 'DRAFT', label: 'Borrador' },
        { key: 'PRE_ENROLLED', label: 'Pre-Matriculado' },
        { key: 'OFFICIAL', label: 'Matriculado Oficial' },
        { key: 'WITHDRAWN', label: 'Trasladado / Retirado' },
    ];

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

<AppHead title={`Editar Estudiante - ${student.full_name}`} />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f4f6f9] dark:bg-neutral-950"
>
    <!-- Odoo 13 / EduGestión Form Control Panel + 4-Stage Pipeline -->
    <div
        class="shrink-0 border-b border-[#e2e6ef] bg-white px-4 py-2.5 md:px-6 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <!-- Left: Breadcrumb + Action Buttons -->
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-1.5 text-[14px]">
                    <span
                        class="font-semibold text-[#334155] dark:text-neutral-300"
                    >
                        Gestión Académica
                    </span>
                    <span class="text-[#94a3b8]">/</span>
                    <Link
                        href={institutionalRoutes.students.index()}
                        class="font-semibold text-[#111827] hover:text-[#714B67] dark:text-white dark:hover:text-purple-300"
                    >
                        Estudiantes
                    </Link>
                    <span class="text-[#94a3b8]">/</span>
                    <Link
                        href={institutionalRoutes.students.show({
                            student: student.id,
                        })}
                        class="max-w-[200px] truncate font-semibold text-[#714B67] hover:underline dark:text-purple-300"
                    >
                        {student.last_name}, {student.first_name}
                    </Link>
                    <span class="text-[#94a3b8]">/</span>
                    <h1 class="font-bold text-[#111827] dark:text-white">
                        Editar
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        type="submit"
                        form="student-form"
                        disabled={isSubmitting}
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] bg-[#714B67] px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-[#5d3d54] disabled:opacity-60"
                    >
                        <Save class="h-3.5 w-3.5" />
                        <span>{isSubmitting ? 'Guardando...' : 'Guardar'}</span>
                    </button>

                    <Link
                        href={institutionalRoutes.students.show({
                            student: student.id,
                        })}
                        class="rounded-[4px] border border-transparent px-2.5 py-1.5 text-xs font-medium text-[#475569] transition hover:bg-[#f1f5f9] hover:text-[#111827] dark:text-neutral-300 dark:hover:bg-neutral-800"
                    >
                        Descartar
                    </Link>

                    <div class="relative">
                        <button
                            type="button"
                            onclick={() => (showActionMenu = !showActionMenu)}
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] border border-[#d1d5db] bg-[#eef2f6] px-2.5 py-1.5 text-xs font-medium text-[#334155] transition hover:bg-[#e2e8f0] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200"
                        >
                            <Settings class="h-3.5 w-3.5 text-[#64748b]" />
                            <span>Acción</span>
                            <ChevronDown class="h-3 w-3 text-[#64748b]" />
                        </button>

                        {#if showActionMenu}
                            <button
                                type="button"
                                tabindex="-1"
                                aria-label="Cerrar menú acción"
                                onclick={() => (showActionMenu = false)}
                                class="fixed inset-0 z-20 cursor-default"
                            ></button>
                            <div
                                role="menu"
                                class="absolute left-0 z-30 mt-1 w-52 rounded-[4px] border border-[#d1d5db] bg-white py-1 text-xs shadow-lg dark:border-neutral-700 dark:bg-neutral-800"
                            >
                                <button
                                    type="button"
                                    role="menuitem"
                                    onclick={() => {
                                        showActionMenu = false;
                                        window.print();
                                    }}
                                    class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-[#374151] hover:bg-[#f3f4f6] dark:text-neutral-200 dark:hover:bg-neutral-700"
                                >
                                    <Printer
                                        class="h-3.5 w-3.5 text-[#00A09D]"
                                    />
                                    <span>Imprimir Ficha de Matrícula</span>
                                </button>
                                <button
                                    type="button"
                                    role="menuitem"
                                    onclick={() => {
                                        showActionMenu = false;
                                        router.reload();
                                    }}
                                    class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-[#374151] hover:bg-[#f3f4f6] dark:text-neutral-200 dark:hover:bg-neutral-700"
                                >
                                    <RotateCcw
                                        class="h-3.5 w-3.5 text-[#64748b]"
                                    />
                                    <span>Restablecer cambios</span>
                                </button>
                            </div>
                        {/if}
                    </div>

                    <button
                        type="button"
                        onclick={() => window.print()}
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-[4px] bg-[#006D6B] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#005957]"
                    >
                        <Printer class="h-3.5 w-3.5" />
                        <span>Imprimir Ficha de Matrícula</span>
                    </button>
                </div>
            </div>

            <!-- Right: 4-Stage Pipeline Statusbar -->
            <div
                class="inline-flex items-center overflow-hidden rounded-[4px] border border-[#e2e6ef] bg-[#f1f5f9] text-[11px] font-semibold dark:border-neutral-700 dark:bg-neutral-800"
            >
                {#each stages as stage, idx (stage.key)}
                    {#if idx > 0}
                        <ChevronRight
                            class="h-3.5 w-3.5 shrink-0 text-[#cbd5e1] dark:text-neutral-600"
                        />
                    {/if}
                    <button
                        type="button"
                        onclick={() => (activeStage = stage.key)}
                        class="inline-flex cursor-pointer items-center gap-1.5 px-3 py-1.5 transition {activeStage ===
                        stage.key
                            ? 'bg-[#714B67] text-white'
                            : 'text-[#64748b] hover:text-[#111827] dark:text-neutral-400 dark:hover:text-white'}"
                    >
                        {#if activeStage === stage.key}
                            <span
                                class="h-1.5 w-1.5 rounded-full bg-[#5eead4]"
                            ></span>
                        {/if}
                        <span>{stage.label}</span>
                    </button>
                {/each}
            </div>
        </div>
    </div>

    <!-- Scrollable Odoo Paper Sheet (left-aligned full width) -->
    <div class="min-h-0 flex-1 overflow-y-auto">
        <div class="w-full p-4 md:px-6">
            <StudentForm
                {student}
                {formData}
                {errors}
                {isSubmitting}
                showBottomActions={false}
                formId="student-form"
                onStageChange={(stage) => (activeStage = stage)}
                onSubmit={handleSubmit}
            />
        </div>
    </div>
</div>
