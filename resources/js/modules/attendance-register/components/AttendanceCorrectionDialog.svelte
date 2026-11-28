<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import ShieldAlert from '@lucide/svelte/icons/shield-alert';
    import X from '@lucide/svelte/icons/x';
    import attendanceRegister from '@/routes/attendance-register';

    let {
        open = false,
        studentId,
        studentName,
        defaultDate,
        gates,
        onClose,
    }: {
        open: boolean;
        studentId: number;
        studentName: string;
        defaultDate: string;
        gates: Array<{ id: number; code: string; name: string; location?: string | null }>;
        onClose: () => void;
    } = $props();

    let dialogEl = $state<HTMLDialogElement | null>(null);
    let eventType = $state<'ENTRY' | 'EXIT'>('ENTRY');
    let dateVal = $state(defaultDate);
    let timeVal = $state('07:50');
    let gateId = $state<string>(gates[0] ? String(gates[0].id) : '');
    let reason = $state('');
    let submitting = $state(false);
    let errorMsg = $state<string | null>(null);

    $effect(() => {
        if (!dialogEl) return;
        if (open) {
            dateVal = defaultDate;
            if (!gateId && gates[0]) {
                gateId = String(gates[0].id);
            }
            errorMsg = null;
            if (!dialogEl.open) {
                dialogEl.showModal();
            }
        } else if (dialogEl.open) {
            dialogEl.close();
        }
    });

    function handleDialogClose() {
        if (dialogEl) {
            dialogEl.returnValue = '';
        }
        if (open) {
            onClose();
        }
    }

    function submitCorrection() {
        if (!gateId) {
            errorMsg = 'Seleccione un punto de control activo.';
            return;
        }
        if (reason.trim().length < 5) {
            errorMsg = 'El motivo obligatorio debe tener al menos 5 caracteres.';
            return;
        }

        submitting = true;
        errorMsg = null;

        router.post(
            attendanceRegister.corrections.store.url(),
            {
                student_id: studentId,
                event_type: eventType,
                date: dateVal,
                time: timeVal,
                gate_id: Number(gateId),
                reason: reason.trim(),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    submitting = false;
                    reason = '';
                    onClose();
                },
                onError: (errors) => {
                    submitting = false;
                    errorMsg =
                        errors.reason ||
                        errors.time ||
                        errors.gate_id ||
                        Object.values(errors)[0] ||
                        'No se pudo procesar la corrección administrativa.';
                },
            },
        );
    }
</script>

<dialog
    bind:this={dialogEl}
    onclose={handleDialogClose}
    aria-labelledby="correction-dialog-title"
    class="m-auto w-full max-w-lg border border-[#dee2e6] bg-white p-0 text-[#212529] shadow-xl backdrop:bg-black/45 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100"
>
    <div
        class="flex items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-3 dark:border-neutral-800 dark:bg-neutral-800/80"
    >
        <div class="flex items-center gap-2">
            <ShieldAlert class="size-4 text-[#714B67]" />
            <h1
                id="correction-dialog-title"
                class="text-[14px] font-bold text-[#212529] dark:text-white"
            >
                Corrección Administrativa de Asistencia
            </h1>
        </div>
        <button
            type="button"
            onclick={onClose}
            class="p-1 text-[#6c757d] hover:text-[#212529]"
            aria-label="Cerrar diálogo"
        >
            <X class="size-4" />
        </button>
    </div>

    <div class="space-y-3.5 p-4 text-[13px]">
        <div
            class="border-l-3 border-[#714B67] bg-[#f6f1f5] px-3 py-2 text-[12px] text-[#4c4c4c] dark:bg-purple-950/30 dark:text-neutral-200"
        >
            Alumno: <strong>{studentName}</strong>. Esta acción registra un evento auditado
            (<code>ADMIN_CORRECTION</code>) sin alterar ni eliminar marcaciones previas.
        </div>

        {#if errorMsg}
            <div class="border border-red-300 bg-red-50 px-3 py-2 text-[12px] text-red-800">
                {errorMsg}
            </div>
        {/if}

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label
                    for="corr-type"
                    class="mb-1 block text-[11px] font-bold text-[#4c4c4c] uppercase"
                >
                    Tipo de Movimiento
                </label>
                <select
                    id="corr-type"
                    bind:value={eventType}
                    class="h-8 w-full border border-[#ced4da] bg-white px-2.5 text-[13px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
                >
                    <option value="ENTRY">Ingreso omitido / reemplazo</option>
                    <option value="EXIT">Salida omitida / cierre</option>
                </select>
            </div>

            <div>
                <label
                    for="corr-gate"
                    class="mb-1 block text-[11px] font-bold text-[#4c4c4c] uppercase"
                >
                    Puerta / Punto de Control
                </label>
                <select
                    id="corr-gate"
                    bind:value={gateId}
                    class="h-8 w-full border border-[#ced4da] bg-white px-2.5 text-[13px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
                >
                    {#each gates as g (g.id)}
                        <option value={String(g.id)}>{g.name} ({g.code})</option>
                    {/each}
                </select>
            </div>

            <div>
                <label
                    for="corr-date"
                    class="mb-1 block text-[11px] font-bold text-[#4c4c4c] uppercase"
                >
                    Fecha (America/Lima)
                </label>
                <input
                    id="corr-date"
                    type="date"
                    bind:value={dateVal}
                    class="h-8 w-full border border-[#ced4da] bg-white px-2.5 text-[13px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
                />
            </div>

            <div>
                <label
                    for="corr-time"
                    class="mb-1 block text-[11px] font-bold text-[#4c4c4c] uppercase"
                >
                    Hora Exacta (HH:MM)
                </label>
                <input
                    id="corr-time"
                    type="time"
                    bind:value={timeVal}
                    class="h-8 w-full border border-[#ced4da] bg-white px-2.5 font-mono text-[13px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
                />
            </div>
        </div>

        <div>
            <label
                for="corr-reason"
                class="mb-1 block text-[11px] font-bold text-[#4c4c4c] uppercase"
            >
                Motivo Obligatorio de Auditoría
            </label>
            <textarea
                id="corr-reason"
                rows="3"
                bind:value={reason}
                placeholder="Indique el motivo sustentado (ej. Falla de lector en puerta principal verificada con auxiliar)..."
                class="w-full border border-[#ced4da] bg-white p-2.5 text-[13px] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-950"
            ></textarea>
        </div>
    </div>

    <div
        class="flex items-center justify-end gap-2 border-t border-[#dee2e6] bg-[#f8f9fa] px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-800/80"
    >
        <button
            type="button"
            onclick={onClose}
            disabled={submitting}
            class="h-8 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold text-[#4c4c4c] hover:bg-[#e9ecef]"
        >
            Cancelar
        </button>
        <button
            type="button"
            onclick={submitCorrection}
            disabled={submitting}
            class="h-8 bg-[#00A09D] px-3.5 text-[12px] font-semibold text-white hover:bg-[#008885] disabled:opacity-60"
        >
            {submitting ? 'Registrando...' : 'Registrar Corrección'}
        </button>
    </div>
</dialog>

<style>
    dialog:modal {
        overscroll-behavior: contain;
    }

    dialog::backdrop {
        overflow: hidden;
        overscroll-behavior: contain;
    }
</style>
