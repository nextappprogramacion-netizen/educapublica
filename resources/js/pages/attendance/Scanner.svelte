<script module lang="ts">
    import attendanceRoutes from '@/routes/attendance';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Control de Asistencia',
                href: attendanceRoutes.scan(),
            },
            {
                title: 'Escáner Cámara',
                href: attendanceRoutes.scanner(),
            },
        ],
    };
</script>

<!-- svelte-ignore state_referenced_locally -->
<script lang="ts">
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import { onMount } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import AttendanceRecentFeed from '@/components/attendance/AttendanceRecentFeed.svelte';
    import AttendanceResultBanner from '@/components/attendance/AttendanceResultBanner.svelte';
    import ScannerCamera from '@/modules/qr-scanner/components/ScannerCamera.svelte';
    import ScannerHeader from '@/modules/qr-scanner/components/ScannerHeader.svelte';
    import ScannerModeSelector from '@/modules/qr-scanner/components/ScannerModeSelector.svelte';
    import { AttendanceApiService } from '@/modules/qr-scanner/services/attendance-api.service';
    import { QrAudioService } from '@/modules/qr-scanner/services/qr-audio.service';
    import { QrCameraService } from '@/modules/qr-scanner/services/qr-camera.service';
    import { QrScannerService } from '@/modules/qr-scanner/services/qr-scanner.service';
    import type {
        CameraDevice,
        CameraError,
        InstitutionInfo,
        PendingRetryOperation,
        ScannerStatus,
    } from '@/modules/qr-scanner/types/scanner.types';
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
        qrUrlPattern = null,
        institution = {
            name: 'Institución Educativa',
            short_name: 'EDUCA',
            logo_url: null,
        },
    }: {
        gates: AttendanceGate[];
        metrics: AttendanceMetrics;
        recentEvents: AttendanceEventItem[];
        defaultGateId?: number | null;
        operatorName?: string | null;
        qrUrlPattern?: string | null;
        institution?: InstitutionInfo;
    } = $props();

    // Services (singleton per page lifecycle)
    const cameraService = new QrCameraService();
    const scannerService = new QrScannerService({
        urlPattern: qrUrlPattern,
        cooldownMs: 1800,
        scanIntervalMs: 180,
    });
    const audioService = new QrAudioService();
    const apiService = new AttendanceApiService();

    // Reactive UI state
    let mode = $state<AttendanceEventType>('ENTRY');
    let selectedGateId = $state<number>(defaultGateId || (gates[0]?.id ?? 0));
    let soundEnabled = $state<boolean>(true);
    let isOnline = $state<boolean>(
        typeof navigator !== 'undefined' ? navigator.onLine : true,
    );
    let status = $state<ScannerStatus>('idle');
    let isCameraActive = $state<boolean>(false);
    let cameras = $state<CameraDevice[]>([]);
    let selectedDeviceId = $state<string>('');
    let cameraError = $state<CameraError | null>(null);
    let videoEl = $state<HTMLVideoElement | null>(null);

    let lastScanResult = $state<ScanApiResponse | null>(null);
    let liveMetrics = $state<AttendanceMetrics>(metrics);
    let feedEvents = $state<AttendanceEventItem[]>(recentEvents);
    let pendingRetry = $state<PendingRetryOperation | null>(null);

    // Non-reactive guard to strictly serialize concurrent scan requests
    let inFlight = false;
    let wasCameraActiveBeforeHide = false;

    // Live Peru clock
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

    async function startCamera(deviceId?: string) {
        if (!videoEl || !selectedGateId) return;
        audioService.unlock();
        cameraError = null;
        status = 'initializing';

        try {
            await cameraService.startCamera(
                videoEl,
                deviceId || selectedDeviceId || undefined,
            );
            isCameraActive = true;
            status = 'scanning';

            const available = await cameraService.listCameras();
            cameras = available;
            if (!selectedDeviceId && available.length > 0) {
                const rear = available.find((c) => c.isRear);
                selectedDeviceId = (rear ?? available[0]).deviceId;
            }

            scannerService.setProcessingLock(false);
            scannerService.startDecoding(
                videoEl,
                (token) => void handleDecodedToken(token),
                () => handleInvalidQrFormat(),
            );
        } catch (err) {
            isCameraActive = false;
            cameraError = err as CameraError;
            status = 'camera_error';
            audioService.playError();
        }
    }

    function stopCamera() {
        scannerService.stopDecoding();
        cameraService.stopCamera();
        isCameraActive = false;
        if (status !== 'camera_error') {
            status = 'idle';
        }
    }

    async function switchCamera(deviceId: string) {
        selectedDeviceId = deviceId;
        if (isCameraActive) {
            await startCamera(deviceId);
        }
    }

    function handleInvalidQrFormat() {
        audioService.playError();
        lastScanResult = {
            success: false,
            status: 'REJECTED',
            reject_reason: 'QR_INVALID',
            message:
                'El código QR escaneado no corresponde a un carnet escolar válido de la institución.',
            is_duplicate: false,
        };
        status = 'error';
    }

    async function handleDecodedToken(token: string) {
        if (inFlight || !selectedGateId) {
            scannerService.setProcessingLock(false);
            return;
        }

        // Prevent creating a new movement if a previous network-failed scan is unresolved
        if (pendingRetry) {
            scannerService.setProcessingLock(false);
            return;
        }

        audioService.playDetected();
        const idempotencyKey = apiService.generateIdempotencyKey();
        await executeAttendanceRequest({
            token,
            mode,
            gateId: selectedGateId,
            idempotencyKey,
            source: 'CAMERA',
        });
    }

    async function retryPendingOperation() {
        if (!pendingRetry || inFlight) return;
        audioService.unlock();
        await executeAttendanceRequest(pendingRetry);
    }

    function discardPendingOperation() {
        pendingRetry = null;
        scannerService.setProcessingLock(false);
        if (isCameraActive) {
            status = 'scanning';
        }
    }

    async function executeAttendanceRequest(op: PendingRetryOperation) {
        inFlight = true;
        scannerService.setProcessingLock(true);
        status = 'processing';

        try {
            const outcome = await apiService.submitMovement({
                qrToken: op.token,
                mode: op.mode,
                gateId: op.gateId,
                idempotencyKey: op.idempotencyKey,
                source: op.source,
            });

            lastScanResult = outcome.response;

            if (outcome.isNetworkError) {
                pendingRetry = op;
                status = 'error';
                audioService.playNetworkError();
                return;
            }

            // Definitive response received from Attendance Engine -> clear any pending retry
            pendingRetry = null;

            if (outcome.response.metrics) {
                liveMetrics = outcome.response.metrics;
            }

            if (outcome.response.success) {
                status = 'success';
                if (outcome.response.is_duplicate) {
                    audioService.playDuplicate();
                } else {
                    if (op.mode === 'ENTRY') {
                        audioService.playEntrySuccess();
                    } else {
                        audioService.playExitSuccess();
                    }

                    const d = outcome.response.data;
                    if (d) {
                        const newFeedItem: AttendanceEventItem = {
                            id: d.event_id || Date.now(),
                            event_type: d.event_type || op.mode,
                            event_label:
                                d.event_label ||
                                (op.mode === 'ENTRY' ? 'Ingreso' : 'Salida'),
                            occurred_at:
                                d.occurred_at || new Date().toISOString(),
                            occurred_at_lima: d.occurred_at_lima || 'Ahora',
                            is_voided: false,
                            student_name: d.full_name,
                            student_code: d.student_code,
                            student_photo: d.photo_url,
                            classroom_name: d.classroom_name,
                            gate_name: d.gate_name,
                        };
                        feedEvents = [newFeedItem, ...feedEvents.slice(0, 14)];
                    }
                }
            } else {
                status = 'error';
                audioService.playError();
            }
        } finally {
            inFlight = false;
            if (!pendingRetry) {
                scannerService.setProcessingLock(false);
                if (isCameraActive) {
                    setTimeout(() => {
                        if (isCameraActive && !inFlight) {
                            status = 'scanning';
                        }
                    }, 900);
                }
            }
        }
    }

    function handleModeChange() {
        audioService.unlock();
        scannerService.resetCooldown();
    }

    function handleKeyDown(e: KeyboardEvent) {
        if (e.key === 'F2' && !inFlight && !pendingRetry) {
            e.preventDefault();
            mode = mode === 'ENTRY' ? 'EXIT' : 'ENTRY';
            handleModeChange();
        }
    }

    $effect(() => {
        audioService.enabled = soundEnabled;
    });

    onMount(() => {
        updatePeruClock();
        const clockTimer = setInterval(updatePeruClock, 1000);

        const onOnline = () => (isOnline = true);
        const onOffline = () => (isOnline = false);
        const onVisibilityChange = () => {
            if (document.hidden) {
                wasCameraActiveBeforeHide = isCameraActive;
                if (isCameraActive) {
                    stopCamera();
                }
            } else if (wasCameraActiveBeforeHide && !isCameraActive) {
                wasCameraActiveBeforeHide = false;
                void startCamera();
            }
        };

        window.addEventListener('online', onOnline);
        window.addEventListener('offline', onOffline);
        window.addEventListener('keydown', handleKeyDown);
        document.addEventListener('visibilitychange', onVisibilityChange);

        return () => {
            clearInterval(clockTimer);
            window.removeEventListener('online', onOnline);
            window.removeEventListener('offline', onOffline);
            window.removeEventListener('keydown', handleKeyDown);
            document.removeEventListener(
                'visibilitychange',
                onVisibilityChange,
            );
            scannerService.stopDecoding();
            cameraService.stopCamera();
        };
    });
