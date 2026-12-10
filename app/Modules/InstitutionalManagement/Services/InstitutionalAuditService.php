<?php

namespace App\Modules\InstitutionalManagement\Services;

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\InstitutionalAudit;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class InstitutionalAuditService
{
    /**
     * Log an audited institutional administrative operation.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        string $action,
        Model $auditable,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $user = null,
        ?string $reason = null
    ): InstitutionalAudit {
        $institutionId = ($auditable instanceof Institution ? $auditable->getKey() : $auditable->getAttribute('institution_id'))
            ?? app(TenantContext::class)->id();

        if ($institutionId === null) {
            Log::warning('Institutional audit recorded without an institution.', [
                'action' => $action,
                'auditable_type' => $auditable::class,
            ]);
        }

        $audit = new InstitutionalAudit([
            'user_id' => $user?->id,
            'action' => $action,
            'auditable_type' => get_class($auditable),
            'auditable_id' => $auditable->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'reason' => $reason,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
        $audit->setAttribute('institution_id', $institutionId);
        $audit->save();

        return $audit;
    }
}
