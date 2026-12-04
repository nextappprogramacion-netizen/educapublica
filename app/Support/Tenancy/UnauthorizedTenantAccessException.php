<?php

namespace App\Support\Tenancy;

use RuntimeException;

class UnauthorizedTenantAccessException extends RuntimeException
{
    public static function forUser(int $userId, ?int $institutionId = null): self
    {
        if ($institutionId !== null) {
            return new self("User {$userId} is not authorized to access institution {$institutionId}.");
        }

        return new self("User {$userId} does not have an active authorized institution membership.");
    }
}
