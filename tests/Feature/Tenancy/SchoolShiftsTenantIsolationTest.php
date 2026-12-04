<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('isolates school shifts CRUD and listing between two schools', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. TURNOS A',
        'country' => 'PERU',
        'address' => 'DIR A',
        'is_active' => true,
    ]);

    $instB = Institution::create([
        'name' => 'I.E. TURNOS B',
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

    // 1. Both schools create a shift with the same code (MORNING)
    $this->actingAs($directorA)
        ->post('/institutional/shifts', [
            'name' => 'MAÑANA A',
            'code' => 'MORNING',
            'start_time' => '07:30',
            'end_time' => '13:00',
        ])
        ->assertRedirect();

    $shiftA = DB::table('school_shifts')->where('institution_id', $instA->id)->where('code', 'MORNING')->first();
    expect($shiftA)->not->toBeNull();

    $this->flushSession();

    $this->actingAs($directorB)
        ->post('/institutional/shifts', [
            'name' => 'MAÑANA B',
            'code' => 'MORNING',
            'start_time' => '08:00',
            'end_time' => '13:30',
        ])
        ->assertRedirect();

    $shiftB = DB::table('school_shifts')->where('institution_id', $instB->id)->where('code', 'MORNING')->first();
    expect($shiftB)->not->toBeNull();

    // 2. Listing returns only each school's own shifts
    $this->flushSession();
    $this->actingAs($directorA)
        ->get('/institutional/structure/shifts')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/structure/Shifts')
            ->has('shifts', 1)
            ->where('shifts.0.id', $shiftA->id)
        );

    $this->flushSession();
    $this->actingAs($directorB)
        ->get('/institutional/structure/shifts')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/structure/Shifts')
            ->has('shifts', 1)
            ->where('shifts.0.id', $shiftB->id)
        );

    // 3. Director B cannot update or delete School A's shift
    $this->actingAs($directorB)
        ->put("/institutional/shifts/{$shiftA->id}", [
            'name' => 'HACKED',
            'start_time' => '08:00',
            'end_time' => '13:30',
        ])
        ->assertNotFound();

    $this->actingAs($directorB)
        ->delete("/institutional/shifts/{$shiftA->id}")
        ->assertNotFound();

    expect(DB::table('school_shifts')->where('id', $shiftA->id)->value('name'))->toBe('MAÑANA A');

    // 4. Director B updates and deletes its own shift
    $this->actingAs($directorB)
        ->put("/institutional/shifts/{$shiftB->id}", [
            'name' => 'MAÑANA B ACTUALIZADO',
            'start_time' => '08:00',
            'end_time' => '13:30',
        ])
        ->assertRedirect();

    expect(DB::table('school_shifts')->where('id', $shiftB->id)->value('name'))->toBe('MAÑANA B ACTUALIZADO');

    $this->actingAs($directorB)
        ->delete("/institutional/shifts/{$shiftB->id}")
        ->assertRedirect();

    expect(DB::table('school_shifts')->where('id', $shiftB->id)->exists())->toBeFalse()
        ->and(DB::table('school_shifts')->where('id', $shiftA->id)->exists())->toBeTrue();
});

test('forbids school shifts access for unauthorized roles or users without membership', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. TURNOS A',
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

    $this->actingAs($guardian)->get('/institutional/structure/shifts')->assertForbidden();
    $this->actingAs($guardian)->post('/institutional/shifts', [
        'name' => 'NOCHE',
        'code' => 'NIGHT',
        'start_time' => '18:00',
        'end_time' => '22:00',
    ])->assertForbidden();

    $withoutMembership = User::factory()->create();
    $this->actingAs($withoutMembership)->get('/institutional/structure/shifts')->assertForbidden();
});
