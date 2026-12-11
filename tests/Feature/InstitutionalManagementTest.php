<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Enums\EducationalLevelType;
use App\Modules\InstitutionalManagement\Enums\SchoolCalendarEventType;
use App\Modules\InstitutionalManagement\Enums\SchoolHolidayScope;
use App\Modules\InstitutionalManagement\Enums\SchoolShiftType;
use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Grade;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\InstitutionalAudit;
use App\Modules\InstitutionalManagement\Models\SchoolCalendar;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\InstitutionalManagement\Models\Teacher;
use App\Modules\InstitutionalManagement\Services\SchoolCalendarService;
use App\Modules\QrIdentification\Services\StudentCardService;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    Storage::fake('public');

    $this->admin = User::factory()->create([
        'role' => 'admin',
        'permissions' => ['*'],
    ]);

    $this->director = User::factory()->create([
        'role' => 'director',
        'permissions' => [
            'institution.view',
            'institution.update',
            'school_year.create',
            'school_year.update',
            'school_year.activate',
            'educational_structure.manage',
            'school_calendar.manage',
        ],
    ]);

    $this->unauthorizedUser = User::factory()->create([
        'role' => 'guest',
        'permissions' => [],
    ]);

    $this->institution = Institution::firstOrCreate(
        ['name' => 'Colegio Nacional San Martín'],
        [
            'country' => 'Perú',
            'address' => 'Av. Arequipa 1234',
            'is_active' => true,
        ]
    );

    $this->level = EducationalLevel::firstOrCreate(
        ['code' => EducationalLevelType::PRIMARY->value],
        ['name' => 'Primaria', 'is_active' => true]
    );

    $this->shift = SchoolShift::firstOrCreate(
        ['code' => SchoolShiftType::MORNING->value],
        [
            'name' => 'Mañana',
            'start_time' => '07:30:00',
            'end_time' => '13:30:00',
            'is_active' => true,
        ]
    );
});

/* =========================================================================
   1. GESTIÓN DE DATOS INSTITUCIONALES Y LOGO
   ========================================================================= */

test('authorized user can view institutional structure and settings', function () {
    grantMembership($this->director, $this->institution);
    grantMembership($this->admin, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)
        ->get('/institutional')
        ->assertRedirect('/institutional/structure/classrooms');

    $this->actingAs($this->director)
        ->get('/institutional/structure')
        ->assertRedirect('/institutional/structure/classrooms');

    $this->actingAs($this->director)
        ->get('/institutional/dashboard')
        ->assertNotFound();

    $structurePages = [
        ['route' => 'institutional.structure.classrooms', 'component' => 'institutional/structure/Classrooms'],
        ['route' => 'institutional.structure.grades', 'component' => 'institutional/structure/Grades'],
        ['route' => 'institutional.structure.levels', 'component' => 'institutional/structure/Levels'],
        ['route' => 'institutional.structure.shifts', 'component' => 'institutional/structure/Shifts'],
        ['route' => 'institutional.structure.capacity', 'component' => 'institutional/structure/Capacity'],
        ['route' => 'institutional.structure.academic-period', 'component' => 'institutional/structure/AcademicPeriod'],
    ];

    foreach ($structurePages as $pageSpec) {
        $response = $this->actingAs($this->director)->get(route($pageSpec['route']));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component($pageSpec['component'])
            ->has('hierarchy')
            ->has('levels')
            ->has('grades')
            ->has('shifts')
        );
    }

    $settingsResponse = $this->actingAs($this->director)->get(route('institutional.settings.edit'));
    $settingsResponse->assertOk();
    $settingsResponse->assertInertia(fn ($page) => $page
        ->component('institutional/Settings')
        ->has('institution')
    );

    $this->actingAs($this->director)
        ->get(route('institutional.enrollments.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('institutional/Enrollments'));

    $this->actingAs($this->director)
        ->get(route('institutional.teachers.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('institutional/Teachers'));

    $this->actingAs($this->admin)
        ->get(route('institutional.students.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('students/Index')
            ->has('students')
            ->has('filters')
            ->has('formData')
        );
});

test('unauthorized user cannot update institutional data', function () {
    $response = $this->actingAs($this->unauthorizedUser)->post(route('institutional.settings.update'), [
        'name' => 'Intento No Autorizado',
        'country' => 'Perú',
        'address' => 'Dirección Nueva',
    ]);
    $response->assertForbidden();
});

test('updates institutional information with valid RUC and contact data', function () {
    grantMembership($this->director, $this->institution);

    $response = $this->actingAs($this->director)->post(route('institutional.settings.update'), [
        'name' => 'I.E. Los Laureles de Surco',
        'trade_name' => 'Los Laureles',
        'modular_code' => '0981234',
        'local_code' => '543210',
        'ruc' => '20501928374',
        'country' => 'Perú',
        'department' => 'Lima',
        'province' => 'Lima',
        'district' => 'Santiago de Surco',
        'address' => 'Jr. Los Próceres 456',
        'phone' => '(01) 271-8899',
        'email' => 'contacto@loslaureles.edu.pe',
        'website' => 'https://loslaureles.edu.pe',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('institutions', [
        'name' => 'I.E. LOS LAURELES DE SURCO',
        'ruc' => '20501928374',
        'modular_code' => '0981234',
        'district' => 'SANTIAGO DE SURCO',
    ]);

    // Verifies audit was registered
    $this->assertDatabaseHas('institutional_audits', [
        'action' => 'UPDATE_INSTITUTION',
        'user_id' => $this->director->id,
    ]);
});

test('validates institutional logo format and rejects invalid files', function () {
    grantMembership($this->director, $this->institution);

    // Valid PNG upload
    $file = UploadedFile::fake()->image('logo.png', 200, 200);

    $response = $this->actingAs($this->director)->post(route('institutional.settings.update'), [
        'name' => $this->institution->name,
        'country' => 'Perú',
        'address' => $this->institution->address,
        'logo' => $file,
    ]);

    $response->assertRedirect();
    $this->institution->refresh();
    expect($this->institution->logo_path)->not->toBeNull();
    Storage::disk('public')->assertExists($this->institution->logo_path);

    // Invalid TXT file rejected
    $invalidFile = UploadedFile::fake()->create('malicious.txt', 100, 'text/plain');
    $badResponse = $this->actingAs($this->director)->post(route('institutional.settings.update'), [
        'name' => $this->institution->name,
        'country' => 'Perú',
        'address' => $this->institution->address,
        'logo' => $invalidFile,
    ]);
    $badResponse->assertSessionHasErrors(['logo']);
});

test('allows deleting institutional logo', function () {
    grantMembership($this->director, $this->institution);

    $file = UploadedFile::fake()->image('logo.png');
    $path = $file->store('institution/logo', 'public');
    $this->institution->update(['logo_path' => $path]);

    $response = $this->actingAs($this->director)->delete(route('institutional.settings.logo.delete'));
    $response->assertRedirect();

    $this->institution->refresh();
    expect($this->institution->logo_path)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

/* =========================================================================
   2. GESTIÓN DE AÑOS ESCOLARES
   ========================================================================= */

test('creates a school year with default academic calendar', function () {
    grantMembership($this->director, $this->institution);

    $response = $this->actingAs($this->director)->post(route('institutional.school-years.store'), [
        'name' => '2027',
        'code' => '2027',
        'starts_at' => '2027-03-01',
        'ends_at' => '2027-12-20',
        'enrollment_start_date' => '2027-01-10',
        'enrollment_end_date' => '2027-02-28',
    ]);

    $response->assertRedirect();

    $year = SchoolYear::where('name', '2027')->firstOrFail();
    expect($year->starts_at->toDateString())->toBe('2027-03-01')
        ->and($year->is_current)->toBeFalse()
        ->and($year->calendars()->count())->toBe(1);
});

test('validates school year dates where end date must be after start date', function () {
    grantMembership($this->director, $this->institution);

    $response = $this->actingAs($this->director)->post(route('institutional.school-years.store'), [
        'name' => '2029',
        'starts_at' => '2029-12-01',
        'ends_at' => '2029-03-01', // Invalid: before start date
    ]);

    $response->assertSessionHasErrors(['ends_at']);
});

test('activates a school year transactionally and ensures only one current year', function () {
    grantMembership($this->director, $this->institution);

    $year2026 = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_current' => true, 'is_active' => true]
    );
    $year2026->forceFill(['institution_id' => $this->institution->id])->save();

    $year2027 = SchoolYear::firstOrCreate(
        ['name' => '2027'],
        ['starts_at' => '2027-03-01', 'ends_at' => '2027-12-20', 'is_current' => false, 'is_active' => false]
    );
    $year2027->forceFill(['institution_id' => $this->institution->id])->save();

    $response = $this->actingAs($this->director)->patch(route('institutional.school-years.activate', $year2027), [
        'reason' => 'Inicio del periodo académico 2027',
    ]);

    $response->assertRedirect();

    $year2026->refresh();
    $year2027->refresh();

    expect($year2027->is_current)->toBeTrue()
        ->and($year2027->status)->toBe(SchoolYearStatus::ACTIVE)
        ->and($year2026->is_current)->toBeFalse();

    // Confirm PostgreSQL unique constraint: exactly 1 current year
    expect(SchoolYear::where('is_current', true)->count())->toBe(1);
});

/* =========================================================================
   3. ESTRUCTURA EDUCATIVA (NIVELES, GRADOS, SECCIONES, TURNOS)
   ========================================================================= */

test('creates grades and prevents duplicate codes within the same level', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();

    $response = $this->actingAs($this->director)->post(route('institutional.grades.store'), [
        'educational_level_id' => $this->level->id,
        'name' => '1.º grado Especial',
        'code' => '1P-ESP',
        'display_order' => 15,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('grades', [
        'code' => '1P-ESP',
        'educational_level_id' => $this->level->id,
    ]);

    // Duplicate code attempt in same level
    $duplicateResponse = $this->actingAs($this->director)->post(route('institutional.grades.store'), [
        'educational_level_id' => $this->level->id,
        'name' => 'Otro grado con mismo código',
        'code' => '1P-ESP',
    ]);
    $duplicateResponse->assertSessionHasErrors(['code']);
});

test('creates classroom linked to grade and school shift', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $grade = Grade::firstOrCreate(
        ['educational_level_id' => $this->level->id, 'code' => 'TEST-G1'],
        ['name' => 'Grado Prueba', 'display_order' => 1]
    );
    $grade->forceFill(['institution_id' => $this->institution->id])->save();

    $response = $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $this->level->id,
        'grade_id' => $grade->id,
        'school_shift_id' => $this->shift->id,
        'grade' => $grade->name,
        'section' => 'Z',
        'capacity' => 35,
        'description' => 'Aula experimental',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('classrooms', [
        'grade_id' => $grade->id,
        'school_shift_id' => $this->shift->id,
        'section' => 'Z',
        'capacity' => 35,
    ]);
});

test('prevents deleting a grade that has classrooms attached', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();

    $grade = Grade::firstOrCreate(
        ['educational_level_id' => $this->level->id, 'code' => 'TEST-DEL'],
        ['name' => 'Grado con Aulas', 'display_order' => 1]
    );
    $grade->forceFill(['institution_id' => $this->institution->id])->save();

    $classroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'grade_id' => $grade->id,
        'grade' => $grade->name,
        'section' => 'X',
        'is_active' => true,
    ]);
    $classroom->forceFill(['institution_id' => $this->institution->id])->save();

    $response = $this->actingAs($this->director)->delete(route('institutional.grades.destroy', $grade));
    $response->assertSessionHasErrors(['error']);
    $this->assertDatabaseHas('grades', ['id' => $grade->id]);
});

test('can delete classroom when it has no enrollments', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();

    $classroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'grade' => '1.º grado',
        'section' => 'W',
        'is_active' => true,
    ]);
    $classroom->forceFill(['institution_id' => $this->institution->id])->save();

    $response = $this->actingAs($this->director)->delete(route('institutional.classrooms.destroy', $classroom));
    $response->assertRedirect();
    $this->assertDatabaseMissing('classrooms', ['id' => $classroom->id]);
});

test('prevents deleting classroom when it has enrollments', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();

    $classroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'grade' => '1.º grado',
        'section' => 'K',
        'is_active' => true,
    ]);
    $classroom->forceFill(['institution_id' => $this->institution->id])->save();

    $year = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_current' => true, 'is_active' => true]
    );
    $year->forceFill(['institution_id' => $this->institution->id])->save();

    $student = Student::create([
        'code' => 'ALU-DEL-CLASS-01',
        'first_name' => 'Carlos',
        'last_name' => 'Pérez',
        'status' => StudentStatus::Active,
    ]);
    $student->forceFill(['institution_id' => $this->institution->id])->save();

    $enrollment = StudentEnrollment::create([
        'student_id' => $student->id,
        'classroom_id' => $classroom->id,
        'school_year_id' => $year->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => '2026-03-01',
    ]);
    $enrollment->forceFill(['institution_id' => $this->institution->id])->save();

    $response = $this->actingAs($this->director)->delete(route('institutional.classrooms.destroy', $classroom));
    $response->assertSessionHasErrors(['error']);
    $this->assertDatabaseHas('classrooms', ['id' => $classroom->id]);
});

