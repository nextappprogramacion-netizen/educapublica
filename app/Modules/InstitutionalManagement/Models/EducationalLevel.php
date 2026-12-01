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
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property int|null $coordinator_teacher_id
 * @property string|null $coordinator_name
 * @property string|null $coordinator_email
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Teacher|null $coordinatorTeacher
 */
class EducationalLevel extends Model
{
    use HasFactory;

    protected $table = 'educational_levels';

    protected $fillable = [
        'name',
        'code',
        'description',
        'coordinator_teacher_id',
        'coordinator_name',
        'coordinator_email',
        'is_active',
    ];

    protected static function booted(): void
    {
        $upperFields = ['name', 'code', 'description', 'coordinator_name'];
        $nullableUpperFields = ['description', 'coordinator_name'];

        static::retrieved(function (EducationalLevel $level) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($level->attributes[$field]) && is_string($level->attributes[$field])) {
                    $level->attributes[$field] = mb_strtoupper(trim($level->attributes[$field]), 'UTF-8');
                    $level->syncOriginalAttribute($field);
                }
            }

            if (isset($level->attributes['coordinator_email']) && is_string($level->attributes['coordinator_email'])) {
                $level->attributes['coordinator_email'] = mb_strtolower(trim($level->attributes['coordinator_email']), 'UTF-8');
                $level->syncOriginalAttribute('coordinator_email');
            }
        });

        static::saving(function (EducationalLevel $level) use ($upperFields, $nullableUpperFields): void {
            foreach ($upperFields as $field) {
                if (isset($level->attributes[$field]) && is_string($level->attributes[$field])) {
                    $trimmed = mb_strtoupper(trim($level->attributes[$field]), 'UTF-8');
                    $level->attributes[$field] = $trimmed === '' && in_array($field, $nullableUpperFields, true)
                        ? null
                        : $trimmed;
                }
            }

            if (isset($level->attributes['coordinator_email']) && is_string($level->attributes['coordinator_email'])) {
                $email = mb_strtolower(trim($level->attributes['coordinator_email']), 'UTF-8');
                $level->attributes['coordinator_email'] = $email === '' ? null : $email;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'coordinator_teacher_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Teacher, $this>
     */
    public function coordinatorTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'coordinator_teacher_id');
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
