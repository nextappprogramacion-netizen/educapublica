<?php

namespace App\Modules\Students\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Students\Actions\ChangeStudentStatus;
use App\Modules\Students\Actions\CreateStudent;
use App\Modules\Students\Actions\UpdateStudent;
use App\Modules\Students\Exports\StudentsExport;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Requests\ChangeStatusRequest;
use App\Modules\Students\Requests\StoreStudentRequest;
use App\Modules\Students\Requests\UpdateStudentRequest;
use App\Modules\Students\Services\StudentService;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentController extends Controller
{
    public function __construct(
        protected StudentService $studentService
    ) {}

    /**
     * Display a listing of students with search, filters and pagination.
     */
    public function index(Request $request, TenantContext $context, TenantPermissions $permissions): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $permissions->allows($user, 'students.view'), 403);
        $institutionId = $context->idOrFail();
        if ($request->routeIs('students.index')) {
            return redirect()->route('institutional.students.index', $request->query());
        }

        $filters = $request->only([
            'search',
            'code',
            'document_number',
            'educational_level_id',
            'school_shift_id',
            'classroom_id',
            'school_year_id',
            'grade',
            'section',
            'status',
            'observed',
        ]);

        $perPage = max(5, min(50, (int) $request->integer('per_page', 10)));

        $students = $this->studentService->getPaginatedStudents($filters, $perPage, $institutionId);
        $formData = $this->studentService->getFormData($institutionId);
        $stats = $this->studentService->getDirectoryStats(
            ! empty($filters['school_year_id']) ? (int) $filters['school_year_id'] : null,
            $institutionId,
        );

        return Inertia::render('students/Index', [
            'students' => $students,
            'filters' => [
                ...$filters,
                'per_page' => $perPage,
            ],
            'formData' => $formData,
            'stats' => $stats,
            'canManage' => Gate::allows('create', Student::class),
        ]);
    }

    /**
     * Show the form for creating a new student.
     */
    public function create(Request $request, TenantContext $context, TenantPermissions $permissions): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $permissions->allows($user, 'students.view'), 403);
        $institutionId = $context->idOrFail();
        if ($request->routeIs('students.create')) {
            return redirect()->route('institutional.students.create', $request->query());
        }

        $formData = $this->studentService->getFormData($institutionId);
        $suggestedCode = $this->studentService->generateNextCode(institutionId: $institutionId);

        return Inertia::render('students/Create', [
            'formData' => $formData,
            'suggestedCode' => $suggestedCode,
        ]);
    }

    /**
     * Store a newly created student.
     */
    public function store(
        StoreStudentRequest $request,
        CreateStudent $createStudent,
        TenantContext $context,
        TenantPermissions $permissions,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user && $permissions->allows($user, 'students.create'), 403);
        $context->idOrFail();

        $photo = $request->file('photo');
        $student = $createStudent->execute($request->validated(), $photo);

        return redirect()->route('institutional.students.show', $student)
            ->with('success', "Alumno {$student->full_name} registrado exitosamente con código {$student->code}.");
    }

    /**
     * Display the specified student details and enrollment history.
     */
    public function show(Request $request, Student $student, TenantContext $context, TenantPermissions $permissions): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $permissions->allows($user, 'students.view'), 403);
        $institutionId = $context->idOrFail();
        abort_unless((int) $student->institution_id === $institutionId, 404);
        if ($request->routeIs('students.show')) {
            return redirect()->route('institutional.students.show', [...$request->query(), 'student' => $student]);
        }

        $this->studentService->loadDirectoryEnrollments(collect([$student]), $institutionId, includeHistory: true);
        $student->load([
            'statusLogs' => fn ($q) => $q->where('institution_id', $institutionId),
            'statusLogs.changedBy' => fn ($q) => $q->whereIn('users.id', function ($query) use ($institutionId) {
                $query->select('user_id')->from('institution_user')->where('institution_id', $institutionId);
            }),
        ]);

        $formData = $this->studentService->getFormData($institutionId);

        return Inertia::render('students/Show', [
            'student' => $student,
            'formData' => $formData,
        ]);
    }

    /**
     * Show the form for editing the specified student.
     */
    public function edit(Request $request, Student $student, TenantContext $context, TenantPermissions $permissions): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $permissions->allows($user, 'students.view'), 403);
        $institutionId = $context->idOrFail();
        abort_unless((int) $student->institution_id === $institutionId, 404);
        if ($request->routeIs('students.edit')) {
            return redirect()->route('institutional.students.edit', [...$request->query(), 'student' => $student]);
        }

        $this->studentService->loadDirectoryEnrollments(collect([$student]), $institutionId);

        $formData = $this->studentService->getFormData($institutionId);

        return Inertia::render('students/Edit', [
            'student' => $student,
            'formData' => $formData,
        ]);
    }

    /**
     * Update the specified student.
     */
    public function update(
        UpdateStudentRequest $request,
        Student $student,
        UpdateStudent $updateStudent,
        TenantContext $context,
        TenantPermissions $permissions,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user && $permissions->allows($user, 'students.update'), 403);
        abort_unless((int) $student->institution_id === $context->idOrFail(), 404);

        $photo = $request->file('photo');
        $updateStudent->execute($student, $request->validated(), $photo);

        return redirect()->route('institutional.students.show', $student)
            ->with('success', "Información del alumno {$student->full_name} actualizada correctamente.");
    }

    /**
     * Change student status (ACTIVE, INACTIVE, WITHDRAWN).
     */
    public function changeStatus(
        ChangeStatusRequest $request,
        Student $student,
        ChangeStudentStatus $changeStudentStatus,
        TenantContext $context,
        TenantPermissions $permissions,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user && $permissions->allows($user, 'students.change_status'), 403);
        abort_unless((int) $student->institution_id === $context->idOrFail(), 404);

        $validated = $request->validated();

        $changeStudentStatus->execute($student, $validated['status'], $validated['reason'], $user);

        return back()->with('success', "Estado del alumno actualizado a {$student->status->label()}.");
    }

    /**
     * Export students matching current filters to Excel.
     */
    public function export(Request $request, TenantContext $context, TenantPermissions $permissions): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user && $permissions->allows($user, 'students.view'), 403);
        $institutionId = $context->idOrFail();

        $filters = $request->only([
            'search',
            'educational_level_id',
            'school_shift_id',
            'classroom_id',
            'school_year_id',
            'status',
        ]);

        $fileName = 'listado_alumnos_'.date('Ymd_His').'.xlsx';

        return Excel::download(new StudentsExport($filters, $institutionId), $fileName);
    }
}