test('automatically syncs educational level with grade on classroom creation and update', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();

    $otherLevel = EducationalLevel::firstOrCreate(
        ['code' => EducationalLevelType::SECONDARY->value],
        ['name' => 'Secundaria', 'is_active' => true]
    );
    $otherLevel->forceFill(['institution_id' => $this->institution->id])->save();

    $gradeSecondary = Grade::firstOrCreate(
        ['educational_level_id' => $otherLevel->id, 'code' => 'SEC-G1'],
        ['name' => '1.º Secundaria', 'display_order' => 1]
    );
    $gradeSecondary->forceFill(['institution_id' => $this->institution->id])->save();

    // Provide Primary level ID in request, but grade belongs to Secondary
    $response = $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $this->level->id,
        'grade_id' => $gradeSecondary->id,
        'grade' => 'Nombre Antiguo',
        'section' => 'M',
    ]);

    $response->assertRedirect();
    $classroom = Classroom::where('section', 'M')->where('grade_id', $gradeSecondary->id)->firstOrFail();
    // Must be synced to Secondary level and grade name
    expect($classroom->educational_level_id)->toBe($otherLevel->id)
        ->and($classroom->grade)->toBe('1.º SECUNDARIA');
});

test('creates and updates school shifts with valid time ranges', function () {
    grantMembership($this->director, $this->institution);

    $response = $this->actingAs($this->director)->post(route('institutional.shifts.store'), [
        'name' => 'Extendido Vespertino',
        'code' => 'EXT-VESP',
        'start_time' => '14:00',
        'end_time' => '19:30',
        'description' => 'Turno para reforzamiento',
    ]);

    $response->assertRedirect();
    $shift = SchoolShift::where('code', 'EXT-VESP')->firstOrFail();
    expect($shift->start_time)->toStartWith('14:00')
        ->and($shift->end_time)->toStartWith('19:30');

    // Update
    $updateResponse = $this->actingAs($this->director)->put(route('institutional.shifts.update', $shift), [
        'name' => 'Turno Vespertino Actualizado',
        'start_time' => '14:30',
        'end_time' => '20:00',
    ]);
    $updateResponse->assertRedirect();
    $shift->refresh();
    expect($shift->name)->toBe('TURNO VESPERTINO ACTUALIZADO');
});

/* =========================================================================
   4. CALENDARIO ESCOLAR, FERIADOS Y SERVICIO DE ASISTENCIA
   ========================================================================= */

test('prevents creating calendar events outside school year bounds', function () {
    grantMembership($this->director, $this->institution);

    $year = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_current' => true, 'is_active' => true]
    );

    $calendar = SchoolCalendar::firstOrCreate(
        ['school_year_id' => $year->id, 'status' => 'ACTIVE'],
        ['name' => 'Calendario 2026']
    );
    $year->forceFill(['institution_id' => $this->institution->id])->save();
    $calendar->forceFill(['institution_id' => $this->institution->id])->save();

    // Attempt to register event in January 2026 (outside 2026-03-01 to 2026-12-20)
    $response = $this->actingAs($this->director)->post(route('institutional.calendar.events.store'), [
        'school_calendar_id' => $calendar->id,
        'title' => 'Evento Fuera de Rango',
        'event_type' => SchoolCalendarEventType::INSTITUTIONAL_EVENT->value,
        'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
        'start_date' => '2026-01-10',
        'end_date' => '2026-01-11',
    ]);

    $response->assertSessionHasErrors(['start_date', 'end_date']);
});

test('registers calendar events and holidays with attendance effect', function () {
    grantMembership($this->director, $this->institution);

    $year = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_current' => true, 'is_active' => true]
    );

    $calendar = SchoolCalendar::firstOrCreate(
        ['school_year_id' => $year->id, 'status' => 'ACTIVE'],
        ['name' => 'Calendario 2026']
    );
    $year->forceFill(['institution_id' => $this->institution->id])->save();
    $calendar->forceFill(['institution_id' => $this->institution->id])->save();

    $response = $this->actingAs($this->director)->post(route('institutional.calendar.events.store'), [
        'school_calendar_id' => $calendar->id,
        'title' => 'Aniversario Institucional',
        'description' => 'Celebración por aniversario del colegio',
        'event_type' => SchoolCalendarEventType::INSTITUTIONAL_EVENT->value,
        'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
        'start_date' => '2026-09-15',
        'end_date' => '2026-09-15',
        'affects_attendance' => true,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('school_calendar_events', [
        'title' => 'ANIVERSARIO INSTITUCIONAL',
        'affects_attendance' => true,
    ]);
});

test('SchoolCalendarService accurately determines school days and attendance impact', function () {
    $year = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_current' => true, 'is_active' => true]
    );

    $calendar = SchoolCalendar::firstOrCreate(
        ['school_year_id' => $year->id, 'status' => 'ACTIVE'],
        ['name' => 'Calendario 2026']
    );

    // Create a national holiday that affects attendance on 2026-05-01 (Labor Day)
    SchoolCalendarEvent::create([
        'school_calendar_id' => $calendar->id,
        'title' => 'Día del Trabajo',
        'event_type' => SchoolCalendarEventType::HOLIDAY,
        'scope' => SchoolHolidayScope::NATIONAL,
        'start_date' => '2026-05-01',
        'end_date' => '2026-05-01',
        'affects_attendance' => true,
        'status' => 'ACTIVE',
    ]);

    $calendarService = app(SchoolCalendarService::class);

    // 1. 2026-05-01 (Friday, but Labor Day holiday) -> attendance affected, not a school day
    $laborDay = Carbon::parse('2026-05-01', 'America/Lima');
    expect($calendarService->isAttendanceAffected($laborDay))->toBeTrue()
        ->and($calendarService->isSchoolDay($laborDay))->toBeFalse();

    // 2. 2026-05-04 (Monday, normal school day) -> school day
    $regularMonday = Carbon::parse('2026-05-04', 'America/Lima');
    expect($calendarService->isAttendanceAffected($regularMonday))->toBeFalse()
        ->and($calendarService->isSchoolDay($regularMonday))->toBeTrue();

    // 3. 2026-05-03 (Sunday) -> not a school day
    $sunday = Carbon::parse('2026-05-03', 'America/Lima');
    expect($calendarService->isSchoolDay($sunday))->toBeFalse();

    // 4. Events query returns the event
    $eventsOnLaborDay = $calendarService->getEventsForDate($laborDay);
    expect($eventsOnLaborDay)->toHaveCount(1)
        ->and($eventsOnLaborDay->first()->title)->toBe('DÍA DEL TRABAJO');
});

/* =========================================================================
   5. REGRESIÓN DE REGLAS DE NEGOCIO E INTEGRIDAD
   ========================================================================= */

test('school year creation forces DRAFT, prevents overlaps, and activation closes previous year', function () {
    grantMembership($this->director, $this->institution);

    $year2026 = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'status' => SchoolYearStatus::ACTIVE, 'is_current' => true, 'is_active' => true]
    );
    $year2026->forceFill(['institution_id' => $this->institution->id])->save();

    // Overlapping range rejected
    $overlapResponse = $this->actingAs($this->director)->post(route('institutional.school-years.store'), [
        'name' => '2026-B',
        'starts_at' => '2026-11-01',
        'ends_at' => '2027-02-28',
    ]);
    $overlapResponse->assertSessionHasErrors(['starts_at']);

    // Submitting status=ACTIVE on store is ignored and forced to DRAFT
    $createResponse = $this->actingAs($this->director)->post(route('institutional.school-years.store'), [
        'name' => '2028',
        'starts_at' => '2028-03-01',
        'ends_at' => '2028-12-20',
        'status' => SchoolYearStatus::ACTIVE->value,
    ]);
    $createResponse->assertRedirect();

    $year2028 = SchoolYear::where('name', '2028')->firstOrFail();
    expect($year2028->status)->toBe(SchoolYearStatus::DRAFT)
        ->and($year2028->is_current)->toBeFalse();

    // Activating 2028 closes previous current year 2026
    $this->actingAs($this->director)
        ->patch(route('institutional.school-years.activate', $year2028))
        ->assertRedirect();

    $year2026->refresh();
    $year2028->refresh();
    expect($year2026->is_current)->toBeFalse()
        ->and($year2026->status)->toBe(SchoolYearStatus::CLOSED)
        ->and($year2028->is_current)->toBeTrue();

    // Cannot archive current school year
    $this->actingAs($this->director)
        ->patch(route('institutional.school-years.archive', $year2028))
        ->assertSessionHasErrors(['error']);

    // Archiving closed year records real previous status in audit
    $this->actingAs($this->director)
        ->patch(route('institutional.school-years.archive', $year2026))
        ->assertRedirect();

    $archiveAudit = InstitutionalAudit::where('action', 'ARCHIVE_SCHOOL_YEAR')
        ->where('auditable_id', $year2026->id)
        ->latest('id')
        ->first();
    expect($archiveAudit?->old_values['status'] ?? null)->toBe(SchoolYearStatus::CLOSED->value);
});

test('school year update cannot shrink bounds past existing calendar events or bypass permissions', function () {
    grantMembership($this->director, $this->institution);

    $year = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'status' => SchoolYearStatus::ACTIVE, 'is_current' => true, 'is_active' => true]
    );
    $year->forceFill(['institution_id' => $this->institution->id])->save();

    $calendar = SchoolCalendar::firstOrCreate(
        ['school_year_id' => $year->id, 'status' => 'ACTIVE'],
        ['name' => 'Calendario 2026']
    );
    $calendar->forceFill(['institution_id' => $this->institution->id])->save();

    $event = SchoolCalendarEvent::create([
        'school_calendar_id' => $calendar->id,
        'title' => 'Clausura',
        'event_type' => SchoolCalendarEventType::SCHOOL_END,
        'scope' => SchoolHolidayScope::INSTITUTIONAL,
        'start_date' => '2026-12-18',
        'end_date' => '2026-12-18',
        'affects_attendance' => false,
        'status' => 'ACTIVE',
    ]);
    $event->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)->put(route('institutional.school-years.update', $year), [
        'name' => '2026',
        'starts_at' => '2026-03-01',
        'ends_at' => '2026-12-10',
    ])->assertSessionHasErrors(['starts_at']);

    // User with only school_year.create cannot update/close/archive
    $creatorOnly = User::factory()->create([
        'role' => 'assistant',
        'permissions' => ['school_year.create'],
    ]);
    grantMembership($creatorOnly, $this->institution, 'assistant');
    $this->actingAs($creatorOnly)
        ->patch(route('institutional.school-years.close', $year))
        ->assertForbidden();
});

