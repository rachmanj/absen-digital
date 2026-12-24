<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Rekap bulanan</h1>
            <p class="text-sm text-zinc-500">{{ $period }}. Tidak hadir dihitung dari hari kerja shift sampai hari ini.</p>
        </div>
        <div class="flex gap-2">
            <flux:button wire:click="exportExcel">Excel</flux:button>
            <flux:button wire:click="exportPdf">PDF</flux:button>
        </div>
    </div>

    @include('livewire.admin.partials.scope-notice', ['message' => $scopeMessage ?? null])

    <div class="grid gap-3 md:grid-cols-3">
        <flux:select wire:model.live="month" label="Bulan">
            @for ($m = 1; $m <= 12; $m++)
                <option value="{{ $m }}">{{ now()->setDate($year, $m, 1)->translatedFormat('F') }}</option>
            @endfor
        </flux:select>
        <flux:select wire:model.live="year" label="Tahun">
            @for ($y = now()->year - 2; $y <= now()->year; $y++)
                <option value="{{ $y }}">{{ $y }}</option>
            @endfor
        </flux:select>
        <flux:select wire:model.live="officeId" label="Kantor">
            <option value="">Semua kantor</option>
            @foreach ($offices as $office)
                <option value="{{ $office->id }}">{{ $office->name }}</option>
            @endforeach
        </flux:select>
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full text-sm">
            <thead class="bg-zinc-50 text-left dark:bg-zinc-900">
                <tr>
                    <th class="px-3 py-3 font-medium">Karyawan</th>
                    <th class="px-3 py-3 font-medium">Hadir</th>
                    <th class="px-3 py-3 font-medium">Terlambat</th>
                    <th class="px-3 py-3 font-medium">Menit terlambat</th>
                    <th class="px-3 py-3 font-medium">Menit pulang cepat</th>
                    <th class="px-3 py-3 font-medium">Tidak hadir</th>
                    <th class="px-3 py-3 font-medium">QR</th>
                    <th class="px-3 py-3 font-medium">Selfie</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="px-3 py-3">
                            <div class="font-medium">{{ $row['name'] }}</div>
                            <div class="text-xs text-zinc-500">{{ $row['employee_code'] }} · {{ $row['office'] }}</div>
                        </td>
                        <td class="px-3 py-3">{{ $row['present'] }}</td>
                        <td class="px-3 py-3">{{ $row['late'] }}</td>
                        <td class="px-3 py-3">{{ $row['late_minutes'] }}</td>
                        <td class="px-3 py-3">{{ $row['early_leave_minutes'] }}</td>
                        <td class="px-3 py-3">{{ $row['absent'] }}</td>
                        <td class="px-3 py-3">{{ $row['qr'] }}</td>
                        <td class="px-3 py-3">{{ $row['selfie'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-zinc-500">Tidak ada karyawan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
