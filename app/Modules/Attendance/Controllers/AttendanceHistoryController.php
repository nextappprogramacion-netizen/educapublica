<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Actions\VoidAttendanceEvent;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\Attendance\Requests\VoidAttendanceEventRequest;
use App\Modules\InstitutionalManagement\Models\Classroom;
use Carbon\Carbon;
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
            'classrooms' => $classrooms,
            'canVoid' => $canVoid,
            'filters' => $request->only([
                'date_from',
                'date_to',
                'event_type',
                'gate_id',
                'status',
                'classroom_id',
                'search',
            ]),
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
