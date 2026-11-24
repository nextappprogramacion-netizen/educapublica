<?php

namespace App\Modules\InstitutionalManagement\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $school_year_id
 * @property string $name
 * @property string|null $description
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SchoolYear $schoolYear
 * @property-read Collection<int, SchoolCalendarEvent> $events
 */
class SchoolCalendar extends Model
{
    use HasFactory;

    protected $table = 'school_calendars';

    protected $fillable = [
        'school_year_id',
        'name',
        'description',
        'status',
    ];

    /**
     * @return BelongsTo<SchoolYear, $this>
     */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class, 'school_year_id');
    }

    /**
     * @return HasMany<SchoolCalendarEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(SchoolCalendarEvent::class, 'school_calendar_id')
            ->orderBy('start_date');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', 'ACTIVE');
    }
}
