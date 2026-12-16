<?php

namespace App\Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Backup database terenkripsi (Laravel Encrypter, APP_KEY).
 * SQLite: salin berkas basis data. MySQL: mysqldump (password lewat env).
 * Berkas disimpan di disk privat; retensi diatur KDMP_BACKUP_RETENTION_DAYS.
 */
class BackupDatabaseCommand extends Command
{
    protected $signature = 'kdmp:backup';

    protected $description = 'Membuat backup database terenkripsi';

    public function handle(Encrypter $encrypter): int
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $directory = 'backups';
        $filename = 'kdmp-'.now()->format('Ymd-His').'.sql.enc';

        try {
            $dump = match ($driver) {
                'sqlite' => $this->dumpSqlite((string) $connection->getDatabaseName()),
                'mysql', 'mariadb' => $this->dumpMysql(),
                default => throw new \RuntimeException("Backup untuk driver {$driver} belum didukung."),
            };
        } catch (Throwable $exception) {
            $this->error('Backup gagal: '.$exception->getMessage());

            return self::FAILURE;
        }

        Storage::disk('local')->makeDirectory($directory);
        Storage::disk('local')->put($directory.'/'.$filename, $encrypter->encryptString($dump));

        $this->info('Backup terenkripsi dibuat: storage/app/private/'.$directory.'/'.$filename);
        $this->line('Ukuran terenkripsi: '.number_format(Storage::disk('local')->size($directory.'/'.$filename)).' byte');

        $this->pruneOldBackups($directory);

        return self::SUCCESS;
    }

    private function dumpSqlite(string $path): string
    {
        if (! File::exists($path)) {
            throw new \RuntimeException('Berkas SQLite tidak ditemukan: '.$path);
        }

        return (string) File::get($path);
    }

    private function dumpMysql(): string
    {
        $config = config('database.connections.'.DB::getDefaultConnection());

        $process = new Process([
            'mysqldump',
            '--single-transaction',
            '--quick',
            '--routines',
            '--triggers',
            '--host='.($config['host'] ?? '127.0.0.1'),
            '--port='.($config['port'] ?? 3306),
            '--user='.($config['username'] ?? 'root'),
            (string) ($config['database'] ?? ''),
        ]);

        $process->setEnv(['MYSQL_PWD' => (string) ($config['password'] ?? '')]);
        $process->setTimeout(600);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new \RuntimeException('mysqldump gagal: '.mb_substr($process->getErrorOutput(), 0, 500));
        }

        return $process->getOutput();
    }

    private function pruneOldBackups(string $directory): void
    {
        $days = (int) config('kdmp.backup.retention_days', 14);

        foreach (Storage::disk('local')->files($directory) as $file) {
            if (Storage::disk('local')->lastModified($file) < now()->subDays($days)->getTimestamp()) {
                Storage::disk('local')->delete($file);
                $this->line('Backup lama dihapus: '.$file);
            }
        }
    }
}
