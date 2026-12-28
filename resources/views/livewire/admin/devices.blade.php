<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Perangkat Sidik Jari</h1>
            <p class="text-sm text-zinc-500">Reader sidik jari USB di PC kiosk. Token hanya tampil sekali saat diterbitkan.</p>
        </div>
        @unless ($readOnly)
            <flux:button variant="primary" wire:click="create">Tambah perangkat</flux:button>
        @endunless
    </div>

    @include('livewire.admin.partials.scope-notice', ['message' => $scopeMessage ?? null])

    @if ($readOnly)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">Hanya lihat — pengelolaan perangkat dilakukan admin HOS/Head Office.</div>
    @endif

    @if ($errorMessage)
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ $errorMessage }}</div>
    @endif

    @if ($issuedToken)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
            <p class="font-medium">Token baru (salinkan sekarang — token tidak bisa dilihat lagi):</p>
            <code class="mt-1 block break-all rounded bg-white px-2 py-1 font-mono text-xs dark:bg-zinc-900">{{ $issuedToken }}</code>
            <div class="mt-2">
                <flux:button size="sm" wire:click="dismissToken">Tutup</flux:button>
            </div>
        </div>
    @endif

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full text-sm">
            <thead class="bg-zinc-50 text-left dark:bg-zinc-900">
                <tr>
                    <th class="px-4 py-3 font-medium">Nama</th>
                    <th class="px-4 py-3 font-medium">Kantor</th>
                    <th class="px-4 py-3 font-medium">Serial</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium">Terakhir aktif</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($devices as $device)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700" wire:key="device-{{ $device->id }}">
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $device->name }}</div>
                            @if ($device->notes)
                                <div class="text-xs text-zinc-500">{{ $device->notes }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $device->office?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $device->serial_no ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $device->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="px-4 py-3">{{ $device->last_seen_at?->translatedFormat('d M Y H:i') ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap justify-end gap-2">
                                @unless ($readOnly)
                                    <flux:button size="sm" wire:click="edit({{ $device->id }})">Ubah</flux:button>
                                    <flux:button size="sm" wire:click="toggleActive({{ $device->id }})">{{ $device->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</flux:button>
                                    <flux:button size="sm" wire:click="issueToken({{ $device->id }})" wire:confirm="Terbitkan token baru? Token lama akan langsung tidak berlaku.">Token baru</flux:button>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-zinc-500">Belum ada perangkat sidik jari.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $devices->links() }}

    <flux:modal wire:model="showForm" class="md:w-xl">
        <form wire:submit="save" class="space-y-4">
            <h2 class="text-lg font-semibold">{{ $editingId ? 'Ubah perangkat' : 'Perangkat baru' }}</h2>

            <flux:input wire:model="name" label="Nama" required />
            <flux:select wire:model="office_id" label="Kantor" required>
                <option value="">Pilih kantor</option>
                @foreach ($offices as $office)
                    <option value="{{ $office->id }}">{{ $office->name }}</option>
                @endforeach
            </flux:select>
            <flux:input wire:model="serial_no" label="Nomor seri" />
            <flux:textarea wire:model="notes" label="Catatan" />
            <flux:checkbox wire:model="is_active" label="Perangkat aktif" />

            <div class="flex justify-end gap-2">
                <flux:button type="button" wire:click="$set('showForm', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
