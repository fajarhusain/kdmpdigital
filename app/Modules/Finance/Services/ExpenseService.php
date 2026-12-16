<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\ChartOfAccount;
use App\Modules\Finance\Models\Expense;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpenseService
{
    public function __construct(private readonly JournalService $journals) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(array $data, User $user): Expense
    {
        $amount = bcadd((string) ($data['amount'] ?? '0'), '0', 2);

        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal pengeluaran harus lebih dari nol.']);
        }

        if (trim((string) ($data['description'] ?? '')) === '') {
            throw ValidationException::withMessages(['description' => 'Keterangan wajib diisi.']);
        }

        $expenseAccount = ChartOfAccount::query()->findOrFail($data['expense_account_id']);
        $cashAccount = CashAccount::query()->findOrFail($data['cash_account_id']);

        if ($expenseAccount->type !== 'beban') {
            throw ValidationException::withMessages(['expense_account_id' => 'Akun beban harus bertipe beban.']);
        }

        return DB::transaction(function () use ($data, $user, $amount, $expenseAccount, $cashAccount): Expense {
            $expense = Expense::create([
                'number' => 'TMP-'.uniqid(),
                'date' => $data['date'] ?? now()->toDateString(),
                'expense_account_id' => $expenseAccount->getKey(),
                'cash_account_id' => $cashAccount->getKey(),
                'amount' => $amount,
                'description' => $data['description'],
                'reference' => $data['reference'] ?? null,
                'created_by' => $user->getKey(),
            ]);

            $expense->forceFill([
                'number' => 'BBN-'.now()->format('Ymd').'-'.str_pad((string) $expense->getKey(), 5, '0', STR_PAD_LEFT),
            ])->save();

            $journal = $this->journals->post([
                ['account' => $expenseAccount->code, 'debit' => $amount, 'description' => $data['description']],
                ['account' => $cashAccount->account->code, 'credit' => $amount, 'description' => $data['description']],
            ], (string) $expense->date->toDateString(), 'Pengeluaran '.$expense->number, 'expense', $expense->getKey(), $user);

            $expense->forceFill(['journal_entry_id' => $journal->getKey()])->save();

            return $expense->fresh();
        });
    }
}