test('calendar service ignores non-current school year events and validates partial-day event hours', function () {
    $currentYear = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'status' => SchoolYearStatus::ACTIVE, 'is_current' => true, 'is_active' => true]
    );
    $currentCalendar = SchoolCalendar::firstOrCreate(
        ['school_year_id' => $currentYear->id, 'status' => 'ACTIVE'],
        ['name' => 'Calendario 2026']
    );
    $currentYear->forceFill(['institution_id' => $this->institution->id])->save();
    $currentCalendar->forceFill(['institution_id' => $this->institution->id])->save();

    $draftYear = SchoolYear::create([
        'name' => '2026-BORRADOR',
        'starts_at' => '2026-03-01',
        'ends_at' => '2026-12-20',
        'status' => SchoolYearStatus::DRAFT,
        'is_current' => false,
        'is_active' => false,
    ]);
    $draftCalendar = SchoolCalendar::create([
        'school_year_id' => $draftYear->id,
        'name' => 'Calendario Borrador',
        'status' => 'ACTIVE',
    ]);

    // Holiday only in DRAFT year must NOT affect current school year attendance
    SchoolCalendarEvent::create([
        'school_calendar_id' => $draftCalendar->id,
        'title' => 'Feriado Borrador',
        'event_type' => SchoolCalendarEventType::HOLIDAY,
        'scope' => SchoolHolidayScope::INSTITUTIONAL,
        'start_date' => '2026-06-15',
        'end_date' => '2026-06-15',
        'affects_attendance' => true,
        'status' => 'ACTIVE',
    ]);

    $calendarService = app(SchoolCalendarService::class);
    $date = Carbon::parse('2026-06-15', 'America/Lima');
    expect($calendarService->isAttendanceAffected($date))->toBeFalse()
        ->and($calendarService->isSchoolDay($date))->toBeTrue();

    // Partial-day event requires valid end_time > start_time
    grantMembership($this->director, $this->institution);
    $this->actingAs($this->director)->post(route('institutional.calendar.events.store'), [
        'school_calendar_id' => $currentCalendar->id,
        'title' => 'Reunión Parcial',
        'event_type' => SchoolCalendarEventType::INSTITUTIONAL_EVENT->value,
        'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
        'start_date' => '2026-06-16',
        'end_date' => '2026-06-16',
        'is_all_day' => false,
        'start_time' => '15:00',
        'end_time' => '13:00',
    ])->assertSessionHasErrors(['end_time']);
});

test('prevents duplicate classrooms, syncs grade rename, validates shift time range, and audits logo deletion', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $grade = Grade::firstOrCreate(
        ['educational_level_id' => $this->level->id, 'code' => 'SYNC-G1'],
        ['name' => 'Grado Inicial Sync', 'display_order' => 20]
    );
    $grade->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $this->level->id,
        'grade_id' => $grade->id,
        'school_shift_id' => $this->shift->id,
        'grade' => $grade->name,
        'section' => 'U',
    ])->assertRedirect();

    // Duplicate classroom in same level/grade/section/shift rejected
    $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $this->level->id,
        'grade_id' => $grade->id,
        'school_shift_id' => $this->shift->id,
        'grade' => $grade->name,
        'section' => 'u',
    ])->assertSessionHasErrors(['section']);

    // Renaming grade syncs classrooms.grade
    $this->actingAs($this->director)->put(route('institutional.grades.update', $grade), [
        'name' => 'Grado Renombrado',
    ])->assertRedirect();

    $classroom = Classroom::where('grade_id', $grade->id)->where('section', 'U')->firstOrFail();
    expect($classroom->grade)->toBe('GRADO RENOMBRADO');

    // Cannot deactivate grade with active classrooms
    $this->actingAs($this->director)->put(route('institutional.grades.update', $grade), [
        'name' => 'Grado Renombrado',
        'is_active' => false,
    ])->assertSessionHasErrors(['error']);

    // Shift with end_time <= start_time rejected
    $this->actingAs($this->director)->post(route('institutional.shifts.store'), [
        'name' => 'Turno Inválido',
        'code' => 'INV-SHIFT',
        'start_time' => '14:00',
        'end_time' => '10:00',
    ])->assertSessionHasErrors(['end_time']);

    // Logo deletion audit captures real previous logo_path
    $file = UploadedFile::fake()->image('audit-logo.png');
    $path = $file->store('institution/logo', 'public');
    $this->institution->update(['logo_path' => $path]);

    $this->actingAs($this->director)
        ->delete(route('institutional.settings.logo.delete'))
        ->assertRedirect();

    $logoAudit = InstitutionalAudit::where('action', 'DELETE_INSTITUTION_LOGO')
        ->latest('id')
        ->first();
    expect($logoAudit?->old_values['logo_path'] ?? null)->toBe($path);
});

test('creates, updates, protects, and deletes educational levels', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)->post(route('institutional.levels.store'), [
        'name' => 'Educación Básica Alternativa',
        'code' => 'eba',
        'description' => 'Nivel alternativo nocturno',
    ])->assertRedirect();

    $level = EducationalLevel::where('code', 'EBA')->firstOrFail();
    expect($level->name)->toBe('EDUCACIÓN BÁSICA ALTERNATIVA');

    // Update level
    $this->actingAs($this->director)->put(route('institutional.levels.update', $level), [
        'name' => 'EBA Actualizado',
        'code' => 'EBA',
        'description' => 'Descripción actualizada',
        'is_active' => true,
    ])->assertRedirect();

    $level->refresh();
    expect($level->name)->toBe('EBA ACTUALIZADO');

    // Delete level without grades/classrooms succeeds
    $this->actingAs($this->director)
        ->delete(route('institutional.levels.destroy', $level))
        ->assertRedirect();

    $this->assertDatabaseMissing('educational_levels', ['id' => $level->id]);

    // Cannot delete level with grades attached
    $protectedGrade = Grade::firstOrCreate(
        ['educational_level_id' => $this->level->id, 'code' => 'LVL-PROTECT'],
        ['name' => 'Grado Protegido', 'display_order' => 99]
    );
    $protectedGrade->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)
        ->delete(route('institutional.levels.destroy', $this->level))
        ->assertSessionHasErrors(['error']);
});

test('can delete a draft school year without enrollments but cannot delete active year', function () {
    grantMembership($this->director, $this->institution);

    $draftYear = SchoolYear::create([
        'name' => '2029',
        'code' => '2029',
        'starts_at' => '2029-03-01',
        'ends_at' => '2029-12-20',
        'status' => SchoolYearStatus::DRAFT,
        'is_current' => false,
        'is_active' => false,
    ]);
    $draftYear->forceFill(['institution_id' => $this->institution->id])->save();

    $calendar = SchoolCalendar::create([
        'school_year_id' => $draftYear->id,
        'name' => 'Calendario 2029',
        'status' => 'ACTIVE',
    ]);
    $calendar->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)
        ->delete(route('institutional.school-years.destroy', $draftYear))
        ->assertRedirect();

    $this->assertDatabaseMissing('school_years', ['id' => $draftYear->id]);
    $this->assertDatabaseMissing('school_calendars', ['id' => $calendar->id]);

    // Cannot delete active/current school year
    $activeYear = SchoolYear::create([
        'name' => '2030',
        'code' => '2030',
        'starts_at' => '2030-03-01',
        'ends_at' => '2030-12-20',
        'status' => SchoolYearStatus::ACTIVE,
        'is_current' => true,
        'is_active' => true,
    ]);
    $activeYear->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)
        ->delete(route('institutional.school-years.destroy', $activeYear))
        ->assertSessionHasErrors(['error']);

    $this->assertDatabaseHas('school_years', ['id' => $activeYear->id]);
});

test('archived school year and its calendar events cannot be modified or deleted', function () {
    grantMembership($this->director, $this->institution);

    $archivedYear = SchoolYear::create([
        'name' => '2022',
        'code' => '2022',
        'starts_at' => '2022-03-01',
        'ends_at' => '2022-12-20',
        'status' => SchoolYearStatus::ARCHIVED,
        'is_current' => false,
        'is_active' => false,
    ]);
    $archivedYear->forceFill(['institution_id' => $this->institution->id])->save();

    $calendar = SchoolCalendar::create([
        'school_year_id' => $archivedYear->id,
        'name' => 'Calendario 2022',
        'status' => 'ACTIVE',
    ]);
    $calendar->forceFill(['institution_id' => $this->institution->id])->save();

    $existingEvent = SchoolCalendarEvent::create([
        'school_calendar_id' => $calendar->id,
        'title' => 'Feriado Histórico',
        'event_type' => SchoolCalendarEventType::HOLIDAY,
        'scope' => SchoolHolidayScope::NATIONAL,
        'start_date' => '2022-07-28',
        'end_date' => '2022-07-28',
        'is_all_day' => true,
        'affects_attendance' => true,
        'status' => 'ACTIVE',
    ]);
    $existingEvent->forceFill(['institution_id' => $this->institution->id])->save();

    // Cannot update archived school year
    $this->actingAs($this->director)
        ->put(route('institutional.school-years.update', $archivedYear), [
            'name' => '2022 Editado',
            'starts_at' => '2022-03-01',
            'ends_at' => '2022-12-20',
        ])
        ->assertSessionHasErrors(['error']);

    $existingEvent->forceFill(['institution_id' => $this->institution->id])->save();

    // Cannot create event on archived school year calendar
    $this->actingAs($this->director)
        ->post(route('institutional.calendar.events.store'), [
            'school_calendar_id' => $calendar->id,
            'title' => 'Evento Bloqueado',
            'event_type' => SchoolCalendarEventType::HOLIDAY->value,
            'scope' => SchoolHolidayScope::NATIONAL->value,
            'start_date' => '2022-05-01',
            'end_date' => '2022-05-01',
            'is_all_day' => true,
        ])
        ->assertSessionHasErrors(['error']);

    // Cannot update event on archived school year calendar
    $this->actingAs($this->director)
        ->put(route('institutional.calendar.events.update', $existingEvent), [
            'title' => 'Editado',
            'event_type' => SchoolCalendarEventType::HOLIDAY->value,
            'scope' => SchoolHolidayScope::NATIONAL->value,
            'start_date' => '2022-07-28',
            'end_date' => '2022-07-28',
            'is_all_day' => true,
        ])
        ->assertSessionHasErrors(['error']);

    // Cannot delete event on archived school year calendar
    $this->actingAs($this->director)
        ->delete(route('institutional.calendar.events.destroy', $existingEvent))
        ->assertSessionHasErrors(['error']);

    $this->assertDatabaseHas('school_calendar_events', ['id' => $existingEvent->id]);
});

test('creating a school year auto-populates Peru national holidays within its date range', function () {
    grantMembership($this->director, $this->institution);

    $this->actingAs($this->director)
        ->post(route('institutional.school-years.store'), [
            'name' => '2031',
            'code' => '2031',
            'starts_at' => '2031-03-01',
            'ends_at' => '2031-12-20',
            'enrollment_start_date' => '2031-01-15',
            'enrollment_end_date' => '2031-02-28',
        ])
        ->assertRedirect();

    $year2031 = SchoolYear::where('name', '2031')->firstOrFail();
    $calendar = $year2031->calendar()->firstOrFail();

    // Fiestas Patrias (28 Jul) is inside range; Año Nuevo (1 Ene) and Navidad (25 Dic) are outside Mar 1 - Dec 20
    expect(
        SchoolCalendarEvent::where('school_calendar_id', $calendar->id)
            ->whereDate('start_date', '2031-07-28')
            ->where('event_type', SchoolCalendarEventType::HOLIDAY->value)
            ->exists()
    )->toBeTrue();
    expect(
        SchoolCalendarEvent::where('school_calendar_id', $calendar->id)
            ->whereDate('start_date', '2031-06-07')
            ->exists()
    )->toBeTrue();
    expect(
        SchoolCalendarEvent::where('school_calendar_id', $calendar->id)
            ->whereDate('start_date', '2031-01-01')
            ->exists()
    )->toBeFalse();
    expect(
        SchoolCalendarEvent::where('school_calendar_id', $calendar->id)
            ->whereDate('start_date', '2031-12-25')
            ->exists()
    )->toBeFalse();
});

