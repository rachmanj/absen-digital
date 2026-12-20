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
                    <div
                        class="absen-profile"
                        x-data="{ open: false }"
                        @click.outside="open = false"
                        @keydown.escape.window="open = false"
                    >
                        <button
                            type="button"
                            class="absen-profile-trigger"
                            aria-haspopup="menu"
                            :aria-expanded="open"
                            @click="open = !open"
                        >
                            <span class="absen-avatar" aria-hidden="true">{{ auth()->user()->initials() }}</span>
                            <span class="absen-profile-name">{{ auth()->user()->name }}</span>
                            <svg class="absen-profile-chevron" :class="{ 'rotate-180': open }" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div class="absen-profile-menu" role="menu" x-show="open" x-cloak>
                            <div class="absen-profile-menu-header">
                                <span class="absen-profile-menu-name">{{ auth()->user()->name }}</span>
                                <span class="absen-profile-menu-email">{{ auth()->user()->email }}</span>
                            </div>
                            <a href="{{ route('settings.password') }}" wire:navigate role="menuitem" class="absen-profile-item">Ganti Password</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" role="menuitem" class="absen-profile-item">Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="absen-main">
                {{ $slot }}
            </main>

            <nav class="absen-tabbar" aria-label="Navigasi utama">
                <a href="{{ route('attendance.check-in') }}" wire:navigate class="absen-tab" @class(['on' => request()->routeIs('attendance.check-in')]) @if (request()->routeIs('attendance.check-in')) aria-current="page" @endif>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7v5l3 2" />
                    </svg>
                    Absen
                </a>
                <a href="{{ route('attendance.history') }}" wire:navigate class="absen-tab" @class(['on' => request()->routeIs('attendance.history')]) @if (request()->routeIs('attendance.history')) aria-current="page" @endif>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h10" />
                    </svg>
                    Riwayat
                </a>
                <a href="{{ route('attendance.face') }}" wire:navigate class="absen-tab" @class(['on' => request()->routeIs('attendance.face')]) @if (request()->routeIs('attendance.face')) aria-current="page" @endif>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <circle cx="12" cy="9" r="3.2" />
                        <path d="M5 20c1.2-3.5 4-5 7-5s5.8 1.5 7 5" />
                    </svg>
                    Wajah
                </a>
            </nav>
        </div>

        @fluxScripts
    </body>
</html>
