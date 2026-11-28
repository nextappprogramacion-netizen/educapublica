<?php

namespace App\Modules\InstitutionalManagement\Models;

use App\Models\User;
use App\Modules\InstitutionalManagement\Enums\SchoolCalendarEventType;
use App\Modules\InstitutionalManagement\Enums\SchoolHolidayScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_calendar_id
 * @property string $title
 * @property string|null $description
 * @property SchoolCalendarEventType $event_type
 * @property SchoolHolidayScope $scope
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property bool $is_all_day
 * @property string|null $start_time
 * @property string|null $end_time
 * @property bool $affects_attendance
 * @property string $status
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SchoolCalendar $calendar
 * @property-read User|null $creator
 */
class SchoolCalendarEvent extends Model
{
    use HasFactory;

    protected $table = 'school_calendar_events';

    protected $fillable = [
        'school_calendar_id',
        'title',
        'description',
        'event_type',
        'scope',
        'start_date',
        'end_date',
        'is_all_day',
        'start_time',
        'end_time',
        'affects_attendance',
        'status',
        'created_by',
    ];

    protected static function booted(): void
    {
        $upperFields = ['title', 'description'];

        static::retrieved(function (SchoolCalendarEvent $event) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($event->attributes[$field]) && is_string($event->attributes[$field])) {
                    $event->attributes[$field] = mb_strtoupper(trim($event->attributes[$field]), 'UTF-8');
                    $event->syncOriginalAttribute($field);
                }
            }
        });

        static::saving(function (SchoolCalendarEvent $event) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($event->attributes[$field]) && is_string($event->attributes[$field])) {
                    $event->attributes[$field] = mb_strtoupper(trim($event->attributes[$field]), 'UTF-8');
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_all_day' => 'boolean',
            'affects_attendance' => 'boolean',
            'event_type' => SchoolCalendarEventType::class,
            'scope' => SchoolHolidayScope::class,
        ];
    }

    /**
     * @return BelongsTo<SchoolCalendar, $this>
     */
    public function calendar(): BelongsTo
    {
        return $this->belongsTo(SchoolCalendar::class, 'school_calendar_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', 'ACTIVE');
    }

    /**
     * Scope to events active on or spanning a given date.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOnDate(Builder $query, string $date): void
    {
        $query->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date);
    }
}
