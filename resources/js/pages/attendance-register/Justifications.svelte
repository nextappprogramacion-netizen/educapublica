<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import Check from '@lucide/svelte/icons/check';
    import ChevronLeft from '@lucide/svelte/icons/chevron-left';
    import ChevronRight from '@lucide/svelte/icons/chevron-right';
    import FileCheck2 from '@lucide/svelte/icons/file-check-2';
    import FileText from '@lucide/svelte/icons/file-text';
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
        justifications,
        filters = {},
        catalogs,
        students = [],
        typeOptions = [],
        statusOptions = [],
        permissions,
    }: {
        justifications: PaginatedData<any>;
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
        permissions: {
            canCreate: boolean;
            canApprove: boolean;
            canReject: boolean;
            canViewStudent: boolean;
        };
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
    let selectedStatus = $state<string>(filters.status || '');
    let selectedType = $state<string>(filters.justification_type || '');
    let selectedClassroomId = $state<string>(
        filters.classroom_id ? String(filters.classroom_id) : '',
    );
    let dateFrom = $state<string>(filters.date_from || '');
    let dateTo = $state<string>(filters.date_to || '');

    // Create modal
    let createOpen = $state(false);
    let formStudentId = $state<string>(students[0] ? String(students[0].id) : '');
    let formStart = $state<string>(new Date().toISOString().slice(0, 10));
    let formEnd = $state<string>(new Date().toISOString().slice(0, 10));
    let formType = $state<string>('ILLNESS');
    let formReason = $state<string>('');
    let formDescription = $state<string>('');
    let formDocument = $state<File | null>(null);
    let createSubmitting = $state(false);
    let createError = $state<string | null>(null);

    // Review modal (Approve / Reject)
    let reviewTarget = $state<{ item: any; mode: 'approve' | 'reject' } | null>(null);
    let reviewNotes = $state<string>('');
    let reviewSubmitting = $state(false);
    let reviewError = $state<string | null>(null);

    const prevLink = $derived(
        justifications.links.find(
            (l) => l.label.includes('Previous') || l.label.includes('Anterior'),
        )?.url ?? null,
    );
    const nextLink = $derived(
        justifications.links.find(
            (l) => l.label.includes('Next') || l.label.includes('Siguiente'),
        )?.url ?? null,
    );

    function applyFilters() {
        router.get(
            attendanceRegister.justifications.index.url(),
            {
                school_year_id: selectedYearId || undefined,
                status: selectedStatus || undefined,
                justification_type: selectedType || undefined,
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
        selectedStatus = '';
        selectedType = '';
        selectedClassroomId = '';
        dateFrom = '';
        dateTo = '';
        applyFilters();
    }

    function typeLabel(code: string): string {
        return typeOptions.find((t) => t.value === code)?.label ?? code;
    }

    function statusBadge(st: string): { label: string; cls: string } {
        switch (st) {
            case 'APPROVED':
                return { label: 'Aprobada', cls: 'border-emerald-300 bg-emerald-50 text-emerald-800' };
            case 'REJECTED':
                return { label: 'Rechazada', cls: 'border-red-300 bg-red-50 text-red-800' };
            default:
                return { label: 'Pendiente', cls: 'border-amber-300 bg-amber-50 text-amber-800' };
        }
    }

    function submitCreate() {
        if (!formStudentId || formReason.trim().length < 3) {
            createError = 'Seleccione alumno e ingrese el motivo resumido de la justificación.';
            return;
        }
        createSubmitting = true;
        createError = null;

        router.post(
            attendanceRegister.justifications.store.url(),
            {
                student_id: Number(formStudentId),
                start_date: formStart,
                end_date: formEnd,
                justification_type: formType,
                reason: formReason.trim(),
                description: formDescription.trim() || null,
                school_year_id: selectedYearId ? Number(selectedYearId) : undefined,
                document: formDocument,
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    createSubmitting = false;
                    createOpen = false;
                    formReason = '';
                    formDescription = '';
                    formDocument = null;
                },
                onError: (errors) => {
                    createSubmitting = false;
                    createError = Object.values(errors)[0] || 'No se pudo registrar la justificación.';
                },
            },
        );
    }

    function openReviewModal(item: any, mode: 'approve' | 'reject') {
        reviewTarget = { item, mode };
        reviewNotes = '';
        reviewError = null;
    }

    function submitReview() {
        if (!reviewTarget) return;
        if (reviewTarget.mode === 'reject' && reviewNotes.trim().length < 3) {
            reviewError = 'Debe indicar el motivo obligatorio del rechazo.';
            return;
        }

        reviewSubmitting = true;
        reviewError = null;

        const targetUrl =
            reviewTarget.mode === 'approve'
                ? attendanceRegister.justifications.approve.url({
                      justification: reviewTarget.item.id,
                  })
                : attendanceRegister.justifications.reject.url({
                      justification: reviewTarget.item.id,
                  });

        router.post(
            targetUrl,
            { review_notes: reviewNotes.trim() || null },
            {
                preserveScroll: true,
                onSuccess: () => {
                    reviewSubmitting = false;
                    reviewTarget = null;
                },
                onError: (errors) => {
                    reviewSubmitting = false;
                    reviewError = errors.review_notes || 'No se pudo procesar la revisión.';
                },
            },
        );
    }
</script>

<AppHead title="Justificaciones de Inasistencia" />

<div class="flex h-[calc(100dvh-3rem)] min-h-0 flex-col bg-white text-[#212529] dark:bg-neutral-950 dark:text-neutral-100">
    {#if flash?.success}
        <div class="border-b border-emerald-300 bg-emerald-50 px-4 py-2 text-[12px] font-medium text-emerald-800">
            {flash.success}
        </div>
    {/if}
    {#if flash?.error}
        <div class="border-b border-red-300 bg-red-50 px-4 py-2 text-[12px] font-medium text-red-800">
            {flash.error}
        </div>
    {/if}

    <!-- Control Panel -->
    <div class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <h1 class="text-[16px] font-bold text-[#212529] dark:text-white">
                    Justificaciones de Inasistencia
                </h1>
                {#if permissions.canCreate}
                    <button
                        type="button"
                        onclick={() => (createOpen = true)}
                        class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-3 text-[12px] font-semibold text-white hover:bg-[#008885]"
                    >
                        <Plus class="size-3.5" />
                        Nueva Justificación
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
                        class="h-8 w-full border border-[#ced4da] bg-white pr-8 pl-2.5 text-[12px] focus:border-[#00A09D] focus:outline-none"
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
                    <span class="font-mono">{justifications.from ?? 0}-{justifications.to ?? 0} / {justifications.total}</span>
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
                aria-label="Tipo"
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
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px]"
            />

            <input
                type="date"
                aria-label="Hasta"
                bind:value={dateTo}
                onchange={applyFilters}
                class="h-7 border border-[#ced4da] bg-white px-2 text-[12px]"
            />

            <button
                type="button"
                onclick={resetFilters}
                class="inline-flex h-7 items-center justify-center gap-1 border border-[#ced4da] bg-[#f8f9fa] px-2 text-[11px] font-medium text-[#4c4c4c]"
            >
                <RotateCcw class="size-3" />
                Limpiar
            </button>
        </div>
    </div>

    <!-- Table -->
    <div class="min-h-0 flex-1 overflow-y-auto bg-white [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        <div class="overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <table class="w-full min-w-[940px] border-collapse text-left text-[13px]">
                <thead class="sticky top-0 z-10">
                    <tr class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c]">
                        <th scope="col" class="px-4 py-2.5">Vigencia</th>
                        <th scope="col" class="px-4 py-2.5">Alumno</th>
                        <th scope="col" class="px-4 py-2.5">Tipo</th>
                        <th scope="col" class="px-4 py-2.5">Motivo y Sustento</th>
                        <th scope="col" class="px-4 py-2.5">Estado</th>
                        <th scope="col" class="px-4 py-2.5 text-right">Revisión</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eceef0]">
                    {#each justifications.data as just (just.id)}
                        {@const startD = String(just.start_date).slice(0, 10)}
                        {@const endD = String(just.end_date).slice(0, 10)}
                        {@const badge = statusBadge(just.status)}
                        <tr class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60">
                            <td class="px-4 py-2.5 font-mono text-[12px] whitespace-nowrap">
                                {startD === endD ? startD : `${startD} → ${endD}`}
                            </td>
                            <th scope="row" class="px-4 py-2.5 font-normal">
                                {#if just.student}
                                    <Link
                                        href={attendanceRegister.students.show.url(
                                            { student: just.student.id },
                                            { query: { date: startD } },
                                        )}
                                        class="font-semibold text-[#212529] hover:text-[#00A09D]"
                                    >
                                        {just.student.last_name}, {just.student.first_name}
                                    </Link>
                                    <span class="ml-1 font-mono text-[11px] text-[#00A09D]">{just.student.code}</span>
                                {:else}
                                    —
                                {/if}
                            </th>
                            <td class="px-4 py-2.5">
                                <span class="border border-[#714B67]/40 bg-[#f6f1f5] px-2 py-0.5 text-[11px] font-bold text-[#714B67] uppercase">
                                    {typeLabel(just.justification_type)}
                                </span>
                            </td>
                            <td class="max-w-md px-4 py-2.5 text-[12px]">
                                <div class="font-medium text-[#212529]">{just.reason}</div>
                                {#if just.description}
                                    <div class="text-[11px] text-[#6c757d]">{just.description}</div>
                                {/if}
                                {#if just.document_path}
                                    <a
                                        href={attendanceRegister.justifications.document.url({
                                            justification: just.id,
                                        })}
                                        class="mt-1 inline-flex items-center gap-1 text-[11px] font-semibold text-[#00A09D] hover:underline"
                                    >
                                        <FileCheck2 class="size-3" />
                                        Descargar adjunto ({just.document_name ?? 'documento'})
                                    </a>
                                {/if}
                                {#if just.review_notes}
                                    <div class="mt-1 text-[11px] text-[#6c757d] italic">
                                        Nota revisión ({just.reviewer?.name ?? 'Revisor'}): {just.review_notes}
                                    </div>
                                {/if}
                            </td>
                            <td class="px-4 py-2.5">
                                <span class="border px-2 py-0.5 text-[11px] font-bold uppercase {badge.cls}">
                                    {badge.label}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                {#if just.status === 'PENDING'}
                                    <div class="inline-flex items-center gap-1">
                                        {#if permissions.canApprove}
                                            <button
                                                type="button"
                                                onclick={() => openReviewModal(just, 'approve')}
                                                class="inline-flex items-center gap-1 border border-emerald-300 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100"
                                            >
                                                <Check class="size-3" />
                                                Aprobar
                                            </button>
                                        {/if}
                                        {#if permissions.canReject}
                                            <button
                                                type="button"
                                                onclick={() => openReviewModal(just, 'reject')}
                                                class="inline-flex items-center gap-1 border border-red-300 bg-red-50 px-2 py-0.5 text-[11px] font-semibold text-red-800 hover:bg-red-100"
                                            >
                                                <X class="size-3" />
                                                Rechazar
                                            </button>
                                        {/if}
                                    </div>
                                {:else}
                                    <span class="text-[11px] text-[#6c757d]">
                                        {just.reviewer?.name ?? 'Revisada'}
                                    </span>
                                {/if}
                            </td>
                        </tr>
                    {:else}
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-[12px] text-[#6c757d]">
                                <div class="flex flex-col items-center gap-2">
                                    <FileText class="size-6 opacity-40" />
                                    <p>No existen justificaciones registradas con los filtros seleccionados.</p>
                                </div>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Justification Modal -->
{#if createOpen}
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="create-justification-title"
    >
        <div class="w-full max-w-lg border border-[#dee2e6] bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-3">
                <h3 id="create-justification-title" class="text-[14px] font-bold">
                    Registrar Justificación de Inasistencia
                </h3>
                <button type="button" onclick={() => (createOpen = false)} aria-label="Cerrar">
                    <X class="size-4 text-[#6c757d]" />
                </button>
            </div>
            <div class="space-y-3 p-4 text-[13px]">
                {#if createError}
                    <div class="border border-red-300 bg-red-50 px-3 py-2 text-[12px] text-red-800">{createError}</div>
                {/if}
                <div>
                    <label for="just-student" class="mb-1 block text-[11px] font-bold uppercase">Alumno</label>
                    <select
                        id="just-student"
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
                <div class="grid grid-cols-3 gap-2.5">
                    <div>
                        <label for="just-start" class="mb-1 block text-[11px] font-bold uppercase">Desde</label>
                        <input
                            id="just-start"
                            type="date"
                            bind:value={formStart}
                            class="h-8 w-full border border-[#ced4da] bg-white px-2 text-[12px]"
                        />
                    </div>
                    <div>
                        <label for="just-end" class="mb-1 block text-[11px] font-bold uppercase">Hasta</label>
                        <input
                            id="just-end"
                            type="date"
                            bind:value={formEnd}
                            class="h-8 w-full border border-[#ced4da] bg-white px-2 text-[12px]"
                        />
                    </div>
                    <div>
                        <label for="just-type" class="mb-1 block text-[11px] font-bold uppercase">Tipo</label>
                        <select
                            id="just-type"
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
                    <label for="just-reason" class="mb-1 block text-[11px] font-bold uppercase">Motivo Resumido</label>
                    <input
                        id="just-reason"
                        type="text"
                        bind:value={formReason}
                        placeholder="Ej. Descanso médico por infección respiratoria"
                        class="h-8 w-full border border-[#ced4da] bg-white px-2.5 text-[12px]"
                    />
                </div>
                <div>
                    <label for="just-desc" class="mb-1 block text-[11px] font-bold uppercase">Observación Adicional (opcional)</label>
                    <textarea
                        id="just-desc"
                        rows="2"
                        bind:value={formDescription}
                        class="w-full border border-[#ced4da] p-2 text-[12px]"
                    ></textarea>
                </div>
                <div>
                    <label for="just-doc" class="mb-1 block text-[11px] font-bold uppercase">
                        Documento de Sustento (PDF o Imagen, máx. 5 MB)
                    </label>
                    <input
                        id="just-doc"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png,.webp"
                        onchange={(e) => {
                            const target = e.currentTarget as HTMLInputElement;
                            formDocument = target.files?.[0] ?? null;
                        }}
                        class="block w-full border border-[#ced4da] bg-[#f8f9fa] p-1.5 text-[12px]"
                    />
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
                    {createSubmitting ? 'Guardando...' : 'Registrar Solicitud'}
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- Approve / Reject Review Modal -->
{#if reviewTarget}
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="review-justification-title"
    >
        <div class="w-full max-w-md border border-[#dee2e6] bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-3">
                <h3 id="review-justification-title" class="text-[14px] font-bold">
                    {reviewTarget.mode === 'approve' ? 'Aprobar Justificación' : 'Rechazar Justificación'}
                </h3>
                <button type="button" onclick={() => (reviewTarget = null)} aria-label="Cerrar">
                    <X class="size-4 text-[#6c757d]" />
                </button>
            </div>
            <div class="space-y-3 p-4 text-[13px]">
                {#if reviewError}
                    <div class="border border-red-300 bg-red-50 px-3 py-2 text-[12px] text-red-800">{reviewError}</div>
                {/if}
                <p class="text-[12px] text-[#6c757d]">
                    {reviewTarget.mode === 'approve'
                        ? 'Al aprobar, las fechas comprendidas se clasificarán como Justificadas sin alterar los eventos originales.'
                        : 'Al rechazar, la solicitud quedará archivada con motivo auditable.'}
                </p>
                <div>
                    <label for="rev-notes" class="mb-1 block text-[11px] font-bold uppercase">
                        {reviewTarget.mode === 'reject' ? 'Motivo obligatorio de rechazo' : 'Observaciones de aprobación (opcional)'}
                    </label>
                    <textarea
                        id="rev-notes"
                        rows="3"
                        bind:value={reviewNotes}
                        class="w-full border border-[#ced4da] p-2 text-[12px]"
                    ></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-[#dee2e6] bg-[#f8f9fa] px-4 py-2.5">
                <button
                    type="button"
                    onclick={() => (reviewTarget = null)}
                    class="h-8 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={reviewSubmitting}
                    onclick={submitReview}
                    class="h-8 px-3.5 text-[12px] font-semibold text-white {reviewTarget.mode === 'approve'
                        ? 'bg-emerald-600 hover:bg-emerald-700'
                        : 'bg-red-600 hover:bg-red-700'}"
                >
                    {reviewTarget.mode === 'approve' ? 'Confirmar Aprobación' : 'Confirmar Rechazo'}
                </button>
            </div>
        </div>
    </div>
{/if}
