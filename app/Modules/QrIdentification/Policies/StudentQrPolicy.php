<?php

namespace App\Modules\QrIdentification\Policies;

use App\Models\User;
use App\Modules\QrIdentification\Models\StudentQrCode;

class StudentQrPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('qr.view');
    }

    public function view(User $user, ?StudentQrCode $qrCode = null): bool
    {
        return $user->hasPermission('qr.view');
    }

    public function generate(User $user): bool
    {
        return $user->hasPermission('qr.generate');
    }

    public function generateBulk(User $user): bool
    {
        return $user->hasPermission('qr.generate_bulk');
    }

    public function print(User $user): bool
    {
        return $user->hasPermission('qr.print');
    }

    public function download(User $user): bool
    {
        return $user->hasPermission('qr.download');
    }

    public function revoke(User $user): bool
    {
        return $user->hasPermission('qr.revoke');
    }

    public function regenerate(User $user): bool
    {
        return $user->hasPermission('qr.regenerate');
    }

    public function history(User $user): bool
    {
        return $user->hasPermission('qr.history');
    }
}
