<?php

namespace App\Modules\Students\Services;

use App\Modules\InstitutionalManagement\Models\EducationalLevel;
use App\Modules\InstitutionalManagement\Models\SchoolShift;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\Students\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentService
{
    /**
     * Generate a unique student code e.g. ALU-2026-00001 safely.
     */
    public function generateNextCode(?int $year = null): string
    {
        $year = $year ?? (int) date('Y');
        $prefix = "ALU-{$year}-";

        return DB::transaction(function () use ($prefix) {
            $latestStudent = Student::withTrashed()
                ->where('code', 'LIKE', "{$prefix}%")
                ->orderByRaw('LENGTH(code) DESC')
                ->orderBy('code', 'DESC')
                ->lockForUpdate()
                ->first();

            $nextNumber = 1;
            if ($latestStudent) {
                $lastSequence = (int) substr($latestStudent->code, strlen($prefix));
                $nextNumber = $lastSequence + 1;
            }

            $code = sprintf('%s%05d', $prefix, $nextNumber);

            // Double check safety
            while (Student::withTrashed()->where('code', $code)->exists()) {
                $nextNumber++;
                $code = sprintf('%s%05d', $prefix, $nextNumber);
            }

            return $code;
        });
    }

    /**
     * Get paginated students with relations, search, and filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getPaginatedStudents(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Student::query()
            ->with([
                'currentEnrollment.classroom.educationalLevel',
                'currentEnrollment.classroom.shift',
                'currentEnrollment.schoolYear',
            ]);

        // General search or specific search
        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('code', 'ILIKE', "%{$search}%")
                    ->orWhere('document_number', 'ILIKE', "%{$search}%")
                    ->orWhere('first_name', 'ILIKE', "%{$search}%")
                    ->orWhere('last_name', 'ILIKE', "%{$search}%")
                    ->orWhere(DB::raw("last_name || ' ' || first_name"), 'ILIKE', "%{$search}%")
                    ->orWhere(DB::raw("first_name || ' ' || last_name"), 'ILIKE', "%{$search}%");
            });
        }

        if (! empty($filters['code'])) {
            $query->where('code', 'ILIKE', "%{$filters['code']}%");
        }

        if (! empty($filters['document_number'])) {
            $query->where('document_number', 'ILIKE', "%{$filters['document_number']}%");
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Filtering by educational level, shift, grade, section, classroom, school year
        $shiftFilter = $filters['school_shift_id'] ?? $filters['shift_id'] ?? null;

        if (! empty($filters['educational_level_id']) || ! empty($filters['classroom_id']) || ! empty($filters['school_year_id']) || ! empty($filters['grade']) || ! empty($filters['section']) || ! empty($shiftFilter)) {
            $query->whereHas('enrollments', function ($eq) use ($filters, $shiftFilter) {
                if (! empty($filters['school_year_id'])) {
                    $eq->where('school_year_id', $filters['school_year_id']);
                } else {
                    $eq->where('status', 'ACTIVE');
                }
                if (! empty($filters['classroom_id'])) {
                    $eq->where('classroom_id', $filters['classroom_id']);
                }
                if (! empty($filters['educational_level_id']) || ! empty($filters['grade']) || ! empty($filters['section']) || ! empty($shiftFilter)) {
                    $eq->whereHas('classroom', function ($cq) use ($filters, $shiftFilter) {
                        if (! empty($filters['educational_level_id'])) {
                            $cq->where('educational_level_id', $filters['educational_level_id']);
                        }
                        if (! empty($shiftFilter)) {
                            $cq->where('school_shift_id', (int) $shiftFilter);
                        }
                        if (! empty($filters['grade'])) {
                            $cq->where('grade', $filters['grade']);
                        }
                        if (! empty($filters['section'])) {
                            $cq->where('section', $filters['section']);
                        }
                    });
                }
            });
        }

        return $query->orderBy('last_name', 'ASC')
            ->orderBy('first_name', 'ASC')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Store student photo securely.
     */
    public function storePhoto(UploadedFile $file): string
    {
        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = Str::uuid()->toString().'.'.$extension;
        $path = $file->storeAs('students', $filename, 'public');

        return $path;
    }

    /**
     * Delete student photo from public storage.
     */
    public function deletePhoto(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Form and filter data needed by frontend.
     *
     * @return array<string, mixed>
     */
    public function getFormData(): array
    {
        $activeYear = SchoolYear::active()->first();
        $schoolYears = SchoolYear::orderByDesc('name')->get();
        $shifts = SchoolShift::where('is_active', true)
            ->orderBy('start_time')
            ->get(['id', 'name', 'code', 'start_time', 'end_time']);
        $levels = EducationalLevel::where('is_active', true)
            ->with(['classrooms' => function ($q) {
                $q->with('shift:id,name,code,start_time,end_time')
                    ->where('is_active', true)
                    ->orderBy('grade')
                    ->orderBy('section');
            }])
            ->get();

        return [
            'active_year' => $activeYear,
            'school_years' => $schoolYears,
            'shifts' => $shifts,
            'educational_levels' => $levels,
        ];
    }
}
