<?php

namespace App\Modules\Students\Models;

use App\Modules\AcademicStructure\Models\SchoolYear;
use App\Modules\Students\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Student extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'students';

    protected $fillable = [
        'code',
        'document_type',
        'document_number',
        'first_name',
        'last_name',
        'birth_date',
        'gender',
        'photo_path',
        'address',
        'phone',
        'email',
        'status',
        'guardian_name',
        'guardian_relationship',
        'guardian_phone',
        'guardian_document_number',
        'guardian_email',
    ];

    protected $appends = [
        'full_name',
        'photo_url',
    ];

    protected static function booted(): void
    {
        static::saving(function (Student $student) {
            $upperFields = [
                'code',
                'document_type',
                'document_number',
                'first_name',
                'last_name',
                'gender',
                'address',
                'phone',
                'email',
                'guardian_name',
                'guardian_relationship',
                'guardian_phone',
                'guardian_document_number',
                'guardian_email',
            ];

            foreach ($upperFields as $field) {
                if (isset($student->attributes[$field]) && is_string($student->attributes[$field])) {
                    $student->attributes[$field] = mb_strtoupper(trim($student->attributes[$field]), 'UTF-8');
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => StudentStatus::class,
            'birth_date' => 'date',
        ];
    }

    /**
     * @return HasMany<StudentEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'student_id')->orderByDesc('enrolled_at');
    }

    /**
     * Current active enrollment for the current active school year.
     *
     * @return HasOne<StudentEnrollment, $this>
     */
    public function currentEnrollment(): HasOne
    {
        return $this->hasOne(StudentEnrollment::class, 'student_id')
            ->ofMany(
                ['id' => 'max'],
                function ($query) {
                    $activeYearId = SchoolYear::where('is_active', true)->value('id');
                    $query->where('status', 'ACTIVE');
                    if ($activeYearId) {
                        $query->where('school_year_id', $activeYearId);
                    }
                }
            );
    }

    /**
     * @return HasMany<StudentStatusLog, $this>
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(StudentStatusLog::class, 'student_id')->latest();
    }

    /**
     * Full name attribute: Apellidos, Nombres.
     */
    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn () => trim("{$this->last_name}, {$this->first_name}")
        );
    }

    /**
     * Public storage URL for the photo.
     */
    protected function photoUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (! $this->photo_path) {
                    return null;
                }

                return Storage::disk('public')->url($this->photo_path);
            }
        );
    }
}