test('cannot lower classroom capacity below active enrollments or change grade when enrolled', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $year = SchoolYear::create([
        'name' => '2032',
        'code' => '2032',
        'starts_at' => '2032-03-01',
        'ends_at' => '2032-12-20',
        'status' => SchoolYearStatus::ACTIVE,
        'is_current' => true,
        'is_active' => true,
    ]);
    $year->forceFill(['institution_id' => $this->institution->id])->save();

    $gradeA = Grade::create([
        'educational_level_id' => $this->level->id,
        'name' => '1RO CAP',
        'code' => '1CAP',
        'display_order' => 1,
    ]);
    $gradeA->forceFill(['institution_id' => $this->institution->id])->save();

    $gradeB = Grade::create([
        'educational_level_id' => $this->level->id,
        'name' => '2DO CAP',
        'code' => '2CAP',
        'display_order' => 2,
    ]);
    $gradeB->forceFill(['institution_id' => $this->institution->id])->save();

    $classroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'grade_id' => $gradeA->id,
        'school_shift_id' => $this->shift->id,
        'grade' => '1RO CAP',
        'section' => 'Z',
        'capacity' => 30,
        'is_active' => true,
    ]);
    $classroom->forceFill(['institution_id' => $this->institution->id])->save();

    for ($i = 1; $i <= 3; $i++) {
        $student = Student::create([
            'code' => "ALU-CAP-0{$i}",
            'first_name' => "Alumno {$i}",
            'last_name' => 'Prueba',
            'status' => StudentStatus::Active,
        ]);
        $student->forceFill(['institution_id' => $this->institution->id])->save();

        $enrollment = StudentEnrollment::create([
            'student_id' => $student->id,
            'school_year_id' => $year->id,
            'classroom_id' => $classroom->id,
            'status' => 'ACTIVE',
            'enrolled_at' => now(),
        ]);
        $enrollment->forceFill(['institution_id' => $this->institution->id])->save();
    }

    // Cannot lower capacity below 3 active enrollments
    $this->actingAs($this->director)
        ->put(route('institutional.classrooms.update', $classroom), [
            'grade_id' => $gradeA->id,
            'grade' => '1RO CAP',
            'section' => 'Z',
            'school_shift_id' => $this->shift->id,
            'capacity' => 2,
        ])
        ->assertSessionHasErrors(['error']);

    // Cannot change grade on classroom with enrollments
    $this->actingAs($this->director)
        ->put(route('institutional.classrooms.update', $classroom), [
            'grade_id' => $gradeB->id,
            'grade' => '2DO CAP',
            'section' => 'Z',
            'school_shift_id' => $this->shift->id,
            'capacity' => 30,
        ])
        ->assertSessionHasErrors(['error']);

    // Raising or keeping capacity >= 3 succeeds
    $this->actingAs($this->director)
        ->put(route('institutional.classrooms.update', $classroom), [
            'grade_id' => $gradeA->id,
            'grade' => '1RO CAP',
            'section' => 'Z',
            'school_shift_id' => $this->shift->id,
            'capacity' => 25,
        ])
        ->assertRedirect();

    expect($classroom->fresh()->capacity)->toBe(25);
});

test('can delete unused school shift but cannot delete shift with classrooms assigned', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $unusedShift = SchoolShift::create([
        'name' => 'Nocturno Test',
        'code' => 'NOCT-TEST',
        'start_time' => '18:00:00',
        'end_time' => '22:00:00',
        'is_active' => true,
    ]);
    $unusedShift->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)
        ->delete(route('institutional.shifts.destroy', $unusedShift))
        ->assertRedirect();

    $this->assertDatabaseMissing('school_shifts', ['id' => $unusedShift->id]);

    // Shift with classroom attached cannot be deleted
    $classroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $this->shift->id,
        'grade' => '1RO SHIFT',
        'section' => 'S',
        'capacity' => 25,
        'is_active' => true,
    ]);
    $classroom->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)
        ->delete(route('institutional.shifts.destroy', $this->shift))
        ->assertSessionHasErrors(['error']);

    $this->assertDatabaseHas('school_shifts', ['id' => $this->shift->id]);
});

test('enforces strict school year lifecycle transitions for close and archive', function () {
    grantMembership($this->director, $this->institution);

    $draftYear = SchoolYear::create([
        'name' => '2035',
        'code' => '2035',
        'starts_at' => '2035-03-01',
        'ends_at' => '2035-12-20',
        'status' => SchoolYearStatus::DRAFT,
        'is_current' => false,
        'is_active' => false,
    ]);
    $draftYear->forceFill(['institution_id' => $this->institution->id])->save();

    // Cannot close or archive a DRAFT school year
    $this->actingAs($this->director)
        ->patch(route('institutional.school-years.close', $draftYear))
        ->assertSessionHasErrors(['error']);

    $this->actingAs($this->director)
        ->patch(route('institutional.school-years.archive', $draftYear))
        ->assertSessionHasErrors(['error']);

    // Activate -> Close -> Archive succeeds in order
    $this->actingAs($this->director)
        ->patch(route('institutional.school-years.activate', $draftYear))
        ->assertRedirect();

    $this->actingAs($this->director)
        ->patch(route('institutional.school-years.close', $draftYear))
        ->assertRedirect();

    expect($draftYear->fresh()->status)->toBe(SchoolYearStatus::CLOSED);

    $this->actingAs($this->director)
        ->patch(route('institutional.school-years.archive', $draftYear))
        ->assertRedirect();

    expect($draftYear->fresh()->status)->toBe(SchoolYearStatus::ARCHIVED);
});

test('reads and saves all institutional text fields in UTF-8 uppercase', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    // 1. Even if legacy lowercase data exists in DB, reading via Inertia returns uppercase
    DB::table('institutions')
        ->where('id', $this->institution->id)
        ->update([
            'name' => 'colegio legado san martín',
            'address' => 'jr. unión 123',
            'district' => 'breña',
        ]);

    $this->actingAs($this->director)
        ->get(route('institutional.settings.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('institution.name', 'COLEGIO LEGADO SAN MARTÍN')
            ->where('institution.address', 'JR. UNIÓN 123')
            ->where('institution.district', 'BREÑA')
        );

    // 2. Saving lowercase inputs across Institutional endpoints persists UTF-8 uppercase
    $this->actingAs($this->director)->post(route('institutional.settings.update'), [
        'name' => 'colegio emblemático señor de los milagros',
        'trade_name' => 'lema educación y ciencia',
        'modular_code' => 'mod-01a',
        'local_code' => 'loc-99b',
        'country' => 'perú',
        'department' => 'apurímac',
        'province' => 'andahuaylas',
        'district' => 'san jerónimo',
        'address' => 'av. los chankas s/n',
        'reference' => 'frente a la plaza mayor',
        'phone' => 'anexo 102',
        'email' => 'CONTACTO@COLEGIO.EDU.PE',
    ])->assertRedirect();

    $this->assertDatabaseHas('institutions', [
        'id' => $this->institution->id,
        'name' => 'COLEGIO EMBLEMÁTICO SEÑOR DE LOS MILAGROS',
        'trade_name' => 'LEMA EDUCACIÓN Y CIENCIA',
        'modular_code' => 'MOD-01A',
        'local_code' => 'LOC-99B',
        'country' => 'PERÚ',
        'department' => 'APURÍMAC',
        'province' => 'ANDAHUAYLAS',
        'district' => 'SAN JERÓNIMO',
        'address' => 'AV. LOS CHANKAS S/N',
        'reference' => 'FRENTE A LA PLAZA MAYOR',
        'phone' => 'ANEXO 102',
        'email' => 'contacto@colegio.edu.pe',
    ]);

    $this->actingAs($this->director)->post(route('institutional.school-years.store'), [
        'name' => '2036-regular',
        'code' => 'sy-2036',
        'starts_at' => '2036-03-01',
        'ends_at' => '2036-12-20',
    ])->assertRedirect();

    $this->assertDatabaseHas('school_years', [
        'name' => '2036-REGULAR',
        'code' => 'SY-2036',
    ]);

    $this->actingAs($this->director)->post(route('institutional.grades.store'), [
        'educational_level_id' => $this->level->id,
        'name' => 'sexto grado bilingüe',
        'code' => '6p-bil',
    ])->assertRedirect();

    $this->assertDatabaseHas('grades', [
        'name' => 'SEXTO GRADO BILINGÜE',
        'code' => '6P-BIL',
    ]);

    // 3. Classrooms store, update, and read via /institutional/structure/classrooms always use UTF-8 uppercase
    $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $this->shift->id,
        'grade' => 'tercer grado ñandú',
        'section' => 'bilingüe-a',
        'code' => 'aul-3b',
        'description' => 'pabellón sur segundo piso',
        'capacity' => 28,
    ])->assertSessionHasNoErrors();

    $createdClassroom = Classroom::where('code', 'AUL-3B')->firstOrFail();
    $this->assertDatabaseHas('classrooms', [
        'id' => $createdClassroom->id,
        'grade' => 'TERCER GRADO ÑANDÚ',
        'section' => 'BILINGÜE-A',
        'code' => 'AUL-3B',
        'description' => 'PABELLÓN SUR SEGUNDO PISO',
    ]);

    // Even if legacy lowercase row exists in DB, reading /institutional/structure/classrooms returns uppercase
    DB::table('classrooms')->where('id', $createdClassroom->id)->update([
        'grade' => 'cuarto grado águilas',
        'section' => 'sección-ñ',
        'description' => 'aula remodelada',
    ]);

    $this->actingAs($this->director)
        ->get(route('institutional.structure.classrooms'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('institutional/structure/Classrooms')
            ->where('hierarchy', function ($hierarchy) use ($createdClassroom): bool {
                foreach ($hierarchy as $lvl) {
                    foreach ($lvl['classrooms'] ?? [] as $c) {
                        if ($c['id'] === $createdClassroom->id) {
                            return $c['grade'] === 'CUARTO GRADO ÁGUILAS'
                                && $c['section'] === 'SECCIÓN-Ñ'
                                && $c['description'] === 'AULA REMODELADA'
                                && $c['full_name'] === 'PRIMARIA - CUARTO GRADO ÁGUILAS - SECCIÓN-Ñ';
                        }
                    }
                }

                return false;
            })
        );
});

/* =========================================================================
   6. REGRESIÓN DE LÓGICA DE NEGOCIO AVANZADA E INTEGRACIÓN TRANSVERSAL
   ========================================================================= */

test('allows same grade and section across different school shifts while blocking duplicates in the same shift', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $afternoonShift = SchoolShift::create([
        'name' => 'Tarde',
        'code' => 'AFTERNOON-TEST',
        'start_time' => '13:30:00',
        'end_time' => '18:30:00',
        'is_active' => true,
    ]);
    $afternoonShift->forceFill(['institution_id' => $this->institution->id])->save();

    $grade = Grade::create([
        'educational_level_id' => $this->level->id,
        'name' => '3.º Grado Doble Turno',
        'code' => '3P-DT',
        'display_order' => 30,
    ]);
    $grade->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $this->level->id,
        'grade_id' => $grade->id,
        'school_shift_id' => $this->shift->id,
        'grade' => $grade->name,
        'section' => 'A',
        'capacity' => 30,
    ])->assertSessionHasNoErrors();

    $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $this->level->id,
        'grade_id' => $grade->id,
        'school_shift_id' => $afternoonShift->id,
        'grade' => $grade->name,
        'section' => 'A',
        'capacity' => 30,
    ])->assertSessionHasNoErrors();

    expect(
        Classroom::where('grade_id', $grade->id)->where('section', 'A')->count()
    )->toBe(2);

    // Same shift duplicate is still rejected
    $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $this->level->id,
        'grade_id' => $grade->id,
        'school_shift_id' => $afternoonShift->id,
        'grade' => $grade->name,
        'section' => 'A',
    ])->assertSessionHasErrors(['section']);
});

