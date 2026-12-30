<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SlaPolicy extends Model
{
    protected $fillable = ['priority', 'response_minutes', 'resolution_minutes', 'business_hours_only'];

    protected function casts(): array
    {
        return [
            'response_minutes' => 'integer',
            'resolution_minutes' => 'integer',
            'business_hours_only' => 'boolean',
        ];
    }

    // The audit log names a record by its "name".
    public function getNameAttribute(): string
    {
        return 'SLA ' . ucfirst((string) $this->priority);
    }
}