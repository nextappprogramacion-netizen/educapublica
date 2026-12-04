<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('isolates educational levels CRUD and listing between two schools', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. NIVELES A',
        'country' => 'PERU',
        'address' => 'DIR A',
        'is_active' => true,
    ]);

    $instB = Institution::create([
        'name' => 'I.E. NIVELES B',
        'country' => 'PERU',
        'address' => 'DIR B',
        'is_active' => true,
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

    // 1. Both schools create a level with the same name and code
    $this->actingAs($directorA)
        ->post('/institutional/levels', [
            'name' => 'PRIMARIA',
            'code' => 'PRI',
            'description' => 'Nivel Primaria A',
        ])
        ->assertRedirect();

    $levelA = DB::table('educational_levels')
        ->where('institution_id', $instA->id)
        ->where('code', 'PRI')
        ->first();
    expect($levelA)->not->toBeNull();

    $this->flushSession();

    $this->actingAs($directorB)
        ->post('/institutional/levels', [
            'name' => 'PRIMARIA',
            'code' => 'PRI',
            'description' => 'Nivel Primaria B',
        ])
        ->assertRedirect();

    $levelB = DB::table('educational_levels')
        ->where('institution_id', $instB->id)
        ->where('code', 'PRI')
        ->first();
    expect($levelB)->not->toBeNull();

    // 2. Listing returns only each school's own levels
    $this->flushSession();
    $this->actingAs($directorA)
        ->get('/institutional/structure/levels')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/structure/Levels')
            ->has('levels', 1)
            ->where('levels.0.id', $levelA->id)
            ->where('institution.name', 'I.E. NIVELES A')
        );

    $this->flushSession();
    $this->actingAs($directorB)
        ->get('/institutional/structure/levels')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/structure/Levels')
            ->has('levels', 1)
            ->where('levels.0.id', $levelB->id)
            ->where('institution.name', 'I.E. NIVELES B')
        );

    // 3. Director B cannot update or delete School A's level
    $this->actingAs($directorB)
        ->put("/institutional/levels/{$levelA->id}", [
            'name' => 'HACKED',
            'code' => 'HCK',
        ])
        ->assertNotFound();

    $this->actingAs($directorB)
        ->delete("/institutional/levels/{$levelA->id}")
        ->assertNotFound();

    expect(DB::table('educational_levels')->where('id', $levelA->id)->value('name'))->toBe('PRIMARIA');

    // 4. Director B can update and delete its own level
    $this->actingAs($directorB)
        ->put("/institutional/levels/{$levelB->id}", [
            'name' => 'PRIMARIA B',
            'code' => 'PRI',
            'description' => 'Actualizado',
        ])
        ->assertRedirect();

    expect(DB::table('educational_levels')->where('id', $levelB->id)->value('name'))->toBe('PRIMARIA B');

    $this->actingAs($directorB)
        ->delete("/institutional/levels/{$levelB->id}")
        ->assertRedirect();

    expect(DB::table('educational_levels')->where('id', $levelB->id)->exists())->toBeFalse()
        ->and(DB::table('educational_levels')->where('id', $levelA->id)->exists())->toBeTrue();
});

test('forbids educational levels access for unauthorized roles or users without membership', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. NIVELES A',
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

    $this->actingAs($guardian)->get('/institutional/structure/levels')->assertForbidden();
    $this->actingAs($guardian)->post('/institutional/levels', ['name' => 'INI', 'code' => 'INI'])->assertForbidden();

    $withoutMembership = User::factory()->create();
    $this->actingAs($withoutMembership)->get('/institutional/structure/levels')->assertForbidden();
});
