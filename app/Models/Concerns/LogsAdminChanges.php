<?php

namespace App\Models\Concerns;

use App\Models\FinancialActivityLog;

/**
 * Writes a FinancialActivityLog row whenever one of the model's audited
 * (price / tax / revenue / contact) fields is created, changed or deleted.
 * Models list the fields in auditedFields().
 */
trait LogsAdminChanges
{
    abstract public function auditedFields(): array;

    protected static function bootLogsAdminChanges(): void
    {
        static::created(fn ($m) => $m->writeAdminLog('created', null, $m->rawAudited($m->auditedFields())));

        static::updated(function ($m) {
            $changed = array_values(array_intersect(array_keys($m->getChanges()), $m->auditedFields()));
            if ($changed === []) {
                return;
            }
            $previous = [];
            foreach ($changed as $field) {
                $previous[$field] = $m->getRawOriginal($field);
            }
            $m->writeAdminLog('updated', $previous, $m->rawAudited($changed));
        });

        static::deleted(fn ($m) => $m->writeAdminLog('deleted', $m->rawAudited($m->auditedFields()), null));
    }

    protected function rawAudited(array $fields): array
    {
        return array_intersect_key($this->getAttributes(), array_flip($fields));
    }

    protected function writeAdminLog(string $event, ?array $previous, ?array $new): void
    {
        $label = class_basename($this);
        $name = $this->getAttribute('name') ?? $this->getAttribute('title') ?? '#'.$this->getKey();
        FinancialActivityLog::record(strtolower($label).'_'.$event, "{$label} \"{$name}\" {$event}.", $this, $previous, $new);
    }
}
