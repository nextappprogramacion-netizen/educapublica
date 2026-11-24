<?php

namespace App\Modules\Students\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Students\Actions\AssignStudentClassroom;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Requests\StoreEnrollmentRequest;
use Illuminate\Http\RedirectResponse;

class StudentEnrollmentController extends Controller
{
    /**
     * Assign or update classroom assignment for a student.
     */
    public function store(StoreEnrollmentRequest $request, Student $student, AssignStudentClassroom $assignAction): RedirectResponse
    {
        $classroomId = (int) $request->input('classroom_id');
        $schoolYearId = (int) $request->input('school_year_id');
        $enrolledAt = $request->input('enrolled_at');

        $assignAction->execute($student, $classroomId, $schoolYearId, $enrolledAt);

        return back()->with('success', 'Asignación de aula guardada correctamente.');
    }
}
