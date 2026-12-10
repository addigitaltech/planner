<?php
namespace App\Observers;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/** Writes an audit trail for key records (who, what, when, from where). */
class ActivityObserver
{
    public function created(Model $m): void { $this->log('created', $m); }
    public function updated(Model $m): void { $this->log('updated', $m, collect($m->getChanges())->except(['updated_at', 'password', 'remember_token'])->all()); }
    public function deleted(Model $m): void { $this->log('deleted', $m); }

    private function log(string $action, Model $m, array $props = []): void
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) return; // skip seeders/migrations
        if ($action === 'updated' && ! $props) return;
        ActivityLog::create(['user_id' => auth()->id(), 'action' => class_basename($m) . '.' . $action, 'subject_type' => $m::class,
            'subject_id' => $m->getKey(), 'properties' => $props ?: null, 'ip' => request()->ip()]);
    }
}
