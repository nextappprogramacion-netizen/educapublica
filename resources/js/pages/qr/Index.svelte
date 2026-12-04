<script module lang="ts">
    import qrRoutes from '@/routes/qr';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Identificación QR',
                href: qrRoutes.index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Clock from '@lucide/svelte/icons/clock';
    import FileDown from '@lucide/svelte/icons/file-down';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import History from '@lucide/svelte/icons/history';
    import Layers from '@lucide/svelte/icons/layers';
    import Printer from '@lucide/svelte/icons/printer';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import ShieldAlert from '@lucide/svelte/icons/shield-alert';
    import X from '@lucide/svelte/icons/x';
    import { onMount } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import QrActions from '@/components/qr/QrActions.svelte';
    import QrCodeDisplay from '@/components/qr/QrCodeDisplay.svelte';
    import QrFilters from '@/components/qr/QrFilters.svelte';
    import QrStatusBadge from '@/components/qr/QrStatusBadge.svelte';
    import { toUrl } from '@/lib/utils';
    import type {
        Classroom,
        EducationalLevel,
        PaginatedData,
        QrMetrics,
        SchoolShiftSummary,
        SchoolYear,
        Student,
        StudentQrCode,
    } from '@/types';

    let {
        students,
        filters = {},
        formData,
        metrics,
        recentIssuances = [],
        issuedQr = null,
    }: {
        students: PaginatedData<Student>;
        filters: Record<string, any>;
        formData: {
            levels: EducationalLevel[];
            shifts?: SchoolShiftSummary[];
            classrooms: Classroom[];
            schoolYears: SchoolYear[];
            activeYear?: SchoolYear | null;
        };
        metrics: QrMetrics;
        recentIssuances: StudentQrCode[];
        issuedQr?: {
            student_id: number;
            student_name: string;
            qr_data_uri: string;
            issued_at: string;
        } | null;
    } = $props();

    const flash = $derived(
        page.props.flash as { success?: string; error?: string } | undefined,
    );

    let tableContainerEl = $state<HTMLDivElement | null>(null);
    let dynamicPerPage = $derived<number>(
        Number(filters.per_page) || students.per_page || 15,
    );

    function computeOptimalPerPage(): number {
        if (!tableContainerEl) return dynamicPerPage;
        const containerHeight = tableContainerEl.clientHeight;
        if (containerHeight <= 40) return 5;

        const thead = tableContainerEl.querySelector('thead');
        const firstRow = tableContainerEl.querySelector('tbody tr');
        const headerHeight = thead
            ? thead.getBoundingClientRect().height
            : 38;
        const rowHeight =
            firstRow && students.data.length > 0
                ? Math.max(40, firstRow.getBoundingClientRect().height)
                : 53;

        const available = containerHeight - headerHeight;
        return Math.max(5, Math.min(50, Math.floor(available / rowHeight)));
    }

    function syncPerPageToViewport() {
        if (!tableContainerEl) return;
        const optimal = computeOptimalPerPage();
        if (optimal === dynamicPerPage && optimal === students.per_page) return;

        dynamicPerPage = optimal;
        router.get(
            qrRoutes.index(),
            {
                search: filters.search || undefined,
                code: filters.code || undefined,
                educational_level_id: filters.educational_level_id || undefined,
                school_shift_id: filters.school_shift_id || undefined,
                classroom_id: filters.classroom_id || undefined,
                school_year_id: filters.school_year_id || undefined,
                qr_status: filters.qr_status || undefined,
                per_page: optimal,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    onMount(() => {
        if (!tableContainerEl) return;
        let resizeTimer: ReturnType<typeof setTimeout> | null = null;

        resizeTimer = setTimeout(syncPerPageToViewport, 80);

        const observer = new ResizeObserver(() => {
            if (resizeTimer) clearTimeout(resizeTimer);
            resizeTimer = setTimeout(syncPerPageToViewport, 150);
        });
        observer.observe(tableContainerEl);

        return () => {
            if (resizeTimer) clearTimeout(resizeTimer);
            observer.disconnect();
        };
    });

    type SortColumn = 'student' | 'classroom' | 'shift' | 'status' | 'issued';
    type SortDirection = 'ascending' | 'descending';

    const textCollator = new Intl.Collator('es', {
        numeric: true,
        sensitivity: 'base',
    });

    let sortColumn = $state<SortColumn | null>(null);
    let sortDirection = $state<SortDirection>('ascending');
    let sortAnnouncement = $state('');

    function toggleSort(column: SortColumn, label: string) {
        if (sortColumn === column) {
            sortDirection =
                sortDirection === 'ascending' ? 'descending' : 'ascending';
        } else {
            sortColumn = column;
            sortDirection = 'ascending';
        }
        sortAnnouncement = `Ordenado por ${label}, ${sortDirection === 'ascending' ? 'ascendente' : 'descendente'}`;
    }

    const sortedStudents = $derived.by(() => {
        if (!sortColumn) return students.data;
        const factor = sortDirection === 'ascending' ? 1 : -1;
        return [...students.data].sort((a, b) => {
            if (sortColumn === 'classroom') {
                const cA = a.current_enrollment?.classroom?.full_name ?? 'zzz';
                const cB = b.current_enrollment?.classroom?.full_name ?? 'zzz';
                return factor * textCollator.compare(cA, cB);
            }
            if (sortColumn === 'shift') {
                const shA = a.current_enrollment?.classroom?.shift?.name ?? 'zzz';
                const shB = b.current_enrollment?.classroom?.shift?.name ?? 'zzz';
                return factor * textCollator.compare(shA, shB);
            }
            if (sortColumn === 'status') {
                const sA = a.active_qr_code?.status ?? 'WITHOUT_QR';
                const sB = b.active_qr_code?.status ?? 'WITHOUT_QR';
                return factor * textCollator.compare(sA, sB);
            }
            if (sortColumn === 'issued') {
                const tA = a.active_qr_code?.issued_at
                    ? new Date(a.active_qr_code.issued_at).getTime()
                    : 0;
                const tB = b.active_qr_code?.issued_at
                    ? new Date(b.active_qr_code.issued_at).getTime()
                    : 0;
                return factor * (tA - tB);
            }
            return factor * textCollator.compare(a.full_name, b.full_name);
        });
    });

    function getQrDot(hasActive: boolean, status?: string): string {
        if (hasActive && status === 'ACTIVE') return 'bg-[#00A09D]';
        if (status === 'REVOKED') return 'bg-rose-500';
        if (status === 'EXPIRED') return 'bg-amber-500';
        return 'bg-[#adb5bd]';
    }

    // Modals
    let showGenerateModal = $state(false);
    let showRevokeModal = $state(false);
    let showRegenerateModal = $state(false);
    let showSuccessQrModal = $state(false);
    $effect(() => {
        if (issuedQr) {
            showSuccessQrModal = true;
        }
    });
    let activeStudent = $state<Student | null>(null);
    let modalReason = $state('');
    let modalSubmitting = $state(false);
    let modalError = $state<string | null>(null);

    // Multi-selection for bulk card download
    let selectedStudentIds = $state<number[]>([]);

    const selectableStudentIds = $derived(
        students.data
            .filter((s) => Boolean(s.active_qr_code))
            .map((s) => s.id),
    );

    const allSelectableChecked = $derived(
        selectableStudentIds.length > 0 &&
            selectableStudentIds.every((id) => selectedStudentIds.includes(id)),
    );

    function toggleSelectAll() {
        if (allSelectableChecked) {
            selectedStudentIds = [];
        } else {
            selectedStudentIds = [...selectableStudentIds];
        }
    }

    function toggleSelect(id: number) {
        if (selectedStudentIds.includes(id)) {
            selectedStudentIds = selectedStudentIds.filter((x) => x !== id);
        } else {
            selectedStudentIds = [...selectedStudentIds, id];
        }
    }

    function openGenerateModal(student: Student) {
        activeStudent = student;
        modalError = null;
        showGenerateModal = true;
    }

    function openRevokeModal(student: Student) {
        activeStudent = student;
        modalReason = '';
        modalError = null;
        showRevokeModal = true;
    }

    function openRegenerateModal(student: Student) {
        activeStudent = student;
        modalReason = '';
        modalError = null;
        showRegenerateModal = true;
    }

    function confirmGenerate() {
        if (!activeStudent) return;
        modalSubmitting = true;
        modalError = null;

        router.post(
            qrRoutes.generate({ student: activeStudent.id }),
            {},
            {
                onSuccess: () => {
                    showGenerateModal = false;
                    showSuccessQrModal = true;
                },
                onError: (errors) => {
                    modalError =
                        (Object.values(errors)[0] as string) ||
                        'Error al generar código QR.';
                },
                onFinish: () => {
                    modalSubmitting = false;
                },
            },
        );
    }

    function confirmRevoke() {
        if (!activeStudent) return;
        if (!modalReason.trim() || modalReason.trim().length < 3) {
            modalError =
                'El motivo de revocación debe tener al menos 3 caracteres.';
            return;
        }

        modalSubmitting = true;
        modalError = null;

        router.post(
            qrRoutes.revoke({ student: activeStudent.id }),
            { reason: modalReason },
            {
                onSuccess: () => {
                    showRevokeModal = false;
                    activeStudent = null;
                },
                onError: (errors) => {
                    modalError =
                        (Object.values(errors)[0] as string) ||
                        'Error al revocar código QR.';
                },
                onFinish: () => {
                    modalSubmitting = false;
                },
            },
        );
    }

    function confirmRegenerate() {
        if (!activeStudent) return;
        if (!modalReason.trim() || modalReason.trim().length < 3) {
            modalError =
                'El motivo de regeneración debe tener al menos 3 caracteres.';
            return;
        }

        modalSubmitting = true;
        modalError = null;

        router.post(
            qrRoutes.regenerate({ student: activeStudent.id }),
            { reason: modalReason },
            {
                onSuccess: () => {
                    showRegenerateModal = false;
                    showSuccessQrModal = true;
                },
                onError: (errors) => {
                    modalError =
                        (Object.values(errors)[0] as string) ||
                        'Error al regenerar código QR.';
                },
                onFinish: () => {
                    modalSubmitting = false;
                },
            },
        );
    }
</script>

<AppHead title="Identificación QR - Carnets Escolares" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f8f9fa] dark:bg-neutral-950"
>
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <!-- Top Row: Title + Compact KPI Strip -->
        <div
            class="flex flex-wrap items-center justify-between gap-3 pb-2.5"
        >
            <div>
                <h1
                    class="text-[17px] font-semibold tracking-tight text-[#212529] dark:text-white"
                >
                    Identificaciones QR
                </h1>
                <p class="text-[12px] text-[#6c757d] dark:text-neutral-400">
                    Emisión de identificadores QR criptográficos y carnets escolares
                </p>
            </div>

            <!-- Compact Odoo Stat Strip -->
            <div
                class="flex flex-wrap items-center divide-x divide-[#dee2e6] border border-[#dee2e6] bg-[#f8f9fa] text-[12px] dark:divide-neutral-800 dark:border-neutral-800 dark:bg-neutral-950"
            >
                <div class="px-3 py-1.5">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-[#6c757d]">
                        Alumnos
                    </span>
                    <div class="font-bold text-[#212529] dark:text-white">
                        {metrics.total_students}
                    </div>
                </div>
                <div class="px-3 py-1.5">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-[#007a78] dark:text-teal-400">
                        QR Activo
                    </span>
                    <div class="font-bold text-[#00A09D] dark:text-teal-400">
                        {metrics.with_active_qr}
                    </div>
                </div>
                <div class="px-3 py-1.5">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">
                        Sin QR
                    </span>
                    <div class="font-bold text-amber-700 dark:text-amber-400">
                        {metrics.without_qr}
                    </div>
                </div>
                <div class="px-3 py-1.5">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-rose-700 dark:text-rose-400">
                        Revocados
                    </span>
                    <div class="font-bold text-rose-700 dark:text-rose-400">
                        {metrics.revoked_count}
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Row: Primary Actions + Multi-select Contextual Bar + Pager -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
                <Link
                    href={qrRoutes.bulk.create()}
                    class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-3.5 text-[12px] font-semibold uppercase tracking-wide text-white transition-colors hover:bg-[#008784]"
                >
                    <Layers class="size-3.5" />
                    <span>Emisión Masiva</span>
                </Link>

                <Link
                    href={qrRoutes.batches.index()}
                    class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] transition-colors hover:bg-[#f8f9fa] hover:text-[#212529] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300 dark:hover:bg-neutral-800"
                >
                    <CheckCircle2 class="size-3.5 text-[#00A09D]" />
                    <span>Lotes</span>
                </Link>

                <Link
                    href={qrRoutes.history()}
                    class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] transition-colors hover:bg-[#f8f9fa] hover:text-[#212529] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300 dark:hover:bg-neutral-800"
                >
                    <History class="size-3.5 text-[#714B67] dark:text-purple-400" />
                    <span>Historial</span>
                </Link>

                {#if selectedStudentIds.length > 0}
                    <div class="mx-1 hidden h-5 w-px bg-[#dee2e6] sm:block dark:bg-neutral-800"></div>
                    <a
                        href={`${toUrl(qrRoutes.export.cards())}?student_ids=${selectedStudentIds.join(',')}`}
                        class="inline-flex h-8 items-center gap-1.5 bg-[#714B67] px-3 text-[12px] font-semibold uppercase tracking-wide text-white transition-colors hover:bg-[#5D3D54]"
                    >
                        <FileDown class="size-3.5" />
                        <span>Descargar Carnets PDF ({selectedStudentIds.length})</span>
                    </a>
                {/if}
            </div>

            <div class="flex items-center gap-3 text-[12px] text-[#6c757d] dark:text-neutral-400">
                {#if recentIssuances.length > 0}
                    <span class="hidden md:inline">
                        Última emisión:
                        <strong class="font-semibold text-[#4c4c4c] dark:text-neutral-300">
                            {recentIssuances[0]?.student?.full_name || '—'}
                        </strong>
                    </span>
                {/if}
                <span class="font-medium text-[#4c4c4c] dark:text-neutral-300">
                    {students.from || 0}-{students.to || 0} / {students.total}
                </span>
            </div>
        </div>
    </div>

    <!-- Flash notifications -->
    {#if flash?.success}
        <div
            class="flex shrink-0 items-center gap-2.5 border-b border-[#00A09D]/30 bg-[#e6f6f5] px-4 py-2 text-[13px] font-medium text-[#007a78] dark:border-teal-900 dark:bg-teal-950/60 dark:text-teal-300"
        >
            <CheckCircle2 class="size-4 shrink-0 text-[#00A09D]" />
            <span>{flash.success}</span>
        </div>
    {/if}

    {#if flash?.error}
        <div
            class="flex shrink-0 items-center gap-2.5 border-b border-rose-200 bg-rose-50 px-4 py-2 text-[13px] font-medium text-rose-800 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300"
        >
            <AlertCircle class="size-4 shrink-0 text-rose-600" />
            <span>{flash.error}</span>
        </div>
    {/if}

    <!-- Odoo Filter Strip -->
    <div class="shrink-0">
        <QrFilters {filters} {formData} />
    </div>

    <p role="status" class="sr-only-status">{sortAnnouncement}</p>

    <!-- Scrollable Odoo List View -->
    <div
        bind:this={tableContainerEl}
        class="min-h-0 flex-1 overflow-auto bg-white [scrollbar-width:none] [&::-webkit-scrollbar]:hidden dark:bg-neutral-900"
    >
        <div class="min-h-full bg-white dark:bg-neutral-900">
            <div
                class="overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
            >
                <table
                    class="w-full min-w-[780px] border-collapse text-left text-[13px]"
                >
                    <thead class="sticky top-0 z-10">
                        <tr
                            class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-200"
                        >
                            <th scope="col" class="w-10 px-4 py-2.5">
                                <input
                                    type="checkbox"
                                    checked={allSelectableChecked}
                                    onchange={toggleSelectAll}
                                    aria-label="Seleccionar todos los alumnos con QR activo"
                                    class="size-4 border-[#ced4da] text-[#00A09D] focus:ring-[#00A09D]"
                                />
                            </th>
                            <th
                                scope="col"
                                aria-sort={sortColumn === 'student'
                                    ? sortDirection
                                    : undefined}
                                class="sortable-th"
                            >
                                <button
                                    type="button"
                                    onclick={() =>
                                        toggleSort('student', 'Alumno')}
                                    class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                                >
                                    <span>Alumno</span>
                                    <span
                                        aria-hidden="true"
                                        class="sort-indicator"
                                    ></span>
                                </button>
                            </th>
                            <th
                                scope="col"
                                aria-sort={sortColumn === 'classroom'
                                    ? sortDirection
                                    : undefined}
                                class="sortable-th"
                            >
                                <button
                                    type="button"
                                    onclick={() =>
                                        toggleSort('classroom', 'Nivel y Aula')}
                                    class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                                >
                                    <span>Nivel y Aula</span>
                                    <span
                                        aria-hidden="true"
                                        class="sort-indicator"
                                    ></span>
                                </button>
                            </th>
                            <th
                                scope="col"
                                aria-sort={sortColumn === 'shift'
                                    ? sortDirection
                                    : undefined}
                                class="sortable-th"
                            >
                                <button
                                    type="button"
                                    onclick={() => toggleSort('shift', 'Turno')}
                                    class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                                >
                                    <span>Turno</span>
                                    <span
                                        aria-hidden="true"
                                        class="sort-indicator"
                                    ></span>
                                </button>
                            </th>
                            <th
                                scope="col"
                                aria-sort={sortColumn === 'status'
                                    ? sortDirection
                                    : undefined}
                                class="sortable-th"
                            >
                                <button
                                    type="button"
                                    onclick={() =>
                                        toggleSort('status', 'Estado QR')}
                                    class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                                >
                                    <span>Estado QR</span>
                                    <span
                                        aria-hidden="true"
                                        class="sort-indicator"
                                    ></span>
                                </button>
                            </th>
                            <th
                                scope="col"
                                aria-sort={sortColumn === 'issued'
                                    ? sortDirection
                                    : undefined}
                                class="sortable-th"
                            >
                                <button
                                    type="button"
                                    onclick={() =>
                                        toggleSort('issued', 'Emisión')}
                                    class="flex w-full items-center gap-1.5 px-4 py-2.5 text-left font-bold hover:text-[#00A09D]"
                                >
                                    <span>Emisión</span>
                                    <span
                                        aria-hidden="true"
                                        class="sort-indicator"
                                    ></span>
                                </button>
                            </th>
                            <th
                                scope="col"
                                class="px-4 py-2.5 text-right font-bold"
                            >
                                Acciones
                            </th>
                        </tr>
                    </thead>
                    <tbody
                        class="divide-y divide-[#eceef0] dark:divide-neutral-800"
                    >
                        {#each sortedStudents as student (student.id)}
                            {@const hasActive = Boolean(student.active_qr_code)}
                            <tr
                                class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60 dark:even:bg-neutral-900/60 dark:hover:bg-neutral-800/50"
                            >
                                <td class="px-4 py-2.5">
                                    {#if hasActive}
                                        <input
                                            type="checkbox"
                                            checked={selectedStudentIds.includes(
                                                student.id,
                                            )}
                                            onchange={() =>
                                                toggleSelect(student.id)}
                                            aria-label="Seleccionar a {student.full_name}"
                                            class="size-4 border-[#ced4da] text-[#00A09D] focus:ring-[#00A09D]"
                                        />
                                    {/if}
                                </td>
                                <th
                                    scope="row"
                                    class="px-4 py-2.5 font-normal text-[#212529] dark:text-white"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            aria-hidden="true"
                                            class="h-2 w-2 shrink-0 {getQrDot(
                                                hasActive,
                                                student.active_qr_code?.status,
                                            )}"
                                        ></span>
                                        <div
                                            class="size-8 shrink-0 overflow-hidden border border-[#dee2e6] bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800"
                                        >
                                            {#if student.photo_url}
                                                <img
                                                    src={student.photo_url}
                                                    alt={student.full_name}
                                                    class="size-full object-cover"
                                                />
                                            {:else}
                                                <div
                                                    class="flex size-full items-center justify-center text-[11px] font-bold text-[#714B67] dark:text-purple-300"
                                                >
                                                    {student.first_name?.[0] ||
                                                        'A'}
                                                </div>
                                            {/if}
                                        </div>
                                        <div class="min-w-0">
                                            <div
                                                class="flex flex-wrap items-baseline"
                                            >
                                                <Link
                                                    href={qrRoutes.show({
                                                        student: student.id,
                                                    })}
                                                    class="font-semibold text-[#212529] hover:text-[#00A09D] dark:text-white dark:hover:text-teal-400"
                                                >
                                                    {student.full_name}
                                                </Link>
                                                <span
                                                    class="mx-1 text-[#adb5bd]"
                                                >
                                                    ·
                                                </span>
                                                <Link
                                                    href={qrRoutes.show({
                                                        student: student.id,
                                                    })}
                                                    class="font-mono text-xs font-semibold text-[#00A09D] hover:underline dark:text-teal-400"
                                                >
                                                    {student.code}
                                                </Link>
                                            </div>
                                            <p
                                                class="text-xs text-[#6c757d] dark:text-neutral-400"
                                            >
                                                DNI: {student.document_number}
                                            </p>
                                        </div>
                                    </div>
                                </th>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    {#if student.current_enrollment?.classroom?.full_name}
                                        <span
                                            class="inline-flex items-center gap-1.5 border border-[#dee2e6] bg-[#f8f9fa] px-2.5 py-0.5 text-xs text-[#4c4c4c] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                        >
                                            <GraduationCap
                                                class="h-3 w-3 shrink-0 text-[#714B67] dark:text-purple-400"
                                            />
                                            <span>
                                                {student.current_enrollment
                                                    .classroom.full_name}
                                            </span>
                                        </span>
                                    {:else}
                                        <span
                                            class="text-xs italic text-[#8f8f8f]"
                                        >
                                            Sin aula asignada
                                        </span>
                                    {/if}
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    {#if student.current_enrollment?.classroom?.shift?.name}
                                        <span
                                            class="inline-flex items-center gap-1 border border-[#b3e5e4] bg-[#e6f6f5] px-2 py-0.5 text-[11px] font-semibold text-[#007a78] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300"
                                        >
                                            <Clock class="h-3 w-3 shrink-0" />
                                            <span>
                                                {student.current_enrollment
                                                    .classroom.shift.name}
                                            </span>
                                        </span>
                                    {:else}
                                        <span
                                            class="text-xs italic text-[#8f8f8f]"
                                        >
                                            —
                                        </span>
                                    {/if}
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <QrStatusBadge
                                        status={student.active_qr_code?.status}
                                        hasQr={hasActive}
                                    />
                                </td>
                                <td
                                    class="px-4 py-2.5 whitespace-nowrap tabular-nums text-xs text-[#4c4c4c] dark:text-neutral-300"
                                >
                                    {#if student.active_qr_code?.issued_at}
                                        {new Date(
                                            student.active_qr_code.issued_at,
                                        ).toLocaleDateString('es-PE')}
                                    {:else}
                                        <span class="italic text-[#8f8f8f]">
                                            —
                                        </span>
                                    {/if}
                                </td>
                                <td
                                    class="px-4 py-2.5 text-right whitespace-nowrap"
                                >
                                    <QrActions
                                        {student}
                                        onGenerate={openGenerateModal}
                                        onRevoke={openRevokeModal}
                                        onRegenerate={openRegenerateModal}
                                    />
                                </td>
                            </tr>
                        {:else}
                            <tr>
                                <td
                                    colspan="7"
                                    class="px-4 py-12 text-center text-xs text-[#6c757d]"
                                >
                                    No se encontraron alumnos con los criterios
                                    de búsqueda seleccionados.
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Anchored Odoo Footer Pagination -->
    {#if students.links && students.links.length > 3}
        <div
            class="flex shrink-0 items-center justify-between border-t border-[#dee2e6] bg-[#f8f9fa] px-4 py-2 dark:border-neutral-800 dark:bg-neutral-950"
        >
            <span class="text-[12px] text-[#6c757d] dark:text-neutral-400">
                Mostrando {students.from || 0} a {students.to || 0} de {students.total} alumnos
            </span>
            <div class="flex items-center gap-1">
                {#each students.links as link}
                    {#if link.url}
                        <Link
                            href={link.url}
                            class="border px-2.5 py-1 text-[12px] font-medium transition-colors {link.active
                                ? 'border-[#00A09D] bg-[#00A09D] text-white'
                                : 'border-[#ced4da] bg-white text-[#4c4c4c] hover:bg-[#f0f2f5] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300 dark:hover:bg-neutral-800'}"
                        >
                            {@html link.label}
                        </Link>
                    {:else}
                        <span class="px-2 py-1 text-[12px] text-[#adb5bd]">
                            {@html link.label}
                        </span>
                    {/if}
                {/each}
            </div>
        </div>
    {/if}
</div>

<!-- MODAL: Generar QR -->
{#if showGenerateModal && activeStudent}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div
            class="w-full max-w-md border border-[#ced4da] bg-white shadow-xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3.5 dark:border-neutral-800"
            >
                <div class="flex items-center gap-2">
                    <QrCode class="size-4 text-[#00A09D]" />
                    <h3 class="text-[15px] font-semibold text-[#212529] dark:text-white">
                        Generar Identificación QR
                    </h3>
                </div>
                <button
                    type="button"
                    onclick={() => (showGenerateModal = false)}
                    class="text-[#6c757d] hover:text-[#212529] dark:hover:text-white"
                >
                    <X class="size-4" />
                </button>
            </div>

            <div class="space-y-4 p-5">
                <p class="text-[13px] text-[#4c4c4c] dark:text-neutral-300">
                    Se creará un token criptográfico seguro con hash SHA-256 para el alumno seleccionado.
                </p>

                <div
                    class="border border-[#dee2e6] bg-[#f8f9fa] p-3.5 dark:border-neutral-800 dark:bg-neutral-950"
                >
                    <p class="text-[13px] font-semibold text-[#212529] dark:text-white">
                        {activeStudent.full_name}
                    </p>
                    <p class="mt-0.5 text-[12px] text-[#6c757d]">
                        {activeStudent.code} • {activeStudent.current_enrollment?.classroom
                            ?.full_name || 'Sin aula'}
                    </p>
                </div>

                {#if modalError}
                    <p class="text-[12px] font-semibold text-rose-600">{modalError}</p>
                {/if}
            </div>

            <div
                class="flex justify-end gap-2 border-t border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-950"
            >
                <button
                    type="button"
                    onclick={() => (showGenerateModal = false)}
                    class="h-8 border border-[#ced4da] bg-white px-3.5 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f0f2f5] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={modalSubmitting}
                    onclick={confirmGenerate}
                    class="h-8 bg-[#00A09D] px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784] disabled:opacity-50"
                >
                    {modalSubmitting ? 'Generando...' : 'Confirmar y Generar'}
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- MODAL: Revocar QR -->
{#if showRevokeModal && activeStudent}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div
            class="w-full max-w-md border border-[#ced4da] bg-white shadow-xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3.5 dark:border-neutral-800"
            >
                <div class="flex items-center gap-2">
                    <ShieldAlert class="size-4 text-rose-600" />
                    <h3 class="text-[15px] font-semibold text-rose-700 dark:text-rose-400">
                        Revocar Identificación QR
                    </h3>
                </div>
                <button
                    type="button"
                    onclick={() => (showRevokeModal = false)}
                    class="text-[#6c757d] hover:text-[#212529] dark:hover:text-white"
                >
                    <X class="size-4" />
                </button>
            </div>

            <div class="space-y-4 p-5">
                <p class="text-[13px] text-[#4c4c4c] dark:text-neutral-300">
                    Esta acción invalidará el carnet actual de forma permanente.
                </p>

                <div
                    class="border border-[#dee2e6] bg-[#f8f9fa] p-3.5 dark:border-neutral-800 dark:bg-neutral-950"
                >
                    <p class="text-[13px] font-semibold text-[#212529] dark:text-white">
                        {activeStudent.full_name}
                    </p>
                    <p class="mt-0.5 font-mono text-[12px] text-[#6c757d]">
                        {activeStudent.code}
                    </p>
                </div>

                <div>
                    <label
                        for="revoke-reason"
                        class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-[#6c757d]"
                    >
                        Motivo de Revocación (Requerido)
                    </label>
                    <textarea
                        id="revoke-reason"
                        bind:value={modalReason}
                        rows="3"
                        placeholder="Ej. Pérdida física del carnet, deterioro grave, retiro del alumno..."
                        class="w-full border border-[#ced4da] bg-white p-2.5 text-[13px] text-[#212529] focus:border-rose-600 focus:outline-none dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                    ></textarea>
                </div>

                {#if modalError}
                    <p class="text-[12px] font-semibold text-rose-600">{modalError}</p>
                {/if}
            </div>

            <div
                class="flex justify-end gap-2 border-t border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-950"
            >
                <button
                    type="button"
                    onclick={() => (showRevokeModal = false)}
                    class="h-8 border border-[#ced4da] bg-white px-3.5 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f0f2f5] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={modalSubmitting}
                    onclick={confirmRevoke}
                    class="h-8 bg-rose-600 px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-rose-700 disabled:opacity-50"
                >
                    {modalSubmitting ? 'Revocando...' : 'Revocar QR'}
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- MODAL: Regenerar QR -->
{#if showRegenerateModal && activeStudent}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div
            class="w-full max-w-md border border-[#ced4da] bg-white shadow-xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3.5 dark:border-neutral-800"
            >
                <div class="flex items-center gap-2">
                    <RefreshCw class="size-4 text-amber-600" />
                    <h3 class="text-[15px] font-semibold text-amber-800 dark:text-amber-400">
                        Regenerar Código QR
                    </h3>
                </div>
                <button
                    type="button"
                    onclick={() => (showRegenerateModal = false)}
                    class="text-[#6c757d] hover:text-[#212529] dark:hover:text-white"
                >
                    <X class="size-4" />
                </button>
            </div>

            <div class="space-y-4 p-5">
                <p class="text-[13px] text-[#4c4c4c] dark:text-neutral-300">
                    Revoca el QR previo y emite uno completamente nuevo.
                </p>

                <div
                    class="border border-[#dee2e6] bg-[#f8f9fa] p-3.5 dark:border-neutral-800 dark:bg-neutral-950"
                >
                    <p class="text-[13px] font-semibold text-[#212529] dark:text-white">
                        {activeStudent.full_name}
                    </p>
                    <p class="mt-0.5 font-mono text-[12px] text-[#6c757d]">
                        {activeStudent.code}
                    </p>
                </div>

                <div>
                    <label
                        for="regenerate-reason"
                        class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-[#6c757d]"
                    >
                        Motivo de Regeneración (Requerido)
                    </label>
                    <textarea
                        id="regenerate-reason"
                        bind:value={modalReason}
                        rows="3"
                        placeholder="Ej. Carnet extraviado y reemplazado, daño en lámina..."
                        class="w-full border border-[#ced4da] bg-white p-2.5 text-[13px] text-[#212529] focus:border-amber-600 focus:outline-none dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                    ></textarea>
                </div>

                {#if modalError}
                    <p class="text-[12px] font-semibold text-rose-600">{modalError}</p>
                {/if}
            </div>

            <div
                class="flex justify-end gap-2 border-t border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-950"
            >
                <button
                    type="button"
                    onclick={() => (showRegenerateModal = false)}
                    class="h-8 border border-[#ced4da] bg-white px-3.5 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f0f2f5] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={modalSubmitting}
                    onclick={confirmRegenerate}
                    class="h-8 bg-amber-600 px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-amber-700 disabled:opacity-50"
                >
                    {modalSubmitting ? 'Regenerando...' : 'Regenerar QR'}
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- MODAL: QR Emitido con Éxito -->
{#if showSuccessQrModal && issuedQr}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div
            class="w-full max-w-sm border border-[#ced4da] bg-white shadow-xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3.5 dark:border-neutral-800"
            >
                <div class="flex items-center gap-2">
                    <CheckCircle2 class="size-4 text-[#00A09D]" />
                    <h3 class="text-[15px] font-semibold text-[#212529] dark:text-white">
                        Identificación Emitida
                    </h3>
                </div>
                <button
                    type="button"
                    onclick={() => (showSuccessQrModal = false)}
                    class="text-[#6c757d] hover:text-[#212529] dark:hover:text-white"
                >
                    <X class="size-4" />
                </button>
            </div>

            <div class="space-y-4 p-5 text-center">
                <p class="text-[13px] font-semibold text-[#212529] dark:text-white">
                    {issuedQr.student_name}
                </p>

                <QrCodeDisplay
                    qrDataUri={issuedQr.qr_data_uri}
                    studentName={issuedQr.student_name}
                    size="md"
                />
            </div>

            <div
                class="flex flex-col gap-2 border-t border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-950"
            >
                <Link
                    href={qrRoutes.card({ student: issuedQr.student_id })}
                    class="inline-flex h-8 w-full items-center justify-center gap-2 bg-[#00A09D] text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
                >
                    <Printer class="size-3.5" />
                    <span>Ver Carnet Escolar</span>
                </Link>

                <button
                    type="button"
                    onclick={() => (showSuccessQrModal = false)}
                    class="h-8 w-full border border-[#ced4da] bg-white text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f0f2f5] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    Cerrar
                </button>
            </div>
        </div>
    </div>
{/if}

<style>
    .sr-only-status {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip-path: inset(50%);
        white-space: nowrap;
    }

    .sortable-th {
        padding: 0;
    }

    .sort-indicator::before {
        content: '↕';
        font-size: 0.7rem;
        opacity: 0.4;
    }

    th[aria-sort='ascending'] .sort-indicator::before {
        content: '↑';
        opacity: 1;
        color: #00a09d;
    }

    th[aria-sort='descending'] .sort-indicator::before {
        content: '↓';
        opacity: 1;
        color: #00a09d;
    }
</style>
