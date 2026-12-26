<div
    class="relative flex min-h-screen flex-col items-center justify-center gap-6 px-6 py-10 text-center"
    wire:poll.2s
    x-data="{ isFullscreen: false, fullscreenSupported: true }"
    x-init="isFullscreen = !!document.fullscreenElement; fullscreenSupported = document.fullscreenEnabled"
    @fullscreenchange.window="isFullscreen = !!document.fullscreenElement"
>
    <button
        type="button"
        x-show="fullscreenSupported"
        x-on:click="document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen()"
        class="fixed top-4 right-4 z-50 inline-flex min-h-11 items-center gap-2 rounded-lg border border-zinc-200 bg-white px-4 py-2 text-sm font-medium shadow-sm hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800 dark:hover:bg-zinc-700"
    >
        <span x-text="isFullscreen ? 'Keluar Layar Penuh' : 'Layar Penuh'"></span>
    </button>

    <p x-show="! fullscreenSupported" x-cloak class="fixed top-4 right-4 z-50 text-xs text-zinc-500">Layar penuh tidak didukung di perangkat ini.</p>

    <div>
        <p class="text-sm uppercase tracking-wide text-zinc-500">Absen kantor</p>
        <h1 class="mt-1 text-4xl font-semibold">{{ $office->name }}</h1>
    </div>

    <div class="rounded-3xl bg-white p-4 shadow-sm">
        {{ $qr }}
    </div>

    <p class="text-5xl font-semibold tabular-nums" x-data="{ time: '' }" x-init="const tick = () => { time = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) }; tick(); setInterval(tick, 1000)" x-text="time"></p>
    <p class="max-w-md text-zinc-500" x-show="! isFullscreen">Arahkan kamera HP ke QR ini. Kode langsung berganti setelah dipakai untuk absen.</p>
    <p class="text-xs text-zinc-400" x-show="! isFullscreen && fullscreenSupported">Tekan F11 untuk layar penuh</p>
    <div class="flex items-center gap-4" x-show="! isFullscreen">
        <x-theme-toggle />
        @if (auth()->user()->isAdmin())
            <a href="{{ route('admin.offices') }}" class="text-sm underline" wire:navigate>Kembali ke daftar kantor</a>
        @endif
    </div>
</div>
