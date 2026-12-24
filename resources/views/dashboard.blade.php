<x-layouts.app>
    @php
        $user = auth()->user();
    @endphp

    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold">Halo, {{ $user->name }}</h1>
            <p class="text-sm text-zinc-500">{{ now()->translatedFormat('l, d F Y') }}</p>
        </div>

        @if ($user->isAdmin())
            @php
                $scope = \App\Support\AdminScope::for($user);
                if ($scope->isGlobal()) {
                    $today = \App\Models\Attendance::query()->whereDate('date', today());
                } elseif ($scope->isBound()) {
                    $today = \App\Models\Attendance::query()
                        ->whereDate('date', today())
                        ->whereHas('user', fn ($q) => $q->where('office_id', $scope->officeId()));
                } else {
                    $today = \App\Models\Attendance::query()->whereRaw('1 = 0');
                }
                $present = (clone $today)->whereNotNull('check_in_at')->distinct()->count('user_id');
                $late = (clone $today)->where('status', \App\Enums\AttendanceStatus::Late)->distinct()->count('user_id');
                $open = (clone $today)->whereNotNull('check_in_at')->whereNull('check_out_at')->distinct()->count('user_id');
            @endphp
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <p class="text-sm text-zinc-500">Hadir hari ini</p>
                    <p class="mt-2 text-3xl font-semibold">{{ $present }}</p>
                </div>
                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <p class="text-sm text-zinc-500">Terlambat</p>
                    <p class="mt-2 text-3xl font-semibold">{{ $late }}</p>
                </div>
                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <p class="text-sm text-zinc-500">Belum pulang</p>
                    <p class="mt-2 text-3xl font-semibold">{{ $open }}</p>
                </div>
            </div>
        @else
            @php
                $attendance = app(\App\Services\AttendanceService::class)->currentAttendance($user);
            @endphp
            <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <p class="text-sm text-zinc-500">{{ $user->office?->name ?? 'Kantor belum diatur' }} · {{ $user->shift?->name ?? 'Shift belum diatur' }}</p>
                @if (! $attendance?->check_in_at)
                    <p class="mt-2 text-lg">Anda belum absen masuk.</p>
                @else
                    <p class="mt-2 text-lg">Masuk {{ $attendance->checkInLocal()?->format('H:i') }} · {{ $attendance->status?->label() }}</p>
                    <p>{{ $attendance->checkOutLocal() ? 'Pulang '.$attendance->checkOutLocal()->format('H:i') : 'Belum absen pulang.' }}</p>
                @endif
            </div>
            <flux:button variant="primary" :href="route('attendance.check-in')" wire:navigate>Buka halaman absen</flux:button>
        @endif
    </div>
</x-layouts.app>
