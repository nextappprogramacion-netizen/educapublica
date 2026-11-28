import { toUrl } from '@/lib/utils';
import attendanceRoutes from '@/routes/attendance';
import type { AttendanceEventType, ScanApiResponse } from '@/types/attendance';
import type { ScannerApiOutcome } from '../types/scanner.types';

export class AttendanceApiService {
    /**
     * Generate a fresh UUID v4 idempotency key for a new movement attempt.
     */
    generateIdempotencyKey(): string {
        return crypto.randomUUID();
    }

    /**
     * Submit an ENTRY or EXIT movement to the central Attendance Engine.
     * Reuses the same idempotencyKey when retrying an unconfirmed network failure.
     */
    async submitMovement(params: {
        qrToken: string;
        mode: AttendanceEventType;
        gateId: number;
        idempotencyKey: string;
        source: 'CAMERA' | 'SCANNER';
    }): Promise<ScannerApiOutcome> {
        const endpoint =
            params.mode === 'ENTRY'
                ? toUrl(attendanceRoutes.entry())
                : toUrl(attendanceRoutes.exit());

        const csrfToken =
            (
                document.querySelector(
                    'meta[name="csrf-token"]',
                ) as HTMLMetaElement | null
            )?.content || '';

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    qr_token: params.qrToken,
                    gate_id: params.gateId,
                    idempotency_key: params.idempotencyKey,
                    source: params.source,
                }),
            });

            if (response.status === 401 || response.status === 403) {
                return {
                    isNetworkError: false,
                    httpStatus: response.status,
                    response: {
                        success: false,
                        status: 'REJECTED',
                        reject_reason: 'UNAUTHORIZED_OPERATOR',
                        message:
                            'No tiene autorización para registrar este movimiento. Verifique su sesión o permisos.',
                        is_duplicate: false,
                    },
                };
            }

            if (response.status === 429) {
                return {
                    isNetworkError: false,
                    httpStatus: response.status,
                    response: {
                        success: false,
                        status: 'REJECTED',
                        reject_reason: 'RATE_LIMITED',
                        message:
                            'Demasiadas lecturas en pocos segundos. Espere un momento e intente nuevamente.',
                        is_duplicate: false,
                    },
                };
            }

            const payload = (await response.json()) as ScanApiResponse;

            return {
                isNetworkError: false,
                httpStatus: response.status,
                response: payload,
            };
        } catch {
            return {
                isNetworkError: true,
                httpStatus: 0,
                response: {
                    success: false,
                    status: 'REJECTED',
                    reject_reason: 'NETWORK_ERROR',
                    message:
                        'Sin conexión con el servidor. No se confirmó el registro; puede reintentar con la misma clave de seguridad.',
                    is_duplicate: false,
                },
            };
        }
    }
}
