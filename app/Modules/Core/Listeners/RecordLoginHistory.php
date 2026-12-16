<?php

namespace App\Modules\Core\Listeners;

use App\Models\User;
use App\Modules\Core\Models\LoginHistory;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;

/**
 * Mencatat percobaan login tanpa pernah menyimpan password.
 * Hanya email/username yang dicoba (identifier) yang disimpan.
 */
class RecordLoginHistory
{
    public function handleLogin(Login $event): void
    {
        $user = $event->user;

        LoginHistory::create([
            'user_id' => $user->getAuthIdentifier(),
            'identifier' => $user instanceof User ? $user->email : null,
            'ip_address' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
            'successful' => true,
        ]);

        if ($user instanceof User) {
            $user->forceFill(['last_login_at' => now()])->saveQuietly();
        }
    }

    public function handleFailed(Failed $event): void
    {
        $identifier = $event->credentials['email'] ?? $event->credentials['username'] ?? null;

        LoginHistory::create([
            'user_id' => $event->user?->getAuthIdentifier(),
            'identifier' => is_string($identifier) ? mb_substr($identifier, 0, 255) : null,
            'ip_address' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
            'successful' => false,
            'failure_reason' => $event->user === null ? 'kredensial_tidak_cocok' : 'ditolak',
        ]);
    }
}
