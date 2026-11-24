<?php

namespace App\Modules\QrIdentification\Models;

use App\Models\User;
use App\Modules\QrIdentification\Enums\QrCodeStatus;
use App\Modules\Students\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $student_id
 * @property string $token_hash
 * @property QrCodeStatus $status
 * @property CarbonImmutable|Carbon $issued_at
 * @property CarbonImmutable|Carbon|null $revoked_at
 * @property CarbonImmutable|Carbon|null $expires_at
 * @property int|null $revoked_by
 * @property string|null $revocation_reason
 * @property int|null $created_by
 * @property Student|null $student
 * @property User|null $creator
 * @property User|null $revoker
 */
class StudentQrCode extends Model
{
    protected $table = 'student_qr_codes';

    protected $fillable = [
        'student_id',
        'token_hash',
        'status',
        'issued_at',
        'revoked_at',
        'expires_at',
        'revoked_by',
        'revocation_reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => QrCodeStatus::class,
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
            'expires_at' => 'datetime',
            'student_id' => 'integer',
            'created_by' => 'integer',
            'revoked_by' => 'integer',
        ];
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    /**
     * Scope to only include active QR codes.
     *
     * @param  Builder<StudentQrCode>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', QrCodeStatus::ACTIVE);
    }

    /**
     * Scope to only include revoked QR codes.
     *
     * @param  Builder<StudentQrCode>  $query
     */
    public function scopeRevoked(Builder $query): void
    {
        $query->where('status', QrCodeStatus::REVOKED);
    }

    public function isActive(): bool
    {
        if ($this->status !== QrCodeStatus::ACTIVE) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function isRevoked(): bool
    {
        return $this->status === QrCodeStatus::REVOKED;
    }

    public function isExpired(): bool
    {
        return $this->status === QrCodeStatus::EXPIRED
            || ($this->expires_at && $this->expires_at->isPast());
    }
}
