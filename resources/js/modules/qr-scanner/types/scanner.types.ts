import type { AttendanceEventType, ScanApiResponse } from '@/types/attendance';

export type ScannerStatus =
    | 'idle'
    | 'initializing'
    | 'scanning'
    | 'processing'
    | 'success'
    | 'error'
    | 'camera_error';

export type CameraErrorCode =
    | 'INSECURE_CONTEXT'
    | 'UNSUPPORTED_BROWSER'
    | 'PERMISSION_DENIED'
    | 'NO_CAMERA_FOUND'
    | 'CAMERA_IN_USE'
    | 'UNKNOWN_CAMERA_ERROR';

export interface CameraError {
    code: CameraErrorCode;
    message: string;
}

export interface CameraDevice {
    deviceId: string;
    label: string;
    isRear: boolean;
}

export interface InstitutionInfo {
    name: string;
    short_name: string;
    logo_url?: string | null;
}

export interface PendingRetryOperation {
    idempotencyKey: string;
    mode: AttendanceEventType;
    gateId: number;
    token: string; // Kept strictly in RAM, never persisted to storage or logs
    source: 'CAMERA' | 'SCANNER';
}

export interface ScannerApiOutcome {
    response: ScanApiResponse;
    isNetworkError: boolean;
    httpStatus: number;
}
