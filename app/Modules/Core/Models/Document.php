<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Dokumen pribadi (KTP/KK) di disk privat. Hanya dapat diakses melalui
 * temporary signed URL setelah otorisasi.
 */
class Document extends Model
{
    use Auditable;

    protected $fillable = [
        'documentable_type',
        'documentable_id',
        'type',
        'disk',
        'path',
        'original_name',
        'mime',
        'size',
        'sha256',
        'status',
        'uploaded_by',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function ocrResults(): HasMany
    {
        return $this->hasMany(OcrResult::class);
    }

    public function temporaryUrl(int $minutes = 5): string
    {
        return URL::temporarySignedRoute(
            'documents.show',
            now()->addMinutes($minutes),
            ['document' => $this->getKey()],
        );
    }

    public function download(): StreamedResponse
    {
        return Storage::disk($this->disk)->download($this->path, $this->original_name);
    }
}
