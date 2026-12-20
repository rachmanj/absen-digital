<div class="flex flex-col gap-6">
    <div>
        <h1 class="text-2xl font-semibold">Absensi</h1>
        <p class="text-sm text-zinc-500">Foto dan jarak hanya ada pada absen metode selfie.</p>
    </div>

    <div class="grid gap-3 md:grid-cols-5">
        <flux:input wire:model.live="from" type="date" label="Dari" />
        <flux:input wire:model.live="to" type="date" label="Sampai" />
        <flux:select wire:model.live="officeId" label="Kantor">
            <option value="">Semua kantor</option>
            @foreach ($offices as $office)
                <option value="{{ $office->id }}">{{ $office->name }}</option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="method" label="Metode">
            <option value="">Semua metode</option>
            @foreach ($methods as $item)
                <option value="{{ $item->value }}">{{ $item->label() }}</option>
            @endforeach
        </flux:select>
        <flux:input wire:model.live.debounce.300ms="search" label="Cari nama / kode" />
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full text-sm">
            <thead class="bg-zinc-50 text-left dark:bg-zinc-900">
                <tr>
                    <th class="px-4 py-3 font-medium">Karyawan</th>
                    <th class="px-4 py-3 font-medium">Tanggal</th>
                    <th class="px-4 py-3 font-medium">Masuk</th>
                    <th class="px-4 py-3 font-medium">Pulang</th>
                    <th class="px-4 py-3 font-medium">Metode</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium">Kode</th>
                    <th class="px-4 py-3 font-medium">Bukti selfie</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($attendances as $row)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700" wire:key="attendance-{{ $row->id }}">
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $row->user?->name }}</div>
                            <div class="text-xs text-zinc-500">{{ $row->office?->name }}</div>
                        </td>
                        <td class="px-4 py-3">
                            {{ $row->date->translatedFormat('d M Y') }}
                            @if ($row->session > 1)
                                <div class="text-xs text-zinc-500">Sesi {{ $row->session }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            {{ $row->checkInLocal()?->format('H:i') ?? '—' }}
                            @if ($row->check_in_distance !== null)
                                <div class="text-xs text-zinc-500">{{ $row->check_in_distance }} m</div>
                            @endif
                            @include('livewire.admin.partials.location-flags', ['flags' => $row->check_in_flags])
                        </td>
                        <td class="px-4 py-3">
                            {{ $row->checkOutLocal()?->format('H:i') ?? '—' }}
                            @if ($row->check_out_distance !== null)
                                <div class="text-xs text-zinc-500">{{ $row->check_out_distance }} m</div>
                            @endif
                            @include('livewire.admin.partials.location-flags', ['flags' => $row->check_out_flags])
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-col gap-1.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-xs text-zinc-500">Masuk</span>
                                    @if ($row->check_in_method)
                                        <span @class([
                                            'rounded-md px-2 py-0.5 text-xs font-medium',
                                            'bg-cyan-100 text-cyan-900 dark:bg-cyan-950 dark:text-cyan-200' => $row->check_in_method === \App\Enums\AttendanceMethod::Qr,
                                            'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200' => $row->check_in_method === \App\Enums\AttendanceMethod::Selfie,
                                        ])>{{ $row->check_in_method->label() }}</span>
                                    @else
                                        <span class="text-xs text-zinc-400">—</span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-xs text-zinc-500">Pulang</span>
                                    @if ($row->check_out_method)
                                        <span @class([
                                            'rounded-md px-2 py-0.5 text-xs font-medium',
                                            'bg-cyan-100 text-cyan-900 dark:bg-cyan-950 dark:text-cyan-200' => $row->check_out_method === \App\Enums\AttendanceMethod::Qr,
                                            'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200' => $row->check_out_method === \App\Enums\AttendanceMethod::Selfie,
                                        ])>{{ $row->check_out_method->label() }}</span>
                                    @else
                                        <span class="text-xs text-zinc-400">—</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            {{ $row->status?->label() ?? '—' }}
                            @if ($row->late_minutes > 0)
                                <div class="text-xs text-zinc-500">Terlambat {{ $row->late_minutes }} mnt</div>
                            @endif
                            @if ($row->early_leave_minutes > 0)
                                <div class="text-xs text-zinc-500">Pulang cepat {{ $row->early_leave_minutes }} mnt</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @php($code = $codes->get($row->user_id.'|'.$row->date->toDateString()))
                            <div class="font-medium">{{ $code?->final_code ?? '—' }}</div>
                            @if ($code?->is_overridden)
                                <div class="text-xs text-zinc-500">Diubah admin</div>
                            @endif
                            <div class="mt-2 flex flex-wrap gap-2">
                                @if ($code)
                                    <button type="button" class="text-xs underline" wire:click="openTrace({{ $code->id }})">Jejak</button>
                                @endif
                                <button type="button" class="text-xs underline" wire:click="openOverride({{ $row->user_id }}, '{{ $row->date->toDateString() }}')">Ubah kode</button>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-col gap-2">
                                @if ($row->check_in_photo)
                                    <div>
                                        <a class="text-sm underline" href="{{ route('admin.attendances.photo', [$row, 'check-in']) }}" target="_blank">Foto masuk</a>
                                        @include('livewire.admin.partials.face-confidence', ['confidence' => $row->check_in_face_confidence, 'enrolled' => filled($row->user?->face_descriptor)])
                                    </div>
                                @endif
                                @if ($row->check_out_photo)
                                    <div>
                                        <a class="text-sm underline" href="{{ route('admin.attendances.photo', [$row, 'check-out']) }}" target="_blank">Foto pulang</a>
                                        @include('livewire.admin.partials.face-confidence', ['confidence' => $row->check_out_face_confidence, 'enrolled' => filled($row->user?->face_descriptor)])
                                    </div>
                                @endif
                                @if (! $row->check_in_photo && ! $row->check_out_photo)
                                    —
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-zinc-500">Tidak ada absen pada filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <flux:select wire:model.live="perPage" class="w-24" aria-label="Baris per halaman">
                <option value="15">15</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </flux:select>
            <span class="text-sm text-zinc-500">baris per halaman</span>
        </div>

        <div class="flex items-center gap-4">
            <span class="text-sm text-zinc-500">
                @if ($attendances->total() > 0)
                    Menampilkan {{ $attendances->firstItem() }}–{{ $attendances->lastItem() }} dari {{ $attendances->total() }} absensi
                @else
                    Tidak ada absensi
                @endif
            </span>
            @if ($attendances->hasPages())
                <flux:pagination :paginator="$attendances" />
            @endif
        </div>
    </div>

    @if ($unattended->total() > 0)
        <div>
            <h2 class="text-lg font-semibold">Kode tanpa absen masuk ({{ $unattended->total() }})</h2>
            <p class="text-sm text-zinc-500">Cuti atau lembur hari libur yang tidak punya baris absen pada filter ini.</p>
        </div>
        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-50 text-left dark:bg-zinc-900">
                    <tr>
                        <th class="px-4 py-3 font-medium">Karyawan</th>
                        <th class="px-4 py-3 font-medium">Tanggal</th>
                        <th class="px-4 py-3 font-medium">Kode</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($unattended as $code)
                        <tr class="border-t border-zinc-200 dark:border-zinc-700" wire:key="unattended-{{ $code->id }}">
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $code->user?->name }}</div>
                                <div class="text-xs text-zinc-500">{{ $code->user?->employee_code }}</div>
                            </td>
                            <td class="px-4 py-3">{{ $code->work_date->translatedFormat('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $code->final_code ?? '—' }}</div>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <button type="button" class="text-xs underline" wire:click="openTrace({{ $code->id }})">Jejak</button>
                                    <button type="button" class="text-xs underline" wire:click="openOverride({{ $code->user_id }}, '{{ $code->work_date->toDateString() }}')">Ubah kode</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="flex items-center justify-between gap-4">
            <span class="text-sm text-zinc-500">
                Menampilkan {{ $unattended->firstItem() }}–{{ $unattended->lastItem() }} dari {{ $unattended->total() }}
            </span>
            @if ($unattended->hasPages())
                <flux:pagination :paginator="$unattended" />
            @endif
        </div>
    @endif

    <flux:modal wire:model="showOverride" class="md:w-lg">
        <form wire:submit="saveOverride" class="space-y-4">
            <h2 class="text-lg font-semibold">Ubah kode absensi</h2>
            <p class="text-sm text-zinc-500">Kode ini tidak ditimpa saat absen dihitung ulang.</p>
            <flux:select wire:model="overrideCode" label="Kode" required>
                <option value="">Pilih kode</option>
                @foreach ($codeOptions as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </flux:select>
            <flux:textarea wire:model="overrideReason" label="Alasan" required />
            <div class="flex justify-end gap-2">
                <flux:button type="button" wire:click="$set('showOverride', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showTrace" class="md:w-lg">
        <div class="space-y-4">
            <h2 class="text-lg font-semibold">Jejak kode {{ $traceCode?->final_code ?? '—' }}</h2>
            @forelse ($traceCode?->traces ?? [] as $trace)
                <div class="rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-700" wire:key="trace-{{ $trace->id }}">
                    <div class="font-medium">{{ $trace->rule_key }}</div>
                    <p class="mt-1 text-zinc-600 dark:text-zinc-300">{{ $trace->explanation }}</p>
                </div>
            @empty
                <p class="text-sm text-zinc-500">Belum ada jejak.</p>
            @endforelse
        </div>
    </flux:modal>
</div>
