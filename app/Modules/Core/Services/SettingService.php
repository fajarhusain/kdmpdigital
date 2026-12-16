<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Pengaturan aplikasi yang dapat diubah dari panel admin (tahap berikutnya).
 * Kunci ditulis sebagai "grup.kunci", mis. "organisasi.nama".
 * Setiap perubahan dicatat di audit log.
 */
class SettingService
{
    public const CACHE_KEY = 'kdmp.settings.all';

    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        [$group, $name] = $this->split($key);

        $all = $this->all();

        if (! array_key_exists("{$group}.{$name}", $all)) {
            return $default;
        }

        return $all["{$group}.{$name}"];
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            return Setting::query()
                ->get()
                ->mapWithKeys(fn (Setting $s) => ["{$s->group}.{$s->key}" => $s->typedValue()])
                ->all();
        });
    }

    public function set(string $key, mixed $value, ?string $type = null, ?string $description = null): Setting
    {
        [$group, $name] = $this->split($key);

        return DB::transaction(function () use ($group, $name, $value, $type, $description) {
            $setting = Setting::query()
                ->where('group', $group)
                ->where('key', $name)
                ->lockForUpdate()
                ->first();

            $old = $setting?->typedValue();
            $type ??= $setting->type ?? Setting::inferType($value);

            $setting ??= new Setting(['group' => $group, 'key' => $name]);
            $setting->type = $type;
            $setting->value = Setting::serialize($value, $type);

            if ($description !== null) {
                $setting->description = $description;
            }

            $setting->updated_by = auth()->id();
            $setting->save();

            $this->audit->log(
                'setting.updated',
                $setting,
                $old === null ? [] : ['value' => $old],
                ['value' => $setting->typedValue()],
                "Pengaturan {$group}.{$name} diperbarui",
            );

            $this->flush();

            return $setting;
        });
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function split(string $key): array
    {
        $parts = explode('.', $key, 2);

        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            throw new InvalidArgumentException("Kunci pengaturan harus berformat grup.kunci: {$key}");
        }

        return [$parts[0], $parts[1]];
    }
}
