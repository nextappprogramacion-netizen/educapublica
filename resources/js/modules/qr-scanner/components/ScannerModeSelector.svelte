<script lang="ts">
    import LogIn from '@lucide/svelte/icons/log-in';
    import LogOut from '@lucide/svelte/icons/log-out';
    import type { AttendanceEventType } from '@/types/attendance';

    let {
        mode = $bindable('ENTRY'),
        disabled = false,
        onModeChange,
    }: {
        mode: AttendanceEventType;
        disabled?: boolean;
        onModeChange?: (nextMode: AttendanceEventType) => void;
    } = $props();

    function selectMode(nextMode: AttendanceEventType) {
        if (disabled || mode === nextMode) return;
        mode = nextMode;
        onModeChange?.(nextMode);
    }
</script>

<div
    class="border border-[#dee2e6] bg-white p-3.5 dark:border-neutral-800 dark:bg-neutral-900"
>
    <div class="mb-2.5 flex items-center justify-between">
        <span
            class="text-[11px] font-bold uppercase tracking-wider text-[#6c757d]"
        >
            Modo de Operación (Manual)
        </span>
        <span
            class="border border-[#dee2e6] bg-[#f8f9fa] px-2 py-0.5 text-[10px] font-semibold uppercase text-[#6c757d] dark:border-neutral-700 dark:bg-neutral-800"
        >
            F2
        </span>
    </div>

    <div class="grid grid-cols-2 gap-2.5 lg:grid-cols-1">
        <!-- INGRESO -->
        <button
            type="button"
            {disabled}
            aria-pressed={mode === 'ENTRY'}
            onclick={() => selectMode('ENTRY')}
            class="flex min-h-[72px] items-center justify-between border-2 px-4 py-3 text-left transition-colors disabled:opacity-50 {mode ===
            'ENTRY'
                ? 'border-[#00A09D] bg-[#00A09D] text-white'
                : 'border-[#ced4da] bg-[#f8f9fa] text-[#4c4c4c] hover:border-[#00A09D] hover:bg-white dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200'}"
        >
            <div class="flex items-center gap-3">
                <LogIn class="size-6 shrink-0" />
                <div>
                    <div class="text-[15px] font-bold uppercase tracking-wide">
                        Ingreso
                    </div>
                    <div
                        class="text-[11px] {mode === 'ENTRY'
                            ? 'text-white/85'
                            : 'text-[#6c757d]'}"
                    >
                        Registrar entrada al plantel
                    </div>
                </div>
            </div>
            {#if mode === 'ENTRY'}
                <span
                    class="border border-white/40 bg-white/15 px-2 py-0.5 text-[10px] font-bold uppercase"
                >
                    Activo
                </span>
            {/if}
        </button>

        <!-- SALIDA -->
        <button
            type="button"
            {disabled}
            aria-pressed={mode === 'EXIT'}
            onclick={() => selectMode('EXIT')}
            class="flex min-h-[72px] items-center justify-between border-2 px-4 py-3 text-left transition-colors disabled:opacity-50 {mode ===
            'EXIT'
                ? 'border-[#714B67] bg-[#714B67] text-white'
                : 'border-[#ced4da] bg-[#f8f9fa] text-[#4c4c4c] hover:border-[#714B67] hover:bg-white dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200'}"
        >
            <div class="flex items-center gap-3">
                <LogOut class="size-6 shrink-0" />
                <div>
                    <div class="text-[15px] font-bold uppercase tracking-wide">
                        Salida
                    </div>
                    <div
                        class="text-[11px] {mode === 'EXIT'
                            ? 'text-white/85'
                            : 'text-[#6c757d]'}"
                    >
                        Registrar egreso del plantel
                    </div>
                </div>
            </div>
            {#if mode === 'EXIT'}
                <span
                    class="border border-white/40 bg-white/15 px-2 py-0.5 text-[10px] font-bold uppercase"
                >
                    Activo
                </span>
            {/if}
        </button>
    </div>
</div>
