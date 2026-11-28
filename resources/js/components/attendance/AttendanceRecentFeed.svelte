<script lang="ts">
    import LogIn from '@lucide/svelte/icons/log-in';
    import LogOut from '@lucide/svelte/icons/log-out';
    import User from '@lucide/svelte/icons/user';
    import type { AttendanceEventItem } from '@/types/attendance';

    let {
        events = [],
    }: {
        events: AttendanceEventItem[];
    } = $props();
</script>

<div
    class="flex h-full flex-col border border-[#dee2e6] bg-white dark:border-neutral-800 dark:bg-neutral-900"
>
    <div
        class="flex shrink-0 items-center justify-between border-b border-[#dee2e6] bg-[#f8f9fa] px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-950"
    >
        <div class="flex items-center gap-2">
            <span class="size-2 bg-[#00A09D]"></span>
            <h3
                class="text-[12px] font-bold uppercase tracking-wider text-[#4c4c4c] dark:text-neutral-200"
            >
                Movimientos Recientes
            </h3>
        </div>
        <span class="text-[11px] font-semibold text-[#6c757d]">
            {events.length} registros
        </span>
    </div>

    {#if events.length === 0}
        <div class="flex flex-1 items-center justify-center px-4 py-12 text-center text-[12px] text-[#6c757d]">
            No se han registrado lecturas en esta sesión aún.
        </div>
    {:else}
        <div class="min-h-0 flex-1 divide-y divide-[#eceef0] overflow-y-auto dark:divide-neutral-800">
            {#each events as item (item.id)}
                <div
                    class="flex items-center justify-between gap-2 px-3.5 py-2.5 text-[12px] transition-colors hover:bg-[#f0f2f5]/70 dark:hover:bg-neutral-800/50"
                >
                    <div class="flex min-w-0 items-center gap-2.5">
                        <div
                            class="size-8 shrink-0 overflow-hidden border border-[#dee2e6] bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-800"
                        >
                            {#if item.student_photo}
                                <img
                                    src={item.student_photo}
                                    alt=""
                                    class="size-full object-cover"
                                />
                            {:else}
                                <div class="flex size-full items-center justify-center text-[#6c757d]">
                                    <User class="size-4" />
                                </div>
                            {/if}
                        </div>

                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span
                                    class="truncate font-semibold text-[#212529] dark:text-white"
                                >
                                    {item.student_name}
                                </span>
                                {#if item.is_voided}
                                    <span
                                        class="border border-rose-300 bg-rose-50 px-1 py-0 text-[10px] font-bold uppercase text-rose-700 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300"
                                    >
                                        Anulado
                                    </span>
                                {/if}
                            </div>
                            <p class="truncate text-[11px] text-[#6c757d]">
                                {item.student_code}{item.classroom_name
                                    ? ` • ${item.classroom_name}`
                                    : ''}
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-col items-end gap-1">
                        <span
                            class="inline-flex items-center gap-1 border px-1.5 py-0.5 text-[10px] font-bold uppercase {item.event_type ===
                            'ENTRY'
                                ? 'border-[#00A09D]/40 bg-[#e6f6f5] text-[#007a78] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300'
                                : 'border-[#714B67]/40 bg-purple-50 text-[#714B67] dark:border-purple-800 dark:bg-purple-950/60 dark:text-purple-300'}"
                        >
                            {#if item.event_type === 'ENTRY'}
                                <LogIn class="size-3" />
                                Ingreso
                            {:else}
                                <LogOut class="size-3" />
                                Salida
                            {/if}
                        </span>
                        <span class="font-mono text-[10px] text-[#6c757d]">
                            {item.occurred_at_lima}
                        </span>
                    </div>
                </div>
            {/each}
        </div>
    {/if}
</div>
