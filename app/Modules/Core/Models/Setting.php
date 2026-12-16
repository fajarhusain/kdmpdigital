<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class Setting extends Model
{
    public const TYPES = ['string', 'int', 'decimal', 'bool', 'json'];

    protected $fillable = ['group', 'key', 'value', 'type', 'description', 'is_public'];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function typedValue(): mixed
    {
        if ($this->value === null) {
            return null;
        }

        return match ($this->type) {
            'int' => (int) $this->value,
            'decimal' => (string) $this->value, // disimpan sebagai string agar tidak kehilangan presisi
            'bool' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($this->value, true, 512, JSON_THROW_ON_ERROR),
            default => (string) $this->value,
        };
    }

    public static function serialize(mixed $value, string $type): ?string
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException("Tipe pengaturan tidak dikenal: {$type}");
        }

        if ($value === null) {
            return null;
        }

        return match ($type) {
            'bool' => $value ? '1' : '0',
            'json' => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    }

    public static function inferType(mixed $value): string
    {
        return match (true) {
            is_bool($value) => 'bool',
            is_int($value) => 'int',
            is_float($value) => 'decimal',
            is_array($value) => 'json',
            default => 'string',
        };
    }
}
