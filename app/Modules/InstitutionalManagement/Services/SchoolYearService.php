<?php

namespace App\Modules\InstitutionalManagement\Services;

use App\Models\User;
use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\InstitutionalManagement\Models\SchoolCalendar;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SchoolYearService
{
    public function __construct(
        protected InstitutionalAuditService $auditService
    ) {}

    /**
     * Get all school years ordered by start date descending.
     *
     * @return Collection<int, SchoolYear>
     */
    public function getAllYears(): Collection
    {
        return SchoolYear::orderByDesc('starts_at')->get();
    }

    /**
     * Get the active current school year.
     */
    public function getCurrentYear(): ?SchoolYear
    {
        return SchoolYear::where('is_current', true)->first();
    }

    /**
     * Create a new school year.
     *
     * @param  array<string, mixed>  $data
     */
    public function createYear(array $data, ?User $user = null): SchoolYear
    {
        return DB::transaction(function () use ($data, $user) {
            $data['status'] = $data['status'] ?? SchoolYearStatus::DRAFT->value;
            $data['is_current'] = false;
            $data['is_active'] = false;

            $year = SchoolYear::create($data);

            // Automatically create default main calendar for the school year
            SchoolCalendar::create([
                'school_year_id' => $year->id,
                'name' => "Calendario Académico {$year->name}",
                'description' => "Calendario escolar para el año {$year->name}",
                'status' => 'ACTIVE',
            ]);

            $this->auditService->log(
                action: 'CREATE_SCHOOL_YEAR',
                auditable: $year,
                oldValues: null,
                newValues: $year->toArray(),
                user: $user,
                reason: 'Creación de nuevo año escolar'
            );

            return $year;
        });
    }

    /**
     * Update an existing school year.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateYear(SchoolYear $year, array $data, ?User $user = null): SchoolYear
    {
        return DB::transaction(function () use ($year, $data, $user) {
            $oldValues = $year->toArray();

            // Prevent changing is_current via basic update (must use activateYear)
            unset($data['is_current'], $data['is_active']);

            $year->update($data);

            $this->auditService->log(
                action: 'UPDATE_SCHOOL_YEAR',
                auditable: $year,
                oldValues: $oldValues,
                newValues: $year->toArray(),
                user: $user,
                reason: 'Actualización de configuración del año escolar'
            );

            return $year;
        });
    }

    /**
     * Activate a school year as the sole current school year.
     * Transactionally deactivates the previous active year.
     */
    public function activateYear(SchoolYear $year, ?User $user = null, ?string $reason = null): SchoolYear
    {
        return DB::transaction(function () use ($year, $user, $reason) {
            if ($year->status === SchoolYearStatus::CLOSED || $year->status === SchoolYearStatus::ARCHIVED) {
                throw new InvalidArgumentException("No se puede activar un año escolar en estado {$year->status->label()}.");
            }

            $previousCurrent = SchoolYear::where('is_current', true)
                ->where('id', '!=', $year->id)
                ->first();

            if ($previousCurrent) {
                $previousCurrent->update([
                    'is_current' => false,
                    'is_active' => false,
                ]);

                $this->auditService->log(
                    action: 'DEACTIVATE_SCHOOL_YEAR',
                    auditable: $previousCurrent,
                    oldValues: ['is_current' => true, 'is_active' => true],
                    newValues: ['is_current' => false, 'is_active' => false],
                    user: $user,
                    reason: "Desactivado por activación del año escolar {$year->name}"
                );
            }

            $year->update([
                'is_current' => true,
                'is_active' => true,
                'status' => SchoolYearStatus::ACTIVE,
            ]);

            $this->auditService->log(
                action: 'ACTIVATE_SCHOOL_YEAR',
                auditable: $year,
                oldValues: ['is_current' => false, 'is_active' => false],
                newValues: ['is_current' => true, 'is_active' => true, 'status' => 'ACTIVE'],
                user: $user,
                reason: $reason ?? "Activación del año escolar {$year->name} como año lectivo vigente"
            );

            return $year;
        });
    }

    /**
     * Close a school year.
     */
    public function closeYear(SchoolYear $year, ?User $user = null, ?string $reason = null): SchoolYear
    {
        return DB::transaction(function () use ($year, $user, $reason) {
            $year->update([
                'status' => SchoolYearStatus::CLOSED,
                'is_current' => false,
                'is_active' => false,
            ]);

            $this->auditService->log(
                action: 'CLOSE_SCHOOL_YEAR',
                auditable: $year,
                oldValues: ['status' => 'ACTIVE'],
                newValues: ['status' => 'CLOSED', 'is_current' => false],
                user: $user,
                reason: $reason ?? "Cierre formal del año escolar {$year->name}"
            );

            return $year;
        });
    }

    /**
     * Archive a school year.
     */
    public function archiveYear(SchoolYear $year, ?User $user = null): SchoolYear
    {
        return DB::transaction(function () use ($year, $user) {
            $year->update([
                'status' => SchoolYearStatus::ARCHIVED,
                'is_current' => false,
                'is_active' => false,
            ]);

            $this->auditService->log(
                action: 'ARCHIVE_SCHOOL_YEAR',
                auditable: $year,
                oldValues: ['status' => $year->getOriginal('status')],
                newValues: ['status' => 'ARCHIVED'],
                user: $user,
                reason: "Archivado del año escolar {$year->name}"
            );

            return $year;
        });
    }
}
