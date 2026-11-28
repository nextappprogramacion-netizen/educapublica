<?php

namespace App\Modules\Attendance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\Attendance\Requests\StoreAttendanceGateRequest;
use App\Modules\Attendance\Requests\UpdateAttendanceGateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceGateController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('manageGates', AttendanceEvent::class);

        $query = AttendanceGate::query()->withCount('events');

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $like = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

            $query->where(function ($q) use ($term, $like) {
                $q->where('name', $like, "%{$term}%")
                    ->orWhere('code', $like, "%{$term}%")
                    ->orWhere('location', $like, "%{$term}%");
            });
        }

        if ($request->input('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->input('status') === 'inactive') {
            $query->where('is_active', false);
        }

        $gates = $query->orderBy('name')->get();

        $totalCount = AttendanceGate::count();
        $activeCount = AttendanceGate::where('is_active', true)->count();

        return Inertia::render('attendance/Gates', [
            'gates' => $gates,
            'filters' => $request->only(['search', 'status']),
            'metrics' => [
                'total' => $totalCount,
                'active' => $activeCount,
                'inactive' => $totalCount - $activeCount,
            ],
        ]);
    }

    public function store(StoreAttendanceGateRequest $request): RedirectResponse
    {
        Gate::authorize('manageGates', AttendanceEvent::class);

        $data = $request->validated();

        AttendanceGate::create([
            'name' => $data['name'],
            'code' => $data['code'],
            'location' => $data['location'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return back()->with('success', 'Puerta de control creada correctamente.');
    }

    public function update(UpdateAttendanceGateRequest $request, AttendanceGate $gate): RedirectResponse
    {
        Gate::authorize('manageGates', AttendanceEvent::class);

        $data = $request->validated();

        $gate->update([
            'name' => $data['name'],
            'code' => $data['code'],
            'location' => $data['location'] ?? null,
            'is_active' => $data['is_active'] ?? $gate->is_active,
        ]);

        return back()->with('success', 'Puerta de control actualizada correctamente.');
    }

    public function toggle(AttendanceGate $gate): RedirectResponse
    {
        Gate::authorize('manageGates', AttendanceEvent::class);

        $gate->update([
            'is_active' => ! $gate->is_active,
        ]);

        $statusLabel = $gate->is_active ? 'activada' : 'desactivada';

        return back()->with('success', "La puerta {$gate->name} ha sido {$statusLabel}.");
    }

    public function destroy(AttendanceGate $gate): RedirectResponse
    {
        Gate::authorize('manageGates', AttendanceEvent::class);

        if ($gate->events()->exists()) {
            return back()->withErrors([
                'error' => 'No se puede eliminar una puerta que ya tiene movimientos de asistencia registrados. Puedes desactivarla en su lugar.',
            ]);
        }

        $gate->delete();

        return back()->with('success', 'Puerta de control eliminada correctamente.');
    }
}
