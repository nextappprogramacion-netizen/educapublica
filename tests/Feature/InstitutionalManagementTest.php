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
use App\Modules\InstitutionalManagement\Services\SchoolCalendarService;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
    $response = $this->actingAs($this->director)->post(route('institutional.school-years.store'), [
        'name' => '2029',
        'starts_at' => '2029-12-01',
        'ends_at' => '2029-03-01', // Invalid: before start date
    ]);

    $response->assertSessionHasErrors(['ends_at']);
});

test('activates a school year transactionally and ensures only one current year', function () {
    $year2026 = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_current' => true, 'is_active' => true]
    );

    $year2027 = SchoolYear::firstOrCreate(
        ['name' => '2027'],
        ['starts_at' => '2027-03-01', 'ends_at' => '2027-12-20', 'is_current' => false, 'is_active' => false]
    );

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
    $grade = Grade::firstOrCreate(
        ['educational_level_id' => $this->level->id, 'code' => 'TEST-G1'],
        ['name' => 'Grado Prueba', 'display_order' => 1]
    );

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
    $grade = Grade::firstOrCreate(
        ['educational_level_id' => $this->level->id, 'code' => 'TEST-DEL'],
        ['name' => 'Grado con Aulas', 'display_order' => 1]
    );

    Classroom::create([
        'educational_level_id' => $this->level->id,
        'grade_id' => $grade->id,
        'grade' => $grade->name,
        'section' => 'X',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->director)->delete(route('institutional.grades.destroy', $grade));
    $response->assertSessionHasErrors(['error']);
    $this->assertDatabaseHas('grades', ['id' => $grade->id]);
});

test('can delete classroom when it has no enrollments', function () {
    $classroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'grade' => '1.º grado',
        'section' => 'W',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->director)->delete(route('institutional.classrooms.destroy', $classroom));
    $response->assertRedirect();
    $this->assertDatabaseMissing('classrooms', ['id' => $classroom->id]);
});

test('prevents deleting classroom when it has enrollments', function () {
    $classroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'grade' => '1.º grado',
        'section' => 'K',
        'is_active' => true,
    ]);

    $year = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_current' => true, 'is_active' => true]
    );

    $student = Student::create([
        'code' => 'ALU-DEL-CLASS-01',
        'first_name' => 'Carlos',
        'last_name' => 'Pérez',
        'status' => StudentStatus::Active,
    ]);

    StudentEnrollment::create([
        'student_id' => $student->id,
        'classroom_id' => $classroom->id,
        'school_year_id' => $year->id,
        'status' => EnrollmentStatus::Active,
        'enrolled_at' => '2026-03-01',
    ]);

    $response = $this->actingAs($this->director)->delete(route('institutional.classrooms.destroy', $classroom));
    $response->assertSessionHasErrors(['error']);
    $this->assertDatabaseHas('classrooms', ['id' => $classroom->id]);
});

test('automatically syncs educational level with grade on classroom creation and update', function () {
    $otherLevel = EducationalLevel::firstOrCreate(
        ['code' => EducationalLevelType::SECONDARY->value],
        ['name' => 'Secundaria', 'is_active' => true]
    );

    $gradeSecondary = Grade::firstOrCreate(
        ['educational_level_id' => $otherLevel->id, 'code' => 'SEC-G1'],
        ['name' => '1.º Secundaria', 'display_order' => 1]
    );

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
    $year = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_current' => true, 'is_active' => true]
    );

    $calendar = SchoolCalendar::firstOrCreate(
        ['school_year_id' => $year->id, 'status' => 'ACTIVE'],
        ['name' => 'Calendario 2026']
    );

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
    $year = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_current' => true, 'is_active' => true]
    );

    $calendar = SchoolCalendar::firstOrCreate(
        ['school_year_id' => $year->id, 'status' => 'ACTIVE'],
        ['name' => 'Calendario 2026']
    );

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
    $year2026 = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'status' => SchoolYearStatus::ACTIVE, 'is_current' => true, 'is_active' => true]
    );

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
    $year = SchoolYear::firstOrCreate(
        ['name' => '2026'],
        ['starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'status' => SchoolYearStatus::ACTIVE, 'is_current' => true, 'is_active' => true]
    );
    $calendar = SchoolCalendar::firstOrCreate(
        ['school_year_id' => $year->id, 'status' => 'ACTIVE'],
        ['name' => 'Calendario 2026']
    );
    SchoolCalendarEvent::create([
        'school_calendar_id' => $calendar->id,
        'title' => 'Clausura',
        'event_type' => SchoolCalendarEventType::SCHOOL_END,
        'scope' => SchoolHolidayScope::INSTITUTIONAL,
        'start_date' => '2026-12-18',
        'end_date' => '2026-12-18',
        'affects_attendance' => false,
        'status' => 'ACTIVE',
    ]);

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
    $grade = Grade::firstOrCreate(
        ['educational_level_id' => $this->level->id, 'code' => 'SYNC-G1'],
        ['name' => 'Grado Inicial Sync', 'display_order' => 20]
    );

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
    Grade::firstOrCreate(
        ['educational_level_id' => $this->level->id, 'code' => 'LVL-PROTECT'],
        ['name' => 'Grado Protegido', 'display_order' => 99]
    );

    $this->actingAs($this->director)
        ->delete(route('institutional.levels.destroy', $this->level))
        ->assertSessionHasErrors(['error']);
});

