<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeFingerprint extends Model
{
    protected $fillable = [
        'user_id',
        'finger_index',
        'template_iso2',
        'engine',
        'quality',
        'device_id',
        'enrolled_by',
        'enrolled_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'template_iso2' => 'encrypted',
            'enrolled_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(FingerprintDevice::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }
}
