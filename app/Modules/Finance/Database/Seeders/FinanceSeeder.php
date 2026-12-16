<?php

namespace App\Modules\Finance\Database\Seeders;

use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\ChartOfAccount;
use Illuminate\Database\Seeder;

/**
 * Bagan akun awal (dapat disesuaikan Bendahara/akuntan koperasi).
 * Saldo awal kas sengaja 0 — bukan angka fiktif.
 */
class FinanceSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['1-1001', 'Kas', 'aset', 'debit'],
            ['1-1101', 'Persediaan Minimarket', 'aset', 'debit'],
            ['1-1102', 'Persediaan LPG', 'aset', 'debit'],
            ['1-1103', 'Persediaan Pupuk', 'aset', 'debit'],
            ['1-1201', 'Piutang Usaha', 'aset', 'debit'],
            ['2-1001', 'Utang Usaha', 'liabilitas', 'kredit'],
            ['3-1001', 'Ekuitas Koperasi', 'ekuitas', 'kredit'],
            ['4-1001', 'Penjualan Minimarket', 'pendapatan', 'kredit'],
            ['4-1002', 'Penjualan LPG', 'pendapatan', 'kredit'],
            ['4-1003', 'Penjualan Pupuk', 'pendapatan', 'kredit'],
            ['4-2001', 'Diskon Penjualan', 'pendapatan', 'debit'],
            ['5-1001', 'Harga Pokok Penjualan Minimarket', 'beban', 'debit'],
            ['5-1002', 'Harga Pokok Penjualan LPG', 'beban', 'debit'],
            ['5-1003', 'Harga Pokok Penjualan Pupuk', 'beban', 'debit'],
            ['6-1001', 'Beban Operasional', 'beban', 'debit'],
            ['7-1001', 'Pendapatan Lain-lain', 'pendapatan', 'kredit'],
        ];

        foreach ($accounts as [$code, $name, $type, $normal]) {
            ChartOfAccount::query()->firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'type' => $type, 'normal_balance' => $normal, 'is_active' => true],
            );
        }

        $kas = ChartOfAccount::query()->where('code', '1-1001')->firstOrFail();

        CashAccount::query()->firstOrCreate(
            ['code' => 'KAS'],
            ['name' => 'Kas Koperasi', 'type' => 'kas', 'account_id' => $kas->getKey(), 'opening_balance' => 0, 'is_active' => true],
        );
    }
}
