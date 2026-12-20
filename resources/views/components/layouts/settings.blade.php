@if (auth()->user()?->isEmployee())
    <x-layouts.employee>
        {{ $slot }}
    </x-layouts.employee>
@else
    <x-layouts.app>
        {{ $slot }}
    </x-layouts.app>
@endif
