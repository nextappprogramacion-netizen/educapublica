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
    coordinator_teacher_id?: number | null;
    coordinator_name?: string | null;
    coordinator_email?: string | null;
    coordinator_teacher?: Pick<
        Teacher,
        | 'id'
        | 'code'
        | 'title'
        | 'first_name'
        | 'last_name'
        | 'full_name'
        | 'specialty'
        | 'email'
        | 'educational_level_id'
        | 'status'
    > | null;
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
    gender?: string | null;
    age?: number | null;
    status: string;
    enrolled_at?: string | null;
    enrollment_condition?: string | null;
    guardian_name?: string | null;
    guardian_relationship?: string | null;
    guardian_phone?: string | null;
    payment_status?: string | null;
}

export interface AvailableClassroomStudent {
    id: number;
    code: string;
    document_number?: string | null;
    first_name: string;
    last_name: string;
    photo_url?: string | null;
    gender?: string | null;
    age?: number | null;
    enrollment_condition?: string | null;
    guardian_name?: string | null;
    guardian_relationship?: string | null;
    guardian_phone?: string | null;
    payment_status?: string | null;
    current_classroom_id?: number | null;
    current_classroom_label?: string | null;
}

export type ClassroomScheduleColor =
    | 'plum'
    | 'amber'
    | 'emerald'
    | 'sky'
    | 'rose'
    | 'slate';

export interface ClassroomScheduleCell {
    area: string;
    teacher: string;
    color: ClassroomScheduleColor;
}

export type ClassroomScheduleSlot =
    | {
          kind: 'break';
          start_time: string;
          end_time: string;
          title: string;
      }
    | {
          kind: 'class';
          start_time: string;
          end_time: string;
          cells: ClassroomScheduleCell[];
      };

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
    schedule?: ClassroomScheduleSlot[] | null;
    is_active: boolean;
    status?: 'ACTIVE' | 'ENROLLING' | 'CLOSED';
    full_name?: string;
    educational_level?: EducationalLevel;
    grade_model?: Grade;
    shift?: SchoolShift | null;
}

export type TeacherStatus = 'ACTIVE' | 'ON_LEAVE' | 'INACTIVE';
export type TeacherContractType = 'NOMBRADO' | 'CONTRATADO' | 'DESTACADO';
export type TeacherSiagieStatus = 'VALIDATED' | 'SYNCING' | 'PENDING';
export type TeacherWorkflowStage =
    | 'DRAFT'
    | 'UGEL_VALIDATION'
    | 'ACTIVE'
    | 'INACTIVE';

export interface TeacherTeachingAssignment {
    classroom_id?: number | null;
    section_label: string;
    area: string;
    hours: number;
    shift: string;
    room: string;
}

export interface TeacherProfileData {
    birth_date?: string;
    gender?: string;
    address?: string;
    district_province?: string;
    marital_status?: string;
    academic_degree?: string;
    university?: string;
    graduation_year?: string;
    sunedu_registration?: string;
    docs_dni?: boolean;
    docs_degree?: boolean;
    docs_police?: boolean;
    docs_medical?: boolean;
    modular_code?: string;
    drelm_registry?: string;
    ugel_rd?: string;
    siagie_auto_sync?: boolean;
}

export interface Teacher {
    id: number;
    code: string;
    plaza_code?: string | null;
    document_type: 'DNI' | 'CE' | 'PASAPORTE';
    document_number?: string | null;
    title?: string | null;
    first_name: string;
    last_name: string;
    full_name?: string;
    specialty?: string | null;
    sub_specialty?: string | null;
    tutor_classroom?: string | null;
    tutor_classroom_id?: number | null;
    assigned_sections?: string[] | null;
    teaching_assignments?: TeacherTeachingAssignment[] | null;
    weekly_hours: number;
    max_weekly_hours: number;
    non_teaching_hours?: number;
    educational_level_id?: number | null;
    school_shift_id?: number | null;
    contract_type: TeacherContractType;
    cppe_number?: string | null;
    cppe_enabled?: boolean;
    phone?: string | null;
    email?: string | null;
    photo_url?: string | null;
    hire_date?: string | null;
    status: TeacherStatus;
    workflow_stage?: TeacherWorkflowStage;
    siagie_status: TeacherSiagieStatus;
    notes?: string | null;
    profile_data?: TeacherProfileData | null;
    educational_level?: Pick<EducationalLevel, 'id' | 'name' | 'code'> | null;
    shift?: Pick<
        SchoolShift,
        'id' | 'name' | 'code' | 'start_time' | 'end_time'
    > | null;
    tutor_classroom_model?: Pick<
        Classroom,
        | 'id'
        | 'educational_level_id'
        | 'grade'
        | 'section'
        | 'code'
        | 'full_name'
    > | null;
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

export interface TeacherImportBatch {
    id: number;
    original_filename: string;
    total_rows: number;
    imported_rows: number;
    rejected_rows: number;
    status: string;
    imported_by?: { id: number; name: string } | null;
    created_at: string;
}
