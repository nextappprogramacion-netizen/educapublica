<?php

namespace App\Modules\InstitutionalManagement\Services;

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Grade;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AcademicStructureService
{
    public function __construct(
        protected InstitutionalAuditService $auditService
    ) {}

    /**
     * Get complete institutional academic hierarchy: Levels -> Grades -> Classrooms with shifts.
     *
     * @return Collection<int, EducationalLevel>
     */
    public function getHierarchy(): Collection
    {
        return EducationalLevel::with([
            'grades' => function ($q) {
                $q->orderBy('display_order')->with([
                    'classrooms' => function ($cq) {
                        $cq->with('shift')->orderBy('section');
                    },
                ]);
            },
            'classrooms' => function ($q) {
                $q->with(['gradeModel', 'shift'])->orderBy('grade')->orderBy('section');
            },
        ])
            ->orderBy('id')
            ->get();
    }

    /**
     * Create a new Grade.
     *
     * @param  array<string, mixed>  $data
     */
    public function createGrade(array $data, ?User $user = null): Grade
    {
        return DB::transaction(function () use ($data, $user) {
            $grade = Grade::create($data);

            $this->auditService->log(
                action: 'CREATE_GRADE',
                auditable: $grade,
                oldValues: null,
                newValues: $grade->toArray(),
                user: $user,
                reason: "Creación de grado: {$grade->name}"
            );

            return $grade;
        });
    }

    /**
     * Update an existing Grade.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateGrade(Grade $grade, array $data, ?User $user = null): Grade
    {
        return DB::transaction(function () use ($grade, $data, $user) {
            $oldValues = $grade->toArray();
            $grade->update($data);

            $this->auditService->log(
                action: 'UPDATE_GRADE',
                auditable: $grade,
                oldValues: $oldValues,
                newValues: $grade->toArray(),
                user: $user,
                reason: "Actualización de grado: {$grade->name}"
            );

            return $grade;
        });
    }

    /**
     * Delete or deactivate Grade safely.
     */
    public function deleteGrade(Grade $grade, ?User $user = null): void
    {
        if ($grade->classrooms()->exists()) {
            throw new InvalidArgumentException('No se puede eliminar el grado porque tiene secciones o aulas asociadas.');
        }

        DB::transaction(function () use ($grade, $user) {
            $oldValues = $grade->toArray();
            $grade->delete();

            $this->auditService->log(
                action: 'DELETE_GRADE',
                auditable: $grade,
                oldValues: $oldValues,
                newValues: null,
                user: $user,
                reason: "Eliminación de grado: {$grade->name}"
            );
        });
    }

    /**
     * Create a new classroom/section.
     *
     * @param  array<string, mixed>  $data
     */
    public function createClassroom(array $data, ?User $user = null): Classroom
    {
        return DB::transaction(function () use ($data, $user) {
            // Auto-fill grade string if grade_id is provided
            if (! empty($data['grade_id']) && empty($data['grade'])) {
                $gradeModel = Grade::find($data['grade_id']);
                if ($gradeModel) {
                    $data['grade'] = $gradeModel->name;
                    $data['educational_level_id'] = $gradeModel->educational_level_id;
                }
            }

            $classroom = Classroom::create($data);

            $this->auditService->log(
                action: 'CREATE_CLASSROOM',
                auditable: $classroom,
                oldValues: null,
                newValues: $classroom->toArray(),
                user: $user,
                reason: "Creación de aula: {$classroom->full_name}"
            );

            return $classroom;
        });
    }

    /**
     * Update an existing classroom/section.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateClassroom(Classroom $classroom, array $data, ?User $user = null): Classroom
    {
        return DB::transaction(function () use ($classroom, $data, $user) {
            $oldValues = $classroom->toArray();

            if (! empty($data['grade_id'])) {
                $gradeModel = Grade::find($data['grade_id']);
                if ($gradeModel) {
                    $data['grade'] = $gradeModel->name;
                    $data['educational_level_id'] = $gradeModel->educational_level_id;
                }
            }

            $classroom->update($data);

            $this->auditService->log(
                action: 'UPDATE_CLASSROOM',
                auditable: $classroom,
                oldValues: $oldValues,
                newValues: $classroom->toArray(),
                user: $user,
                reason: "Actualización de aula: {$classroom->full_name}"
            );

            return $classroom;
        });
    }

    /**
     * Create or update shift.
     *
     * @param  array<string, mixed>  $data
     */
    public function createShift(array $data, ?User $user = null): SchoolShift
    {
        return DB::transaction(function () use ($data, $user) {
            $shift = SchoolShift::create($data);

            $this->auditService->log(
                action: 'CREATE_SHIFT',
                auditable: $shift,
                oldValues: null,
                newValues: $shift->toArray(),
                user: $user,
                reason: "Creación de turno: {$shift->name}"
            );

            return $shift;
        });
    }

    /**
     * Update shift.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateShift(SchoolShift $shift, array $data, ?User $user = null): SchoolShift
    {
        return DB::transaction(function () use ($shift, $data, $user) {
            $oldValues = $shift->toArray();
            $shift->update($data);

            $this->auditService->log(
                action: 'UPDATE_SHIFT',
                auditable: $shift,
                oldValues: $oldValues,
                newValues: $shift->toArray(),
                user: $user,
                reason: "Actualización de turno: {$shift->name}"
            );

            return $shift;
        });
    }
}
