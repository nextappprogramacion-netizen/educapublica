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

<div
    class="border border-[#dee2e6] bg-white p-3.5 dark:border-neutral-800 dark:bg-neutral-900"
>
    <div class="mb-2.5 flex items-center justify-between">
        <span
            class="text-[11px] font-bold uppercase tracking-wider text-[#6c757d] dark:text-neutral-400"
        >
            Modo de Operación del Terminal
        </span>
        <span
            class="border border-[#dee2e6] bg-[#f8f9fa] px-2 py-0.5 text-[11px] font-medium text-[#6c757d] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
        >
            Selección manual obligatoria (F2)
        </span>
    </div>

    <div class="grid grid-cols-2 gap-2">
        <!-- Entry Button -->
        <button
            type="button"
            {disabled}
            onclick={() => setMode('ENTRY')}
            class="flex items-center justify-center gap-2 border px-4 py-3 text-[13px] font-bold uppercase tracking-wide transition-colors focus:outline-none {mode ===
            'ENTRY'
                ? 'border-[#00A09D] bg-[#00A09D] text-white'
                : 'border-[#ced4da] bg-[#f8f9fa] text-[#4c4c4c] hover:bg-[#f0f2f5] hover:text-[#212529] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:bg-neutral-700'}"
        >
            <LogIn class="size-4" />
            <span>Ingreso (Entrada)</span>
            {#if mode === 'ENTRY'}
                <span
                    class="ml-1 border border-white/40 bg-white/15 px-1.5 py-0.5 text-[10px] font-bold uppercase"
                >
                    Activo
                </span>
            {/if}
        </button>

        <!-- Exit Button -->
        <button
            type="button"
            {disabled}
            onclick={() => setMode('EXIT')}
            class="flex items-center justify-center gap-2 border px-4 py-3 text-[13px] font-bold uppercase tracking-wide transition-colors focus:outline-none {mode ===
            'EXIT'
                ? 'border-[#714B67] bg-[#714B67] text-white'
                : 'border-[#ced4da] bg-[#f8f9fa] text-[#4c4c4c] hover:bg-[#f0f2f5] hover:text-[#212529] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:bg-neutral-700'}"
        >
            <LogOut class="size-4" />
            <span>Salida (Egreso)</span>
            {#if mode === 'EXIT'}
                <span
                    class="ml-1 border border-white/40 bg-white/15 px-1.5 py-0.5 text-[10px] font-bold uppercase"
                >
                    Activo
                </span>
            {/if}
        </button>
    </div>
</div>
