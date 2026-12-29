<?php

namespace App\Models\Concerns;

use App\Models\Change;

/** Writes every create, update and delete to the change log, with the old values. */
trait KeepsHistory
{
    public static function bootKeepsHistory(): void
    {
        static::created(fn ($model) => $model->logChange('created', null, $model->historyValues($model->getAttributes())));
        static::updated(function ($model) {
            $after = $model->historyValues($model->getChanges());

            if ($after) {
                $model->logChange('updated', array_intersect_key($model->getRawOriginal(), $after), $after);
            }
        });
        static::deleted(fn ($model) => $model->logChange('deleted', $model->historyValues($model->getRawOriginal()), null));
    }

    private function historyValues(array $values): array
    {
        return array_diff_key($values, array_flip(['id', 'created_at', 'updated_at', 'search_text']));
    }

    private function logChange(string $action, ?array $before, ?array $after): void
    {
        Change::create([
            'user_id' => auth()->id(),
            'subject_type' => $this->getMorphClass(),
            'subject_id' => $this->getKey(),
            'action' => $action,
            'reason' => Change::$reason,
            'before' => $before,
            'after' => $after,
        ]);
    }
}
