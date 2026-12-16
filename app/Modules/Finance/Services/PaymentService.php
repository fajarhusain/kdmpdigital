<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\ChartOfAccount;
use App\Modules\Finance\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private readonly JournalService $journals) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(array $data, User $user): Payment
    {
        $amount = bcadd((string) ($data['amount'] ?? '0'), '0', 2);
        $direction = $data['direction'] ?? 'masuk';

        if (! in_array($direction, ['masuk', 'keluar'], true)) {
            throw ValidationException::withMessages(['direction' => 'Arah pembayaran tidak dikenal.']);
        }

        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal harus lebih dari nol.']);
        }

        $cashAccount = CashAccount::query()->findOrFail($data['cash_account_id']);
        $counter = ChartOfAccount::query()->findOrFail($data['counter_account_id']);

        return DB::transaction(function () use ($data, $user, $amount, $direction, $cashAccount, $counter): Payment {
            $payment = Payment::create([
                'number' => 'TMP-'.uniqid(),
                'date' => $data['date'] ?? now()->toDateString(),
                'direction' => $direction,
                'cash_account_id' => $cashAccount->getKey(),
                'counter_account_id' => $counter->getKey(),
                'amount' => $amount,
                'description' => $data['description'] ?? 'Pembayaran',
                'reference' => $data['reference'] ?? null,
                'created_by' => $user->getKey(),
            ]);

            $payment->forceFill([
                'number' => 'BYR-'.now()->format('Ymd').'-'.str_pad((string) $payment->getKey(), 5, '0', STR_PAD_LEFT),
            ])->save();

            $lines = $direction === 'masuk'
                ? [
                    ['account' => $cashAccount->account->code, 'debit' => $amount],
                    ['account' => $counter->code, 'credit' => $amount],
                ]
                : [
                    ['account' => $counter->code, 'debit' => $amount],
                    ['account' => $cashAccount->account->code, 'credit' => $amount],
                ];

            $journal = $this->journals->post(
                $lines,
                (string) $payment->date->toDateString(),
                'Pembayaran '.$payment->number,
                'payment',
                $payment->getKey(),
                $user,
            );

            $payment->forceFill(['journal_entry_id' => $journal->getKey()])->save();

            return $payment->fresh();
        });
    }
}
