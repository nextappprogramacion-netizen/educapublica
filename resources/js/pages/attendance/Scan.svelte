<script module lang="ts">
    import attendanceRoutes from '@/routes/attendance';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Terminal de Asistencia',
                href: attendanceRoutes.scan(),
            },
        ],
    };
</script>

<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import Clock from '@lucide/svelte/icons/clock';
    import DoorOpen from '@lucide/svelte/icons/door-open';
    import History from '@lucide/svelte/icons/history';
    import Loader2 from '@lucide/svelte/icons/loader-2';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import User from '@lucide/svelte/icons/user';
    import Volume2 from '@lucide/svelte/icons/volume-2';
    import VolumeX from '@lucide/svelte/icons/volume-x';
    import { onMount } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import AttendanceMetricsBar from '@/components/attendance/AttendanceMetricsBar.svelte';
    import AttendanceModeSwitch from '@/components/attendance/AttendanceModeSwitch.svelte';
    import AttendanceRecentFeed from '@/components/attendance/AttendanceRecentFeed.svelte';
    import AttendanceResultBanner from '@/components/attendance/AttendanceResultBanner.svelte';
    import { toUrl } from '@/lib/utils';
    import type {
        AttendanceEventItem,
        AttendanceEventType,
        AttendanceGate,
        AttendanceMetrics,
        ScanApiResponse,
    } from '@/types/attendance';

    let {
        gates = [],
        metrics = {
            total_inside: 0,
            entries_today: 0,
            exits_today: 0,
            total_scans_today: 0,
        },
        recentEvents = [],
        defaultGateId = null,
        operatorName = null,
    }: {
        gates: AttendanceGate[];
        metrics: AttendanceMetrics;
        recentEvents: AttendanceEventItem[];
        defaultGateId?: number | null;
        operatorName?: string | null;
    } = $props();

    // Live Peru clock (America/Lima)
    let peruDate = $state('');
    let peruTime = $state('');

    function updatePeruClock() {
        const now = new Date();
        peruDate = new Intl.DateTimeFormat('es-PE', {
            timeZone: 'America/Lima',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
        }).format(now);
        peruTime = new Intl.DateTimeFormat('es-PE', {
            timeZone: 'America/Lima',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        }).format(now);
    }

    // State
    let selectedMode = $state<AttendanceEventType>('ENTRY');
    let selectedGateId = $state<number>(defaultGateId || (gates[0]?.id ?? 0));
    let qrInput = $state<string>('');
    let inputEl = $state<HTMLInputElement | null>(null);
    let isProcessing = $state<boolean>(false);
    let soundEnabled = $state<boolean>(true);
    let lastScanResult = $state<ScanApiResponse | null>(null);
    let liveMetrics = $state<AttendanceMetrics>(metrics);
    let feedEvents = $state<AttendanceEventItem[]>(recentEvents);

    // Audio Feedback using Web Audio API
    function playAudioFeedback(type: 'success' | 'error' | 'duplicate') {
        if (!soundEnabled || typeof window === 'undefined') return;
        try {
            const ctx = new (window.AudioContext ||
                (window as any).webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);

            if (type === 'success') {
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(
                    880,
                    ctx.currentTime + 0.15,
                );
                gain.gain.setValueAtTime(0.3, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(
                    0.01,
                    ctx.currentTime + 0.2,
                );
                osc.start();
                osc.stop(ctx.currentTime + 0.2);
            } else if (type === 'duplicate') {
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(440, ctx.currentTime);
                gain.gain.setValueAtTime(0.3, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(
                    0.01,
                    ctx.currentTime + 0.25,
                );
                osc.start();
                osc.stop(ctx.currentTime + 0.25);
            } else {
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(220, ctx.currentTime);
                gain.gain.setValueAtTime(0.35, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(
                    0.01,
                    ctx.currentTime + 0.3,
                );
                osc.start();
                osc.stop(ctx.currentTime + 0.3);
            }
        } catch {
            // Audio context not allowed or failed
        }
    }

    // Process QR Scan
    async function handleScanSubmit(e?: Event) {
        if (e) e.preventDefault();

        const token = qrInput.trim();
        if (!token || isProcessing || !selectedGateId) return;

        isProcessing = true;
        const idempotencyKey = crypto.randomUUID();

        try {
            const response = await fetch(
                toUrl(attendanceRoutes.scan.process()),
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN':
                            (
                                document.querySelector(
                                    'meta[name="csrf-token"]',
                                ) as HTMLMetaElement
                            )?.content || '',
                    },
                    body: JSON.stringify({
                        qr_token: token,
                        event_type: selectedMode,
                        gate_id: selectedGateId,
                        idempotency_key: idempotencyKey,
                        source: 'SCANNER',
                    }),
                },
            );

            const result: ScanApiResponse = await response.json();
            lastScanResult = result;

            if (result.success) {
                if (result.is_duplicate) {
                    playAudioFeedback('duplicate');
                } else {
                    playAudioFeedback('success');

                    if (result.data) {
                        const newFeedItem: AttendanceEventItem = {
                            id: result.data.event_id || Date.now(),
                            event_type: result.data.event_type || selectedMode,
                            event_label:
                                result.data.event_label ||
                                (selectedMode === 'ENTRY'
                                    ? 'Ingreso'
                                    : 'Salida'),
                            occurred_at:
                                result.data.occurred_at ||
                                new Date().toISOString(),
                            occurred_at_lima:
                                result.data.occurred_at_lima || 'Ahora',
                            is_voided: false,
                            student_name: result.data.full_name,
                            student_code: result.data.student_code,
                            student_photo: result.data.photo_url,
                            classroom_name: result.data.classroom_name,
                            gate_name: result.data.gate_name,
                        };
                        feedEvents = [newFeedItem, ...feedEvents.slice(0, 14)];
                    }
                }
            } else {
                playAudioFeedback('error');
            }

            if (result.metrics) {
                liveMetrics = result.metrics;
            }
        } catch {
            lastScanResult = {
                success: false,
                status: 'REJECTED',
                reject_reason: 'NETWORK_ERROR',
                message:
                    'Error de conexión con el servidor. Verifique su red.',
                is_duplicate: false,
            };
            playAudioFeedback('error');
        } finally {
            qrInput = '';
            isProcessing = false;
            setTimeout(() => {
                inputEl?.focus();
            }, 50);
        }
    }

    // Keyboard Shortcuts
    function handleKeyDown(e: KeyboardEvent) {
        if (e.key === 'F2') {
            e.preventDefault();
            selectedMode = selectedMode === 'ENTRY' ? 'EXIT' : 'ENTRY';
            return;
        }

        if (
            document.activeElement !== inputEl &&
            e.key.length === 1 &&
            !e.ctrlKey &&
            !e.altKey &&
            !e.metaKey
        ) {
            inputEl?.focus();
        }
    }

    onMount(() => {
        updatePeruClock();
        const clockInterval = setInterval(updatePeruClock, 1000);
        inputEl?.focus();
        window.addEventListener('keydown', handleKeyDown);
        return () => {
            clearInterval(clockInterval);
            window.removeEventListener('keydown', handleKeyDown);
        };
    });
</script>

<AppHead title="Terminal de Control de Asistencia" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f0f2f5] dark:bg-neutral-950"
>
    <!-- Odoo 13 Control Panel -->
    <div
        class="shrink-0 border-b border-[#dee2e6] bg-white px-4 py-2.5 dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="size-2.5 bg-[#00A09D]"></span>
                    <h1
                        class="text-[17px] font-semibold tracking-tight text-[#212529] dark:text-white"
                    >
                        Terminal de Asistencia QR
                    </h1>
                </div>
                <p class="text-[12px] text-[#6c757d]">
                    Punto de control en tiempo real. Presione
                    <kbd
                        class="border border-[#ced4da] bg-[#f8f9fa] px-1 py-0.5 font-mono text-[10px] font-semibold text-[#4c4c4c] dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                    >
                        F2
                    </kbd>
                    para alternar entre Ingreso y Salida.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <!-- Live Peru Clock + Operator -->
                <div
                    class="hidden h-8 items-center gap-2 border border-[#dee2e6] bg-[#f8f9fa] px-2.5 text-[12px] text-[#4c4c4c] xl:flex dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-300"
                >
                    <Clock class="size-3.5 text-[#00A09D]" />
                    <span class="font-mono font-semibold">{peruDate}</span>
                    <span class="text-[#adb5bd]">·</span>
                    <span class="font-mono font-bold text-[#212529] dark:text-white">
                        {peruTime}
                    </span>
                    {#if operatorName}
                        <span class="mx-0.5 h-3.5 w-px bg-[#dee2e6] dark:bg-neutral-700"></span>
                        <User class="size-3.5 text-[#714B67] dark:text-purple-400" />
                        <span class="max-w-[140px] truncate font-medium">
                            {operatorName}
                        </span>
                    {/if}
                </div>

                <!-- Gate Selector -->
                <div
                    class="flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-2.5 text-[12px] dark:border-neutral-700 dark:bg-neutral-900"
                >
                    <DoorOpen class="size-3.5 text-[#714B67] dark:text-purple-400" />
                    <span class="font-medium text-[#6c757d]">Puerta:</span>
                    <select
                        bind:value={selectedGateId}
                        disabled={gates.length === 0}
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

                <!-- Sound toggle -->
                <button
                    type="button"
                    onclick={() => (soundEnabled = !soundEnabled)}
                    class="flex size-8 items-center justify-center border border-[#ced4da] bg-white text-[#4c4c4c] transition-colors hover:bg-[#f8f9fa] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                    title={soundEnabled
                        ? 'Sonido activado'
                        : 'Sonido desactivado'}
                >
                    {#if soundEnabled}
                        <Volume2 class="size-4 text-[#00A09D]" />
                    {:else}
                        <VolumeX class="size-4 text-[#adb5bd]" />
                    {/if}
                </button>

                <Link
                    href={toUrl(attendanceRoutes.history())}
                    class="inline-flex h-8 items-center gap-1.5 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold uppercase tracking-wide text-[#4c4c4c] hover:bg-[#f8f9fa] hover:text-[#212529] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                >
                    <History class="size-3.5 text-[#714B67] dark:text-purple-400" />
                    <span>Historial</span>
                </Link>
            </div>
        </div>
    </div>

    {#if gates.length === 0}
        <div
            class="flex shrink-0 items-center gap-2.5 border-b border-amber-300 bg-amber-50 px-4 py-2 text-[12px] font-medium text-amber-900 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
        >
            <AlertTriangle class="size-4 shrink-0 text-amber-600" />
            <span>
                No existen puertas de control activas configuradas. Configure al menos una puerta para habilitar el registro de asistencia.
            </span>
        </div>
    {/if}

    <!-- Scrollable Terminal Workspace -->
    <div class="min-h-0 flex-1 overflow-y-auto p-4">
        <div class="mx-auto flex max-w-7xl flex-col gap-4">
            <!-- Metrics Bar -->
            <AttendanceMetricsBar metrics={liveMetrics} />

            <!-- Main Scanner Terminal Grid -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                <!-- Left: Scanning Controls and Banner (8 cols) -->
                <div class="space-y-4 lg:col-span-8">
                    <!-- Mode Selector Switch -->
                    <AttendanceModeSwitch
                        bind:mode={selectedMode}
                        disabled={isProcessing}
                    />

                    <!-- QR Reader Input Form -->
                    <div
                        class="border border-[#dee2e6] bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900"
                    >
                        <form onsubmit={handleScanSubmit}>
                            <div class="flex items-stretch gap-2">
                                <div class="relative flex-1">
                                    <div
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#6c757d]"
                                    >
                                        <QrCode class="size-5" />
                                    </div>
                                    <input
                                        bind:this={inputEl}
                                        bind:value={qrInput}
                                        type="text"
                                        autocomplete="off"
                                        spellcheck="false"
                                        placeholder={isProcessing
                                            ? 'Procesando lectura...'
                                            : 'Lector QR listo. Escanee credencial o ingrese código...'}
                                        disabled={isProcessing ||
                                            gates.length === 0}
                                        class="h-12 w-full border border-[#ced4da] bg-[#f8f9fa] pl-11 pr-4 font-mono text-[14px] font-medium text-[#212529] placeholder:text-[#6c757d] focus:border-[#00A09D] focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-950 dark:text-white"
                                    />
                                </div>

                                <button
                                    type="submit"
                                    disabled={isProcessing ||
                                        !qrInput.trim() ||
                                        !selectedGateId}
                                    class="inline-flex h-12 shrink-0 items-center gap-1.5 px-5 text-[12px] font-bold uppercase tracking-wide text-white transition-colors disabled:opacity-40 {selectedMode ===
                                    'ENTRY'
                                        ? 'bg-[#00A09D] hover:bg-[#008784]'
                                        : 'bg-[#714B67] hover:bg-[#5D3D54]'}"
                                >
                                    {#if isProcessing}
                                        <Loader2 class="size-4 animate-spin" />
                                        <span>Verificando</span>
                                    {:else}
                                        <span>Registrar</span>
                                    {/if}
                                </button>
                            </div>

                            <div
                                class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#6c757d]"
                            >
                                <span class="flex items-center gap-1.5">
                                    <span class="size-2 bg-[#00A09D]"></span>
                                    El foco del teclado se mantiene activo para lectores QR USB.
                                </span>
                                <span class="font-mono font-medium text-[#6c757d]">
                                    [Enter] para enviar
                                </span>
                            </div>
                        </form>
                    </div>

                    <!-- Result Banner -->
                    <AttendanceResultBanner lastResult={lastScanResult} />
                </div>

                <!-- Right: Recent Scans Stream (4 cols) -->
                <div class="lg:col-span-4 lg:max-h-[calc(100dvh-16rem)]">
                    <AttendanceRecentFeed events={feedEvents} />
                </div>
            </div>
        </div>
    </div>
</div>
