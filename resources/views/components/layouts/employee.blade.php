<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        @vite('resources/css/absen-page.css')
    </head>
    <body class="absen-page">
        <div class="absen-shell">
            <header class="absen-topbar">
                <span class="absen-brand-name">Absen Digital</span>
                <div class="absen-topbar-actions">
                    <x-theme-toggle />
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="absen-logout" aria-label="Keluar" title="Keluar">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                            </svg>
                        </button>
                    </form>
                    <span class="absen-avatar" aria-label="Profil {{ auth()->user()->name }}">{{ auth()->user()->initials() }}</span>
                </div>
            </header>

            <main class="absen-main">
                {{ $slot }}
            </main>

            <nav class="absen-tabbar" aria-label="Navigasi utama">
                <a href="{{ route('attendance.check-in') }}" wire:navigate @class(['on' => request()->routeIs('attendance.check-in')]) @if (request()->routeIs('attendance.check-in')) aria-current="page" @endif>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7v5l3 2" />
                    </svg>
                    Absen
                </a>
                <a href="{{ route('attendance.history') }}" wire:navigate @class(['on' => request()->routeIs('attendance.history')]) @if (request()->routeIs('attendance.history')) aria-current="page" @endif>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h10" />
                    </svg>
                    Riwayat
                </a>
                <a href="{{ route('attendance.face') }}" wire:navigate @class(['on' => request()->routeIs('attendance.face')]) @if (request()->routeIs('attendance.face')) aria-current="page" @endif>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <circle cx="12" cy="9" r="3.2" />
                        <path d="M5 20c1.2-3.5 4-5 7-5s5.8 1.5 7 5" />
                    </svg>
                    Wajah
                </a>
                <a href="{{ route('settings.password') }}" wire:navigate @class(['on' => request()->routeIs('settings.password')]) @if (request()->routeIs('settings.password')) aria-current="page" @endif>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <rect x="5" y="11" width="14" height="9" rx="2" />
                        <path d="M8 11V8a4 4 0 0 1 8 0v3" />
                    </svg>
                    Sandi
                </a>
            </nav>
        </div>

        @fluxScripts
    </body>
</html>
