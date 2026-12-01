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
                'country',
                'department',
                'province',
                'district',
                'address',
                'reference',
                'phone',
                'email',
                'website',
                'entry_tolerance_minutes',
                'early_exit_tolerance_minutes',
                'unclosed_departure_policy',
                'logo_path',
            ]);

            $oldLogoPath = $institution->logo_path;
            $newLogoPath = null;

            if ($logo) {
                $newLogoPath = $logo->store('institution/logo', 'public');
                $data['logo_path'] = $newLogoPath;
            }

            try {
                $institution->update($data);

                $this->auditService->log(
                    action: 'UPDATE_INSTITUTION',
                    auditable: $institution,
                    oldValues: $oldValues,
                    newValues: $institution->only(array_keys($oldValues)),
                    user: $user,
                    reason: $reason
                );
            } catch (\Throwable $e) {
                if ($newLogoPath && Storage::disk('public')->exists($newLogoPath)) {
                    Storage::disk('public')->delete($newLogoPath);
                }

                throw $e;
            }

            if ($newLogoPath && $oldLogoPath && $oldLogoPath !== $newLogoPath) {
                DB::afterCommit(function () use ($oldLogoPath) {
                    if (Storage::disk('public')->exists($oldLogoPath)) {
                        Storage::disk('public')->delete($oldLogoPath);
                    }
                });
            }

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
            $oldLogoPath = $institution->logo_path;

            $institution->update(['logo_path' => null]);

            $this->auditService->log(
                action: 'DELETE_INSTITUTION_LOGO',
                auditable: $institution,
                oldValues: ['logo_path' => $oldLogoPath],
                newValues: ['logo_path' => null],
                user: $user,
                reason: 'Eliminación del logo institucional'
            );

            if ($oldLogoPath) {
                DB::afterCommit(function () use ($oldLogoPath) {
                    if (Storage::disk('public')->exists($oldLogoPath)) {
                        Storage::disk('public')->delete($oldLogoPath);
                    }
                });
            }

            return $institution;
        });
    }
}
