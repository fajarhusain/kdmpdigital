<?php

namespace App\Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Restore backup terenkripsi. Tindakan merusak: wajib --force.
 * Disarankan menghentikan aplikasi/queue sebelum restore.
 */
class RestoreDatabaseCommand extends Command
{
    protected $signature = 'kdmp:restore {file : Nama berkas di storage/app/private/backups atau path absolut} {--force : Wajib untuk benar-benar menimpa database}';

    protected $description = 'Memulihkan database dari backup terenkripsi (destruktif)';

    public function handle(Encrypter $encrypter): int
    {
        if (! $this->option('force')) {
            $this->error('Restore menimpa database. Jalankan ulang dengan --force setelah yakin.');

            return self::FAILURE;
        }

        $file = (string) $this->argument('file');
        $path = str_starts_with($file, '/') ? $file : storage_path('app/private/'.$file);

        if (! File::exists($path)) {
            $this->error('Berkas backup tidak ditemukan: '.$path);

            return self::FAILURE;
        }

        try {
            $sql = $encrypter->decryptString((string) File::get($path));
        } catch (Throwable $exception) {
            $this->error('Tidak dapat mendekripsi backup (APP_KEY berbeda?): '.$exception->getMessage());

            return self::FAILURE;
        }

        $connection = DB::connection();
        $driver = $connection->getDriverName();

        try {
            if ($driver === 'sqlite') {
                $database = (string) $connection->getDatabaseName();
                DB::disconnect();
                File::put($database, $sql);
                DB::reconnect();
                $this->info('Database SQLite dipulihkan dari '.basename($path));
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                $config = config('database.connections.'.DB::getDefaultConnection());
                $process = new Process([
                    'mysql',
                    '--host='.($config['host'] ?? '127.0.0.1'),
                    '--port='.($config['port'] ?? 3306),
                    '--user='.($config['username'] ?? 'root'),
                    (string) ($config['database'] ?? ''),
                ]);
                $process->setEnv(['MYSQL_PWD' => (string) ($config['password'] ?? '')]);
                $process->setInput($sql);
                $process->setTimeout(600);
                $process->run();

                if (! $process->isSuccessful()) {
                    throw new \RuntimeException('mysql gagal: '.mb_substr($process->getErrorOutput(), 0, 500));
                }

                $this->info('Database MySQL dipulihkan dari '.basename($path));
            } else {
                throw new \RuntimeException("Restore untuk driver {$driver} belum didukung.");
            }
        } catch (Throwable $exception) {
            $this->error('Restore gagal: '.$exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
