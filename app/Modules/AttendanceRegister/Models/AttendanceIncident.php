<?php

namespace App\Modules\AttendanceRegister\Models;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceEvent;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentStatus;
use App\Modules\AttendanceRegister\Enums\AttendanceIncidentType;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceIncident extends Model
{
    use HasFactory;

    protected $table = 'attendance_incidents';

    protected $fillable = [
        'student_id',
        'attendance_event_id',
        'school_year_id',
        'incident_date',
        'incident_type',
        'status',
        'description',
        'resolution_notes',
        'reported_by',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'incident_type' => AttendanceIncidentType::class,
            'status' => AttendanceIncidentStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /** @return BelongsTo<AttendanceEvent, $this> */
    public function attendanceEvent(): BelongsTo
    {
        return $this->belongsTo(AttendanceEvent::class, 'attendance_event_id');
    }

    /** @return BelongsTo<SchoolYear, $this> */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class, 'school_year_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
