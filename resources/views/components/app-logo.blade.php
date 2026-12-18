@props([])

<div {{ $attributes->merge(['class' => 'flex min-w-0 items-center gap-2']) }}>
    <div class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-md bg-sky-500 text-white">
        <x-app-logo-icon class="size-5" />
    </div>
    <span class="truncate text-sm font-semibold leading-none">{{ config('app.name') }}</span>
</div>