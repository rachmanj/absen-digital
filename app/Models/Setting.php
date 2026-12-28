<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const ALLOW_REATTENDANCE = 'attendance.allow_reattendance';

    public const FINGERPRINT_ENABLED = 'attendance.fingerprint_enabled';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function enabled(string $key): bool
    {
        return static::query()->where('key', $key)->value('value') === '1';
    }

    public static function putBool(string $key, bool $enabled): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $enabled ? '1' : '0'],
        );
    }
}
