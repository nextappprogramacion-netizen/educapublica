<?php

namespace App\Modules\InstitutionalManagement\Services;

use App\Models\User;
use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\InstitutionalManagement\Models\SchoolCalendar;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SchoolYearService
{
    public function __construct(
        protected InstitutionalAuditService $auditService,
        protected SchoolCalendarService $calendarService,
        protected TenantContext $tenantContext,
    ) {}

    /**
     * Get all school years ordered by start date descending.
     *
     * @return Collection<int, SchoolYear>
     */
    public function getAllYears(): Collection
    {
        return SchoolYear::query()
            ->where('institution_id', $this->tenantContext->idOrFail())
            ->orderByDesc('starts_at')
            ->get();
    }

    /**
     * Get the active current school year.
     */
    public function getCurrentYear(): ?SchoolYear
    {
        return SchoolYear::query()
            ->where('institution_id', $this->tenantContext->idOrFail())
            ->where('is_current', true)
            ->first();
    }

    /**
     * Create a new school year.
     *
     * @param  array<string, mixed>  $data
     */
    public function createYear(array $data, ?User $user = null): SchoolYear
    {
        $institutionId = $this->tenantContext->idOrFail();

        return DB::transaction(function () use ($data, $user, $institutionId) {
            unset($data['institution_id']);
            $data['status'] = SchoolYearStatus::DRAFT->value;
            $data['is_current'] = false;
            $data['is_active'] = false;

            $year = new SchoolYear;
            $year->forceFill([
                ...$data,
                'institution_id' => $institutionId,
            ])->save();

            // Automatically create default main calendar for the school year
            $calendar = new SchoolCalendar;
            $calendar->forceFill([
                'institution_id' => $institutionId,
                'school_year_id' => $year->id,
                'name' => "Calendario Académico {$year->name}",
                'description' => "Calendario escolar para el año {$year->name}",
                'status' => 'ACTIVE',
            ])->save();

            // Pre-populate Peru's official national holidays within this school year's date range
            $this->calendarService->seedPeruNationalHolidaysForCalendar($calendar, $user);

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
        $this->assertOwnership($year);

        return DB::transaction(function () use ($year, $data, $user) {
            if ($year->status === SchoolYearStatus::ARCHIVED) {
                throw new InvalidArgumentException('No se puede modificar un año escolar archivado (modo solo lectura).');
            }

            $oldValues = $year->toArray();

            // Prevent changing lifecycle flags or tenant ownership via basic update
            unset($data['institution_id'], $data['is_current'], $data['is_active'], $data['status']);

            $year->update($data);

            $activeCalendar = $year->calendar()->first();
            if ($activeCalendar) {
                $this->calendarService->seedPeruNationalHolidaysForCalendar($activeCalendar, $user);
            }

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
        $institutionId = $this->assertOwnership($year);

        return DB::transaction(function () use ($year, $user, $reason, $institutionId) {
            if ($year->status === SchoolYearStatus::ARCHIVED) {
                throw new InvalidArgumentException("No se puede activar un año escolar en estado {$year->status->label()}.");
            }

            $previousCurrent = SchoolYear::where('institution_id', $institutionId)
                ->where('is_current', true)
                ->where('id', '!=', $year->id)
                ->first();

            if ($previousCurrent) {
                $previousOldValues = [
                    'is_current' => $previousCurrent->is_current,
                    'is_active' => $previousCurrent->is_active,
                    'status' => $previousCurrent->status->value,
                ];

                $previousCurrent->update([
                    'is_current' => false,
                    'is_active' => false,
                    'status' => SchoolYearStatus::CLOSED,
                ]);

                $this->auditService->log(
                    action: 'DEACTIVATE_SCHOOL_YEAR',
                    auditable: $previousCurrent,
                    oldValues: $previousOldValues,
                    newValues: ['is_current' => false, 'is_active' => false, 'status' => SchoolYearStatus::CLOSED->value],
                    user: $user,
                    reason: "Desactivado por activación del año escolar {$year->name}"
                );
            }

            $oldYearValues = [
                'is_current' => $year->is_current,
                'is_active' => $year->is_active,
                'status' => $year->status->value,
            ];

            $year->update([
                'is_current' => true,
                'is_active' => true,
                'status' => SchoolYearStatus::ACTIVE,
            ]);

            $this->auditService->log(
                action: 'ACTIVATE_SCHOOL_YEAR',
                auditable: $year,
                oldValues: $oldYearValues,
                newValues: ['is_current' => true, 'is_active' => true, 'status' => SchoolYearStatus::ACTIVE->value],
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
        $this->assertOwnership($year);

        return DB::transaction(function () use ($year, $user, $reason) {
            if ($year->status !== SchoolYearStatus::ACTIVE && ! $year->is_current) {
                throw new InvalidArgumentException("Solo se puede cerrar un año escolar activo (estado actual: {$year->status->label()}).");
            }

            $oldValues = [
                'status' => $year->status->value,
                'is_current' => $year->is_current,
                'is_active' => $year->is_active,
            ];

            $year->update([
                'status' => SchoolYearStatus::CLOSED,
                'is_current' => false,
                'is_active' => false,
            ]);

            $this->auditService->log(
                action: 'CLOSE_SCHOOL_YEAR',
                auditable: $year,
                oldValues: $oldValues,
                newValues: ['status' => SchoolYearStatus::CLOSED->value, 'is_current' => false, 'is_active' => false],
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
        $this->assertOwnership($year);

        return DB::transaction(function () use ($year, $user) {
            if ($year->is_current || $year->status === SchoolYearStatus::ACTIVE) {
                throw new InvalidArgumentException('No se puede archivar el año escolar vigente. Ciérrelo o active otro año primero.');
            }

            if ($year->status !== SchoolYearStatus::CLOSED) {
                throw new InvalidArgumentException("Solo se puede archivar un año escolar cerrado (estado actual: {$year->status->label()}).");
            }

            $oldValues = [
                'status' => $year->status->value,
                'is_current' => $year->is_current,
                'is_active' => $year->is_active,
            ];

            $year->update([
                'status' => SchoolYearStatus::ARCHIVED,
                'is_current' => false,
                'is_active' => false,
            ]);

            $this->auditService->log(
                action: 'ARCHIVE_SCHOOL_YEAR',
                auditable: $year,
                oldValues: $oldValues,
                newValues: ['status' => SchoolYearStatus::ARCHIVED->value, 'is_current' => false, 'is_active' => false],
                user: $user,
                reason: "Archivado del año escolar {$year->name}"
            );

            return $year;
        });
    }

    /**
     * Delete a school year if it is not active/current and has no enrollments.
     */
    public function deleteYear(SchoolYear $year, ?User $user = null): void
    {
        $this->assertOwnership($year);

        DB::transaction(function () use ($year, $user) {
            if ($year->is_current || $year->status === SchoolYearStatus::ACTIVE) {
                throw new InvalidArgumentException('No se puede eliminar el año escolar vigente. Ciérrelo o active otro año primero.');
            }

            if ($year->enrollments()->exists()) {
                throw new InvalidArgumentException('No se puede eliminar un año escolar que tiene matrículas registradas.');
            }

            $oldValues = [
                'name' => $year->name,
                'code' => $year->code,
                'status' => $year->status->value,
                'starts_at' => $year->starts_at?->toDateString(),
                'ends_at' => $year->ends_at?->toDateString(),
            ];

            $year->calendars()->with('events')->get()->each(function ($calendar) {
                $calendar->events()->delete();
                $calendar->delete();
            });

            $this->auditService->log(
                action: 'DELETE_SCHOOL_YEAR',
                auditable: $year,
                oldValues: $oldValues,
                newValues: [],
                user: $user,
                reason: "Eliminación del año escolar {$year->name}"
            );

            $year->delete();
        });
    }

    private function assertOwnership(SchoolYear $year): int
    {
        $institutionId = $this->tenantContext->idOrFail();

        if ((int) $year->getAttribute('institution_id') !== $institutionId) {
            throw new InvalidArgumentException('El año escolar no pertenece a la institución activa.');
        }

        return $institutionId;
    }
}
