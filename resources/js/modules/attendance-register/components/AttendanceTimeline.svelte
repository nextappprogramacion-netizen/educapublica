<script lang="ts">
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import ArrowDownRight from '@lucide/svelte/icons/arrow-down-right';
    import ArrowUpRight from '@lucide/svelte/icons/arrow-up-right';
    import Ban from '@lucide/svelte/icons/ban';
    import ShieldAlert from '@lucide/svelte/icons/shield-alert';
    import type { TimelineEventItem } from '../types/attendance-register.types';

    let {
        events,
        canCorrect = false,
        onVoidRequest,
    }: {
        events: TimelineEventItem[];
        canCorrect?: boolean;
        onVoidRequest?: (ev: TimelineEventItem) => void;
    } = $props();
</script>

{#if events.length === 0}
    <div
        class="border border-dashed border-[#ced4da] bg-[#f8f9fa] p-6 text-center text-[13px] text-[#6c757d] dark:border-neutral-800 dark:bg-neutral-900/50 dark:text-neutral-400"
    >
        No existen marcaciones registradas en esta fecha para el alumno.
    </div>
{:else}
    <div class="divide-y divide-[#eceef0] border border-[#dee2e6] bg-white dark:divide-neutral-800 dark:border-neutral-800 dark:bg-neutral-900">
        {#each events as ev (ev.id)}
            <div
                class="flex flex-col gap-2 p-3.5 sm:flex-row sm:items-start sm:justify-between {ev.is_voided
                    ? 'bg-red-50/40 opacity-75 dark:bg-red-950/15'
                    : ''}"
            >
                <div class="flex items-start gap-3">
                    <div
                        class="mt-0.5 flex size-8 shrink-0 items-center justify-center border {ev.is_voided
                            ? 'border-red-300 bg-red-50 text-red-600'
                            : ev.event_type === 'ENTRY'
                              ? 'border-[#00A09D] bg-[#e6f6f5] text-[#007a78]'
                              : 'border-[#714B67]/50 bg-[#f6f1f5] text-[#714B67]'}"
                    >
                        {#if ev.is_voided}
                            <Ban class="size-4" />
                        {:else if ev.event_type === 'ENTRY'}
                            <ArrowDownRight class="size-4" />
                        {:else}
                            <ArrowUpRight class="size-4" />
                        {/if}
                    </div>

                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="font-mono text-[14px] font-bold text-[#212529] dark:text-white {ev.is_voided
                                    ? 'line-through'
                                    : ''}"
                            >
                                {ev.time_lima}
                            </span>
                            <span
                                class="border px-1.5 py-0.5 text-[11px] font-bold uppercase {ev.event_type ===
                                'ENTRY'
                                    ? 'border-[#00A09D] bg-[#e6f6f5] text-[#007a78]'
                                    : 'border-[#714B67]/40 bg-[#f6f1f5] text-[#714B67]'}"
                            >
                                {ev.event_label}
                            </span>

                            {#if ev.schedule_status === 'TARDY'}
                                <span
                                    class="border border-amber-300 bg-amber-50 px-1.5 py-0.5 text-[11px] font-semibold text-amber-800 uppercase"
                                >
                                    Tardanza (+{ev.minutes_late} min)
                                </span>
                            {/if}

                            {#if ev.is_admin_correction}
                                <span
                                    class="inline-flex items-center gap-1 border border-indigo-300 bg-indigo-50 px-1.5 py-0.5 text-[11px] font-semibold text-indigo-800 uppercase"
                                >
                                    <ShieldAlert class="size-3" />
                                    Corrección Admin
                                </span>
                            {:else}
                                <span
                                    class="border border-[#dee2e6] bg-[#f8f9fa] px-1.5 py-0.5 text-[11px] font-medium text-[#6c757d]"
                                >
                                    Origen: {ev.source}
                                </span>
                            {/if}

                            {#if ev.is_unclosed}
                                <span
                                    class="inline-flex items-center gap-1 border border-orange-300 bg-orange-50 px-1.5 py-0.5 text-[11px] font-semibold text-orange-800"
                                >
                                    <AlertTriangle class="size-3" />
                                    Sin cierre de salida
                                </span>
                            {/if}

                            {#if ev.is_voided}
                                <span
                                    class="border border-red-400 bg-red-100 px-1.5 py-0.5 text-[11px] font-bold text-red-800 uppercase"
                                >
                                    ANULADO (VOID)
                                </span>
                            {/if}
                        </div>

                        <p class="text-[12px] text-[#6c757d] dark:text-neutral-400">
                            Puerta: <strong class="text-[#4c4c4c] dark:text-neutral-200">{ev.gate_name}</strong>
                            · Operador: <strong class="text-[#4c4c4c] dark:text-neutral-200">{ev.operator_name}</strong>
                            · Evento #{ev.id}
                        </p>

                        {#if ev.notes}
                            <p class="text-[12px] text-[#212529] italic dark:text-neutral-300">
                                {ev.notes}
                            </p>
                        {/if}

                        {#if ev.adjustments.length > 0}
                            <div class="mt-1.5 space-y-1 border-l-2 border-red-400 bg-red-50/70 px-2.5 py-1.5 text-[11px] text-red-900 dark:bg-red-950/30 dark:text-red-200">
                                {#each ev.adjustments as adj (adj.id)}
                                    <div>
                                        <strong>Ajuste {adj.type}:</strong> {adj.reason}
                                        <span class="text-red-700/80 dark:text-red-300/70">
                                            — por {adj.creator_name} ({adj.created_at_lima})
                                        </span>
                                    </div>
                                {/each}
                            </div>
                        {/if}
                    </div>
                </div>

                {#if canCorrect && !ev.is_voided && onVoidRequest}
                    <div class="shrink-0">
                        <button
                            type="button"
                            onclick={() => onVoidRequest?.(ev)}
                            class="inline-flex h-7 items-center gap-1 border border-red-300 bg-white px-2.5 text-[11px] font-semibold text-red-700 transition-colors hover:bg-red-50 dark:border-red-800 dark:bg-neutral-900 dark:text-red-400"
                        >
                            <Ban class="size-3" />
                            Anular evento
                        </button>
                    </div>
                {/if}
            </div>
        {/each}
    </div>
{/if}
