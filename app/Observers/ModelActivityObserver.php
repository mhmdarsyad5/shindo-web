<?php

namespace App\Observers;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class ModelActivityObserver
{
    public function created(Model $model): void
    {
        $this->log('CREATE', $model, 'Membuat');
    }

    public function updated(Model $model): void
    {
        $changes = array_diff(array_keys($model->getChanges()), ['updated_at', 'last_seen_at', 'remember_token']);
        if (empty($changes)) {
            return;
        }

        $this->log('UPDATE', $model, 'Mengubah');
    }

    public function deleted(Model $model): void
    {
        $this->log('DELETE', $model, 'Menghapus');
    }

    protected function log(string $action, Model $model, string $verb): void
    {
        try {
            $type = class_basename($model);
            $label = $model->getAttribute('title')
                ?? $model->getAttribute('name')
                ?? $model->getAttribute('page')
                ?? $model->getAttribute('site_name')
                ?? ('#'.$model->getKey());

            ActivityLog::record($action, "{$verb} {$type}: {$label}", $model);
        } catch (\Throwable) {
            // Skip logging if activity_logs table is not yet migrated.
        }
    }
}
