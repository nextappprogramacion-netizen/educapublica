<?php

namespace App\Support\Tenancy;

use RuntimeException;

class MissingTenantContextException extends RuntimeException
{
    public static function required(): self
    {
        return new self('An active institution context is required for this operation.');
    }
}
