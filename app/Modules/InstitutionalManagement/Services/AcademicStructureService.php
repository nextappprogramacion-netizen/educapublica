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
     * Create a new Educational Level.
     *
     * @param  array<string, mixed>  $data
     */
    public function createLevel(array $data, ?User $user = null): EducationalLevel
    {
        return DB::transaction(function () use ($data, $user) {
            $data['code'] = mb_strtoupper(trim((string) $data['code']), 'UTF-8');
            $data['is_active'] = $data['is_active'] ?? true;

            $level = EducationalLevel::create($data);

            $this->auditService->log(
                action: 'CREATE_LEVEL',
                auditable: $level,
                oldValues: null,
                newValues: $level->toArray(),
                user: $user,
                reason: "Creación de nivel educativo: {$level->name}"
            );

            return $level;
        });
    }

    /**
     * Update an existing Educational Level.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateLevel(EducationalLevel $level, array $data, ?User $user = null): EducationalLevel
    {
        return DB::transaction(function () use ($level, $data, $user) {
            if (
                array_key_exists('is_active', $data)
                && $data['is_active'] === false
                && ($level->grades()->active()->exists() || $level->classrooms()->active()->exists())
            ) {
                throw new InvalidArgumentException('No se puede desactivar el nivel educativo porque tiene grados o aulas activas asociadas.');
            }

            if (isset($data['code'])) {
                $data['code'] = mb_strtoupper(trim((string) $data['code']), 'UTF-8');
            }

            $oldValues = $level->toArray();
            $level->update($data);

            $this->auditService->log(
                action: 'UPDATE_LEVEL',
                auditable: $level,
                oldValues: $oldValues,
                newValues: $level->toArray(),
                user: $user,
                reason: "Actualización de nivel educativo: {$level->name}"
            );

            return $level;
        });
    }

    /**
     * Delete an Educational Level safely.
     */
    public function deleteLevel(EducationalLevel $level, ?User $user = null): void
    {
        if ($level->grades()->exists() || $level->classrooms()->exists()) {
            throw new InvalidArgumentException('No se puede eliminar el nivel educativo porque tiene grados o aulas asociadas.');
        }

        DB::transaction(function () use ($level, $user) {
            $oldValues = $level->toArray();
            $level->delete();

            $this->auditService->log(
                action: 'DELETE_LEVEL',
                auditable: $level,
                oldValues: $oldValues,
                newValues: null,
                user: $user,
                reason: "Eliminación de nivel educativo: {$level->name}"
            );
        });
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
            if (array_key_exists('is_active', $data) && $data['is_active'] === false && $grade->classrooms()->active()->exists()) {
                throw new InvalidArgumentException('No se puede desactivar el grado porque tiene secciones o aulas activas asociadas.');
            }

            $oldValues = $grade->toArray();
            $oldName = $grade->name;
            $grade->update($data);

            if (isset($data['name']) && $grade->name !== $oldName) {
                $grade->classrooms()->update([
                    'grade' => mb_strtoupper(trim($grade->name), 'UTF-8'),
                ]);
            }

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
            // Auto-fill grade string and sync educational_level_id if grade_id is provided
            if (! empty($data['grade_id'])) {
                $gradeModel = Grade::find($data['grade_id']);
                if ($gradeModel) {
                    $data['grade'] = $gradeModel->name;
                    $data['educational_level_id'] = $gradeModel->educational_level_id;
                }
            }

            $this->ensureUniqueClassroom(
                levelId: (int) $data['educational_level_id'],
                gradeName: (string) $data['grade'],
                section: (string) $data['section'],
                shiftId: isset($data['school_shift_id']) ? (int) $data['school_shift_id'] : null,
            );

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
            $activeEnrollmentsCount = $classroom->enrollments()->where('status', 'ACTIVE')->count();

            if (
                array_key_exists('is_active', $data)
                && $data['is_active'] === false
                && $activeEnrollmentsCount > 0
            ) {
                throw new InvalidArgumentException('No se puede desactivar el aula porque tiene estudiantes matriculados activos.');
            }

            if (
                array_key_exists('capacity', $data)
                && $data['capacity'] !== null
                && (int) $data['capacity'] < $activeEnrollmentsCount
            ) {
                throw new InvalidArgumentException("El aforo ({$data['capacity']}) no puede ser menor al número de estudiantes matriculados activos ({$activeEnrollmentsCount}).");
            }

            $oldValues = $classroom->toArray();

            if (! empty($data['grade_id'])) {
                $gradeModel = Grade::find($data['grade_id']);
                if ($gradeModel) {
                    $data['grade'] = $gradeModel->name;
                    $data['educational_level_id'] = $gradeModel->educational_level_id;
                }
            }

            $targetLevelId = (int) ($data['educational_level_id'] ?? $classroom->educational_level_id);
            $targetGradeId = array_key_exists('grade_id', $data)
                ? ($data['grade_id'] !== null ? (int) $data['grade_id'] : null)
                : $classroom->grade_id;

            if (
                ($targetLevelId !== (int) $classroom->educational_level_id || $targetGradeId !== $classroom->grade_id)
                && $classroom->enrollments()->exists()
            ) {
                throw new InvalidArgumentException('No se puede cambiar el nivel o grado de un aula que ya tiene matrículas registradas.');
            }

            $this->ensureUniqueClassroom(
                levelId: (int) ($data['educational_level_id'] ?? $classroom->educational_level_id),
                gradeName: (string) ($data['grade'] ?? $classroom->grade),
                section: (string) ($data['section'] ?? $classroom->section),
                shiftId: array_key_exists('school_shift_id', $data)
                    ? ($data['school_shift_id'] !== null ? (int) $data['school_shift_id'] : null)
                    : $classroom->school_shift_id,
                ignoreClassroomId: $classroom->id,
            );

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
     * Delete classroom/section safely.
     */
    public function deleteClassroom(Classroom $classroom, ?User $user = null): void
    {
        if ($classroom->enrollments()->exists()) {
            throw new InvalidArgumentException('No se puede eliminar el aula porque tiene estudiantes matriculados o con historial en ella.');
        }

        if (DB::getSchemaBuilder()->hasTable('attendance_sessions')) {
            if (DB::table('attendance_sessions')->where('classroom_id', $classroom->id)->exists()) {
                throw new InvalidArgumentException('No se puede eliminar el aula porque tiene registros o sesiones de asistencia asociadas.');
            }
        }

        DB::transaction(function () use ($classroom, $user) {
            $oldValues = $classroom->toArray();
            $classroom->delete();

            $this->auditService->log(
                action: 'DELETE_CLASSROOM',
                auditable: $classroom,
                oldValues: $oldValues,
                newValues: null,
                user: $user,
                reason: "Eliminación de aula: {$classroom->full_name}"
            );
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
            if (array_key_exists('is_active', $data) && $data['is_active'] === false && $shift->classrooms()->active()->exists()) {
                throw new InvalidArgumentException('No se puede desactivar el turno porque tiene secciones o aulas activas asignadas.');
            }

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

    /**
     * Delete a school shift safely when it has no classrooms assigned.
     */
    public function deleteShift(SchoolShift $shift, ?User $user = null): void
    {
        if ($shift->classrooms()->exists()) {
            throw new InvalidArgumentException('No se puede eliminar el turno porque tiene secciones o aulas asignadas.');
        }

        DB::transaction(function () use ($shift, $user) {
            $oldValues = $shift->toArray();
            $shift->delete();

            $this->auditService->log(
                action: 'DELETE_SHIFT',
                auditable: $shift,
                oldValues: $oldValues,
                newValues: null,
                user: $user,
                reason: "Eliminación de turno: {$shift->name}"
            );
        });
    }

    /**
     * Prevent creating or updating duplicate classrooms within the same level, grade, section, and shift.
     */
    protected function ensureUniqueClassroom(
        int $levelId,
        string $gradeName,
        string $section,
        ?int $shiftId,
        ?int $ignoreClassroomId = null
    ): void {
        $normalizedGrade = mb_strtoupper(trim($gradeName), 'UTF-8');
        $normalizedSection = mb_strtoupper(trim($section), 'UTF-8');

        $query = Classroom::where('educational_level_id', $levelId)
            ->where('grade', $normalizedGrade)
            ->where('section', $normalizedSection)
            ->when(
                $shiftId !== null,
                fn ($q) => $q->where('school_shift_id', $shiftId),
                fn ($q) => $q->whereNull('school_shift_id')
            )
            ->when($ignoreClassroomId !== null, fn ($q) => $q->where('id', '!=', $ignoreClassroomId));

        if ($query->exists()) {
            throw new InvalidArgumentException("Ya existe una sección '{$normalizedSection}' registrada para {$normalizedGrade} en el mismo nivel y turno.");
        }
    }
}
