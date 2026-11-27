<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\BookCopy;
use App\Models\InventoryEvent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class Activity
{
    public static function log(string $action, $model, ?array $before = null, ?string $reason = null, ?array $after = null): void
    {
        AuditLog::create(['actor_id' => Auth::id(), 'action' => $action, 'entity_type' => class_basename($model), 'entity_id' => $model->id,
            'before' => $before, 'after' => collect($after ?? $model->getAttributes())->except(['password', 'remember_token'])->all(), 'reason' => $reason]);
    }

    public static function notify(int $user, string $title, string $message, ?string $key = null): void
    {
        if (! Policy::get()['notifications_enabled']) {
            return;
        }
        AppNotification::firstOrCreate(['event_key' => $key ?? (string) Str::uuid()], ['user_id' => $user, 'title' => $title, 'message' => $message]);
    }

    public static function copy(BookCopy $copy, array $data, string $reason): void
    {
        $before = $copy->getAttributes();
        $copy->update($data);
        InventoryEvent::create(['book_copy_id' => $copy->id, 'actor_id' => Auth::id(), 'before' => $before, 'after' => $copy->getAttributes(), 'reason' => $reason]);
        self::log('inventory.changed', $copy, $before, $reason);
    }
}
