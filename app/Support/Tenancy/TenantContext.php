<?php

namespace App\Support\Tenancy;

use InvalidArgumentException;

class TenantContext
{
    private ?int $institutionId = null;

    public function set(int $institutionId): void
    {
        if ($institutionId <= 0) {
            throw new InvalidArgumentException('Institution ID must be a positive integer.');
        }

        $this->institutionId = $institutionId;
    }

    public function id(): ?int
    {
        return $this->institutionId;
    }

    public function has(): bool
    {
        return $this->institutionId !== null;
    }

    public function idOrFail(): int
    {
        if ($this->institutionId === null) {
            throw MissingTenantContextException::required();
        }

        return $this->institutionId;
    }

    public function clear(): void
    {
        $this->institutionId = null;
    }

    /**
     * Execute a callback within an isolated institution context and restore the previous state afterwards.
     *
     * @template TResult
     *
     * @param  callable(int): TResult  $callback
     * @return TResult
     */
    public function runFor(int $institutionId, callable $callback): mixed
    {
        $previous = $this->institutionId;
        $this->set($institutionId);

        try {
            return $callback($institutionId);
        } finally {
            $this->institutionId = $previous;
        }
    }
}
