export type DailyAttendanceStatusCode =
    | 'PRESENT'
    | 'INSIDE'
    | 'LEFT'
    | 'TARDY'
    | 'ABSENT'
    | 'JUSTIFIED'
    | 'PENDING_REVIEW'
    | 'NON_SCHOOL_DAY';

export interface SelectOption {
    value: string;
    label: string;
}

export interface SchoolYearItem {
    id: number;
    name: string;
    starts_at?: string;
    ends_at?: string;
    is_active?: boolean;
    is_current?: boolean;
}

export interface LevelItem {
    id: number;
    name: string;
    code: string;
}

export interface ClassroomItem {
    id: number;
    educational_level_id: number;
    school_shift_id: number | null;
    grade: string;
    section: string;
    capacity?: number;
    full_name?: string;
    educational_level?: LevelItem;
    shift?: {
        id: number;
        name: string;
        start_time: string;
        end_time: string;
    };
}

export interface ShiftItem {
    id: number;
    name: string;
    code: string;
    start_time: string;
    end_time: string;
}

export interface FilterCatalogs {
    schoolYears: SchoolYearItem[];
    selectedYear: SchoolYearItem | null;
    levels: LevelItem[];
    classrooms: ClassroomItem[];
    shifts: ShiftItem[];
}

export interface DailyAttendanceRow {
    student_id: number;
    student_code: string;
    full_name: string;
    last_name: string;
    first_name: string;
    photo_url: string | null;
    level_id: number | null;
    level_name: string;
    classroom_id: number | null;
    classroom_name: string;
    grade: string;
    section: string;
    shift_id: number | null;
    shift_name: string;
    entry_time: string | null;
    exit_time: string | null;
    minutes_late: number;
    is_tardy: boolean;
    has_entry: boolean;
    has_exit: boolean;
    presence_state: 'INSIDE' | 'LEFT' | 'OUTSIDE';
    attendance_status: DailyAttendanceStatusCode;
    attendance_status_label: string;
    incidents_count: number;
    incident_types: string[];
    observations: string;
}

export interface DailySummaryStats {
    total_enrolled: number;
    with_entry: number;
    with_exit: number;
    currently_inside: number;
    without_entry: number;
    tardy_count: number;
    absent_count: number;
    justified_count: number;
    with_incidents: number;
    pending_review: number;
}

export interface TimelineEventItem {
    id: number;
    event_type: 'ENTRY' | 'EXIT';
    event_label: string;
    schedule_status: string;
    schedule_status_label: string;
    minutes_late: number;
    time_lima: string;
    occurred_at_lima?: string;
    source: string;
    is_admin_correction: boolean;
    is_unclosed: boolean;
    is_voided: boolean;
    notes: string | null;
    gate_name: string;
    operator_name: string;
    adjustments: Array<{
        id: number;
        type: string;
        reason: string;
        creator_name: string;
        created_at_lima: string;
    }>;
}

export interface CalendarDayItem {
    date: string;
    day_number: number;
    day_of_week: number;
    status:
        | 'PRESENT'
        | 'TARDY'
        | 'ABSENT'
        | 'JUSTIFIED'
        | 'PENDING_REVIEW'
        | 'NO_DATA'
        | 'NON_SCHOOL_DAY';
    label: string;
    entry_time: string | null;
    exit_time: string | null;
    classroom_name: string | null;
}
