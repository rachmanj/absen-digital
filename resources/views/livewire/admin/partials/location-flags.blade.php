@props(['flags'])

@if ($flags)
    <div class="mt-1 flex flex-wrap items-center gap-1.5">
        <span class="rounded-md bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-900 dark:bg-rose-950 dark:text-rose-200">anomali</span>
        <span class="text-xs text-zinc-500">{{ implode(', ', $flags) }}</span>
    </div>
@endif
