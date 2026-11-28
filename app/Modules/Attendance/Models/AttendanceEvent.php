<?php

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceAdjustmentType;
use App\Modules\Attendance\Enums\AttendanceEventType;
use App\Modules\Attendance\Enums\AttendanceScheduleStatus;
use App\Modules\QrIdentification\Models\StudentQrCode;
use App\Modules\Students\Models\Student;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * @property int $id
 * @property int $student_id
 * @property int $student_qr_code_id
 * @property int $attendance_gate_id
 * @property int $operator_id
 * @property AttendanceEventType $event_type
 * @property AttendanceScheduleStatus $schedule_status
 * @property int $minutes_late
 * @property Carbon $occurred_at
 * @property string $idempotency_key
 * @property string $source
 * @property string|null $notes
 * @property bool $is_unclosed
 * @property Carbon|null $unclosed_resolved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read bool $is_voided
 * @property-read string $occurred_at_lima
 * @property-read Student $student
 * @property-read StudentQrCode $qrCode
 * @property-read AttendanceGate $gate
 * @property-read User $operator
 * @property-read AttendanceEventAdjustment|null $adjustment
 */
class AttendanceEvent extends Model
{
    use HasFactory;

    protected $table = 'attendance_events';

    protected $fillable = [
        'student_id',
        'student_qr_code_id',
        'attendance_gate_id',
        'operator_id',
        'event_type',
        'schedule_status',
        'minutes_late',
        'occurred_at',
        'idempotency_key',
        'source',
        'notes',
        'is_unclosed',
        'unclosed_resolved_at',
    ];

    protected $appends = [
        'is_voided',
        'occurred_at_lima',
    ];

    /**
     * Core event columns that cannot be mutated after creation.
     *
     * @var list<string>
     */
    private const IMMUTABLE_ATTRIBUTES = [
        'student_id',
        'student_qr_code_id',
        'attendance_gate_id',
        'operator_id',
        'event_type',
        'occurred_at',
        'idempotency_key',
        'source',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $event): void {
            foreach (self::IMMUTABLE_ATTRIBUTES as $attribute) {
                if ($event->isDirty($attribute)) {
                    throw new LogicException(
                        "Los movimientos de asistencia son inmutables y no se puede modificar '{$attribute}'."
                    );
                }
            }
        });

        static::deleting(function (): void {
            throw new LogicException(
                'Los movimientos de asistencia son inmutables y no pueden eliminarse. Utilice una anulación auditada.'
            );
        });
    }

    protected function casts(): array
    {
        return [
            'event_type' => AttendanceEventType::class,
            'schedule_status' => AttendanceScheduleStatus::class,
            'minutes_late' => 'integer',
            'is_unclosed' => 'boolean',
            'unclosed_resolved_at' => 'datetime',
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return BelongsTo<StudentQrCode, $this>
     */
    public function qrCode(): BelongsTo
    {
        return $this->belongsTo(StudentQrCode::class, 'student_qr_code_id');
    }

    /**
     * @return BelongsTo<AttendanceGate, $this>
     */
    public function gate(): BelongsTo
    {
        return $this->belongsTo(AttendanceGate::class, 'attendance_gate_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    /**
     * @return HasMany<AttendanceEventAdjustment, $this>
     */
    public function adjustments(): HasMany
    {
        return $this->hasMany(AttendanceEventAdjustment::class, 'attendance_event_id');
    }

    /**
     * Get the active void adjustment, if any.
     *
     * @return HasOne<AttendanceEventAdjustment, $this>
     */
    public function adjustment(): HasOne
    {
        return $this->hasOne(AttendanceEventAdjustment::class, 'attendance_event_id')
            ->where('adjustment_type', 'VOID');
    }

    /**
     * Determine if this event has been voided.
     */
    protected function isVoided(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->relationLoaded('adjustments')) {
                    return $this->adjustments->contains(
                        fn (AttendanceEventAdjustment $adj): bool => $adj->adjustment_type === AttendanceAdjustmentType::VOID
                    );
                }

                if ($this->relationLoaded('adjustment')) {
                    return $this->adjustment !== null;
                }

                return $this->adjustments()->where('adjustment_type', AttendanceAdjustmentType::VOID->value)->exists();
            }
        );
    }

    /**
     * Formatted timestamp in America/Lima timezone.
     */
    protected function occurredAtLima(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->occurred_at?->copy()->setTimezone('America/Lima')->format('d/m/Y H:i:s')
        );
    }

    /**
     * Filter query to only valid (non-voided) events.
     *
     * @param  Builder<self>  $query
     */
    public function scopeValid(Builder $query): void
    {
        $query->whereDoesntHave('adjustments', function (Builder $q) {
            $q->where('adjustment_type', 'VOID');
        });
    }

    /**
     * Filter query to only voided events.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVoided(Builder $query): void
    {
        $query->whereHas('adjustments', function (Builder $q) {
            $q->where('adjustment_type', 'VOID');
        });
    }

    /**
     * Scope to filter by date in America/Lima timezone.
     *
     * @param  Builder<self>  $query
     */
    public function scopeForDate(Builder $query, string $date): void
    {
        $start = Carbon::parse($date, 'America/Lima')->startOfDay()->setTimezone('UTC');
        $end = Carbon::parse($date, 'America/Lima')->endOfDay()->setTimezone('UTC');

        $query->whereBetween('occurred_at', [$start, $end]);
    }
}
