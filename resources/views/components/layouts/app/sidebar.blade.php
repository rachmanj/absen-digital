<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        @php
            $user = auth()->user()->loadMissing('heroEmployeeCache');
            $displayName = $user->displayName();
        @endphp

        <flux:sidebar sticky stashable :collapsible="true" class="border-r border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <flux:sidebar.header>
                <flux:sidebar.brand :href="route('dashboard')" :name="config('app.name')" wire:navigate>
                    <x-slot:logo>
                        <div class="flex size-6 items-center justify-center rounded-md bg-sky-500 text-white">
                            <x-app-logo-icon class="size-4" />
                        </div>
                    </x-slot:logo>
                </flux:sidebar.brand>

                <flux:sidebar.collapse class="max-lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav class="min-w-0">
                <div class="px-3 py-2 text-sm font-medium leading-none text-zinc-400 in-data-flux-sidebar-collapsed-desktop:hidden">
                    Menu
                </div>

                <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>Dashboard</flux:sidebar.item>
                @if ($user->isAdmin())
                    <flux:sidebar.item icon="building-office-2" :href="route('admin.offices')" :current="request()->routeIs('admin.offices')" wire:navigate>Kantor</flux:sidebar.item>
                    <flux:sidebar.item icon="clock" :href="route('admin.shifts')" :current="request()->routeIs('admin.shifts')" wire:navigate>Shift</flux:sidebar.item>
                    <flux:sidebar.item icon="users" :href="route('admin.employees')" :current="request()->routeIs('admin.employees')" wire:navigate>Karyawan</flux:sidebar.item>
                    <flux:sidebar.item icon="clipboard-document-list" :href="route('admin.attendances')" :current="request()->routeIs('admin.attendances')" wire:navigate>Absensi</flux:sidebar.item>
                    <flux:sidebar.item icon="finger-print" :href="route('admin.devices')" :current="request()->routeIs('admin.devices')" wire:navigate>Perangkat Sidik Jari</flux:sidebar.item>
                    <flux:sidebar.item icon="table-cells" :href="route('admin.attendance-sheet')" :current="request()->routeIs('admin.attendance-sheet')" wire:navigate>Rekap Absensi</flux:sidebar.item>
                    <flux:sidebar.item icon="chart-bar" :href="route('admin.reports')" :current="request()->routeIs('admin.reports')" wire:navigate>Laporan</flux:sidebar.item>
                    <flux:sidebar.item icon="adjustments-horizontal" :href="route('admin.settings')" :current="request()->routeIs('admin.settings')" wire:navigate>Pengaturan</flux:sidebar.item>
                @else
                    <flux:sidebar.item icon="qr-code" :href="route('attendance.check-in')" :current="request()->routeIs('attendance.check-in')" wire:navigate>Absen</flux:sidebar.item>
                    <flux:sidebar.item icon="clock" :href="route('attendance.history')" :current="request()->routeIs('attendance.history')" wire:navigate>Riwayat</flux:sidebar.item>
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <div class="px-2 pb-2 in-data-flux-sidebar-collapsed-desktop:flex in-data-flux-sidebar-collapsed-desktop:justify-center">
                <x-theme-toggle />
            </div>

            <flux:dropdown position="bottom" align="start" class="max-lg:hidden">
                <flux:sidebar.profile
                    :name="$displayName"
                    :initials="$user->initials()"
                    icon-trailing="chevrons-up-down"
                />

                <flux:menu class="w-[260px]">
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        {{ $user->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-left text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ $displayName }}</span>
                                    <span class="truncate text-xs">{{ $user->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item href="/settings/profile" icon="cog" wire:navigate>Settings</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:sidebar>

        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <x-theme-toggle />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="$user->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        {{ $user->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-left text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ $displayName }}</span>
                                    <span class="truncate text-xs">{{ $user->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item href="/settings/profile" icon="cog" wire:navigate>Settings</flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @fluxScripts
    </body>
</html>