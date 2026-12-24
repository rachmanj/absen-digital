<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Shift</h1>
            <p class="text-sm text-zinc-500">Jam masuk, toleransi terlambat, dan hari kerja. Jam pulang yang lebih kecil dari jam masuk dihitung sebagai shift malam.</p>
        </div>
        @unless ($readOnly)
            <flux:button variant="primary" wire:click="create">Tambah shift</flux:button>
        @endunless
    </div>

    @include('livewire.admin.partials.scope-notice', ['message' => $scopeMessage ?? null])

    @if ($readOnly)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">Hanya lihat — pengelolaan shift dilakukan admin HOS/Head Office.</div>
    @endif

    @if ($errorMessage)
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ $errorMessage }}</div>
    @endif

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full text-sm">
            <thead class="bg-zinc-50 text-left dark:bg-zinc-900">
                <tr>
                    <th class="px-4 py-3 font-medium">Nama</th>
                    <th class="px-4 py-3 font-medium">Jam</th>
                    <th class="px-4 py-3 font-medium">Toleransi</th>
                    <th class="px-4 py-3 font-medium">Hari kerja</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($shifts as $shift)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700" wire:key="shift-{{ $shift->id }}">
                        <td class="px-4 py-3 font-medium">{{ $shift->name }}</td>
                        <td class="px-4 py-3">{{ $shift->startsAtLabel() }}–{{ $shift->endsAtLabel() }}</td>
                        <td class="px-4 py-3">{{ $shift->late_tolerance_minutes }} menit</td>
                        <td class="px-4 py-3">
                            {{ collect($shift->work_days)->map(fn ($day) => $dayLabels[(int) $day] ?? $day)->implode(', ') }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                @unless ($readOnly)
                                    <flux:button size="sm" wire:click="edit({{ $shift->id }})">Ubah</flux:button>
                                    <flux:button size="sm" variant="danger" wire:click="delete({{ $shift->id }})" wire:confirm="Hapus shift ini?">Hapus</flux:button>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-zinc-500">Belum ada shift.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $shifts->links() }}

    <flux:modal wire:model="showForm" class="md:w-lg">
        <form wire:submit="save" class="space-y-4">
            <h2 class="text-lg font-semibold">{{ $editingId ? 'Ubah shift' : 'Shift baru' }}</h2>
            <flux:input wire:model="name" label="Nama" required />
            <div class="grid grid-cols-2 gap-3">
                <flux:input wire:model="start_time" label="Jam masuk" type="time" required />
                <flux:input wire:model="end_time" label="Jam pulang" type="time" required />
            </div>
            <flux:input wire:model="late_tolerance_minutes" label="Toleransi terlambat (menit)" type="number" min="0" max="180" required />
            <fieldset class="space-y-2">
                <legend class="text-sm font-medium">Hari kerja</legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach ($dayLabels as $day => $label)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" value="{{ $day }}" wire:model="workDays" class="rounded border-zinc-300" />
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('workDays') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </fieldset>
            <div class="flex justify-end gap-2">
                <flux:button type="button" wire:click="$set('showForm', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
