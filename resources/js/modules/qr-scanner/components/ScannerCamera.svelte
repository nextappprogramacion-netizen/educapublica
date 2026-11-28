<script lang="ts">
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import Camera from '@lucide/svelte/icons/camera';
    import CameraOff from '@lucide/svelte/icons/camera-off';
    import Loader2 from '@lucide/svelte/icons/loader-2';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import type { AttendanceEventType } from '@/types/attendance';
    import type {
        CameraDevice,
        CameraError,
        ScannerStatus,
    } from '../types/scanner.types';

    let {
        videoEl = $bindable(null),
        status = 'idle',
        mode = 'ENTRY',
        cameras = [],
        selectedDeviceId = $bindable(''),
        cameraError = null,
        isCameraActive = false,
        disabled = false,
        onStartCamera,
        onStopCamera,
        onSwitchCamera,
    }: {
        videoEl: HTMLVideoElement | null;
        status: ScannerStatus;
        mode: AttendanceEventType;
        cameras: CameraDevice[];
        selectedDeviceId: string;
        cameraError: CameraError | null;
        isCameraActive: boolean;
        disabled?: boolean;
        onStartCamera: () => void;
        onStopCamera: () => void;
        onSwitchCamera: (deviceId: string) => void;
    } = $props();

    const frameAccent = $derived(
        mode === 'ENTRY' ? 'border-[#00A09D]' : 'border-[#714B67]',
    );
</script>

<div
    class="flex flex-col border border-[#dee2e6] bg-white dark:border-neutral-800 dark:bg-neutral-900"