</script>

<AppHead title="Escáner QR - Control de Asistencia" />

<div
    class="flex min-h-0 flex-1 flex-col overflow-hidden bg-[#f0f2f5] dark:bg-neutral-950"
>
    <!-- Header -->
    <ScannerHeader
        {institution}
        {operatorName}
        {gates}
        bind:selectedGateId
        bind:soundEnabled
        {isOnline}
        {peruDate}
        {peruTime}
        onToggleSound={() => audioService.unlock()}
    />

    {#if gates.length === 0}
        <div
            class="flex shrink-0 items-center gap-2 border-b border-amber-300 bg-amber-50 px-4 py-2 text-[12px] font-medium text-amber-900 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
        >
            <AlertTriangle class="size-4 shrink-0 text-amber-600" />
            <span>
                No hay puertas activas configuradas. Configure al menos una puerta en la pestaña Puertas.
            </span>
        </div>
    {/if}

    <!-- Main Tablet-First Workspace -->
    <div class="min-h-0 flex-1 overflow-y-auto p-3.5 md:p-4">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-4 lg:grid-cols-12">
            <!-- Left Column: Mode Selector + Compact KPIs + Recent Feed (4 cols) -->
            <div class="flex flex-col gap-4 lg:col-span-4">
                <ScannerModeSelector
                    bind:mode
                    disabled={status === 'processing' || Boolean(pendingRetry)}
                    onModeChange={handleModeChange}
                />

                <!-- Compact Operational KPI Strip -->
                <div
                    class="grid grid-cols-3 divide-x divide-[#dee2e6] border border-[#dee2e6] bg-white text-center dark:divide-neutral-800 dark:border-neutral-800 dark:bg-neutral-900"
                >
                    <div class="px-2 py-2.5">
                        <span
                            class="text-[10px] font-bold uppercase text-[#6c757d]"
                        >
                            En Sede
                        </span>
                        <p class="text-xl font-bold text-[#00A09D]">
                            {liveMetrics.total_inside}
                        </p>
                    </div>
                    <div class="px-2 py-2.5">
                        <span
                            class="text-[10px] font-bold uppercase text-[#6c757d]"
                        >
                            Ingresos
                        </span>
                        <p class="text-xl font-bold text-[#212529] dark:text-white">
                            {liveMetrics.entries_today}
                        </p>
                    </div>
                    <div class="px-2 py-2.5">
                        <span
                            class="text-[10px] font-bold uppercase text-[#6c757d]"
                        >
                            Salidas
                        </span>
                        <p class="text-xl font-bold text-[#714B67] dark:text-purple-300">
                            {liveMetrics.exits_today}
                        </p>
                    </div>
                </div>

                <!-- Pending Retry Banner on Network Error (preserves exact idempotency key) -->
                {#if pendingRetry}
                    <div
                        class="border border-amber-400 border-l-4 border-l-amber-600 bg-amber-50 p-3.5 dark:border-amber-800 dark:bg-amber-950/50"
                    >
                        <p
                            class="text-[12px] font-bold uppercase text-amber-900 dark:text-amber-300"
                        >
                            Operación pendiente de confirmación
                        </p>
                        <p class="mt-1 text-[12px] text-amber-800 dark:text-amber-200">
                            No se pudo confirmar el movimiento por error de red. Reintente con la misma clave de seguridad para evitar duplicados.
                        </p>
                        <div class="mt-3 flex gap-2">
                            <button
                                type="button"
                                onclick={retryPendingOperation}
                                class="inline-flex h-11 flex-1 items-center justify-center gap-1.5 bg-[#00A09D] px-3 text-[12px] font-bold uppercase text-white hover:bg-[#008784]"
                            >
                                <RefreshCw class="size-4" />
                                <span>Reintentar</span>
                            </button>
                            <button
                                type="button"
                                onclick={discardPendingOperation}
                                class="h-11 border border-[#ced4da] bg-white px-3 text-[12px] font-semibold uppercase text-[#4c4c4c] hover:bg-[#f8f9fa]"
                            >
                                Cancelar
                            </button>
                        </div>
                    </div>
                {/if}

                <!-- Recent Movements -->
                <div class="min-h-[260px] flex-1 lg:max-h-[340px]">
                    <AttendanceRecentFeed events={feedEvents} />
                </div>
            </div>

            <!-- Right Column: Camera Preview + Scan Result Banner (8 cols) -->
            <div class="flex flex-col gap-4 lg:col-span-8">
                <ScannerCamera
                    bind:videoEl
                    {status}
                    {mode}
                    {cameras}
                    bind:selectedDeviceId
                    {cameraError}
                    {isCameraActive}
                    disabled={gates.length === 0}
                    onStartCamera={() => void startCamera()}
                    onStopCamera={stopCamera}
                    onSwitchCamera={(id) => void switchCamera(id)}
                />

                <AttendanceResultBanner lastResult={lastScanResult} />
            </div>
        </div>
    </div>
</div>
