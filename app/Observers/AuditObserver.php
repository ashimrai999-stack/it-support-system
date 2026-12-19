<?php

namespace App\Observers;

use App\Models\Ticket;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class AuditObserver
{
    // Fields that are noise and are never logged.
    private const IGNORED = ['created_at', 'updated_at', 'remember_token', 'ticket_number'];

    // Fields whose value must never be stored.
    private const SECRET = ['password'];

    public function __construct(private AuditLogService $audit)
    {
    }

    public function created(Model $model): void
    {
        $this->audit->log(
            'created',
            $this->label($model) . ' created',
            $model,
            [],
            $this->clean($model->getAttributes()),
            $this->ticketId($model)
        );
    }

    public function updated(Model $model): void
    {
        $changes = Arr::except($model->getChanges(), self::IGNORED);

        // Nothing meaningful changed (for example only updated_at).
        if (empty($changes)) {
            return;
        }

        $old = [];
        foreach (array_keys($changes) as $field) {
            $old[$field] = $model->getRawOriginal($field);
        }

        $new = $this->clean($changes);
        $old = $this->clean($old);

        $description = $this->label($model) . ' updated (' . implode(', ', array_keys($new)) . ')';

        // A friendlier line for the most important change in the system.
        if ($model instanceof Ticket && isset($new['status'])) {
            $description = $this->label($model) . ' status changed: '
                . $this->nice($old['status'] ?? '') . ' → ' . $this->nice($new['status']);
        }

        $this->audit->log('updated', $description, $model, $old, $new, $this->ticketId($model));
    }

    public function deleted(Model $model): void
    {
        $this->audit->log(
            'deleted',
            $this->label($model) . ' deleted',
            $model,
            $this->clean($model->getAttributes()),
            [],
            $this->ticketId($model)
        );
    }

    // "Ticket IT-2026-00001", "User Hari", "Comment #5"
    private function label(Model $model): string
    {
        $type = class_basename($model);
        $ref = $model->getAttribute('ticket_number')
            ?? $model->getAttribute('name')
            ?? $model->getAttribute('original_name');

        return $ref ? "{$type} {$ref}" : "{$type} #{$model->getKey()}";
    }

    // Which ticket does this record belong to (for the ticket timeline)?
    private function ticketId(Model $model): ?int
    {
        if ($model instanceof Ticket) {
            return $model->getKey();
        }

        return $model->getAttribute('ticket_id');
    }

    // Remove noise, hide secrets, shorten long text.
    private function clean(array $values): array
    {
        $values = Arr::except($values, self::IGNORED);

        foreach ($values as $field => $value) {
            if (in_array($field, self::SECRET, true)) {
                $values[$field] = '[hidden]';
            } elseif (is_string($value)) {
                $values[$field] = Str::limit($value, 200);
            }
        }

        return $values;
    }

    private function nice(string $value): string
    {
        return ucwords(str_replace('_', ' ', $value));
    }
}