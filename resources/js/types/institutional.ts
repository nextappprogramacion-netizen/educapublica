export type UnclosedDeparturePolicy =
    | 'AUTO_CLOSE_END_OF_SHIFT'
    | 'FLAG_OMITTED_FOR_INSPECTION'
    | 'AUTO_RESOLVE_NEXT_DAY_ENTRY';

export interface Institution {
    id: number;
    name: string;
    trade_name?: string | null;
    modular_code?: string | null;
    local_code?: string | null;
    ruc?: string | null;
    country: string;
    department?: string | null;
    province?: string | null;
    district?: string | null;
    address: string;
    reference?: string | null;
    phone?: string | null;
    email?: string | null;
    website?: string | null;
    entry_tolerance_minutes?: number;
    early_exit_tolerance_minutes?: number;
    unclosed_departure_policy?: UnclosedDeparturePolicy;
    logo_path?: string | null;
    logo_url?: string | null;
    is_active: boolean;
    created_at?: string | null;
}

export type SchoolYearStatus = 'DRAFT' | 'ACTIVE' | 'CLOSED' | 'ARCHIVED';

export interface SchoolYear {
    id: number;
    name: string;
    code?: string | null;
    starts_at: string;
    ends_at: string;
    enrollment_start_date?: string | null;
    enrollment_end_date?: string | null;
    status: SchoolYearStatus;
    is_current: boolean;
    is_active: boolean;
    enrollments_count?: number;
    calendar?: SchoolCalendar | null;
}

export interface EducationalLevel {
    id: number;
    name: string;
    code: string;
    description?: string | null;
    is_active: boolean;
    grades?: Grade[];
    classrooms?: Classroom[];
}

export interface Grade {
    id: number;
    educational_level_id: number;
    name: string;
    code: string;
    display_order: number;
    is_active: boolean;
    level?: EducationalLevel;
    classrooms?: Classroom[];
}

export interface SchoolShift {
    id: number;
    name: string;
    code: string;
    start_time: string;
    end_time: string;
    custom_tolerance_minutes?: number | null;
    custom_early_exit_tolerance_minutes?: number | null;
    formatted_time_range?: string;
    description?: string | null;
    is_active: boolean;
}

export interface ClassroomEnrolledStudent {
    id: number;
    enrollment_id: number;
    code: string;
    document_number?: string | null;
    first_name: string;
    last_name: string;
    photo_url?: string | null;
    age?: number | null;
    status: string;
    enrolled_at?: string | null;
}

export interface AvailableClassroomStudent {
    id: number;
    code: string;
    document_number?: string | null;
    first_name: string;
    last_name: string;
    photo_url?: string | null;
    age?: number | null;
    current_classroom_id?: number | null;
    current_classroom_label?: string | null;
}

export interface Classroom {
    id: number;
    educational_level_id: number;
    grade_id?: number | null;
    school_shift_id?: number | null;
    grade: string;
    section: string;
    code?: string | null;
    capacity?: number | null;
    active_enrollments_count?: number;
    description?: string | null;
    tutor?: string | null;
    co_tutor?: string | null;
    is_active: boolean;
    status?: 'ACTIVE' | 'ENROLLING' | 'CLOSED';
    full_name?: string;
    educational_level?: EducationalLevel;
    grade_model?: Grade;
    shift?: SchoolShift | null;
}

export interface SchoolCalendar {
    id: number;
    school_year_id: number;
    name: string;
    description?: string | null;
    status: string;
    school_year?: SchoolYear;
    events?: SchoolCalendarEvent[];
}

export type CalendarEventType =
    | 'SCHOOL_START'
    | 'SCHOOL_END'
    | 'HOLIDAY'
    | 'NON_WORKING_DAY'
    | 'VACATION'
    | 'SUSPENSION'
    | 'INSTITUTIONAL_EVENT'
    | 'OTHER';

export type HolidayScope = 'NATIONAL' | 'REGIONAL' | 'LOCAL' | 'INSTITUTIONAL';

export interface SchoolCalendarEvent {
    id: number;
    school_calendar_id: number;
    title: string;
    description?: string | null;
    event_type: CalendarEventType;
    scope: HolidayScope;
    start_date: string;
    end_date: string;
    is_all_day: boolean;
    start_time?: string | null;
    end_time?: string | null;
    affects_attendance: boolean;
    status: string;
    created_by?: number | null;
    calendar?: SchoolCalendar;
}
