<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\Attendance\Requests\ScanAttendanceRequest;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Attendance\Services\AttendanceStateService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceScanController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService,
        protected AttendanceStateService $stateService
    ) {}

    /**
     * Attendance scanning terminal view.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('scan', AttendanceEvent::class);

        $gates = AttendanceGate::active()->orderBy('name')->get();
        $metrics = $this->stateService->getTodayMetrics();

        // Load today's recent 15 movements for the terminal feed
        $todayLima = Carbon::now('America/Lima')->toDateString();
        $startUtc = Carbon::parse($todayLima, 'America/Lima')->startOfDay()->setTimezone('UTC');
        $endUtc = Carbon::parse($todayLima, 'America/Lima')->endOfDay()->setTimezone('UTC');

        $recentEvents = AttendanceEvent::with([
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

        return Inertia::render('attendance/Scan', [
            'gates' => $gates,
            'metrics' => $metrics,
            'recentEvents' => $recentEvents,
            'defaultGateId' => $gates->first()?->id,
        ]);
    }

    /**
     * Process an attendance scan.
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

        $statusCode = $result->success ? 200 : 422;

        return response()->json([
            'success' => $result->success,
            'status' => $result->status->value,
            'reject_reason' => $result->rejectReason?->value,
            'message' => $result->message,
            'is_duplicate' => $result->isDuplicate,
            'current_status' => $result->currentStatus,
            'data' => $result->payload,
            'metrics' => $this->stateService->getTodayMetrics(),
        ], $statusCode);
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
}
