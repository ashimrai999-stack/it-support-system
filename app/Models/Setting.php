<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    // The help desk details the admin can edit.
    public const DEFAULTS = [
        'help_phone' => null,
        'help_email' => null,
        'help_hours' => null,
        'help_location' => null,
        'help_announcement' => null,
    ];

    protected $fillable = ['name', 'value'];

    public static function helpDesk(): array
    {
        $stored = static::whereIn('name', array_keys(self::DEFAULTS))
            ->pluck('value', 'name')
            ->all();

        return array_merge(self::DEFAULTS, $stored);
    }

    public static function put(string $name, ?string $value): void
    {
        static::updateOrCreate(['name' => $name], ['value' => $value]);
    }
}
