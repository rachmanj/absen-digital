<?php

namespace App\Jobs;

use App\Enums\Role;
use App\Models\HeroEmployeeCache;
use App\Models\User;
use App\Services\HeroActivityNormalizer;
use App\Services\HeroApiClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncHeroEmployees implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 600;

    public function __construct(
        public ?int $year = null,
        public ?int $month = null,
        public ?int $userId = null,
    ) {}

    public function handle(HeroApiClient $client, HeroActivityNormalizer $normalizer): void
    {
        $year = $this->year ?? now()->year;
        $month = $this->month ?? now()->month;

        $users = User::query()
            ->where('role', Role::Employee)
            ->where('is_active', true)
            ->whereNotNull('employee_code')
            ->where('employee_code', '!=', '')
            ->when($this->userId, fn ($query) => $query->whereKey($this->userId))
            ->get();

        foreach ($users as $user) {
            $this->syncUser($user, $client, $normalizer, $year, $month);
        }
    }

    private function syncUser(User $user, HeroApiClient $client, HeroActivityNormalizer $normalizer, int $year, int $month): void
    {
        $nik = (string) $user->employee_code;

        try {
            $employee = $client->getEmployeeByNik($nik);
            $activity = $client->getActivity($nik, $year, $month);
        } catch (\Throwable $exception) {
            Log::error('HERO sync failed for employee', [
                'nik' => $nik,
                'message' => $exception->getMessage(),
            ]);

            return;
        }

        if (is_array($employee) && array_is_list($employee)) {
            $employee = $employee[0] ?? null;
        }

        $cache = HeroEmployeeCache::query()->firstOrNew(['nik' => $nik]);
        $raw = $cache->raw ?? [];

        if (is_array($employee) && $employee !== []) {
            $normalized = $this->normalizeEmployee($employee);
            $cache->fill([
                'hero_employee_uuid' => $normalized['hero_employee_uuid'],
                'fullname' => $normalized['fullname'] !== '' ? $normalized['fullname'] : ($cache->fullname ?: $user->name),
                'position' => $normalized['position'],
                'department' => $normalized['department'],
                'project_code' => $normalized['project_code'],
                'is_active' => $normalized['is_active'],
                'leave_balance' => null,
            ]);
            $raw['employee'] = $employee;
        }

        if ($activity !== []) {
            $raw['activity'] = $normalizer->normalize($activity);
        }

        if (! $cache->exists && ($cache->fullname === null || $cache->fullname === '')) {
            if ($activity === [] && ! is_array($employee)) {
                return;
            }

            $cache->fullname = $user->name;
        }

        $cache->raw = $raw;
        $cache->synced_at = now();
        $cache->save();
    }

    /**
     * @param  array<string, mixed>  $employee
     * @return array{nik: string, hero_employee_uuid: ?string, fullname: string, position: ?string, department: ?string, project_code: ?string, is_active: bool}
     */
    private function normalizeEmployee(array $employee): array
    {
        $nik = $employee['nik'] ?? $employee['NIK'] ?? null;

        $fullname = is_array($employee['employee'] ?? null)
            ? ($employee['employee']['fullname'] ?? null)
            : null;
        $fullname = $fullname ?? $employee['fullname'] ?? $employee['name'] ?? '';

        $position = is_array($employee['position'] ?? null)
            ? ($employee['position']['position_name'] ?? null)
            : null;
        if ($position === null && isset($employee['position']) && is_string($employee['position'])) {
            $position = $employee['position'];
        }
        $position = $position ?? $employee['jabatan'] ?? null;

        $department = null;
        if (is_array($employee['position'] ?? null) && is_array($employee['position']['department'] ?? null)) {
            $department = $employee['position']['department']['department_name'] ?? null;
        }
        if ($department === null && isset($employee['department']) && is_string($employee['department'])) {
            $department = $employee['department'];
        }
        $department = $department ?? $employee['departemen'] ?? null;

        $projectCode = is_array($employee['project'] ?? null)
            ? ($employee['project']['project_code'] ?? null)
            : null;
        $projectCode = $projectCode ?? $employee['project_code'] ?? null;
        if ($projectCode === null && isset($employee['project']) && is_string($employee['project'])) {
            $projectCode = $employee['project'];
        }

        $heroEmployeeUuid = isset($employee['id'])
            ? (string) $employee['id']
            : ($employee['uuid'] ?? null);

        return [
            'nik' => $nik !== null ? (string) $nik : '',
            'hero_employee_uuid' => $heroEmployeeUuid,
            'fullname' => (string) $fullname,
            'position' => $position !== null ? (string) $position : null,
            'department' => $department !== null ? (string) $department : null,
            'project_code' => $projectCode !== null ? (string) $projectCode : null,
            'is_active' => (bool) ($employee['is_active'] ?? $employee['active'] ?? true),
        ];
    }
}
