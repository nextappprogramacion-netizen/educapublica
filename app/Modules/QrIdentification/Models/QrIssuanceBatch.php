<?php

namespace App\Modules\QrIdentification\Models;

use App\Models\User;
use App\Modules\QrIdentification\Enums\BatchStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property int $total_students
 * @property int $successful_count
 * @property int $failed_count
 * @property BatchStatus $status
 * @property int|null $created_by
 * @property CarbonImmutable|Carbon|null $started_at
 * @property CarbonImmutable|Carbon|null $completed_at
 * @property CarbonImmutable|Carbon $created_at
 * @property CarbonImmutable|Carbon $updated_at
 * @property User|null $creator
 */
class QrIssuanceBatch extends Model
{
    protected $table = 'qr_issuance_batches';

    protected $fillable = [
        'name',
        'total_students',
        'successful_count',
        'failed_count',
        'status',
        'created_by',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => BatchStatus::class,
            'total_students' => 'integer',
            'successful_count' => 'integer',
            'failed_count' => 'integer',
            'created_by' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
