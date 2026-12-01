<?php

namespace App\Modules\InstitutionalManagement\Models;

use App\Modules\Students\Models\StudentEnrollment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $educational_level_id
 * @property int|null $grade_id
 * @property int|null $school_shift_id
 * @property string $grade
 * @property string $section
 * @property string|null $code
 * @property int|null $capacity
 * @property string|null $description
 * @property string|null $tutor
 * @property string|null $co_tutor
 * @property array<int, array<string, mixed>>|null $schedule
 * @property bool $is_active
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $full_name
 * @property-read EducationalLevel|null $educationalLevel
 * @property-read Grade|null $gradeModel
 * @property-read SchoolShift|null $shift
 */
class Classroom extends Model
{
    use HasFactory;

    protected $table = 'classrooms';

    protected $fillable = [
        'educational_level_id',
        'grade_id',
        'school_shift_id',
        'grade',
        'section',
        'code',
        'capacity',
        'description',
        'tutor',
        'co_tutor',
        'schedule',
        'is_active',
        'status',
    ];

    protected $appends = [
        'full_name',
    ];

    protected static function booted(): void
    {
        $upperFields = ['grade', 'section', 'description', 'code', 'tutor', 'co_tutor', 'status'];

        static::retrieved(function (Classroom $classroom) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($classroom->attributes[$field]) && is_string($classroom->attributes[$field])) {
                    $classroom->attributes[$field] = mb_strtoupper(trim($classroom->attributes[$field]), 'UTF-8');
                    $classroom->syncOriginalAttribute($field);
                }
            }
        });

        static::saving(function (Classroom $classroom) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($classroom->attributes[$field]) && is_string($classroom->attributes[$field])) {
                    $classroom->attributes[$field] = mb_strtoupper(trim($classroom->attributes[$field]), 'UTF-8');
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'educational_level_id' => 'integer',
            'grade_id' => 'integer',
            'school_shift_id' => 'integer',
            'capacity' => 'integer',
            'schedule' => 'array',
        ];
    }

    /**
     * @return BelongsTo<EducationalLevel, $this>
     */
    public function educationalLevel(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class, 'educational_level_id');
    }

    /**
     * @return BelongsTo<Grade, $this>
     */
    public function gradeModel(): BelongsTo
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }

    /**
     * @return BelongsTo<SchoolShift, $this>
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(SchoolShift::class, 'school_shift_id');
    }

    /**
     * @return HasMany<StudentEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'classroom_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Formatted classroom name e.g. "Primaria - 1.º Grado - A"
     */
    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: function () {
                $levelName = $this->educationalLevel?->name ?? '';
                if ($levelName !== '') {
                    return mb_strtoupper("{$levelName} - {$this->grade} - {$this->section}", 'UTF-8');
                }

                return mb_strtoupper("{$this->grade} - {$this->section}", 'UTF-8');
            }
        );
    }
}
