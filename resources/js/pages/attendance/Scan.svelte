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
    import { onMount } from 'svelte';
    import Camera from '@lucide/svelte/icons/camera';
    import CameraOff from '@lucide/svelte/icons/camera-off';
    import DoorOpen from '@lucide/svelte/icons/door-open';
    import History from '@lucide/svelte/icons/history';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import Volume2 from '@lucide/svelte/icons/volume-2';
    import VolumeX from '@lucide/svelte/icons/volume-x';
    import AppHead from '@/components/AppHead.svelte';
    import AttendanceMetricsBar from '@/components/attendance/AttendanceMetricsBar.svelte';
    import AttendanceModeSwitch from '@/components/attendance/AttendanceModeSwitch.svelte';
    import AttendanceRecentFeed from '@/components/attendance/AttendanceRecentFeed.svelte';
    import AttendanceResultBanner from '@/components/attendance/AttendanceResultBanner.svelte';
    import { toUrl } from '@/lib/utils';
    import type { AttendanceEventItem, AttendanceGate, AttendanceMetrics, AttendanceEventType, ScanApiResponse } from '@/types/attendance';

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
    }: {
        gates: AttendanceGate[];
        metrics: AttendanceMetrics;
        recentEvents: AttendanceEventItem[];
        defaultGateId?: number | null;
    } = $props();

    // State
    let selectedMode = $state<AttendanceEventType>('ENTRY');
    let selectedGateId = $state<number>(defaultGateId || (gates[0]?.id ?? 1));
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
            const ctx = new (window.AudioContext || (window as any).webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);

            if (type === 'success') {
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
                osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.15); // A5
                gain.gain.setValueAtTime(0.3, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.2);
                osc.start();
                osc.stop(ctx.currentTime + 0.2);
            } else if (type === 'duplicate') {
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(440, ctx.currentTime);
                gain.gain.setValueAtTime(0.3, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.25);
                osc.start();
                osc.stop(ctx.currentTime + 0.25);
            } else {
                // Error double-beep
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(220, ctx.currentTime);
                gain.gain.setValueAtTime(0.35, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
                osc.start();
                osc.stop(ctx.currentTime + 0.3);
            }
        } catch (e) {
            // Audio context not allowed or failed
        }
    }

    // Process QR Scan
    async function handleScanSubmit(e?: Event) {
        if (e) e.preventDefault();

        const token = qrInput.trim();
        if (!token || isProcessing) return;

        isProcessing = true;
        const idempotencyKey = crypto.randomUUID();

        try {
            const response = await fetch(toUrl(attendanceRoutes.scan.process()), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
                },
                body: JSON.stringify({
                    qr_token: token,
                    event_type: selectedMode,
                    gate_id: selectedGateId,
                    idempotency_key: idempotencyKey,
                    source: 'SCANNER',
                }),
            });

            const result: ScanApiResponse = await response.json();
            lastScanResult = result;

            if (result.success) {
                if (result.is_duplicate) {
                    playAudioFeedback('duplicate');
                } else {
                    playAudioFeedback('success');

                    // Prepend new movement to recent feed
                    if (result.data) {
                        const newFeedItem: AttendanceEventItem = {
                            id: result.data.event_id || Date.now(),
                            event_type: result.data.event_type || selectedMode,
                            event_label: result.data.event_label || (selectedMode === 'ENTRY' ? 'Ingreso' : 'Salida'),
                            occurred_at: result.data.occurred_at || new Date().toISOString(),
                            occurred_at_lima: result.data.occurred_at_lima || 'Ahora',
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
        } catch (error) {
            lastScanResult = {
                success: false,
                status: 'REJECTED',
                reject_reason: 'NETWORK_ERROR',
                message: 'Error de conexión con el servidor. Verifique su red.',
                is_duplicate: false,
            };
            playAudioFeedback('error');
        } finally {
            qrInput = '';
            isProcessing = false;
            // Always keep focus on scanner input
            setTimeout(() => {
                inputEl?.focus();
            }, 50);
        }
    }

    // Keyboard Shortcuts
    function handleKeyDown(e: KeyboardEvent) {
        // F2 switches mode between ENTRY and EXIT
        if (e.key === 'F2') {
            e.preventDefault();
            selectedMode = selectedMode === 'ENTRY' ? 'EXIT' : 'ENTRY';
            return;
        }

        // If not typing in input, redirect focus to scanner input
        if (document.activeElement !== inputEl && e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
            inputEl?.focus();
        }
    }

    onMount(() => {
        inputEl?.focus();
        window.addEventListener('keydown', handleKeyDown);
        return () => window.removeEventListener('keydown', handleKeyDown);
    });
</script>

<AppHead title="Terminal de Control de Asistencia" />

<div class="space-y-6">
    <!-- Top Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex h-3 w-3 rounded-full bg-emerald-500 animate-pulse"></span>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">
                    Terminal de Asistencia QR
                </h1>
            </div>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Punto de control en tiempo real. Presione <kbd class="rounded border border-neutral-300 bg-neutral-100 px-1 py-0.5 font-mono text-[10px] text-neutral-700 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300">F2</kbd> para alternar entre Ingreso y Salida.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <!-- Gate Selector -->
            <div class="flex items-center gap-1.5 rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs shadow-xs dark:border-neutral-800 dark:bg-neutral-900">
                <DoorOpen class="h-4 w-4 text-neutral-500" />
                <span class="font-medium text-neutral-500">Puerta:</span>
                <select
                    bind:value={selectedGateId}
                    class="bg-transparent font-bold text-neutral-900 focus:outline-none dark:text-white"
                >
                    {#each gates as gate}
                        <option value={gate.id}>{gate.name}</option>
                    {/each}
                </select>
            </div>

            <!-- Sound toggle -->
            <button
                type="button"
                onclick={() => soundEnabled = !soundEnabled}
                class="flex h-9 w-9 items-center justify-center rounded-lg border border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400 dark:hover:bg-neutral-800"
                title={soundEnabled ? 'Sonido activado' : 'Sonido desactivado'}
            >
                {#if soundEnabled}
                    <Volume2 class="h-4 w-4 text-emerald-600" />
                {:else}
                    <VolumeX class="h-4 w-4 text-neutral-400" />
                {/if}
            </button>
        </div>
    </div>

    <!-- Metrics Bar -->
    <AttendanceMetricsBar metrics={liveMetrics} />

    <!-- Main Scanner Terminal Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Scanning Controls and Banner (8 cols) -->
        <div class="lg:col-span-8 space-y-5">
            <!-- Mode Selector Switch -->
            <AttendanceModeSwitch
                bind:mode={selectedMode}
                disabled={isProcessing}
            />

            <!-- QR Reader Input Form -->
            <div class="relative rounded-2xl border-2 border-neutral-200 bg-white p-5 shadow-sm dark:border-neutral-800 dark:bg-neutral-900">
                <form onsubmit={handleScanSubmit} class="relative">
                    <div class="flex items-center gap-3">
                        <div class="relative flex-1">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-neutral-400">
                                <QrCode class="h-6 w-6" />
                            </div>
                            <input
                                bind:this={inputEl}
                                bind:value={qrInput}
                                type="text"
                                autocomplete="off"
                                spellcheck="false"
                                placeholder={isProcessing ? 'Procesando lectura...' : 'Lector QR listo. Escanee credencial o ingrese código...'}
                                disabled={isProcessing}
                                class="w-full rounded-xl border-2 border-neutral-200 bg-neutral-50/70 py-4 pl-13 pr-28 text-base font-mono font-medium text-neutral-900 placeholder-neutral-400 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-700 dark:bg-neutral-800/60 dark:text-white dark:focus:border-white"
                            />

                            <button
                                type="submit"
                                disabled={isProcessing || !qrInput.trim()}
                                class="absolute inset-y-2 right-2 flex items-center gap-1.5 rounded-lg px-4 text-xs font-bold text-white transition-all focus:outline-none disabled:opacity-40 {selectedMode === 'ENTRY' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-blue-600 hover:bg-blue-700'}"
                            >
                                {#if isProcessing}
                                    <div class="h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></div>
                                    <span>Verificando</span>
                                {:else}
                                    <span>Registrar</span>
                                {/if}
                            </button>
                        </div>
                    </div>

                    <div class="mt-2.5 flex items-center justify-between text-[11px] text-neutral-500 dark:text-neutral-400">
                        <span class="flex items-center gap-1.5">
                            <span class="inline-block h-2 w-2 rounded-full bg-emerald-500"></span>
                            El foco del teclado se mantiene activo para lectores de código de barras / QR USB.
                        </span>
                        <span class="font-medium text-neutral-400">
                            Presione [Enter] para enviar
                        </span>
                    </div>
                </form>
            </div>

            <!-- Big Result Card (Green / Blue / Red) -->
            <AttendanceResultBanner lastResult={lastScanResult} />
        </div>

        <!-- Right: Recent Scans Stream (4 cols) -->
        <div class="lg:col-span-4">
            <AttendanceRecentFeed events={feedEvents} />
        </div>
    </div>
</div>
