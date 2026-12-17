<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Models\Person;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Http\Request;

/**
 * Menampilkan NIK lengkap untuk petugas berwenang. Setiap akses dicatat
 * di audit log dan respons tidak boleh di-cache.
 */
class PersonIdentityController
{
    public function __invoke(Request $request, Person $person, AuditLogger $audit)
    {
        abort_unless($request->user()?->can('people.nik.view'), 403);

        $nik = $person->nikEncrypted();

        $audit->log(
            'person.nik.viewed',
            $person,
            [],
            ['nik' => $person->maskedNik()],
            'NIK lengkap ditampilkan kepada petugas berwenang',
        );

        return response($nik ?? '', 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
        ]);
    }
}
