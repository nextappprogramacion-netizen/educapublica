<?php

namespace App\Modules\InstitutionalManagement\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string $start_time
 * @property string $end_time
 * @property string|null $description
 * @property bool $is_active
 * @property int|null $custom_tolerance_minutes
 * @property int|null $custom_early_exit_tolerance_minutes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $formatted_time_range
 */
class SchoolShift extends Model
{
    use HasFactory;

    protected $table = 'school_shifts';

    protected $fillable = [
        'name',
        'code',
        'start_time',
        'end_time',
        'custom_tolerance_minutes',
        'custom_early_exit_tolerance_minutes',
        'description',
        'is_active',
    ];

    protected $appends = [
        'formatted_time_range',
    ];

    protected static function booted(): void
    {
        $upperFields = ['name', 'code', 'description'];

        static::retrieved(function (SchoolShift $shift) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($shift->attributes[$field]) && is_string($shift->attributes[$field])) {
                    $shift->attributes[$field] = mb_strtoupper(trim($shift->attributes[$field]), 'UTF-8');
                    $shift->syncOriginalAttribute($field);
                }
            }
        });

        static::saving(function (SchoolShift $shift) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($shift->attributes[$field]) && is_string($shift->attributes[$field])) {
                    $shift->attributes[$field] = mb_strtoupper(trim($shift->attributes[$field]), 'UTF-8');
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'custom_tolerance_minutes' => 'integer',
            'custom_early_exit_tolerance_minutes' => 'integer',
        ];
    }

    /**
     * @return HasMany<Classroom, $this>
     */
    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'school_shift_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Format time range as "HH:MM - HH:MM"
     */
    protected function formattedTimeRange(): Attribute
    {
        return Attribute::make(
            get: function () {
                $start = substr($this->start_time, 0, 5);
                $end = substr($this->end_time, 0, 5);

                return "{$start} - {$end}";
            }
        );
    }
}
