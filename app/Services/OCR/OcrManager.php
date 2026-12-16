<?php

namespace App\Services\OCR;

use RuntimeException;

class OcrManager
{
    public function driver(?string $name = null): OcrDriver
    {
        $name ??= (string) config('kdmp.ocr.driver', 'tesseract');

        return match ($name) {
            'fake' => new FakeDriver((array) config('kdmp.ocr.fake_fields', [])),
            'tesseract' => new TesseractDriver(
                (string) config('kdmp.ocr.tesseract_binary', 'tesseract'),
                (string) config('kdmp.ocr.tesseract_language', 'ind'),
                (int) config('kdmp.ocr.timeout', 60),
            ),
            default => throw new RuntimeException("Driver OCR tidak dikenal: {$name}"),
        };
    }
}
