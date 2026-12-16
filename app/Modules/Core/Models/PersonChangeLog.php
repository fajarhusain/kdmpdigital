<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Riwayat koreksi data pribadi. Append-only, nilai sensitif sudah diredaksi
 * oleh PersonService sebelum disimpan.
 */
class PersonChangeLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['person_id', 'changed_by', 'action', 'reason', 'changes'];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Riwayat perubahan tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Riwayat perubahan tidak dapat dihapus.'));
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
