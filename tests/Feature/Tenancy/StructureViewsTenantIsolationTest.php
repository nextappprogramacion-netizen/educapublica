<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Controllers\AcademicStructureController;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('structure views isolate data and enforce view and management permissions', function (): void {
    $schools = [];
    foreach (['A', 'B'] as $suffix) {
        $school = Institution::create(['name' => "ESTRUCTURA $suffix", 'country' => 'PERU', 'address' => 'DIR', 'is_active' => true]);
        $level = DB::table('educational_levels')->insertGetId([
            'institution_id' => $school->id, 'name' => 'PRIMARIA', 'code' => 'PRI', 'is_active' => true,
        ]);
        $grade = DB::table('grades')->insertGetId([
            'institution_id' => $school->id, 'educational_level_id' => $level, 'name' => '1RO', 'code' => '1P', 'display_order' => 1, 'is_active' => true,
        ]);
        $shift = DB::table('school_shifts')->insertGetId([
            'institution_id' => $school->id, 'name' => 'MAÑANA', 'code' => 'AM', 'start_time' => '07:30', 'end_time' => '13:00', 'is_active' => true,
        ]);
        $director = User::factory()->create();
        DB::table('institution_user')->insert([
            'institution_id' => $school->id, 'user_id' => $director->id, 'role' => 'director', 'is_active' => true, 'is_default' => true,
        ]);
        $schools[] = compact('school', 'level', 'grade', 'shift', 'director');
    }

    $viewer = User::factory()->create();
    $institutionId = $schools[0]['school']->id;
    DB::table('institution_user')->insert([
        'institution_id' => $institutionId, 'user_id' => $viewer->id, 'role' => 'teacher', 'is_active' => true,
        'is_default' => true, 'permissions' => json_encode(['institutional.structure.view']),
    ]);
    $outsider = User::factory()->create();

    foreach (['rooms' => 'Rooms', 'capacity' => 'Capacity', 'academic-period' => 'AcademicPeriod'] as $route => $component) {
        $url = "/institutional/structure/$route";
        foreach ($schools as $data) {
            $this->flushSession();
            $this->actingAs($data['director'])->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component("institutional/structure/$component")
                ->has('hierarchy', 1)->where('hierarchy.0.id', $data['level'])
                ->has('levels', 1)->where('levels.0.id', $data['level'])
                ->has('grades', 1)->where('grades.0.id', $data['grade'])
                ->has('shifts', 1)->where('shifts.0.id', $data['shift'])
                ->has('allShifts', 1)->where('allShifts.0.id', $data['shift'])
                ->where('canManage', true)
            );
        }

        $this->flushSession();
        $this->actingAs($viewer)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('canManage', false));
        $this->flushSession();
        $this->actingAs($outsider)->get($url)->assertForbidden();
    }

    $this->actingAs($viewer);
    $payload = app(TenantContext::class)->runFor($institutionId, function () use ($institutionId): array {
        $controller = app(AcademicStructureController::class);
        $method = new ReflectionMethod($controller, 'sharedStructurePayload');

        return $method->invoke($controller, $institutionId, true);
    });
    expect($payload['canManage'])->toBeFalse();
});
