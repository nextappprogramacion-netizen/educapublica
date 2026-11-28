<?php

namespace App\Modules\InstitutionalManagement\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $educational_level_id
 * @property string $name
 * @property string $code
 * @property int $display_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read EducationalLevel $level
 */
class Grade extends Model
{
    use HasFactory;

    protected $table = 'grades';

    protected $fillable = [
        'educational_level_id',
        'name',
        'code',
        'display_order',
        'is_active',
    ];

    protected static function booted(): void
    {
        $upperFields = ['name', 'code'];

        static::retrieved(function (Grade $grade) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($grade->attributes[$field]) && is_string($grade->attributes[$field])) {
                    $grade->attributes[$field] = mb_strtoupper(trim($grade->attributes[$field]), 'UTF-8');
                    $grade->syncOriginalAttribute($field);
                }
            }
        });

        static::saving(function (Grade $grade) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($grade->attributes[$field]) && is_string($grade->attributes[$field])) {
                    $grade->attributes[$field] = mb_strtoupper(trim($grade->attributes[$field]), 'UTF-8');
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'display_order' => 'integer',
            'educational_level_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<EducationalLevel, $this>
     */
    public function level(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class, 'educational_level_id');
    }

    /**
     * @return HasMany<Classroom, $this>
     */
    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'grade_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
