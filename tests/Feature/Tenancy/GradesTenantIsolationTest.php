<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('isolates grades CRUD, level ownership validation, and listing between two schools', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. GRADOS A',
        'country' => 'PERU',
        'address' => 'DIR A',
        'is_active' => true,
    ]);

    $instB = Institution::create([
        'name' => 'I.E. GRADOS B',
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

    // 1. Both schools create grade 1RO / 1P under their own level
    $this->actingAs($directorA)
        ->post('/institutional/grades', [
            'educational_level_id' => $levelAId,
            'name' => '1RO',
            'code' => '1P',
            'display_order' => 1,
        ])
        ->assertRedirect();

    $gradeA = DB::table('grades')->where('institution_id', $instA->id)->where('code', '1P')->first();
    expect($gradeA)->not->toBeNull();

    $this->flushSession();

    // 2. Director B cannot create a grade linked to School A's educational level
    $this->actingAs($directorB)
        ->post('/institutional/grades', [
            'educational_level_id' => $levelAId,
            'name' => '1RO',
            'code' => '1P',
        ])
        ->assertSessionHasErrors('educational_level_id');

    // 3. Director B creates grade 1RO / 1P under School B's level
    $this->actingAs($directorB)
        ->post('/institutional/grades', [
            'educational_level_id' => $levelBId,
            'name' => '1RO',
            'code' => '1P',
            'display_order' => 1,
        ])
        ->assertRedirect();

    $gradeB = DB::table('grades')->where('institution_id', $instB->id)->where('code', '1P')->first();
    expect($gradeB)->not->toBeNull();

    // 4. Listing returns only each school's grades
    $this->flushSession();
    $this->actingAs($directorA)
        ->get('/institutional/structure/grades')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/structure/Grades')
            ->has('levels', 1)
            ->where('levels.0.id', $levelAId)
            ->where('levels.0.grades.0.id', $gradeA->id)
        );

    $this->flushSession();
    $this->actingAs($directorB)
        ->get('/institutional/structure/grades')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/structure/Grades')
            ->has('levels', 1)
            ->where('levels.0.id', $levelBId)
            ->where('levels.0.grades.0.id', $gradeB->id)
        );

    // 5. Director B cannot update or delete School A's grade
    $this->actingAs($directorB)
        ->put("/institutional/grades/{$gradeA->id}", ['name' => 'HACKED'])
        ->assertNotFound();

    $this->actingAs($directorB)
        ->delete("/institutional/grades/{$gradeA->id}")
        ->assertNotFound();

    expect(DB::table('grades')->where('id', $gradeA->id)->value('name'))->toBe('1RO');

    // 6. Director B updates and deletes its own grade
    $this->actingAs($directorB)
        ->put("/institutional/grades/{$gradeB->id}", ['name' => 'PRIMERO B'])
        ->assertRedirect();

    expect(DB::table('grades')->where('id', $gradeB->id)->value('name'))->toBe('PRIMERO B');

    $this->actingAs($directorB)
        ->delete("/institutional/grades/{$gradeB->id}")
        ->assertRedirect();

    expect(DB::table('grades')->where('id', $gradeB->id)->exists())->toBeFalse()
        ->and(DB::table('grades')->where('id', $gradeA->id)->exists())->toBeTrue();
});

test('forbids grades access for unauthorized roles or users without membership', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. GRADOS A',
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

    $this->actingAs($guardian)->get('/institutional/structure/grades')->assertForbidden();

    $withoutMembership = User::factory()->create();
    $this->actingAs($withoutMembership)->get('/institutional/structure/grades')->assertForbidden();
});
