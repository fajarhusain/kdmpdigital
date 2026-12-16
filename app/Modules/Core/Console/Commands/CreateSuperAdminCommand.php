<?php

namespace App\Modules\Core\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Membuat akun Super Admin pertama. Tidak ada password bawaan:
 * password diminta secara interaktif dan tidak ditampilkan.
 */
class CreateSuperAdminCommand extends Command
{
    protected $signature = 'kdmp:create-super-admin';

    protected $description = 'Membuat akun Super Admin KDMP DIGITAL (interaktif)';

    public function handle(): int
    {
        $name = $this->ask('Nama lengkap');
        $email = $this->ask('Alamat email');
        $password = $this->secret('Password (minimal 12 karakter, tidak ditampilkan)');
        $passwordConfirmation = $this->secret('Ulangi password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => trim((string) $name),
            'email' => mb_strtolower(trim((string) $email)),
            'password' => $password,
            'is_active' => true,
        ]);

        $user->assignRole('super_admin');

        $this->info("Super Admin {$user->email} berhasil dibuat.");

        return self::SUCCESS;
    }
}
