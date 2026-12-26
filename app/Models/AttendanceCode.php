<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceCode extends Model
{
    protected $fillable = [
        'user_id',
        'work_date',
        'home_site_code',
        'visit_site_code',
        'day_type',
        'auto_code',
        'final_code',
        'is_overridden',
        'override_reason',
        'needs_review',
        'review_reason',
        'overtime_hours',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'is_overridden' => 'boolean',
            'needs_review' => 'boolean',
            'overtime_hours' => 'decimal:2',
        ];
    }

    public static function forUserDate(int $userId, string $workDate): self
    {
        return static::query()
            ->where('user_id', $userId)
            ->whereDate('work_date', $workDate)
            ->first() ?? new static([
                'user_id' => $userId,
                'work_date' => $workDate,
            ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function traces(): HasMany
    {
        return $this->hasMany(AttendanceCodeTrace::class);
    }

    public function homeSite(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'home_site_code', 'code');
    }

    public function visitSite(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'visit_site_code', 'code');
    }
}
