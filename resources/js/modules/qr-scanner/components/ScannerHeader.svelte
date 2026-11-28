<script lang="ts">
    import Clock from '@lucide/svelte/icons/clock';
    import DoorOpen from '@lucide/svelte/icons/door-open';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import User from '@lucide/svelte/icons/user';
    import Volume2 from '@lucide/svelte/icons/volume-2';
    import VolumeX from '@lucide/svelte/icons/volume-x';
    import Wifi from '@lucide/svelte/icons/wifi';
    import WifiOff from '@lucide/svelte/icons/wifi-off';
    import type { AttendanceGate } from '@/types/attendance';
    import type { InstitutionInfo } from '../types/scanner.types';

    let {
        institution,
        operatorName = null,
        gates = [],
        selectedGateId = $bindable(0),
        soundEnabled = $bindable(true),
        isOnline = true,
        peruDate = '',
        peruTime = '',
        onToggleSound,
    }: {
        institution: InstitutionInfo;
        operatorName?: string | null;
        gates: AttendanceGate[];
        selectedGateId: number;
        soundEnabled: boolean;
        isOnline: boolean;
        peruDate: string;
        peruTime: string;
        onToggleSound?: () => void;
    } = $props();
</script>

<div
    class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900"
>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <!-- Institution Brand & Title -->
        <div class="flex min-w-0 items-center gap-3">
            <div
                class="flex size-10 shrink-0 items-center justify-center border border-[#dee2e6] bg-[#714B67] text-white dark:border-neutral-700"
            >
                {#if institution.logo_url}
                    <img
                        src={institution.logo_url}
                        alt={institution.name}
                        class="size-full bg-white object-contain p-0.5"
                    />
                {:else}
                    <GraduationCap class="size-5" />
                {/if}
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h1
                        class="truncate text-[16px] font-bold tracking-tight text-[#212529] dark:text-white"
                    >
                        Escáner QR — Control de Asistencia
                    </h1>
                </div>
                <p class="truncate text-[12px] text-[#6c757d]">
                    {institution.name}
                </p>
            </div>
        </div>

        <!-- Right Operational Controls (Touch-friendly >= 44px height) -->
        <div class="flex flex-wrap items-center gap-2">
            <!-- Connection Status -->
            <div
                class="inline-flex h-11 items-center gap-1.5 border px-3 text-[12px] font-semibold {isOnline
                    ? 'border-[#00A09D]/40 bg-[#e6f6f5] text-[#007a78] dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300'
                    : 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300'}"
                aria-live="polite"
            >
                {#if isOnline}
                    <Wifi class="size-4" />
                    <span class="hidden sm:inline">En línea</span>
                {:else}
                    <WifiOff class="size-4" />
                    <span>Sin conexión</span>
                {/if}
            </div>

            <!-- Live Peru Clock + Operator -->
            <div
                class="hidden h-11 items-center gap-2 border border-[#dee2e6] bg-[#f8f9fa] px-3 text-[12px] text-[#4c4c4c] lg:flex dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-300"
            >
                <Clock class="size-4 text-[#00A09D]" />
                <span class="font-mono font-semibold">{peruDate}</span>
                <span class="text-[#adb5bd]">·</span>
                <span class="font-mono text-[13px] font-bold text-[#212529] dark:text-white">
                    {peruTime}
                </span>
                {#if operatorName}
                    <span class="mx-1 h-4 w-px bg-[#dee2e6] dark:bg-neutral-700"></span>
                    <User class="size-4 text-[#714B67] dark:text-purple-400" />
                    <span class="max-w-[140px] truncate font-medium">
                        {operatorName}
                    </span>
                {/if}
            </div>

            <!-- Gate Selector (44px touch target) -->
            <div
                class="flex h-11 items-center gap-2 border border-[#ced4da] bg-white px-3 text-[13px] dark:border-neutral-700 dark:bg-neutral-900"
            >
                <DoorOpen class="size-4 shrink-0 text-[#714B67] dark:text-purple-400" />
                <select
                    bind:value={selectedGateId}
                    disabled={gates.length === 0}
                    aria-label="Seleccionar puerta de control"
                    class="bg-transparent font-semibold text-[#212529] focus:outline-none dark:text-white"
                >
                    {#if gates.length === 0}
                        <option value={0}>Sin puertas activas</option>
                    {:else}
                        {#each gates as gate (gate.id)}
                            <option value={gate.id}>{gate.name}</option>
                        {/each}
                    {/if}
                </select>
            </div>

            <!-- Sound Toggle (44x44 touch target) -->
            <button
                type="button"
                onclick={() => {
                    soundEnabled = !soundEnabled;
                    onToggleSound?.();
                }}
                aria-label={soundEnabled
                    ? 'Desactivar sonidos'
                    : 'Activar sonidos'}
                title={soundEnabled ? 'Sonido activado' : 'Sonido desactivado'}
                class="flex size-11 items-center justify-center border border-[#ced4da] bg-white text-[#4c4c4c] hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
            >
                {#if soundEnabled}
                    <Volume2 class="size-5 text-[#00A09D]" />
                {:else}
                    <VolumeX class="size-5 text-[#adb5bd]" />
                {/if}
            </button>
        </div>
    </div>
</div>
