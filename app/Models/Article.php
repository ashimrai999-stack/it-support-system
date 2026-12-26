<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Article extends Model
{
    public const VISIBILITIES = [
        'public' => 'Public (also shown on the login page)',
        'internal' => 'Internal (logged-in users only)',
    ];

    protected $fillable = [
        'title',
        'category',
        'body',
        'visibility',
        'is_published',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    // Articles that guests (not logged in) may read.
    public function scopePublicOnly(Builder $query): Builder
    {
        return $query->where('visibility', 'public');
    }

    // The audit log names a record by its "name", so an article is named by its title.
    public function getNameAttribute(): string
    {
        return (string) $this->title;
    }
}
