import type { CameraDevice, CameraError } from '../types/scanner.types';

export class QrCameraService {
    private activeStream: MediaStream | null = null;
    private activeVideoEl: HTMLVideoElement | null = null;
    private isStarting = false;

    /**
     * Check whether the current browser context can access camera hardware.
     */
    checkAvailability(): CameraError | null {
        if (typeof window === 'undefined' || typeof navigator === 'undefined') {
            return {
                code: 'UNSUPPORTED_BROWSER',
                message: 'El entorno actual no soporta acceso a cámara.',
            };
        }

        if (!window.isSecureContext) {
            return {
                code: 'INSECURE_CONTEXT',
                message:
                    'El acceso a la cámara requiere una conexión segura (HTTPS) o entorno local.',
            };
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            return {
                code: 'UNSUPPORTED_BROWSER',
                message:
                    'Este navegador no soporta la API de cámara (MediaDevices). Use Chrome o Edge actualizado.',
            };
        }

        return null;
    }

    /**
     * Enumerate available video input devices, prioritizing rear cameras.
     */
    async listCameras(): Promise<CameraDevice[]> {
        if (!navigator.mediaDevices?.enumerateDevices) {
            return [];
        }

        const devices = await navigator.mediaDevices.enumerateDevices();
        const videoDevices = devices.filter((d) => d.kind === 'videoinput');

        return videoDevices.map((device, index) => {
            const rawLabel = device.label?.trim() || `Cámara ${index + 1}`;
            const isRear = /back|rear|environment|trasera|posterior/i.test(
                rawLabel,
            );
            return {
                deviceId: device.deviceId,
                label: rawLabel,
                isRear,
            };
        });
    }

    /**
     * Start camera preview on the provided HTMLVideoElement.
     * Prevents concurrent camera startups and always releases prior tracks.
     */
    async startCamera(
        videoEl: HTMLVideoElement,
        deviceId?: string,
    ): Promise<MediaStream> {
        const availabilityError = this.checkAvailability();
        if (availabilityError) {
            throw availabilityError;
        }

        if (this.isStarting) {
            throw {
                code: 'CAMERA_IN_USE',
                message: 'La cámara ya se está inicializando.',
            } satisfies CameraError;
        }

        this.isStarting = true;

        try {
            // Ensure any previous stream is cleanly released first
            this.stopCamera();

            const videoConstraints: MediaTrackConstraints = deviceId
                ? {
                      deviceId: { exact: deviceId },
                      width: { ideal: 1280 },
                      height: { ideal: 720 },
                  }
                : {
                      facingMode: { ideal: 'environment' },
                      width: { ideal: 1280 },
                      height: { ideal: 720 },
                  };

            let stream: MediaStream;
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    audio: false,
                    video: videoConstraints,
                });
            } catch (err) {
                // Fallback to any available video device if ideal/exact constraints fail
                if (
                    !deviceId &&
                    err instanceof DOMException &&
                    err.name === 'OverconstrainedError'
                ) {
                    stream = await navigator.mediaDevices.getUserMedia({
                        audio: false,
                        video: true,
                    });
                } else {
                    throw err;
                }
            }

            this.activeStream = stream;
            this.activeVideoEl = videoEl;

            videoEl.srcObject = stream;
            videoEl.setAttribute('playsinline', 'true');
            videoEl.muted = true;
            await videoEl.play();

            return stream;
        } catch (err) {
            this.stopCamera();
            throw this.mapCameraError(err);
        } finally {
            this.isStarting = false;
        }
    }

    /**
     * Stop all active video tracks and detach from the video element.
     */
    stopCamera(): void {
        if (this.activeStream) {
            for (const track of this.activeStream.getTracks()) {
                track.stop();
            }
            this.activeStream = null;
        }

        if (this.activeVideoEl) {
            this.activeVideoEl.pause();
            this.activeVideoEl.srcObject = null;
            this.activeVideoEl = null;
        }
    }

    get isActive(): boolean {
        return Boolean(
            this.activeStream &&
            this.activeStream
                .getVideoTracks()
                .some((t) => t.readyState === 'live'),
        );
    }

    private mapCameraError(err: unknown): CameraError {
        if (
            typeof err === 'object' &&
            err !== null &&
            'code' in err &&
            'message' in err
        ) {
            return err as CameraError;
        }

        if (err instanceof DOMException) {
            switch (err.name) {
                case 'NotAllowedError':
                case 'PermissionDeniedError':
                    return {
                        code: 'PERMISSION_DENIED',
                        message:
                            'Permiso de cámara denegado. Habilite el acceso a la cámara en la configuración del navegador y vuelva a intentar.',
                    };
                case 'NotFoundError':
                case 'DevicesNotFoundError':
                    return {
                        code: 'NO_CAMERA_FOUND',
                        message:
                            'No se detectó ninguna cámara disponible en este dispositivo.',
                    };
                case 'NotReadableError':
                case 'TrackStartError':
                    return {
                        code: 'CAMERA_IN_USE',
                        message:
                            'La cámara está siendo utilizada por otra aplicación. Ciérrela e intente nuevamente.',
                    };
                default:
                    return {
                        code: 'UNKNOWN_CAMERA_ERROR',
                        message:
                            'No se pudo iniciar la cámara. Verifique los permisos e intente nuevamente.',
                    };
            }
        }

        return {
            code: 'UNKNOWN_CAMERA_ERROR',
            message:
                'Error inesperado al inicializar la cámara del dispositivo.',
        };
    }
}
