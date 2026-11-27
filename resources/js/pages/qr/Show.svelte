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
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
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

    const flash = $derived(page.props.flash as { success?: string; error?: string } | undefined);
    const hasActiveQr = $derived(Boolean(student.active_qr_code));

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
                    modalError = Object.values(errors)[0] as string || 'Error al generar código QR.';
                },
                onFinish: () => {
                    modalSubmitting = false;
                },
            }
        );
    }

    function confirmRevoke() {
        if (!modalReason.trim() || modalReason.trim().length < 3) {
            modalError = 'El motivo de revocación debe tener al menos 3 caracteres.';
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
                    modalError = Object.values(errors)[0] as string || 'Error al revocar código QR.';
                },
                onFinish: () => {
                    modalSubmitting = false;
                },
            }
        );
    }

    function confirmRegenerate() {
        if (!modalReason.trim() || modalReason.trim().length < 3) {
            modalError = 'El motivo de regeneración debe tener al menos 3 caracteres.';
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
                    modalError = Object.values(errors)[0] as string || 'Error al regenerar código QR.';
                },
                onFinish: () => {
                    modalSubmitting = false;
                },
            }
        );
    }
</script>

<AppHead title="Ficha QR - {student.full_name}" />

<div class="space-y-8 p-4 sm:p-6 lg:p-8">
    <!-- Breadcrumb / Back button -->
    <div class="flex items-center gap-4">
        <Link
            href={qrRoutes.index()}
            class="inline-flex size-10 items-center justify-center rounded-2xl border border-neutral-200 bg-white text-neutral-600 shadow-2xs hover:bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300 dark:hover:bg-neutral-800"
        >
            <ArrowLeft class="size-5" />
        </Link>
        <div>
            <h1 class="text-2xl font-black tracking-tight text-neutral-900 dark:text-white">
                Ficha de Identificación QR
            </h1>
            <p class="text-sm text-neutral-500">
                {student.full_name} • Código: {student.code}
            </p>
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

    <!-- Student Info Bar -->
    <div class="flex flex-col gap-6 rounded-3xl border border-neutral-200/80 bg-white p-6 shadow-xs sm:flex-row sm:items-center sm:justify-between dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex items-center gap-5">
            <div class="size-20 shrink-0 overflow-hidden rounded-2xl border-2 border-neutral-200 bg-neutral-100 shadow-xs dark:border-neutral-800 dark:bg-neutral-800">
                {#if student.photo_url}
                    <img src={student.photo_url} alt={student.full_name} class="size-full object-cover" />
                {:else}
                    <div class="flex size-full flex-col items-center justify-center text-neutral-400">
                        <User class="size-8" />
                        <span class="text-[9px] font-bold text-amber-600">Sin foto</span>
                    </div>
                {/if}
            </div>
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-black text-neutral-900 dark:text-white">{student.full_name}</h2>
                    <QrStatusBadge status={student.active_qr_code?.status} hasQr={hasActiveQr} />
                </div>
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-neutral-500">
                    <span>Código: <strong class="text-neutral-800 dark:text-neutral-200">{student.code}</strong></span>
                    <span>DNI: <strong class="text-neutral-800 dark:text-neutral-200">{student.document_number}</strong></span>
                    <span>Aula: <strong class="text-neutral-800 dark:text-neutral-200">{student.current_enrollment?.classroom?.full_name || 'Sin aula'}</strong></span>
                </div>
            </div>
        </div>

        <!-- Primary Action buttons -->
        <div class="flex flex-wrap items-center gap-2">
            {#if hasActiveQr}
                <a
                    href={toUrl(qrRoutes.card.pdf({ student: student.id }))}
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-2xs hover:bg-blue-700"
                >
                    <FileDown class="size-4" />
                    <span>Descargar Carnet PDF</span>
                </a>
                <Link
                    href={qrRoutes.card({ student: student.id })}
                    class="inline-flex items-center gap-2 rounded-xl border border-neutral-200 bg-white px-3.5 py-2.5 text-xs font-bold text-neutral-700 shadow-2xs hover:bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    <Printer class="size-4" />
                    <span>Imprimir Carnet</span>
                </Link>
                <button
                    type="button"
                    onclick={() => { modalReason = ''; modalError = null; showRegenerateModal = true; }}
                    class="inline-flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-bold text-amber-800 shadow-2xs hover:bg-amber-100 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-300"
                >
                    <RefreshCw class="size-4" />
                    <span>Regenerar QR</span>
                </button>
                <button
                    type="button"
                    onclick={() => { modalReason = ''; modalError = null; showRevokeModal = true; }}
                    class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-bold text-rose-800 shadow-2xs hover:bg-rose-100 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300"
                >
                    <ShieldAlert class="size-4" />
                    <span>Revocar</span>
                </button>
            {:else}
                <button
                    type="button"
                    onclick={() => { modalError = null; showGenerateModal = true; }}
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white shadow-md hover:bg-blue-700"
                >
                    <QrCode class="size-5" />
                    <span>Generar Identificación QR</span>
                </button>
            {/if}
        </div>
    </div>

    <!-- Active Card Preview & QR details (if active) -->
    {#if card && hasActiveQr}
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
            <!-- Visual Card Preview -->
            <div class="lg:col-span-5 flex flex-col items-center justify-center rounded-3xl border border-neutral-200/80 bg-neutral-50/50 p-6 shadow-xs dark:border-neutral-800 dark:bg-neutral-900/50">
                <h3 class="mb-4 text-xs font-bold uppercase tracking-wider text-neutral-400">
                    Vista Previa del Carnet Físico
                </h3>
                <StudentCardPreview {card} scale={1} />
            </div>

            <!-- QR Details Panel -->
            <div class="lg:col-span-7 space-y-6">
                <div class="rounded-3xl border border-neutral-200/80 bg-white p-6 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white mb-4">
                        Detalles de la Identificación QR Activa
                    </h3>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-2xl bg-neutral-50 p-4 dark:bg-neutral-950">
                            <span class="text-xs text-neutral-400">Estado</span>
                            <div class="mt-1">
                                <QrStatusBadge status={student.active_qr_code?.status} />
                            </div>
                        </div>

                        <div class="rounded-2xl bg-neutral-50 p-4 dark:bg-neutral-950">
                            <span class="text-xs text-neutral-400">Fecha de Emisión</span>
                            <p class="mt-1 text-sm font-bold text-neutral-900 dark:text-white">
                                {student.active_qr_code?.issued_at ? new Date(student.active_qr_code.issued_at).toLocaleString() : '-'}
                            </p>
                        </div>

                        <div class="rounded-2xl bg-neutral-50 p-4 dark:bg-neutral-950">
                            <span class="text-xs text-neutral-400">Emitido por</span>
                            <p class="mt-1 text-sm font-bold text-neutral-900 dark:text-white">
                                {student.active_qr_code?.creator?.name || 'Administrador del Sistema'}
                            </p>
                        </div>

                        <div class="rounded-2xl bg-neutral-50 p-4 dark:bg-neutral-950">
                            <span class="text-xs text-neutral-400">Algoritmo Criptográfico</span>
                            <p class="mt-1 text-xs font-mono font-bold text-neutral-700 dark:text-neutral-300">
                                SHA-256 (Hash seguro)
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-col items-center justify-center p-4 border border-dashed border-neutral-200 rounded-2xl dark:border-neutral-800">
                        <QrCodeDisplay
                            qrDataUri={card.qr_base64 || ''}
                            studentName={student.full_name}
                            studentCode={student.code}
                            size="md"
                        />
                    </div>
                </div>
            </div>
        </div>
    {:else}
        <!-- Empty state without QR -->
        <div class="rounded-3xl border border-dashed border-neutral-300 p-12 text-center dark:border-neutral-700">
            <div class="mx-auto flex size-16 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 dark:bg-blue-950 dark:text-blue-400">
                <QrCode class="size-8" />
            </div>
            <h3 class="mt-4 text-lg font-bold text-neutral-900 dark:text-white">El alumno no tiene código QR activo</h3>
            <p class="mt-1 text-sm text-neutral-500">
                Genera una identificación para emitir su carnet escolar individual con código QR.
            </p>
            <div class="mt-6">
                <button
                    type="button"
                    onclick={() => { modalError = null; showGenerateModal = true; }}
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold text-white shadow-2xs hover:bg-blue-700"
                >
                    <QrCode class="size-4" />
                    <span>Generar Identificación Ahora</span>
                </button>
            </div>
        </div>
    {/if}

    <!-- Historical log of QR codes for this student -->
    <div class="space-y-4">
        <div class="flex items-center gap-2">
            <History class="size-5 text-neutral-500" />
            <h3 class="text-lg font-bold text-neutral-900 dark:text-white">
                Historial de Identificaciones del Alumno
            </h3>
        </div>

        <div class="overflow-x-auto rounded-3xl border border-neutral-200/80 bg-white shadow-2xs dark:border-neutral-800 dark:bg-neutral-900">
            <table class="w-full text-left text-sm text-neutral-600 dark:text-neutral-300">
                <thead class="border-b border-neutral-200/80 bg-neutral-50/50 text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:border-neutral-800 dark:bg-neutral-950/50 dark:text-neutral-400">
                    <tr>
                        <th class="px-5 py-3.5">Estado</th>
                        <th class="px-5 py-3.5">Fecha de Emisión</th>
                        <th class="px-5 py-3.5">Emitido por</th>
                        <th class="px-5 py-3.5">Fecha Revocación</th>
                        <th class="px-5 py-3.5">Revocado por</th>
                        <th class="px-5 py-3.5">Motivo de Revocación</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200/70 dark:divide-neutral-800">
                    {#if student.qr_codes.length === 0}
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-neutral-400">
                                No hay registros históricos de identificaciones para este alumno.
                            </td>
                        </tr>
                    {:else}
                        {#each student.qr_codes as item (item.id)}
                            <tr class="hover:bg-neutral-50/50 transition-colors dark:hover:bg-neutral-800/50">
                                <td class="px-5 py-3.5">
                                    <QrStatusBadge status={item.status} />
                                </td>
                                <td class="px-5 py-3.5 text-xs">
                                    {new Date(item.issued_at).toLocaleString()}
                                </td>
                                <td class="px-5 py-3.5 text-xs text-neutral-500">
                                    {item.creator?.name || 'Sistema'}
                                </td>
                                <td class="px-5 py-3.5 text-xs">
                                    {item.revoked_at ? new Date(item.revoked_at).toLocaleString() : '-'}
                                </td>
                                <td class="px-5 py-3.5 text-xs text-neutral-500">
                                    {item.revoker?.name || '-'}
                                </td>
                                <td class="px-5 py-3.5 text-xs font-medium text-neutral-700 dark:text-neutral-300">
                                    {item.revocation_reason || '-'}
                                </td>
                            </tr>
                        {/each}
                    {/if}
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL: Generar QR -->
{#if showGenerateModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md space-y-4 rounded-3xl bg-white p-6 shadow-2xl dark:bg-neutral-900">
            <h3 class="text-lg font-bold text-neutral-900 dark:text-white">Generar Identificación QR</h3>
            <p class="text-xs text-neutral-500">¿Deseas generar el código QR seguro para {student.full_name}?</p>
            {#if modalError}
                <p class="text-xs text-rose-600 font-bold">{modalError}</p>
            {/if}
            <div class="flex justify-end gap-2 pt-2">
                <button
                    type="button"
                    onclick={() => (showGenerateModal = false)}
                    class="rounded-xl border border-neutral-200 px-4 py-2 text-xs font-bold text-neutral-700"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={modalSubmitting}
                    onclick={confirmGenerate}
                    class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white shadow-2xs hover:bg-blue-700 disabled:opacity-50"
                >
                    {modalSubmitting ? 'Generando...' : 'Confirmar'}
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- MODAL: Revocar QR -->
{#if showRevokeModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md space-y-4 rounded-3xl bg-white p-6 shadow-2xl dark:bg-neutral-900">
            <h3 class="text-lg font-bold text-rose-700 dark:text-rose-400">Revocar Identificación QR</h3>
            <p class="text-xs text-neutral-500">Ingresa el motivo obligatorio para la revocación:</p>
            <textarea
                bind:value={modalReason}
                rows="3"
                placeholder="Motivo de revocación..."
                class="w-full rounded-xl border border-neutral-200 p-3 text-sm dark:border-neutral-800 dark:bg-neutral-950"
            ></textarea>
            {#if modalError}
                <p class="text-xs text-rose-600 font-bold">{modalError}</p>
            {/if}
            <div class="flex justify-end gap-2 pt-2">
                <button
                    type="button"
                    onclick={() => (showRevokeModal = false)}
                    class="rounded-xl border border-neutral-200 px-4 py-2 text-xs font-bold text-neutral-700"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={modalSubmitting}
                    onclick={confirmRevoke}
                    class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white shadow-2xs hover:bg-rose-700 disabled:opacity-50"
                >
                    {modalSubmitting ? 'Revocando...' : 'Confirmar Revocación'}
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- MODAL: Regenerar QR -->
{#if showRegenerateModal}
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md space-y-4 rounded-3xl bg-white p-6 shadow-2xl dark:bg-neutral-900">
            <h3 class="text-lg font-bold text-amber-700 dark:text-amber-400">Regenerar Código QR</h3>
            <p class="text-xs text-neutral-500">
                Esta acción revocará la identificación actual y generará un nuevo token criptográfico.
            </p>
            <textarea
                bind:value={modalReason}
                rows="3"
                placeholder="Motivo de la regeneración..."
                class="w-full rounded-xl border border-neutral-200 p-3 text-sm dark:border-neutral-800 dark:bg-neutral-950"
            ></textarea>
            {#if modalError}
                <p class="text-xs text-rose-600 font-bold">{modalError}</p>
            {/if}
            <div class="flex justify-end gap-2 pt-2">
                <button
                    type="button"
                    onclick={() => (showRegenerateModal = false)}
                    class="rounded-xl border border-neutral-200 px-4 py-2 text-xs font-bold text-neutral-700"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    disabled={modalSubmitting}
                    onclick={confirmRegenerate}
                    class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white shadow-2xs hover:bg-amber-700 disabled:opacity-50"
                >
                    {modalSubmitting ? 'Regenerando...' : 'Confirmar Regeneración'}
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
                <button
                    type="button"
                    onclick={() => (showSuccessQrModal = false)}
                    class="w-full rounded-xl bg-blue-600 py-2.5 text-xs font-bold text-white shadow-2xs hover:bg-blue-700"
                >
                    Aceptar
                </button>
            </div>
        </div>
    </div>
{/if}
