<?php

namespace Tests\Feature\Finance;

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Finance\Database\Seeders\FinanceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_trial_balance_exports_to_pdf_and_excel(): void
    {
        $this->seed(AccessSeeder::class);
        $this->seed(FinanceSeeder::class);

        $bendahara = User::factory()->create();
        $bendahara->assignRole('bendahara');

        $this->actingAs($bendahara)
            ->get(route('finance.export.pdf', ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString(), 'report' => 'trial']))
            ->assertSuccessful()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($bendahara)
            ->get(route('finance.export.excel', ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString(), 'report' => 'trial']))
            ->assertSuccessful();
    }

    public function test_export_is_forbidden_without_permission(): void
    {
        $this->seed(AccessSeeder::class);
        $this->seed(FinanceSeeder::class);

        $masyarakat = User::factory()->create();
        $masyarakat->assignRole('masyarakat');

        $this->actingAs($masyarakat)
            ->get(route('finance.export.pdf'))
            ->assertForbidden();
    }
}