test('classroom capacity and deactivation ignore historical enrollments from closed or archived years', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $closedYear = SchoolYear::create([
        'name' => '2024',
        'code' => '2024',
        'starts_at' => '2024-03-01',
        'ends_at' => '2024-12-20',
        'status' => SchoolYearStatus::CLOSED,
        'is_current' => false,
        'is_active' => false,
    ]);
    $closedYear->forceFill(['institution_id' => $this->institution->id])->save();

    $currentYear = SchoolYear::create([
        'name' => '2026',
        'code' => '2026',
        'starts_at' => '2026-03-01',
        'ends_at' => '2026-12-20',
        'status' => SchoolYearStatus::ACTIVE,
        'is_current' => true,
        'is_active' => true,
    ]);
    $currentYear->forceFill(['institution_id' => $this->institution->id])->save();

    $grade = Grade::create([
        'educational_level_id' => $this->level->id,
        'name' => '4.º Grado Hist',
        'code' => '4P-HIST',
        'display_order' => 40,
    ]);
    $grade->forceFill(['institution_id' => $this->institution->id])->save();

    $classroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'grade_id' => $grade->id,
        'school_shift_id' => $this->shift->id,
        'grade' => $grade->name,
        'section' => 'B',
        'capacity' => 30,
        'is_active' => true,
    ]);
    $classroom->forceFill(['institution_id' => $this->institution->id])->save();

    // 4 students with ACTIVE final status in CLOSED 2024 year
    for ($i = 1; $i <= 4; $i++) {
        $student = Student::create([
            'code' => "ALU-2024-0{$i}",
            'first_name' => "Hist {$i}",
            'last_name' => 'Cerrado',
            'status' => StudentStatus::Active,
        ]);
        $student->forceFill(['institution_id' => $this->institution->id])->save();

        $historicalEnrollment = StudentEnrollment::create([
            'student_id' => $student->id,
            'school_year_id' => $closedYear->id,
            'classroom_id' => $classroom->id,
            'status' => EnrollmentStatus::Active,
            'enrolled_at' => '2024-03-01',
        ]);
        $historicalEnrollment->forceFill(['institution_id' => $this->institution->id])->save();
    }

    // 2 active students in CURRENT 2026 year
    $currentEnrollments = [];
    for ($i = 1; $i <= 2; $i++) {
        $student = Student::create([
            'code' => "ALU-2026-0{$i}",
            'first_name' => "Actual {$i}",
            'last_name' => 'Vigente',
            'status' => StudentStatus::Active,
        ]);
        $student->forceFill(['institution_id' => $this->institution->id])->save();

        $activeEnrollment = StudentEnrollment::create([
            'student_id' => $student->id,
            'school_year_id' => $currentYear->id,
            'classroom_id' => $classroom->id,
            'status' => EnrollmentStatus::Active,
            'enrolled_at' => '2026-03-01',
        ]);
        $activeEnrollment->forceFill(['institution_id' => $this->institution->id])->save();

        $currentEnrollments[] = $activeEnrollment;
    }

    // Lowering capacity to 2 succeeds (historical 4 in closed year do not block)
    $this->actingAs($this->director)
        ->get(route('institutional.structure.classrooms'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('institutional/structure/Classrooms')
            ->where('hierarchy', function ($hierarchy) use ($classroom): bool {
                foreach ($hierarchy as $lvl) {
                    foreach ($lvl['classrooms'] ?? [] as $c) {
                        if ($c['id'] === $classroom->id) {
                            return $c['active_enrollments_count'] === 2;
                        }
                    }
                }

                return false;
            })
        );

    $this->actingAs($this->director)
        ->put(route('institutional.classrooms.update', $classroom), [
            'grade_id' => $grade->id,
            'school_shift_id' => $this->shift->id,
            'grade' => $grade->name,
            'section' => 'B',
            'capacity' => 2,
            'is_active' => true,
        ])
        ->assertSessionHasNoErrors();

    expect($classroom->fresh()->capacity)->toBe(2);

    // Lowering capacity to 1 fails because current open year has 2 active students
    $this->actingAs($this->director)
        ->put(route('institutional.classrooms.update', $classroom), [
            'grade_id' => $grade->id,
            'school_shift_id' => $this->shift->id,
            'grade' => $grade->name,
            'section' => 'B',
            'capacity' => 1,
            'is_active' => true,
        ])
        ->assertSessionHasErrors(['error']);

    // Once current year students withdraw, classroom can be deactivated despite 2024 history
    foreach ($currentEnrollments as $enrollment) {
        $enrollment->update(['status' => EnrollmentStatus::Withdrawn]);
    }

    $this->actingAs($this->director)
        ->put(route('institutional.classrooms.update', $classroom), [
            'grade_id' => $grade->id,
            'school_shift_id' => $this->shift->id,
            'grade' => $grade->name,
            'section' => 'B',
            'capacity' => 20,
            'is_active' => false,
        ])
        ->assertSessionHasNoErrors();

    expect($classroom->fresh()->is_active)->toBeFalse();
});

test('prevents duplicate grade names within the same level and exposes inactive shifts in structure payload', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();

    $gradeA = Grade::create([
        'educational_level_id' => $this->level->id,
        'name' => '5.º Grado Único',
        'code' => '5P-U1',
        'display_order' => 50,
    ]);
    $gradeA->forceFill(['institution_id' => $this->institution->id])->save();

    $gradeB = Grade::create([
        'educational_level_id' => $this->level->id,
        'name' => '6.º Grado Único',
        'code' => '6P-U1',
        'display_order' => 60,
    ]);
    $gradeB->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)->post(route('institutional.grades.store'), [
        'educational_level_id' => $this->level->id,
        'name' => '5.º grado único',
        'code' => '5P-U2',
    ])->assertSessionHasErrors(['name']);

    $this->actingAs($this->director)->put(route('institutional.grades.update', $gradeB), [
        'name' => $gradeA->name,
    ])->assertSessionHasErrors(['name']);

    $inactiveShift = SchoolShift::create([
        'name' => 'Sabatino Inactivo',
        'code' => 'SAB-INACT',
        'start_time' => '08:00:00',
        'end_time' => '12:00:00',
        'is_active' => false,
    ]);
    $inactiveShift->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)
        ->get(route('institutional.structure.shifts'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('allShifts')
            ->where('allShifts', fn ($shifts) => collect($shifts)->contains('id', $inactiveShift->id))
        );
});

test('supports reactivating closed school years, reseeds holidays on date expansion, and excludes draft years from school days', function () {
    grantMembership($this->director, $this->institution);

    $year2026 = SchoolYear::create([
        'name' => '2026',
        'code' => '2026',
        'starts_at' => '2026-03-01',
        'ends_at' => '2026-12-20',
        'status' => SchoolYearStatus::CLOSED,
        'is_current' => false,
        'is_active' => false,
    ]);
    $year2026->forceFill(['institution_id' => $this->institution->id])->save();

    $cal2026 = SchoolCalendar::create([
        'school_year_id' => $year2026->id,
        'name' => 'Calendario 2026',
        'status' => 'ACTIVE',
    ]);
    $cal2026->forceFill(['institution_id' => $this->institution->id])->save();

    $draft2027 = SchoolYear::create([
        'name' => '2027',
        'code' => '2027',
        'starts_at' => '2027-03-01',
        'ends_at' => '2027-12-20',
        'status' => SchoolYearStatus::DRAFT,
        'is_current' => false,
        'is_active' => false,
    ]);
    $draft2027->forceFill(['institution_id' => $this->institution->id])->save();

    $cal2027 = SchoolCalendar::create([
        'school_year_id' => $draft2027->id,
        'name' => 'Calendario 2027',
        'status' => 'ACTIVE',
    ]);
    $cal2027->forceFill(['institution_id' => $this->institution->id])->save();

    $calendarService = app(SchoolCalendarService::class);

    // Dates in a DRAFT year are not active official school days yet
    expect($calendarService->isSchoolDay(Carbon::parse('2027-04-12', 'America/Lima')))->toBeFalse();

    // Closed year can be reactivated if closed by mistake
    $this->actingAs($this->director)
        ->patch(route('institutional.school-years.activate', $year2026), [
            'reason' => 'Reapertura operativa 2026',
        ])
        ->assertSessionHasNoErrors();

    expect($year2026->fresh()->status)->toBe(SchoolYearStatus::ACTIVE)
        ->and($year2026->fresh()->is_current)->toBeTrue();

    // Expanding ends_at to Dec 30 seeds Christmas (2026-12-25) automatically
    $this->actingAs($this->director)
        ->put(route('institutional.school-years.update', $year2026), [
            'name' => '2026',
            'starts_at' => '2026-03-01',
            'ends_at' => '2026-12-30',
            'enrollment_start_date' => '2026-01-15',
            'enrollment_end_date' => '2026-02-28',
        ])
        ->assertSessionHasNoErrors();

    expect(
        SchoolCalendarEvent::where('school_calendar_id', $cal2026->id)
            ->whereDate('start_date', '2026-12-25')
            ->exists()
    )->toBeTrue();

    // Incomplete enrollment range (start without end) is rejected
    $this->actingAs($this->director)
        ->put(route('institutional.school-years.update', $year2026), [
            'name' => '2026',
            'starts_at' => '2026-03-01',
            'ends_at' => '2026-12-30',
            'enrollment_start_date' => '2026-01-15',
        ])
        ->assertSessionHasErrors(['enrollment_end_date']);

    // Partial-day event switched back to all-day clears start_time and end_time
    $partialEvent = SchoolCalendarEvent::create([
        'school_calendar_id' => $cal2026->id,
        'title' => 'Jornada Pedagógica',
        'event_type' => SchoolCalendarEventType::INSTITUTIONAL_EVENT,
        'scope' => SchoolHolidayScope::INSTITUTIONAL,
        'start_date' => '2026-08-10',
        'end_date' => '2026-08-10',
        'is_all_day' => false,
        'start_time' => '09:00',
        'end_time' => '12:00',
        'affects_attendance' => false,
        'status' => 'ACTIVE',
    ]);
    $partialEvent->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)
        ->put(route('institutional.calendar.events.update', $partialEvent), [
            'title' => 'Jornada Día Completo',
            'event_type' => SchoolCalendarEventType::INSTITUTIONAL_EVENT->value,
            'scope' => SchoolHolidayScope::INSTITUTIONAL->value,
            'start_date' => '2026-08-10',
            'end_date' => '2026-08-10',
            'is_all_day' => true,
        ])
        ->assertSessionHasNoErrors();

    $partialEvent->refresh();
    expect($partialEvent->is_all_day)->toBeTrue()
        ->and($partialEvent->start_time)->toBeNull()
        ->and($partialEvent->end_time)->toBeNull();
});

test('blocks student enrollments in closed/archived years, feeds Institution into QR cards, and allows read-only settings access', function () {
    $closedYear = SchoolYear::create([
        'name' => '2023',
        'code' => '2023',
        'starts_at' => '2023-03-01',
        'ends_at' => '2023-12-20',
        'status' => SchoolYearStatus::CLOSED,
        'is_current' => false,
        'is_active' => false,
    ]);

    $classroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'grade' => '1.º Grado',
        'section' => 'Q',
        'is_active' => true,
    ]);

    $student = Student::create([
        'code' => 'ALU-CLOSED-ENR-01',
        'first_name' => 'Lucía',
        'last_name' => 'Rojas',
        'status' => StudentStatus::Active,
    ]);

    grantMembership($this->admin, $this->institution, 'assistant');
    DB::table('institution_user')
        ->where('user_id', $this->admin->id)
        ->where('institution_id', $this->institution->id)
        ->update(['permissions' => json_encode(['students.update'])]);
    foreach ([$this->level, $closedYear, $classroom, $student] as $fixture) {
        $fixture->forceFill(['institution_id' => $this->institution->id])->save();
    }

    // Cannot enroll student into a CLOSED school year
    $this->actingAs($this->admin)
        ->post(route('students.enrollments.store', $student), [
            'classroom_id' => $classroom->id,
            'school_year_id' => $closedYear->id,
        ])
        ->assertSessionHasErrors(['school_year_id']);

    // Updating institution records full audit (district + reason) and feeds QR card service
    grantMembership($this->director, $this->institution);

    $this->actingAs($this->director)
        ->post(route('institutional.settings.update'), [
            'name' => 'I.E. Emblemática Ricardo Palma',
            'trade_name' => 'Ricardo Palma',
            'country' => 'Perú',
            'district' => 'Miraflores',
            'address' => 'Av. Angamos Este 1551',
            'reason' => 'Actualización anual R.D. 045',
        ])
        ->assertSessionHasNoErrors();

    $audit = InstitutionalAudit::where('action', 'UPDATE_INSTITUTION')->latest('id')->firstOrFail();
    expect($audit->new_values['district'] ?? null)->toBe('MIRAFLORES')
        ->and($audit->reason)->toBe('ACTUALIZACIÓN ANUAL R.D. 045');

    $cardData = app(StudentCardService::class)->getCardData($student);
    expect($cardData['institution_name'])->toBe('I.E. EMBLEMÁTICA RICARDO PALMA')
        ->and($cardData['institution_short_name'])->toBe('RICARDO PALMA');

    // User with only institutional.settings.view can view settings but cannot update
    $viewerOnly = User::factory()->create([
        'role' => 'inspector',
    ]);
    grantMembership($viewerOnly, $this->institution, 'assistant');
    DB::table('institution_user')
        ->where('user_id', $viewerOnly->id)
        ->where('institution_id', $this->institution->id)
        ->update(['permissions' => json_encode(['institutional.settings.view'])]);

    $this->actingAs($viewerOnly)
        ->get(route('institutional.settings.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('institutional/Settings')
            ->where('canManage', false)
        );

    $this->actingAs($viewerOnly)
        ->post(route('institutional.settings.update'), [
            'name' => 'Intento Bloqueado',
            'country' => 'Perú',
            'address' => 'Dirección X',
        ])
        ->assertForbidden();
});

