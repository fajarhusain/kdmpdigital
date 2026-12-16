<?php

namespace App\Modules\Core\Listeners;

use App\Models\User;
use App\Modules\Core\Models\LoginHistory;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Validation\ValidationException;

/**
 * Akun nonaktif tidak boleh login sama sekali, apa pun guard-nya.
 * Dipasang pada event Attempting sehingga berlaku untuk Filament, portal,
 * maupun pemanggilan Auth::attempt() langsung.
 */
class PreventInactiveLogin
{
    public function handle(Attempting $event): void
    {
        $provider = auth()->getProvider();

        if (! method_exists($provider, 'retrieveByCredentials')) {
            return;
        }

        $user = $provider->retrieveByCredentials($event->credentials);

        if (! $user instanceof User) {
            return;
        }

        if ($user->is_active === false) {
            LoginHistory::create([
                'user_id' => $user->getAuthIdentifier(),
                'identifier' => mb_substr((string) ($event->credentials['email'] ?? ''), 0, 255),
                'ip_address' => request()->ip(),
                'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
                'successful' => false,
                'failure_reason' => 'akun_nonaktif',
            ]);

            throw ValidationException::withMessages([
                'email' => 'Akun Anda tidak aktif. Hubungi pengurus koperasi.',
            ]);
        }
    }
}
