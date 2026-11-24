<script lang="ts">
    import AlertCircle from '@lucide/svelte/icons/alert-circle';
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

<div class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
    <div class="flex items-center justify-between border-b border-neutral-200 px-4 py-3 dark:border-neutral-800">
        <div class="flex items-center gap-2">
            <span class="relative flex h-2 w-2">
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
            </span>
            <h3 class="text-sm font-bold text-neutral-900 dark:text-white">
                Movimientos Recientes del Terminal
            </h3>
        </div>
        <span class="text-xs text-neutral-500 dark:text-neutral-400">
            {events.length} registros
        </span>
    </div>

    {#if events.length === 0}
        <div class="py-8 text-center text-xs text-neutral-400">
            No se han registrado lecturas en esta sesión aún.
        </div>
    {:else}
        <div class="divide-y divide-neutral-100 max-h-[360px] overflow-y-auto dark:divide-neutral-800/60">
            {#each events as item (item.id)}
                <div class="flex items-center justify-between p-3 text-xs transition-colors hover:bg-neutral-50/50 dark:hover:bg-neutral-800/30">
                    <div class="flex items-center gap-3">
                        {#if item.student_photo}
                            <img src={item.student_photo} alt="" class="h-8 w-8 rounded-full object-cover" />
                        {:else}
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-neutral-100 text-neutral-500 dark:bg-neutral-800">
                                <User class="h-4 w-4" />
                            </div>
                        {/if}

                        <div>
                            <div class="flex items-center gap-1.5">
                                <span class="font-bold text-neutral-900 dark:text-white">
                                    {item.student_name}
                                </span>
                                {#if item.is_voided}
                                    <span class="rounded bg-rose-100 px-1.5 py-0.2 text-[10px] font-black text-rose-700 dark:bg-rose-950/60 dark:text-rose-400">
                                        ANULADO
                                    </span>
                                {/if}
                            </div>
                            <p class="text-[11px] text-neutral-500 dark:text-neutral-400">
                                Cód: {item.student_code} {item.classroom_name ? `• ${item.classroom_name}` : ''}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col items-end gap-1">
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold {item.event_type === 'ENTRY'
                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                            : 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300'}">
                            {#if item.event_type === 'ENTRY'}
                                <LogIn class="h-3 w-3" />
                                Ingreso
                            {:else}
                                <LogOut class="h-3 w-3" />
                                Salida
                            {/if}
                        </span>
                        <span class="font-mono text-[10px] text-neutral-400">
                            {item.occurred_at_lima}
                        </span>
                    </div>
                </div>
            {/each}
        </div>
    {/if}
</div>
