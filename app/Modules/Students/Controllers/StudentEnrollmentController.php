<?php

namespace App\Modules\Students\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Students\Actions\AssignStudentClassroom;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Requests\StoreEnrollmentRequest;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Http\RedirectResponse;

class StudentEnrollmentController extends Controller
{
    /**
     * Assign or update classroom assignment for a student.
     */
    public function store(
        StoreEnrollmentRequest $request,
        Student $student,
        AssignStudentClassroom $assignAction,
        TenantContext $context,
        TenantPermissions $permissions,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user && $permissions->allows($user, 'students.update'), 403);
        abort_unless((int) $student->institution_id === $context->idOrFail(), 404);

        $validated = $request->validated();

        $assignAction->execute(
            $student,
            (int) $validated['classroom_id'],
            (int) $validated['school_year_id'],
            $validated['enrolled_at'] ?? null,
        );

        return back()->with('success', 'Asignación de aula guardada correctamente.');
    }
}
