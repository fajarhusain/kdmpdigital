<?php

namespace Tests\Feature\Operations;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class BackupRestoreTest extends TestCase
{
    public function test_backup_is_encrypted_and_restore_returns_same_content(): void
    {
        $database = storage_path('app/private/testing-backup-'.Str::random(6).'.sqlite');
        File::ensureDirectoryExists(dirname($database));
        File::put($database, '');

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $database]);
        DB::purge('sqlite');

        $pdo = new \PDO('sqlite:'.$database);
        $pdo->exec('CREATE TABLE sample (id INTEGER PRIMARY KEY, name TEXT)');
        $pdo->exec("INSERT INTO sample (name) VALUES ('sebelum-backup')");
        $pdo->exec('CREATE TABLE migration_marker (value TEXT)');
        $pdo->exec("INSERT INTO migration_marker (value) VALUES ('asli')");
        unset($pdo);

        $this->artisan('kdmp:backup')->assertSuccessful();

        $files = glob(storage_path('app/private/backups/kdmp-*.sql.enc')) ?: [];
        $this->assertNotEmpty($files);

        $latest = end($files);
        $encrypted = (string) File::get($latest);

        $this->assertStringNotContainsString('sebelum-backup', $encrypted);
        $this->assertStringNotContainsString('SQLite format', $encrypted);

        // Ubah isi database, lalu pulihkan dari backup.
        $pdo = new \PDO('sqlite:'.$database);
        $pdo->exec("UPDATE sample SET name = 'setelah-perubahan'");
        unset($pdo);

        $this->artisan('kdmp:restore', ['file' => 'backups/'.basename($latest), '--force' => true])->assertSuccessful();

        $pdo = new \PDO('sqlite:'.$database);
        $value = $pdo->query('SELECT name FROM sample LIMIT 1')->fetchColumn();
        unset($pdo);

        $this->assertSame('sebelum-backup', $value);

        File::delete($latest);
        File::delete($database);
    }

    public function test_restore_requires_force_flag(): void
    {
        $this->artisan('kdmp:restore', ['file' => 'tidak-ada.sql.enc'])->assertFailed();
    }
}
