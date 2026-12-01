<?php

namespace App\Modules\InstitutionalManagement\Models;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $original_filename
 * @property int $total_rows
 * @property int $imported_rows
 * @property int $rejected_rows
 * @property string $status
 * @property int|null $imported_by
 * @property array<int, array<string, mixed>>|null $errors_data
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $importedBy
 */
class TeacherImportBatch extends Model
{
    use HasFactory;

    protected $table = 'teacher_import_batches';

    protected $fillable = [
        'original_filename',
        'total_rows',
        'imported_rows',
        'rejected_rows',
        'status',
        'imported_by',
        'errors_data',
        'started_at',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'imported_rows' => 'integer',
            'rejected_rows' => 'integer',
            'errors_data' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function importedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }
}
