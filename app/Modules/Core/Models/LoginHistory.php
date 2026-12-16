<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat percobaan login (berhasil maupun gagal).
 * Tidak menyimpan password atau token apa pun.
 */
class LoginHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'identifier',
        'ip_address',
        'user_agent',
        'successful',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'successful' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
