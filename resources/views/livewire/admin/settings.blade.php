<div class="flex flex-col gap-6">
    <div>
        <h1 class="text-2xl font-semibold">Pengaturan</h1>
        <p class="text-sm text-zinc-500">Aturan absen yang berlaku untuk semua karyawan.</p>
    </div>

    <div class="max-w-xl rounded-2xl border border-violet-200 bg-violet-50 p-5 dark:border-violet-900 dark:bg-violet-950">
        <flux:switch wire:model.live="allowReattendance" label="Izinkan absen kembali" align="left" />
        <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-300">Setelah absen pulang, karyawan boleh absen masuk lagi pada hari yang sama. Setiap absen baru tercatat sebagai sesi terpisah.</p>
    </div>
</div>
