<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('isolates school years per institution for directors of two different schools', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. COLEGIO A',
        'country' => 'PERU',
        'address' => 'DIR A',
        'is_active' => true,
    ]);

    $instB = Institution::create([
        'name' => 'I.E. COLEGIO B',
        'country' => 'PERU',
        'address' => 'DIR B',
        'is_active' => true,
    ]);

    $yearAId = DB::table('school_years')->insertGetId([
        'institution_id' => $instA->id,
        'name' => '2026',
        'starts_at' => '2026-03-01',
        'ends_at' => '2026-12-20',
        'is_current' => true,
        'status' => 'ACTIVE',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $yearBId = DB::table('school_years')->insertGetId([
        'institution_id' => $instB->id,
        'name' => '2026',
        'starts_at' => '2026-03-02',
        'ends_at' => '2026-12-18',
        'is_current' => true,
        'status' => 'ACTIVE',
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

    $this->actingAs($directorA)
        ->get('/institutional/school-years')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/SchoolYears')
            ->has('years', 1)
            ->where('years.0.id', $yearAId)
            ->where('currentYear.id', $yearAId)
        );

    $this->flushSession();

    $this->actingAs($directorB)
        ->get('/institutional/school-years')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('institutional/SchoolYears')
            ->has('years', 1)
            ->where('years.0.id', $yearBId)
            ->where('currentYear.id', $yearBId)
        );
});

test('forbids access to school years for roles without permission or without membership', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. COLEGIO A',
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

    $this->actingAs($guardian)
        ->get('/institutional/school-years')
        ->assertForbidden();

    $withoutMembership = User::factory()->create();
    $this->actingAs($withoutMembership)
        ->get('/institutional/school-years')
        ->assertForbidden();
});

test('isolates create, update, activate, close, and archive across two institutions and keeps one active year per school', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. CICLO A',
        'country' => 'PERU',
        'address' => 'DIR A',
        'is_active' => true,
    ]);

    $instB = Institution::create([
        'name' => 'I.E. CICLO B',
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

    // 1. Both schools create 2027 with the same name and overlapping dates
    $this->actingAs($directorA)
        ->post('/institutional/school-years', [
            'name' => '2027',
            'code' => 'Y2027',
            'starts_at' => '2027-03-01',
            'ends_at' => '2027-12-20',
        ])
        ->assertRedirect();

    $yearA = DB::table('school_years')->where('institution_id', $instA->id)->where('name', '2027')->first();
    expect($yearA)->not->toBeNull();
    expect(DB::table('school_calendars')->where('school_year_id', $yearA->id)->value('institution_id'))->toBe($instA->id);

    $this->flushSession();

    $this->actingAs($directorB)
        ->post('/institutional/school-years', [
            'name' => '2027',
            'code' => 'Y2027',
            'starts_at' => '2027-03-01',
            'ends_at' => '2027-12-20',
        ])
        ->assertRedirect();

    $yearB = DB::table('school_years')->where('institution_id', $instB->id)->where('name', '2027')->first();
    expect($yearB)->not->toBeNull();
    expect(DB::table('school_calendars')->where('school_year_id', $yearB->id)->value('institution_id'))->toBe($instB->id);

    // 2. Director B cannot update, activate, close, or archive School A's year
    $this->actingAs($directorB)
        ->put("/institutional/school-years/{$yearA->id}", [
            'name' => '2027-HACK',
            'starts_at' => '2027-03-01',
            'ends_at' => '2027-12-20',
        ])
        ->assertNotFound();

    $this->actingAs($directorB)->patch("/institutional/school-years/{$yearA->id}/activate")->assertNotFound();
    $this->actingAs($directorB)->patch("/institutional/school-years/{$yearA->id}/close")->assertNotFound();
    $this->actingAs($directorB)->patch("/institutional/school-years/{$yearA->id}/archive")->assertNotFound();

    // 3. Director A activates 2027; Director B activates 2027 -> both remain active in their own school
    $this->flushSession();
    $this->actingAs($directorA)->patch("/institutional/school-years/{$yearA->id}/activate")->assertRedirect();

    $this->flushSession();
    $this->actingAs($directorB)->patch("/institutional/school-years/{$yearB->id}/activate")->assertRedirect();

    expect((bool) DB::table('school_years')->where('id', $yearA->id)->value('is_current'))->toBeTrue();
    expect((bool) DB::table('school_years')->where('id', $yearB->id)->value('is_current'))->toBeTrue();

    // 4. Director B creates and activates 2028 -> closes B's 2027, leaves A's 2027 untouched
    $this->actingAs($directorB)
        ->post('/institutional/school-years', [
            'name' => '2028',
            'starts_at' => '2028-03-01',
            'ends_at' => '2028-12-20',
        ])
        ->assertRedirect();

    $yearB2028 = DB::table('school_years')->where('institution_id', $instB->id)->where('name', '2028')->first();
    $this->actingAs($directorB)->patch("/institutional/school-years/{$yearB2028->id}/activate")->assertRedirect();

    expect((bool) DB::table('school_years')->where('id', $yearA->id)->value('is_current'))->toBeTrue()
        ->and((bool) DB::table('school_years')->where('id', $yearB->id)->value('is_current'))->toBeFalse()
        ->and(DB::table('school_years')->where('id', $yearB->id)->value('status'))->toBe('CLOSED')
        ->and((bool) DB::table('school_years')->where('id', $yearB2028->id)->value('is_current'))->toBeTrue();

    // 5. Director B edits, closes 2028 and archives 2027
    $this->actingAs($directorB)
        ->put("/institutional/school-years/{$yearB2028->id}", [
            'name' => '2028',
            'code' => 'Y2028-OK',
            'starts_at' => '2028-03-01',
            'ends_at' => '2028-12-20',
        ])
        ->assertRedirect();

    expect(DB::table('school_years')->where('id', $yearB2028->id)->value('code'))->toBe('Y2028-OK');

    $this->actingAs($directorB)->patch("/institutional/school-years/{$yearB2028->id}/close")->assertRedirect();
    expect(DB::table('school_years')->where('id', $yearB2028->id)->value('status'))->toBe('CLOSED');

    $this->actingAs($directorB)->patch("/institutional/school-years/{$yearB->id}/archive")->assertRedirect();
    expect(DB::table('school_years')->where('id', $yearB->id)->value('status'))->toBe('ARCHIVED');
});
