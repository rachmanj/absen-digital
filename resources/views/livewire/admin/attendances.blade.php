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
                        </td>
                        <td class="px-4 py-3">
                            {{ $row->checkOutLocal()?->format('H:i') ?? '—' }}
                            @if ($row->check_out_distance !== null)
                                <div class="text-xs text-zinc-500">{{ $row->check_out_distance }} m</div>
                            @endif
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
                        <td colspan="7" class="px-4 py-8 text-center text-zinc-500">Tidak ada absen pada filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $attendances->links() }}
</div>
