<?php

namespace App\Support\Tenancy;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class TenantResolver
{
    /**
     * @var list<string>
     */
    public const ALLOWED_INSTITUTIONAL_ROLES = [
        'platform_admin',
        'director',
        'teacher',
        'assistant',
        'guardian',
        'student',
    ];

    public function __construct(
        private readonly TenantContext $context,
    ) {}

    /**
     * Return all active, non-pending institution IDs the user is authorized to access.
     * Legacy users.role === 'admin' does not bypass institution_user memberships.
     *
     * @return list<int>
     */
    public function authorizedInstitutionIds(User $user): array
    {
        /** @var list<int> $ids */
        $ids = $this->authorizedMembershipsQuery($user)
            ->orderByDesc('institution_user.is_default')
            ->orderBy('institution_user.institution_id')
            ->pluck('institution_user.institution_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        return $ids;
    }

    public function canAccess(User $user, int $institutionId): bool
    {
        if ($institutionId <= 0) {
            return false;
        }

        return $this->authorizedMembershipsQuery($user)
            ->where('institution_user.institution_id', $institutionId)
            ->exists();
    }

    /**
     * Resolve the active institution for a user and bind it into TenantContext.
     */
    public function resolve(User $user, ?int $requestedInstitutionId = null): int
    {
        if ($requestedInstitutionId !== null) {
            if (! $this->canAccess($user, $requestedInstitutionId)) {
                $this->context->clear();

                throw UnauthorizedTenantAccessException::forUser($user->id, $requestedInstitutionId);
            }

            $this->context->set($requestedInstitutionId);

            return $requestedInstitutionId;
        }

        $defaultInstitutionId = $this->authorizedMembershipsQuery($user)
            ->where('institution_user.is_default', true)
            ->value('institution_user.institution_id');

        if ($defaultInstitutionId !== null) {
            $resolvedId = (int) $defaultInstitutionId;
            $this->context->set($resolvedId);

            return $resolvedId;
        }

        $authorizedIds = $this->authorizedInstitutionIds($user);

        if (count($authorizedIds) === 1) {
            $resolvedId = $authorizedIds[0];
            $this->context->set($resolvedId);

            return $resolvedId;
        }

        $this->context->clear();

        throw UnauthorizedTenantAccessException::forUser($user->id);
    }

    private function authorizedMembershipsQuery(User $user): Builder
    {
        return DB::table('institution_user')
            ->join('institutions', 'institutions.id', '=', 'institution_user.institution_id')
            ->where('institution_user.user_id', $user->id)
            ->where('institution_user.is_active', true)
            ->whereIn('institution_user.role', self::ALLOWED_INSTITUTIONAL_ROLES)
            ->where('institutions.is_active', true);
    }
}
