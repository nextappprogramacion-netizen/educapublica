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
    import { Link, page, router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import Download from '@lucide/svelte/icons/download';
    import FileSpreadsheet from '@lucide/svelte/icons/file-spreadsheet';
    import Plus from '@lucide/svelte/icons/plus';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import Users from '@lucide/svelte/icons/users';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import StudentFilters from '@/components/students/StudentFilters.svelte';
    import StudentTable from '@/components/students/StudentTable.svelte';
    import type { PaginatedData, Student, StudentFormData } from '@/types';

    let {
        students,
        filters = {},
        formData,
    }: {
        students: PaginatedData<Student>;
        filters: Record<string, any>;
        formData: StudentFormData;
    } = $props();

    const flash = $derived(page.props.flash as { success?: string; error?: string } | undefined);

    // Status modal state
    let statusModalOpen = $state(false);
    let selectedStudent = $state<Student | null>(null);
    let newStatus = $state<'ACTIVE' | 'INACTIVE' | 'WITHDRAWN'>('ACTIVE');
    let statusReason = $state('');
    let statusSubmitting = $state(false);
    let statusError = $state<string | null>(null);

    function openStatusModal(student: Student) {
        selectedStudent = student;
        newStatus = student.status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
        statusReason = '';
        statusError = null;
        statusModalOpen = true;
    }

    function closeStatusModal() {
        statusModalOpen = false;
        selectedStudent = null;
    }

    function submitStatusChange() {
        if (!selectedStudent) return;
        if (!statusReason.trim() || statusReason.trim().length < 3) {
            statusError = 'Debe indicar un motivo de al menos 3 caracteres.';
            return;
        }

        statusSubmitting = true;
        statusError = null;

        router.patch(
            studentsRoutes.status.update({ student: selectedStudent.id }),
            {
                status: newStatus,
                reason: statusReason.trim().toUpperCase(),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    closeStatusModal();
                    statusSubmitting = false;
                },
                onError: (errors) => {
                    statusError = Object.values(errors)[0] as string || 'Error al actualizar estado.';
                    statusSubmitting = false;
                },
            }
        );
    }

    function handleFilter(newFilters: Record<string, any>) {
        router.get(studentsRoutes.index(), newFilters, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    function handleReset() {
        router.get(studentsRoutes.index(), {}, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    function exportToExcel() {
        const queryParams = new URLSearchParams();
        if (filters.search) queryParams.set('search', filters.search);
        if (filters.educational_level_id) queryParams.set('educational_level_id', filters.educational_level_id);
        if (filters.classroom_id) queryParams.set('classroom_id', filters.classroom_id);
        if (filters.school_year_id) queryParams.set('school_year_id', filters.school_year_id);
        if (filters.status) queryParams.set('status', filters.status);

        window.location.href = `/students/export?${queryParams.toString()}`;
    }
</script>

<AppHead title="Gestión de Alumnos" />

<div class="flex h-full flex-1 flex-col gap-5 overflow-x-hidden p-4 md:p-6">
    <!-- Flash success/error toast-like banner -->
    {#if flash?.success}
        <div class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300">
            <span>{flash.success}</span>
        </div>
    {/if}
    {#if flash?.error}
        <div class="flex items-center justify-between rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300">
            <span>{flash.error}</span>
        </div>
    {/if}

    <!-- Header & Action Buttons -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-neutral-900 dark:text-white md:text-2xl">
                Gestión de Alumnos
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Padrón general de alumnos, estructura de grados y asignaciones escolares
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Export Excel -->
            <button
                type="button"
                onclick={exportToExcel}
                class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 py-2 text-xs font-semibold text-neutral-700 shadow-xs hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800 cursor-pointer"
            >
                <Download class="size-3.5" />
                Exportar Excel
            </button>

            <!-- Import Excel -->
            <Link
                href={studentsRoutes.import.index()}
                class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 py-2 text-xs font-semibold text-neutral-700 shadow-xs hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800"
            >
                <FileSpreadsheet class="size-3.5" />
                Importar Excel
            </Link>

            <!-- Create Student -->
            <Link
                href={studentsRoutes.create()}
                class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-blue-700"
            >
                <Plus class="size-4" />
                Nuevo Alumno
            </Link>
        </div>
    </div>

    <!-- Filters Bar -->
    <StudentFilters
        {filters}
        {formData}
        onFilter={handleFilter}
        onReset={handleReset}
    />

    <!-- Main Table -->
    <StudentTable
        {students}
        onChangeStatus={openStatusModal}
    />
</div>

<!-- Modal Dialog: Auditable Status Change -->
{#if statusModalOpen && selectedStudent}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-xl dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex items-center justify-between border-b border-neutral-100 pb-3 dark:border-neutral-800">
                <div class="flex items-center gap-2">
                    <span class="rounded-lg bg-amber-50 p-1.5 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400">
                        <RefreshCw class="size-4" />
                    </span>
                    <h3 class="text-sm font-bold text-neutral-900 dark:text-white">Cambiar Estado del Alumno</h3>
                </div>
                <button
                    type="button"
                    onclick={closeStatusModal}
                    class="rounded-lg p-1 text-neutral-400 hover:bg-neutral-100 hover:text-neutral-700 dark:hover:bg-neutral-800"
                >
                    <X class="size-4" />
                </button>
            </div>

            <div class="py-4 space-y-3">
                <div class="rounded-lg bg-neutral-50 p-3 text-xs text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300">
                    <p><span class="font-semibold">Alumno:</span> {selectedStudent.last_name}, {selectedStudent.first_name}</p>
                    <p><span class="font-semibold">Código:</span> {selectedStudent.code}</p>
                    <p><span class="font-semibold">Estado actual:</span> {selectedStudent.status}</p>
                </div>

                <div>
                    <label for="new_status" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                        Nuevo Estado
                    </label>
                    <select
                        id="new_status"
                        bind:value={newStatus}
                        class="mt-1 h-9 w-full rounded-lg border border-neutral-300 bg-white px-3 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    >
                        <option value="ACTIVE">ACTIVE (HABILITADO PARA ASISTENCIA)</option>
                        <option value="INACTIVE">INACTIVE (TEMPORALMENTE INHABILITADO)</option>
                        <option value="WITHDRAWN">WITHDRAWN (RETIRADO DE LA INSTITUCIÓN)</option>
                    </select>
                </div>

                <div>
                    <label for="status_reason" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                        Motivo del cambio (Obligatorio para auditoría)
                    </label>
                    <textarea
                        id="status_reason"
                        bind:value={statusReason}
                        oninput={(e) => (statusReason = e.currentTarget.value.toUpperCase())}
                        rows="3"
                        placeholder="INDIQUE LA JUSTIFICACIÓN ADMINISTRATIVA DE ESTE CAMBIO..."
                        class="mt-1 w-full rounded-lg border border-neutral-300 bg-white p-2.5 text-xs text-neutral-900 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-950 dark:text-white uppercase"
                    ></textarea>
                </div>

                {#if statusError}
                    <div class="flex items-center gap-1.5 text-xs text-rose-600 dark:text-rose-400">
                        <AlertCircle class="size-3.5 shrink-0" />
                        <span>{statusError}</span>
                    </div>
                {/if}
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-neutral-100 pt-3 dark:border-neutral-800">
                <button
                    type="button"
                    onclick={closeStatusModal}
                    class="rounded-lg border border-neutral-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={statusSubmitting}
                    onclick={submitStatusChange}
                    class="rounded-lg bg-blue-600 px-4 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-blue-700 disabled:opacity-60 cursor-pointer"
                >
                    {statusSubmitting ? 'Guardando...' : 'Confirmar Cambio'}
                </button>
            </div>
        </div>
    </div>
{/if}
