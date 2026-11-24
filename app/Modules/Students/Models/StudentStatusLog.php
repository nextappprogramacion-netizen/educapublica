<?php

namespace App\Modules\Students\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentStatusLog extends Model
{
    use HasFactory;

    protected $table = 'student_status_logs';

    protected $fillable = [
        'student_id',
        'previous_status',
        'new_status',
        'reason',
        'changed_by',
    ];

    protected static function booted(): void
    {
        static::saving(function (StudentStatusLog $log) {
            if (isset($log->attributes['reason']) && is_string($log->attributes['reason'])) {
                $log->attributes['reason'] = mb_strtoupper(trim($log->attributes['reason']), 'UTF-8');
            }
        });
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
