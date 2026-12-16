<?php

namespace App\Modules\Core\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Role dan permission berbasis aksi (bukan sekadar nama menu).
 * Aman dijalankan berulang: permission/role yang sudah ada tidak diduplikasi.
 */
class AccessSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    public const ROLES = [
        'super_admin' => ['*'],
        'ketua_koperasi' => [
            'panel.access', 'dashboard.view_all', 'user.view', 'people.view', 'retail.report.view',
            'lpg.report.view', 'fertilizer.report.view', 'finance.report.view', 'audit.view',
            'announcement.manage',
        ],
        'admin_koperasi' => [
            'panel.access', 'user.view', 'user.manage', 'business_unit.manage', 'settings.manage',
            'people.view', 'people.create', 'people.update', 'people.verify', 'people.document.view',
            'people.nik.view', 'retail.report.view', 'retail.sale.view', 'retail.sale.cancel',
            'lpg.registration.view', 'lpg.registration.create', 'lpg.registration.verify',
            'lpg.quota.manage', 'lpg.report.view',
            'fertilizer.report.view', 'announcement.manage', 'complaint.reply',
        ],
        'bendahara' => [
            'panel.access', 'finance.account.manage', 'finance.journal.view', 'finance.journal.create',
            'finance.expense.create', 'finance.report.view', 'finance.payment.create', 'retail.report.view',
            'lpg.report.view', 'fertilizer.report.view',
        ],
        'manajer_gerai' => [
            'panel.access', 'retail.product.manage', 'retail.purchase.manage', 'retail.stock.manage',
            'retail.pos.use', 'retail.sale.view', 'retail.return.create', 'retail.report.view',
            'retail.discount.approve', 'retail.sale.cancel',
        ],
        'kasir_minimarket' => ['panel.access', 'retail.pos.use', 'retail.sale.view'],
        'petugas_gudang' => [
            'panel.access', 'retail.product.manage', 'retail.purchase.manage', 'retail.stock.manage',
            'retail.report.view', 'fertilizer.stock.manage',
        ],
        'petugas_lpg' => [
            'panel.access', 'lpg.registration.view', 'lpg.registration.create', 'lpg.distribution.create',
            'lpg.distribution.cancel', 'lpg.stock.manage', 'lpg.quota.view', 'lpg.report.view',
        ],
        'petugas_pupuk' => [
            'panel.access', 'fertilizer.farmer.view', 'fertilizer.farmer.manage', 'fertilizer.allocation.view',
            'fertilizer.redemption.create', 'fertilizer.stock.manage', 'fertilizer.report.view',
        ],
        'petugas_verifikasi' => [
            'panel.access', 'people.view', 'people.verify', 'people.document.view', 'people.nik.view',
            'lpg.registration.view', 'lpg.registration.verify', 'fertilizer.farmer.view',
            'fertilizer.allocation.view',
        ],
        'auditor' => [
            'panel.access', 'audit.view', 'dashboard.view_all', 'people.view', 'retail.report.view',
            'lpg.report.view', 'fertilizer.report.view', 'finance.report.view', 'finance.journal.view',
        ],
        'anggota_koperasi' => ['portal.access'],
        'petani' => ['portal.access'],
        'masyarakat' => ['portal.access'],
    ];

    /**
     * Daftar seluruh permission yang dikenal sistem.
     *
     * @return list<string>
     */
    public static function permissions(): array
    {
        $all = [];

        foreach (self::ROLES as $permissions) {
            foreach ($permissions as $permission) {
                if ($permission !== '*') {
                    $all[$permission] = true;
                }
            }
        }

        ksort($all);

        return array_keys($all);
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::permissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (self::ROLES as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');

            if ($permissions === ['*']) {
                $role->syncPermissions(Permission::query()->where('guard_name', 'web')->get());
            } else {
                $role->syncPermissions($permissions);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
