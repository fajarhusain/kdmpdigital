<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan dasar. CSP memakai 'unsafe-inline'/'unsafe-eval' karena
 * panel Filament + Livewire membutuhkan inline script; ini dicatat sebagai
 * risiko yang harus diganti dengan nonce sebelum produksi (lihat SECURITY.md).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (! $response->headers->has('Content-Security-Policy')) {
            $isAdmin = $request->is('admin') || $request->is('admin/*')
                || $request->is('livewire/*') || $request->is('filament/*');

            // Panel Filament/Livewire membutuhkan inline/eval. Halaman publik
            // memakai CSP ketat karena hanya memuat aset dari origin sendiri.
            $csp = $isAdmin
                ? "default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; ".
                  "script-src 'self' 'unsafe-inline' 'unsafe-eval'; font-src 'self' data:; ".
                  "connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'"
                : "default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; ".
                  "font-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'";

            $response->headers->set('Content-Security-Policy', $csp);
        }

        return $response;
    }
}
