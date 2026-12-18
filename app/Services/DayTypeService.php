<?php

namespace App\Services;

use App\Models\HolidayCalendar;
use Carbon\Carbon;

class DayTypeService
{
    public function classify(Carbon $date, string $siteCode): string
    {
        if ($this->isHoliday($date)) {
            return 'holiday';
        }

        if ($date->isSunday()) {
            return 'sunday';
        }

        if ($date->isSaturday()) {
            return 'saturday';
        }

        if ($this->isDay7($date, $siteCode)) {
            return 'day7';
        }

        if ($this->isDay6($date, $siteCode)) {
            return 'day6';
        }

        return 'workday';
    }

    public function isHoliday(Carbon $date): bool
    {
        return HolidayCalendar::whereDate('date', $date->toDateString())->exists();
    }

    private function isDay6(Carbon $date, string $siteCode): bool
    {
        return false;
    }

    private function isDay7(Carbon $date, string $siteCode): bool
    {
        return false;
    }

    public function isWeekendOrHoliday(string $dayType): bool
    {
        return in_array($dayType, ['saturday', 'sunday', 'holiday', 'day7'], true);
    }
}
