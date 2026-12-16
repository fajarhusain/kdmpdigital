<?php

namespace App\Services\OCR;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Driver OCR lokal berbasis Tesseract (tanpa mengirim dokumen ke pihak ketiga).
 * Dokumen tidak pernah keluar dari server aplikasi.
 */
class TesseractDriver implements OcrDriver
{
    public function __construct(
        private readonly string $binary = 'tesseract',
        private readonly string $language = 'ind',
        private readonly int $timeout = 60,
    ) {}

    public function name(): string
    {
        return 'tesseract';
    }

    public function extract(string $absolutePath): array
    {
        if (! File::exists($absolutePath)) {
            throw new RuntimeException('Berkas dokumen tidak ditemukan untuk OCR.');
        }

        $process = new Process([$this->binary, $absolutePath, 'stdout', '-l', $this->language]);
        $process->setTimeout($this->timeout);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('OCR gagal: '.mb_substr(trim($process->getErrorOutput()), 0, 500));
        }

        $raw = $process->getOutput();

        return [
            'raw' => mb_substr($raw, 0, 20000),
            'fields' => OcrTextParser::parse($raw),
            'confidence' => null,
        ];
    }
}
