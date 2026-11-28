<?php

namespace Database\Seeders;

use App\Modules\InstitutionalManagement\Enums\EducationalLevelType;
use App\Modules\InstitutionalManagement\Enums\SchoolCalendarEventType;
use App\Modules\InstitutionalManagement\Enums\SchoolHolidayScope;
use App\Modules\InstitutionalManagement\Enums\SchoolShiftType;
use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Grade;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolCalendar;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\InstitutionalManagement\Services\SchoolCalendarService;
use Illuminate\Database\Seeder;

class InstitutionalManagementSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Institution (update auto-created default placeholder if present)
        $institutionData = [
            'name' => 'I.E. Los Álamos del Saber',
            'trade_name' => 'Colegio Los Álamos',
            'modular_code' => '0482910',
            'local_code' => '120934',
            'ruc' => '20491823901',
            'country' => 'Perú',
            'department' => 'Lima',
            'province' => 'Lima',
            'district' => 'Miraflores',
            'address' => 'Av. Los Álamos 123, Miraflores',
            'reference' => 'Frente al Parque Central',
            'phone' => '(01) 445-8920',
            'email' => 'direccion@losalamos.edu.pe',
            'website' => 'https://losalamos.edu.pe',
            'is_active' => true,
        ];

        $existingInstitution = Institution::first();
        if ($existingInstitution) {
            $existingInstitution->update($institutionData);
            $institution = $existingInstitution;
        } else {
            $institution = Institution::firstOrCreate(
                ['name' => mb_strtoupper($institutionData['name'], 'UTF-8')],
                $institutionData
            );
        }

        // 2. School Shifts (Turnos)
        $shiftsData = [
            [
                'name' => 'Mañana',
                'code' => SchoolShiftType::MORNING->value,
                'start_time' => '07:30:00',
                'end_time' => '13:30:00',
                'description' => 'Turno matutino habitual para Inicial, Primaria y Secundaria',
                'is_active' => true,
            ],
            [
                'name' => 'Tarde',
                'code' => SchoolShiftType::AFTERNOON->value,
                'start_time' => '13:30:00',
                'end_time' => '18:30:00',
                'description' => 'Turno vespertino para talleres y actividades extracurriculares',
                'is_active' => true,
            ],
            [
                'name' => 'Noche',
                'code' => SchoolShiftType::NIGHT->value,
                'start_time' => '18:30:00',
                'end_time' => '22:00:00',
                'description' => 'Turno nocturno',
                'is_active' => true,
            ],
        ];

        $shifts = [];
        foreach ($shiftsData as $sd) {
            $shifts[$sd['code']] = SchoolShift::firstOrCreate(['code' => $sd['code']], $sd);
        }

        // 3. Educational Levels (Inicial, Primaria, Secundaria)
        $inicial = EducationalLevel::firstOrCreate(
            ['code' => EducationalLevelType::INITIAL->value],
            ['name' => 'Inicial', 'description' => 'Educación Inicial', 'is_active' => true]
        );
        $primaria = EducationalLevel::firstOrCreate(
            ['code' => EducationalLevelType::PRIMARY->value],
            ['name' => 'Primaria', 'description' => 'Educación Primaria', 'is_active' => true]
        );
        $secundaria = EducationalLevel::firstOrCreate(
            ['code' => EducationalLevelType::SECONDARY->value],
            ['name' => 'Secundaria', 'description' => 'Educación Secundaria', 'is_active' => true]
        );

        // 4. Grades
        $gradesList = [
            // Inicial
            ['level_id' => $inicial->id, 'name' => '3 años', 'code' => '3A-INI', 'order' => 1],
            ['level_id' => $inicial->id, 'name' => '4 años', 'code' => '4A-INI', 'order' => 2],
            ['level_id' => $inicial->id, 'name' => '5 años', 'code' => '5A-INI', 'order' => 3],
            // Primaria
            ['level_id' => $primaria->id, 'name' => '1.º grado', 'code' => '1P', 'order' => 10],
            ['level_id' => $primaria->id, 'name' => '2.º grado', 'code' => '2P', 'order' => 20],
            ['level_id' => $primaria->id, 'name' => '3.º grado', 'code' => '3P', 'order' => 30],
            ['level_id' => $primaria->id, 'name' => '4.º grado', 'code' => '4P', 'order' => 40],
            ['level_id' => $primaria->id, 'name' => '5.º grado', 'code' => '5P', 'order' => 50],
            ['level_id' => $primaria->id, 'name' => '6.º grado', 'code' => '6P', 'order' => 60],
            // Secundaria
            ['level_id' => $secundaria->id, 'name' => '1.º grado', 'code' => '1S', 'order' => 100],
            ['level_id' => $secundaria->id, 'name' => '2.º grado', 'code' => '2S', 'order' => 110],
            ['level_id' => $secundaria->id, 'name' => '3.º grado', 'code' => '3S', 'order' => 120],
            ['level_id' => $secundaria->id, 'name' => '4.º grado', 'code' => '4S', 'order' => 130],
            ['level_id' => $secundaria->id, 'name' => '5.º grado', 'code' => '5S', 'order' => 140],
        ];

        $gradesMap = [];
        foreach ($gradesList as $g) {
            $gradeModel = Grade::firstOrCreate(
                [
                    'educational_level_id' => $g['level_id'],
                    'code' => $g['code'],
                ],
                [
                    'name' => $g['name'],
                    'display_order' => $g['order'],
                    'is_active' => true,
                ]
            );
            $normalizedName = mb_strtoupper(trim($g['name']), 'UTF-8');
            $gradesMap["{$g['level_id']}_{$normalizedName}"] = $gradeModel;
        }

        // Link existing classrooms to grade_id & shift (case-insensitive match)
        $morningShiftId = $shifts[SchoolShiftType::MORNING->value]?->id;
        $afternoonShiftId = $shifts[SchoolShiftType::AFTERNOON->value]?->id;

        foreach (Classroom::all() as $classroom) {
            $normalizedGrade = mb_strtoupper(trim((string) $classroom->grade), 'UTF-8');
            $key = "{$classroom->educational_level_id}_{$normalizedGrade}";
            $matchingGrade = $gradesMap[$key] ?? null;

            $update = [];
            if ($matchingGrade && ! $classroom->grade_id) {
                $update['grade_id'] = $matchingGrade->id;
            }
            if (! $classroom->school_shift_id && $morningShiftId) {
                $update['school_shift_id'] = $morningShiftId;
            }
            if (! $classroom->capacity) {
                $update['capacity'] = 30;
            }
            if (! empty($update)) {
                $classroom->update($update);
            }
        }

        // Seed rich sections per grade across Inicial, Primaria, and Secundaria
        $sectionsByLevel = [
            $inicial->id => [
                ['section' => 'A', 'shift_id' => $morningShiftId, 'capacity' => 22],
                ['section' => 'B', 'shift_id' => $morningShiftId, 'capacity' => 22],
            ],
            $primaria->id => [
                ['section' => 'A', 'shift_id' => $morningShiftId, 'capacity' => 30],
                ['section' => 'B', 'shift_id' => $morningShiftId, 'capacity' => 30],
                ['section' => 'C', 'shift_id' => $afternoonShiftId ?? $morningShiftId, 'capacity' => 28],
            ],
            $secundaria->id => [
                ['section' => 'A', 'shift_id' => $morningShiftId, 'capacity' => 32],
                ['section' => 'B', 'shift_id' => $morningShiftId, 'capacity' => 32],
                ['section' => 'C', 'shift_id' => $afternoonShiftId ?? $morningShiftId, 'capacity' => 30],
            ],
        ];

        foreach ($gradesMap as $gradeModel) {
            $levelSections = $sectionsByLevel[$gradeModel->educational_level_id] ?? [];
            $normalizedGrade = mb_strtoupper(trim($gradeModel->name), 'UTF-8');

            foreach ($levelSections as $sec) {
                Classroom::firstOrCreate(
                    [
                        'educational_level_id' => $gradeModel->educational_level_id,
                        'grade' => $normalizedGrade,
                        'section' => $sec['section'],
                    ],
                    [
                        'grade_id' => $gradeModel->id,
                        'school_shift_id' => $sec['shift_id'],
                        'capacity' => $sec['capacity'],
                        'description' => "Aula {$gradeModel->name} - Sección {$sec['section']}",
                        'is_active' => true,
                    ]
                );
            }
        }

        // 5. School Years (2024 ARCHIVED, 2025 CLOSED, 2026 ACTIVE current, 2027 DRAFT)
        $year2024 = SchoolYear::firstOrCreate(
            ['name' => '2024'],
            [
                'code' => '2024',
                'starts_at' => '2024-03-04',
                'ends_at' => '2024-12-20',
                'enrollment_start_date' => '2024-01-15',
                'enrollment_end_date' => '2024-02-29',
                'is_active' => false,
                'is_current' => false,
                'status' => SchoolYearStatus::ARCHIVED->value,
            ]
        );

        $calendar2024 = SchoolCalendar::firstOrCreate(
            ['school_year_id' => $year2024->id, 'status' => 'ACTIVE'],
            [
                'name' => 'Calendario Académico 2024',
                'description' => 'Calendario histórico archivado del año 2024',
                'status' => 'ACTIVE',
            ]
        );

        $year2025 = SchoolYear::firstOrCreate(
            ['name' => '2025'],
            [
                'code' => '2025',
                'starts_at' => '2025-03-03',
                'ends_at' => '2025-12-19',
                'enrollment_start_date' => '2025-01-15',
                'enrollment_end_date' => '2025-02-28',
                'is_active' => false,
                'is_current' => false,
                'status' => SchoolYearStatus::CLOSED->value,
            ]
        );

        $calendar2025 = SchoolCalendar::firstOrCreate(
            ['school_year_id' => $year2025->id, 'status' => 'ACTIVE'],
            [
                'name' => 'Calendario Académico 2025',
                'description' => 'Calendario lectivo cerrado del año 2025',
                'status' => 'ACTIVE',
            ]
        );

        $schoolYear = SchoolYear::firstOrCreate(
            ['name' => '2026'],
            [
                'starts_at' => '2026-03-01',
                'ends_at' => '2026-12-20',
                'is_active' => true,
                'is_current' => true,
                'status' => SchoolYearStatus::ACTIVE->value,
            ]
        );

        $schoolYear->update([
            'is_current' => true,
            'is_active' => true,
            'status' => SchoolYearStatus::ACTIVE,
            'code' => '2026',
            'enrollment_start_date' => '2026-01-15',
            'enrollment_end_date' => '2026-02-28',
        ]);

        $year2027 = SchoolYear::firstOrCreate(
            ['name' => '2027'],
            [
                'code' => '2027',
                'starts_at' => '2027-03-01',
                'ends_at' => '2027-12-17',
                'enrollment_start_date' => '2027-01-15',
                'enrollment_end_date' => '2027-02-26',
                'is_active' => false,
                'is_current' => false,
                'status' => SchoolYearStatus::DRAFT->value,
            ]
        );

        $calendar2027 = SchoolCalendar::firstOrCreate(
            ['school_year_id' => $year2027->id, 'status' => 'ACTIVE'],
            [
                'name' => 'Calendario Académico 2027',
                'description' => 'Calendario lectivo planificado para el año 2027',
                'status' => 'ACTIVE',
            ]
        );

        // 6. Calendar for 2026
        $calendar = SchoolCalendar::firstOrCreate(
            ['school_year_id' => $schoolYear->id, 'status' => 'ACTIVE'],
            [
                'name' => 'Calendario Académico 2026',
                'description' => 'Calendario lectivo oficial con feriados nacionales y periodos de vacaciones',
                'status' => 'ACTIVE',
            ]
        );

        // Additional optional shift (Jornada Completa)
        SchoolShift::firstOrCreate(
            ['code' => 'INTEGRAL'],
            [
                'name' => 'Jornada Completa',
                'start_time' => '07:45:00',
                'end_time' => '15:30:00',
                'custom_tolerance_minutes' => 15,
                'custom_early_exit_tolerance_minutes' => 10,
                'description' => 'Turno extendido para talleres y reforzamiento escolar',
                'is_active' => true,
            ]
        );

        // Pre-populate Peru's official national holidays across all school year calendars
        $calendarService = app(SchoolCalendarService::class);
        foreach ([$calendar2024, $calendar2025, $calendar, $calendar2027] as $cal) {
            $calendarService->seedPeruNationalHolidaysForCalendar($cal);
        }

        // 7. School Milestones, Vacations & Institutional Events for 2025, 2026 & 2027
        $calendarEventsByCalendar = [
            $calendar2025->id => [
                [
                    'title' => 'Inicio del Año Escolar 2025',
                    'description' => 'Apertura oficial del año lectivo 2025',
                    'event_type' => SchoolCalendarEventType::SCHOOL_START->value,
                    'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
                    'start_date' => '2025-03-03',
                    'end_date' => '2025-03-03',
                    'affects_attendance' => false,
                ],
                [
                    'title' => 'Vacaciones de Medio Año 2025',
                    'description' => 'Receso escolar de medio año 2025',
                    'event_type' => SchoolCalendarEventType::VACATION->value,
                    'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
                    'start_date' => '2025-07-21',
                    'end_date' => '2025-08-01',
                    'affects_attendance' => true,
                ],
                [
                    'title' => 'Clausura del Año Escolar 2025',
                    'description' => 'Cierre oficial del año lectivo 2025',
                    'event_type' => SchoolCalendarEventType::SCHOOL_END->value,
                    'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
                    'start_date' => '2025-12-19',
                    'end_date' => '2025-12-19',
                    'affects_attendance' => false,
                ],
            ],
            $calendar->id => [
                [
                    'title' => 'Inicio del Año Escolar 2026',
                    'description' => 'Apertura oficial del año académico e inicio de clases',
                    'event_type' => SchoolCalendarEventType::SCHOOL_START->value,
                    'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
                    'start_date' => '2026-03-01',
                    'end_date' => '2026-03-01',
                    'affects_attendance' => false,
                ],
                [
                    'title' => 'Receso Escolar de Mayo 2026',
                    'description' => 'Semana de gestión y descanso estudiantil del primer bimestre',
                    'event_type' => SchoolCalendarEventType::VACATION->value,
                    'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
                    'start_date' => '2026-05-18',
                    'end_date' => '2026-05-22',
                    'affects_attendance' => true,
                ],
                [
                    'title' => 'Vacaciones de Medio Año',
                    'description' => 'Periodo de descanso intermedio para los estudiantes',
                    'event_type' => SchoolCalendarEventType::VACATION->value,
                    'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
                    'start_date' => '2026-07-30',
                    'end_date' => '2026-08-09',
                    'affects_attendance' => true,
                ],
                [
                    'title' => 'Aniversario Institucional',
                    'description' => 'Celebración institucional sin dictado regular de clases',
                    'event_type' => SchoolCalendarEventType::NON_WORKING_DAY->value,
                    'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
                    'start_date' => '2026-09-18',
                    'end_date' => '2026-09-18',
                    'affects_attendance' => true,
                ],
                [
                    'title' => 'Receso Escolar de Octubre 2026',
                    'description' => 'Semana de gestión pedagógica del tercer bimestre',
                    'event_type' => SchoolCalendarEventType::VACATION->value,
                    'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
                    'start_date' => '2026-10-12',
                    'end_date' => '2026-10-16',
                    'affects_attendance' => true,
                ],
                [
                    'title' => 'Jornada de Capacitación Docente',
                    'description' => 'Suspensión de clases por actualización pedagógica',
                    'event_type' => SchoolCalendarEventType::SUSPENSION->value,
                    'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
                    'start_date' => '2026-11-13',
                    'end_date' => '2026-11-13',
                    'affects_attendance' => true,
                ],
                [
                    'title' => 'Clausura del Año Escolar 2026',
                    'description' => 'Cierre del periodo lectivo y entrega de libretas',
                    'event_type' => SchoolCalendarEventType::SCHOOL_END->value,
                    'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
                    'start_date' => '2026-12-20',
                    'end_date' => '2026-12-20',
                    'affects_attendance' => false,
                ],
            ],
            $calendar2027->id => [
                [
                    'title' => 'Inicio del Año Escolar 2027',
                    'description' => 'Inicio planificado del año lectivo 2027',
                    'event_type' => SchoolCalendarEventType::SCHOOL_START->value,
                    'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
                    'start_date' => '2027-03-01',
                    'end_date' => '2027-03-01',
                    'affects_attendance' => false,
                ],
                [
                    'title' => 'Vacaciones de Medio Año 2027',
                    'description' => 'Receso escolar planificado de medio año 2027',
                    'event_type' => SchoolCalendarEventType::VACATION->value,
                    'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
                    'start_date' => '2027-07-19',
                    'end_date' => '2027-07-30',
                    'affects_attendance' => true,
                ],
                [
                    'title' => 'Clausura del Año Escolar 2027',
                    'description' => 'Cierre planificado del año lectivo 2027',
                    'event_type' => SchoolCalendarEventType::SCHOOL_END->value,
                    'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
                    'start_date' => '2027-12-17',
                    'end_date' => '2027-12-17',
                    'affects_attendance' => false,
                ],
            ],
        ];

        foreach ($calendarEventsByCalendar as $calendarId => $events) {
            foreach ($events as $ev) {
                $titleUpper = mb_strtoupper(trim($ev['title']), 'UTF-8');

                SchoolCalendarEvent::firstOrCreate(
                    [
                        'school_calendar_id' => $calendarId,
                        'title' => $titleUpper,
                        'start_date' => $ev['start_date'],
                    ],
                    array_merge($ev, [
                        'title' => $titleUpper,
                        'school_calendar_id' => $calendarId,
                        'is_all_day' => true,
                        'status' => 'ACTIVE',
                    ])
                );
            }
        }
    }
}
