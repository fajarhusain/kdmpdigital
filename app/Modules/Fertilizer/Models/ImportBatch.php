<?php

namespace App\Modules\Fertilizer\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatch extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['filename', 'source', 'rows_total', 'rows_imported', 'rows_failed', 'errors', 'imported_by'];

    protected function casts(): array
    {
        return ['errors' => 'array', 'created_at' => 'datetime'];
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }
}
