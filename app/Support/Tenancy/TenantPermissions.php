<?php

namespace App\Support\Tenancy;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class TenantPermissions
{
    /**
     * Default permissions per institutional role aligned with docs/PERFILES.md.
     *
     * @var array<string, list<string>>
     */
    public const ROLE_PERMISSIONS = [
        'platform_admin' => [
            '*',
        ],
        'director' => [
            'institutional.*',
            'students.*',
            'qr.*',
            'attendance.*',
            'attendance-register.*',
            'users.manage.institution',
        ],
        'teacher' => [
            'students.view.assigned',
            'institutional.calendar.view',
            'institutional.structure.view.assigned',
            'attendance-register.dashboard.assigned',
            'attendance-register.daily.assigned',
            'attendance-register.students.view.assigned',
            'attendance-register.incidents.view.assigned',
            'attendance-register.incidents.create.assigned',
            'attendance-register.incidents.update.assigned',
            'attendance-register.justifications.view.assigned',
            'attendance-register.reports.view.assigned',
        ],
        'assistant' => [
            'attendance.scan',
            'attendance.entry',
            'attendance.exit',
            'attendance.metrics.view',
            'attendance.history.view',
            'attendance-register.dashboard',
            'attendance-register.daily',
            'attendance-register.students.view',
            'attendance-register.incidents.view',
            'attendance-register.incidents.create',
            'attendance-register.incidents.update',
            'attendance-register.justifications.view',
            'attendance-register.justifications.create',
            'attendance-register.justifications.document.download',
            'attendance-register.reports.view',
            'qr.view',
            'qr.card.view',
            'qr.card.pdf',
            'students.view',
        ],
        'guardian' => [
            'guardian.children.view',
            'attendance-register.students.view.children',
            'attendance-register.students.history.children',
            'attendance-register.incidents.view.children',
            'attendance-register.justifications.view.children',
            'attendance-register.justifications.create.children',
            'attendance-register.justifications.document.download.children',
            'qr.card.view.children',
            'qr.card.pdf.children',
            'institutional.calendar.view.children',
        ],
        'student' => [
            'student.self.view',
            'attendance-register.self.view',
            'attendance-register.self.history',
            'attendance-register.incidents.self.view',
            'attendance-register.justifications.self.view',
            'qr.card.self.view',
            'qr.card.self.pdf',
            'institutional.calendar.self.view',
        ],
    ];

    public function __construct(
        private readonly TenantContext $context,
    ) {}

    /**
     * Return the user's active institutional role in the current TenantContext.
     */
    public function role(User $user): ?string
    {
        $membership = $this->activeMembership($user);

        return $membership?->role;
    }

    /**
     * Return effective permissions for the user within the active institution.
     *
     * @return list<string>
     */
    public function permissionsFor(User $user): array
    {
        $membership = $this->activeMembership($user);

        if ($membership === null) {
            return [];
        }

        $rolePermissions = self::ROLE_PERMISSIONS[$membership->role] ?? [];
        $extraPermissions = $this->decodePermissions($membership->permissions);

        return array_values(array_unique([...$rolePermissions, ...$extraPermissions]));
    }

    /**
     * Determine whether the user is allowed to perform a permission in the active institution.
     * Never inherits privileges from legacy users.role === 'admin' or users.permissions.
     */
    public function allows(User $user, string $permission): bool
    {
        if (trim($permission) === '') {
            return false;
        }

        $effectivePermissions = $this->permissionsFor($user);

        if ($effectivePermissions === []) {
            return false;
        }

        foreach ($effectivePermissions as $granted) {
            if ($this->matches($granted, $permission)) {
                return true;
            }
        }

        return false;
    }

    public function authorize(User $user, string $permission): void
    {
        if (! $this->allows($user, $permission)) {
            throw UnauthorizedTenantAccessException::forUser($user->id, $this->context->idOrFail());
        }
    }

    private function activeMembership(User $user): ?object
    {
        $institutionId = $this->context->idOrFail();

        return DB::table('institution_user')
            ->join('institutions', 'institutions.id', '=', 'institution_user.institution_id')
            ->where('institution_user.institution_id', $institutionId)
            ->where('institution_user.user_id', $user->id)
            ->where('institution_user.is_active', true)
            ->whereIn('institution_user.role', TenantResolver::ALLOWED_INSTITUTIONAL_ROLES)
            ->where('institutions.is_active', true)
            ->select('institution_user.role', 'institution_user.permissions')
            ->first();
    }

    /**
     * @return list<string>
     */
    private function decodePermissions(mixed $raw): array
    {
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_filter(
            $raw,
            static fn (mixed $item): bool => is_string($item) && trim($item) !== '' && $item !== '*'
        ));
    }

    private function matches(string $granted, string $requested): bool
    {
        if ($granted === '*' || $granted === $requested) {
            return true;
        }

        if (str_ends_with($granted, '.*')) {
            $prefix = substr($granted, 0, -1);

            return str_starts_with($requested, $prefix);
        }

        return false;
    }
}
