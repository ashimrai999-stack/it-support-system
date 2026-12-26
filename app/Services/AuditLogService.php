<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditLogService
{
    public function log(
        string $action,
        string $description,
        ?Model $subject = null,
        array $old = [],
        array $new = [],
        ?int $ticketId = null,
        ?int $userId = null,
    ): AuditLog {
        return AuditLog::create([
            // No logged-in user (seeder, tinker, failed login) means "System".
            'user_id' => $userId ?? auth()->id(),
            'ticket_id' => $ticketId,
            'action' => $action,
            'description' => Str::limit($description, 250, ''),
            'auditable_type' => $subject ? $subject::class : null,
            'auditable_id' => $subject?->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 250, ''),
        ]);
    }
}