test('enforces active parent hierarchy, prevents physical room double-booking in overlapping shifts, and exposes modal student roster', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $inactiveLevel = EducationalLevel::create([
        'name' => 'Nivel Suspendido',
        'code' => 'NIV-SUSP',
        'is_active' => false,
    ]);
    $inactiveLevel->forceFill(['institution_id' => $this->institution->id])->save();

    $inactiveGrade = Grade::create([
        'educational_level_id' => $this->level->id,
        'name' => 'Grado Suspendido',
        'code' => 'GRD-SUSP',
        'display_order' => 90,
        'is_active' => false,
    ]);
    $inactiveGrade->forceFill(['institution_id' => $this->institution->id])->save();

    $inactiveShift = SchoolShift::create([
        'name' => 'Turno Suspendido',
        'code' => 'SHF-SUSP',
        'start_time' => '18:00:00',
        'end_time' => '21:00:00',
        'is_active' => false,
    ]);
    $inactiveShift->forceFill(['institution_id' => $this->institution->id])->save();

    // 1. Cannot create active classroom in inactive level, inactive grade, or inactive shift
    $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $inactiveLevel->id,
        'grade' => '1.º Grado',
        'section' => 'A',
        'is_active' => true,
    ])->assertSessionHasErrors(['section']);

    $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $this->level->id,
        'grade_id' => $inactiveGrade->id,
        'grade' => $inactiveGrade->name,
        'section' => 'A',
        'is_active' => true,
    ])->assertSessionHasErrors(['section']);

    $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $inactiveShift->id,
        'grade' => '1.º Grado',
        'section' => 'A',
        'is_active' => true,
    ])->assertSessionHasErrors(['section']);

    // 2. Physical room code B-101 cannot be double-booked in the same/overlapping shift,
    //    but CAN be shared across non-overlapping consecutive shifts (Mañana 07:30-13:30 & Tarde 13:30-18:30)
    $afternoonShift = SchoolShift::create([
        'name' => 'Tarde Regular',
        'code' => 'TAR-REG',
        'start_time' => '13:30:00',
        'end_time' => '18:30:00',
        'is_active' => true,
    ]);
    $afternoonShift->forceFill(['institution_id' => $this->institution->id])->save();

    $overlappingShift = SchoolShift::create([
        'name' => 'Jornada Extendida',
        'code' => 'JORN-EXT',
        'start_time' => '12:00:00',
        'end_time' => '16:30:00',
        'is_active' => true,
    ]);
    $overlappingShift->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $this->shift->id,
        'grade' => '1.º Grado',
        'section' => 'A',
        'code' => 'B-101',
        'capacity' => 25,
    ])->assertSessionHasNoErrors();

    // Same shift with same room B-101 fails with code error
    $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $this->shift->id,
        'grade' => '2.º Grado',
        'section' => 'A',
        'code' => 'b-101',
        'capacity' => 25,
    ])->assertSessionHasErrors(['code']);

    // Overlapping shift (12:00-16:30 vs 07:30-13:30) with same room B-101 fails
    $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $overlappingShift->id,
        'grade' => '2.º Grado',
        'section' => 'B',
        'code' => 'B-101',
        'capacity' => 25,
    ])->assertSessionHasErrors(['code']);

    // Non-overlapping afternoon shift (13:30-18:30) sharing room B-101 succeeds
    $this->actingAs($this->director)->post(route('institutional.classrooms.store'), [
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $afternoonShift->id,
        'grade' => '1.º Grado',
        'section' => 'C',
        'code' => 'B-101',
        'capacity' => 25,
    ])->assertSessionHasNoErrors();

    // 3. Modal payload exposes sorted enrolled students and read-only RBAC flag
    $year = SchoolYear::create([
        'name' => '2026',
        'code' => '2026',
        'starts_at' => '2026-03-01',
        'ends_at' => '2026-12-20',
        'status' => SchoolYearStatus::ACTIVE,
        'is_current' => true,
        'is_active' => true,
    ]);
    $year->forceFill(['institution_id' => $this->institution->id])->save();

    $morningRoom = Classroom::where('code', 'B-101')->where('school_shift_id', $this->shift->id)->firstOrFail();

    $studentZ = Student::create([
        'code' => 'EST-Z01',
        'first_name' => 'Mateo',
        'last_name' => 'Zevallos',
        'status' => StudentStatus::Active,
    ]);
    $studentZ->forceFill(['institution_id' => $this->institution->id])->save();

    $studentA = Student::create([
        'code' => 'EST-A01',
        'first_name' => 'Sofía',
        'last_name' => 'Alvarez',
        'status' => StudentStatus::Active,
    ]);
    $studentA->forceFill(['institution_id' => $this->institution->id])->save();

    $enrollmentZ = StudentEnrollment::create([
        'student_id' => $studentZ->id,
        'classroom_id' => $morningRoom->id,
        'school_year_id' => $year->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => '2026-03-01',
    ]);
    $enrollmentZ->forceFill(['institution_id' => $this->institution->id])->save();

    $enrollmentA = StudentEnrollment::create([
        'student_id' => $studentA->id,
        'classroom_id' => $morningRoom->id,
        'school_year_id' => $year->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => '2026-03-01',
    ]);
    $enrollmentA->forceFill(['institution_id' => $this->institution->id])->save();

    $viewerOnly = User::factory()->create([
        'role' => 'inspector',
        'permissions' => ['institution.view'],
    ]);
    grantMembership($viewerOnly, $this->institution, 'assistant');
    DB::table('institution_user')
        ->where('institution_id', $this->institution->id)
        ->where('user_id', $viewerOnly->id)
        ->update(['permissions' => json_encode(['institutional.classrooms.view'])]);

    $this->actingAs($viewerOnly)
        ->get(route('institutional.structure.classrooms'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('canManage', false)
            ->where("classroomStudents.{$morningRoom->id}.0.last_name", 'ALVAREZ')
            ->where("classroomStudents.{$morningRoom->id}.1.last_name", 'ZEVALLOS')
        );
});

test('enforces classroom capacity and active state during direct student creation and multi-shift spreadsheet import', function () {
    $year = SchoolYear::create([
        'name' => '2026',
        'code' => '2026',
        'starts_at' => '2026-03-01',
        'ends_at' => '2026-12-20',
        'status' => SchoolYearStatus::ACTIVE,
        'is_current' => true,
        'is_active' => true,
    ]);

    $afternoonShift = SchoolShift::create([
        'name' => 'Tarde',
        'code' => 'TAR-IMP',
        'start_time' => '13:30:00',
        'end_time' => '18:30:00',
        'is_active' => true,
    ]);

    $limitedRoom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $this->shift->id,
        'grade' => '1.º Grado',
        'section' => 'A',
        'capacity' => 1,
        'is_active' => true,
    ]);

    $afternoonRoom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $afternoonShift->id,
        'grade' => '1.º Grado',
        'section' => 'A',
        'capacity' => 30,
        'is_active' => true,
    ]);

    $inactiveRoom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $this->shift->id,
        'grade' => '1.º Grado',
        'section' => 'INACT',
        'capacity' => 30,
        'is_active' => false,
    ]);

    grantMembership($this->admin, $this->institution, 'assistant');
    DB::table('institution_user')
        ->where('user_id', $this->admin->id)
        ->where('institution_id', $this->institution->id)
        ->update(['permissions' => json_encode(['students.create', 'students.import'])]);
    foreach ([$this->level, $this->shift, $year, $afternoonShift, $limitedRoom, $afternoonRoom, $inactiveRoom] as $fixture) {
        $fixture->forceFill(['institution_id' => $this->institution->id])->save();
    }

    // 1. Direct student creation into inactive classroom fails atomically (no orphan student created)
    $this->actingAs($this->admin)
        ->post(route('students.store'), [
            'code' => 'ALU-INACT-FAIL',
            'first_name' => 'Pedro',
            'last_name' => 'Castillo',
            'classroom_id' => $inactiveRoom->id,
            'school_year_id' => $year->id,
        ])
        ->assertSessionHasErrors(['classroom_id']);

    $this->assertDatabaseMissing('students', ['code' => 'ALU-INACT-FAIL']);

    // 2. First student fills capacity=1; second student into same room fails atomically
    $this->actingAs($this->admin)
        ->post(route('students.store'), [
            'code' => 'ALU-CAP-OK',
            'first_name' => 'Elena',
            'last_name' => 'Quispe',
            'classroom_id' => $limitedRoom->id,
            'school_year_id' => $year->id,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->post(route('students.store'), [
            'code' => 'ALU-CAP-OVER',
            'first_name' => 'Jorge',
            'last_name' => 'Mendoza',
            'classroom_id' => $limitedRoom->id,
            'school_year_id' => $year->id,
        ])
        ->assertSessionHasErrors(['classroom_id']);

    $this->assertDatabaseMissing('students', ['code' => 'ALU-CAP-OVER']);

    // 3. Spreadsheet import disambiguates multi-shift sections via 'turno' and flags full/ambiguous rows in preview
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([
        ['codigo', 'nombres', 'apellidos', 'nivel', 'grado', 'seccion', 'turno', 'anio_escolar'],
        ['IMP-AMBIG', 'Ana', 'Ambigua', 'Primaria', '1.º Grado', 'A', '', '2026'], // Ambiguous: Mañana and Tarde both exist
        ['IMP-FULL', 'Luis', 'Sin Cupo', 'Primaria', '1.º Grado', 'A', 'Mañana', '2026'], // Full: Mañana already at 1/1
        ['IMP-TARDE', 'Carla', 'Turno Tarde', 'Primaria', '1.º Grado', 'A', 'Tarde', '2026'], // Valid: Tarde has 30 seats
    ]);

    $tempFile = tempnam(sys_get_temp_dir(), 'cls_imp_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tempFile);
    $uploaded = new UploadedFile($tempFile, 'secciones_turnos.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    $preview = $this->actingAs($this->admin)
        ->post(route('students.import.preview'), ['file' => $uploaded])
        ->assertOk()
        ->json();

    expect($preview['valid_rows_count'])->toBe(1)
        ->and($preview['error_rows_count'])->toBe(2)
        ->and($preview['preview_rows'][2]['classroom_id'])->toBe($afternoonRoom->id);

    $this->actingAs($this->admin)
        ->postJson(route('students.import.confirm'), [
            'temp_path' => $preview['temp_path'],
            'original_filename' => 'secciones_turnos.xlsx',
        ])
        ->assertOk();

    $importedStudent = Student::where('code', 'IMP-TARDE')->firstOrFail();
    expect($importedStudent->currentEnrollment?->classroom_id)->toBe($afternoonRoom->id);

    @unlink($tempFile);
});

test('authorized user can open standalone classroom create and edit pages with context and authorization enforced', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $grade = Grade::firstOrCreate(
        ['educational_level_id' => $this->level->id, 'code' => 'STD-1'],
        ['name' => '1.º Grado', 'display_order' => 1]
    );
    $grade->forceFill(['institution_id' => $this->institution->id])->save();

    $classroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'grade_id' => $grade->id,
        'school_shift_id' => $this->shift->id,
        'grade' => $grade->name,
        'section' => 'A',
        'capacity' => 28,
        'is_active' => true,
    ]);
    $classroom->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)
        ->get(route('institutional.structure.classrooms.create', [
            'level_id' => $this->level->id,
            'grade_id' => $grade->id,
            'grade' => $grade->name,
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('institutional/structure/classrooms/Create')
            ->where('initialDefaults.level_id', $this->level->id)
            ->where('initialDefaults.grade_id', $grade->id)
            ->where('initialDefaults.grade', '1.º GRADO')
            ->has('levels')
            ->has('grades')
            ->has('shifts')
        );

    $this->actingAs($this->director)
        ->get(route('institutional.structure.classrooms.edit', $classroom))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('institutional/structure/classrooms/Edit')
            ->where('classroom.id', $classroom->id)
            ->where('classroom.section', 'A')
            ->has('classroomStudents')
        );

    $viewerOnly = User::factory()->create([
        'role' => 'inspector',
        'permissions' => ['institution.view'],
    ]);
    grantMembership($viewerOnly, $this->institution, 'assistant');
    DB::table('institution_user')
        ->where('institution_id', $this->institution->id)
        ->where('user_id', $viewerOnly->id)
        ->update(['permissions' => json_encode(['institutional.classrooms.view'])]);

    $this->actingAs($viewerOnly)
        ->get(route('institutional.structure.classrooms.create'))
        ->assertForbidden();

    $this->actingAs($viewerOnly)
        ->get(route('institutional.structure.classrooms.edit', $classroom))
        ->assertForbidden();
});

