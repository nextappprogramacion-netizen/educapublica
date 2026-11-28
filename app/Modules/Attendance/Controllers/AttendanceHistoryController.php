<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Attendance\Actions\VoidAttendanceEvent;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\Attendance\Requests\VoidAttendanceEventRequest;
use App\Modules\InstitutionalManagement\Models\Classroom;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceHistoryController extends Controller
{
    /**
     * Display a paginated, filterable audit log of attendance movements.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewHistory', AttendanceEvent::class);

        $query = AttendanceEvent::query()
            ->with([
                'student.currentEnrollment.classroom.educationalLevel',
                'gate',
                'operator',
                'adjustment.creator',
            ]);

        // Filter by Date Range (America/Lima)
        if ($request->filled('date_from')) {
            try {
                $fromUtc = Carbon::parse($request->date_from, 'America/Lima')->startOfDay()->setTimezone('UTC');
                $query->where('occurred_at', '>=', $fromUtc);
            } catch (\Throwable) {
                // Ignore malformed date filter
            }
        }
        if ($request->filled('date_to')) {
            try {
                $toUtc = Carbon::parse($request->date_to, 'America/Lima')->endOfDay()->setTimezone('UTC');
                $query->where('occurred_at', '<=', $toUtc);
            } catch (\Throwable) {
                // Ignore malformed date filter
            }
        }

        // Filter by Movement Type (ENTRY / EXIT)
        if ($request->filled('event_type') && in_array($request->event_type, ['ENTRY', 'EXIT'], true)) {
            $query->where('event_type', $request->event_type);
        }

        // Filter by Gate
        if ($request->filled('gate_id')) {
            $query->where('attendance_gate_id', $request->gate_id);
        }

        // Filter by Operator
        if ($request->filled('operator_id')) {
            $query->where('operator_id', $request->operator_id);
        }

        // Filter by Status (all, valid, voided)
        if ($request->get('status') === 'valid') {
            $query->valid();
        } elseif ($request->get('status') === 'voided') {
            $query->voided();
        }

        // Filter by Classroom
        if ($request->filled('classroom_id')) {
            $query->whereHas('student.currentEnrollment', function ($q) use ($request) {
                $q->where('classroom_id', $request->classroom_id);
            });
        }

        // Search by student code, document, or name
        if ($request->filled('search')) {
            $term = trim($request->search);
            $like = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->whereHas('student', function ($q) use ($term, $like) {
                $q->where('code', $like, "%{$term}%")
                    ->orWhere('document_number', $like, "%{$term}%")
                    ->orWhere('first_name', $like, "%{$term}%")
                    ->orWhere('last_name', $like, "%{$term}%");
            });
        }

        $events = $query->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (AttendanceEvent $event) => [
                'id' => $event->id,
                'event_type' => $event->event_type->value,
                'event_label' => $event->event_type->label(),
                'schedule_status' => $event->schedule_status?->value ?? 'ON_TIME',
                'schedule_status_label' => $event->schedule_status?->label() ?? 'Puntual',
                'minutes_late' => $event->minutes_late ?? 0,
                'is_unclosed' => $event->is_unclosed,
                'occurred_at' => $event->occurred_at->toISOString(),
                'occurred_at_lima' => $event->occurred_at_lima,
                'source' => $event->source,
                'notes' => $event->notes,
                'is_voided' => $event->is_voided,
                'gate' => [
                    'id' => $event->gate?->id,
                    'name' => $event->gate?->name,
                    'code' => $event->gate?->code,
                ],
                'operator' => [
                    'id' => $event->operator?->id,
                    'name' => $event->operator?->name,
                ],
                'student' => [
                    'id' => $event->student?->id,
                    'code' => $event->student?->code,
                    'full_name' => $event->student?->full_name,
                    'photo_url' => $event->student?->photo_url,
                    'classroom' => $event->student?->currentEnrollment?->classroom?->full_name,
                ],
                'adjustment' => $event->adjustment ? [
                    'id' => $event->adjustment->id,
                    'type' => $event->adjustment->adjustment_type->value,
                    'reason' => $event->adjustment->reason,
                    'created_at_lima' => $event->adjustment->created_at?->setTimezone('America/Lima')->format('d/m/Y H:i:s'),
                    'creator_name' => $event->adjustment->creator?->name,
                ] : null,
            ]);

        $gates = AttendanceGate::orderBy('name')->get();
        $operators = User::query()
            ->whereIn('id', AttendanceEvent::query()->select('operator_id')->distinct())
            ->orderBy('name')
            ->get(['id', 'name']);
        $classrooms = Classroom::with('educationalLevel')
            ->where('is_active', true)
            ->orderBy('grade')
            ->orderBy('section')
            ->get();

        $user = $request->user();
        $canVoid = $user !== null && (
            $user->hasPermission('attendance.void')
            || $user->hasPermission('attendance.manage')
            || $user->role === 'admin'
        );

        return Inertia::render('attendance/History', [
            'events' => $events,
            'gates' => $gates,
            'operators' => $operators,
            'classrooms' => $classrooms,
            'canVoid' => $canVoid,
            'filters' => $request->only([
                'date_from',
                'date_to',
                'event_type',
                'gate_id',
                'operator_id',
                'status',
                'classroom_id',
                'search',
            ]),
        ]);
    }

    /**
     * Return detail of a single attendance movement.
     */
    public function show(AttendanceEvent $event): JsonResponse
    {
        Gate::authorize('viewHistory', AttendanceEvent::class);

        $event->load([
            'student.currentEnrollment.classroom.educationalLevel',
            'gate',
            'operator',
            'adjustment.creator',
        ]);

        return response()->json([
            'id' => $event->id,
            'event_type' => $event->event_type->value,
            'event_label' => $event->event_type->label(),
            'schedule_status' => $event->schedule_status?->value ?? 'ON_TIME',
            'minutes_late' => $event->minutes_late ?? 0,
            'occurred_at' => $event->occurred_at->toISOString(),
            'occurred_at_lima' => $event->occurred_at_lima,
            'source' => $event->source,
            'notes' => $event->notes,
            'is_unclosed' => $event->is_unclosed,
            'is_voided' => $event->is_voided,
            'gate' => $event->gate?->only(['id', 'name', 'code']),
            'operator' => $event->operator?->only(['id', 'name']),
            'student' => $event->student ? [
                'id' => $event->student->id,
                'code' => $event->student->code,
                'full_name' => $event->student->full_name,
                'classroom' => $event->student->currentEnrollment?->classroom?->full_name,
            ] : null,
            'adjustment' => $event->adjustment ? [
                'id' => $event->adjustment->id,
                'type' => $event->adjustment->adjustment_type->value,
                'reason' => $event->adjustment->reason,
                'creator_name' => $event->adjustment->creator?->name,
                'created_at_lima' => $event->adjustment->created_at?->setTimezone('America/Lima')->format('d/m/Y H:i:s'),
            ] : null,
        ]);
    }

    /**
     * Return full audit trail of adjustments for a specific attendance event.
     */
    public function audit(AttendanceEvent $event): JsonResponse
    {
        Gate::authorize('viewHistory', AttendanceEvent::class);

        $event->load(['operator', 'gate', 'adjustments.creator']);

        return response()->json([
            'event_id' => $event->id,
            'event_type' => $event->event_type->value,
            'occurred_at_lima' => $event->occurred_at_lima,
            'operator_name' => $event->operator?->name,
            'gate_name' => $event->gate?->name,
            'is_voided' => $event->is_voided,
            'adjustments' => $event->adjustments->map(fn ($adj) => [
                'id' => $adj->id,
                'type' => $adj->adjustment_type->value,
                'reason' => $adj->reason,
                'created_by' => $adj->creator?->name,
                'created_at_lima' => $adj->created_at?->setTimezone('America/Lima')->format('d/m/Y H:i:s'),
            ])->values(),
        ]);
    }

    /**
     * Administratively void an attendance event with audited reason.
     */
    public function void(
        VoidAttendanceEventRequest $request,
        AttendanceEvent $event,
        VoidAttendanceEvent $action
    ): RedirectResponse {
        Gate::authorize('void', $event);

        try {
            $action->execute(
                event: $event,
                reason: $request->validated('reason'),
                operator: $request->user()
            );

            return back()->with('success', 'El movimiento de asistencia ha sido anulado correctamente.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
