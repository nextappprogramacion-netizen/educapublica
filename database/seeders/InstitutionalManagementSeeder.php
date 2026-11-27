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
        if ($existingInstitution && $existingInstitution->ruc === null && $existingInstitution->name === 'Institución Educativa') {
            $existingInstitution->update($institutionData);
            $institution = $existingInstitution;
        } else {
            $institution = Institution::firstOrCreate(
                ['name' => $institutionData['name']],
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

        // 5. School Years (2025 CLOSED, 2026 ACTIVE current, 2027 DRAFT)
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

        SchoolCalendar::firstOrCreate(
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

        SchoolCalendar::firstOrCreate(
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

        // 7. Official Peru Holidays & School Milestones for 2026
        $events = [
            // Milestones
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
                'title' => 'Clausura del Año Escolar 2026',
                'description' => 'Cierre del periodo lectivo y entrega de libretas',
                'event_type' => SchoolCalendarEventType::SCHOOL_END->value,
                'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
                'start_date' => '2026-12-20',
                'end_date' => '2026-12-20',
                'affects_attendance' => false,
            ],
            // National Holidays
            [
                'title' => 'Semana Santa (Jueves y Viernes Santo)',
                'description' => 'Feriado nacional por Semana Santa',
                'event_type' => SchoolCalendarEventType::HOLIDAY->value,
                'scope' => SchoolHolidayScope::NATIONAL->value,
                'start_date' => '2026-04-02',
                'end_date' => '2026-04-03',
                'affects_attendance' => true,
            ],
            [
                'title' => 'Día del Trabajo',
                'description' => 'Feriado nacional del 1 de Mayo',
                'event_type' => SchoolCalendarEventType::HOLIDAY->value,
                'scope' => SchoolHolidayScope::NATIONAL->value,
                'start_date' => '2026-05-01',
                'end_date' => '2026-05-01',
                'affects_attendance' => true,
            ],
            [
                'title' => 'San Pedro y San Pablo',
                'description' => 'Feriado nacional',
                'event_type' => SchoolCalendarEventType::HOLIDAY->value,
                'scope' => SchoolHolidayScope::NATIONAL->value,
                'start_date' => '2026-06-29',
                'end_date' => '2026-06-29',
                'affects_attendance' => true,
            ],
            [
                'title' => 'Fiestas Patrias',
                'description' => 'Conmemoración de la Independencia del Perú',
                'event_type' => SchoolCalendarEventType::HOLIDAY->value,
                'scope' => SchoolHolidayScope::NATIONAL->value,
                'start_date' => '2026-07-28',
                'end_date' => '2026-07-29',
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
                'title' => 'Santa Rosa de Lima',
                'description' => 'Feriado nacional',
                'event_type' => SchoolCalendarEventType::HOLIDAY->value,
                'scope' => SchoolHolidayScope::NATIONAL->value,
                'start_date' => '2026-08-30',
                'end_date' => '2026-08-30',
                'affects_attendance' => true,
            ],
            [
                'title' => 'Combate de Angamos',
                'description' => 'Feriado nacional cívico',
                'event_type' => SchoolCalendarEventType::HOLIDAY->value,
                'scope' => SchoolHolidayScope::NATIONAL->value,
                'start_date' => '2026-10-08',
                'end_date' => '2026-10-08',
                'affects_attendance' => true,
            ],
            [
                'title' => 'Día de Todos los Santos',
                'description' => 'Feriado nacional',
                'event_type' => SchoolCalendarEventType::HOLIDAY->value,
                'scope' => SchoolHolidayScope::NATIONAL->value,
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-01',
                'affects_attendance' => true,
            ],
            [
                'title' => 'Inmaculada Concepción',
                'description' => 'Feriado nacional religioso',
                'event_type' => SchoolCalendarEventType::HOLIDAY->value,
                'scope' => SchoolHolidayScope::NATIONAL->value,
                'start_date' => '2026-12-08',
                'end_date' => '2026-12-08',
                'affects_attendance' => true,
            ],
            [
                'title' => 'Batalla de Ayacucho',
                'description' => 'Feriado nacional histórico',
                'event_type' => SchoolCalendarEventType::HOLIDAY->value,
                'scope' => SchoolHolidayScope::NATIONAL->value,
                'start_date' => '2026-12-09',
                'end_date' => '2026-12-09',
                'affects_attendance' => true,
            ],
        ];

        foreach ($events as $ev) {
            SchoolCalendarEvent::firstOrCreate(
                [
                    'school_calendar_id' => $calendar->id,
                    'title' => $ev['title'],
                    'start_date' => $ev['start_date'],
                ],
                array_merge($ev, [
                    'school_calendar_id' => $calendar->id,
                    'is_all_day' => true,
                    'status' => 'ACTIVE',
                ])
            );
        }
    }
}
