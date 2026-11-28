<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Actions\GetStudentAttendanceStatus;
use App\Modules\Attendance\Actions\RegisterEntry;
use App\Modules\Attendance\Actions\RegisterExit;
use App\Modules\Attendance\DTOs\AttendanceScanResult;
use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\AttendanceRejectReason;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\Attendance\Requests\RegisterMovementRequest;
use App\Modules\Attendance\Requests\ScanAttendanceRequest;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Attendance\Services\AttendanceStateService;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\Students\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceScanController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService,
        protected AttendanceStateService $stateService
    ) {}

    /**
     * Attendance scanning terminal view (USB / keyboard scanner).
     */
    public function index(Request $request): Response
    {
        Gate::authorize('scan', AttendanceEvent::class);

        $gates = AttendanceGate::active()->orderBy('name')->get();

        return Inertia::render('attendance/Scan', [
            'gates' => $gates,
            'metrics' => $this->stateService->getTodayMetrics(),
            'recentEvents' => $this->getTodayRecentEvents(),
            'defaultGateId' => $gates->first()?->id,
            'operatorName' => $request->user()?->name,
        ]);
    }

    /**
     * Tablet-optimized camera QR scanner view.
     */
    public function scanner(Request $request): Response
    {
        Gate::authorize('scan', AttendanceEvent::class);

        $gates = AttendanceGate::active()->orderBy('name')->get();
        $institution = Institution::current();
        $logoUrl = $institution?->logo_path
            ? Storage::url($institution->logo_path)
            : config('qr.institution_logo');

        return Inertia::render('attendance/Scanner', [
            'gates' => $gates,
            'metrics' => $this->stateService->getTodayMetrics(),
            'recentEvents' => $this->getTodayRecentEvents(),
            'defaultGateId' => $gates->first()?->id,
            'operatorName' => $request->user()?->name,
            'qrUrlPattern' => config('qr.url_pattern'),
            'institution' => [
                'name' => $institution?->name ?? config('qr.institution_name', 'Institución Educativa'),
                'short_name' => $institution?->short_name ?? config('qr.institution_short_name', 'EDUCA'),
                'logo_url' => $logoUrl,
            ],
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function getTodayRecentEvents(): Collection
    {
        $todayLima = Carbon::now('America/Lima')->toDateString();
        $startUtc = Carbon::parse($todayLima, 'America/Lima')->startOfDay()->setTimezone('UTC');
        $endUtc = Carbon::parse($todayLima, 'America/Lima')->endOfDay()->setTimezone('UTC');

        return AttendanceEvent::with([
            'student.currentEnrollment.classroom.educationalLevel',
            'gate',
            'operator',
            'adjustment',
        ])
            ->whereBetween('occurred_at', [$startUtc, $endUtc])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->take(15)
            ->get()
            ->map(fn (AttendanceEvent $event) => [
                'id' => $event->id,
                'event_type' => $event->event_type->value,
                'event_label' => $event->event_type->label(),
                'occurred_at' => $event->occurred_at->toISOString(),
                'occurred_at_lima' => $event->occurred_at_lima,
                'is_voided' => $event->is_voided,
                'gate_name' => $event->gate?->name,
                'student_code' => $event->student?->code,
                'student_name' => $event->student?->full_name,
                'student_photo' => $event->student?->photo_url,
                'classroom_name' => $event->student?->currentEnrollment?->classroom?->full_name,
            ]);
    }

    /**
     * Process a unified attendance scan (explicit event_type).
     */
    public function scan(ScanAttendanceRequest $request): JsonResponse
    {
        Gate::authorize('scan', AttendanceEvent::class);

        $validated = $request->validated();

        $result = $this->attendanceService->processScan(
            qrToken: $validated['qr_token'],
            eventType: AttendanceEventType::from($validated['event_type']),
            idempotencyKey: $validated['idempotency_key'] ?? null,
            gateId: (int) $validated['gate_id'],
            operator: $request->user(),
            source: $validated['source'] ?? 'SCANNER',
            notes: $validated['notes'] ?? null
        );

        return $this->formatScanResponse($result);
    }

    /**
     * Explicit ENTRY registration endpoint.
     */
    public function registerEntry(RegisterMovementRequest $request, RegisterEntry $action): JsonResponse
    {
        Gate::authorize('scan', AttendanceEvent::class);

        $validated = $request->validated();

        $result = $action->execute(
            qrToken: $validated['qr_token'],
            idempotencyKey: $validated['idempotency_key'] ?? null,
            gateId: (int) $validated['gate_id'],
            operator: $request->user(),
            source: $validated['source'] ?? 'SCANNER',
            notes: $validated['notes'] ?? null
        );

        return $this->formatScanResponse($result);
    }

    /**
     * Explicit EXIT registration endpoint.
     */
    public function registerExit(RegisterMovementRequest $request, RegisterExit $action): JsonResponse
    {
        Gate::authorize('scan', AttendanceEvent::class);

        $validated = $request->validated();

        $result = $action->execute(
            qrToken: $validated['qr_token'],
            idempotencyKey: $validated['idempotency_key'] ?? null,
            gateId: (int) $validated['gate_id'],
            operator: $request->user(),
            source: $validated['source'] ?? 'SCANNER',
            notes: $validated['notes'] ?? null
        );

        return $this->formatScanResponse($result);
    }

    /**
     * Query the current attendance status of a given student.
     */
    public function studentStatus(Student $student, GetStudentAttendanceStatus $action): JsonResponse
    {
        Gate::authorize('scan', AttendanceEvent::class);

        return response()->json($action->execute($student));
    }

    /**
     * Fetch updated attendance metrics.
     */
    public function metrics(): JsonResponse
    {
        Gate::authorize('scan', AttendanceEvent::class);

        return response()->json([
            'metrics' => $this->stateService->getTodayMetrics(),
        ]);
    }

    protected function formatScanResponse(AttendanceScanResult $result): JsonResponse
    {
        $code = $result->success
            ? ($result->event?->event_type === AttendanceEventType::EXIT ? 'SUCCESS_EXIT' : 'SUCCESS_ENTRY')
            : ($result->rejectReason?->value ?? 'VALIDATION_ERROR');

        $statusCode = match (true) {
            $result->success => 200,
            $result->rejectReason === AttendanceRejectReason::IDEMPOTENCY_CONFLICT => 409,
            default => 422,
        };

        return response()->json([
            'success' => $result->success,
            'code' => $code,
            'status' => $result->status->value,
            'reject_reason' => $result->rejectReason?->value,
            'message' => $result->message,
            'is_duplicate' => $result->isDuplicate,
            'current_status' => $result->currentStatus,
            'data' => $result->payload,
            'metrics' => $this->stateService->getTodayMetrics(),
        ], $statusCode);
    }
}
