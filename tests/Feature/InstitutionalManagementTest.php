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
use App\Modules\InstitutionalManagement\Models\SchoolCalendar;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\InstitutionalManagement\Services\SchoolCalendarService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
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

test('authorized user can view institutional dashboard and settings', function () {
    $response = $this->actingAs($this->director)->get(route('institutional.dashboard'));
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('institutional/Dashboard')
        ->has('institution')
        ->has('metrics')
    );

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
        'name' => 'I.E. Los Laureles de Surco',
        'ruc' => '20501928374',
        'modular_code' => '0981234',
        'district' => 'Santiago de Surco',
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
    expect($shift->name)->toBe('Turno Vespertino Actualizado');
});

/* =========================================================================
   4. CALENDARIO ESCOLAR, FERIADOS Y SERVICIO DE ASISTENCIA
   ========================================================================= */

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
        'title' => 'Aniversario Institucional',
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
        ->and($eventsOnLaborDay->first()->title)->toBe('Día del Trabajo');
});
