<script module lang="ts">
    import qrRoutes from '@/routes/qr';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Identificación QR',
                href: qrRoutes.index(),
            },
            {
                title: 'Ficha de Alumno',
                href: '#',
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import FileDown from '@lucide/svelte/icons/file-down';
    import History from '@lucide/svelte/icons/history';
    import Printer from '@lucide/svelte/icons/printer';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import ShieldAlert from '@lucide/svelte/icons/shield-alert';
    import User from '@lucide/svelte/icons/user';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import QrCodeDisplay from '@/components/qr/QrCodeDisplay.svelte';
    import QrStatusBadge from '@/components/qr/QrStatusBadge.svelte';
    import StudentCardPreview from '@/components/qr/StudentCardPreview.svelte';
    import { toUrl } from '@/lib/utils';
    import type { Student, StudentCardData, StudentQrCode } from '@/types';

    let {
        student,
        card = null,
        issuedQr = null,
    }: {
        student: Student & {
            qr_codes: StudentQrCode[];
            active_qr_code?: StudentQrCode | null;
        };
        card?: StudentCardData | null;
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
    const hasActiveQr = $derived(Boolean(student.active_qr_code));
    const hasRevokedHistory = $derived(
        student.qr_codes.some((q) => q.status === 'REVOKED'),
    );

    let activeTab = $state<'card' | 'history'>('card');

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
    let modalReason = $state('');
    let modalSubmitting = $state(false);
    let modalError = $state<string | null>(null);

    function confirmGenerate() {
        modalSubmitting = true;
        modalError = null;

        router.post(
            qrRoutes.generate({ student: student.id }),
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
        if (!modalReason.trim() || modalReason.trim().length < 3) {
            modalError =
                'El motivo de revocación debe tener al menos 3 caracteres.';
            return;
        }

        modalSubmitting = true;
        modalError = null;

        router.post(
            qrRoutes.revoke({ student: student.id }),
            { reason: modalReason },
            {
                onSuccess: () => {
                    showRevokeModal = false;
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
        if (!modalReason.trim() || modalReason.trim().length < 3) {
            modalError =
                'El motivo de regeneración debe tener al menos 3 caracteres.';
            return;
        }

        modalSubmitting = true;
        modalError = null;

        router.post(
            qrRoutes.regenerate({ student: student.id }),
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

<AppHead title="Ficha QR - {student.full_name}" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f0f2f5] dark:bg-neutral-950"
>
    <!-- Odoo 13 Form Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <!-- Breadcrumb row -->
        <div class="flex items-center gap-1.5 pb-2 text-[15px]">
            <Link
                href={qrRoutes.index()}
                class="font-medium text-[#00A09D] hover:text-[#008784] hover:underline dark:text-teal-400"
            >
                Identificaciones QR
            </Link>
            <span class="text-[#adb5bd]">/</span>
            <span class="truncate font-semibold text-[#212529] dark:text-white">
                {student.full_name}
            </span>
        </div>

        <!-- Action Bar + Statusbar -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
                {#if hasActiveQr}
                    <a
                        href={toUrl(qrRoutes.card.pdf({ student: student.id }))}
                        class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-3.5 text-[12px] font-semibold uppercase tracking-wide text-white transition-colors hover:bg-[#008784]"
                    >
                        <FileDown class="size-3.5" />
                        <span>Descargar PDF</span>
                    </a>

                    <Link
                        href={qrRoutes.card({ student: student.id })}
                        class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f8f9fa] hover:text-[#212529] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                    >
                        <Printer class="size-3.5" />
                        <span>Imprimir Carnet</span>
                    </Link>

                    <button
                        type="button"
                        onclick={() => {
                            modalReason = '';
                            modalError = null;
                            showRegenerateModal = true;
                        }}
                        class="inline-flex h-8 items-center gap-1.5 border border-amber-300 bg-amber-50 px-3 text-[12px] font-semibold uppercase tracking-wide text-amber-800 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
                    >
                        <RefreshCw class="size-3.5" />
                        <span>Regenerar</span>
                    </button>

                    <button
                        type="button"
                        onclick={() => {
                            modalReason = '';
                            modalError = null;
                            showRevokeModal = true;
                        }}
                        class="inline-flex h-8 items-center gap-1.5 border border-rose-300 bg-rose-50 px-3 text-[12px] font-semibold uppercase tracking-wide text-rose-700 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300"
                    >
                        <ShieldAlert class="size-3.5" />
                        <span>Revocar</span>
                    </button>
                {:else}
                    <button
                        type="button"
                        onclick={() => {
                            modalError = null;
                            showGenerateModal = true;
                        }}
                        class="inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-3.5 text-[12px] font-semibold uppercase tracking-wide text-white transition-colors hover:bg-[#008784]"
                    >
                        <QrCode class="size-3.5" />
                        <span>Generar Código QR</span>
                    </button>
                {/if}
            </div>

            <!-- Odoo Statusbar Pipeline -->
            <div
                class="flex items-center border border-[#dee2e6] bg-[#f8f9fa] text-[11px] font-semibold uppercase tracking-wider dark:border-neutral-700 dark:bg-neutral-950"
            >
                <span
                    class="px-3 py-1.5 {!hasActiveQr && !hasRevokedHistory
                        ? 'bg-[#714B67] text-white'
                        : 'text-[#6c757d]'}"
                >
                    Sin QR
                </span>
                <span
                    class="border-l border-[#dee2e6] px-3 py-1.5 dark:border-neutral-700 {hasActiveQr
                        ? 'bg-[#00A09D] text-white'
                        : 'text-[#6c757d]'}"
                >
                    Activo
                </span>
                <span
                    class="border-l border-[#dee2e6] px-3 py-1.5 dark:border-neutral-700 {!hasActiveQr &&
                    hasRevokedHistory
                        ? 'bg-rose-600 text-white'
                        : 'text-[#6c757d]'}"
                >
                    Revocado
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

    <!-- Scrollable Odoo Form Sheet -->
    <div class="min-h-0 flex-1 overflow-y-auto p-4 md:p-6">
        <div
            class="mx-auto max-w-5xl border border-[#ced4da] bg-white shadow-xs dark:border-neutral-800 dark:bg-neutral-900"
        >
            <!-- oe_button_box -->
            <div
                class="flex justify-end border-b border-[#eceef0] dark:border-neutral-800"
            >
                <button
                    type="button"
                    onclick={() => (activeTab = 'history')}
                    class="flex items-center gap-2.5 border-l border-[#dee2e6] px-4 py-2 text-left transition-colors hover:bg-[#f8f9fa] dark:border-neutral-800 dark:hover:bg-neutral-800"
                >
                    <History class="size-4 text-[#714B67] dark:text-purple-400" />
                    <div>
                        <div class="text-[13px] font-bold text-[#212529] dark:text-white">
                            {student.qr_codes.length}
                        </div>
                        <div class="text-[11px] text-[#6c757d]">Emisiones QR</div>
                    </div>
                </button>
            </div>

            <!-- Form Header: Photo + Identity + Key/Value Fields -->
            <div class="p-6">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                    <div
                        class="size-24 shrink-0 overflow-hidden border border-[#ced4da] bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800"
                    >
                        {#if student.photo_url}
                            <img
                                src={student.photo_url}
                                alt={student.full_name}
                                class="size-full object-cover"
                            />
                        {:else}
                            <div
                                class="flex size-full flex-col items-center justify-center text-[#6c757d]"
                            >
                                <User class="size-8" />
                                <span class="mt-1 text-[10px] font-semibold uppercase text-amber-700">
                                    Sin foto
                                </span>
                            </div>
                        {/if}
                    </div>

                    <div class="min-w-0 flex-1 space-y-4">
                        <div class="flex flex-wrap items-center gap-3">
                            <h1
                                class="text-2xl font-bold tracking-tight text-[#212529] dark:text-white"
                            >
                                {student.full_name}
                            </h1>
                            <QrStatusBadge
                                status={student.active_qr_code?.status}
                                hasQr={hasActiveQr}
                            />
                        </div>

                        <!-- Odoo 2-column field group -->
                        <div
                            class="grid grid-cols-1 gap-x-8 gap-y-2 border-t border-[#eceef0] pt-4 text-[13px] sm:grid-cols-2 dark:border-neutral-800"
                        >
                            <div class="flex items-baseline gap-3">
                                <span class="w-32 shrink-0 font-semibold text-[#4c4c4c] dark:text-neutral-400">
                                    Código Escolar
                                </span>
                                <span class="font-mono font-semibold text-[#212529] dark:text-white">
                                    {student.code}
                                </span>
                            </div>
                            <div class="flex items-baseline gap-3">
                                <span class="w-32 shrink-0 font-semibold text-[#4c4c4c] dark:text-neutral-400">
                                    Documento (DNI)
                                </span>
                                <span class="text-[#212529] dark:text-white">
                                    {student.document_number}
                                </span>
                            </div>
                            <div class="flex items-baseline gap-3">
                                <span class="w-32 shrink-0 font-semibold text-[#4c4c4c] dark:text-neutral-400">
                                    Aula Actual
                                </span>
                                <span class="text-[#212529] dark:text-white">
                                    {student.current_enrollment?.classroom?.full_name ||
                                        'Sin aula asignada'}
                                </span>
                            </div>
                            <div class="flex items-baseline gap-3">
                                <span class="w-32 shrink-0 font-semibold text-[#4c4c4c] dark:text-neutral-400">
                                    Turno Escolar
                                </span>
                                <span class="font-semibold text-[#007a78] dark:text-teal-400">
                                    {student.current_enrollment?.classroom?.shift?.name ||
                                        '—'}
                                </span>
                            </div>
                            <div class="flex items-baseline gap-3">
                                <span class="w-32 shrink-0 font-semibold text-[#4c4c4c] dark:text-neutral-400">
                                    Fecha Emisión
                                </span>
                                <span class="text-[#212529] dark:text-white">
                                    {student.active_qr_code?.issued_at
                                        ? new Date(
                                              student.active_qr_code.issued_at,
                                          ).toLocaleString('es-PE')
                                        : 'No emitido'}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Odoo Notebook Tabs -->
            <div class="border-t border-[#dee2e6] dark:border-neutral-800">
                <div
                    class="flex border-b border-[#dee2e6] bg-[#f8f9fa] px-6 dark:border-neutral-800 dark:bg-neutral-950"
                >
                    <button
                        type="button"
                        onclick={() => (activeTab = 'card')}
                        class="-mb-px border-b-2 px-4 py-2.5 text-[13px] font-semibold transition-colors {activeTab ===
                        'card'
                            ? 'border-[#00A09D] bg-white text-[#00A09D] dark:bg-neutral-900 dark:text-teal-400'
                            : 'border-transparent text-[#6c757d] hover:text-[#212529] dark:hover:text-white'}"
                    >
                        Carnet y Código QR
                    </button>
                    <button
                        type="button"
                        onclick={() => (activeTab = 'history')}
                        class="-mb-px border-b-2 px-4 py-2.5 text-[13px] font-semibold transition-colors {activeTab ===
                        'history'
                            ? 'border-[#00A09D] bg-white text-[#00A09D] dark:bg-neutral-900 dark:text-teal-400'
                            : 'border-transparent text-[#6c757d] hover:text-[#212529] dark:hover:text-white'}"
                    >
                        Historial de Identificaciones ({student.qr_codes.length})
                    </button>
                </div>

                {#if activeTab === 'card'}
                    <div class="p-6">
                        {#if hasActiveQr && card}
                            <div class="grid grid-cols-1 gap-8 lg:grid-cols-2">
                                <!-- Physical Card Preview -->
                                <div class="flex flex-col items-center space-y-3">
                                    <h3
                                        class="w-full border-b border-[#eceef0] pb-1.5 text-[12px] font-bold uppercase tracking-wider text-[#714B67] dark:border-neutral-800 dark:text-purple-400"
                                    >
                                        Vista Previa del Carnet (CR-80)
                                    </h3>
                                    <div
                                        class="flex w-full justify-center border border-[#dee2e6] bg-[#f8f9fa] p-6 dark:border-neutral-800 dark:bg-neutral-950"
                                    >
                                        <StudentCardPreview {card} scale={0.95} />
                                    </div>
                                </div>

                                <!-- QR Code & Crypto Details -->
                                <div class="flex flex-col space-y-4">
                                    <h3
                                        class="border-b border-[#eceef0] pb-1.5 text-[12px] font-bold uppercase tracking-wider text-[#714B67] dark:border-neutral-800 dark:text-purple-400"
                                    >
                                        Código QR Criptográfico
                                    </h3>

                                    <div
                                        class="flex flex-col items-center border border-[#dee2e6] bg-[#f8f9fa] p-6 dark:border-neutral-800 dark:bg-neutral-950"
                                    >
                                        <QrCodeDisplay
                                            qrDataUri={card.qr_base64 ?? ''}
                                            studentName={student.full_name}
                                            studentCode={student.code}
                                            size="md"
                                        />
                                    </div>

                                    <div
                                        class="space-y-1.5 border border-[#dee2e6] bg-white p-3.5 text-[12px] dark:border-neutral-800 dark:bg-neutral-950"
                                    >
                                        <div class="flex justify-between">
                                            <span class="text-[#6c757d]">Emitido por:</span>
                                            <span class="font-semibold text-[#212529] dark:text-white">
                                                {student.active_qr_code?.creator?.name || 'Sistema'}
                                            </span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-[#6c757d]">Estado actual:</span>
                                            <span class="font-semibold text-[#00A09D]">Vigente</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        {:else}
                            <div
                                class="flex flex-col items-center justify-center border border-dashed border-[#ced4da] bg-[#f8f9fa] px-6 py-12 text-center dark:border-neutral-700 dark:bg-neutral-950"
                            >
                                <QrCode class="size-10 text-[#adb5bd]" />
                                <h3
                                    class="mt-3 text-[15px] font-semibold text-[#212529] dark:text-white"
                                >
                                    Este alumno no cuenta con un código QR activo
                                </h3>
                                <p class="mt-1 max-w-md text-[13px] text-[#6c757d]">
                                    Genera una identificación QR criptográfica para habilitar el control de asistencia y la emisión del carnet escolar.
                                </p>
                                <button
                                    type="button"
                                    onclick={() => {
                                        modalError = null;
                                        showGenerateModal = true;
                                    }}
                                    class="mt-4 inline-flex h-8 items-center gap-1.5 bg-[#00A09D] px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
                                >
                                    <QrCode class="size-3.5" />
                                    <span>Generar Código QR</span>
                                </button>
                            </div>
                        {/if}
                    </div>
                {:else}
                    <!-- History Table -->
                    <div class="overflow-x-auto">
                        <table
                            class="w-full min-w-[640px] border-collapse text-left text-[13px]"
                        >
                            <thead class="sticky top-0 z-10">
                                <tr
                                    class="border-b border-[#dee2e6] bg-[#f8f9fa] text-[12px] font-bold text-[#4c4c4c] dark:border-neutral-800 dark:bg-neutral-800/80 dark:text-neutral-200"
                                >
                                    <th scope="col" class="px-4 py-2.5 font-bold">
                                        Estado
                                    </th>
                                    <th scope="col" class="px-4 py-2.5 font-bold">
                                        Fecha de Emisión
                                    </th>
                                    <th scope="col" class="px-4 py-2.5 font-bold">
                                        Emitido por
                                    </th>
                                    <th scope="col" class="px-4 py-2.5 font-bold">
                                        Fecha Revocación
                                    </th>
                                    <th scope="col" class="px-4 py-2.5 font-bold">
                                        Revocado por
                                    </th>
                                    <th scope="col" class="px-4 py-2.5 font-bold">
                                        Motivo de Revocación
                                    </th>
                                </tr>
                            </thead>
                            <tbody
                                class="divide-y divide-[#eceef0] dark:divide-neutral-800"
                            >
                                {#each student.qr_codes as item (item.id)}
                                    <tr
                                        class="even:bg-[#fcfcfc] hover:bg-[#eef7f7]/60 dark:even:bg-neutral-900/60 dark:hover:bg-neutral-800/50"
                                    >
                                        <td class="px-4 py-2.5 whitespace-nowrap">
                                            <QrStatusBadge status={item.status} />
                                        </td>
                                        <td
                                            class="px-4 py-2.5 whitespace-nowrap tabular-nums text-xs text-[#4c4c4c] dark:text-neutral-300"
                                        >
                                            {new Date(
                                                item.issued_at,
                                            ).toLocaleString('es-PE')}
                                        </td>
                                        <td
                                            class="px-4 py-2.5 whitespace-nowrap text-xs text-[#6c757d]"
                                        >
                                            {item.creator?.name || 'Sistema'}
                                        </td>
                                        <td
                                            class="px-4 py-2.5 whitespace-nowrap tabular-nums text-xs text-[#4c4c4c] dark:text-neutral-300"
                                        >
                                            {item.revoked_at
                                                ? new Date(
                                                      item.revoked_at,
                                                  ).toLocaleString('es-PE')
                                                : '—'}
                                        </td>
                                        <td
                                            class="px-4 py-2.5 whitespace-nowrap text-xs text-[#6c757d]"
                                        >
                                            {item.revoker?.name || '—'}
                                        </td>
                                        <td
                                            class="px-4 py-2.5 text-xs font-medium text-[#212529] dark:text-neutral-200"
                                        >
                                            {item.revocation_reason || '—'}
                                        </td>
                                    </tr>
                                {:else}
                                    <tr>
                                        <td
                                            colspan="6"
                                            class="px-4 py-12 text-center text-xs text-[#6c757d]"
                                        >
                                            No hay registros históricos de
                                            identificaciones para este alumno.
                                        </td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </div>
                {/if}
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Generar QR -->
{#if showGenerateModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div
            class="w-full max-w-md border border-[#ced4da] bg-white shadow-xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3.5 dark:border-neutral-800"
            >
                <h3 class="text-[15px] font-semibold text-[#212529] dark:text-white">
                    Generar Identificación QR
                </h3>
                <button
                    type="button"
                    onclick={() => (showGenerateModal = false)}
                    class="text-[#6c757d] hover:text-[#212529]"
                >
                    <X class="size-4" />
                </button>
            </div>
            <div class="space-y-3 p-5">
                <p class="text-[13px] text-[#4c4c4c] dark:text-neutral-300">
                    ¿Deseas generar el código QR criptográfico seguro para <strong>{student.full_name}</strong>?
                </p>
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
                    class="h-8 border border-[#ced4da] bg-white px-3.5 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f0f2f5]"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={modalSubmitting}
                    onclick={confirmGenerate}
                    class="h-8 bg-[#00A09D] px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784] disabled:opacity-50"
                >
                    {modalSubmitting ? 'Generando...' : 'Confirmar'}
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- MODAL: Revocar QR -->
{#if showRevokeModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div
            class="w-full max-w-md border border-[#ced4da] bg-white shadow-xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3.5 dark:border-neutral-800"
            >
                <h3 class="text-[15px] font-semibold text-rose-700 dark:text-rose-400">
                    Revocar Identificación QR
                </h3>
                <button
                    type="button"
                    onclick={() => (showRevokeModal = false)}
                    class="text-[#6c757d] hover:text-[#212529]"
                >
                    <X class="size-4" />
                </button>
            </div>
            <div class="space-y-3 p-5">
                <p class="text-[13px] text-[#4c4c4c] dark:text-neutral-300">
                    Ingresa el motivo obligatorio para la revocación:
                </p>
                <textarea
                    bind:value={modalReason}
                    rows="3"
                    placeholder="Motivo de revocación..."
                    class="w-full border border-[#ced4da] bg-white p-2.5 text-[13px] focus:border-rose-600 focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
                ></textarea>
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
                    class="h-8 border border-[#ced4da] bg-white px-3.5 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f0f2f5]"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={modalSubmitting}
                    onclick={confirmRevoke}
                    class="h-8 bg-rose-600 px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-rose-700 disabled:opacity-50"
                >
                    {modalSubmitting ? 'Revocando...' : 'Confirmar Revocación'}
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- MODAL: Regenerar QR -->
{#if showRegenerateModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div
            class="w-full max-w-md border border-[#ced4da] bg-white shadow-xl dark:border-neutral-700 dark:bg-neutral-900"
        >
            <div
                class="flex items-center justify-between border-b border-[#dee2e6] px-5 py-3.5 dark:border-neutral-800"
            >
                <h3 class="text-[15px] font-semibold text-amber-800 dark:text-amber-400">
                    Regenerar Código QR
                </h3>
                <button
                    type="button"
                    onclick={() => (showRegenerateModal = false)}
                    class="text-[#6c757d] hover:text-[#212529]"
                >
                    <X class="size-4" />
                </button>
            </div>
            <div class="space-y-3 p-5">
                <p class="text-[13px] text-[#4c4c4c] dark:text-neutral-300">
                    Esta acción revocará la identificación actual y generará un nuevo token criptográfico.
                </p>
                <textarea
                    bind:value={modalReason}
                    rows="3"
                    placeholder="Motivo de la regeneración..."
                    class="w-full border border-[#ced4da] bg-white p-2.5 text-[13px] focus:border-amber-600 focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
                ></textarea>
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
                    class="h-8 border border-[#ced4da] bg-white px-3.5 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f0f2f5]"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={modalSubmitting}
                    onclick={confirmRegenerate}
                    class="h-8 bg-amber-600 px-4 text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-amber-700 disabled:opacity-50"
                >
                    {modalSubmitting ? 'Regenerando...' : 'Confirmar Regeneración'}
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
                    class="text-[#6c757d] hover:text-[#212529]"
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
                class="border-t border-[#dee2e6] bg-[#f8f9fa] px-5 py-3 dark:border-neutral-800 dark:bg-neutral-950"
            >
                <button
                    type="button"
                    onclick={() => (showSuccessQrModal = false)}
                    class="h-8 w-full bg-[#00A09D] text-[12px] font-semibold uppercase tracking-wide text-white hover:bg-[#008784]"
                >
                    Aceptar
                </button>
            </div>
        </div>
    </div>
{/if}
