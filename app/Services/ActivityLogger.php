<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ActivityLogger
{
    /**
     * Record an operational or governance audit event safely.
     *
     * @param  array<string, mixed>  $metadata
     */
    public static function record(
        ?User $actor,
        string $action,
        string $description,
        ?Model $subject = null,
        array $metadata = []
    ): ?ActivityLog {
        if (! Schema::hasTable('activity_logs')) {
            return null;
        }

        $ip = request()?->ip();

        return ActivityLog::query()->create([
            'user_id' => $actor?->id,
            'action' => substr(trim($action), 0, 80),
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => substr(trim($description), 0, 500),
            'metadata' => empty($metadata) ? null : $metadata,
            'ip_address' => $ip ? substr($ip, 0, 45) : null,
        ]);
    }
}
