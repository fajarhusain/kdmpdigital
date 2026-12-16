<?php

namespace App\Services\OCR;

/**
 * Driver OCR tiruan untuk pengembangan dan pengujian.
 * Tidak membaca berkas; mengembalikan teks contoh yang sudah ditandai fiktif.
 */
class FakeDriver implements OcrDriver
{
    public function __construct(private readonly array $fields = []) {}

    public function name(): string
    {
        return 'fake';
    }

    public function extract(string $absolutePath): array
    {
        if (! is_file($absolutePath)) {
            throw new \RuntimeException('Berkas dokumen tidak ditemukan untuk OCR.');
        }

        $fields = array_merge([
            'nik' => '9999000000000001',
            'kk_number' => '9999000000000002',
            'name' => 'NAMA FIKTIF PENGUJIAN',
            'address' => 'Alamat fiktif untuk pengujian',
        ], $this->fields);

        $raw = "NIK : {$fields['nik']}\nNama : {$fields['name']}\nNo. KK : {$fields['kk_number']}\nAlamat : {$fields['address']}\n";

        return ['raw' => $raw, 'fields' => $fields, 'confidence' => 92.5];
    }
}
