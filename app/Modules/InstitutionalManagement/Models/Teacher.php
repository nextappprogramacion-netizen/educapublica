<?php

namespace App\Modules\InstitutionalManagement\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $code
 * @property string|null $plaza_code
 * @property string $document_type
 * @property string|null $document_number
 * @property string|null $title
 * @property string $first_name
 * @property string $last_name
 * @property string|null $specialty
 * @property string|null $sub_specialty
 * @property string|null $tutor_classroom
 * @property int|null $tutor_classroom_id
 * @property list<string>|null $assigned_sections
 * @property list<array<string, mixed>>|null $teaching_assignments
 * @property int $weekly_hours
 * @property int $max_weekly_hours
 * @property int $non_teaching_hours
 * @property int|null $educational_level_id
 * @property int|null $school_shift_id
 * @property string $contract_type
 * @property string|null $cppe_number
 * @property bool $cppe_enabled
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $photo_path
 * @property Carbon|null $hire_date
 * @property string $status
 * @property string $workflow_stage
 * @property string $siagie_status
 * @property string|null $notes
 * @property array<string, mixed>|null $profile_data
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $full_name
 * @property-read string|null $photo_url
 * @property-read EducationalLevel|null $educationalLevel
 * @property-read SchoolShift|null $shift
 * @property-read Classroom|null $tutorClassroomModel
 */
