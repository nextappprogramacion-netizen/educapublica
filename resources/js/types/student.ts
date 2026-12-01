import type { StudentQrCode } from './student-qr';

export type StudentStatus = 'ACTIVE' | 'INACTIVE' | 'WITHDRAWN';

export type EnrollmentStatus = 'ACTIVE' | 'WITHDRAWN' | 'TRANSFERRED';

export interface EducationalLevel {
    id: number;
    name: string;
    code: string;
    description: string | null;
    is_active: boolean;
    classrooms_count?: number;
    classrooms?: Classroom[];
    created_at?: string;
    updated_at?: string;
}

export interface SchoolShiftSummary {
    id: number;
    name: string;
    code?: string;
    start_time?: string;
    end_time?: string;
}

export interface Classroom {
    id: number;
    educational_level_id: number;
    school_shift_id?: number | null;
    grade: string;
    section: string;
    capacity?: number | null;
    description: string | null;
    is_active: boolean;
    full_name?: string;
    educational_level?: EducationalLevel;
    shift?: SchoolShiftSummary | null;
    enrollments_count?: number;
    created_at?: string;
    updated_at?: string;
}

export interface SchoolYear {
    id: number;
    name: string;
    starts_at: string;
    ends_at: string;
    is_active: boolean;
    enrollments_count?: number;
    created_at?: string;
    updated_at?: string;
}

export interface StudentEnrollment {
    id: number;
    student_id: number;
    classroom_id: number;
    school_year_id: number;
    status: EnrollmentStatus;
    enrolled_at: string;
    withdrawn_at: string | null;
    classroom?: Classroom;
    school_year?: SchoolYear;
    created_at?: string;
}

export interface StudentStatusLog {
    id: number;
    student_id: number;
    previous_status: string;
    new_status: string;
    reason: string;
    changed_by?: {
        id: number;
        name: string;
        email: string;
    } | null;
    created_at: string;
}

export interface Student {
    id: number;
    code: string;
    document_type: string | null;
    document_number: string | null;
    first_name: string;
    last_name: string;
    birth_date: string | null;
    gender: string | null;
    photo_path: string | null;
    photo_url: string | null;
    address: string | null;
    phone: string | null;
    email: string | null;
    guardian_name?: string | null;
    guardian_relationship?: string | null;
    guardian_phone?: string | null;
    guardian_document_number?: string | null;
    guardian_email?: string | null;
    status: StudentStatus;
    full_name: string;
    current_enrollment?: StudentEnrollment | null;
    enrollments?: StudentEnrollment[];
    status_logs?: StudentStatusLog[];
    active_qr_code?: StudentQrCode | null;
    qr_codes?: StudentQrCode[];
    created_at?: string;
    updated_at?: string;
}

export interface StudentFormData {
    active_year: SchoolYear | null;
    school_years: SchoolYear[];
    shifts?: SchoolShiftSummary[];
    educational_levels: EducationalLevel[];
}

export interface StudentDirectoryStats {
    active_year_name: string;
    total_students: number;
    active_students: number;
    total_enrolled: number;
    total_capacity: number;
    occupancy_pct: number;
    free_vacancies: number;
    by_level: Record<string, number>;
    female_count: number;
    male_count: number;
    female_pct: number;
    male_pct: number;
    validated_count: number;
    observed_count: number;
    validated_pct: number;
    attendance_pct: number | null;
    attendance_events_count: number;
}

export interface StudentImportBatch {
    id: number;
    original_filename: string;
    total_rows: number;
    imported_rows: number;
    rejected_rows: number;
    status: string;
    errors_data?: Array<{
        row: number;
        errors: string[];
        row_data: Record<string, any>;
    }> | null;
    imported_by?: {
        id: number;
        name: string;
    } | null;
    started_at: string | null;
    completed_at: string | null;
    created_at: string;
}

export interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}
