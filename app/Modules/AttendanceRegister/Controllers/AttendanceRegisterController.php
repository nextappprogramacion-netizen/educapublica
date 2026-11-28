<?php

namespace App\Modules\AttendanceRegister\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\Attendance\Requests\VoidAttendanceEventRequest;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentType;
use App\Modules\AttendanceRegister\Enums\DailyAttendanceStatus;
use App\Modules\AttendanceRegister\Models\AttendanceIncident;
use App\Modules\AttendanceRegister\Models\AttendanceJustification;
use App\Modules\AttendanceRegister\Requests\ManualCorrectionRequest;
use App\Modules\AttendanceRegister\Services\AttendanceCorrectionService;
use App\Modules\AttendanceRegister\Services\AttendanceQueryService;
use App\Modules\Students\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class AttendanceRegisterController extends Controller
{
    public function __construct(
        protected AttendanceQueryService $queryService,
        protected AttendanceCorrectionService $correctionService
    ) {}

    public function daily(Request $request): Response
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
            'attendance_status',
            'incident_type',
            'search',
            'code',
            'sort_by',
            'sort_dir',
            'per_page',
        ]);

        $perPage = max(5, min(50, (int) ($request->integer('per_page', 20))));
        $page = max(1, (int) ($request->integer('page', 1)));

        $payload = $this->queryService->getPaginatedDailyRegister($filters, $perPage, $page);

        $statusOptions = array_map(
            fn (DailyAttendanceStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
            DailyAttendanceStatus::cases()
        );

        $incidentTypeOptions = array_map(
            fn (AttendanceIncidentType $t): array => ['value' => $t->value, 'label' => $t->label()],
            AttendanceIncidentType::cases()
        );

        return Inertia::render('attendance-register/Daily', [
            ...$payload,
            'filters' => $filters,
            'statusOptions' => $statusOptions,
            'incidentTypeOptions' => $incidentTypeOptions,
            'permissions' => [
                'canViewStudent' => Gate::allows('viewStudent', AttendanceIncident::class),
                'canViewHistory' => Gate::allows('viewHistory', AttendanceIncident::class),
                'canCorrect' => Gate::allows('correct', AttendanceIncident::class),
                'canCreateJustification' => Gate::allows('createJustification', AttendanceJustification::class),
                'canExport' => Gate::allows('export', AttendanceIncident::class),
            ],
        ]);
    }

    public function studentDetail(Request $request, Student $student): Response
    {
        Gate::authorize('viewStudent', AttendanceIncident::class);

        $dateLima = ! empty($request->query('date'))
            ? Carbon::parse((string) $request->query('date'), 'America/Lima')->toDateString()
            : Carbon::now('America/Lima')->toDateString();

        $schoolYearId = $request->filled('school_year_id') ? (int) $request->query('school_year_id') : null;

        $detail = $this->queryService->getStudentDayDetail($student, $dateLima, $schoolYearId);

        $gates = AttendanceGate::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'location']);

        return Inertia::render('attendance-register/StudentDetail', [
            ...$detail,
            'gates' => $gates,
            'permissions' => [
                'canCorrect' => Gate::allows('correct', AttendanceIncident::class),
                'canViewHistory' => Gate::allows('viewHistory', AttendanceIncident::class),
                'canManageIncidents' => Gate::allows('manageIncidents', AttendanceIncident::class),
                'canCreateJustification' => Gate::allows('createJustification', AttendanceJustification::class),
            ],
        ]);
    }

    public function studentHistory(Request $request, Student $student): Response
    {
        Gate::authorize('viewHistory', AttendanceIncident::class);

        $filters = $request->only([
            'school_year_id',
            'period_type',
            'month',
            'date',
            'date_from',
            'date_to',
        ]);

        $history = $this->queryService->getStudentHistory($student, $filters);

        return Inertia::render('attendance-register/StudentHistory', [
            ...$history,
            'filters' => $filters,
            'permissions' => [
                'canViewStudent' => Gate::allows('viewStudent', AttendanceIncident::class),
                'canExport' => Gate::allows('export', AttendanceIncident::class),
            ],
        ]);
    }

    public function voidEvent(VoidAttendanceEventRequest $request, AttendanceEvent $event): RedirectResponse
    {
        Gate::authorize('correct', AttendanceIncident::class);

        try {
            $this->correctionService->voidEvent(
                $event,
                (string) $request->validated('reason'),
                $request->user()
            );

            return back()->with('success', 'Evento anulado administrativamente con trazabilidad completa.');
        } catch (InvalidArgumentException $e) {
            return back()
                ->withErrors(['reason' => $e->getMessage()])
                ->with('error', $e->getMessage());
        }
    }

    public function manualCorrection(ManualCorrectionRequest $request): RedirectResponse
    {
        Gate::authorize('correct', AttendanceIncident::class);

        $validated = $request->validated();
        $student = Student::findOrFail((int) $validated['student_id']);

        try {
            $this->correctionService->registerManualCorrection(
                student: $student,
                eventType: AttendanceEventType::from((string) $validated['event_type']),
                dateLima: (string) $validated['date'],
                timeLima: (string) $validated['time'],
                gateId: (int) $validated['gate_id'],
                reason: (string) $validated['reason'],
                actor: $request->user()
            );

            return back()->with('success', 'Corrección administrativa registrada correctamente.');
        } catch (InvalidArgumentException $e) {
            return back()
                ->withErrors(['reason' => $e->getMessage()])
                ->with('error', $e->getMessage());
        }
    }
}
