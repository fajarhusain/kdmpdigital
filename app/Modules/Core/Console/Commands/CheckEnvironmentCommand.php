<?php

namespace App\Modules\Core\Console\Commands;

use App\Modules\Core\Services\IdentityProtector;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Analisis lingkungan: PHP, ekstensi, database, kunci, penyimpanan privat.
 * Tidak menampilkan nilai rahasia apa pun.
 */
class CheckEnvironmentCommand extends Command
{
    protected $signature = 'kdmp:check-environment';

    protected $description = 'Memeriksa kesiapan lingkungan KDMP DIGITAL';

    private const REQUIRED_EXTENSIONS = [
        'bcmath', 'ctype', 'fileinfo', 'intl', 'mbstring', 'openssl',
        'pdo', 'tokenizer', 'xml', 'zip', 'gd',
    ];

    public function handle(): int
    {
        $rows = [];
        $critical = false;

        $phpOk = version_compare(PHP_VERSION, '8.2.0', '>=');
        $rows[] = ['PHP >= 8.2', PHP_VERSION, $phpOk];
        $critical = $critical || ! $phpOk;

        foreach (self::REQUIRED_EXTENSIONS as $ext) {
            $loaded = extension_loaded($ext);
            $rows[] = ["Ekstensi {$ext}", $loaded ? 'terpasang' : 'TIDAK ADA', $loaded];
            $critical = $critical || ! $loaded;
        }

        $tz = config('app.timezone');
        $rows[] = ['Zona waktu', $tz, $tz === 'Asia/Jakarta'];

        $locale = config('app.locale');
        $rows[] = ['Bahasa', $locale, $locale === 'id'];

        $appKey = (string) config('app.key') !== '';
        $rows[] = ['APP_KEY', $appKey ? 'ada' : 'BELUM DIATUR', $appKey];
        $critical = $critical || ! $appKey;

        try {
            app(IdentityProtector::class)->blindIndex(IdentityProtector::TYPE_NIK, '0000000000000000');
            $rows[] = ['KDMP_IDENTITY_HMAC_KEY', 'valid', true];
        } catch (Throwable $e) {
            $rows[] = ['KDMP_IDENTITY_HMAC_KEY', $e->getMessage(), false];
            $critical = true;
        }

        try {
            $pdo = DB::connection()->getPdo();
            $driver = DB::connection()->getDriverName();
            $version = (string) $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);
            $rows[] = ['Database', "{$driver} {$version} (".DB::connection()->getDatabaseName().')', true];

            if (! in_array($driver, ['mysql', 'mariadb'], true)) {
                $rows[] = ['Database produksi', 'Produksi wajib MySQL/MariaDB', false];
            }
        } catch (Throwable $e) {
            $rows[] = ['Database', 'GAGAL TERHUBUNG: '.class_basename($e), false];
            $critical = true;
        }

        try {
            $disk = Storage::disk(config('kdmp.documents.disk'));
            $probe = 'kdmp-env-check-'.bin2hex(random_bytes(4)).'.tmp';
            $disk->put($probe, 'ok');
            $disk->delete($probe);
            $public = config('filesystems.disks.'.config('kdmp.documents.disk').'.visibility') === 'public';
            $rows[] = ['Penyimpanan dokumen', $public ? 'DISK PUBLIK - TIDAK AMAN' : 'privat, dapat ditulis', ! $public];
            $critical = $critical || $public;
        } catch (Throwable $e) {
            $rows[] = ['Penyimpanan dokumen', 'GAGAL MENULIS', false];
            $critical = true;
        }

        $rows[] = ['Queue', (string) config('queue.default'), config('queue.default') !== 'sync'];

        $isProduction = app()->environment('production');
        $debug = (bool) config('app.debug');
        $rows[] = ['APP_DEBUG (produksi)', $debug ? 'AKTIF — WAJIB dimatikan' : 'nonaktif', ! ($isProduction && $debug)];

        if ($isProduction && $debug) {
            $critical = true;
        }

        $sessionSecure = (bool) config('session.secure');
        $rows[] = ['Session secure cookie', $sessionSecure ? 'aktif' : 'nonaktif', ! $isProduction || $sessionSecure];

        $sessionEncrypt = (bool) config('session.encrypt');
        $rows[] = ['Session terenkripsi', $sessionEncrypt ? 'aktif' : 'nonaktif', ! $isProduction || $sessionEncrypt];

        $this->table(
            ['Pemeriksaan', 'Hasil', 'Status'],
            array_map(fn ($r) => [$r[0], $r[1], $r[2] ? 'OK' : 'PERLU TINDAKAN'], $rows),
        );

        if ($critical) {
            $this->error('Ada masalah kritis yang harus diperbaiki.');

            return self::FAILURE;
        }

        $this->info('Lingkungan siap. Butir "PERLU TINDAKAN" non-kritis tetap perlu ditinjau sebelum produksi.');

        return self::SUCCESS;
    }
}
