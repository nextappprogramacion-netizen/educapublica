<?php

namespace App\Modules\Attendance\Commands;

use App\Models\User;
use App\Modules\Attendance\Actions\RegisterAttendanceEvent;
use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\AttendanceScheduleStatus;
use App\Modules\Attendance\Enums\UnclosedDeparturePolicy;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\Attendance\Models\AttendanceGate;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentStatus;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentType;
use App\Modules\AttendanceRegister\Models\AttendanceIncident;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\QrIdentification\Models\StudentQrCode;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ClosePendingDeparturesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:close-pending-departures {--date= : Fecha a conciliar YYYY-MM-DD (por defecto hoy)} {--dry-run : Ejecutar sin guardar cambios}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Concilia las asistencias diarias y resuelve salidas no registradas según la política institucional';

    public function handle(RegisterAttendanceEvent $registerAction): int
    {
        $dateParam = $this->option('date');
        $isDryRun = (bool) $this->option('dry-run');

        $targetDate = $dateParam
            ? Carbon::parse($dateParam, 'America/Lima')
            : Carbon::now('America/Lima');

        $this->info("Iniciando conciliación de asistencia para la fecha: {$targetDate->toDateString()}");

        $institution = Institution::current();
        $policy = $institution?->unclosed_departure_policy ?? UnclosedDeparturePolicy::AUTO_RESOLVE_NEXT_DAY_ENTRY;

        $this->info("Política institucional aplicada: {$policy->label()}");

        // Find all students who have valid ENTRY events on target date
        $startOfDay = $targetDate->copy()->startOfDay()->setTimezone('UTC');
        $endOfDay = $targetDate->copy()->endOfDay()->setTimezone('UTC');

        $entries = AttendanceEvent::valid()
            ->where('event_type', AttendanceEventType::ENTRY)
            ->where('is_unclosed', false)
            ->whereBetween('occurred_at', [$startOfDay, $endOfDay])
            ->with(['student.currentEnrollment.classroom.shift', 'qrCode', 'gate'])
            ->orderBy('occurred_at')
            ->get();

        $processedCount = 0;
        $systemOperator = User::where('role', 'admin')->first() ?? User::first();
        $defaultGate = AttendanceGate::where('is_active', true)->first();
        $targetDateStr = $targetDate->toDateString();
        $hasIncidentsTable = Schema::hasTable('attendance_incidents');
        $schoolYearId = SchoolYear::query()
            ->whereDate('starts_at', '<=', $targetDateStr)
            ->whereDate('ends_at', '>=', $targetDateStr)
            ->orderByDesc('is_active')
            ->value('id')
            ?? SchoolYear::where('is_active', true)->value('id');

        foreach ($entries as $entry) {
            $student = $entry->student;
            if (! $student) {
                continue;
            }

            // Check if student had a subsequent valid EXIT on the same day
            $hasExit = AttendanceEvent::valid()
                ->where('student_id', $student->id)
                ->where('event_type', AttendanceEventType::EXIT)
                ->where('occurred_at', '>', $entry->occurred_at)
                ->where('occurred_at', '<=', $endOfDay)
                ->exists();

            if ($hasExit) {
                continue; // Student registered departure normally
            }

            // Student is unclosed
            $processedCount++;
            $this->line(" - Alumno: [{$student->code}] {$student->full_name} sin salida registrada.");

            if ($isDryRun) {
                continue;
            }

            if ($policy === UnclosedDeparturePolicy::AUTO_CLOSE_END_OF_SHIFT) {
                $qrCode = $entry->qrCode ?? StudentQrCode::where('student_id', $student->id)->where('status', 'ACTIVE')->first();
                $gate = $entry->gate ?? $defaultGate;

                if (! $qrCode || ! $gate || ! $systemOperator) {
                    $this->warn("   [Omitido] Faltan datos requeridos (QR, puerta u operador) para cerrar automáticamente al alumno {$student->code}.");

                    continue;
                }

                // Auto create an EXIT event with shift end time
                $shift = $student->currentEnrollment?->classroom?->shift;
                $endTimeStr = $shift?->end_time ?? '18:00:00';

                $exitLima = Carbon::createFromTimeString($endTimeStr, 'America/Lima')
                    ->setDate($targetDate->year, $targetDate->month, $targetDate->day);

                // If exitLima is before entry, set to entry + 1 hour
                $entryLima = $entry->occurred_at->copy()->setTimezone('America/Lima');
                if ($exitLima->lessThanOrEqualTo($entryLima)) {
                    $exitLima = $entryLima->copy()->addHour();
                }

                $registerAction->execute(
                    student: $student,
                    qrCode: $qrCode,
                    gate: $gate,
                    operator: $systemOperator,
                    eventType: AttendanceEventType::EXIT,
                    idempotencyKey: (string) Str::uuid(),
                    occurredAt: $exitLima->setTimezone('UTC'),
                    source: 'AUTO_CLOSE',
                    notes: 'Salida regularizada automáticamente por fin de jornada',
                    scheduleStatus: AttendanceScheduleStatus::ON_TIME,
                    minutesLate: 0,
                    isUnclosed: true
                );

                $entry->update([
                    'is_unclosed' => true,
                    'unclosed_resolved_at' => now(),
                ]);

                if ($hasIncidentsTable) {
                    AttendanceIncident::firstOrCreate(
                        [
                            'student_id' => $student->id,
                            'incident_date' => $targetDateStr,
                            'incident_type' => AttendanceIncidentType::ENTRY_WITHOUT_EXIT,
                        ],
                        [
                            'attendance_event_id' => $entry->id,
                            'school_year_id' => $schoolYearId,
                            'status' => AttendanceIncidentStatus::RESOLVED,
                            'description' => 'Ingreso sin marcación de salida detectado en conciliación nocturna.',
                            'resolution_notes' => 'Salida cerrada automáticamente al fin de turno según política institucional.',
                            'reported_by' => $systemOperator?->id,
                            'resolved_by' => $systemOperator?->id,
                            'resolved_at' => now(),
                        ]
                    );
                }
            } else {
                // FLAG_OMITTED_FOR_INSPECTION or AUTO_RESOLVE_NEXT_DAY_ENTRY
                $flagText = '[Salida omitida - Pendiente de revisión]';
                $currentNotes = $entry->notes ?? '';
                $updatedNotes = str_contains($currentNotes, $flagText)
                    ? $currentNotes
                    : trim($currentNotes.' '.$flagText);

                $entry->update([
                    'is_unclosed' => true,
                    'unclosed_resolved_at' => ($policy === UnclosedDeparturePolicy::AUTO_RESOLVE_NEXT_DAY_ENTRY) ? null : now(),
                    'notes' => $updatedNotes,
                ]);

                if ($hasIncidentsTable) {
                    AttendanceIncident::firstOrCreate(
                        [
                            'student_id' => $student->id,
                            'incident_date' => $targetDateStr,
                            'incident_type' => AttendanceIncidentType::ENTRY_WITHOUT_EXIT,
                        ],
                        [
                            'attendance_event_id' => $entry->id,
                            'school_year_id' => $schoolYearId,
                            'status' => AttendanceIncidentStatus::OPEN,
                            'description' => 'El estudiante registró ingreso pero omitió marcar su salida al cierre de jornada.',
                            'reported_by' => $systemOperator?->id,
                        ]
                    );
                }
            }
        }

        $this->info("Conciliación completada. Total de registros procesados: {$processedCount}".($isDryRun ? ' (Simulación DRY RUN)' : ''));

        return self::SUCCESS;
    }
}
