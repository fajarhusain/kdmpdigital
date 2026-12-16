<?php

namespace App\Services\OCR;

class OcrTextParser
{
    /**
     * Ambil NIK, nomor KK, nama, dan alamat dari teks OCR.
     * Hasil OCR tetap harus dikoreksi/diverifikasi manusia.
     *
     * @return array<string, string|null>
     */
    public static function parse(string $text): array
    {
        $normalized = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        preg_match_all('/\b\d{16}\b/', $normalized, $numbers);

        $nik = null;
        $kk = null;

        if (isset($numbers[0][0])) {
            $nik = $numbers[0][0];
        }

        if (isset($numbers[0][1])) {
            $kk = $numbers[0][1];
        }

        $name = null;
        if (preg_match('/Nama\s*[:;]?\s*([A-Za-z .,\'\-]{3,100})/i', $normalized, $match)) {
            $name = trim($match[1]);
        }

        $address = null;
        if (preg_match('/Alamat\s*[:;]?\s*(.{3,200})/i', $normalized, $match)) {
            $address = trim($match[1]);
        }

        return [
            'nik' => $nik,
            'kk_number' => $kk,
            'name' => $name,
            'address' => $address,
        ];
    }
}
