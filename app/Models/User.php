<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'employee_code',
        'phone',
        'office_id',
        'shift_id',
        'is_active',
        'face_photo',
        'face_descriptor',
        'face_photo_pending',
        'face_descriptor_pending',
        'face_submitted_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'face_descriptor',
        'face_descriptor_pending',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'face_descriptor' => 'array',
            'face_descriptor_pending' => 'array',
            'face_submitted_at' => 'datetime',
        ];
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function attendanceCodes(): HasMany
    {
        return $this->hasMany(AttendanceCode::class);
    }

    public function heroEmployeeCache(): HasOne
    {
        return $this->hasOne(HeroEmployeeCache::class, 'nik', 'employee_code');
    }

    public function displayName(): string
    {
        $projectCode = $this->heroEmployeeCache?->project_code;

        if (! filled($projectCode)) {
            return $this->name;
        }

        return "{$this->name} ({$projectCode})";
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isEmployee(): bool
    {
        return $this->role === Role::Employee;
    }

    public function isKiosk(): bool
    {
        return $this->role === Role::Kiosk;
    }

    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->map(fn (string $name) => Str::of($name)->substr(0, 1))
            ->implode('');
    }
}
