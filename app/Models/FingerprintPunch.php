<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FingerprintPunch extends Model
{
    protected $fillable = [
        'device_id',
        'pin',
        'user_id',
        'punched_at',
        'direction',
        'score',
        'finger',
        'raw_payload',
        'received_at',
        'processed_at',
        'attendance_id',
        'error',
    ];

    protected function casts(): array
    {
        return [
            'punched_at' => 'datetime',
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(FingerprintDevice::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }
}
