<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pencatat audit trail. Semua nilai sensitif disamarkan SEBELUM disimpan,
 * sehingga audit log tidak pernah berisi password, token, NIK, atau KK.
 */
class AuditLogger
{
    public const REDACTED = '[DISAMARKAN]';

    /** @var list<string> */
    private array $redactedKeys;

    /**
     * @param  list<string>  $redactedKeys
     * @param  list<string>  $redactedSuffixes
     */
    public function __construct(array $redactedKeys, private readonly array $redactedSuffixes = [])
    {
        $this->redactedKeys = array_map('strtolower', $redactedKeys);
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function log(
        string $event,
        ?Model $auditable = null,
        array $oldValues = [],
        array $newValues = [],
        ?string $description = null,
        ?int $userId = null,
    ): AuditLog {
        $request = app()->bound('request') ? request() : null;

        return AuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'event' => $event,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $oldValues === [] ? null : $this->redact($oldValues),
            'new_values' => $newValues === [] ? null : $this->redact($newValues),
            'description' => $description,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
            'url' => $request && ! app()->runningInConsole() ? mb_substr($this->safeUrl($request), 0, 500) : null,
        ]);
    }

    /**
     * Simpan hanya path tanpa query string agar NIK/token yang mungkin
     * berada di URL tidak pernah masuk audit log.
     */
    private function safeUrl(Request $request): string
    {
        return $request->url();
    }

    /**
     * Samarkan nilai sensitif secara rekursif.
     *
     * @param  array<mixed>  $values
     * @return array<mixed>
     */
    public function redact(array $values): array
    {
        $result = [];

        foreach ($values as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $result[$key] = self::REDACTED;
            } elseif (is_array($value)) {
                $result[$key] = $this->redact($value);
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    public function isSensitiveKey(string $key): bool
    {
        $key = strtolower($key);

        if (in_array($key, $this->redactedKeys, true)) {
            return true;
        }

        foreach ($this->redactedSuffixes as $suffix) {
            if (str_ends_with($key, strtolower($suffix))) {
                return true;
            }
        }

        return false;
    }
}
