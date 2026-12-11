<?php

use App\Http\Middleware\ResolveTenant;
use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    app(TenantContext::class)->clear();

    Route::middleware(['web', 'auth', ResolveTenant::class])
        ->get('/_test/tenant-context', function (TenantContext $context) {
            return response()->json(['institution_id' => $context->idOrFail()]);
        });

    Route::middleware(['web', 'auth', ResolveTenant::class])
        ->get('/_test/tenant-boom', function () {
            throw new RuntimeException('downstream failure');
        });

    Route::middleware(['web', 'auth', ResolveTenant::class])
        ->get('/_test/tenant-props', fn () => Inertia::render('Test/Tenant'));
});

afterEach(function (): void {
    app(TenantContext::class)->clear();
});

function createMiddlewareTestInstitutions(): array
{
    $instA = Institution::create([
        'name' => 'I.E. MIDDLEWARE A',
        'country' => 'PERU',
        'address' => 'DIR A',
        'is_active' => true,
    ]);

    $instB = Institution::create([
        'name' => 'I.E. MIDDLEWARE B',
        'country' => 'PERU',
        'address' => 'DIR B',
        'is_active' => true,
    ]);

    return [$instA, $instB];
}

test('resolves default institution, persists session selection, and clears context after request', function (): void {
    [$instA, $instB] = createMiddlewareTestInstitutions();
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

    $response = $this->actingAs($user)->get('/_test/tenant-context');

    $response->assertOk()
        ->assertJson(['institution_id' => $instB->id])
        ->assertSessionHas(ResolveTenant::SESSION_KEY, $instB->id);

    expect(app(TenantContext::class)->has())->toBeFalse();
});

test('honors authorized institution saved in session', function (): void {
    [$instA, $instB] = createMiddlewareTestInstitutions();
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

    $response = $this->actingAs($user)
        ->withSession([ResolveTenant::SESSION_KEY => $instA->id])
        ->get('/_test/tenant-context');

    $response->assertOk()
        ->assertJson(['institution_id' => $instA->id])
        ->assertSessionHas(ResolveTenant::SESSION_KEY, $instA->id);

    expect(app(TenantContext::class)->has())->toBeFalse();
});

test('allows switching to another institution through the validated institution selector', function (): void {
    [$instA, $instB] = createMiddlewareTestInstitutions();
    $platformAdmin = User::factory()->create(['role' => 'admin']);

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

    $this->actingAs($platformAdmin)
        ->get('/_test/tenant-context?institution_id='.$instB->id)
        ->assertOk()
        ->assertJson(['institution_id' => $instB->id])
        ->assertSessionHas(ResolveTenant::SESSION_KEY, $instB->id);
});

test('shares only authorized institutions and the active institution with Inertia', function (): void {
    [$instA, $instB] = createMiddlewareTestInstitutions();
    $platformAdmin = User::factory()->create(['role' => 'admin']);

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

    $this->actingAs($platformAdmin)
        ->get('/_test/tenant-props?institution_id='.$instB->id)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('tenant.activeInstitutionId', $instB->id)
            ->has('tenant.institutions', 2)
            ->where('tenant.institutions.0.id', $instA->id)
            ->where('tenant.institutions.1.id', $instB->id));
});

test('returns 403 and clears session and context when session institution is unauthorized', function (): void {
    [$instA, $instB] = createMiddlewareTestInstitutions();
    $user = User::factory()->create();

    DB::table('institution_user')->insert([
        'institution_id' => $instA->id,
        'user_id' => $user->id,
        'role' => 'assistant',
        'is_active' => true,
        'is_default' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->actingAs($user)
        ->withSession([ResolveTenant::SESSION_KEY => $instB->id])
        ->get('/_test/tenant-context');

    $response->assertForbidden()
        ->assertSessionMissing(ResolveTenant::SESSION_KEY);

    expect(app(TenantContext::class)->has())->toBeFalse();
});

test('returns 403 for user without authorized membership and clears context on downstream exception', function (): void {
    [$instA] = createMiddlewareTestInstitutions();
    $unauthorizedUser = User::factory()->create();

    $this->actingAs($unauthorizedUser)
        ->get('/_test/tenant-context')
        ->assertForbidden();

    expect(app(TenantContext::class)->has())->toBeFalse();

    $authorizedUser = User::factory()->create();
    DB::table('institution_user')->insert([
        'institution_id' => $instA->id,
        'user_id' => $authorizedUser->id,
        'role' => 'director',
        'is_active' => true,
        'is_default' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($authorizedUser)
        ->get('/_test/tenant-boom')
        ->assertStatus(500);

    expect(app(TenantContext::class)->has())->toBeFalse();
});
