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
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Student::class);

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

        $students = $this->studentService->getPaginatedStudents($filters, $perPage);
        $formData = $this->studentService->getFormData();
        $stats = $this->studentService->getDirectoryStats(
            ! empty($filters['school_year_id']) ? (int) $filters['school_year_id'] : null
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
    public function create(): Response
    {
        Gate::authorize('create', Student::class);

        $formData = $this->studentService->getFormData();
        $suggestedCode = $this->studentService->generateNextCode();

        return Inertia::render('students/Create', [
            'formData' => $formData,
            'suggestedCode' => $suggestedCode,
        ]);
    }

    /**
     * Store a newly created student.
     */
    public function store(StoreStudentRequest $request, CreateStudent $createStudent): RedirectResponse
    {
        $photo = $request->file('photo');
        $student = $createStudent->execute($request->validated(), $photo);

        return redirect()->route('institutional.students.show', $student)
            ->with('success', "Alumno {$student->full_name} registrado exitosamente con código {$student->code}.");
    }

    /**
     * Display the specified student details and enrollment history.
     */
    public function show(Student $student): Response
    {
        Gate::authorize('view', $student);

        $student->load([
            'currentEnrollment.classroom.educationalLevel',
            'currentEnrollment.classroom.shift',
            'currentEnrollment.schoolYear',
            'enrollments.classroom.educationalLevel',
            'enrollments.classroom.shift',
            'enrollments.schoolYear',
            'statusLogs.changedBy',
        ]);

        $formData = $this->studentService->getFormData();

        return Inertia::render('students/Show', [
            'student' => $student,
            'formData' => $formData,
        ]);
    }

    /**
     * Show the form for editing the specified student.
     */
    public function edit(Student $student): Response
    {
        Gate::authorize('update', $student);

        $student->load([
            'currentEnrollment.classroom.educationalLevel',
            'currentEnrollment.classroom.shift',
            'currentEnrollment.schoolYear',
        ]);

        $formData = $this->studentService->getFormData();

        return Inertia::render('students/Edit', [
            'student' => $student,
            'formData' => $formData,
        ]);
    }

    /**
     * Update the specified student.
     */
    public function update(UpdateStudentRequest $request, Student $student, UpdateStudent $updateStudent): RedirectResponse
    {
        $photo = $request->file('photo');
        $updateStudent->execute($student, $request->validated(), $photo);

        return redirect()->route('institutional.students.show', $student)
            ->with('success', "Información del alumno {$student->full_name} actualizada correctamente.");
    }

    /**
     * Change student status (ACTIVE, INACTIVE, WITHDRAWN).
     */
    public function changeStatus(ChangeStatusRequest $request, Student $student, ChangeStudentStatus $changeStudentStatus): RedirectResponse
    {
        $status = $request->input('status');
        $reason = $request->input('reason');

        $changeStudentStatus->execute($student, $status, $reason, $request->user());

        return back()->with('success', "Estado del alumno actualizado a {$student->status->label()}.");
    }

    /**
     * Export students matching current filters to Excel.
     */
    public function export(Request $request): BinaryFileResponse
    {
        Gate::authorize('export', Student::class);

        $filters = $request->only([
            'search',
            'educational_level_id',
            'school_shift_id',
            'classroom_id',
            'school_year_id',
            'status',
        ]);

        $fileName = 'listado_alumnos_'.date('Ymd_His').'.xlsx';

        return Excel::download(new StudentsExport($filters), $fileName);
    }
}
