<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 dark:bg-zinc-900 dark:text-zinc-100">
        <main class="mx-auto flex min-h-screen max-w-lg flex-col justify-center gap-6 px-6">
            <p class="text-sm font-medium text-zinc-500">Absensi karyawan</p>
            <h1 class="text-4xl font-semibold">Absen dari HP masing-masing.</h1>
            <p class="text-lg text-zinc-600 dark:text-zinc-300">Pilih scan QR di layar kantor, atau check-in dengan foto selfie dan lokasi di dalam radius kantor.</p>
            @if (Route::has('login'))
                <div>
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex rounded-lg bg-zinc-900 px-4 py-2 font-medium text-white">Ke dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex rounded-lg bg-zinc-900 px-4 py-2 font-medium text-white">Masuk</a>
                    @endauth
                </div>
            @endif
        </main>
    </body>
</html>
