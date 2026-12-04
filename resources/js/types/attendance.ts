export type AttendanceEventType = 'ENTRY' | 'EXIT';

export type AttendanceScheduleStatus =
    | 'ON_TIME'
    | 'TARDY'
    | 'EARLY_DEPARTURE'
    | 'EXTRAORDINARY';

export interface AttendanceGate {
    id: number;
    name: string;
    code: string;
    location: string | null;
    is_active: boolean;
}

export interface AttendanceMetrics {
    total_inside: number;
    entries_today: number;
    exits_today: number;
    total_scans_today: number;
}

export interface AttendanceEventItem {
    id: number;
    event_type: AttendanceEventType;
    event_label: string;
    schedule_status?: AttendanceScheduleStatus;
    schedule_status_label?: string;
    minutes_late?: number;
    occurred_at: string;
    occurred_at_lima: string;
    is_voided: boolean;
    source?: string;
    notes?: string | null;
    gate_name?: string;
    student_code?: string;
    student_name?: string;
    student_photo?: string | null;
    classroom_name?: string;
    gate?: {
        id: number;
        name: string;
        code: string;
    };
    operator?: {
        id: number;
        name: string;
    };
    student?: {
        id: number;
        code: string;
        full_name: string;
        photo_url: string | null;
        classroom?: string;
    };
    adjustment?: {
        id: number;
        type: string;
        reason: string;
        created_at_lima: string;
        creator_name?: string;
    } | null;
}

export interface ScanResultData {
    event_id?: number;
    event_type?: AttendanceEventType;
    event_label?: string;
    schedule_status?: AttendanceScheduleStatus;
    schedule_status_label?: string;
    minutes_late?: number;
    occurred_at?: string;
    occurred_at_lima?: string;
    gate_id?: number;
    gate_name?: string;
    student_id?: number;
    student_code?: string;
    first_name?: string;
    last_name?: string;
    full_name?: string;
    photo_url?: string | null;
    classroom_name?: string;
    educational_level?: string;
    current_status?: 'INSIDE' | 'OUTSIDE' | (string & {});
    is_duplicate?: boolean;
}

export interface ScanApiResponse {
    success: boolean;
    status: 'SUCCESS' | 'REJECTED' | 'DUPLICATE';
    reject_reason?: string | null;
    message: string;
    is_duplicate: boolean;
    current_status?: string | null;
    data?: ScanResultData | null;
    metrics?: AttendanceMetrics;
}
