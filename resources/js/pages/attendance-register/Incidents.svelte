<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import Plus from '@lucide/svelte/icons/plus';
    import RotateCcw from '@lucide/svelte/icons/rotate-ccw';
    import Search from '@lucide/svelte/icons/search';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import type {
        FilterCatalogs,
        SelectOption,
    } from '@/modules/attendance-register/types/attendance-register.types';
    import attendanceRegister from '@/routes/attendance-register';
    import type { PaginatedData } from '@/types';

    let {
        incidents,
        filters = {},
        catalogs,
        students = [],
        typeOptions = [],
        statusOptions = [],
        permissions,
    }: {
        incidents: PaginatedData<any>;
        filters: Record<string, any>;
        catalogs: FilterCatalogs;
        students: Array<{
            id: number;
            code: string;
            first_name: string;
            last_name: string;
            document_number: string | null;
        }>;
        typeOptions: SelectOption[];
        statusOptions: SelectOption[];
        permissions: { canManage: boolean; canViewStudent: boolean };
    } = $props();

    const flash = $derived(
        page.props.flash as { success?: string; error?: string } | undefined,
    );

    let search = $state<string>(filters.search || '');
    let selectedYearId = $state<string>(
        filters.school_year_id
            ? String(filters.school_year_id)
            : catalogs.selectedYear
              ? String(catalogs.selectedYear.id)
              : '',
    );
    let selectedType = $state<string>(filters.incident_type || '');
    let selectedStatus = $state<string>(filters.status || '');
    let selectedClassroomId = $state<string>(
        filters.classroom_id ? String(filters.classroom_id) : '',
    );
    let dateFrom = $state<string>(filters.date_from || '');
    let dateTo = $state<string>(filters.date_to || '');

    // Create modal
    let createOpen = $state(false);
    let formStudentId = $state<string>(students[0] ? String(students[0].id) : '');
    let formDate = $state<string>(new Date().toISOString().slice(0, 10));
    let formType = $state<string>('ENTRY_WITHOUT_EXIT');
    let formDescription = $state<string>('');
    let createSubmitting = $state(false);
    let createError = $state<string | null>(null);

    // Resolve/Update modal
    let activeIncident = $state<any | null>(null);
    let updateStatusVal = $state<string>('RESOLVED');
    let updateNotes = $state<string>('');
    let updateSubmitting = $state(false);

    const prevLink = $derived(
        incidents.links.find(
            (l) => l.label.includes('Previous') || l.label.includes('Anterior'),
        )?.url ?? null,
    );
    const nextLink = $derived(
        incidents.links.find(
            (l) => l.label.includes('Next') || l.label.includes('Siguiente'),
        )?.url ?? null,
    );

    function applyFilters() {
        router.get(
            attendanceRegister.incidents.index.url(),
            {
                school_year_id: selectedYearId || undefined,
                incident_type: selectedType || undefined,
                status: selectedStatus || undefined,
                classroom_id: selectedClassroomId || undefined,
                date_from: dateFrom || undefined,
                date_to: dateTo || undefined,
                search: search.trim() || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function resetFilters() {
        search = '';
        selectedType = '';
        selectedStatus = '';
        selectedClassroomId = '';
        dateFrom = '';
        dateTo = '';
        applyFilters();
    }

    function statusBadgeClass(st: string): string {
        switch (st) {
            case 'OPEN':
                return 'border-red-300 bg-red-50 text-red-800';
            case 'UNDER_REVIEW':
                return 'border-amber-300 bg-amber-50 text-amber-800';
            case 'RESOLVED':
                return 'border-emerald-300 bg-emerald-50 text-emerald-800';
            default:
                return 'border-[#dee2e6] bg-[#f8f9fa] text-[#6c757d]';
        }
    }

    function typeLabel(code: string): string {
        return typeOptions.find((t) => t.value === code)?.label ?? code;
    }

    function statusLabel(code: string): string {
        return statusOptions.find((s) => s.value === code)?.label ?? code;
    }

    function submitCreate() {
        if (!formStudentId || formDescription.trim().length < 5) {
            createError = 'Seleccione un alumno e ingrese una descripción de al menos 5 caracteres.';
            return;
        }
        createSubmitting = true;
        createError = null;

        router.post(
            attendanceRegister.incidents.store.url(),
            {
                student_id: Number(formStudentId),
                incident_date: formDate,
                incident_type: formType,
                description: formDescription.trim(),
                school_year_id: selectedYearId ? Number(selectedYearId) : undefined,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    createSubmitting = false;
                    createOpen = false;
                    formDescription = '';
                },
                onError: (errors) => {
                    createSubmitting = false;
                    createError = Object.values(errors)[0] || 'Error al registrar la incidencia.';
                },
            },
        );
    }

    function openResolveModal(inc: any) {
        activeIncident = inc;
        updateStatusVal = inc.status === 'OPEN' ? 'RESOLVED' : inc.status;
        updateNotes = inc.resolution_notes || '';
    }

    function submitUpdate() {
        if (!activeIncident) return;
        updateSubmitting = true;

        router.patch(
            attendanceRegister.incidents.update.url({ incident: activeIncident.id }),
            {
                status: updateStatusVal,
                resolution_notes: updateNotes.trim() || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    updateSubmitting = false;
                    activeIncident = null;
                },
                onError: () => {
                    updateSubmitting = false;
                },
            },
        );
    }
</script>

<AppHead title="Incidencias de Asistencia" />

<div class="flex h-[calc(100dvh-3rem)] min-h-0 flex-col bg-white text-[#212529] dark:bg-neutral-950 dark:text-neutral-100">
    {#if flash?.success}
        <div class="border-b border-emerald-300 bg-emerald-50 px-4 py-2 text-[12px] font-medium text-emerald-800">
            {flash.success}
        </div>
    {/if}

    <!-- Control Panel -->
    <div class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <h1 class="text-[16px] font-bold text-[#212529] dark:text-white">
                    Gestión de Incidencias de Asistencia
                </h1>
                {#if permissions.canManage}
                    <button
                        type="button"
                        onclick={() => (createOpen = true)}
                        class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-3 text-[12px] font-semibold text-white hover:bg-[#008885]"
                    >
                        <Plus class="size-3.5" />
                        Nueva Incidencia
                    </button>
                {/if}
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form
                    onsubmit={(e) => {
                        e.preventDefault();
                        applyFilters();
                    }}
                    class="relative w-64"
                >
                    <input
                        type="search"
                        bind:value={search}
                        placeholder="Código, DNI o nombre..."
                        class="h-8 w-full border border-[#ced4da] bg-white pr-8 pl-2.5 text-[12px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
                    />
                    <button
                        type="submit"
                        aria-label="Buscar"
                        class="absolute top-0 right-0 flex h-8 w-8 items-center justify-center text-[#6c757d]"
                    >
                        <Search class="size-3.5" />
                    </button>
                </form>

                <div class="flex items-center gap-1.5 text-[12px] text-[#4c4c4c]">
                    <span class="font-mono">{incidents.from ?? 0}-{incidents.to ?? 0} / {incidents.total}</span>
                    <div class="inline-flex border border-[#ced4da]">
                        <button
                            type="button"
                            disabled={!prevLink}
                            onclick={() => prevLink && router.visit(prevLink)}
                            aria-label="Anterior"
                            class="flex h-7 w-7 items-center justify-center border-r border-[#ced4da] bg-white disabled:opacity-40"
                        >
                            <ChevronLeft class="size-3.5" />
                        </button>
                        <button
                            type="button"
                            disabled={!nextLink}
                            onclick={() => nextLink && router.visit(nextLink)}
                            aria-label="Siguiente"
                            class="flex h-7 w-7 items-center justify-center bg-white disabled:opacity-40"
                        >
                            <ChevronRight class="size-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-2 grid grid-cols-2 gap-1.5 sm:grid-cols-3 lg:grid-cols-7">
            <select
                aria-label="Año escolar"
                bind:value={selectedYearId}
                onchange={applyFilters}
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none"
            >
                {#each catalogs.schoolYears as sy (sy.id)}
                    <option value={String(sy.id)}>Año {sy.name}</option>
                {/each}
            </select>

            <select
                aria-label="Tipo de incidencia"
                bind:value={selectedType}
                onchange={applyFilters}
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none"
            >
                <option value="">Tipo: Todos</option>
                {#each typeOptions as t (t.value)}
                    <option value={t.value}>{t.label}</option>
                {/each}
            </select>

            <select
                aria-label="Estado"
                bind:value={selectedStatus}
                onchange={applyFilters}
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none"
            >
                <option value="">Estado: Todos</option>
                {#each statusOptions as s (s.value)}
                    <option value={s.value}>{s.label}</option>
                {/each}
            </select>

            <select
                aria-label="Aula"
                bind:value={selectedClassroomId}
                onchange={applyFilters}
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none"
            >
                <option value="">Aula: Todas</option>
                {#each catalogs.classrooms as cls (cls.id)}
                    <option value={String(cls.id)}>{cls.grade} "{cls.section}"</option>
                {/each}
            </select>

            <input
                type="date"
                aria-label="Desde"
                bind:value={dateFrom}
                onchange={applyFilters}
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none"
            />

            <input
                type="date"
                aria-label="Hasta"
                bind:value={dateTo}
                onchange={applyFilters}
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px] focus:border-[#00A09D] focus:outline-none"
            />

            <button
                type="button"
                onclick={resetFilters}
                class="inline-flex h-7 items-center justify-center gap-1 border border-[#ced4da] bg-[#f8f9fa] px-2 text-[11px] font-medium text-[#4c4c4c] hover:bg-[#e9ecef]"
            >
                <RotateCcw class="size-3" />
                Limpiar
            </button>
        </div>
    </div>

    <!-- Table -->
    <div class="min-h-0 flex-1 overflow-y-auto bg-white [scrollbar-width:none] [&::-webkit-scrollbar]:hidden dark:bg-neutral-900">
        <div class="overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <table class="w-full min-w-[900px] border-collapse text-left text-[13px]">
                <thead class="sticky top-0 z-10">
                    <tr class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c]">
                        <th scope="col" class="px-4 py-2.5">Fecha</th>
                        <th scope="col" class="px-4 py-2.5">Alumno</th>
                        <th scope="col" class="px-4 py-2.5">Aula</th>
                        <th scope="col" class="px-4 py-2.5">Tipo de Incidencia</th>
                        <th scope="col" class="px-4 py-2.5">Descripción / Resolución</th>
                        <th scope="col" class="px-4 py-2.5">Estado</th>
                        <th scope="col" class="px-4 py-2.5 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eceef0] dark:divide-neutral-800">
                    {#each incidents.data as inc (inc.id)}
                        {@const incDate = String(inc.incident_date).slice(0, 10)}
                        <tr class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60">
                            <td class="px-4 py-2.5 font-mono text-[12px] font-semibold">{incDate}</td>
                            <th scope="row" class="px-4 py-2.5 font-normal">
                                {#if inc.student}
                                    <Link
                                        href={attendanceRegister.students.show.url(
                                            { student: inc.student.id },
                                            { query: { date: incDate } },
                                        )}
                                        class="font-semibold text-[#212529] hover:text-[#00A09D]"
                                    >
                                        {inc.student.last_name}, {inc.student.first_name}
                                    </Link>
                                    <span class="ml-1 font-mono text-[11px] text-[#00A09D]">{inc.student.code}</span>
                                {:else}
                                    —
                                {/if}
                            </th>
                            <td class="px-4 py-2.5 text-[12px] text-[#6c757d]">
                                {#if inc.student?.current_enrollment?.classroom}
                                    {inc.student.current_enrollment.classroom.grade} "{inc.student.current_enrollment.classroom.section}"
                                {:else}
                                    —
                                {/if}
                            </td>
                            <td class="px-4 py-2.5">
                                <span class="border border-[#714B67]/40 bg-[#f6f1f5] px-2 py-0.5 text-[11px] font-bold text-[#714B67] uppercase">
                                    {typeLabel(inc.incident_type)}
                                </span>
                            </td>
                            <td class="max-w-sm px-4 py-2.5 text-[12px]">
                                <div class="text-[#212529]">{inc.description}</div>
                                {#if inc.resolution_notes}
                                    <div class="mt-0.5 text-[11px] text-[#6c757d]">
                                        Resolución: {inc.resolution_notes}
                                    </div>
                                {/if}
                            </td>
                            <td class="px-4 py-2.5">
                                <span class="border px-2 py-0.5 text-[11px] font-bold uppercase {statusBadgeClass(inc.status)}">
                                    {statusLabel(inc.status)}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                {#if permissions.canManage}
                                    <button
                                        type="button"
                                        onclick={() => openResolveModal(inc)}
                                        class="inline-flex items-center gap-1 border border-[#ced4da] bg-white px-2.5 py-0.5 text-[11px] font-semibold text-[#4c4c4c] hover:border-[#00A09D] hover:text-[#00A09D]"
                                    >
                                        <CheckCircle2 class="size-3" />
                                        Gestionar
                                    </button>
                                {/if}
                            </td>
                        </tr>
                    {:else}
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-[12px] text-[#6c757d]">
                                <div class="flex flex-col items-center gap-2">
                                    <AlertTriangle class="size-6 opacity-40" />
                                    <p>No existen incidencias registradas con los filtros seleccionados.</p>
                                </div>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Incident Modal -->
{#if createOpen}
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="create-incident-title"
    >
        <div class="w-full max-w-lg border border-[#dee2e6] bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-3">
                <h3 id="create-incident-title" class="text-[14px] font-bold">Registrar Nueva Incidencia</h3>
                <button type="button" onclick={() => (createOpen = false)} aria-label="Cerrar">
                    <X class="size-4 text-[#6c757d]" />
                </button>
            </div>
            <div class="space-y-3 p-4 text-[13px]">
                {#if createError}
                    <div class="border border-red-300 bg-red-50 px-3 py-2 text-[12px] text-red-800">{createError}</div>
                {/if}
                <div>
                    <label for="inc-student" class="mb-1 block text-[11px] font-bold uppercase">Alumno</label>
                    <select
                        id="inc-student"
                        bind:value={formStudentId}
                        class="h-8 w-full border border-[#ced4da] bg-white px-2 text-[12px]"
                    >
                        {#each students as st (st.id)}
                            <option value={String(st.id)}>
                                {st.last_name}, {st.first_name} ({st.code})
                            </option>
                        {/each}
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="inc-date" class="mb-1 block text-[11px] font-bold uppercase">Fecha</label>
                        <input
                            id="inc-date"
                            type="date"
                            bind:value={formDate}
                            class="h-8 w-full border border-[#ced4da] bg-white px-2 text-[12px]"
                        />
                    </div>
                    <div>
                        <label for="inc-type" class="mb-1 block text-[11px] font-bold uppercase">Tipo</label>
                        <select
                            id="inc-type"
                            bind:value={formType}
                            class="h-8 w-full border border-[#ced4da] bg-white px-2 text-[12px]"
                        >
                            {#each typeOptions as t (t.value)}
                                <option value={t.value}>{t.label}</option>
                            {/each}
                        </select>
                    </div>
                </div>
                <div>
                    <label for="inc-desc" class="mb-1 block text-[11px] font-bold uppercase">Descripción detallada</label>
                    <textarea
                        id="inc-desc"
                        rows="3"
                        bind:value={formDescription}
                        class="w-full border border-[#ced4da] p-2 text-[12px]"
                    ></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-[#dee2e6] bg-[#f8f9fa] px-4 py-2.5">
                <button
                    type="button"
                    onclick={() => (createOpen = false)}
                    class="h-8 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={createSubmitting}
                    onclick={submitCreate}
                    class="h-8 bg-[#00A09D] px-3.5 text-[12px] font-semibold text-white hover:bg-[#008885]"
                >
                    {createSubmitting ? 'Guardando...' : 'Registrar Incidencia'}
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- Update / Resolve Modal -->
{#if activeIncident}
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="resolve-incident-title"
    >
        <div class="w-full max-w-md border border-[#dee2e6] bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-3">
                <h3 id="resolve-incident-title" class="text-[14px] font-bold">
                    Gestionar Incidencia #{activeIncident.id}
                </h3>
                <button type="button" onclick={() => (activeIncident = null)} aria-label="Cerrar">
                    <X class="size-4 text-[#6c757d]" />
                </button>
            </div>
            <div class="space-y-3 p-4 text-[13px]">
                <div>
                    <label for="upd-status" class="mb-1 block text-[11px] font-bold uppercase">Nuevo Estado</label>
                    <select
                        id="upd-status"
                        bind:value={updateStatusVal}
                        class="h-8 w-full border border-[#ced4da] bg-white px-2 text-[12px]"
                    >
                        {#each statusOptions as s (s.value)}
                            <option value={s.value}>{s.label}</option>
                        {/each}
                    </select>
                </div>
                <div>
                    <label for="upd-notes" class="mb-1 block text-[11px] font-bold uppercase">Notas de resolución</label>
                    <textarea
                        id="upd-notes"
                        rows="3"
                        bind:value={updateNotes}
                        placeholder="Indique acciones tomadas o sustento de cierre..."
                        class="w-full border border-[#ced4da] p-2 text-[12px]"
                    ></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-[#dee2e6] bg-[#f8f9fa] px-4 py-2.5">
                <button
                    type="button"
                    onclick={() => (activeIncident = null)}
                    class="h-8 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={updateSubmitting}
                    onclick={submitUpdate}
                    class="h-8 bg-[#00A09D] px-3.5 text-[12px] font-semibold text-white hover:bg-[#008885]"
                >
                    Guardar Estado
                </button>
            </div>
        </div>
    </div>
{/if}