test('can delete a draft school year without enrollments but cannot delete active year', function () {
    $draftYear = SchoolYear::create([
        'name' => '2029',
        'code' => '2029',
        'starts_at' => '2029-03-01',
        'ends_at' => '2029-12-20',
        'status' => SchoolYearStatus::DRAFT,
        'is_current' => false,
        'is_active' => false,
    ]);

    $calendar = SchoolCalendar::create([
        'school_year_id' => $draftYear->id,
        'name' => 'Calendario 2029',
        'status' => 'ACTIVE',
    ]);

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

    $this->actingAs($this->director)
        ->delete(route('institutional.school-years.destroy', $activeYear))
        ->assertSessionHasErrors(['error']);

    $this->assertDatabaseHas('school_years', ['id' => $activeYear->id]);
});

test('archived school year and its calendar events cannot be modified or deleted', function () {
    $archivedYear = SchoolYear::create([
        'name' => '2022',
        'code' => '2022',
        'starts_at' => '2022-03-01',
        'ends_at' => '2022-12-20',
        'status' => SchoolYearStatus::ARCHIVED,
        'is_current' => false,
        'is_active' => false,
    ]);

    $calendar = SchoolCalendar::create([
        'school_year_id' => $archivedYear->id,
        'name' => 'Calendario 2022',
        'status' => 'ACTIVE',
    ]);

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

    // Cannot update archived school year
    $this->actingAs($this->director)
        ->put(route('institutional.school-years.update', $archivedYear), [
            'name' => '2022 Editado',
            'starts_at' => '2022-03-01',
            'ends_at' => '2022-12-20',
        ])
        ->assertSessionHasErrors(['error']);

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
    $year = SchoolYear::create([
        'name' => '2032',
        'code' => '2032',
        'starts_at' => '2032-03-01',
        'ends_at' => '2032-12-20',
        'status' => SchoolYearStatus::ACTIVE,
        'is_current' => true,
        'is_active' => true,
    ]);

    $gradeA = Grade::create([
        'educational_level_id' => $this->level->id,
        'name' => '1RO CAP',
        'code' => '1CAP',
        'display_order' => 1,
    ]);
    $gradeB = Grade::create([
        'educational_level_id' => $this->level->id,
        'name' => '2DO CAP',
        'code' => '2CAP',
        'display_order' => 2,
    ]);

    $classroom = Classroom::create([
        'educational_level_id' => $this->level->id,
        'grade_id' => $gradeA->id,
        'school_shift_id' => $this->shift->id,
        'grade' => '1RO CAP',
        'section' => 'Z',
        'capacity' => 30,
        'is_active' => true,
    ]);

    for ($i = 1; $i <= 3; $i++) {
        $student = Student::create([
            'code' => "ALU-CAP-0{$i}",
            'first_name' => "Alumno {$i}",
            'last_name' => 'Prueba',
            'status' => StudentStatus::Active,
        ]);

        StudentEnrollment::create([
            'student_id' => $student->id,
            'school_year_id' => $year->id,
            'classroom_id' => $classroom->id,
            'status' => 'ACTIVE',
            'enrolled_at' => now(),
        ]);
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
    $unusedShift = SchoolShift::create([
        'name' => 'Nocturno Test',
        'code' => 'NOCT-TEST',
        'start_time' => '18:00:00',
        'end_time' => '22:00:00',
        'is_active' => true,
    ]);

    $this->actingAs($this->director)
        ->delete(route('institutional.shifts.destroy', $unusedShift))
        ->assertRedirect();

    $this->assertDatabaseMissing('school_shifts', ['id' => $unusedShift->id]);

    // Shift with classroom attached cannot be deleted
    Classroom::create([
        'educational_level_id' => $this->level->id,
        'school_shift_id' => $this->shift->id,
        'grade' => '1RO SHIFT',
        'section' => 'S',
        'capacity' => 25,
        'is_active' => true,
    ]);

    $this->actingAs($this->director)
        ->delete(route('institutional.shifts.destroy', $this->shift))
        ->assertSessionHasErrors(['error']);

    $this->assertDatabaseHas('school_shifts', ['id' => $this->shift->id]);
});

test('enforces strict school year lifecycle transitions for close and archive', function () {
    $draftYear = SchoolYear::create([
        'name' => '2035',
        'code' => '2035',
        'starts_at' => '2035-03-01',
        'ends_at' => '2035-12-20',
        'status' => SchoolYearStatus::DRAFT,
        'is_current' => false,
        'is_active' => false,
    ]);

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
});
