<?php

namespace App\Modules\Core\Jobs;

use App\Modules\Core\Models\Document;
use App\Modules\Core\Models\OcrResult;
use App\Services\OCR\OcrManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * OCR dijalankan di queue agar unggahan dokumen tidak memblokir pengguna.
 * Hasil OCR HANYA saran baca; tidak pernah mengubah status verifikasi.
 */
class ProcessDocumentOcr implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(
        public int $documentId,
        public ?string $driver = null,
    ) {}

    public function handle(OcrManager $manager): void
    {
        $document = Document::query()->find($this->documentId);

        if ($document === null) {
            return;
        }

        $driver = $manager->driver($this->driver);

        $result = OcrResult::create([
            'document_id' => $document->id,
            'driver' => $driver->name(),
            'status' => 'diproses',
        ]);

        try {
            $absolutePath = Storage::disk($document->disk)->path($document->path);
            $extracted = $driver->extract($absolutePath);

            $result->forceFill([
                'raw_text' => $extracted['raw'],
                'extracted' => $extracted['fields'],
                'confidence' => $extracted['confidence'],
                'status' => 'selesai',
                'processed_at' => now(),
            ])->save();
        } catch (Throwable $exception) {
            $result->forceFill([
                'status' => 'gagal',
                'error' => mb_substr($exception->getMessage(), 0, 1000),
                'processed_at' => now(),
            ])->save();
        }
    }
}
