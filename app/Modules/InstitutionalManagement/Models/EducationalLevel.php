<?php

namespace App\Modules\InstitutionalManagement\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class EducationalLevel extends Model
{
    use HasFactory;

    protected $table = 'educational_levels';

    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
    ];

    protected static function booted(): void
    {
        $upperFields = ['name', 'code', 'description'];

        static::retrieved(function (EducationalLevel $level) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($level->attributes[$field]) && is_string($level->attributes[$field])) {
                    $level->attributes[$field] = mb_strtoupper(trim($level->attributes[$field]), 'UTF-8');
                    $level->syncOriginalAttribute($field);
                }
            }
        });

        static::saving(function (EducationalLevel $level) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($level->attributes[$field]) && is_string($level->attributes[$field])) {
                    $level->attributes[$field] = mb_strtoupper(trim($level->attributes[$field]), 'UTF-8');
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Grade, $this>
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'educational_level_id')->orderBy('display_order');
    }

    /**
     * @return HasMany<Classroom, $this>
     */
    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'educational_level_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