>
    <!-- Camera Toolbar (44px touch targets) -->
    <div
        class="flex flex-wrap items-center justify-between gap-2 border-b border-[#dee2e6] bg-[#f8f9fa] px-3.5 py-2 dark:border-neutral-800 dark:bg-neutral-950"
    >
        <div class="flex items-center gap-2">
            <span
                class="size-2.5 {isCameraActive
                    ? mode === 'ENTRY'
                        ? 'bg-[#00A09D]'
                        : 'bg-[#714B67]'
                    : 'bg-[#adb5bd]'}"
            ></span>
            <span
                class="text-[12px] font-bold uppercase tracking-wider text-[#4c4c4c] dark:text-neutral-200"
            >
                {#if status === 'initializing'}
                    Iniciando cámara...
                {:else if status === 'processing'}
                    Verificando credencial...
                {:else if isCameraActive}
                    Cámara activa · Modo {mode === 'ENTRY' ? 'INGRESO' : 'SALIDA'}
                {:else}
                    Cámara detenida
                {/if}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {#if cameras.length > 1}
                <select
                    value={selectedDeviceId}
                    onchange={(e) =>
                        onSwitchCamera((e.currentTarget as HTMLSelectElement).value)}
                    aria-label="Seleccionar cámara"
                    class="h-11 max-w-[200px] border border-[#ced4da] bg-white px-2.5 text-[12px] font-medium text-[#212529] focus:border-[#00A09D] focus:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-white"
                >
                    {#each cameras as cam (cam.deviceId)}
                        <option value={cam.deviceId}>
                            {cam.label}{cam.isRear ? ' (Trasera)' : ''}
                        </option>
                    {/each}
                </select>
            {/if}

            {#if isCameraActive}
                <button
                    type="button"
                    onclick={onStopCamera}
                    class="inline-flex h-11 items-center gap-2 border border-rose-300 bg-rose-50 px-4 text-[12px] font-bold uppercase tracking-wide text-rose-700 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300"
                >
                    <CameraOff class="size-4" />
                    <span>Detener Cámara</span>
                </button>
            {:else}
                <button
                    type="button"
                    {disabled}
                    onclick={onStartCamera}
                    class="inline-flex h-11 items-center gap-2 bg-[#00A09D] px-4 text-[12px] font-bold uppercase tracking-wide text-white hover:bg-[#008784] disabled:opacity-40"
                >
                    <Camera class="size-4" />
                    <span>Activar Cámara</span>
                </button>
            {/if}
        </div>
    </div>

    <!-- Video Preview Area -->
    <div
        class="relative flex aspect-video max-h-[420px] w-full items-center justify-center overflow-hidden bg-[#181b1f]"
    >
        <!-- Live video element -->
        <video
            bind:this={videoEl}
            playsinline
            muted
            class="h-full w-full object-cover {isCameraActive ? 'block' : 'hidden'}"
        ></video>

        <!-- Viewfinder Guide Overlay when camera is active -->
        {#if isCameraActive}
            <div
                class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center"
            >
                <div
                    class="relative h-52 w-52 sm:h-60 sm:w-60 {status ===
                    'processing'
                        ? 'opacity-60'
                        : 'opacity-100'}"
                >
                    <!-- 4 Corner Brackets -->
                    <span
                        class="absolute left-0 top-0 h-8 w-8 border-l-4 border-t-4 {frameAccent}"
                    ></span>
                    <span
                        class="absolute right-0 top-0 h-8 w-8 border-r-4 border-t-4 {frameAccent}"
                    ></span>
                    <span
                        class="absolute bottom-0 left-0 h-8 w-8 border-b-4 border-l-4 {frameAccent}"
                    ></span>
                    <span
                        class="absolute bottom-0 right-0 h-8 w-8 border-b-4 border-r-4 {frameAccent}"
                    ></span>

                    {#if status === 'processing'}
                        <div
                            class="flex h-full w-full items-center justify-center bg-black/40"
                        >
                            <Loader2 class="size-10 animate-spin text-white" />
                        </div>
                    {/if}
                </div>

                <div
                    class="mt-4 bg-black/70 px-3.5 py-1.5 text-[12px] font-semibold text-white"
                >
                    {status === 'processing'
                        ? 'Validando asistencia con el servidor...'
                        : 'Coloque el código QR frente a la cámara'}
                </div>
            </div>
        {:else if status === 'initializing'}
            <div class="flex flex-col items-center gap-3 p-6 text-center text-white">
                <Loader2 class="size-9 animate-spin text-[#00A09D]" />
                <p class="text-[14px] font-semibold">
                    Solicitando permiso e inicializando cámara...
                </p>
                <p class="max-w-sm text-[12px] text-neutral-300">
                    Autorice el acceso a la cámara en su navegador para leer carnets QR escolares.
                </p>
            </div>
        {:else if cameraError}
            <div class="flex max-w-md flex-col items-center gap-3 p-6 text-center">
                <div
                    class="flex size-12 items-center justify-center bg-rose-600 text-white"
                >
                    <AlertTriangle class="size-6" />
                </div>
                <h3 class="text-[15px] font-bold text-white">
                    No se pudo activar la cámara
                </h3>
                <p class="text-[13px] text-neutral-300">
                    {cameraError.message}
                </p>
                <button
                    type="button"
                    onclick={onStartCamera}
                    class="mt-1 inline-flex h-11 items-center gap-2 bg-[#00A09D] px-5 text-[12px] font-bold uppercase tracking-wide text-white hover:bg-[#008784]"
                >
                    <RefreshCw class="size-4" />
                    <span>Reintentar Cámara</span>
                </button>
            </div>
        {:else}
            <div class="flex max-w-md flex-col items-center gap-3 p-6 text-center">
                <div
                    class="flex size-14 items-center justify-center border border-neutral-700 bg-neutral-800 text-neutral-300"
                >
                    <Camera class="size-7" />
                </div>
                <h3 class="text-[15px] font-semibold text-white">
                    Cámara lista para escanear carnets QR
                </h3>
                <p class="text-[12px] text-neutral-400">
                    Se solicitará acceso a la cámara trasera de su dispositivo para leer los códigos QR en tiempo real sin guardar imágenes ni tokens.
                </p>
                <button
                    type="button"
                    {disabled}
                    onclick={onStartCamera}
                    class="mt-1 inline-flex h-11 items-center gap-2 bg-[#00A09D] px-5 text-[12px] font-bold uppercase tracking-wide text-white hover:bg-[#008784] disabled:opacity-40"
                >
                    <Camera class="size-4" />
                    <span>Activar Cámara Ahora</span>
                </button>
            </div>
        {/if}
    </div>
</div>
