<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white text-zinc-900 dark:bg-zinc-800 dark:text-zinc-100">
        <header class="sticky top-0 z-10 flex items-center justify-between border-b border-zinc-200 bg-white/90 px-4 py-3 backdrop-blur dark:border-zinc-700 dark:bg-zinc-900/90">
            <a href="{{ route('dashboard') }}" class="font-semibold" wire:navigate>{{ config('app.name') }}</a>
            <nav class="flex items-center gap-4 text-sm">
                <a href="{{ route('attendance.check-in') }}" class="{{ request()->routeIs('attendance.check-in') ? 'font-semibold' : '' }}" wire:navigate>Absen</a>
                <a href="{{ route('attendance.history') }}" class="{{ request()->routeIs('attendance.history') ? 'font-semibold' : '' }}" wire:navigate>Riwayat</a>
                <a href="{{ route('attendance.face') }}" class="{{ request()->routeIs('attendance.face') ? 'font-semibold' : '' }}" wire:navigate>Wajah</a>
                <a href="{{ route('settings.password') }}" class="{{ request()->routeIs('settings.password') ? 'font-semibold' : '' }}" wire:navigate>Sandi</a>
                <x-theme-toggle />
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-zinc-500">Keluar</button>
                </form>
            </nav>
        </header>

        <main class="mx-auto w-full max-w-lg px-4 py-6">
            {{ $slot }}
        </main>

        @fluxScripts
    </body>
</html>
