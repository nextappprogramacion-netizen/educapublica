<?php

namespace App\Modules\AcademicStructure\Services;

use App\Modules\AcademicStructure\Models\Classroom;
use App\Modules\AcademicStructure\Models\EducationalLevel;
use App\Modules\AcademicStructure\Models\SchoolYear;
use Illuminate\Support\Facades\DB;

class AcademicService
{
    /**
     * Get all educational levels with classrooms count.
     */
    public function getLevels()
    {
        return EducationalLevel::withCount('classrooms')
            ->orderBy('id')
            ->get();
    }

    /**
     * Create educational level.
     */
    public function createLevel(array $data): EducationalLevel
    {
        return EducationalLevel::create([
            'name' => trim($data['name']),
            'code' => strtoupper(trim($data['code'])),
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * Update educational level.
     */
    public function updateLevel(EducationalLevel $level, array $data): EducationalLevel
    {
        $level->update([
            'name' => trim($data['name']),
            'code' => strtoupper(trim($data['code'])),
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? $level->is_active,
        ]);

        return $level;
    }

    /**
     * Get all classrooms with their level and active students count.
     */
    public function getClassrooms(?int $levelId = null)
    {
        $query = Classroom::with('educationalLevel')
            ->withCount(['enrollments' => function ($q) {
                $q->where('status', 'ACTIVE');
            }]);

        if ($levelId) {
            $query->where('educational_level_id', $levelId);
        }

        return $query->orderBy('educational_level_id')
            ->orderBy('grade')
            ->orderBy('section')
            ->get();
    }

    /**
     * Create classroom.
     */
    public function createClassroom(array $data): Classroom
    {
        return Classroom::create([
            'educational_level_id' => (int) $data['educational_level_id'],
            'grade' => trim($data['grade']),
            'section' => strtoupper(trim($data['section'])),
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * Update classroom.
     */
    public function updateClassroom(Classroom $classroom, array $data): Classroom
    {
        $classroom->update([
            'educational_level_id' => (int) $data['educational_level_id'],
            'grade' => trim($data['grade']),
            'section' => strtoupper(trim($data['section'])),
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? $classroom->is_active,
        ]);

        return $classroom;
    }

    /**
     * Get all school years.
     */
    public function getSchoolYears()
    {
        return SchoolYear::withCount('enrollments')
            ->orderByDesc('name')
            ->get();
    }

    /**
     * Create or set active school year (ensuring only 1 active school year at a time).
     */
    public function createSchoolYear(array $data): SchoolYear
    {
        return DB::transaction(function () use ($data) {
            $isActive = ! empty($data['is_active']);

            if ($isActive) {
                SchoolYear::where('is_active', true)->update(['is_active' => false]);
            }

            return SchoolYear::create([
                'name' => trim($data['name']),
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'is_active' => $isActive,
            ]);
        });
    }

    /**
     * Set active school year.
     */
    public function setActiveSchoolYear(SchoolYear $schoolYear): SchoolYear
    {
        return DB::transaction(function () use ($schoolYear) {
            SchoolYear::where('id', '!=', $schoolYear->id)->update(['is_active' => false]);
            $schoolYear->update(['is_active' => true]);

            return $schoolYear;
        });
    }
}
