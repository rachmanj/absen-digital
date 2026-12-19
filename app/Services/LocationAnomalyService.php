<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;

class LocationAnomalyService
{
    private const COORDS_EPSILON = 0.00001;

    /**
     * @return list<string>
     */
    public function flags(User $user, float $lat, float $lng, float $accuracy): array
    {
        $flags = [];

        if ($accuracy < 5) {
            $flags[] = 'accuracy_too_perfect';
        }

        if ($this->repeatsLastCoordinates($user, $lat, $lng)) {
            $flags[] = 'coords_repeat';
        }

        return $flags;
    }

    private function repeatsLastCoordinates(User $user, float $lat, float $lng): bool
    {
        $previous = Attendance::query()
            ->where('user_id', $user->id)
            ->where(function ($query) {
                $query->whereNotNull('check_in_lat')
                    ->orWhereNotNull('check_out_lat');
            })
            ->orderByDesc('check_in_at')
            ->first();

        if ($previous === null) {
            return false;
        }

        $pairs = [
            [$previous->check_in_lat, $previous->check_in_lng],
            [$previous->check_out_lat, $previous->check_out_lng],
        ];

        foreach ($pairs as [$previousLat, $previousLng]) {
            if ($previousLat === null || $previousLng === null) {
                continue;
            }

            if (abs((float) $previousLat - $lat) < self::COORDS_EPSILON
                && abs((float) $previousLng - $lng) < self::COORDS_EPSILON) {
                return true;
            }
        }

        return false;
    }
}
