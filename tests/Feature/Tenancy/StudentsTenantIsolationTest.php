<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;

test('student reads, filters and workbook contain only the active school', function (string $base) {
    foreach (['A', 'B'] as $key) {
        $school = Institution::create(['name' => "ESCUELA $key", 'address' => 'DIR', 'country' => 'PERU', 'is_active' => true]);
        $owned = ['institution_id' => $school->id];
        $level = DB::table('educational_levels')->insertGetId($owned + ['name' => "NIVEL $key", 'code' => 'PRI', 'is_active' => true]);
        $room = DB::table('classrooms')->insertGetId($owned + ['educational_level_id' => $level, 'grade' => '1RO', 'section' => 'A', 'is_active' => true]);
        $year = DB::table('school_years')->insertGetId($owned + ['name' => "2026 $key", 'starts_at' => '2026-03-01', 'ends_at' => '2026-12-20', 'is_active' => true]);
        $id = DB::table('students')->insertGetId($owned + ['code' => "EST-$key", 'first_name' => "ALUMNO $key", 'last_name' => 'PRUEBA', 'status' => 'ACTIVE']);
        DB::table('student_enrollments')->insert($owned + ['student_id' => $id, 'school_year_id' => $year, 'classroom_id' => $room, 'enrolled_at' => '2026-03-01', 'status' => 'ACTIVE']);
        $ids[$key] = $id;
    }
    $this->actingAs(User::factory()->create())->get($base)->assertForbidden();
    $viewer = User::factory()->create();
    grantMembership($viewer, $school, 'assistant');
    $this->actingAs($viewer);
    $this->followingRedirects()->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('students.data', 1)->where('students.data.0.id', $ids['B'])
        ->where('students.data.0.current_enrollment.school_year.id', $year)
        ->where('stats.total_students', 1)
        ->has('formData.school_years', 1)->where('formData.school_years.0.id', $year)
        ->has('formData.educational_levels', 1)->where('formData.educational_levels.0.id', $level)
        ->has('formData.educational_levels.0.classrooms', 1)->where('formData.educational_levels.0.classrooms.0.id', $room));
    $this->followingRedirects()->get($base.'?search=EST-A')->assertInertia(fn (Assert $page) => $page->has('students.data', 0));
    $this->get("$base/{$ids['A']}")->assertNotFound();
    $this->get("$base/{$ids['A']}/edit")->assertNotFound();

    $download = $this->get("$base/export")->assertOk();
    $book = IOFactory::load($download->baseResponse->getFile()->getPathname());
    $sheet = $book->getActiveSheet();
    expect($sheet->getHighestDataRow())->toBe(2)
        ->and($sheet->getCell('A2')->getValue())->toBe('EST-B')
        ->and($sheet->getCell('L2')->getValue())->toBe('2026 B');
    $book->disconnectWorksheets();
})->with(['/institutional/students', '/students']);
