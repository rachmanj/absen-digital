<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\Office;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class AdminScope
{
    public function __construct(private ?User $admin) {}

    public static function for(?User $admin): self
    {
        return new self($admin);
    }

    public function isHeadOffice(): bool
    {
        return $this->admin?->office?->site_code === 'HO';
    }

    public function officeId(): ?int
    {
        return $this->admin?->office_id;
    }

    public function isBound(): bool
    {
        return $this->admin?->office_id !== null;
    }

    public function isGlobal(): bool
    {
        return $this->isHeadOffice();
    }

    public function canAccessOffice(int $officeId): bool
    {
        return $this->isGlobal() || $this->officeId() === $officeId;
    }

    public function canAccessEmployee(User $user): bool
    {
        if ($this->isGlobal()) {
            return true;
        }

        return $this->isBound() && $user->office_id === $this->officeId();
    }

    public function canManageGlobalSettings(): bool
    {
        return $this->isGlobal();
    }

    public function employeeQuery(bool $includeKiosk = false): Builder
    {
        $roles = $includeKiosk ? [Role::Employee, Role::Kiosk] : [Role::Employee];

        $query = User::query()->whereIn('role', $roles);

        if ($this->isGlobal()) {
            return $query;
        }

        if ($this->isBound()) {
            return $query->where('office_id', $this->officeId());
        }

        return $query->whereRaw('1 = 0');
    }

    public function officeQuery(): Builder
    {
        if ($this->isGlobal()) {
            return Office::query();
        }

        if ($this->isBound()) {
            return Office::query()->where('id', $this->officeId());
        }

        return Office::query()->whereRaw('1 = 0');
    }

    public function scopeMessage(): ?string
    {
        return $this->isBound() ? null : 'Akun admin belum dihubungkan ke kantor.';
    }
}
