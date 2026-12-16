<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Unit usaha koperasi (Minimarket, Agen LPG, Pengecer Pupuk, Keuangan).
 * Dipakai untuk membatasi akses petugas per unit (tabel user_units).
 */
class BusinessUnit extends Model
{
    use Auditable;
    use SoftDeletes;

    public const RETAIL = 'RETAIL';

    public const LPG = 'LPG';

    public const FERTILIZER = 'FERTILIZER';

    public const FINANCE = 'FINANCE';

    protected $fillable = ['code', 'name', 'description', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_units')
            ->withPivot('is_primary')
            ->withTimestamps();
    }
}
