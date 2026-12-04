<?php

use App\Modules\InstitutionalManagement\Models\Institution;
use App\Support\Tenancy\BelongsToInstitution;
use App\Support\Tenancy\MissingTenantContextException;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

class TenantScopedTestItem extends Model
{
    use BelongsToInstitution;

    protected $table = 'tenant_scoped_test_items';

    protected $fillable = ['name', 'institution_id'];
}

beforeEach(function (): void {
    Schema::create('tenant_scoped_test_items', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('institution_id');
        $table->string('name');
        $table->timestamps();
    });

    app(TenantContext::class)->clear();
});

afterEach(function (): void {
    Schema::dropIfExists('tenant_scoped_test_items');
    app(TenantContext::class)->clear();
});

test('rejects querying and creating without an active tenant context', function (): void {
    expect(fn () => TenantScopedTestItem::query()->get())
        ->toThrow(MissingTenantContextException::class);

    expect(fn () => TenantScopedTestItem::create(['name' => 'No Context']))
        ->toThrow(MissingTenantContextException::class);
});

test('auto-assigns institution_id on create and resolves institution relationship', function (): void {
    $institution = Institution::create([
        'name' => 'I.E. PRIMERA',
        'country' => 'PERU',
        'address' => 'AV. TEST 1',
        'is_active' => true,
    ]);

    app(TenantContext::class)->set($institution->id);

    $item = TenantScopedTestItem::create(['name' => 'Registro A']);

    expect($item->institution_id)->toBe($institution->id)
        ->and($item->institution)->not->toBeNull()
        ->and($item->institution->id)->toBe($institution->id);
});

test('filters queries strictly by active institution_id', function (): void {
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

    $context = app(TenantContext::class);

    $itemA = $context->runFor($instA->id, fn () => TenantScopedTestItem::create(['name' => 'Solo A']));
    $itemB = $context->runFor($instB->id, fn () => TenantScopedTestItem::create(['name' => 'Solo B']));

    $context->runFor($instA->id, function () use ($itemA, $itemB): void {
        $rows = TenantScopedTestItem::all();
        expect($rows)->toHaveCount(1)
            ->and($rows->first()->id)->toBe($itemA->id)
            ->and(TenantScopedTestItem::find($itemB->id))->toBeNull();
    });

    $context->runFor($instB->id, function () use ($itemA, $itemB): void {
        $rows = TenantScopedTestItem::all();
        expect($rows)->toHaveCount(1)
            ->and($rows->first()->id)->toBe($itemB->id)
            ->and(TenantScopedTestItem::find($itemA->id))->toBeNull();
    });
});

test('rejects creating or updating records with another institution_id', function (): void {
    $instA = Institution::create([
        'name' => 'I.E. UNO',
        'country' => 'PERU',
        'address' => 'DIR 1',
        'is_active' => true,
    ]);
    $instB = Institution::create([
        'name' => 'I.E. DOS',
        'country' => 'PERU',
        'address' => 'DIR 2',
        'is_active' => true,
    ]);

    app(TenantContext::class)->set($instA->id);

    expect(fn () => TenantScopedTestItem::create([
        'name' => 'Cross Tenant Create',
        'institution_id' => $instB->id,
    ]))->toThrow(InvalidArgumentException::class);

    $item = TenantScopedTestItem::create(['name' => 'Owned by A']);

    expect(function () use ($item, $instB): void {
        $item->institution_id = $instB->id;
        $item->save();
    })->toThrow(InvalidArgumentException::class);
});
