<?php

use App\Support\Tenancy\MissingTenantContextException;
use App\Support\Tenancy\TenantContext;
use Tests\TestCase;

uses(TestCase::class);

test('starts without an active institution context and rejects idOrFail', function (): void {
    $context = new TenantContext;

    expect($context->has())->toBeFalse()
        ->and($context->id())->toBeNull();

    expect(fn (): int => $context->idOrFail())
        ->toThrow(MissingTenantContextException::class);
});

test('sets, retrieves, and clears institution context', function (): void {
    $context = new TenantContext;
    $context->set(42);

    expect($context->has())->toBeTrue()
        ->and($context->id())->toBe(42)
        ->and($context->idOrFail())->toBe(42);

    $context->clear();

    expect($context->has())->toBeFalse()
        ->and($context->id())->toBeNull();

    expect(fn (): int => $context->idOrFail())
        ->toThrow(MissingTenantContextException::class);
});

test('rejects non-positive institution ids', function (int $invalidId): void {
    $context = new TenantContext;

    expect(fn () => $context->set($invalidId))
        ->toThrow(InvalidArgumentException::class);
})->with([0, -1, -99]);

test('isolates institution context inside runFor and restores previous state', function (): void {
    $context = new TenantContext;
    $context->set(1);

    $result = $context->runFor(2, function (int $institutionId) use ($context): string {
        expect($institutionId)->toBe(2)
            ->and($context->idOrFail())->toBe(2);

        return 'ok-tenant-2';
    });

    expect($result)->toBe('ok-tenant-2')
        ->and($context->idOrFail())->toBe(1);
});

test('restores previous empty context even when runFor throws an exception', function (): void {
    $context = new TenantContext;

    expect(function () use ($context): void {
        $context->runFor(5, function () use ($context): never {
            expect($context->idOrFail())->toBe(5);

            throw new RuntimeException('boom');
        });
    })->toThrow(RuntimeException::class, 'boom');

    expect($context->has())->toBeFalse()
        ->and($context->id())->toBeNull();
});

test('is registered as a scoped service in the container and resets between scopes', function (): void {
    $first = app(TenantContext::class);
    $first->set(7);

    expect(app(TenantContext::class))->toBe($first)
        ->and(app(TenantContext::class)->idOrFail())->toBe(7);

    app()->forgetScopedInstances();

    $second = app(TenantContext::class);

    expect($second)->not->toBe($first)
        ->and($second->has())->toBeFalse()
        ->and($second->id())->toBeNull();
});
