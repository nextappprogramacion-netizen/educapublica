<?php

namespace App\Modules\InstitutionalManagement\Services;

use App\Models\User;
use App\Modules\InstitutionalManagement\Enums\ClassroomStatus;
use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Grade;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\InstitutionalManagement\Models\Teacher;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AcademicStructureService
{
    public function __construct(
        protected InstitutionalAuditService $auditService
    ) {}

    /**
     * Get complete institutional academic hierarchy: Levels -> Grades -> Classrooms with shifts and active enrollments count.
     *
     * @return Collection<int, EducationalLevel>
     */
    public function getHierarchy(?int $institutionId = null): Collection
    {
        $yearQuery = fn () => SchoolYear::query()->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId));

        $targetYearId = $yearQuery()->where('is_current', true)->value('id')
            ?? $yearQuery()->where('is_active', true)->value('id')
            ?? $yearQuery()->where('status', SchoolYearStatus::DRAFT->value)->orderByDesc('starts_at')->value('id');

        $enrollmentCountConstraint = function ($eq) use ($targetYearId, $institutionId): void {
            $eq->where('status', 'ACTIVE');
            if ($institutionId !== null) {
                $eq->where('institution_id', $institutionId);
            }
            if ($targetYearId !== null) {
                $eq->where('school_year_id', $targetYearId);
            } else {
                $eq->whereRaw('1 = 0');
            }
        };

        return EducationalLevel::query()
            ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId))
            ->with([
                'coordinatorTeacher:id,code,title,first_name,last_name,specialty,email,educational_level_id,status',
                'grades' => function ($q) use ($enrollmentCountConstraint, $institutionId) {
                    $q->when($institutionId !== null, fn ($gq) => $gq->where('institution_id', $institutionId))
                        ->orderBy('display_order')
                        ->with([
                            'classrooms' => function ($cq) use ($enrollmentCountConstraint, $institutionId) {
                                $cq->when($institutionId !== null, fn ($crq) => $crq->where('institution_id', $institutionId))
                                    ->with('shift')
                                    ->withCount(['enrollments as active_enrollments_count' => $enrollmentCountConstraint])
                                    ->orderBy('section');
                            },
                        ]);
                },
                'classrooms' => function ($q) use ($enrollmentCountConstraint, $institutionId) {
                    $q->when($institutionId !== null, fn ($crq) => $crq->where('institution_id', $institutionId))
                        ->with(['gradeModel', 'shift'])
                        ->withCount(['enrollments as active_enrollments_count' => $enrollmentCountConstraint])
                        ->orderBy('grade')
                        ->orderBy('section');
                },
            ])
            ->orderBy('id')
            ->get();
    }

    /**
     * Normalize coordinator fields when a teacher ID or manual name/email is provided.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function resolveLevelCoordinatorData(array $data): array
    {
        if (array_key_exists('coordinator_teacher_id', $data)) {
            $teacherId = ! empty($data['coordinator_teacher_id']) ? (int) $data['coordinator_teacher_id'] : null;
            $data['coordinator_teacher_id'] = $teacherId;

            if ($teacherId !== null) {
                $teacher = Teacher::find($teacherId);
                if ($teacher !== null) {
                    $data['coordinator_name'] = $teacher->full_name;
                    if (empty($data['coordinator_email'])) {
                        $data['coordinator_email'] = $teacher->email;
                    }
                }
            }
        }

        return $data;
    }

    /**
     * Create a new Educational Level.
     *
     * @param  array<string, mixed>  $data
     */
    public function createLevel(array $data, ?User $user = null, ?int $institutionId = null): EducationalLevel
    {
        return DB::transaction(function () use ($data, $user, $institutionId) {
            unset($data['institution_id']);
            $data['code'] = mb_strtoupper(trim((string) $data['code']), 'UTF-8');
            $data['is_active'] = $data['is_active'] ?? true;
            $data = $this->resolveLevelCoordinatorData($data);

            $level = new EducationalLevel;
            $level->forceFill(
                $institutionId !== null
                    ? [...$data, 'institution_id' => $institutionId]
                    : $data
            )->save();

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

            $data = $this->resolveLevelCoordinatorData($data);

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

        if (Teacher::query()->where('educational_level_id', $level->id)->exists()) {
            throw new InvalidArgumentException('No se puede eliminar el nivel educativo porque tiene docentes asociados.');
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
    public function createGrade(array $data, ?User $user = null, ?int $institutionId = null): Grade
    {
        return DB::transaction(function () use ($data, $user, $institutionId) {
            unset($data['institution_id']);

            if ($institutionId !== null) {
                $levelBelongsToInstitution = EducationalLevel::query()
                    ->where('id', $data['educational_level_id'] ?? null)
                    ->where('institution_id', $institutionId)
                    ->exists();

                if (! $levelBelongsToInstitution) {
                    throw new InvalidArgumentException('El nivel educativo seleccionado no pertenece a la institución activa.');
                }
            }

            $grade = new Grade;
            $grade->forceFill(
                $institutionId !== null
                    ? [...$data, 'institution_id' => $institutionId]
                    : $data
            )->save();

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

            if (isset($data['name'])) {
                $targetGradeName = mb_strtoupper(trim((string) $data['name']), 'UTF-8');

                if ($targetGradeName !== $oldName) {
                    foreach ($grade->classrooms as $classroom) {
                        $this->ensureUniqueClassroom(
                            levelId: $grade->educational_level_id,
                            gradeName: $targetGradeName,
                            section: $classroom->section,
                            shiftId: $classroom->school_shift_id,
                            ignoreClassroomId: $classroom->id,
                            institutionId: (int) $grade->institution_id,
                        );
                    }
                }
            }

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
    public function createClassroom(array $data, ?User $user = null, ?int $institutionId = null): Classroom
    {
        return DB::transaction(function () use ($data, $user, $institutionId) {
            unset($data['institution_id']);

            // Auto-fill grade string and sync educational_level_id if grade_id is provided
            if (! empty($data['grade_id'])) {
                $gradeModel = Grade::query()
                    ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId))
                    ->find($data['grade_id']);
                if ($gradeModel) {
                    $data['grade'] = mb_strtoupper(trim($gradeModel->name), 'UTF-8');
                    $data['educational_level_id'] = $gradeModel->educational_level_id;
                } elseif ($institutionId !== null) {
                    throw new InvalidArgumentException('El grado seleccionado no pertenece a la institución activa.');
                }
            }

            foreach (['grade', 'section', 'code', 'description', 'tutor', 'co_tutor'] as $upperField) {
                if (isset($data[$upperField]) && is_string($data[$upperField])) {
                    $trimmed = mb_strtoupper(trim($data[$upperField]), 'UTF-8');
                    $data[$upperField] = ($trimmed === '' && in_array($upperField, ['code', 'description', 'tutor', 'co_tutor'], true))
                        ? null
                        : $trimmed;
                }
            }

            $data = $this->normalizeClassroomStatusPayload($data);
            $levelId = (int) $data['educational_level_id'];
            $gradeId = ! empty($data['grade_id']) ? (int) $data['grade_id'] : null;
            $shiftId = isset($data['school_shift_id']) && $data['school_shift_id'] !== '' ? (int) $data['school_shift_id'] : null;

            $this->ensureActiveParentHierarchy(
                levelId: $levelId,
                gradeId: $gradeId,
                shiftId: $shiftId,
                isClassroomActive: (bool) $data['is_active'],
            );

            $this->ensureUniqueClassroom(
                levelId: $levelId,
                gradeName: (string) $data['grade'],
                section: (string) $data['section'],
                shiftId: $shiftId,
                institutionId: $institutionId,
            );

            $this->ensureNoPhysicalRoomConflict(
                code: $data['code'] ?? null,
                shiftId: $shiftId,
                isClassroomActive: (bool) $data['is_active'],
                institutionId: $institutionId,
            );

            $classroom = new Classroom;
            $classroom->forceFill(
                $institutionId !== null
                    ? [...$data, 'institution_id' => $institutionId]
                    : $data
            )->save();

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
    public function updateClassroom(Classroom $classroom, array $data, ?User $user = null, ?int $institutionId = null): Classroom
    {
        return DB::transaction(function () use ($classroom, $data, $user, $institutionId) {
            $classroomInstitutionId = $classroom->getAttribute('institution_id') !== null
                ? (int) $classroom->getAttribute('institution_id')
                : null;
            $contextInstitutionId = $institutionId ?? (app()->bound(TenantContext::class) ? app(TenantContext::class)->id() : null);

            if (
                $contextInstitutionId !== null
                && $classroomInstitutionId !== null
                && $classroomInstitutionId !== $contextInstitutionId
            ) {
                throw new InvalidArgumentException('El aula seleccionada no pertenece a la institución activa.');
            }

            $effectiveInstitutionId = $classroomInstitutionId ?? $contextInstitutionId;
            unset($data['institution_id']);

            $data = $this->normalizeClassroomStatusPayload($data, $classroom);

            $activeEnrollmentsCount = (int) ($classroom->enrollments()
                ->where('status', 'ACTIVE')
                ->whereHas('schoolYear', fn ($q) => $q->whereIn('status', [
                    SchoolYearStatus::ACTIVE->value,
                    SchoolYearStatus::DRAFT->value,
                ]))
                ->selectRaw('school_year_id, COUNT(*) as total')
                ->groupBy('school_year_id')
                ->pluck('total')
                ->max() ?? 0);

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
                $gradeModel = Grade::query()
                    ->when($effectiveInstitutionId !== null, fn ($q) => $q->where('institution_id', $effectiveInstitutionId))
                    ->find($data['grade_id']);
                if ($gradeModel) {
                    $data['grade'] = mb_strtoupper(trim($gradeModel->name), 'UTF-8');
                    $data['educational_level_id'] = $gradeModel->educational_level_id;
                } elseif ($effectiveInstitutionId !== null) {
                    throw new InvalidArgumentException('El grado seleccionado no pertenece a la institución activa.');
                }
            } elseif (
                isset($data['educational_level_id'])
                && (int) $data['educational_level_id'] !== (int) $classroom->educational_level_id
            ) {
                $data['grade_id'] = null;
            }

            foreach (['grade', 'section', 'code', 'description', 'tutor', 'co_tutor'] as $upperField) {
                if (isset($data[$upperField]) && is_string($data[$upperField])) {
                    $trimmed = mb_strtoupper(trim($data[$upperField]), 'UTF-8');
                    $data[$upperField] = ($trimmed === '' && in_array($upperField, ['code', 'description', 'tutor', 'co_tutor'], true))
                        ? null
                        : $trimmed;
                }
            }

            $targetLevelId = (int) ($data['educational_level_id'] ?? $classroom->educational_level_id);
            $targetGradeId = array_key_exists('grade_id', $data)
                ? ($data['grade_id'] !== null ? (int) $data['grade_id'] : null)
                : $classroom->grade_id;
            $targetGradeName = (string) ($data['grade'] ?? $classroom->grade);
            $targetShiftId = array_key_exists('school_shift_id', $data)
                ? ($data['school_shift_id'] !== null ? (int) $data['school_shift_id'] : null)
                : $classroom->school_shift_id;
            $targetIsActive = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : (bool) $classroom->is_active;
            $targetCode = array_key_exists('code', $data)
                ? $data['code']
                : $classroom->code;

            if (
                (
                    $targetLevelId !== (int) $classroom->educational_level_id
                    || $targetGradeId !== $classroom->grade_id
                    || ($targetGradeId === null && $targetGradeName !== $classroom->grade)
                )
                && $classroom->enrollments()->exists()
            ) {
                throw new InvalidArgumentException('No se puede cambiar el nivel o grado de un aula que ya tiene matrículas registradas.');
            }

            $this->ensureActiveParentHierarchy(
                levelId: $targetLevelId,
                gradeId: $targetGradeId,
                shiftId: $targetShiftId,
                isClassroomActive: $targetIsActive,
                institutionId: $effectiveInstitutionId,
            );

            $this->ensureUniqueClassroom(
                levelId: $targetLevelId,
                gradeName: $targetGradeName,
                section: (string) ($data['section'] ?? $classroom->section),
                shiftId: $targetShiftId,
                ignoreClassroomId: $classroom->id,
                institutionId: $effectiveInstitutionId,
            );

            $this->ensureNoPhysicalRoomConflict(
                code: $targetCode,
                shiftId: $targetShiftId,
                isClassroomActive: $targetIsActive,
                ignoreClassroomId: $classroom->id,
                institutionId: $effectiveInstitutionId,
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
    public function createShift(array $data, ?User $user = null, ?int $institutionId = null): SchoolShift
    {
        return DB::transaction(function () use ($data, $user, $institutionId) {
            unset($data['institution_id']);

            $shift = new SchoolShift;
            $shift->forceFill(
                $institutionId !== null
                    ? [...$data, 'institution_id' => $institutionId]
                    : $data
            )->save();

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
            unset($data['institution_id']);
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
        ?int $ignoreClassroomId = null,
        ?int $institutionId = null,
    ): void {
        $normalizedGrade = mb_strtoupper(trim($gradeName), 'UTF-8');
        $normalizedSection = mb_strtoupper(trim($section), 'UTF-8');

        $query = Classroom::where('educational_level_id', $levelId)
            ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId))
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

    /**
     * Ensure an active classroom is never attached to an inactive EducationalLevel, Grade, or SchoolShift.
     */
    protected function ensureActiveParentHierarchy(
        int $levelId,
        ?int $gradeId,
        ?int $shiftId,
        bool $isClassroomActive,
        ?int $institutionId = null,
    ): void {
        if (! $isClassroomActive) {
            return;
        }

        $institutionId ??= app()->bound(TenantContext::class) ? app(TenantContext::class)->id() : null;

        $level = EducationalLevel::query()
            ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId))
            ->find($levelId);
        if (! $level || ! $level->is_active) {
            throw new InvalidArgumentException('No se puede registrar ni activar una sección en un nivel educativo inactivo.');
        }

        if ($gradeId !== null) {
            $grade = Grade::query()
                ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId))
                ->find($gradeId);
            if (! $grade || ! $grade->is_active) {
                throw new InvalidArgumentException('No se puede registrar ni activar una sección en un grado curricular inactivo.');
            }
        }

        if ($shiftId !== null) {
            $shift = SchoolShift::query()
                ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId))
                ->find($shiftId);
            if (! $shift || ! $shift->is_active) {
                throw new InvalidArgumentException('No se puede registrar ni activar una sección con un turno escolar inactivo.');
            }
        }
    }

    /**
     * Prevent two active sections from occupying the same physical room code during overlapping shifts.
     */
    protected function ensureNoPhysicalRoomConflict(
        ?string $code,
        ?int $shiftId,
        bool $isClassroomActive,
        ?int $ignoreClassroomId = null,
        ?int $institutionId = null,
    ): void {
        if (! $isClassroomActive || $code === null || trim($code) === '') {
            return;
        }

        $normalizedCode = mb_strtoupper(trim($code), 'UTF-8');

        $existingWithCode = Classroom::query()
            ->with([
                'shift' => fn ($q) => $q->when($institutionId !== null, fn ($sq) => $sq->where('institution_id', $institutionId)),
            ])
            ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId))
            ->where('is_active', true)
            ->where('code', $normalizedCode)
            ->when($ignoreClassroomId !== null, fn ($q) => $q->where('id', '!=', $ignoreClassroomId))
            ->get();

        if ($existingWithCode->isEmpty()) {
            return;
        }

        if ($shiftId === null) {
            throw new InvalidArgumentException("El código de aula física '{$normalizedCode}' ya está asignado a otra sección activa. Asigne turnos distintos si comparten el mismo ambiente.");
        }

        $targetShift = SchoolShift::query()
            ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId))
            ->find($shiftId);
        if (! $targetShift) {
            return;
        }

        $targetStart = substr((string) $targetShift->start_time, 0, 5);
        $targetEnd = substr((string) $targetShift->end_time, 0, 5);

        foreach ($existingWithCode as $other) {
            if ($other->school_shift_id === null || (int) $other->school_shift_id === $shiftId) {
                throw new InvalidArgumentException("El código de aula física '{$normalizedCode}' ya está ocupado por la sección {$other->full_name} en el mismo horario.");
            }

            if ($other->shift !== null) {
                $otherStart = substr((string) $other->shift->start_time, 0, 5);
                $otherEnd = substr((string) $other->shift->end_time, 0, 5);

                if ($otherStart < $targetEnd && $otherEnd > $targetStart) {
                    throw new InvalidArgumentException("El código de aula física '{$normalizedCode}' tiene cruce horario con {$other->full_name} ({$other->shift->name}: {$otherStart} - {$otherEnd}).");
                }
            }
        }
    }

    /**
     * Synchronize classroom `status` and `is_active` fields.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeClassroomStatusPayload(array $data, ?Classroom $existing = null): array
    {
        if (array_key_exists('status', $data) && $data['status'] !== null && trim((string) $data['status']) !== '') {
            $normalizedStatus = mb_strtoupper(trim((string) $data['status']), 'UTF-8');
            $data['status'] = $normalizedStatus;
            $data['is_active'] = $normalizedStatus !== ClassroomStatus::Closed->value;

            return $data;
        }

        if (array_key_exists('is_active', $data)) {
            $isActive = (bool) $data['is_active'];
            $data['is_active'] = $isActive;
            if (! $isActive) {
                $data['status'] = ClassroomStatus::Closed->value;
            } elseif ($existing !== null && $existing->status === ClassroomStatus::Enrolling->value) {
                $data['status'] = ClassroomStatus::Enrolling->value;
            } else {
                $data['status'] = ClassroomStatus::Active->value;
            }

            return $data;
        }

        if ($existing === null) {
            $data['is_active'] = true;
            $data['status'] = ClassroomStatus::Active->value;
        }

        return $data;
    }
}
