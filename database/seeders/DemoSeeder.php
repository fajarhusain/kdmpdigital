<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Core\Models\Person;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Services\FamilyService;
use App\Modules\Core\Services\PersonService;
use App\Modules\Fertilizer\Models\Farmer;
use App\Modules\Fertilizer\Models\Fertilizer;
use App\Modules\Finance\Database\Seeders\FinanceSeeder;
use App\Modules\LPG\Database\Seeders\LpgSeeder;
use App\Modules\LPG\Models\LpgDistribution;
use App\Modules\LPG\Models\LpgProduct;
use App\Modules\LPG\Models\LpgRegistration;
use App\Modules\LPG\Services\DistributionService;
use App\Modules\LPG\Services\LpgStockService;
use App\Modules\LPG\Services\RegistrationService;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\ProductCategory;
use App\Modules\Retail\Models\Unit;
use App\Modules\Retail\Models\Warehouse;
use App\Modules\Retail\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data DEMONSTRASI berlabel SIMULASI + akun demo untuk mencoba setiap peran.
 *
 * - Tidak dijalankan otomatis di produksi.
 * - Password akun demo diambil dari env KDMP_DEMO_PASSWORD. Bila kosong,
 *   password acak dibuat dan HANYA dicetak sekali di konsol (tidak ditulis
 *   ke kode/dokumentasi).
 * - Aman dijalankan berulang (idempoten).
 */
class DemoSeeder extends Seeder
{
    /** @var array<string, string> email => role */
    private const ACCOUNTS = [
        'demo.superadmin@example.test' => 'super_admin',
        'demo.admin@example.test' => 'admin_koperasi',
        'demo.kasir@example.test' => 'kasir_minimarket',
        'demo.verifikator@example.test' => 'petugas_verifikasi',
        'demo.lpg@example.test' => 'petugas_lpg',
        'demo.pupuk@example.test' => 'petugas_pupuk',
        'demo.warga@example.test' => 'masyarakat',
    ];

    private ?string $password = null;

    private bool $passwordIsNew = false;

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoSeeder tidak dijalankan di produksi.');

