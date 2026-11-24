<script lang="ts">
    import LogIn from '@lucide/svelte/icons/log-in';
    import LogOut from '@lucide/svelte/icons/log-out';
    import type { AttendanceEventType } from '@/types/attendance';

    let {
        mode = $bindable('ENTRY'),
        disabled = false,
    }: {
        mode: AttendanceEventType;
        disabled?: boolean;
    } = $props();

    function setMode(newMode: AttendanceEventType) {
        if (disabled) return;
        mode = newMode;
    }
</script>

<div class="rounded-xl border border-neutral-200 bg-white p-3 shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
    <div class="mb-2 flex items-center justify-between">
        <span class="text-xs font-semibold tracking-wider text-neutral-500 uppercase dark:text-neutral-400">
            Modo de Operación del Terminal
        </span>
        <span class="inline-flex items-center gap-1 rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-medium text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
            Selección manual obligatoria
        </span>
    </div>

    <div class="grid grid-cols-2 gap-2">
        <!-- Entry Button -->
        <button
            type="button"
            {disabled}
            onclick={() => setMode('ENTRY')}
            class="flex items-center justify-center gap-2 rounded-lg py-3 px-4 text-sm font-bold transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 {mode === 'ENTRY'
                ? 'bg-emerald-600 text-white shadow-md shadow-emerald-500/25 ring-2 ring-emerald-600'
                : 'border border-neutral-200 bg-neutral-50 text-neutral-700 hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-800/60 dark:text-neutral-300 dark:hover:bg-neutral-800'}"
        >
            <LogIn class="h-5 w-5 {mode === 'ENTRY' ? 'animate-pulse' : ''}" />
            <span>INGRESO (Entrada)</span>
            {#if mode === 'ENTRY'}
                <span class="ml-1 rounded-full bg-white/25 px-2 py-0.5 text-[10px] font-black uppercase">
                    Activo
                </span>
            {/if}
        </button>

        <!-- Exit Button -->
        <button
            type="button"
            {disabled}
            onclick={() => setMode('EXIT')}
            class="flex items-center justify-center gap-2 rounded-lg py-3 px-4 text-sm font-bold transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 {mode === 'EXIT'
                ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25 ring-2 ring-blue-600'
                : 'border border-neutral-200 bg-neutral-50 text-neutral-700 hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-800/60 dark:text-neutral-300 dark:hover:bg-neutral-800'}"
        >
            <LogOut class="h-5 w-5 {mode === 'EXIT' ? 'animate-pulse' : ''}" />
            <span>SALIDA (Egreso)</span>
            {#if mode === 'EXIT'}
                <span class="ml-1 rounded-full bg-white/25 px-2 py-0.5 text-[10px] font-black uppercase">
                    Activo
                </span>
            {/if}
        </button>
    </div>
</div>
