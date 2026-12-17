<div class="flex min-h-screen flex-col items-center justify-center gap-6 px-6 py-10 text-center" wire:poll.2s>
    <div>
        <p class="text-sm uppercase tracking-wide text-zinc-500">Absen kantor</p>
        <h1 class="mt-1 text-4xl font-semibold">{{ $office->name }}</h1>
    </div>

    <div class="rounded-3xl bg-white p-4 shadow-sm">
        {{ $qr }}
    </div>

    <p class="text-5xl font-semibold tabular-nums" x-data="{ time: '' }" x-init="const tick = () => { time = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) }; tick(); setInterval(tick, 1000)" x-text="time"></p>
    <p class="max-w-md text-zinc-500">Arahkan kamera HP ke QR ini. Kode langsung berganti setelah dipakai untuk absen.</p>
    <div class="flex items-center gap-4">
        <x-theme-toggle />
        <a href="{{ route('admin.offices') }}" class="text-sm underline" wire:navigate>Kembali ke daftar kantor</a>
    </div>
</div>
