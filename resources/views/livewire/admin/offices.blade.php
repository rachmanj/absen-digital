<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Kantor</h1>
            <p class="text-sm text-zinc-500">Titik lokasi, radius absen selfie, dan QR kiosk.</p>
        </div>
        @unless ($readOnly)
            <flux:button variant="primary" wire:click="create">Tambah kantor</flux:button>
        @endunless
    </div>

    @include('livewire.admin.partials.scope-notice', ['message' => $scopeMessage ?? null])

    @if ($readOnly)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">Hanya lihat — pengelolaan kantor dilakukan admin HOS/Head Office.</div>
    @endif

    @if ($errorMessage)
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ $errorMessage }}</div>
    @endif

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full text-sm">
            <thead class="bg-zinc-50 text-left dark:bg-zinc-900">
                <tr>
                    <th class="px-4 py-3 font-medium">Nama</th>
                    <th class="px-4 py-3 font-medium">Site</th>
                    <th class="px-4 py-3 font-medium">Radius</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($offices as $office)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700" wire:key="office-{{ $office->id }}">
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $office->name }}</div>
                            <div class="text-xs text-zinc-500">{{ $office->address }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $office->site_code ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $office->radius_meters }} m</td>
                        <td class="px-4 py-3">{{ $office->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap justify-end gap-2">
                                @if ($office->is_active)
                                    <flux:button size="sm" :href="route('admin.kiosk', $office)" wire:navigate>Kiosk</flux:button>
                                @endif
                                @unless ($readOnly)
                                    <flux:button size="sm" wire:click="edit({{ $office->id }})">Ubah</flux:button>
                                    <flux:button size="sm" wire:click="rotateSecret({{ $office->id }})" wire:confirm="Ganti kode rahasia QR kantor ini? QR yang sedang tampil akan langsung tidak berlaku.">Ganti QR</flux:button>
                                    <flux:button size="sm" variant="danger" wire:click="delete({{ $office->id }})" wire:confirm="Hapus kantor ini?">Hapus</flux:button>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-zinc-500">Belum ada kantor.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $offices->links() }}

    <flux:modal wire:model="showForm" class="md:w-xl">
        <form wire:submit="save" class="space-y-4">
            <h2 class="text-lg font-semibold">{{ $editingId ? 'Ubah kantor' : 'Kantor baru' }}</h2>
            <p class="text-sm text-zinc-500">Klik peta untuk menentukan titik absen. Lingkaran mengikuti radius.</p>

            @if ($showForm)
                <div
                    wire:ignore
                    class="h-64 overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700"
                    x-data="officeMap({{ (float) $latitude }}, {{ (float) $longitude }}, {{ (int) $radius_meters }})"
                    x-init="boot()"
                ></div>
            @endif

            <flux:input wire:model="name" label="Nama" required />
            <flux:input wire:model="address" label="Alamat" />
            <div class="grid grid-cols-2 gap-3">
                <flux:input wire:model="latitude" label="Latitude" type="number" step="0.0000001" required />
                <flux:input wire:model="longitude" label="Longitude" type="number" step="0.0000001" required />
            </div>
            <flux:select wire:model="site_code" label="Kode site">
                <option value="">Belum dihubungkan</option>
                @foreach ($sites as $site)
                    <option value="{{ $site->code }}">{{ $site->code }} — {{ $site->name }}</option>
                @endforeach
            </flux:select>
            <flux:select wire:model="timezone" label="Zona waktu">
                <option value="Asia/Jakarta">Asia/Jakarta (WIB)</option>
                <option value="Asia/Makassar">Asia/Makassar (WITA)</option>
                <option value="Asia/Jayapura">Asia/Jayapura (WIT)</option>
            </flux:select>
            <flux:input wire:model.live="radius_meters" label="Radius (meter)" type="number" min="10" max="5000" required />
            <flux:checkbox wire:model="is_active" label="Kantor aktif" />

            <div class="flex justify-end gap-2">
                <flux:button type="button" wire:click="$set('showForm', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    @assets
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    @endassets
</div>
