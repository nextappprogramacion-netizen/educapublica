<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Services\InstitutionalAuditService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->schoolA = Institution::create(['name' => 'AUDIT A', 'country' => 'PERU', 'address' => 'DIR A', 'is_active' => true]);
    $this->schoolB = Institution::create(['name' => 'AUDIT B', 'country' => 'PERU', 'address' => 'DIR B', 'is_active' => true]);
});

test('records the institution of each director creating an educational level', function (): void {
    foreach ([$this->schoolA, $this->schoolB] as $school) {
        $director = User::factory()->create();
        DB::table('institution_user')->insert([
            'institution_id' => $school->id,
            'user_id' => $director->id,
            'role' => 'director',
            'is_active' => true,
            'is_default' => true,
        ]);

        $this->flushSession();
        $this->actingAs($director)->post('/institutional/levels', [
            'name' => 'PRIMARIA',
            'code' => 'PRI',
            'is_active' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $level = EducationalLevel::where('institution_id', $school->id)->where('code', 'PRI')->firstOrFail();
        $this->assertDatabaseHas('institutional_audits', [
            'action' => 'CREATE_LEVEL',
            'auditable_type' => EducationalLevel::class,
            'auditable_id' => $level->id,
            'user_id' => $director->id,
            'institution_id' => $school->id,
        ]);
    }
});

test('prefers the institution key then the model attribute then the tenant context', function (): void {
    app(TenantContext::class)->set($this->schoolB->id);
    $this->schoolA->setAttribute('institution_id', $this->schoolB->id);
    $level = (new EducationalLevel)->setAttribute('institution_id', $this->schoolA->id);
    $service = app(InstitutionalAuditService::class);

    foreach ([
        [$this->schoolA, $this->schoolA->id],
        [$level, $this->schoolA->id],
        [new EducationalLevel, $this->schoolB->id],
    ] as [$model, $expectedId]) {
        $audit = $service->log('TEST_PRIORITY', $model);
        $this->assertDatabaseHas('institutional_audits', [
            'id' => $audit->id,
            'institution_id' => $expectedId,
        ]);
    }
});

test('records a null institution and warns without including personal data', function (): void {
    app(TenantContext::class)->clear();
    Log::shouldReceive('warning')->once()->with('Institutional audit recorded without an institution.', [
        'action' => 'TEST_MISSING_INSTITUTION',
        'auditable_type' => User::class,
    ]);

    $user = User::factory()->create();
    $audit = app(InstitutionalAuditService::class)->log(
        'TEST_MISSING_INSTITUTION',
        $user,
        newValues: ['email' => $user->email],
        user: $user,
    );

    $this->assertDatabaseHas('institutional_audits', [
        'id' => $audit->id,
        'institution_id' => null,
        'user_id' => $user->id,
    ]);
});