test('classroom create and edit redirects honor save_and_new and inline modes', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $grade = Grade::firstOrCreate(
        ['educational_level_id' => $this->level->id, 'code' => 'REDIR-1'],
        ['name' => '2.º Grado', 'display_order' => 2]
    );
    $grade->forceFill(['institution_id' => $this->institution->id])->save();

    // save_and_new redirects back to create with next section label
    $this->actingAs($this->director)
        ->post(route('institutional.classrooms.store'), [
            'educational_level_id' => $this->level->id,
            'grade_id' => $grade->id,
            'school_shift_id' => $this->shift->id,
            'grade' => $grade->name,
            'section' => 'A',
            'capacity' => 30,
            'save_and_new' => true,
        ])
        ->assertRedirect(route('institutional.structure.classrooms.create', [
            'level_id' => $this->level->id,
            'grade_id' => $grade->id,
            'grade' => '2.º GRADO',
            'shift_id' => $this->shift->id,
            'capacity' => 30,
            'section' => 'B',
        ]));

    // Normal save redirects to classrooms list (even if grade string is omitted when grade_id is provided)
    $this->actingAs($this->director)
        ->post(route('institutional.classrooms.store'), [
            'educational_level_id' => $this->level->id,
            'grade_id' => $grade->id,
            'school_shift_id' => $this->shift->id,
            'grade' => '',
            'section' => 'B',
            'capacity' => 30,
            'tutor' => 'Prof. Juan Pérez',
            'co_tutor' => 'Prof. María López',
        ])
        ->assertRedirect(route('institutional.structure.classrooms'));

    $classroom = Classroom::where('grade_id', $grade->id)->where('section', 'B')->firstOrFail();
    expect($classroom->tutor)->toBe('PROF. JUAN PÉREZ')
        ->and($classroom->co_tutor)->toBe('PROF. MARÍA LÓPEZ');

    // Standalone edit redirects to classrooms list
    $this->actingAs($this->director)
        ->put(route('institutional.classrooms.update', $classroom), [
            'educational_level_id' => $this->level->id,
            'grade_id' => $grade->id,
            'school_shift_id' => $this->shift->id,
            'grade' => $grade->name,
            'section' => 'B',
            'capacity' => 32,
            'tutor' => 'Prof. Ana Torres',
            'co_tutor' => 'Prof. Carlos Ruiz',
        ])
        ->assertRedirect(route('institutional.structure.classrooms'));

    expect($classroom->fresh()->capacity)->toBe(32)
        ->and($classroom->fresh()->tutor)->toBe('PROF. ANA TORRES')
        ->and($classroom->fresh()->co_tutor)->toBe('PROF. CARLOS RUIZ');
});

test('classroom can be created in enrolling status and closed status syncs is_active', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)
        ->post(route('institutional.classrooms.store'), [
            'educational_level_id' => $this->level->id,
            'school_shift_id' => $this->shift->id,
            'grade' => 'GRADO MATRICULA',
            'section' => 'M',
            'capacity' => 25,
            'status' => 'ENROLLING',
        ])
        ->assertRedirect(route('institutional.structure.classrooms'));

    $classroom = Classroom::where('section', 'M')->where('grade', 'GRADO MATRICULA')->firstOrFail();
    expect($classroom->status)->toBe('ENROLLING')
        ->and($classroom->is_active)->toBeTrue();

    $this->actingAs($this->director)
        ->put(route('institutional.classrooms.update', $classroom), [
            'educational_level_id' => $this->level->id,
            'school_shift_id' => $this->shift->id,
            'grade' => 'GRADO MATRICULA',
            'section' => 'M',
            'capacity' => 25,
            'status' => 'CLOSED',
        ])
        ->assertRedirect(route('institutional.structure.classrooms'));

    expect($classroom->fresh()->status)->toBe('CLOSED')
        ->and($classroom->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->director)
        ->post(route('institutional.classrooms.store'), [
            'educational_level_id' => $this->level->id,
            'grade' => 'GRADO MATRICULA',
            'section' => 'N',
            'status' => 'INVALID',
        ])
        ->assertSessionHasErrors(['status']);
});

test('classroom create and edit assign, sync, and transfer students via student_ids', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $schoolYear = SchoolYear::firstOrCreate(
        ['is_current' => true],
        [
            'name' => '2026',
            'starts_at' => '2026-03-01',
            'ends_at' => '2026-12-20',
            'status' => SchoolYearStatus::ACTIVE,
            'is_active' => true,
        ]
    );
    $schoolYear->forceFill(['institution_id' => $this->institution->id])->save();

    $studentA = Student::create([
        'code' => 'EST-SYNC-001',
        'document_number' => '70112233',
        'first_name' => 'Lucia',
        'last_name' => 'Alvarez',
        'birth_date' => '2018-05-10',
        'status' => 'ACTIVE',
    ]);
    $studentA->forceFill(['institution_id' => $this->institution->id])->save();

    $studentB = Student::create([
        'code' => 'EST-SYNC-002',
        'document_number' => '70112234',
        'first_name' => 'Mateo',
        'last_name' => 'Zapata',
        'birth_date' => '2018-08-20',
        'status' => 'ACTIVE',
    ]);
    $studentB->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)
        ->get(route('institutional.structure.classrooms.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('institutional/structure/classrooms/Create')
            ->has('availableStudents')
        );

    // Create classroom with studentA assigned
    $this->actingAs($this->director)
        ->post(route('institutional.classrooms.store'), [
            'educational_level_id' => $this->level->id,
            'school_shift_id' => $this->shift->id,
            'grade' => 'GRADO ALUMNOS',
            'section' => 'A',
            'capacity' => 2,
            'student_ids' => [$studentA->id],
        ])
        ->assertRedirect(route('institutional.structure.classrooms'));

    $classroom = Classroom::where('grade', 'GRADO ALUMNOS')->where('section', 'A')->firstOrFail();

    expect(StudentEnrollment::where('classroom_id', $classroom->id)
        ->where('school_year_id', $schoolYear->id)
        ->where('student_id', $studentA->id)
        ->where('status', 'ACTIVE')
        ->exists())->toBeTrue();

    // Update classroom: remove studentA and add studentB
    $this->actingAs($this->director)
        ->put(route('institutional.classrooms.update', $classroom), [
            'educational_level_id' => $this->level->id,
            'school_shift_id' => $this->shift->id,
            'grade' => 'GRADO ALUMNOS',
            'section' => 'A',
            'capacity' => 2,
            'student_ids' => [$studentB->id],
        ])
        ->assertRedirect(route('institutional.structure.classrooms'));

    expect(StudentEnrollment::where('classroom_id', $classroom->id)
        ->where('school_year_id', $schoolYear->id)
        ->where('student_id', $studentA->id)
        ->where('status', 'WITHDRAWN')
        ->exists())->toBeTrue()
        ->and(StudentEnrollment::where('classroom_id', $classroom->id)
            ->where('school_year_id', $schoolYear->id)
            ->where('student_id', $studentB->id)
            ->where('status', 'ACTIVE')
            ->exists())->toBeTrue();

    // Create another classroom and transfer studentB into it
    $this->actingAs($this->director)
        ->post(route('institutional.classrooms.store'), [
            'educational_level_id' => $this->level->id,
            'school_shift_id' => $this->shift->id,
            'grade' => 'GRADO ALUMNOS',
            'section' => 'B',
            'capacity' => 1,
            'student_ids' => [$studentB->id],
        ])
        ->assertRedirect(route('institutional.structure.classrooms'));

    $classroomB = Classroom::where('grade', 'GRADO ALUMNOS')->where('section', 'B')->firstOrFail();

    expect(StudentEnrollment::where('classroom_id', $classroom->id)
        ->where('school_year_id', $schoolYear->id)
        ->where('student_id', $studentB->id)
        ->where('status', 'TRANSFERRED')
        ->exists())->toBeTrue()
        ->and(StudentEnrollment::where('classroom_id', $classroomB->id)
            ->where('school_year_id', $schoolYear->id)
            ->where('student_id', $studentB->id)
            ->where('status', 'ACTIVE')
            ->exists())->toBeTrue();

    // Exceeding capacity is rejected
    $this->actingAs($this->director)
        ->post(route('institutional.classrooms.store'), [
            'educational_level_id' => $this->level->id,
            'school_shift_id' => $this->shift->id,
            'grade' => 'GRADO ALUMNOS',
            'section' => 'C',
            'capacity' => 1,
            'student_ids' => [$studentA->id, $studentB->id],
        ])
        ->assertSessionHasErrors(['error']);
});

test('classroom persists and updates weekly schedule blocks', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $schedule = [
        [
            'kind' => 'class',
            'start_time' => '08:00',
            'end_time' => '08:45',
            'cells' => [
                ['area' => 'MATEMÁTICA', 'teacher' => 'PROF. JUAN', 'color' => 'amber'],
                ['area' => 'COMUNICACIÓN', 'teacher' => 'PROF. ANA', 'color' => 'plum'],
                ['area' => 'MATEMÁTICA', 'teacher' => 'PROF. JUAN', 'color' => 'amber'],
                ['area' => 'CIENCIA Y TECNOL.', 'teacher' => 'PROF. LUIS', 'color' => 'emerald'],
                ['area' => 'INGLÉS', 'teacher' => 'PROF. ROSA', 'color' => 'sky'],
            ],
        ],
        [
            'kind' => 'break',
            'start_time' => '08:45',
            'end_time' => '09:00',
            'title' => 'RECREO ESCOLAR',
        ],
    ];

    $this->actingAs($this->director)
        ->post(route('institutional.classrooms.store'), [
            'educational_level_id' => $this->level->id,
            'school_shift_id' => $this->shift->id,
            'grade' => 'GRADO HORARIO',
            'section' => 'H',
            'capacity' => 25,
            'schedule' => $schedule,
        ])
        ->assertRedirect(route('institutional.structure.classrooms'));

    $classroom = Classroom::where('grade', 'GRADO HORARIO')->where('section', 'H')->firstOrFail();

    expect($classroom->schedule)->toBeArray()
        ->and($classroom->schedule)->toHaveCount(2)
        ->and($classroom->schedule[0]['cells'][0]['area'])->toBe('MATEMÁTICA')
        ->and($classroom->schedule[1]['title'])->toBe('RECREO ESCOLAR');

    $updatedSchedule = [
        [
            'kind' => 'class',
            'start_time' => '08:00',
            'end_time' => '08:45',
            'cells' => [
                ['area' => 'ARTE Y CULTURA', 'teacher' => 'PROF. CARLOS', 'color' => 'slate'],
                ['area' => '', 'teacher' => '', 'color' => 'slate'],
                ['area' => '', 'teacher' => '', 'color' => 'slate'],
                ['area' => '', 'teacher' => '', 'color' => 'slate'],
                ['area' => '', 'teacher' => '', 'color' => 'slate'],
            ],
        ],
    ];

    $this->actingAs($this->director)
        ->put(route('institutional.classrooms.update', $classroom), [
            'educational_level_id' => $this->level->id,
            'school_shift_id' => $this->shift->id,
            'grade' => 'GRADO HORARIO',
            'section' => 'H',
            'capacity' => 25,
            'schedule' => $updatedSchedule,
        ])
        ->assertRedirect(route('institutional.structure.classrooms'));

    expect($classroom->fresh()->schedule)->toHaveCount(1)
        ->and($classroom->fresh()->schedule[0]['cells'][0]['area'])->toBe('ARTE Y CULTURA');
});

