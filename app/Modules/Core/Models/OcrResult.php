<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OcrResult extends Model
{
    protected $fillable = [
        'document_id', 'driver', 'raw_text', 'extracted', 'confidence', 'status', 'error', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'extracted' => 'array',
            'confidence' => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
