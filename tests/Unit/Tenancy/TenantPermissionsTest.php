<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Support\Tenancy\MissingTenantContextException;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantPermissions;
use App\Support\Tenancy\UnauthorizedTenantAccessException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    app(TenantContext::class)->clear();
});

afterEach(function (): void {
    app(TenantContext::class)->clear();
});

function createPermissionTestInstitutions(): array
{
    $instA = Institution::create([
        'name' => 'I.E. PERMISOS A',
        'country' => 'PERU',
        'address' => 'DIR A',
        'is_active' => true,
    ]);

    $instB = Institution::create([
        'name' => 'I.E. PERMISOS B',
        'country' => 'PERU',
        'address' => 'DIR B',
        'is_active' => true,
    ]);

    return [$instA, $instB];
}

test('rejects permission checks when TenantContext is absent', function (): void {
    $user = User::factory()->create();
    $permissions = app(TenantPermissions::class);

    expect(fn () => $permissions->allows($user, 'students.view'))
        ->toThrow(MissingTenantContextException::class);

    expect(fn () => $permissions->authorize($user, 'students.view'))
        ->toThrow(MissingTenantContextException::class);
});

test('evaluates role permissions strictly within the active institution across two schools', function (): void {
    [$instA, $instB] = createPermissionTestInstitutions();
    $user = User::factory()->create();

    DB::table('institution_user')->insert([
        [
            'institution_id' => $instA->id,
            'user_id' => $user->id,
            'role' => 'director',
            'is_active' => true,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'institution_id' => $instB->id,
            'user_id' => $user->id,
            'role' => 'guardian',
            'is_active' => true,
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $context = app(TenantContext::class);
    $permissions = app(TenantPermissions::class);

    $context->runFor($instA->id, function () use ($permissions, $user): void {
        expect($permissions->role($user))->toBe('director')
            ->and($permissions->allows($user, 'institutional.settings.edit'))->toBeTrue()
            ->and($permissions->allows($user, 'students.create'))->toBeTrue()
            ->and($permissions->allows($user, 'qr.bulk.store'))->toBeTrue()
            ->and($permissions->allows($user, 'institutions.manage'))->toBeFalse();
    });

    $context->runFor($instB->id, function () use ($permissions, $user): void {
        expect($permissions->role($user))->toBe('guardian')
            ->and($permissions->allows($user, 'qr.card.pdf.children'))->toBeTrue()
            ->and($permissions->allows($user, 'institutional.settings.edit'))->toBeFalse()
            ->and($permissions->allows($user, 'students.create'))->toBeFalse();

        expect(fn () => $permissions->authorize($user, 'students.create'))
            ->toThrow(UnauthorizedTenantAccessException::class);
    });
});

test('platform administrator permissions apply only inside an active platform membership', function (): void {
    [$instA, $instB] = createPermissionTestInstitutions();
    $platformAdmin = User::factory()->create(['role' => 'admin']);
    $ordinaryUser = User::factory()->create(['role' => 'teacher']);

    DB::table('institution_user')->insert([
        [
            'institution_id' => $instA->id,
            'user_id' => $platformAdmin->id,
            'role' => 'platform_admin',
            'is_active' => true,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'institution_id' => $instB->id,
            'user_id' => $platformAdmin->id,
            'role' => 'teacher',
            'is_active' => true,
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $permissions = app(TenantPermissions::class);

    app(TenantContext::class)->runFor($instA->id, function () use ($permissions, $platformAdmin, $ordinaryUser): void {
        expect($permissions->role($platformAdmin))->toBe('platform_admin')
            ->and($permissions->allows($platformAdmin, 'institutional.settings.edit'))->toBeTrue()
            ->and($permissions->allows($platformAdmin, 'attendance-register.justifications.approve'))->toBeTrue()
            ->and($permissions->allows($ordinaryUser, 'institutional.settings.edit'))->toBeFalse();
    });

    app(TenantContext::class)->runFor($instB->id, function () use ($permissions, $platformAdmin): void {
        expect($permissions->role($platformAdmin))->toBe('teacher')
            ->and($permissions->allows($platformAdmin, 'institutional.settings.edit'))->toBeFalse();
    });
});

test('enforces teacher, assistant, and student boundaries and supports extra granular permissions', function (): void {
    [$instA] = createPermissionTestInstitutions();
    $teacher = User::factory()->create();
    $assistant = User::factory()->create();
    $student = User::factory()->create();

    DB::table('institution_user')->insert([
        [
            'institution_id' => $instA->id,
            'user_id' => $teacher->id,
            'role' => 'teacher',
            'permissions' => json_encode(['attendance-register.reports.export.assigned']),
            'is_active' => true,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'institution_id' => $instA->id,
            'user_id' => $assistant->id,
            'role' => 'assistant',
            'permissions' => null,
            'is_active' => true,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'institution_id' => $instA->id,
            'user_id' => $student->id,
            'role' => 'student',
            'permissions' => null,
            'is_active' => true,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    app(TenantContext::class)->set($instA->id);
    $permissions = app(TenantPermissions::class);

    expect($permissions->allows($teacher, 'attendance-register.incidents.create.assigned'))->toBeTrue()
        ->and($permissions->allows($teacher, 'attendance-register.reports.export.assigned'))->toBeTrue()
        ->and($permissions->allows($teacher, 'institutional.settings.edit'))->toBeFalse();

    expect($permissions->allows($assistant, 'attendance.scan'))->toBeTrue()
        ->and($permissions->allows($assistant, 'qr.card.pdf'))->toBeTrue()
        ->and($permissions->allows($assistant, 'qr.revoke'))->toBeFalse();

    expect($permissions->allows($student, 'qr.card.self.pdf'))->toBeTrue()
        ->and($permissions->allows($student, 'attendance.scan'))->toBeFalse();
});

test('rejects inactive memberships, unknown roles, and does not inherit legacy admin privileges', function (): void {
    [$instA, $instB] = createPermissionTestInstitutions();
    $legacyAdmin = User::factory()->create();
    $legacyAdmin->forceFill(['role' => 'admin', 'permissions' => ['*']])->save();

    DB::table('institution_user')->insert([
        [
            'institution_id' => $instA->id,
            'user_id' => $legacyAdmin->id,
            'role' => 'director',
            'is_active' => false,
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'institution_id' => $instB->id,
            'user_id' => $legacyAdmin->id,
            'role' => 'unknown_role',
            'is_active' => true,
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $context = app(TenantContext::class);
    $permissions = app(TenantPermissions::class);

    $context->runFor($instA->id, function () use ($permissions, $legacyAdmin): void {
        expect($permissions->role($legacyAdmin))->toBeNull()
            ->and($permissions->allows($legacyAdmin, 'students.view'))->toBeFalse();
    });

    $context->runFor($instB->id, function () use ($permissions, $legacyAdmin): void {
        expect($permissions->role($legacyAdmin))->toBeNull()
            ->and($permissions->allows($legacyAdmin, 'students.view'))->toBeFalse();
    });
});
