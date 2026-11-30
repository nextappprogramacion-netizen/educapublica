import type { Student } from './student';

export type QrCodeStatus = 'ACTIVE' | 'REVOKED' | 'EXPIRED';

export interface StudentQrCode {
    id: number;
    student_id: number;
    token_hash: string;
    status: QrCodeStatus;
    issued_at: string;
    revoked_at?: string | null;
    expires_at?: string | null;
    revocation_reason?: string | null;
    revoked_by?: number | null;
    created_by?: number | null;
    student?: Student;
    creator?: { id: number; name: string };
    revoker?: { id: number; name: string };
}

export interface StudentCardData {
    institution_name: string;
    institution_short_name: string;
    school_year: string;
    student: {
        id: number;
        code: string;
        first_name: string;
        last_name: string;
        full_name: string;
        photo_url?: string | null;
        status: string;
        has_active_qr: boolean;
    };
    academic_level: string;
    classroom_name: string;
    grade?: string;
    section?: string;
    shift_name?: string | null;
    qr_base64?: string | null;
    photo_base64?: string | null;
    qr_code_id?: number | null;
    issued_at?: string | null;
}

export interface QrIssuanceBatch {
    id: number;
    name: string;
    total_students: number;
    successful_count: number;
    failed_count: number;
    status:
        | 'PENDING'
        | 'PROCESSING'
        | 'COMPLETED'
        | 'COMPLETED_WITH_ERRORS'
        | 'FAILED';
    created_by?: number | null;
    creator?: { id: number; name: string };
    started_at?: string | null;
    completed_at?: string | null;
    created_at: string;
}

export interface QrMetrics {
    total_students: number;
    with_active_qr: number;
    without_qr: number;
    revoked_count: number;
}
