<?php

namespace App\Modules\InstitutionalManagement\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InstitutionalManagement\Actions\CreateClassroom;
use App\Modules\InstitutionalManagement\Actions\CreateGrade;
use App\Modules\InstitutionalManagement\Enums\ClassroomStatus;
use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\InstitutionalManagement\Models\Classroom;
use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\Grade;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\InstitutionalManagement\Models\Teacher;
use App\Modules\InstitutionalManagement\Requests\StoreGradeRequest;
use App\Modules\InstitutionalManagement\Services\AcademicStructureService;
use App\Modules\Students\Actions\AssignStudentClassroom;
use App\Modules\Students\Actions\CreateStudent;
use App\Modules\Students\Enums\EnrollmentStatus;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Services\StudentService;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantPermissions;
use BackedEnum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class AcademicStructureController extends Controller
{
    public function __construct(
        protected AcademicStructureService $service
    ) {}

    /**
     * Classrooms / sections independent view.
     */
    public function classrooms(
        Request $request,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): Response {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.classrooms.view')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();
        $canManage = $tenantPermissions->allows($user, 'institutional.classrooms.create')
            || $tenantPermissions->allows($user, 'institutional.classrooms.update')
            || $tenantPermissions->allows($user, 'institutional.classrooms.delete');

        return Inertia::render('institutional/structure/Classrooms', [
            ...$this->sharedStructurePayload($institutionId, $canManage),
            ...$this->classroomsModalPayload(institutionId: $institutionId),
        ]);
    }

    /**
     * Create classroom / section standalone view.
     */
    public function createClassroom(
        Request $request,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): Response {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.classrooms.create')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();

        $levelId = $request->integer('level_id') ?: null;
        $gradeId = $request->integer('grade_id') ?: null;
        $shiftId = $request->integer('shift_id') ?: null;
        $capacity = $request->integer('capacity') ?: null;
        $grade = $request->filled('grade') ? mb_strtoupper(trim((string) $request->string('grade')), 'UTF-8') : null;
        $section = $request->filled('section') ? mb_strtoupper(trim((string) $request->string('section')), 'UTF-8') : null;

        return Inertia::render('institutional/structure/classrooms/Create', [
            ...$this->sharedStructurePayload($institutionId, true),
            ...$this->classroomsModalPayload(includeStudents: false, institutionId: $institutionId),
            'availableStudents' => $this->availableStudentsForClassroom(institutionId: $institutionId),
            'initialDefaults' => [
                'level_id' => $levelId,
                'grade_id' => $gradeId,
                'grade' => $grade,
                'shift_id' => $shiftId,
                'capacity' => $capacity,
                'section' => $section,
            ],
        ]);
    }

    /**
     * Edit classroom / section standalone view.
     */
    public function editClassroom(
        Request $request,
        Classroom $classroom,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): Response {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.classrooms.update')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();
        if ((int) $classroom->getAttribute('institution_id') !== $institutionId) {
            abort(404);
        }

        $targetYear = SchoolYear::query()
            ->where('institution_id', $institutionId)
            ->where('is_current', true)
            ->first()
            ?? SchoolYear::query()
                ->where('institution_id', $institutionId)
                ->where('is_active', true)
                ->first();

        $classroom->load(['educationalLevel', 'gradeModel', 'shift']);
        $classroom->loadCount([
            'enrollments as active_enrollments_count' => function ($query) use ($targetYear, $institutionId): void {
                $query->where('institution_id', $institutionId)->where('status', 'ACTIVE');
                if ($targetYear !== null) {
                    $query->where('school_year_id', $targetYear->id);
                } else {
                    $query->whereRaw('1 = 0');
                }
            },
        ]);

        $modalPayload = $this->classroomsModalPayload(classroomId: $classroom->id, institutionId: $institutionId);

        return Inertia::render('institutional/structure/classrooms/Edit', [
            ...$this->sharedStructurePayload($institutionId, true),
            'currentSchoolYear' => $modalPayload['currentSchoolYear'],
            'institutionTolerances' => $modalPayload['institutionTolerances'],
            'classroomStudents' => $modalPayload['classroomStudents'][$classroom->id] ?? [],
            'availableStudents' => $this->availableStudentsForClassroom($classroom->id, $institutionId),
            'classroom' => $classroom,
        ]);
    }

    /**
     * Grades independent view.
     */
    public function grades(
        Request $request,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): Response {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.grades.view')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();
        $canManage = $tenantPermissions->allows($user, 'institutional.grades.create')
            || $tenantPermissions->allows($user, 'institutional.grades.update')
            || $tenantPermissions->allows($user, 'institutional.grades.delete');

        return Inertia::render(
            'institutional/structure/Grades',
            $this->sharedStructurePayload($institutionId, $canManage),
        );
    }

    /**
     * Educational levels independent view.
     */
    public function levels(
        Request $request,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): Response {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.levels.view')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();

        $targetYear = SchoolYear::query()
            ->where('institution_id', $institutionId)
            ->where('is_current', true)
            ->first()
            ?? SchoolYear::query()
                ->where('institution_id', $institutionId)
                ->where('is_active', true)
                ->first()
            ?? SchoolYear::query()
                ->where('institution_id', $institutionId)
                ->orderByDesc('starts_at')
                ->first();

        $institution = Institution::find($institutionId);

        $teachers = Teacher::query()
            ->where('institution_id', $institutionId)
            ->where('status', '!=', 'INACTIVE')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get([
                'id',
                'code',
                'document_number',
                'title',
                'first_name',
                'last_name',
                'specialty',
                'email',
                'educational_level_id',
                'status',
            ]);

        $canManage = $tenantPermissions->allows($user, 'institutional.levels.create')
            || $tenantPermissions->allows($user, 'institutional.levels.update')
            || $tenantPermissions->allows($user, 'institutional.levels.delete');

        return Inertia::render('institutional/structure/Levels', [
            ...$this->sharedStructurePayload($institutionId, $canManage),
            'teachers' => $teachers,
            'currentSchoolYear' => $targetYear ? [
                'id' => $targetYear->id,
                'name' => mb_strtoupper((string) $targetYear->name, 'UTF-8'),
                'status' => $targetYear->status instanceof BackedEnum
                    ? (string) $targetYear->status->value
                    : (string) $targetYear->status,
            ] : null,
            'institution' => $institution ? [
                'name' => $institution->name,
                'modular_code' => $institution->modular_code,
            ] : null,
        ]);
    }

    /**
     * Physical rooms independent view.
     */
    public function rooms(
        Request $request,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): Response {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.structure.view')) {
            abort(403);
        }

        return Inertia::render('institutional/structure/Rooms', $this->sharedStructurePayload($tenantContext->idOrFail()));
    }

    /**
     * School shifts independent view.
     */
    public function shifts(
        Request $request,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): Response {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.shifts.view')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();
        $canManage = $tenantPermissions->allows($user, 'institutional.shifts.create')
            || $tenantPermissions->allows($user, 'institutional.shifts.update')
            || $tenantPermissions->allows($user, 'institutional.shifts.delete');

        return Inertia::render(
            'institutional/structure/Shifts',
            $this->sharedStructurePayload($institutionId, $canManage),
        );
    }

    /**
     * Capacity and infrastructure independent view.
     */
    public function capacity(
        Request $request,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): Response {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.structure.view')) {
            abort(403);
        }

        return Inertia::render('institutional/structure/Capacity', $this->sharedStructurePayload($tenantContext->idOrFail()));
    }

    /**
     * Academic period configuration independent view.
     */
    public function academicPeriod(
        Request $request,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): Response {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.structure.view')) {
            abort(403);
        }

        return Inertia::render('institutional/structure/AcademicPeriod', $this->sharedStructurePayload($tenantContext->idOrFail()));
    }

    /**
     * Institutional enrollments independent view.
     */
    public function enrollments(
        Request $request,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): Response {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.enrollments.view')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();
        $owned = fn ($query) => $query->where('institution_id', $institutionId);

        $schoolYears = SchoolYear::query()
            ->where('institution_id', $institutionId)
            ->orderByDesc('name')
            ->get(['id', 'name', 'starts_at', 'ends_at', 'is_active', 'is_current', 'status']);
        $requestedYearId = $request->integer('school_year_id');
        $selectedYear = $requestedYearId > 0
            ? $schoolYears->firstWhere('id', $requestedYearId)
            : $this->resolveTargetSchoolYear($institutionId);

        $targetYearId = $selectedYear?->id;

        $enrollments = StudentEnrollment::query()
            ->where('institution_id', $institutionId)
            ->with([
                'student' => fn ($q) => $q->where('institution_id', $institutionId)->select([
                    'id', 'code', 'document_type', 'document_number', 'first_name', 'last_name',
                    'photo_path', 'status', 'guardian_name', 'guardian_relationship', 'guardian_phone', 'created_at',
                ]),
                'classroom' => fn ($q) => $q->where('institution_id', $institutionId)->select([
                    'id', 'educational_level_id', 'school_shift_id', 'grade', 'section', 'code', 'capacity',
                ]),
                'classroom.educationalLevel' => fn ($q) => $q->where('institution_id', $institutionId)->select(['id', 'name', 'code']),
                'classroom.shift' => fn ($q) => $q->where('institution_id', $institutionId)->select(['id', 'name', 'code']),
                'schoolYear' => fn ($q) => $q->where('institution_id', $institutionId)->select(['id', 'name', 'is_active', 'is_current']),
            ])
            ->whereHas('student', $owned)
            ->when(
                $requestedYearId > 0,
                fn ($q) => $q->where('school_year_id', $targetYearId ?? 0),
                fn ($q) => $q->when($targetYearId !== null, fn ($inner) => $inner->where('school_year_id', $targetYearId))
            )
            ->orderByDesc('id')
            ->get();

        $levels = EducationalLevel::query()
            ->where('institution_id', $institutionId)
            ->active()
            ->orderBy('id')
            ->get(['id', 'name', 'code']);
        $shifts = SchoolShift::query()
            ->where('institution_id', $institutionId)
            ->active()
            ->orderBy('start_time')
            ->get(['id', 'name', 'code']);
        $activeClassrooms = Classroom::query()
            ->where('institution_id', $institutionId)
            ->where('is_active', true)
            ->get(['id', 'educational_level_id', 'school_shift_id', 'grade', 'section', 'capacity']);

        $totalCapacity = (int) $activeClassrooms->sum('capacity');
        $activeEnrollments = $enrollments->filter(fn (StudentEnrollment $e): bool => $e->status === EnrollmentStatus::Active);
        $totalEnrolled = $activeEnrollments->count();
        $occupancyPct = $totalCapacity > 0 ? round(($totalEnrolled / $totalCapacity) * 100, 1) : 0.0;
        $freeVacancies = max(0, $totalCapacity - $totalEnrolled);

        $officialCount = $activeEnrollments->filter(
            fn (StudentEnrollment $e): bool => ! empty($e->student?->document_number)
        )->count();
        $pendingDocsCount = $activeEnrollments->count() - $officialCount;
        $otherCount = $enrollments->count() - $activeEnrollments->count();
        $validatedPct = $totalEnrolled > 0 ? round(($officialCount / $totalEnrolled) * 100, 1) : 0.0;

        $occupiedClassroomIds = $activeEnrollments->pluck('classroom_id')->filter()->unique()->count();

        $byLevel = [];
        foreach ($levels as $lvl) {
            $lvlEnrolled = $activeEnrollments->filter(
                fn (StudentEnrollment $e): bool => $e->classroom?->educational_level_id === $lvl->id
            )->count();
            $lvlCapacity = (int) $activeClassrooms
                ->where('educational_level_id', $lvl->id)
                ->sum('capacity');
            $byLevel[(string) $lvl->id] = [
                'enrolled' => $lvlEnrolled,
                'capacity' => $lvlCapacity,
            ];
        }

        $institution = Institution::find($institutionId);

        return Inertia::render('institutional/Enrollments', [
            'enrollments' => $enrollments,
            'levels' => $levels,
            'shifts' => $shifts,
            'schoolYears' => $schoolYears,
            'selectedYearId' => $targetYearId,
            'institutionName' => $institution?->trade_name ?: ($institution?->name ?: 'Institución Educativa'),
            'canManage' => $tenantPermissions->allows($user, 'institutional.enrollments.create'),
            'stats' => [
                'total_enrollments' => $enrollments->count(),
                'total_enrolled' => $totalEnrolled,
                'total_capacity' => $totalCapacity,
                'occupancy_pct' => $occupancyPct,
                'free_vacancies' => $freeVacancies,
                'official_count' => $officialCount,
                'pending_docs_count' => $pendingDocsCount,
                'other_count' => $otherCount,
                'validated_pct' => $validatedPct,
                'occupied_classrooms' => $occupiedClassroomIds,
                'total_classrooms' => $activeClassrooms->count(),
                'by_level' => $byLevel,
            ],
        ]);
    }

    /**
     * Display the standalone enrollment creation view.
     */
    public function createEnrollment(
        Request $request,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): Response {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.enrollments.create')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();

        $schoolYears = SchoolYear::query()
            ->where('institution_id', $institutionId)
            ->orderByDesc('name')
            ->get(['id', 'name', 'starts_at', 'ends_at', 'is_active', 'is_current', 'status']);
        $targetYear = $this->resolveTargetSchoolYear($institutionId);
        $targetYearId = $targetYear?->id;

        $levels = EducationalLevel::query()
            ->where('institution_id', $institutionId)
            ->active()
            ->orderBy('id')
            ->get(['id', 'name', 'code']);

        $countsRaw = StudentEnrollment::query()
            ->where('institution_id', $institutionId)
            ->where('status', EnrollmentStatus::Active->value)
            ->selectRaw('school_year_id, classroom_id, COUNT(*) as total')
            ->groupBy('school_year_id', 'classroom_id')
            ->get();

        $enrollmentsByYearClassroom = [];
        $activeCountsByClassroom = [];
        foreach ($countsRaw as $row) {
            $enrollmentsByYearClassroom["{$row->school_year_id}:{$row->classroom_id}"] = (int) $row->total;
            if ($targetYearId !== null && (int) $row->school_year_id === (int) $targetYearId) {
                $activeCountsByClassroom[(int) $row->classroom_id] = (int) $row->total;
            }
        }

        $classrooms = Classroom::query()
            ->where('institution_id', $institutionId)
            ->with([
                'educationalLevel' => fn ($q) => $q->where('institution_id', $institutionId)->select(['id', 'name', 'code']),
                'shift' => fn ($q) => $q->where('institution_id', $institutionId)->select(['id', 'name', 'code', 'start_time', 'end_time']),
            ])
            ->where('is_active', true)
            ->orderBy('educational_level_id')
            ->orderBy('grade')
            ->orderBy('section')
            ->get(['id', 'educational_level_id', 'school_shift_id', 'grade', 'section', 'code', 'capacity'])
            ->map(function (Classroom $classroom) use ($activeCountsByClassroom): array {
                $enrolled = (int) ($activeCountsByClassroom[$classroom->id] ?? 0);
                $capacity = (int) ($classroom->capacity ?? 0);

                return [
                    'id' => $classroom->id,
                    'educational_level_id' => $classroom->educational_level_id,
                    'school_shift_id' => $classroom->school_shift_id,
                    'grade' => $classroom->grade,
                    'section' => $classroom->section,
                    'code' => $classroom->code,
                    'capacity' => $capacity,
                    'enrolled_count' => $enrolled,
                    'free_vacancies' => $capacity > 0 ? max(0, $capacity - $enrolled) : 0,
                    'educational_level' => $classroom->educationalLevel,
                    'shift' => $classroom->shift,
                ];
            })
            ->values();

        $existingStudents = Student::query()
            ->where('institution_id', $institutionId)
            ->where('status', StudentStatus::Active->value)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get([
                'id',
                'code',
                'document_type',
                'document_number',
                'first_name',
                'last_name',
                'birth_date',
                'gender',
                'address',
                'phone',
                'email',
                'guardian_name',
                'guardian_relationship',
                'guardian_phone',
                'guardian_document_number',
                'guardian_email',
            ]);

        $institution = Institution::find($institutionId);
        $nextEnrollmentSeq = StudentEnrollment::query()->where('institution_id', $institutionId)->count() + 1;
        $yearName = $targetYear?->name ?? now()->format('Y');

        return Inertia::render('institutional/enrollments/Create', [
            'levels' => $levels,
            'classrooms' => $classrooms,
            'enrollmentsByYearClassroom' => $enrollmentsByYearClassroom,
            'schoolYears' => $schoolYears,
            'selectedYearId' => $targetYearId,
            'existingStudents' => $existingStudents,
            'institutionName' => $institution?->trade_name ?: ($institution?->name ?: 'Institución Educativa'),
            'suggestedSolicitudeCode' => sprintf('SOL-MAT-%s-%05d', $yearName, $nextEnrollmentSeq),
        ]);
    }

    /**
     * Store a new enrollment (creating a new student or enrolling an existing student).
     */
    public function storeEnrollment(
        Request $request,
        CreateStudent $createStudent,
        AssignStudentClassroom $assignStudentClassroom,
        StudentService $studentService,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): RedirectResponse {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.enrollments.create')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();

        if ($request->filled('student_id')) {
            $rawStudentId = $request->input('student_id');
            $student = is_numeric($rawStudentId)
                ? Student::where('institution_id', $institutionId)->findOrFail((int) $rawStudentId)
                : null;

            $validated = $request->validate([
                'student_id' => ['required', 'integer'],
                'classroom_id' => ['required', 'integer', Rule::exists('classrooms', 'id')->where('institution_id', $institutionId)],
                'school_year_id' => ['required', 'integer', Rule::exists('school_years', 'id')->where('institution_id', $institutionId)],
                'enrolled_at' => ['nullable', 'date'],
                'address' => ['nullable', 'string', 'max:255'],
                'phone' => ['nullable', 'string', 'max:30'],
                'guardian_name' => ['nullable', 'string', 'max:150'],
                'guardian_relationship' => ['nullable', 'string', 'max:50'],
                'guardian_phone' => ['nullable', 'string', 'max:30'],
                'guardian_document_number' => ['nullable', 'string', 'max:20'],
                'guardian_email' => ['nullable', 'email', 'max:150'],
                'photo' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            ], [
                'classroom_id.required' => 'Debe seleccionar una sección / aula destino.',
                'school_year_id.required' => 'Debe seleccionar el año lectivo.',
            ]);

            $student ??= Student::where('institution_id', $institutionId)->findOrFail((int) $validated['student_id']);

            DB::transaction(function () use ($request, $student, $validated, $assignStudentClassroom, $studentService): void {
                $updates = array_filter([
                    'address' => $validated['address'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                    'guardian_name' => $validated['guardian_name'] ?? null,
                    'guardian_relationship' => $validated['guardian_relationship'] ?? null,
                    'guardian_phone' => $validated['guardian_phone'] ?? null,
                    'guardian_document_number' => $validated['guardian_document_number'] ?? null,
                    'guardian_email' => $validated['guardian_email'] ?? null,
                ], fn (mixed $v): bool => $v !== null && $v !== '');

                if ($request->hasFile('photo')) {
                    $studentService->deletePhoto($student->photo_path);
                    $updates['photo_path'] = $studentService->storePhoto($request->file('photo'));
                }

                if ($updates !== []) {
                    $student->update($updates);
                }

                $assignStudentClassroom->execute(
                    student: $student,
                    classroomId: (int) $validated['classroom_id'],
                    schoolYearId: (int) $validated['school_year_id'],
                    enrolledAt: $validated['enrolled_at'] ?? null,
                );
            });

            return redirect()
                ->route('institutional.enrollments.index')
                ->with('success', "Matrícula registrada correctamente para {$student->full_name}.");
        }

        $normalizedInput = [];
        if ($request->has('document_type') && is_string($request->input('document_type'))) {
            $normalizedInput['document_type'] = mb_strtoupper(trim($request->input('document_type')), 'UTF-8');
        }
        if ($request->has('document_number') && is_string($request->input('document_number'))) {
            $normalizedInput['document_number'] = mb_strtoupper(trim($request->input('document_number')), 'UTF-8');
        }
        if ($normalizedInput !== []) {
            $request->merge($normalizedInput);
        }

        $rawDocType = $request->filled('document_type') ? (string) $request->input('document_type') : null;
        $effectiveDocType = $rawDocType ?? 'DNI';

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:150'],
            'document_type' => ['nullable', 'string', 'max:20'],
            'document_number' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('students', 'document_number')
                    ->where('institution_id', $institutionId)
                    ->where('document_type', $rawDocType)
                    ->whereNull('deleted_at'),
                function (string $attribute, mixed $value, \Closure $fail) use ($effectiveDocType): void {
                    if ($value === null || trim((string) $value) === '') {
                        return;
                    }
                    $doc = mb_strtoupper(trim((string) $value), 'UTF-8');
                    if ($effectiveDocType === 'DNI' && preg_match('/^\d{8}$/', $doc) !== 1) {
                        $fail('El DNI debe contener exactamente 8 dígitos numéricos.');
                    }
                },
            ],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'photo' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'classroom_id' => ['required', 'integer', Rule::exists('classrooms', 'id')->where('institution_id', $institutionId)],
            'school_year_id' => ['required', 'integer', Rule::exists('school_years', 'id')->where('institution_id', $institutionId)],
            'enrolled_at' => ['nullable', 'date'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_relationship' => ['nullable', 'string', 'max:50'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'guardian_document_number' => ['nullable', 'string', 'max:20'],
            'guardian_email' => ['nullable', 'email', 'max:150'],
        ], [
            'first_name.required' => 'Los nombres del estudiante son obligatorios.',
            'last_name.required' => 'Los apellidos del estudiante son obligatorios.',
            'classroom_id.required' => 'Debe seleccionar una sección / aula destino.',
            'school_year_id.required' => 'Debe seleccionar el año lectivo.',
            'document_number.unique' => 'El número de documento ya está registrado para otro estudiante.',
            'birth_date.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
        ]);

        $student = $createStudent->execute($validated, $request->file('photo'));

        return redirect()
            ->route('institutional.enrollments.index')
            ->with('success', "Estudiante {$student->full_name} inscrito y matriculado correctamente.");
    }

    /**
     * Institutional teachers independent view.
     */
    public function teachers(): Response
    {
        Gate::authorize('view', Institution::class);

        return Inertia::render('institutional/Teachers');
    }

    /**
     * Shared payload for educational structure views.
     *
     * @return array<string, mixed>
     */
    protected function sharedStructurePayload(int $institutionId, ?bool $canManage = null): array
    {
        $hierarchy = $this->service->getHierarchy($institutionId);
        $user = request()->user();
        $canManage = $canManage !== false
            && $user !== null
            && app(TenantPermissions::class)->allows($user, 'institutional.structure.manage');

        $allShifts = SchoolShift::query()
            ->where('institution_id', $institutionId)
            ->orderBy('start_time')
            ->get();

        return [
            'hierarchy' => $hierarchy,
            'levels' => $hierarchy
                ->filter(fn (EducationalLevel $level): bool => (bool) $level->is_active)
                ->values(),
            'grades' => Grade::query()
                ->where('institution_id', $institutionId)
                ->with(['level' => fn ($query) => $query->where('institution_id', $institutionId)])
                ->active()
                ->orderBy('display_order')
                ->get(),
            'shifts' => $allShifts
                ->filter(fn (SchoolShift $shift): bool => (bool) $shift->is_active)
                ->values(),
            'allShifts' => $allShifts,
            'canManage' => $canManage,
        ];
    }

    protected function resolveTargetSchoolYear(?int $institutionId = null): ?SchoolYear
    {
        $yearQuery = fn () => SchoolYear::query()
            ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId));

        return $yearQuery()->where('is_current', true)->first()
            ?? $yearQuery()->where('is_active', true)->first()
            ?? $yearQuery()->where('status', SchoolYearStatus::DRAFT->value)->orderByDesc('starts_at')->first();
    }

    /**
     * Additional context for the classrooms create/edit views.
     *
     * @return array<string, mixed>
     */
    protected function classroomsModalPayload(bool $includeStudents = true, ?int $classroomId = null, ?int $institutionId = null): array
    {
        $targetYear = $this->resolveTargetSchoolYear($institutionId);

        /** @var array<int, list<array{id: int, enrollment_id: int, code: string, document_number: string|null, first_name: string, last_name: string, photo_url: string|null, gender: string|null, age: int|null, status: string, enrolled_at: string|null, enrollment_condition: string, guardian_name: string|null, guardian_relationship: string|null, guardian_phone: string|null, payment_status: string}>> $classroomStudents */
        $classroomStudents = [];

        if ($includeStudents && $targetYear !== null) {
            $enrollments = StudentEnrollment::query()
                ->with(['student:id,code,document_type,document_number,first_name,last_name,photo_path,birth_date,gender,guardian_name,guardian_relationship,guardian_phone,status'])
                ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId))
                ->where('school_year_id', $targetYear->id)
                ->where('status', 'ACTIVE')
                ->when($classroomId !== null, fn ($q) => $q->where('classroom_id', $classroomId))
                ->get();

            $studentIdsWithPriorEnrollment = $enrollments->isNotEmpty()
                ? StudentEnrollment::query()
                    ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId))
                    ->whereIn('student_id', $enrollments->pluck('student_id')->unique()->all())
                    ->where('school_year_id', '!=', $targetYear->id)
                    ->pluck('student_id')
                    ->flip()
                    ->all()
                : [];

            foreach ($enrollments as $enrollment) {
                if ($enrollment->student === null) {
                    continue;
                }

                $statusValue = $enrollment->status instanceof BackedEnum
                    ? (string) $enrollment->status->value
                    : (string) $enrollment->status;
                $hasPriorEnrollment = isset($studentIdsWithPriorEnrollment[$enrollment->student->id]);

                $classroomStudents[$enrollment->classroom_id][] = [
                    'id' => $enrollment->student->id,
                    'enrollment_id' => $enrollment->id,
                    'code' => mb_strtoupper((string) $enrollment->student->code, 'UTF-8'),
                    'document_number' => $enrollment->student->document_number
                        ? mb_strtoupper((string) $enrollment->student->document_number, 'UTF-8')
                        : null,
                    'first_name' => mb_strtoupper((string) $enrollment->student->first_name, 'UTF-8'),
                    'last_name' => mb_strtoupper((string) $enrollment->student->last_name, 'UTF-8'),
                    'photo_url' => $enrollment->student->photo_url,
                    'gender' => $enrollment->student->gender
                        ? mb_strtoupper((string) $enrollment->student->gender, 'UTF-8')
                        : null,
                    'age' => $enrollment->student->birth_date?->age,
                    'status' => $statusValue,
                    'enrolled_at' => $enrollment->enrolled_at?->format('Y-m-d'),
                    'enrollment_condition' => $hasPriorEnrollment ? 'CONTINUIDAD' : 'REGULAR',
                    'guardian_name' => $enrollment->student->guardian_name
                        ? mb_strtoupper((string) $enrollment->student->guardian_name, 'UTF-8')
                        : null,
                    'guardian_relationship' => $enrollment->student->guardian_relationship
                        ? mb_strtoupper((string) $enrollment->student->guardian_relationship, 'UTF-8')
                        : null,
                    'guardian_phone' => $enrollment->student->guardian_phone
                        ? mb_strtoupper((string) $enrollment->student->guardian_phone, 'UTF-8')
                        : null,
                    'payment_status' => $statusValue === EnrollmentStatus::Active->value ? 'AL DÍA' : 'PENDIENTE',
                ];
            }

            foreach ($classroomStudents as $cid => $list) {
                usort($list, fn (array $a, array $b): int => strcasecmp(
                    "{$a['last_name']} {$a['first_name']}",
                    "{$b['last_name']} {$b['first_name']}"
                ));
                $classroomStudents[$cid] = $list;
            }
        }

        $institution = $institutionId !== null
            ? Institution::find($institutionId)
            : Institution::current();

        return [
            'currentSchoolYear' => $targetYear ? [
                'id' => $targetYear->id,
                'name' => mb_strtoupper((string) $targetYear->name, 'UTF-8'),
                'status' => $targetYear->status instanceof BackedEnum
                    ? (string) $targetYear->status->value
                    : (string) $targetYear->status,
            ] : null,
            'institutionTolerances' => [
                'entry_tolerance_minutes' => $institution?->entry_tolerance_minutes ?? 10,
                'early_exit_tolerance_minutes' => $institution?->early_exit_tolerance_minutes ?? 15,
            ],
            'classroomStudents' => $classroomStudents,
        ];
    }

    /**
     * Active students eligible to be added to a classroom for the current school year.
     *
     * @return list<array{id: int, code: string, document_number: string|null, first_name: string, last_name: string, photo_url: string|null, gender: string|null, age: int|null, enrollment_condition: string, guardian_name: string|null, guardian_relationship: string|null, guardian_phone: string|null, payment_status: string, current_classroom_id: int|null, current_classroom_label: string|null}>
     */
    protected function availableStudentsForClassroom(?int $classroomId = null, ?int $institutionId = null): array
    {
        $targetYear = $this->resolveTargetSchoolYear($institutionId);

        $activeEnrollmentsByStudent = collect();
        $priorEnrollmentStudentIds = [];

        if ($targetYear !== null) {
            $activeEnrollmentsByStudent = StudentEnrollment::query()
                ->with(['classroom:id,grade,section,educational_level_id', 'classroom.educationalLevel:id,name'])
                ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId))
                ->where('school_year_id', $targetYear->id)
                ->where('status', EnrollmentStatus::Active->value)
                ->get()
                ->keyBy('student_id');

            $priorEnrollmentStudentIds = StudentEnrollment::query()
                ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId))
                ->where('school_year_id', '!=', $targetYear->id)
                ->distinct()
                ->pluck('student_id')
                ->flip()
                ->all();
        }

        return Student::query()
            ->select([
                'id',
                'code',
                'document_number',
                'first_name',
                'last_name',
                'photo_path',
                'birth_date',
                'gender',
                'guardian_name',
                'guardian_relationship',
                'guardian_phone',
                'status',
            ])
            ->when($institutionId !== null, fn ($q) => $q->where('institution_id', $institutionId))
            ->where('status', StudentStatus::Active->value)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(function (Student $student) use ($activeEnrollmentsByStudent, $priorEnrollmentStudentIds, $classroomId): array {
                /** @var StudentEnrollment|null $enrollment */
                $enrollment = $activeEnrollmentsByStudent->get($student->id);
                $enrolledClassroom = $enrollment?->classroom;

                $currentClassroomLabel = null;
                if ($enrolledClassroom !== null && $enrolledClassroom->id !== $classroomId) {
                    $levelName = $enrolledClassroom->educationalLevel?->name;
                    $parts = array_filter([
                        $levelName ? mb_strtoupper((string) $levelName, 'UTF-8') : null,
                        mb_strtoupper(trim("{$enrolledClassroom->grade} \"{$enrolledClassroom->section}\""), 'UTF-8'),
                    ]);
                    $currentClassroomLabel = implode(' · ', $parts);
                }

                $hasPriorEnrollment = isset($priorEnrollmentStudentIds[$student->id]);

                return [
                    'id' => $student->id,
                    'code' => mb_strtoupper((string) $student->code, 'UTF-8'),
                    'document_number' => $student->document_number
                        ? mb_strtoupper((string) $student->document_number, 'UTF-8')
                        : null,
                    'first_name' => mb_strtoupper((string) $student->first_name, 'UTF-8'),
                    'last_name' => mb_strtoupper((string) $student->last_name, 'UTF-8'),
                    'photo_url' => $student->photo_url,
                    'gender' => $student->gender
                        ? mb_strtoupper((string) $student->gender, 'UTF-8')
                        : null,
                    'age' => $student->birth_date?->age,
                    'enrollment_condition' => $hasPriorEnrollment ? 'CONTINUIDAD' : 'REGULAR',
                    'guardian_name' => $student->guardian_name
                        ? mb_strtoupper((string) $student->guardian_name, 'UTF-8')
                        : null,
                    'guardian_relationship' => $student->guardian_relationship
                        ? mb_strtoupper((string) $student->guardian_relationship, 'UTF-8')
                        : null,
                    'guardian_phone' => $student->guardian_phone
                        ? mb_strtoupper((string) $student->guardian_phone, 'UTF-8')
                        : null,
                    'payment_status' => $enrollment !== null ? 'AL DÍA' : 'PENDIENTE',
                    'current_classroom_id' => $enrolledClassroom?->id,
                    'current_classroom_label' => $currentClassroomLabel,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Synchronize active student enrollments for a classroom in the current school year.
     *
     * @param  list<int>  $studentIds
     */
    protected function syncClassroomEnrollments(Classroom $classroom, array $studentIds, bool $isUpdate, int $institutionId): void
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $studentIds)));

        if ($classroom->capacity !== null && count($uniqueIds) > $classroom->capacity) {
            throw new InvalidArgumentException(
                'La cantidad de estudiantes seleccionados ('.count($uniqueIds).") supera el aforo normativo de la sección ({$classroom->capacity})."
            );
        }

        $targetYear = $this->resolveTargetSchoolYear($institutionId);
        if ($targetYear === null) {
            if ($uniqueIds !== []) {
                throw new InvalidArgumentException('No existe un período lectivo activo para matricular estudiantes.');
            }

            return;
        }

        DB::transaction(function () use ($classroom, $targetYear, $uniqueIds, $isUpdate, $institutionId): void {
            $today = now()->toDateString();

            if ($isUpdate) {
                StudentEnrollment::query()
                    ->where('institution_id', $institutionId)
                    ->where('classroom_id', $classroom->id)
                    ->where('school_year_id', $targetYear->id)
                    ->where('status', EnrollmentStatus::Active->value)
                    ->when($uniqueIds !== [], fn ($q) => $q->whereNotIn('student_id', $uniqueIds))
                    ->update([
                        'status' => EnrollmentStatus::Withdrawn->value,
                        'withdrawn_at' => $today,
                    ]);
            }

            if ($uniqueIds === []) {
                return;
            }

            $existingInThisClassroom = StudentEnrollment::query()
                ->where('institution_id', $institutionId)
                ->where('classroom_id', $classroom->id)
                ->where('school_year_id', $targetYear->id)
                ->where('status', EnrollmentStatus::Active->value)
                ->whereIn('student_id', $uniqueIds)
                ->pluck('student_id')
                ->all();

            $toAssign = array_values(array_diff($uniqueIds, $existingInThisClassroom));

            if ($toAssign === []) {
                return;
            }

            // Close any active enrollment in another classroom for the same school year before reassigning
            StudentEnrollment::query()
                ->where('institution_id', $institutionId)
                ->whereIn('student_id', $toAssign)
                ->where('school_year_id', $targetYear->id)
                ->where('status', EnrollmentStatus::Active->value)
                ->where('classroom_id', '!=', $classroom->id)
                ->update([
                    'status' => EnrollmentStatus::Transferred->value,
                    'withdrawn_at' => $today,
                ]);

            foreach ($toAssign as $studentId) {
                StudentEnrollment::forceCreate([
                    'institution_id' => $institutionId,
                    'student_id' => $studentId,
                    'classroom_id' => $classroom->id,
                    'school_year_id' => $targetYear->id,
                    'status' => EnrollmentStatus::Active->value,
                    'enrolled_at' => $today,
                ]);
            }
        });
    }

    /**
     * Create Educational Level.
     */
    public function storeLevel(
        Request $request,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): RedirectResponse {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.levels.create')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();

        $this->uppercaseRequestFields($request, ['name', 'code', 'description', 'coordinator_name']);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('educational_levels', 'name')->where('institution_id', $institutionId)],
            'code' => ['required', 'string', 'max:20', Rule::unique('educational_levels', 'code')->where('institution_id', $institutionId)],
            'description' => ['nullable', 'string', 'max:255'],
            'coordinator_teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')->where('institution_id', $institutionId)->whereNull('deleted_at')],
            'coordinator_name' => ['nullable', 'string', 'max:150'],
            'coordinator_email' => ['nullable', 'email', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Ya existe un nivel educativo con ese nombre.',
            'code.unique' => 'Ya existe un nivel educativo con ese código.',
            'coordinator_teacher_id.exists' => 'El docente seleccionado como coordinador no es válido.',
            'coordinator_email.email' => 'El correo del director(a) / coordinador(a) no tiene un formato válido.',
        ]);

        $this->service->createLevel($validated, $user, $institutionId);

        return back()->with('success', 'Nivel educativo creado correctamente.');
    }

    /**
     * Update Educational Level.
     */
    public function updateLevel(
        Request $request,
        EducationalLevel $educationalLevel,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): RedirectResponse {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.levels.update')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();
        if ((int) $educationalLevel->getAttribute('institution_id') !== $institutionId) {
            abort(404);
        }

        $this->uppercaseRequestFields($request, ['name', 'code', 'description', 'coordinator_name']);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('educational_levels', 'name')->where('institution_id', $institutionId)->ignore($educationalLevel->id)],
            'code' => ['required', 'string', 'max:20', Rule::unique('educational_levels', 'code')->where('institution_id', $institutionId)->ignore($educationalLevel->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'coordinator_teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')->where('institution_id', $institutionId)->whereNull('deleted_at')],
            'coordinator_name' => ['nullable', 'string', 'max:150'],
            'coordinator_email' => ['nullable', 'email', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Ya existe un nivel educativo con ese nombre.',
            'code.unique' => 'Ya existe un nivel educativo con ese código.',
            'coordinator_teacher_id.exists' => 'El docente seleccionado como coordinador no es válido.',
            'coordinator_email.email' => 'El correo del director(a) / coordinador(a) no tiene un formato válido.',
        ]);

        try {
            $this->service->updateLevel($educationalLevel, $validated, $user);

            return back()->with('success', 'Nivel educativo actualizado correctamente.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Delete Educational Level.
     */
    public function destroyLevel(
        Request $request,
        EducationalLevel $educationalLevel,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): RedirectResponse {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.levels.delete')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();
        if ((int) $educationalLevel->getAttribute('institution_id') !== $institutionId) {
            abort(404);
        }

        try {
            $this->service->deleteLevel($educationalLevel, $user);

            return back()->with('success', 'Nivel educativo eliminado correctamente.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Create Grade.
     */
    public function storeGrade(
        StoreGradeRequest $request,
        CreateGrade $action,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): RedirectResponse {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.grades.create')) {
            abort(403);
        }

        $action->execute($request->validated(), $user, $tenantContext->idOrFail());

        return back()->with('success', 'Grado académico creado correctamente.');
    }

    /**
     * Update Grade.
     */
    public function updateGrade(
        Request $request,
        Grade $grade,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): RedirectResponse {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.grades.update')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();
        if ((int) $grade->getAttribute('institution_id') !== $institutionId) {
            abort(404);
        }

        $this->uppercaseRequestFields($request, ['name']);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('grades', 'name')
                    ->where('institution_id', $institutionId)
                    ->where('educational_level_id', $grade->educational_level_id)
                    ->ignore($grade->id),
            ],
            'display_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Ya existe un grado con ese nombre dentro del mismo nivel educativo.',
        ]);

        try {
            $this->service->updateGrade($grade, $validated, $user);

            return back()->with('success', 'Grado académico actualizado correctamente.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Delete Grade.
     */
    public function destroyGrade(
        Request $request,
        Grade $grade,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): RedirectResponse {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.grades.delete')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();
        if ((int) $grade->getAttribute('institution_id') !== $institutionId) {
            abort(404);
        }

        try {
            $this->service->deleteGrade($grade, $user);

            return back()->with('success', 'Grado eliminado correctamente.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Create Classroom / Section.
     */
    public function storeClassroom(
        Request $request,
        CreateClassroom $action,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): RedirectResponse {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.classrooms.create')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();

        $this->uppercaseRequestFields($request, ['grade', 'section', 'code', 'description', 'tutor', 'co_tutor', 'status']);

        $validated = $request->validate([
            'educational_level_id' => ['required', Rule::exists('educational_levels', 'id')->where('institution_id', $institutionId)],
            'grade_id' => ['nullable', Rule::exists('grades', 'id')->where('institution_id', $institutionId)],
            'school_shift_id' => ['nullable', Rule::exists('school_shifts', 'id')->where('institution_id', $institutionId)],
            'grade' => ['required_without:grade_id', 'nullable', 'string', 'max:50'],
            'section' => ['required', 'string', 'max:50'],
            'code' => ['nullable', 'string', 'max:20'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'description' => ['nullable', 'string', 'max:255'],
            'tutor' => ['nullable', 'string', 'max:150'],
            'co_tutor' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::enum(ClassroomStatus::class)],
            'schedule' => ['nullable', 'array', 'max:20'],
            'schedule.*.kind' => ['required', 'string', Rule::in(['class', 'break'])],
            'schedule.*.start_time' => ['required', 'date_format:H:i'],
            'schedule.*.end_time' => ['required', 'date_format:H:i'],
            'schedule.*.title' => ['nullable', 'string', 'max:120'],
            'schedule.*.cells' => ['nullable', 'array', 'size:5'],
            'schedule.*.cells.*.area' => ['nullable', 'string', 'max:100'],
            'schedule.*.cells.*.teacher' => ['nullable', 'string', 'max:120'],
            'schedule.*.cells.*.color' => ['nullable', 'string', Rule::in(['plum', 'amber', 'emerald', 'sky', 'rose', 'slate'])],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', Rule::exists('students', 'id')->where('institution_id', $institutionId)],
        ]);

        /** @var list<int> $studentIds */
        $studentIds = $validated['student_ids'] ?? [];
        unset($validated['student_ids']);

        try {
            $classroom = DB::transaction(function () use ($action, $validated, $user, $studentIds, $institutionId): Classroom {
                $created = $action->execute($validated, $user, $institutionId);

                if ($studentIds !== []) {
                    $this->syncClassroomEnrollments($created, $studentIds, isUpdate: false, institutionId: $institutionId);
                }

                return $created;
            });

            $redirectData = [
                ...$validated,
                'educational_level_id' => $classroom->educational_level_id,
                'grade_id' => $classroom->grade_id,
                'grade' => $classroom->grade,
                'school_shift_id' => $classroom->school_shift_id,
                'capacity' => $classroom->capacity,
                'section' => $classroom->section,
            ];

            return $this->classroomSaveRedirect($request, $redirectData, 'Sección o aula registrada correctamente.');
        } catch (InvalidArgumentException $e) {
            $message = $e->getMessage();
            if (str_contains($message, 'código de aula física')) {
                return back()->withErrors(['code' => $message, 'error' => $message]);
            }

            return back()->withErrors(['section' => $message, 'error' => $message]);
        }
    }

    /**
     * Update Classroom / Section.
     */
    public function updateClassroom(
        Request $request,
        Classroom $classroom,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): RedirectResponse {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.classrooms.update')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();
        if ((int) $classroom->getAttribute('institution_id') !== $institutionId) {
            abort(404);
        }

        $this->uppercaseRequestFields($request, ['grade', 'section', 'code', 'description', 'tutor', 'co_tutor', 'status']);

        $validated = $request->validate([
            'educational_level_id' => ['sometimes', 'required', Rule::exists('educational_levels', 'id')->where('institution_id', $institutionId)],
            'grade_id' => ['nullable', Rule::exists('grades', 'id')->where('institution_id', $institutionId)],
            'school_shift_id' => ['nullable', Rule::exists('school_shifts', 'id')->where('institution_id', $institutionId)],
            'grade' => ['required', 'string', 'max:50'],
            'section' => ['required', 'string', 'max:50'],
            'code' => ['nullable', 'string', 'max:20'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'description' => ['nullable', 'string', 'max:255'],
            'tutor' => ['nullable', 'string', 'max:150'],
            'co_tutor' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::enum(ClassroomStatus::class)],
            'schedule' => ['nullable', 'array', 'max:20'],
            'schedule.*.kind' => ['required', 'string', Rule::in(['class', 'break'])],
            'schedule.*.start_time' => ['required', 'date_format:H:i'],
            'schedule.*.end_time' => ['required', 'date_format:H:i'],
            'schedule.*.title' => ['nullable', 'string', 'max:120'],
            'schedule.*.cells' => ['nullable', 'array', 'size:5'],
            'schedule.*.cells.*.area' => ['nullable', 'string', 'max:100'],
            'schedule.*.cells.*.teacher' => ['nullable', 'string', 'max:120'],
            'schedule.*.cells.*.color' => ['nullable', 'string', Rule::in(['plum', 'amber', 'emerald', 'sky', 'rose', 'slate'])],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', Rule::exists('students', 'id')->where('institution_id', $institutionId)],
        ]);

        $hasStudentIds = $request->has('student_ids');
        /** @var list<int> $studentIds */
        $studentIds = $validated['student_ids'] ?? [];
        unset($validated['student_ids']);

        try {
            DB::transaction(function () use ($classroom, $validated, $request, $hasStudentIds, $studentIds, $institutionId): void {
                $this->service->updateClassroom($classroom, $validated, $request->user());

                if ($hasStudentIds) {
                    $classroom->refresh();
                    $this->syncClassroomEnrollments($classroom, $studentIds, isUpdate: true, institutionId: $institutionId);
                }
            });

            $redirectData = [
                'educational_level_id' => $validated['educational_level_id'] ?? $classroom->educational_level_id,
                ...$validated,
            ];

            return $this->classroomSaveRedirect(
                $request,
                $redirectData,
                'Sección o aula actualizada correctamente.',
                allowInlineBack: true,
            );
        } catch (InvalidArgumentException $e) {
            $message = $e->getMessage();
            if (str_contains($message, 'código de aula física')) {
                return back()->withErrors(['code' => $message, 'error' => $message]);
            }
            if (str_contains($message, 'Ya existe una sección')) {
                return back()->withErrors(['section' => $message, 'error' => $message]);
            }

            return back()->withErrors(['error' => $message]);
        }
    }

    /**
     * Redirect after creating or updating a classroom.
     *
     * @param  array<string, mixed>  $data
     */
    protected function classroomSaveRedirect(
        Request $request,
        array $data,
        string $successMessage,
        bool $allowInlineBack = false,
    ): RedirectResponse {
        if ($allowInlineBack && $request->boolean('inline')) {
            return back()->with('success', $successMessage);
        }

        if ($request->boolean('save_and_new')) {
            $nextSection = $this->nextSectionLabel((string) ($data['section'] ?? 'A'));

            return redirect()
                ->route('institutional.structure.classrooms.create', array_filter([
                    'level_id' => $data['educational_level_id'] ?? null,
                    'grade_id' => $data['grade_id'] ?? null,
                    'grade' => $data['grade'] ?? null,
                    'shift_id' => $data['school_shift_id'] ?? null,
                    'capacity' => $data['capacity'] ?? null,
                    'section' => $nextSection,
                ], fn (mixed $value): bool => $value !== null && $value !== ''))
                ->with('success', $successMessage);
        }

        return redirect()
            ->route('institutional.structure.classrooms')
            ->with('success', $successMessage);
    }

    protected function nextSectionLabel(string $current): string
    {
        $trimmed = mb_strtoupper(trim($current), 'UTF-8');
        if (preg_match('/^[A-Y]$/', $trimmed) === 1) {
            return chr(ord($trimmed) + 1);
        }

        return 'A';
    }

    /**
     * Delete Classroom / Section.
     */
    public function destroyClassroom(
        Request $request,
        Classroom $classroom,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): RedirectResponse {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.classrooms.delete')) {
            abort(403);
        }

        if ((int) $classroom->getAttribute('institution_id') !== $tenantContext->idOrFail()) {
            abort(404);
        }

        try {
            $this->service->deleteClassroom($classroom, $user);

            return back()->with('success', 'Sección o aula eliminada correctamente.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Create School Shift.
     */
    public function storeShift(
        Request $request,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): RedirectResponse {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.shifts.create')) {
            abort(403);
        }

        $institutionId = $tenantContext->idOrFail();

        $this->uppercaseRequestFields($request, ['name', 'code', 'description']);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'code' => ['required', 'string', 'max:20', Rule::unique('school_shifts', 'code')->where('institution_id', $institutionId)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'custom_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'custom_early_exit_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'description' => ['nullable', 'string'],
        ]);

        $this->service->createShift($validated, $user, $institutionId);

        return back()->with('success', 'Turno escolar creado correctamente.');
    }

    /**
     * Update School Shift.
     */
    public function updateShift(
        Request $request,
        SchoolShift $schoolShift,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): RedirectResponse {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.shifts.update')) {
            abort(403);
        }

        if ((int) $schoolShift->getAttribute('institution_id') !== $tenantContext->idOrFail()) {
            abort(404);
        }

        $this->uppercaseRequestFields($request, ['name', 'description']);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'custom_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'custom_early_exit_tolerance_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $this->service->updateShift($schoolShift, $validated, $user);

            return back()->with('success', 'Turno escolar actualizado correctamente.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Delete School Shift.
     */
    public function destroyShift(
        Request $request,
        SchoolShift $schoolShift,
        TenantContext $tenantContext,
        TenantPermissions $tenantPermissions,
    ): RedirectResponse {
        $user = $request->user();
        if ($user === null || ! $tenantPermissions->allows($user, 'institutional.shifts.delete')) {
            abort(403);
        }

        if ((int) $schoolShift->getAttribute('institution_id') !== $tenantContext->idOrFail()) {
            abort(404);
        }

        try {
            $this->service->deleteShift($schoolShift, $user);

            return back()->with('success', 'Turno escolar eliminado correctamente.');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * @param  list<string>  $fields
     */
    protected function uppercaseRequestFields(Request $request, array $fields): void
    {
        $merged = [];
        foreach ($fields as $field) {
            if ($request->has($field) && is_string($request->input($field))) {
                $merged[$field] = mb_strtoupper(trim($request->input($field)), 'UTF-8');
            }
        }
        if ($merged !== []) {
            $request->merge($merged);
        }
    }
}
