<?php

namespace App\Modules\InstitutionalManagement\Services;

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InstitutionService
{
    public function __construct(
        protected InstitutionalAuditService $auditService
    ) {}

    /**
     * Retrieve the institution configuration or create default.
     */
    public function getInstitution(): Institution
    {
        $institution = Institution::current();

        if (! $institution) {
            $institution = Institution::create([
                'name' => 'Institución Educativa',
                'country' => 'Perú',
                'address' => 'Dirección Principal',
                'is_active' => true,
            ]);
        }

        return $institution;
    }

    /**
     * Update institutional data and handle logo upload.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateInstitution(
        array $data,
        ?UploadedFile $logo = null,
        ?User $user = null,
        ?string $reason = null
    ): Institution {
        return DB::transaction(function () use ($data, $logo, $user, $reason) {
            $institution = $this->getInstitution();
            $oldValues = $institution->only([
                'name',
                'trade_name',
                'modular_code',
                'local_code',
                'ruc',
                'address',
                'phone',
                'email',
                'website',
                'entry_tolerance_minutes',
                'early_exit_tolerance_minutes',
                'unclosed_departure_policy',
            ]);

            if ($logo) {
                // Delete old logo if exists
                if ($institution->logo_path && Storage::disk('public')->exists($institution->logo_path)) {
                    Storage::disk('public')->delete($institution->logo_path);
                }

                $path = $logo->store('institution/logo', 'public');
                $data['logo_path'] = $path;
            }

            $institution->update($data);

            $this->auditService->log(
                action: 'UPDATE_INSTITUTION',
                auditable: $institution,
                oldValues: $oldValues,
                newValues: $institution->only(array_keys($oldValues)),
                user: $user,
                reason: $reason
            );

            return $institution;
        });
    }

    /**
     * Remove the institutional logo.
     */
    public function deleteLogo(?User $user = null): Institution
    {
        return DB::transaction(function () use ($user) {
            $institution = $this->getInstitution();

            if ($institution->logo_path && Storage::disk('public')->exists($institution->logo_path)) {
                Storage::disk('public')->delete($institution->logo_path);
            }

            $institution->update(['logo_path' => null]);

            $this->auditService->log(
                action: 'DELETE_INSTITUTION_LOGO',
                auditable: $institution,
                oldValues: ['logo_path' => $institution->getOriginal('logo_path')],
                newValues: ['logo_path' => null],
                user: $user,
                reason: 'Eliminación del logo institucional'
            );

            return $institution;
        });
    }
}
