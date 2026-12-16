<?php

namespace App\Services\OCR;

/**
 * Antarmuka driver OCR. Implementasi nyata (Tesseract lokal) dan tiruan (fake)
 * memakai kontrak yang sama sehingga aplikasi tetap berjalan tanpa dependensi OCR.
 */
interface OcrDriver
{
    public function name(): string;

    /**
     * @return array{raw: string, fields: array<string, string|null>, confidence: float|null}
     */
    public function extract(string $absolutePath): array;
}
