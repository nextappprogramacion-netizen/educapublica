<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantResolver;
use App\Support\Tenancy\UnauthorizedTenantAccessException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public const SESSION_KEY = 'active_institution_id';

    public function __construct(
        private readonly TenantResolver $resolver,
        private readonly TenantContext $context,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            $this->context->clear();

            try {
                return $next($request);
            } finally {
                $this->context->clear();
            }
        }

        $requestedInstitutionId = null;

        if ($request->query->has('institution_id')) {
            $rawQueryValue = $request->query('institution_id');
            if (is_int($rawQueryValue) || (is_string($rawQueryValue) && ctype_digit($rawQueryValue))) {
                $requestedInstitutionId = (int) $rawQueryValue;
            } else {
                $requestedInstitutionId = 0;
            }
        } elseif ($request->hasSession() && $request->session()->has(self::SESSION_KEY)) {
            $rawSessionValue = $request->session()->get(self::SESSION_KEY);
            if (is_int($rawSessionValue) || (is_string($rawSessionValue) && ctype_digit($rawSessionValue))) {
                $requestedInstitutionId = (int) $rawSessionValue;
            } else {
                $requestedInstitutionId = 0;
            }
        }

        try {
            $resolvedInstitutionId = $this->resolver->resolve($user, $requestedInstitutionId);
            $request->attributes->set('activeInstitutionId', $resolvedInstitutionId);

            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_KEY, $resolvedInstitutionId);
            }

            return $next($request);
        } catch (UnauthorizedTenantAccessException $exception) {
            if ($request->hasSession()) {
                $request->session()->forget(self::SESSION_KEY);
            }

            abort(403, $exception->getMessage());
        } finally {
            $this->context->clear();
        }
    }
}
