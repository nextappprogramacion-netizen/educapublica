import { BrowserQRCodeReader } from '@zxing/browser';
import { BarcodeFormat, DecodeHintType } from '@zxing/library';

export interface QrScannerOptions {
    urlPattern?: string | null;
    cooldownMs?: number;
    scanIntervalMs?: number;
}

const HEX_TOKEN_REGEX = /^[a-f0-9]{64}$/i;

export class QrScannerService {
    private reader: BrowserQRCodeReader;
    private urlPattern: string | null;
    private cooldownMs: number;
    private scanIntervalMs: number;

    private isRunning = false;
    private isLocked = false;
    private lastAcceptedHash = '';
    private lastAcceptedAt = 0;
    private rafId: number | null = null;
    private lastFrameTime = 0;
    private canvas: HTMLCanvasElement | null = null;
    private ctx: CanvasRenderingContext2D | null = null;
    private nativeDetector: {
        detect: (
            source: ImageBitmapSource,
        ) => Promise<Array<{ rawValue: string }>>;
    } | null = null;

    constructor(options: QrScannerOptions = {}) {
        const hints = new Map();
        hints.set(DecodeHintType.POSSIBLE_FORMATS, [BarcodeFormat.QR_CODE]);
        this.reader = new BrowserQRCodeReader(hints);
        this.urlPattern = options.urlPattern ?? null;
        this.cooldownMs = options.cooldownMs ?? 1800;
        this.scanIntervalMs = options.scanIntervalMs ?? 180;

        if (typeof window !== 'undefined' && 'BarcodeDetector' in window) {
            try {
                const DetectorCtor = (window as any).BarcodeDetector;
                this.nativeDetector = new DetectorCtor({
                    formats: ['qr_code'],
                });
            } catch {
                this.nativeDetector = null;
            }
        }
    }

    /**
     * Validate and normalize raw QR text according to QrIdentification module contract.
     * Returns the extracted opaque token if valid, or null if invalid.
     * Never logs or exposes the token.
     */
    extractValidToken(rawContent: string): string | null {
        const trimmed = rawContent.trim();
        if (!trimmed) {
            return null;
        }

        let candidate = trimmed;

        if (this.urlPattern && this.urlPattern.includes('{token}')) {
            const prefix = this.urlPattern.split('{token}')[0];
            if (candidate.startsWith(prefix)) {
                candidate = candidate.slice(prefix.length).trim();
            }
        }

        if (!HEX_TOKEN_REGEX.test(candidate)) {
            return null;
        }

        return candidate;
    }

    /**
     * Lock/unlock processing while an API request is in flight.
     */
    setProcessingLock(locked: boolean): void {
        this.isLocked = locked;
    }

    /**
     * Reset duplicate cooldown (e.g., when switching modes or resetting scanner).
     */
    resetCooldown(): void {
        this.lastAcceptedHash = '';
        this.lastAcceptedAt = 0;
    }

    /**
     * Begin throttled frame-by-frame QR decoding from an active HTMLVideoElement.
     */
    startDecoding(
        videoEl: HTMLVideoElement,
        onValidToken: (token: string) => void,
        onInvalidQr?: () => void,
    ): void {
        this.stopDecoding();
        this.isRunning = true;
        this.lastFrameTime = 0;

        if (!this.canvas) {
            this.canvas = document.createElement('canvas');
            this.ctx = this.canvas.getContext('2d', {
                willReadFrequently: true,
            });
        }

        const loop = async (timestamp: number) => {
            if (!this.isRunning) return;

            if (
                !this.isLocked &&
                videoEl.readyState >= HTMLMediaElement.HAVE_ENOUGH_DATA &&
                videoEl.videoWidth > 0 &&
                timestamp - this.lastFrameTime >= this.scanIntervalMs
            ) {
                this.lastFrameTime = timestamp;
                const rawText = await this.decodeFrame(videoEl);

                if (rawText && !this.isLocked && this.isRunning) {
                    const token = this.extractValidToken(rawText);
                    const now = Date.now();

                    if (!token) {
                        if (now - this.lastAcceptedAt > this.cooldownMs) {
                            this.lastAcceptedAt = now;
                            onInvalidQr?.();
                        }
                    } else {
                        // Simple non-reversible fingerprint for same-card cooldown check
                        const fingerprint = `${token.slice(0, 8)}:${token.slice(-8)}`;
                        const isSameWithinCooldown =
                            fingerprint === this.lastAcceptedHash &&
                            now - this.lastAcceptedAt < this.cooldownMs;

                        if (!isSameWithinCooldown) {
                            this.lastAcceptedHash = fingerprint;
                            this.lastAcceptedAt = now;
                            this.isLocked = true;
                            onValidToken(token);
                        }
                    }
                }
            }

            if (this.isRunning) {
                this.rafId = requestAnimationFrame(loop);
            }
        };

        this.rafId = requestAnimationFrame(loop);
    }

    /**
     * Stop frame decoding loop cleanly.
     */
    stopDecoding(): void {
        this.isRunning = false;
        if (this.rafId !== null) {
            cancelAnimationFrame(this.rafId);
            this.rafId = null;
        }
    }

    private async decodeFrame(
        videoEl: HTMLVideoElement,
    ): Promise<string | null> {
        // Fast path: native hardware-accelerated BarcodeDetector when available
        if (this.nativeDetector) {
            try {
                const results = await this.nativeDetector.detect(videoEl);
                if (results.length > 0 && results[0]?.rawValue) {
                    return results[0].rawValue;
                }
            } catch {
                // Fall back to ZXing on detector error
            }
        }

        // Universal fallback: @zxing/browser canvas decoding
        if (!this.canvas || !this.ctx) {
            return null;
        }

        const targetW = Math.min(videoEl.videoWidth, 640);
        const scale = targetW / videoEl.videoWidth;
        const targetH = Math.round(videoEl.videoHeight * scale);

        if (this.canvas.width !== targetW || this.canvas.height !== targetH) {
            this.canvas.width = targetW;
            this.canvas.height = targetH;
        }

        this.ctx.drawImage(videoEl, 0, 0, targetW, targetH);

        try {
            const result = this.reader.decodeFromCanvas(this.canvas);
            return result?.getText() ?? null;
        } catch {
            // NotFoundException on frames without QR — expected and silent
            return null;
        }
    }
}
