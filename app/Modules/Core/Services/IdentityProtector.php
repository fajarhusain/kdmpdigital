<?php

namespace App\Modules\Core\Services;

use Illuminate\Contracts\Encryption\Encrypter;
use InvalidArgumentException;
use RuntimeException;

/**
 * Perlindungan nomor identitas (NIK dan nomor KK).
 *
 * - encrypt()/decrypt(): simpan nilai asli terenkripsi (dapat dibaca kembali
 *   hanya oleh aplikasi, untuk petugas yang berwenang).
 * - blindIndex(): HMAC-SHA256 deterministik untuk deteksi duplikasi dan
 *   pencarian persis tanpa menyimpan plaintext. Jenis identitas ikut di-hash
 *   sehingga NIK dan KK dengan digit sama menghasilkan indeks berbeda.
 * - mask(): tampilan tersamar untuk antarmuka, mis. 3374********0001.
 *
 * Layanan ini sengaja tidak mencatat nilai identitas ke log mana pun.
 */
class IdentityProtector
{
    public const TYPE_NIK = 'nik';

    public const TYPE_KK = 'kk';

    private const LENGTH = 16;

    public function __construct(
        private readonly Encrypter $encrypter,
        private readonly ?string $hmacKey,
        private readonly int $minKeyBytes = 32,
    ) {
    }

    /**
     * Hapus spasi, titik, dan tanda hubung lalu pastikan tepat 16 digit.
     */
    public function normalize(string $type, string $value): string
    {
        $this->assertType($type);

        $digits = preg_replace('/[\s.\-]/', '', $value) ?? '';

        if (! preg_match('/^\d{'.self::LENGTH.'}$/', $digits)) {
            throw new InvalidArgumentException(
                strtoupper($type).' harus terdiri dari '.self::LENGTH.' digit angka.'
            );
        }

        return $digits;
    }

    public function isValid(string $type, string $value): bool
    {
        try {
            $this->normalize($type, $value);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public function encrypt(string $type, string $value): string
    {
        return $this->encrypter->encryptString($this->normalize($type, $value));
    }

    public function decrypt(string $ciphertext): string
    {
        return $this->encrypter->decryptString($ciphertext);
    }

    /**
     * Indeks buta (blind index) 64 karakter heksadesimal.
     */
    public function blindIndex(string $type, string $value): string
    {
        $normalized = $this->normalize($type, $value);

        return hash_hmac('sha256', $type.'|'.$normalized, $this->key());
    }

    /**
     * Samarkan nilai: 4 digit awal (kode wilayah) dan 4 digit akhir terlihat.
     */
    public function mask(string $value, int $visibleStart = 4, int $visibleEnd = 4): string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';
        $length = strlen($digits);

        if ($length === 0) {
            return '';
        }

        if ($length <= $visibleStart + $visibleEnd) {
            return str_repeat('*', $length);
        }

        return substr($digits, 0, $visibleStart)
            .str_repeat('*', $length - $visibleStart - $visibleEnd)
            .substr($digits, -$visibleEnd);
    }

    private function key(): string
    {
        $raw = (string) $this->hmacKey;

        if ($raw === '') {
            throw new RuntimeException(
                'KDMP_IDENTITY_HMAC_KEY belum diatur. Jalankan: php artisan kdmp:identity-key'
            );
        }

        $key = str_starts_with($raw, 'base64:')
            ? base64_decode(substr($raw, 7), true)
            : $raw;

        if ($key === false || strlen($key) < $this->minKeyBytes) {
            throw new RuntimeException(
                "KDMP_IDENTITY_HMAC_KEY tidak valid (minimal {$this->minKeyBytes} byte)."
            );
        }

        return $key;
    }

    private function assertType(string $type): void
    {
        if (! in_array($type, [self::TYPE_NIK, self::TYPE_KK], true)) {
            throw new InvalidArgumentException("Jenis identitas tidak dikenal: {$type}");
        }
    }
}
