<?php

namespace App\Modules\AttendanceRegister\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AttendanceRegister\Models\AttendanceIncident;
use App\Modules\AttendanceRegister\Services\AttendanceQueryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceDashboardController extends Controller
{
    public function __construct(
        protected AttendanceQueryService $queryService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('view', AttendanceIncident::class);

        $filters = $request->only([
            'date',
            'school_year_id',
            'educational_level_id',
            'classroom_id',
            'grade',
            'section',
            'shift_id',
        ]);

        $dashboard = $this->queryService->getDashboardData($filters);

        return Inertia::render('attendance-register/Dashboard', [
            ...$dashboard,
            'filters' => $filters,
            'permissions' => [
                'canExport' => Gate::allows('export', AttendanceIncident::class),
                'canReports' => Gate::allows('reports', AttendanceIncident::class),
            ],
        ]);
    }
}
