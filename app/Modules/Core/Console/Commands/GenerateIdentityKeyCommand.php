<?php

namespace App\Modules\Core\Console\Commands;

use Illuminate\Console\Command;

/**
 * Membuat KDMP_IDENTITY_HMAC_KEY di file .env (mirip key:generate).
 * Kunci tidak pernah ditampilkan di layar.
 */
class GenerateIdentityKeyCommand extends Command
{
    protected $signature = 'kdmp:identity-key
        {--force : Ganti kunci yang sudah ada (blind index lama menjadi tidak cocok)}';

    protected $description = 'Membuat kunci HMAC untuk deteksi duplikasi NIK/KK';

    public function handle(): int
    {
        $envPath = $this->laravel->environmentFilePath();

        if (! is_file($envPath)) {
            $this->error("File .env tidak ditemukan di {$envPath}.");

            return self::FAILURE;
        }

        $contents = (string) file_get_contents($envPath);
        $hasKey = (bool) preg_match('/^KDMP_IDENTITY_HMAC_KEY=(.+)$/m', $contents);

        if ($hasKey && ! $this->option('force')) {
            $this->info('KDMP_IDENTITY_HMAC_KEY sudah ada. Tidak diubah.');

            return self::SUCCESS;
        }

        if ($hasKey && $this->option('force') && ! $this->confirm(
            'Mengganti kunci membuat semua blind index NIK/KK lama tidak cocok dan harus dihitung ulang. Lanjutkan?'
        )) {
            return self::FAILURE;
        }

        $line = 'KDMP_IDENTITY_HMAC_KEY=base64:'.base64_encode(random_bytes(32));

        if (preg_match('/^KDMP_IDENTITY_HMAC_KEY=.*$/m', $contents)) {
            $contents = preg_replace('/^KDMP_IDENTITY_HMAC_KEY=.*$/m', $line, $contents);
        } else {
            $contents = rtrim($contents).PHP_EOL.PHP_EOL.$line.PHP_EOL;
        }

        file_put_contents($envPath, $contents);

        $this->info('KDMP_IDENTITY_HMAC_KEY berhasil dibuat di .env. Simpan cadangannya di tempat aman.');

        return self::SUCCESS;
    }
}
