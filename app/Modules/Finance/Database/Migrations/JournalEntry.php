<?php

namespace App\Modules\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class JournalEntry extends Model
{
    protected $fillable = ['number', 'date', 'description', 'source_type', 'source_id', 'status', 'reversal_of_id', 'total_debit', 'total_credit', 'posted_by', 'posted_at'];

    protected function casts(): array
    {
        return ['date' => 'date', 'posted_at' => 'datetime', 'total_debit' => 'decimal:2', 'total_credit' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Jurnal posted tidak boleh diubah; buat jurnal balik.'));
        static::deleting(fn () => throw new LogicException('Jurnal tidak boleh dihapus.'));
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }
}
