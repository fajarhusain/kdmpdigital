<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Modules\Core\Models\Document;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Penyimpanan dokumen pribadi. File TIDAK PERNAH masuk disk publik.
 * Validasi berdasarkan MIME asli (finfo), bukan ekstensi nama file.
 */
class DocumentService
{
    private const ALLOWED_MIME = [
        'ktp' => ['image/jpeg', 'image/png', 'application/pdf'],
        'kk' => ['image/jpeg', 'image/png', 'application/pdf'],
        'lainnya' => ['image/jpeg', 'image/png', 'application/pdf'],
    ];

    public function store(Model $owner, UploadedFile $file, string $type, ?User $uploader = null): Document
    {
        if (! array_key_exists($type, self::ALLOWED_MIME)) {
            throw ValidationException::withMessages(['type' => 'Jenis dokumen tidak dikenal.']);
        }

        $mime = $file->getMimeType();

        if (! in_array($mime, self::ALLOWED_MIME[$type], true)) {
            throw ValidationException::withMessages([
                'file' => 'Format file tidak diizinkan. Gunakan JPG, PNG, atau PDF.',
            ]);
        }

        $maxBytes = (int) config('kdmp.documents.max_kb', 4096) * 1024;

        if ($file->getSize() > $maxBytes) {
            throw ValidationException::withMessages([
                'file' => 'Ukuran file melebihi batas '.config('kdmp.documents.max_kb').' KB.',
            ]);
        }

        $disk = (string) config('kdmp.documents.disk', 'local');
        $directory = (string) config('kdmp.documents.directory', 'identity-documents');
        $hash = hash_file('sha256', $file->getRealPath());

        if ($hash === false) {
            throw new RuntimeException('Gagal membaca berkas yang diunggah.');
        }

        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
        };

        $path = $file->storeAs(
            $directory.'/'.now()->format('Y/m'),
            Str::uuid()->toString().'.'.$extension,
            ['disk' => $disk],
        );

        if ($path === false) {
            throw new RuntimeException('Gagal menyimpan dokumen.');
        }

        return Document::create([
            'documentable_type' => $owner->getMorphClass(),
            'documentable_id' => $owner->getKey(),
            'type' => $type,
            'disk' => $disk,
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime' => $mime,
            'size' => $file->getSize(),
            'sha256' => $hash,
            'status' => 'menunggu',
            'uploaded_by' => $uploader?->getKey(),
        ]);
    }

    public function verify(Document $document, User $verifier): Document
    {
        $document->forceFill([
            'status' => 'terverifikasi',
            'verified_by' => $verifier->getKey(),
            'verified_at' => now(),
        ])->save();

        return $document;
    }

    public function deleteFile(Document $document): void
    {
        Storage::disk($document->disk)->delete($document->path);
    }
}
