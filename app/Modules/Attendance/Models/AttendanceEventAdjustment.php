<?php

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceAdjustmentType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property int $attendance_event_id
 * @property AttendanceAdjustmentType $adjustment_type
 * @property string $reason
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AttendanceEvent $event
 * @property-read User $creator
 */
class AttendanceEventAdjustment extends Model
{
    use HasFactory;

    protected $table = 'attendance_event_adjustments';

    protected $fillable = [
        'attendance_event_id',
        'adjustment_type',
        'reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'adjustment_type' => AttendanceAdjustmentType::class,
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Los registros de auditoría de asistencia son inmutables y no pueden modificarse.');
        });

        static::deleting(function (): void {
            throw new LogicException('Los registros de auditoría de asistencia son inmutables y no pueden eliminarse.');
        });
    }

    /**
     * @return BelongsTo<AttendanceEvent, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(AttendanceEvent::class, 'attendance_event_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
