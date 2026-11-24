<?php

namespace App\Modules\QrIdentification\Actions;

use App\Models\User;
use App\Modules\QrIdentification\Enums\QrCodeStatus;
use App\Modules\QrIdentification\Models\StudentQrCode;
use Illuminate\Validation\ValidationException;

class RevokeStudentQr
{
    /**
     * Revoke an active QR identification code.
     */
    public function execute(StudentQrCode $qrCode, string $reason, ?User $user = null): StudentQrCode
    {
        if ($qrCode->status === QrCodeStatus::REVOKED) {
            throw ValidationException::withMessages([
                'status' => 'La identificación QR ya se encuentra revocada.',
            ]);
        }

        $qrCode->update([
            'status' => QrCodeStatus::REVOKED,
            'revoked_at' => now(),
            'revoked_by' => $user?->id,
            'revocation_reason' => trim($reason),
        ]);

        return $qrCode->fresh();
    }
}