test('institutional teachers directory supports listing, creation, update, and deletion', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)
        ->get(route('institutional.teachers.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('institutional/Teachers')
            ->has('teachers')
            ->has('levels')
            ->has('shifts')
        );

    $this->actingAs($this->director)
        ->get(route('institutional.teachers.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('institutional/teachers/Create')
            ->has('levels')
            ->has('shifts')
            ->has('classrooms')
            ->has('suggestedCode')
        );

    $this->actingAs($this->director)
        ->post(route('institutional.teachers.store'), [
            'document_type' => 'DNI',
            'document_number' => '45678901',
            'plaza_code' => 'PLZ-UGEL03-88912',
            'title' => 'Lic.',
            'first_name' => 'María Elena',
            'last_name' => 'Quispe Ramos',
            'specialty' => 'Matemática',
            'sub_specialty' => 'Geometría y Razonamiento',
            'tutor_classroom' => '3° Sec "A"',
            'assigned_sections' => ['1°A', '2°B'],
            'weekly_hours' => 30,
            'max_weekly_hours' => 30,
            'non_teaching_hours' => 6,
            'cppe_number' => 'CPPe-084512',
            'cppe_enabled' => true,
            'educational_level_id' => $this->level->id,
            'school_shift_id' => $this->shift->id,
            'contract_type' => 'NOMBRADO',
            'phone' => '987654321',
            'email' => 'Maria.Quispe@Colegio.edu.pe',
            'status' => 'ACTIVE',
            'workflow_stage' => 'DRAFT',
            'siagie_status' => 'VALIDATED',
        ])
        ->assertRedirect(route('institutional.teachers.index'));

    $teacher = Teacher::where('document_number', '45678901')->firstOrFail();

    expect($teacher->code)->toStartWith('ESC-')
        ->and($teacher->plaza_code)->toBe('PLZ-UGEL03-88912')
        ->and($teacher->cppe_number)->toBe('CPPE-084512')
        ->and($teacher->workflow_stage)->toBe('DRAFT')
        ->and($teacher->last_name)->toBe('QUISPE RAMOS')
        ->and($teacher->first_name)->toBe('MARÍA ELENA')
        ->and($teacher->tutor_classroom)->toBe('3° SEC "A"')
        ->and($teacher->assigned_sections)->toBe(['1°A', '2°B'])
        ->and($teacher->weekly_hours)->toBe(30)
        ->and($teacher->email)->toBe('maria.quispe@colegio.edu.pe')
        ->and($teacher->contract_type)->toBe('NOMBRADO');

    $this->actingAs($this->director)
        ->get(route('institutional.teachers.edit', $teacher))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('institutional/teachers/Edit')
            ->where('teacher.id', $teacher->id)
        );

    $this->actingAs($this->director)
        ->put(route('institutional.teachers.update', $teacher), [
            'code' => $teacher->code,
            'document_type' => 'DNI',
            'document_number' => '45678901',
            'title' => 'Mag.',
            'first_name' => 'María Elena',
            'last_name' => 'Quispe Ramos',
            'specialty' => 'Comunicación',
            'weekly_hours' => 32,
            'max_weekly_hours' => 30,
            'educational_level_id' => $this->level->id,
            'school_shift_id' => $this->shift->id,
            'contract_type' => 'CONTRATADO',
            'status' => 'ON_LEAVE',
            'siagie_status' => 'SYNCING',
        ])
        ->assertRedirect(route('institutional.teachers.index'));

    expect($teacher->fresh()->specialty)->toBe('COMUNICACIÓN')
        ->and($teacher->fresh()->weekly_hours)->toBe(32)
        ->and($teacher->fresh()->siagie_status)->toBe('SYNCING')
        ->and($teacher->fresh()->status)->toBe('ON_LEAVE')
        ->and($teacher->fresh()->contract_type)->toBe('CONTRATADO');

    $this->actingAs($this->director)
        ->delete(route('institutional.teachers.destroy', $teacher))
        ->assertRedirect();

    expect($teacher->fresh()->trashed())->toBeTrue();
});

test('institutional teachers enforce business rules for soft-delete uniqueness, tutoría sync, document format, and load recalculation', function () {
    grantMembership($this->director, $this->institution);
    $this->level->forceFill(['institution_id' => $this->institution->id])->save();
    $this->shift->forceFill(['institution_id' => $this->institution->id])->save();

    $classroomA = Classroom::create([
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $this->shift->id,
        'grade' => '3RO',
        'section' => 'A',
        'capacity' => 30,
        'is_active' => true,
        'status' => 'ACTIVE',
    ]);

    $classroomB = Classroom::create([
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $this->shift->id,
        'grade' => '4TO',
        'section' => 'B',
        'capacity' => 30,
        'is_active' => true,
        'status' => 'ACTIVE',
    ]);

    $classroomA->forceFill(['institution_id' => $this->institution->id])->save();
    $classroomB->forceFill(['institution_id' => $this->institution->id])->save();

    // 1. Invalid DNI format is rejected
    $this->actingAs($this->director)
        ->post(route('institutional.teachers.store'), [
            'document_type' => 'DNI',
            'document_number' => '1234',
            'first_name' => 'Carlos',
            'last_name' => 'Mendoza',
            'contract_type' => 'CONTRATADO',
            'status' => 'ACTIVE',
        ])
        ->assertSessionHasErrors('document_number');

    // 2. Create teacher with tutor_classroom_id, teaching_assignments, and profile_data
    $this->actingAs($this->director)
        ->post(route('institutional.teachers.store'), [
            'document_type' => 'DNI',
            'document_number' => '41234567',
            'title' => 'Mag.',
            'first_name' => 'Carlos Alberto',
            'last_name' => 'Mendoza Ramos',
            'specialty' => 'Matemática',
            'tutor_classroom_id' => $classroomA->id,
            'teaching_assignments' => [
                [
                    'classroom_id' => $classroomA->id,
                    'section_label' => '3RO SEC - SECCIÓN A',
                    'area' => 'álgebra',
                    'hours' => 6,
                    'shift' => 'mañana',
                    'room' => 'pab. b - 201',
                ],
                [
                    'classroom_id' => $classroomB->id,
                    'section_label' => '4TO SEC - SECCIÓN B',
                    'area' => 'geometría',
                    'hours' => 8,
                    'shift' => 'mañana',
                    'room' => 'pab. b - 202',
                ],
            ],
            'weekly_hours' => 50, // Must be recalculated to 14 by backend
            'max_weekly_hours' => 30,
            'educational_level_id' => $this->level->id,
            'school_shift_id' => $this->shift->id,
            'contract_type' => 'CONTRATADO',
            'email' => 'Carlos.Mendoza@Colegio.edu.pe',
            'status' => 'ACTIVE',
            'workflow_stage' => 'ACTIVE',
            'siagie_status' => 'PENDING',
            'profile_data' => [
                'address' => 'av. los precursores 452',
                'university' => 'unmsm',
                'graduation_year' => '2015',
                'docs_dni' => true,
            ],
        ])
        ->assertRedirect(route('institutional.teachers.index'));

    $teacher = Teacher::where('document_number', '41234567')->firstOrFail();

    expect($teacher->weekly_hours)->toBe(14)
        ->and($teacher->assigned_sections)->toBe(['3RO A', '4TO B'])
        ->and($teacher->tutor_classroom_id)->toBe($classroomA->id)
        ->and($teacher->profile_data['address'])->toBe('AV. LOS PRECURSORES 452')
        ->and($teacher->profile_data['university'])->toBe('UNMSM')
        ->and($classroomA->fresh()->tutor)->toBe('MAG. CARLOS ALBERTO MENDOZA RAMOS');

    // Eager-loading tutorClassroomModel must preserve string tutor_classroom in Inertia props
    $this->actingAs($this->director)
        ->get(route('institutional.teachers.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('institutional/Teachers')
            ->where('teachers.0.id', $teacher->id)
            ->where('teachers.0.tutor_classroom', $teacher->tutor_classroom)
            ->where('teachers.0.tutor_classroom_model.id', $classroomA->id)
        );

    $this->actingAs($this->director)
        ->get(route('institutional.teachers.edit', $teacher))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('institutional/teachers/Edit')
            ->where('teacher.tutor_classroom', $teacher->tutor_classroom)
            ->where('teacher.tutor_classroom_model.id', $classroomA->id)
        );

    // 3. Another teacher cannot claim the same tutor_classroom_id
    $this->actingAs($this->director)
        ->post(route('institutional.teachers.store'), [
            'document_type' => 'DNI',
            'document_number' => '49876543',
            'first_name' => 'Elena',
            'last_name' => 'Vargas',
            'tutor_classroom_id' => $classroomA->id,
            'contract_type' => 'NOMBRADO',
            'status' => 'ACTIVE',
        ])
        ->assertSessionHasErrors('tutor_classroom_id');

    // 4. Duplicate (classroom_id, area) in teaching_assignments is rejected
    $this->actingAs($this->director)
        ->put(route('institutional.teachers.update', $teacher), [
            'code' => $teacher->code,
            'document_type' => 'DNI',
            'document_number' => '41234567',
            'first_name' => 'Carlos Alberto',
            'last_name' => 'Mendoza Ramos',
            'contract_type' => 'CONTRATADO',
            'status' => 'ACTIVE',
            'teaching_assignments' => [
                ['classroom_id' => $classroomA->id, 'area' => 'ÁLGEBRA', 'hours' => 4],
                ['classroom_id' => $classroomA->id, 'area' => 'álgebra', 'hours' => 4],
            ],
        ])
        ->assertSessionHasErrors('teaching_assignments.1.area');

    // 5. Clearing teaching_assignments resets weekly_hours to 0 and assigned_sections to []
    $this->actingAs($this->director)
        ->put(route('institutional.teachers.update', $teacher), [
            'code' => $teacher->code,
            'document_type' => 'DNI',
            'document_number' => '41234567',
            'first_name' => 'Carlos Alberto',
            'last_name' => 'Mendoza Ramos',
            'tutor_classroom_id' => $classroomB->id,
            'teaching_assignments' => [],
            'weekly_hours' => 14,
            'contract_type' => 'CONTRATADO',
            'status' => 'ACTIVE',
        ])
        ->assertRedirect(route('institutional.teachers.index'));

    expect($teacher->fresh()->weekly_hours)->toBe(0)
        ->and($teacher->fresh()->assigned_sections)->toBe([])
        ->and($classroomA->fresh()->tutor)->toBeNull()
        ->and($classroomB->fresh()->tutor)->toBe('MAG. CARLOS ALBERTO MENDOZA RAMOS');

    // 6. Soft-delete frees classroom tutoría and allows re-registering the same DNI & code
    $oldCode = $teacher->code;
    $this->actingAs($this->director)
        ->delete(route('institutional.teachers.destroy', $teacher))
        ->assertRedirect();

    expect($classroomB->fresh()->tutor)->toBeNull();

    $this->actingAs($this->director)
        ->post(route('institutional.teachers.store'), [
            'code' => $oldCode,
            'document_type' => 'DNI',
            'document_number' => '41234567',
            'first_name' => 'Carlos Alberto',
            'last_name' => 'Mendoza Ramos',
            'tutor_classroom_id' => $classroomB->id,
            'contract_type' => 'CONTRATADO',
            'status' => 'ACTIVE',
        ])
        ->assertRedirect(route('institutional.teachers.index'));

    expect(Teacher::where('document_number', '41234567')->count())->toBe(1);
});

test('educational levels support assigning coordinator from teacher directory or manual fields', function () {
    grantMembership($this->director, $this->institution);

    $coordinator = Teacher::create([
        'code' => 'ESC-990001',
        'document_type' => 'DNI',
        'document_number' => '46781234',
        'title' => 'Mg.',
        'first_name' => 'Patricia',
        'last_name' => 'Ramos Mendoza',
        'specialty' => 'Educación Inicial',
        'email' => 'p.ramos@colegio.edu.pe',
        'contract_type' => 'NOMBRADO',
        'status' => 'ACTIVE',
        'workflow_stage' => 'ACTIVE',
        'siagie_status' => 'VALIDATED',
    ]);
    $coordinator->forceFill(['institution_id' => $this->institution->id])->save();

    $this->actingAs($this->director)
        ->post(route('institutional.levels.store'), [
            'name' => 'Educación Inicial',
            'code' => 'INI',
            'description' => 'Cuna-Jardín Escolarizado',
            'coordinator_teacher_id' => $coordinator->id,
            'is_active' => true,
        ])
        ->assertRedirect();

    $level = EducationalLevel::where('code', 'INI')->firstOrFail();

    expect($level->coordinator_teacher_id)->toBe($coordinator->id)
        ->and($level->coordinator_name)->toBe('MG. PATRICIA RAMOS MENDOZA')
        ->and($level->coordinator_email)->toBe('p.ramos@colegio.edu.pe');

    $this->actingAs($this->director)
        ->get(route('institutional.structure.levels'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('institutional/structure/Levels')
            ->has('teachers')
        );

    $this->actingAs($this->director)
        ->put(route('institutional.levels.update', $level), [
            'name' => 'Educación Inicial',
            'code' => 'INI',
            'description' => 'Cuna-Jardín Escolarizado',
            'coordinator_teacher_id' => null,
            'coordinator_name' => 'Lic. Andrea Quispe R.',
            'coordinator_email' => 'A.Quispe@Colegio.edu.pe',
            'is_active' => true,
        ])
        ->assertRedirect();

    $level->refresh();

    expect($level->coordinator_teacher_id)->toBeNull()
        ->and($level->coordinator_name)->toBe('LIC. ANDREA QUISPE R.')
        ->and($level->coordinator_email)->toBe('a.quispe@colegio.edu.pe');
});