            return;
        }

        $this->call(AccessSeeder::class);
        $this->call(FinanceSeeder::class);
        $this->call(LpgSeeder::class);

        $this->password = (string) env('KDMP_DEMO_PASSWORD', '');

        if ($this->password === '') {
            $this->password = Str::password(16);
            $this->passwordIsNew = true;
        }

        $users = $this->seedAccounts();

        $this->seedRetail($users['demo.kasir@example.test']);
        $person = $this->seedCitizen($users['demo.superadmin@example.test'], $users['demo.warga@example.test']);
        $this->seedLpg($person, $users['demo.lpg@example.test'], $users['demo.superadmin@example.test']);
        $this->seedFertilizer($person);

        Setting::query()->updateOrCreate(
            ['group' => 'demo', 'key' => 'active'],
            ['value' => '1', 'type' => 'bool', 'description' => 'Data SIMULASI aktif', 'is_public' => true],
        );

        $this->printCredentials();
    }

    /**
     * @return array<string, User>
     */
    private function seedAccounts(): array
    {
        $users = [];

        foreach (self::ACCOUNTS as $email => $role) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => '[SIMULASI] '.ucwords(str_replace(['demo.', '.', '@example.test'], ['', ' ', ''], $email)),
                    'password' => $this->password,
                    'is_active' => true,
                ],
            );

            // Password demo selalu diselaraskan dengan env/nilai acak yang dicetak,
            // agar akun lama tidak tertinggal dengan password tak diketahui.
            $user->forceFill([
                'name' => '[SIMULASI] '.ucwords(str_replace(['demo.', '.', '@example.test'], ['', ' ', ''], $email)),
                'password' => $this->password,
                'is_active' => true,
            ])->save();

            $user->syncRoles([$role]);
            $users[$email] = $user;
        }

        return $users;
    }

    private function seedRetail(User $kasir): void
    {
        $category = ProductCategory::query()->firstOrCreate(['name' => '[SIMULASI] Sembako'], ['is_active' => true]);
        $unit = Unit::query()->firstOrCreate(['name' => 'Pcs'], ['symbol' => 'pcs']);
        $warehouse = Warehouse::query()->firstOrCreate(['code' => 'SIM-01'], ['name' => '[SIMULASI] Gudang Demo']);

        foreach ([
            ['SIM-BERAS', '[SIMULASI] Beras 1 kg', '12000', '15000'],
            ['SIM-GULA', '[SIMULASI] Gula 1 kg', '14000', '17000'],
        ] as [$sku, $name, $cost, $price]) {
            $product = Product::query()->firstOrCreate(
                ['sku' => $sku],
                [
                    'category_id' => $category->id, 'unit_id' => $unit->id,
                    'name' => $name, 'cost_price' => $cost, 'sell_price' => $price, 'minimum_stock' => 5,
                ],
            );

            // Stok awal hanya diberikan sekali agar seeder idempoten.
            if ($product->wasRecentlyCreated) {
                app(InventoryService::class)->receive($warehouse->id, $product->id, '20', $cost, 'demo_seeder', null, $kasir->id);
            }
        }
    }

    private function seedCitizen(User $admin, User $warga): Person
    {
        $person = app(PersonService::class)->findByNik('9999000099990001')
            ?? app(PersonService::class)->create([
                'nik' => '9999000099990001',
                'name' => '[SIMULASI] Warga Demo',
                'phone' => '081200000009',
                'address' => 'Alamat simulasi',
            ], $admin);

        if ($person->user_id !== $warga->getKey()) {
            $person->forceFill(['user_id' => $warga->getKey()])->save();
        }

        app(FamilyService::class)->findByKk('9999000099990002')
            ?? app(FamilyService::class)->create([
                'kk_number' => '9999000099990002',
                'head_person_id' => $person->id,
                'address' => 'Alamat simulasi',
            ], $admin->id);

        return $person;
    }

    private function seedLpg(Person $person, User $petugas, User $admin): void
    {
        $registration = LpgRegistration::query()
            ->where('person_id', $person->id)
            ->first();

        if ($registration === null) {
            $registration = app(RegistrationService::class)->register([
                'nik' => '9999000099990001',
                'kk_number' => '9999000099990002',
                'name' => '[SIMULASI] Warga Demo',
                'address' => 'Alamat simulasi',
            ], $admin);
        }

        if (! $registration->isVerified()) {
            app(RegistrationService::class)->verify($registration, $petugas);
        }

        $lpg = LpgProduct::query()->firstOrFail();

        if ($lpg->stock() === 0) {
            app(LpgStockService::class)->receive($lpg, 20, $petugas);
        }

        if (! LpgDistribution::query()->where('registration_id', $registration->id)->exists()) {
            app(DistributionService::class)->distribute(
                $registration->fresh(),
                $lpg,
                1,
                'demo-lpg-1',
                $petugas,
                'Data SIMULASI',
            );
        }
    }

    private function seedFertilizer(Person $person): void
    {
        Fertilizer::query()->firstOrCreate(
            ['name' => '[SIMULASI] Urea'],
            ['unit' => 'kg', 'price' => 2500, 'cost_price' => 2000, 'is_active' => true],
        );

        Farmer::query()->firstOrCreate(
            ['person_id' => $person->id],
            ['verification_status' => 'menunggu', 'phone' => $person->phone],
        );
    }

    private function printCredentials(): void
    {
        if ($this->command === null) {
            return;
        }

        $this->command->info('Akun demo (SEMUA memakai password yang sama):');
        $this->command->table(
            ['Email', 'Role'],
            collect(self::ACCOUNTS)->map(fn (string $role, string $email) => [$email, $role])->values()->all(),
        );

        if ($this->passwordIsNew) {
            $this->command->warn('Password demo dibuat acak: '.$this->password);
            $this->command->line('Set KDMP_DEMO_PASSWORD untuk memakai password tetap saat seeding berikutnya.');
        } else {
            $this->command->line('Password demo mengikuti env KDMP_DEMO_PASSWORD.');
        }
    }
}
