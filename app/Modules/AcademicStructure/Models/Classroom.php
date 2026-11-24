<?php

namespace App\Modules\AcademicStructure\Models;

use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends Model
{
    use HasFactory;

    protected $table = 'classrooms';

    protected $fillable = [
        'educational_level_id',
        'grade',
        'section',
        'description',
        'is_active',
    ];

    protected $appends = [
        'full_name',
    ];

    protected static function booted(): void
    {
        static::saving(function (Classroom $classroom) {
            foreach (['grade', 'section', 'description'] as $field) {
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
     * @return HasMany<StudentEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'classroom_id');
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
                    return "{$levelName} - {$this->grade} - {$this->section}";
                }

                return "{$this->grade} - {$this->section}";
            }
        );
    }
}
