<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

/**
 * Mendaftarkan ServiceProvider setiap modul yang aktif di config/kdmp.php.
 *
 * Dengan cara ini setiap modul (Core, Retail, LPG, ...) tetap terpisah
 * namun berjalan dalam satu aplikasi dan satu database (modular monolith).
 */
class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach ((array) config('kdmp.modules', []) as $provider) {
            if (! is_string($provider) || ! class_exists($provider)) {
                throw new InvalidArgumentException(
                    'Provider modul tidak ditemukan: '.(is_string($provider) ? $provider : gettype($provider))
                );
            }

            $this->app->register($provider);
        }
    }
}
