<?php

namespace App\Modules\AttendanceRegister\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentStatus;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentType;
use App\Modules\AttendanceRegister\Models\AttendanceIncident;
use App\Modules\AttendanceRegister\Requests\StoreAttendanceIncidentRequest;
use App\Modules\AttendanceRegister\Requests\UpdateAttendanceIncidentRequest;
use App\Modules\AttendanceRegister\Services\AttendanceIncidentService;
use App\Modules\AttendanceRegister\Services\AttendanceQueryService;
use App\Modules\Students\Enums\StudentStatus;
use App\Modules\Students\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceIncidentController extends Controller
{
    public function __construct(
        protected AttendanceIncidentService $incidentService,
        protected AttendanceQueryService $queryService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewIncidents', AttendanceIncident::class);

        $filters = $request->only([
            'school_year_id',
            'date_from',
            'date_to',
            'incident_type',
            'status',
            'classroom_id',
            'search',
            'per_page',
        ]);

        $perPage = max(5, min(50, (int) $request->integer('per_page', 20)));
        $schoolYear = $this->queryService->resolveSchoolYear(
            $request->filled('school_year_id') ? (int) $request->query('school_year_id') : null
        );

        $incidents = $this->incidentService->paginate($filters, $perPage);

        $students = Student::where('status', StudentStatus::Active)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(500)
            ->get(['id', 'code', 'first_name', 'last_name', 'document_number']);

        return Inertia::render('attendance-register/Incidents', [
            'incidents' => $incidents,
            'filters' => $filters,
            'catalogs' => $this->queryService->getFilterCatalogs($schoolYear),
            'students' => $students,
            'typeOptions' => array_map(
                fn (AttendanceIncidentType $t): array => ['value' => $t->value, 'label' => $t->label()],
                AttendanceIncidentType::cases()
            ),
            'statusOptions' => array_map(
                fn (AttendanceIncidentStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                AttendanceIncidentStatus::cases()
            ),
            'permissions' => [
                'canManage' => Gate::allows('manageIncidents', AttendanceIncident::class),
                'canViewStudent' => Gate::allows('viewStudent', AttendanceIncident::class),
            ],
        ]);
    }

    public function store(StoreAttendanceIncidentRequest $request): RedirectResponse
    {
        Gate::authorize('manageIncidents', AttendanceIncident::class);

        $this->incidentService->create($request->validated(), $request->user());

        return back()->with('success', 'Incidencia de asistencia registrada correctamente.');
    }

    public function update(UpdateAttendanceIncidentRequest $request, AttendanceIncident $incident): RedirectResponse
    {
        Gate::authorize('manageIncidents', AttendanceIncident::class);

        $validated = $request->validated();

        $this->incidentService->updateStatus(
            incident: $incident,
            status: AttendanceIncidentStatus::from((string) $validated['status']),
            resolutionNotes: $validated['resolution_notes'] ?? null,
            actor: $request->user()
        );

        return back()->with('success', 'Estado de incidencia actualizado correctamente.');
    }
}
