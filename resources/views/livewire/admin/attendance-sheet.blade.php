<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Rekap Absensi</h1>
            <p class="text-sm text-zinc-500">{{ $period }}. Satu sel adalah kode kehadiran karyawan pada tanggal itu.</p>
            @if ($rangeLimited)
                <p class="text-sm text-amber-700 dark:text-amber-300">Rentang ditampilkan paling lama 62 hari.</p>
            @endif
        </div>
        <div class="flex gap-2">
            <flux:button wire:click="exportExcel">Excel</flux:button>
            <flux:button wire:click="recompute" wire:loading.attr="disabled">Refresh</flux:button>
        </div>
    </div>

    @if ($statusMessage)
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ $statusMessage }}</div>
    @endif

    @include('livewire.admin.partials.scope-notice', ['message' => $scopeMessage ?? null])

    <div class="grid gap-3 md:grid-cols-4">
        <flux:input wire:model.live="from" type="date" label="Dari" />
        <flux:input wire:model.live="to" type="date" label="Sampai" />
        <flux:select wire:model.live="officeId" label="Kantor">
            <option value="">Semua kantor</option>
            @foreach ($offices as $office)
                <option value="{{ $office->id }}">{{ $office->name }}</option>
            @endforeach
        </flux:select>
        <flux:input wire:model.live.debounce.300ms="search" label="Cari nama / NIK" />
    </div>

    <div class="flex items-center gap-1.5 text-xs text-amber-700 dark:text-amber-300">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5 shrink-0" aria-hidden="true">
            <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" />
        </svg>
        <span>⚠ = absen di kantor lain tanpa LOT approved, mohon diperiksa</span>
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full border-separate border-spacing-0 text-xs">
            <thead class="text-left">
                <tr>
                    <th class="sticky left-0 z-20 min-w-56 border-b border-zinc-200 bg-zinc-50 px-3 py-2 font-medium dark:border-zinc-700 dark:bg-zinc-900">Karyawan</th>
                    @foreach ($days as $date => $meta)
                        <th @class([
                            'border-b border-l border-zinc-200 px-1 py-2 text-center font-medium dark:border-zinc-700',
                            'bg-amber-50 dark:bg-amber-950/40' => $meta['type'] === 'saturday',
                            'bg-red-50 dark:bg-red-950/40' => $meta['type'] === 'sunday',
                            'bg-zinc-100 dark:bg-zinc-800' => $meta['type'] === 'holiday',
                            'bg-zinc-50 dark:bg-zinc-900' => ! in_array($meta['type'], ['saturday', 'sunday', 'holiday'], true),
                        ])>
                            <div>{{ $meta['label'] }}</div>
                            <div class="font-normal text-zinc-500">{{ $meta['weekday'] }}</div>
                        </th>
                    @endforeach
                    @foreach ($summaryCodes as $summaryCode)
                        <th class="border-b border-l border-zinc-200 bg-zinc-50 px-1 py-2 text-center font-medium dark:border-zinc-700 dark:bg-zinc-900">{{ $summaryCode }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($employees as $index => $employee)
                    <tr wire:key="sheet-row-{{ $employee->id }}">
                        <th class="sticky left-0 z-10 border-t border-zinc-200 bg-white px-3 py-2 text-left font-normal dark:border-zinc-700 dark:bg-zinc-800">
                            <div class="font-medium">{{ $employees->firstItem() + $index }}. {{ $employee->name }}</div>
                            <div class="text-zinc-500">{{ $employee->employee_code }}</div>
                            @if ($positions->get($employee->employee_code))
                                <div class="truncate text-zinc-400">{{ $positions->get($employee->employee_code) }}</div>
                            @endif
                        </th>
                        @foreach ($days as $date => $meta)
                            @php($cell = $codes->get($employee->id)?->get($date))
                            @php($dayType = $cell?->day_type ?: $meta['type'])
                            @php($value = $cell?->final_code)
                            @php($needsReview = $cell?->needs_review && ! $cell?->is_overridden)
                            <td @class([
                                'border-t border-l border-zinc-200 p-1 text-center dark:border-zinc-700',
                                'bg-amber-50 dark:bg-amber-950/30' => $dayType === 'saturday',
                                'bg-red-50 dark:bg-red-950/30' => $dayType === 'sunday',
                                'bg-zinc-100 dark:bg-zinc-800' => $dayType === 'holiday',
                            ])>
                                <button
                                    type="button"
                                    wire:click="openCell({{ $employee->id }}, '{{ $date }}')"
                                    @if ($needsReview)
                                        title="{{ $cell->review_reason }}"
                                        aria-label="Kode {{ $value }}: {{ $cell->review_reason }}"
                                    @else
                                        aria-label="Kode {{ filled($value) ? $value : '-' }}"
                                    @endif
                                    @class([
                                        'relative inline-flex min-h-7 min-w-10 items-center justify-center rounded border px-1 font-medium',
                                        'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300' => $value === '1906',
                                        'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200' => $cell?->is_overridden && $value !== '1906',
                                        'border-amber-400 bg-amber-50 text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100' => $needsReview,
                                        'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-300' => filled($value) && $value !== '1906' && ! $cell?->is_overridden && ! $needsReview,
                                        'border-transparent text-zinc-400' => blank($value),
                                    ])
                                >{{ filled($value) ? $value : (in_array($dayType, ['saturday', 'sunday', 'holiday'], true) ? '' : '-') }}
                                    @if ($needsReview)
                                        <span class="pointer-events-none absolute -right-1 -top-1 text-amber-500 dark:text-amber-400" aria-hidden="true">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-3 w-3">
                                                <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" />
                                            </svg>
                                        </span>
                                    @endif
                                </button>
                            </td>
                        @endforeach
                        @foreach ($summaryCodes as $summaryCode)
                            @php($count = $codes->get($employee->id)?->where('final_code', $summaryCode)->count() ?? 0)
                            <td class="border-t border-l border-zinc-200 px-1 text-center dark:border-zinc-700">{{ $count > 0 ? $count : '' }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($days) + count($summaryCodes) + 1 }}" class="px-4 py-8 text-center text-sm text-zinc-500">Tidak ada karyawan pada filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $employees->links() }}

    <flux:modal wire:model="showCell" class="md:w-lg">
        <form wire:submit="saveOverride" class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold">{{ $selectedUser?->name }}</h2>
                <p class="text-sm text-zinc-500">
                    {{ $selectedDate !== '' ? \Carbon\Carbon::parse($selectedDate)->translatedFormat('l, d M Y') : '' }}
                    · {{ $selectedCode?->final_code ?? 'belum ada kode' }}
                    @if ($selectedCode?->is_overridden)
                        · diubah admin
                    @endif
                </p>
            </div>

            @if ($selectedCode?->needs_review)
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
                    Perlu diperiksa: {{ $selectedCode->review_reason }}
                </div>
            @endif

            @forelse ($selectedCode?->traces ?? [] as $trace)
                <div class="rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-700" wire:key="sheet-trace-{{ $trace->id }}">
                    <div class="font-medium">{{ $trace->rule_key }}</div>
                    <p class="mt-1 text-zinc-600 dark:text-zinc-300">{{ $trace->explanation }}</p>
                </div>
            @empty
                <p class="text-sm text-zinc-500">Belum ada jejak untuk tanggal ini.</p>
            @endforelse

            <flux:input wire:model="overrideCode" label="Kode" maxlength="20" required />
            <flux:textarea wire:model="overrideReason" label="Alasan perubahan" required />
            <div class="flex justify-end gap-2">
                <flux:button type="button" wire:click="$set('showCell', false)">Tutup</flux:button>
                <flux:button type="submit" variant="primary">Simpan kode</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
