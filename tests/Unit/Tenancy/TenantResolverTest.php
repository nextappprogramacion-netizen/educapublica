<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantResolver;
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

function createTwoInstitutions(): array
{
    $instA = Institution::create([
        'name' => 'I.E. COLEGIO A',
        'country' => 'PERU',
        'address' => 'AV. A 100',
        'is_active' => true,
    ]);

    $instB = Institution::create([
        'name' => 'I.E. COLEGIO B',
        'country' => 'PERU',
        'address' => 'AV. B 200',
        'is_active' => true,
    ]);

    return [$instA, $instB];
}

test('resolves default institution and allows switching between authorized schools', function (): void {
    [$instA, $instB] = createTwoInstitutions();
    $user = User::factory()->create();

    DB::table('institution_user')->insert([
        [
            'institution_id' => $instA->id,
            'user_id' => $user->id,
            'role' => 'teacher',
            'is_active' => true,
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'institution_id' => $instB->id,
            'user_id' => $user->id,
            'role' => 'director',
            'is_active' => true,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $resolver = app(TenantResolver::class);
    $context = app(TenantContext::class);

    expect($resolver->authorizedInstitutionIds($user))->toBe([$instB->id, $instA->id]);

    $resolvedDefault = $resolver->resolve($user);
    expect($resolvedDefault)->toBe($instB->id)
        ->and($context->idOrFail())->toBe($instB->id);

    $resolvedExplicit = $resolver->resolve($user, $instA->id);
    expect($resolvedExplicit)->toBe($instA->id)
        ->and($context->idOrFail())->toBe($instA->id);
});

test('resolves single authorized institution even when is_default is false', function (): void {
    [$instA] = createTwoInstitutions();
    $user = User::factory()->create();

    DB::table('institution_user')->insert([
        'institution_id' => $instA->id,
        'user_id' => $user->id,
        'role' => 'assistant',
        'is_active' => true,
        'is_default' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $resolver = app(TenantResolver::class);

    expect($resolver->resolve($user))->toBe($instA->id)
        ->and(app(TenantContext::class)->idOrFail())->toBe($instA->id);
});

test('rejects inactive memberships, pending roles, and unauthorized institutions', function (): void {
    [$instA, $instB] = createTwoInstitutions();
    $user = User::factory()->create();

    DB::table('institution_user')->insert([
        [
            'institution_id' => $instA->id,
            'user_id' => $user->id,
            'role' => 'pending',
            'is_active' => true,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'institution_id' => $instB->id,
            'user_id' => $user->id,
            'role' => 'teacher',
            'is_active' => false,
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $resolver = app(TenantResolver::class);

    expect($resolver->authorizedInstitutionIds($user))->toBe([])
        ->and($resolver->canAccess($user, $instA->id))->toBeFalse()
        ->and($resolver->canAccess($user, $instB->id))->toBeFalse();

    expect(fn () => $resolver->resolve($user))
        ->toThrow(UnauthorizedTenantAccessException::class);

    expect(fn () => $resolver->resolve($user, $instA->id))
        ->toThrow(UnauthorizedTenantAccessException::class);

    expect(fn () => $resolver->resolve($user, $instB->id))
        ->toThrow(UnauthorizedTenantAccessException::class);
});

test('does not grant global access to legacy admin role without institution_user membership', function (): void {
    [$instA, $instB] = createTwoInstitutions();
    $legacyAdmin = User::factory()->create();
    $legacyAdmin->forceFill(['role' => 'admin', 'permissions' => ['*']])->save();

    $resolver = app(TenantResolver::class);

    expect($resolver->authorizedInstitutionIds($legacyAdmin))->toBe([])
        ->and($resolver->canAccess($legacyAdmin, $instA->id))->toBeFalse()
        ->and($resolver->canAccess($legacyAdmin, $instB->id))->toBeFalse();

    expect(fn () => $resolver->resolve($legacyAdmin))
        ->toThrow(UnauthorizedTenantAccessException::class);

    expect(fn () => $resolver->resolve($legacyAdmin, $instA->id))
        ->toThrow(UnauthorizedTenantAccessException::class);
});

test('platform administrator can select only institutions with an active platform membership', function (): void {
    [$instA, $instB] = createTwoInstitutions();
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
            'role' => 'platform_admin',
            'is_active' => true,
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $resolver = app(TenantResolver::class);

    expect($resolver->authorizedInstitutionIds($platformAdmin))->toBe([$instA->id, $instB->id])
        ->and($resolver->resolve($platformAdmin, $instB->id))->toBe($instB->id)
        ->and($resolver->canAccess($ordinaryUser, $instA->id))->toBeFalse()
        ->and($resolver->canAccess($ordinaryUser, $instB->id))->toBeFalse();
});

test('rejects unknown institutional roles and clears previous TenantContext on failure', function (): void {
    [$instA, $instB] = createTwoInstitutions();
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
            'role' => 'unknown_role',
            'is_active' => true,
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $resolver = app(TenantResolver::class);
    $context = app(TenantContext::class);

    expect($resolver->authorizedInstitutionIds($user))->toBe([$instA->id])
        ->and($resolver->canAccess($user, $instB->id))->toBeFalse();

    $resolver->resolve($user, $instA->id);
    expect($context->idOrFail())->toBe($instA->id);

    expect(fn () => $resolver->resolve($user, $instB->id))
        ->toThrow(UnauthorizedTenantAccessException::class);

    expect($context->has())->toBeFalse()
        ->and($context->id())->toBeNull();
});

test('requires explicit selection when multiple authorized institutions have no default', function (): void {
    [$instA, $instB] = createTwoInstitutions();
    $user = User::factory()->create();

    DB::table('institution_user')->insert([
        [
            'institution_id' => $instA->id,
            'user_id' => $user->id,
            'role' => 'guardian',
            'is_active' => true,
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'institution_id' => $instB->id,
            'user_id' => $user->id,
            'role' => 'student',
            'is_active' => true,
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $resolver = app(TenantResolver::class);
    $context = app(TenantContext::class);
    $context->set($instA->id);

    expect(fn () => $resolver->resolve($user))
        ->toThrow(UnauthorizedTenantAccessException::class);

    expect($context->has())->toBeFalse()
        ->and($context->id())->toBeNull();

    expect($resolver->resolve($user, $instB->id))->toBe($instB->id)
        ->and($context->idOrFail())->toBe($instB->id);
});
