<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('isolates classrooms CRUD, cross-tenant parent validation, and listing between two schools', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. AULAS A',
        'country' => 'PERU',
        'address' => 'DIR A',
        'is_active' => true,
    ]);

    $instB = Institution::create([
        'name' => 'I.E. AULAS B',
        'country' => 'PERU',
        'address' => 'DIR B',
        'is_active' => true,
    ]);

    $levelAId = DB::table('educational_levels')->insertGetId([
        'institution_id' => $instA->id,
        'name' => 'PRIMARIA',
        'code' => 'PRI',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $levelBId = DB::table('educational_levels')->insertGetId([
        'institution_id' => $instB->id,
        'name' => 'PRIMARIA',
        'code' => 'PRI',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $gradeAId = DB::table('grades')->insertGetId([
        'institution_id' => $instA->id,
        'educational_level_id' => $levelAId,
        'name' => '1RO',
        'code' => '1P',
        'display_order' => 1,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $gradeBId = DB::table('grades')->insertGetId([
        'institution_id' => $instB->id,
        'educational_level_id' => $levelBId,
        'name' => '1RO',
        'code' => '1P',
        'display_order' => 1,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $shiftAId = DB::table('school_shifts')->insertGetId([
        'institution_id' => $instA->id,
        'name' => 'MAÑANA',
        'code' => 'MORNING',
        'start_time' => '07:30:00',
        'end_time' => '13:00:00',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $shiftBId = DB::table('school_shifts')->insertGetId([
        'institution_id' => $instB->id,
        'name' => 'MAÑANA',
        'code' => 'MORNING',
        'start_time' => '07:30:00',
        'end_time' => '13:00:00',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $directorA = User::factory()->create();
    $directorB = User::factory()->create();

    DB::table('institution_user')->insert([
        [
            'institution_id' => $instA->id,
            'user_id' => $directorA->id,
            'role' => 'director',
            'is_active' => true,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'institution_id' => $instB->id,
            'user_id' => $directorB->id,
            'role' => 'director',
            'is_active' => true,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    // 1. School A creates classroom 1RO A with code A-101
    $this->actingAs($directorA)
        ->post('/institutional/classrooms', [
            'educational_level_id' => $levelAId,
            'grade_id' => $gradeAId,
            'school_shift_id' => $shiftAId,
            'grade' => '1RO',
            'section' => 'A',
            'code' => 'A-101',
            'capacity' => 30,
        ])
        ->assertRedirect();

    $classroomA = DB::table('classrooms')->where('institution_id', $instA->id)->where('section', 'A')->first();
    expect($classroomA)->not->toBeNull()
        ->and((int) $classroomA->capacity)->toBe(30);

    $this->flushSession();

    // 2. School B cannot reference School A's level, grade, or shift
    $this->actingAs($directorB)
        ->post('/institutional/classrooms', [
            'educational_level_id' => $levelAId,
            'grade_id' => $gradeAId,
            'school_shift_id' => $shiftAId,
            'grade' => '1RO',
            'section' => 'A',
            'code' => 'A-101',
            'capacity' => 28,
        ])
        ->assertSessionHasErrors(['educational_level_id', 'grade_id', 'school_shift_id']);

    // 3. School B creates its own 1RO A with the same room code A-101
    $this->actingAs($directorB)
        ->post('/institutional/classrooms', [
            'educational_level_id' => $levelBId,
            'grade_id' => $gradeBId,
            'school_shift_id' => $shiftBId,
            'grade' => '1RO',
            'section' => 'A',
            'code' => 'A-101',
            'capacity' => 28,
        ])
        ->assertRedirect();

    $classroomB = DB::table('classrooms')->where('institution_id', $instB->id)->where('section', 'A')->first();
    expect($classroomB)->not->toBeNull()
        ->and((int) $classroomB->capacity)->toBe(28);

    // 4. Listing returns only each school's own classrooms
    $this->flushSession();
    $this->actingAs($directorA)
        ->get('/institutional/structure/classrooms')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/structure/Classrooms')
            ->has('levels', 1)
            ->where('levels.0.id', $levelAId)
            ->where('levels.0.classrooms.0.id', $classroomA->id)
        );

    $this->flushSession();
    $this->actingAs($directorB)
        ->get('/institutional/structure/classrooms')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/structure/Classrooms')
            ->has('levels', 1)
            ->where('levels.0.id', $levelBId)
            ->where('levels.0.classrooms.0.id', $classroomB->id)
        );

    // 5. Director B cannot edit, update, or delete School A's classroom
    $this->actingAs($directorB)->get("/institutional/structure/classrooms/{$classroomA->id}/edit")->assertNotFound();
    $this->actingAs($directorB)->put("/institutional/classrooms/{$classroomA->id}", [
        'grade' => '1RO',
        'section' => 'Z',
        'capacity' => 25,
    ])->assertNotFound();
    $this->actingAs($directorB)->delete("/institutional/classrooms/{$classroomA->id}")->assertNotFound();

    // 6. Director B updates and deletes its own classroom
    $this->actingAs($directorB)
        ->put("/institutional/classrooms/{$classroomB->id}", [
            'grade' => '1RO',
            'section' => 'B',
            'capacity' => 32,
        ])
        ->assertRedirect();

    expect(DB::table('classrooms')->where('id', $classroomB->id)->value('section'))->toBe('B')
        ->and((int) DB::table('classrooms')->where('id', $classroomB->id)->value('capacity'))->toBe(32);

    $this->actingAs($directorB)
        ->delete("/institutional/classrooms/{$classroomB->id}")
        ->assertRedirect();

    expect(DB::table('classrooms')->where('id', $classroomB->id)->exists())->toBeFalse()
        ->and(DB::table('classrooms')->where('id', $classroomA->id)->exists())->toBeTrue();
});

test('forbids classrooms access for unauthorized roles or users without membership', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. AULAS A',
        'country' => 'PERU',
        'address' => 'DIR A',
        'is_active' => true,
    ]);

    $guardian = User::factory()->create();
    DB::table('institution_user')->insert([
        'institution_id' => $instA->id,
        'user_id' => $guardian->id,
        'role' => 'guardian',
        'is_active' => true,
        'is_default' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($guardian)->get('/institutional/structure/classrooms')->assertForbidden();

    $withoutMembership = User::factory()->create();
    $this->actingAs($withoutMembership)->get('/institutional/structure/classrooms')->assertForbidden();
});
