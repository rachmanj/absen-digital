<?php

namespace App\Models;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use Carbon\Carbon;
use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'office_id',
        'shift_id',
        'date',
        'session',
        'check_in_at',
        'check_in_method',
        'check_in_device_id',
        'check_in_finger',
        'check_in_lat',
        'check_in_lng',
        'check_in_accuracy',
        'check_in_flags',
        'check_in_distance',
        'check_in_photo',
        'check_in_face_confidence',
        'check_out_at',
        'check_out_method',
        'check_out_device_id',
        'check_out_finger',
        'check_out_lat',
        'check_out_lng',
        'check_out_accuracy',
        'check_out_flags',
        'check_out_distance',
        'check_out_photo',
        'check_out_face_confidence',
        'check_in_photo_purged_at',
        'check_out_photo_purged_at',
        'status',
        'late_minutes',
        'early_leave_minutes',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'session' => 'integer',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'check_in_method' => AttendanceMethod::class,
            'check_out_method' => AttendanceMethod::class,
            'status' => AttendanceStatus::class,
            'check_in_lat' => 'decimal:7',
            'check_in_lng' => 'decimal:7',
            'check_out_lat' => 'decimal:7',
            'check_out_lng' => 'decimal:7',
            'late_minutes' => 'integer',
            'early_leave_minutes' => 'integer',
            'check_in_face_confidence' => 'integer',
            'check_out_face_confidence' => 'integer',
            'check_in_photo_purged_at' => 'datetime',
            'check_out_photo_purged_at' => 'datetime',
            'check_in_finger' => 'integer',
            'check_out_finger' => 'integer',
            'check_in_flags' => 'array',
            'check_out_flags' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function officeTimezone(): string
    {
        return $this->office?->timezoneName() ?? config('app.timezone');
    }

    public function checkInLocal(): ?Carbon
    {
        return $this->check_in_at?->copy()->setTimezone($this->officeTimezone());
    }

    public function checkOutLocal(): ?Carbon
    {
        return $this->check_out_at?->copy()->setTimezone($this->officeTimezone());
    }
}
