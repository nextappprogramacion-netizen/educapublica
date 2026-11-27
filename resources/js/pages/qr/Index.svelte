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
    import Download from '@lucide/svelte/icons/download';
    import FileDown from '@lucide/svelte/icons/file-down';
    import History from '@lucide/svelte/icons/history';
    import Layers from '@lucide/svelte/icons/layers';
    import Printer from '@lucide/svelte/icons/printer';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import ShieldAlert from '@lucide/svelte/icons/shield-alert';
    import Users from '@lucide/svelte/icons/users';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import QrActions from '@/components/qr/QrActions.svelte';
    import QrCodeDisplay from '@/components/qr/QrCodeDisplay.svelte';
    import QrFilters from '@/components/qr/QrFilters.svelte';
    import QrStatusBadge from '@/components/qr/QrStatusBadge.svelte';
    import type { EducationalLevel, Classroom, SchoolYear, PaginatedData, Student, QrMetrics, StudentQrCode } from '@/types';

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

    const flash = $derived(page.props.flash as { success?: string; error?: string } | undefined);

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

    function toggleSelectAll() {
        if (selectedStudentIds.length === students.data.length) {
            selectedStudentIds = [];
        } else {
            selectedStudentIds = students.data
                .filter(s => Boolean(s.active_qr_code))
                .map(s => s.id);
        }
    }

    function toggleSelect(id: number) {
        if (selectedStudentIds.includes(id)) {
            selectedStudentIds = selectedStudentIds.filter(x => x !== id);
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
                    modalError = Object.values(errors)[0] as string || 'Error al generar código QR.';
                },
                onFinish: () => {
                    modalSubmitting = false;
                },
            }
        );
    }

    function confirmRevoke() {
        if (!activeStudent) return;
        if (!modalReason.trim() || modalReason.trim().length < 3) {
            modalError = 'El motivo de revocación debe tener al menos 3 caracteres.';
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
                    modalError = Object.values(errors)[0] as string || 'Error al revocar código QR.';
                },
                onFinish: () => {
                    modalSubmitting = false;
                },
            }
        );
    }

    function confirmRegenerate() {
        if (!activeStudent) return;
        if (!modalReason.trim() || modalReason.trim().length < 3) {
            modalError = 'El motivo de regeneración debe tener al menos 3 caracteres.';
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
                    modalError = Object.values(errors)[0] as string || 'Error al regenerar código QR.';
                },
                onFinish: () => {
                    modalSubmitting = false;
                },
            }
        );
    }
</script>

<AppHead title="Identificación QR - Carnets Escolares" />

