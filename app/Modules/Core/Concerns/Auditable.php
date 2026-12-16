<?php

namespace App\Modules\Core\Concerns;

use App\Modules\Core\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Catat otomatis created/updated/deleted ke audit_logs.
 * Nilai sensitif disamarkan oleh AuditLogger.
 *
 * Model dapat mengecualikan kolom dengan properti:
 *   protected array $auditExclude = ['kolom_a'];
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            app(AuditLogger::class)->log(
                static::auditEventName($model, 'created'),
                $model,
                [],
                $model->auditableAttributes($model->getAttributes()),
            );
        });

        static::updated(function (Model $model) {
            $changes = $model->auditableAttributes($model->getChanges());

            if ($changes === []) {
                return;
            }

            $old = array_intersect_key($model->getOriginal(), $changes);

            app(AuditLogger::class)->log(
                static::auditEventName($model, 'updated'),
                $model,
                $old,
                $changes,
            );
        });

        static::deleted(function (Model $model) {
            app(AuditLogger::class)->log(
                static::auditEventName($model, 'deleted'),
                $model,
                $model->auditableAttributes($model->getAttributes()),
                [],
            );
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function auditableAttributes(array $attributes): array
    {
        $exclude = array_merge(
            ['created_at', 'updated_at'],
            property_exists($this, 'auditExclude') ? $this->auditExclude : [],
        );

        return array_diff_key($attributes, array_flip($exclude));
    }

    protected static function auditEventName(Model $model, string $action): string
    {
        return strtolower(class_basename($model)).'.'.$action;
    }
}
