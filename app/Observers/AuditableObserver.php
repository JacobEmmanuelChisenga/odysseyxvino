<?php

namespace App\Observers;

use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;

class AuditableObserver
{
    public function created(Model $model): void
    {
        if ($this->shouldSkip()) {
            return;
        }

        Audit::log(
            'created',
            $model,
            class_basename($model).' created',
            null,
            $this->safeAttributes($model),
        );
    }

    public function updated(Model $model): void
    {
        if ($this->shouldSkip()) {
            return;
        }

        $changes = $model->getChanges();
        unset($changes['updated_at']);

        if ($changes === []) {
            return;
        }

        $old = [];
        foreach (array_keys($changes) as $key) {
            $old[$key] = $model->getOriginal($key);
        }

        Audit::log(
            'updated',
            $model,
            class_basename($model).' updated',
            $this->sanitize($old),
            $this->sanitize($changes),
        );
    }

    public function deleted(Model $model): void
    {
        if ($this->shouldSkip()) {
            return;
        }

        Audit::log(
            'deleted',
            $model,
            class_basename($model).' deleted',
            $this->safeAttributes($model),
            null,
        );
    }

    private function shouldSkip(): bool
    {
        return app()->runningUnitTests() || ! auth()->check();
    }

    private function safeAttributes(Model $model): array
    {
        return $this->sanitize($model->attributesToArray());
    }

    private function sanitize(array $data): array
    {
        foreach (['password', 'pin', 'remember_token'] as $secret) {
            unset($data[$secret]);
        }

        return $data;
    }
}