<div class="space-y-6 p-4 sm:p-6 lg:p-8">
    <!-- Header banner -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="flex size-9 items-center justify-center rounded-xl bg-blue-600 text-white shadow-xs">
                    <QrCode class="size-5" />
                </span>
                <h1 class="text-2xl font-black tracking-tight text-neutral-900 dark:text-white">
                    Identificación QR y Carnets Escolares
                </h1>
            </div>
            <p class="mt-1 text-sm text-neutral-500">
                Emisión de identificadores QR criptográficos, diseño y descarga de carnets escolares.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <Link
                href={qrRoutes.bulk.create()}
                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-2xs transition-colors hover:bg-blue-700"
            >
                <Layers class="size-4" />
                <span>Emisión Masiva</span>
            </Link>

            <Link
                href={qrRoutes.batches.index()}
                class="inline-flex items-center gap-2 rounded-xl border border-neutral-200 bg-white px-3.5 py-2.5 text-xs font-bold text-neutral-700 shadow-2xs hover:bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300 dark:hover:bg-neutral-800"
            >
                <CheckCircle2 class="size-4 text-emerald-600" />
                <span>Lotes</span>
            </Link>

            <Link
                href={qrRoutes.history()}
                class="inline-flex items-center gap-2 rounded-xl border border-neutral-200 bg-white px-3.5 py-2.5 text-xs font-bold text-neutral-700 shadow-2xs hover:bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300 dark:hover:bg-neutral-800"
            >
                <History class="size-4" />
                <span>Historial</span>
            </Link>
        </div>
    </div>

    <!-- Metrics Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Total Active Students -->
        <div class="flex items-center gap-4 rounded-2xl border border-neutral-200/80 bg-white p-5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400">
                <Users class="size-6" />
            </div>
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-neutral-400">Total Alumnos</span>
                <p class="text-2xl font-black text-neutral-900 dark:text-white">{metrics.total_students}</p>
            </div>
        </div>

        <!-- With Active QR -->
        <div class="flex items-center gap-4 rounded-2xl border border-neutral-200/80 bg-white p-5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                <CheckCircle2 class="size-6" />
            </div>
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-neutral-400">Con QR Activo</span>
                <p class="text-2xl font-black text-emerald-600 dark:text-emerald-400">{metrics.with_active_qr}</p>
            </div>
        </div>

        <!-- Without QR -->
        <div class="flex items-center gap-4 rounded-2xl border border-neutral-200/80 bg-white p-5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                <QrCode class="size-6" />
            </div>
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-neutral-400">Sin QR Activo</span>
                <p class="text-2xl font-black text-amber-600 dark:text-amber-400">{metrics.without_qr}</p>
            </div>
        </div>

        <!-- Revoked QRs -->
        <div class="flex items-center gap-4 rounded-2xl border border-neutral-200/80 bg-white p-5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400">
                <ShieldAlert class="size-6" />
            </div>
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-neutral-400">QR Revocados</span>
                <p class="text-2xl font-black text-rose-600 dark:text-rose-400">{metrics.revoked_count}</p>
            </div>
        </div>
    </div>

    <!-- Flash notifications -->
    {#if flash?.success}
        <div class="flex items-center gap-3 rounded-2xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-2xs dark:bg-emerald-950/40 dark:text-emerald-300">
            <CheckCircle2 class="size-5 shrink-0 text-emerald-600" />
            <span>{flash.success}</span>
        </div>
    {/if}

    {#if flash?.error}
        <div class="flex items-center gap-3 rounded-2xl bg-rose-50 p-4 text-sm font-medium text-rose-800 shadow-2xs dark:bg-rose-950/40 dark:text-rose-300">
            <AlertCircle class="size-5 shrink-0 text-rose-600" />
            <span>{flash.error}</span>
        </div>
    {/if}

    <!-- Search & Filters -->
    <QrFilters {filters} {formData} />

    <!-- Table of Students -->
    <div class="space-y-4">
        <!-- Multi-select action bar -->
        {#if selectedStudentIds.length > 0}
            <div class="flex items-center justify-between rounded-2xl bg-blue-50 px-4 py-3 text-sm text-blue-900 dark:bg-blue-950/60 dark:text-blue-200">
                <span class="font-semibold">{selectedStudentIds.length} alumnos seleccionados con QR activo</span>
                <a
                    href={`${qrRoutes.export.cards()}?student_ids=${selectedStudentIds.join(',')}`}
                    class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-2xs hover:bg-blue-700"
                >
                    <FileDown class="size-3.5" />
                    Descargar Carnets PDF ({selectedStudentIds.length})
                </a>
            </div>
        {/if}

        <div class="overflow-x-auto rounded-2xl border border-neutral-200/80 bg-white shadow-2xs dark:border-neutral-800 dark:bg-neutral-900">
            <table class="w-full text-left text-sm text-neutral-600 dark:text-neutral-300">
                <thead class="border-b border-neutral-200/80 bg-neutral-50/50 text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:border-neutral-800 dark:bg-neutral-950/50 dark:text-neutral-400">
                    <tr>
                        <th class="w-10 px-4 py-3.5">
                            <input
                                type="checkbox"
                                checked={selectedStudentIds.length > 0 && selectedStudentIds.length === students.data.filter(s => Boolean(s.active_qr_code)).length}
                                onchange={toggleSelectAll}
                                class="size-4 rounded-md border-neutral-300 text-blue-600 focus:ring-blue-500"
                            />
                        </th>
                        <th class="px-4 py-3.5">Alumno</th>
                        <th class="px-4 py-3.5">Código</th>
                        <th class="px-4 py-3.5">Nivel / Aula</th>
                        <th class="px-4 py-3.5">Estado QR</th>
                        <th class="px-4 py-3.5">Emisión</th>
                        <th class="px-4 py-3.5 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200/70 dark:divide-neutral-800">
                    {#if students.data.length === 0}
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-sm text-neutral-400">
                                No se encontraron alumnos con los criterios de búsqueda seleccionados.
                            </td>
                        </tr>
                    {:else}
                        {#each students.data as student (student.id)}
                            {@const hasActive = Boolean(student.active_qr_code)}
                            <tr class="hover:bg-neutral-50/50 transition-colors dark:hover:bg-neutral-800/50">
                                <td class="px-4 py-3.5">
                                    {#if hasActive}
                                        <input
                                            type="checkbox"
                                            checked={selectedStudentIds.includes(student.id)}
                                            onchange={() => toggleSelect(student.id)}
                                            class="size-4 rounded-md border-neutral-300 text-blue-600 focus:ring-blue-500"
                                        />
                                    {/if}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="size-9 shrink-0 overflow-hidden rounded-full border border-neutral-200 bg-neutral-100 dark:border-neutral-800 dark:bg-neutral-800">
                                            {#if student.photo_url}
                                                <img src={student.photo_url} alt={student.full_name} class="size-full object-cover" />
                                            {:else}
                                                <div class="flex size-full items-center justify-center text-xs font-bold text-neutral-400">
                                                    {student.first_name[0] || 'A'}
                                                </div>
                                            {/if}
                                        </div>
                                        <div>
                                            <Link
                                                href={qrRoutes.show({ student: student.id })}
                                                class="font-bold text-neutral-900 hover:text-blue-600 dark:text-white dark:hover:text-blue-400"
                                            >
                                                {student.full_name}
                                            </Link>
                                            <p class="text-xs text-neutral-400">DNI: {student.document_number}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 font-mono text-xs font-bold text-neutral-700 dark:text-neutral-300">
                                    {student.code}
                                </td>
                                <td class="px-4 py-3.5 text-xs text-neutral-600 dark:text-neutral-400">
                                    {student.current_enrollment?.classroom?.full_name || 'Sin aula asignada'}
                                </td>
                                <td class="px-4 py-3.5">
                                    <QrStatusBadge
                                        status={student.active_qr_code?.status}
                                        hasQr={hasActive}
                                    />
                                </td>
                                <td class="px-4 py-3.5 text-xs text-neutral-500">
                                    {#if student.active_qr_code?.issued_at}
                                        {new Date(student.active_qr_code.issued_at).toLocaleDateString()}
                                    {:else}
                                        -
                                    {/if}
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <QrActions
                                        {student}
                                        onGenerate={openGenerateModal}
                                        onRevoke={openRevokeModal}
                                        onRegenerate={openRegenerateModal}
                                    />
                                </td>
                            </tr>
                        {/each}
                    {/if}
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        {#if students.links && students.links.length > 3}
            <div class="flex items-center justify-between rounded-2xl border border-neutral-200/80 bg-white px-4 py-3 dark:border-neutral-800 dark:bg-neutral-900">
                <span class="text-xs text-neutral-500">
                    Mostrando {students.from || 0} a {students.to || 0} de {students.total} alumnos
                </span>
                <div class="flex gap-1">
                    {#each students.links as link}
                        {#if link.url}
                            <Link
                                href={link.url}
                                class="rounded-lg px-3 py-1 text-xs font-semibold {link.active
                                    ? 'bg-blue-600 text-white'
                                    : 'border border-neutral-200 hover:bg-neutral-50 text-neutral-700 dark:border-neutral-800 dark:text-neutral-300 dark:hover:bg-neutral-800'}"
                            >
                                {@html link.label}
                            </Link>
                        {:else}
                            <span class="px-2 py-1 text-xs text-neutral-400">{@html link.label}</span>
                        {/if}
                    {/each}
                </div>
            </div>
        {/if}
    </div>
</div>

<!-- MODAL: Generar QR -->
{#if showGenerateModal && activeStudent}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md space-y-4 rounded-3xl bg-white p-6 shadow-2xl dark:bg-neutral-900">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="text-lg font-bold text-neutral-900 dark:text-white">Generar Identificación QR</h3>
                    <p class="text-xs text-neutral-500">Se creará un token criptográfico seguro para el alumno.</p>
                </div>
                <button type="button" onclick={() => (showGenerateModal = false)} class="text-neutral-400 hover:text-neutral-600">
                    <X class="size-5" />
                </button>
            </div>

            <div class="rounded-2xl bg-neutral-50 p-4 dark:bg-neutral-950">
                <p class="text-sm font-bold text-neutral-900 dark:text-white">{activeStudent.full_name}</p>
                <p class="text-xs text-neutral-500">{activeStudent.code} • {activeStudent.current_enrollment?.classroom?.full_name || 'Sin aula'}</p>
            </div>

            {#if modalError}
                <p class="text-xs font-semibold text-rose-600">{modalError}</p>
            {/if}

            <div class="flex justify-end gap-2 pt-2">
                <button
                    type="button"
                    onclick={() => (showGenerateModal = false)}
                    class="rounded-xl border border-neutral-200 px-4 py-2 text-xs font-bold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-800 dark:text-neutral-300"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={modalSubmitting}
                    onclick={confirmGenerate}
                    class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white shadow-2xs hover:bg-blue-700 disabled:opacity-50"
                >
                    {modalSubmitting ? 'Generando...' : 'Confirmar y Generar'}
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- MODAL: Revocar QR -->
{#if showRevokeModal && activeStudent}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md space-y-4 rounded-3xl bg-white p-6 shadow-2xl dark:bg-neutral-900">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="flex size-8 items-center justify-center rounded-xl bg-rose-100 text-rose-600 dark:bg-rose-950 dark:text-rose-400">
                        <ShieldAlert class="size-4" />
                    </span>
                    <div>
                        <h3 class="text-lg font-bold text-rose-700 dark:text-rose-400">Revocar Identificación QR</h3>
                        <p class="text-xs text-neutral-500">Esta acción invalidará el carnet actual de forma permanente.</p>
                    </div>
                </div>
                <button type="button" onclick={() => (showRevokeModal = false)} class="text-neutral-400 hover:text-neutral-600">
                    <X class="size-5" />
                </button>
            </div>

            <div class="rounded-2xl bg-neutral-50 p-4 dark:bg-neutral-950">
                <p class="text-sm font-bold text-neutral-900 dark:text-white">{activeStudent.full_name}</p>
                <p class="text-xs text-neutral-500">{activeStudent.code}</p>
            </div>

            <div>
                <label for="revoke-reason" class="block text-xs font-bold uppercase tracking-wider text-neutral-500 mb-1.5">
                    Motivo de Revocación (Requerido)
                </label>
                <textarea
                    id="revoke-reason"
                    bind:value={modalReason}
                    rows="3"
                    placeholder="Ej. Pérdida física del carnet, deterioro grave, retiro del alumno..."
                    class="w-full rounded-xl border border-neutral-200 bg-neutral-50/50 p-3 text-sm text-neutral-900 focus:border-rose-500 focus:bg-white focus:outline-none dark:border-neutral-800 dark:bg-neutral-950 dark:text-white"
                ></textarea>
            </div>

            {#if modalError}
                <p class="text-xs font-semibold text-rose-600">{modalError}</p>
            {/if}

            <div class="flex justify-end gap-2 pt-2">
                <button
                    type="button"
                    onclick={() => (showRevokeModal = false)}
                    class="rounded-xl border border-neutral-200 px-4 py-2 text-xs font-bold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-800 dark:text-neutral-300"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={modalSubmitting}
                    onclick={confirmRevoke}
                    class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white shadow-2xs hover:bg-rose-700 disabled:opacity-50"
                >
                    {modalSubmitting ? 'Revocando...' : 'Revocar QR'}
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- MODAL: Regenerar QR -->
{#if showRegenerateModal && activeStudent}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md space-y-4 rounded-3xl bg-white p-6 shadow-2xl dark:bg-neutral-900">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <span class="flex size-8 items-center justify-center rounded-xl bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-400">
                        <RefreshCw class="size-4" />
                    </span>
                    <div>
                        <h3 class="text-lg font-bold text-amber-700 dark:text-amber-400">Regenerar Código QR</h3>
                        <p class="text-xs text-neutral-500">Revoca el QR previo y emite uno completamente nuevo.</p>
                    </div>
                </div>
                <button type="button" onclick={() => (showRegenerateModal = false)} class="text-neutral-400 hover:text-neutral-600">
                    <X class="size-5" />
                </button>
            </div>

            <div class="rounded-2xl bg-neutral-50 p-4 dark:bg-neutral-950">
                <p class="text-sm font-bold text-neutral-900 dark:text-white">{activeStudent.full_name}</p>
                <p class="text-xs text-neutral-500">{activeStudent.code}</p>
            </div>

            <div>
                <label for="regenerate-reason" class="block text-xs font-bold uppercase tracking-wider text-neutral-500 mb-1.5">
                    Motivo de Regeneración (Requerido)
                </label>
                <textarea
                    id="regenerate-reason"
                    bind:value={modalReason}
                    rows="3"
                    placeholder="Ej. Carnet extraviado y reemplazado, daño en lámina..."
                    class="w-full rounded-xl border border-neutral-200 bg-neutral-50/50 p-3 text-sm text-neutral-900 focus:border-amber-500 focus:bg-white focus:outline-none dark:border-neutral-800 dark:bg-neutral-950 dark:text-white"
                ></textarea>
            </div>

            {#if modalError}
                <p class="text-xs font-semibold text-rose-600">{modalError}</p>
            {/if}

            <div class="flex justify-end gap-2 pt-2">
                <button
                    type="button"
                    onclick={() => (showRegenerateModal = false)}
                    class="rounded-xl border border-neutral-200 px-4 py-2 text-xs font-bold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-800 dark:text-neutral-300"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={modalSubmitting}
                    onclick={confirmRegenerate}
                    class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white shadow-2xs hover:bg-amber-700 disabled:opacity-50"
                >
                    {modalSubmitting ? 'Regenerando...' : 'Regenerar QR'}
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- MODAL: QR Emitido con Éxito -->
{#if showSuccessQrModal && issuedQr}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-sm space-y-4 rounded-3xl bg-white p-6 text-center shadow-2xl dark:bg-neutral-900">
            <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400">
                <CheckCircle2 class="size-6" />
            </div>

            <div>
                <h3 class="text-lg font-bold text-neutral-900 dark:text-white">¡Identificación Emitida!</h3>
                <p class="text-xs text-neutral-500">{issuedQr.student_name}</p>
            </div>

            <QrCodeDisplay qrDataUri={issuedQr.qr_data_uri} studentName={issuedQr.student_name} size="md" />

            <div class="flex flex-col gap-2 pt-2">
                <Link
                    href={qrRoutes.card({ student: issuedQr.student_id })}
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 py-2.5 text-xs font-bold text-white shadow-2xs hover:bg-blue-700"
                >
                    <Printer class="size-4" />
                    <span>Ver Carnet Escolar</span>
                </Link>

                <button
                    type="button"
                    onclick={() => (showSuccessQrModal = false)}
                    class="w-full rounded-xl border border-neutral-200 py-2 text-xs font-bold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-800 dark:text-neutral-300"
                >
                    Cerrar
                </button>
            </div>
        </div>
    </div>
{/if}
