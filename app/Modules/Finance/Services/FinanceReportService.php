<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\ChartOfAccount;
use App\Modules\Finance\Models\JournalEntry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FinanceReportService
{
    /** @return Collection<int, object> */
    public function trialBalance(string $from, string $to): Collection
    {
        return DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('chart_of_accounts', 'chart_of_accounts.id', '=', 'journal_lines.account_id')
            ->whereBetween('journal_entries.date', [$from.' 00:00:00', $to.' 23:59:59'])
            ->selectRaw('chart_of_accounts.code, chart_of_accounts.name, chart_of_accounts.type,
                SUM(journal_lines.debit) as debit, SUM(journal_lines.credit) as credit')
            ->groupBy('chart_of_accounts.id', 'chart_of_accounts.code', 'chart_of_accounts.name', 'chart_of_accounts.type')
            ->orderBy('chart_of_accounts.code')
            ->get();
    }

    /**
     * @return array{revenue: Collection<int, object>, expenses: Collection<int, object>, total_revenue: string, total_expense: string, net: string}
     */
    public function incomeStatement(string $from, string $to): array
    {
        $rows = $this->trialBalance($from, $to);

        $revenue = $rows->where('type', 'pendapatan')->values();
        $expenses = $rows->where('type', 'beban')->values();

        $totalRevenue = $revenue->reduce(fn (string $carry, object $row) => bcadd($carry, bcsub((string) $row->credit, (string) $row->debit, 2), 2), '0.00');
        $totalExpense = $expenses->reduce(fn (string $carry, object $row) => bcadd($carry, bcsub((string) $row->debit, (string) $row->credit, 2), 2), '0.00');

        return [
            'revenue' => $revenue,
            'expenses' => $expenses,
            'total_revenue' => $totalRevenue,
            'total_expense' => $totalExpense,
            'net' => bcsub($totalRevenue, $totalExpense, 2),
        ];
    }

    /**
     * @return array{beginning: string, inflow: string, outflow: string, ending: string, accounts: Collection<int, object>}
     */
    public function cashFlow(string $from, string $to): array
    {
        $cashAccountIds = CashAccount::query()->pluck('account_id');

        $opening = (string) CashAccount::query()->sum('opening_balance');

        $before = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->whereIn('journal_lines.account_id', $cashAccountIds)
            ->where('journal_entries.date', '<', $from.' 00:00:00')
            ->selectRaw('COALESCE(SUM(debit),0) as debit, COALESCE(SUM(credit),0) as credit')
            ->first();

        $beginning = bcadd($opening, bcsub((string) ($before->debit ?? '0'), (string) ($before->credit ?? '0'), 2), 2);

        $period = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->whereIn('journal_lines.account_id', $cashAccountIds)
            ->whereBetween('journal_entries.date', [$from.' 00:00:00', $to.' 23:59:59'])
            ->selectRaw('COALESCE(SUM(debit),0) as debit, COALESCE(SUM(credit),0) as credit')
            ->first();

        $inflow = bcadd((string) ($period->debit ?? '0'), '0', 2);
        $outflow = bcadd((string) ($period->credit ?? '0'), '0', 2);
        $ending = bcadd($beginning, bcsub($inflow, $outflow, 2), 2);

        $accounts = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('chart_of_accounts', 'chart_of_accounts.id', '=', 'journal_lines.account_id')
            ->whereIn('journal_lines.account_id', $cashAccountIds)
            ->whereBetween('journal_entries.date', [$from.' 00:00:00', $to.' 23:59:59'])
            ->selectRaw('chart_of_accounts.code, chart_of_accounts.name, SUM(debit) as inflow, SUM(credit) as outflow')
            ->groupBy('chart_of_accounts.id', 'chart_of_accounts.code', 'chart_of_accounts.name')
            ->get();

        return compact('beginning', 'inflow', 'outflow', 'ending', 'accounts');
    }

    /** @return Collection<int, object> */
    public function ledger(int $accountId, string $from, string $to): Collection
    {
        return DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_lines.account_id', $accountId)
            ->whereBetween('journal_entries.date', [$from.' 00:00:00', $to.' 23:59:59'])
            ->selectRaw('journal_entries.number, journal_entries.date, journal_entries.description,
                journal_lines.debit, journal_lines.credit')
            ->orderBy('journal_entries.date')
            ->orderBy('journal_entries.id')
            ->get();
    }

    /** @return Collection<int, JournalEntry> */
    public function generalJournal(string $from, string $to): Collection
    {
        return JournalEntry::query()
            ->with(['lines.account'])
            ->whereBetween('date', [$from.' 00:00:00', $to.' 23:59:59'])
            ->orderBy('date')
            ->orderBy('id')
            ->get();
    }

    /** @return Collection<int, ChartOfAccount> */
    public function accounts(): Collection
    {
        return ChartOfAccount::query()->orderBy('code')->get();
    }
}
