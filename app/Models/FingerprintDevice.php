<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class FingerprintDevice extends Model
{
    protected $fillable = [
        'name',
        'office_id',
        'serial_no',
        'token_hash',
        'last_seen_at',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function hashToken(string $plain): string
    {
        return hash('sha256', $plain);
    }

    /**
     * @return array{plain: string, hash: string}
     */
    public static function issueToken(): array
    {
        $plain = Str::random(48);

        return [
            'plain' => $plain,
            'hash' => static::hashToken($plain),
        ];
    }
}