class Teacher extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'teachers';

    protected $fillable = [
        'code',
        'plaza_code',
        'document_type',
        'document_number',
        'title',
        'first_name',
        'last_name',
        'specialty',
        'sub_specialty',
        'tutor_classroom',
        'tutor_classroom_id',
        'assigned_sections',
        'teaching_assignments',
        'weekly_hours',
        'max_weekly_hours',
        'non_teaching_hours',
        'educational_level_id',
        'school_shift_id',
        'contract_type',
        'cppe_number',
        'cppe_enabled',
        'phone',
        'email',
        'photo_path',
        'hire_date',
        'status',
        'workflow_stage',
        'siagie_status',
        'notes',
        'profile_data',
    ];

    protected $appends = [
        'full_name',
        'photo_url',
    ];

    protected static function booted(): void
    {
        $upperFields = [
            'code',
            'plaza_code',
            'document_type',
            'document_number',
            'title',
            'first_name',
            'last_name',
            'specialty',
            'sub_specialty',
            'tutor_classroom',
            'contract_type',
            'cppe_number',
            'phone',
            'status',
            'workflow_stage',
            'siagie_status',
            'notes',
        ];

        $nullableUpperFields = [
            'plaza_code',
            'document_number',
            'title',
            'specialty',
            'sub_specialty',
            'tutor_classroom',
            'cppe_number',
            'phone',
            'notes',
        ];

        static::retrieved(function (Teacher $teacher) use ($upperFields): void {
            foreach ($upperFields as $field) {
                if (isset($teacher->attributes[$field]) && is_string($teacher->attributes[$field])) {
                    $teacher->attributes[$field] = mb_strtoupper(trim($teacher->attributes[$field]), 'UTF-8');
                    $teacher->syncOriginalAttribute($field);
                }
            }

            if (is_array($teacher->assigned_sections)) {
                $upperSections = array_values(array_map(
                    fn (mixed $s): string => mb_strtoupper(trim((string) $s), 'UTF-8'),
                    $teacher->assigned_sections,
                ));
                $teacher->setAttribute('assigned_sections', $upperSections);
                $teacher->syncOriginalAttribute('assigned_sections');
            }

            if (is_array($teacher->teaching_assignments)) {
                $teacher->setAttribute(
                    'teaching_assignments',
                    self::normalizeTeachingAssignments($teacher->teaching_assignments),
                );
                $teacher->syncOriginalAttribute('teaching_assignments');
            }

            if (is_array($teacher->profile_data)) {
                $teacher->setAttribute(
                    'profile_data',
                    self::normalizeProfileData($teacher->profile_data),
                );
                $teacher->syncOriginalAttribute('profile_data');
            }

            if (isset($teacher->attributes['email']) && is_string($teacher->attributes['email'])) {
                $teacher->attributes['email'] = mb_strtolower(trim($teacher->attributes['email']), 'UTF-8');
                $teacher->syncOriginalAttribute('email');
            }
        });

        static::saving(function (Teacher $teacher) use ($upperFields, $nullableUpperFields): void {
            foreach ($upperFields as $field) {
                if (isset($teacher->attributes[$field]) && is_string($teacher->attributes[$field])) {
                    $trimmed = mb_strtoupper(trim($teacher->attributes[$field]), 'UTF-8');
                    $teacher->attributes[$field] = $trimmed === '' && in_array($field, $nullableUpperFields, true)
                        ? null
                        : $trimmed;
                }
            }

            if (is_array($teacher->assigned_sections)) {
                $teacher->assigned_sections = array_values(array_filter(
                    array_map(
                        fn (mixed $s): string => mb_strtoupper(trim((string) $s), 'UTF-8'),
                        $teacher->assigned_sections,
                    ),
                    fn (string $s): bool => $s !== '',
                ));
            }

            if (is_array($teacher->teaching_assignments)) {
                $teacher->teaching_assignments = self::normalizeTeachingAssignments($teacher->teaching_assignments);
            }

            if (is_array($teacher->profile_data)) {
                $teacher->profile_data = self::normalizeProfileData($teacher->profile_data);
            }

            if (isset($teacher->attributes['email']) && is_string($teacher->attributes['email'])) {
                $email = mb_strtolower(trim($teacher->attributes['email']), 'UTF-8');
                $teacher->attributes['email'] = $email === '' ? null : $email;
            }
        });
    }

    /**
     * @param  array<int, mixed>  $assignments
     * @return list<array<string, mixed>>
     */
    public static function normalizeTeachingAssignments(array $assignments): array
    {
        $normalized = [];

        foreach ($assignments as $row) {
            if (! is_array($row)) {
                continue;
            }

            $classroomId = isset($row['classroom_id']) && $row['classroom_id'] !== '' && $row['classroom_id'] !== null
                ? (int) $row['classroom_id']
                : null;

            $normalized[] = [
                'classroom_id' => $classroomId,
                'section_label' => mb_strtoupper(trim((string) ($row['section_label'] ?? '')), 'UTF-8'),
                'area' => mb_strtoupper(trim((string) ($row['area'] ?? '')), 'UTF-8'),
                'hours' => max(0, (int) ($row['hours'] ?? 0)),
                'shift' => mb_strtoupper(trim((string) ($row['shift'] ?? '')), 'UTF-8'),
                'room' => mb_strtoupper(trim((string) ($row['room'] ?? '')), 'UTF-8'),
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return array<string, mixed>
     */
    public static function normalizeProfileData(array $profile): array
    {
        $boolKeys = ['docs_dni', 'docs_degree', 'docs_police', 'docs_medical', 'siagie_auto_sync'];
        $rawKeys = ['birth_date'];
        $normalized = [];

        foreach ($profile as $key => $value) {
            if (in_array($key, $boolKeys, true)) {
                $normalized[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);

                continue;
            }

            if (in_array($key, $rawKeys, true)) {
                $trimmed = is_string($value) ? trim($value) : '';
                $normalized[$key] = $trimmed === '' ? null : $trimmed;

                continue;
            }

            if (is_string($value)) {
                $normalized[$key] = mb_strtoupper(trim($value), 'UTF-8');

                continue;
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }

    protected function casts(): array
    {
        return [
            'educational_level_id' => 'integer',
            'school_shift_id' => 'integer',
            'tutor_classroom_id' => 'integer',
            'assigned_sections' => 'array',
            'teaching_assignments' => 'array',
            'profile_data' => 'array',
            'weekly_hours' => 'integer',
            'max_weekly_hours' => 'integer',
            'non_teaching_hours' => 'integer',
            'cppe_enabled' => 'boolean',
            'hire_date' => 'date:Y-m-d',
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
     * @return BelongsTo<SchoolShift, $this>
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(SchoolShift::class, 'school_shift_id');
    }

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function tutorClassroomModel(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'tutor_classroom_id');
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(function (): string {
            $prefix = $this->title ? "{$this->title} " : '';

            return trim("{$prefix}{$this->first_name} {$this->last_name}");
        });
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function photoUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->photo_path) {
                return null;
            }

            return Storage::disk('public')->url($this->photo_path);
        });
    }
}
