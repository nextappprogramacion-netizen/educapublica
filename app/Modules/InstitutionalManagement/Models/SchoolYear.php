<?php

namespace App\Modules\InstitutionalManagement\Models;

use App\Modules\InstitutionalManagement\Enums\SchoolYearStatus;
use App\Modules\Students\Models\StudentEnrollment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $name
 * @property string|null $code
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property Carbon|null $enrollment_start_date
 * @property Carbon|null $enrollment_end_date
 * @property SchoolYearStatus $status
 * @property bool $is_current
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SchoolCalendar|null $calendar
 */
class SchoolYear extends Model
{
    use HasFactory;

    protected $table = 'school_years';

    protected $fillable = [
        'name',
        'code',
        'starts_at',
        'ends_at',
        'enrollment_start_date',
        'enrollment_end_date',
        'status',
        'is_current',
        'is_active',
    ];

    protected static function booted(): void
    {
        $upperFields = ['name', 'code'];

        static::retrieved(function (SchoolYear $year) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($year->attributes[$field]) && is_string($year->attributes[$field])) {
                    $year->attributes[$field] = mb_strtoupper(trim($year->attributes[$field]), 'UTF-8');
                    $year->syncOriginalAttribute($field);
                }
            }
        });

        static::saving(function (SchoolYear $year) use ($upperFields): void {
            if (! $year->code && $year->name) {
                $year->code = (string) $year->name;
            }

            foreach ($upperFields as $field) {
                if (isset($year->attributes[$field]) && is_string($year->attributes[$field])) {
                    $year->attributes[$field] = mb_strtoupper(trim($year->attributes[$field]), 'UTF-8');
                }
            }

            // Sync is_active to match active status & is_current
            if ($year->is_current) {
                $year->is_active = true;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'enrollment_start_date' => 'date',
            'enrollment_end_date' => 'date',
            'status' => SchoolYearStatus::class,
            'is_current' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<SchoolCalendar, $this>
     */
    public function calendars(): HasMany
    {
        return $this->hasMany(SchoolCalendar::class, 'school_year_id');
    }

    /**
     * Primary active calendar for this school year.
     *
     * @return HasOne<SchoolCalendar, $this>
     */
    public function calendar(): HasOne
    {
        return $this->hasOne(SchoolCalendar::class, 'school_year_id')
            ->where('status', 'ACTIVE');
    }

    /**
     * @return HasMany<StudentEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'school_year_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $query->where('is_current', true);
    }
}
