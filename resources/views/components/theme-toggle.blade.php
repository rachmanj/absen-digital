<button
    type="button"
    x-data
    x-on:click="$flux.appearance = document.documentElement.classList.contains('dark') ? 'light' : 'dark'"
    class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg text-zinc-600 hover:bg-zinc-100 dark:text-zinc-100 dark:hover:bg-zinc-800"
    aria-label="Ubah tema"
    title="Ubah tema"
>
    <span class="hidden dark:block">
        <flux:icon name="sun" variant="mini" class="size-5 text-current" />
    </span>
    <span class="block dark:hidden">
        <flux:icon name="moon" variant="mini" class="size-5 text-current" />
    </span>
</button>