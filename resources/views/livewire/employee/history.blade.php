<div class="flex flex-col gap-4">
    <h1 class="text-2xl font-semibold">Riwayat absen</h1>

    <div class="flex flex-col gap-3">
        @forelse ($attendances as $row)
            <article class="rounded-2xl border border-zinc-200 p-4 dark:border-zinc-700" wire:key="history-{{ $row->id }}">
                <p class="font-medium">{{ $row->date->translatedFormat('l, d M Y') }}@if ($row->session > 1) · Sesi {{ $row->session }}@endif</p>
                <p class="mt-1 text-sm text-zinc-500">{{ $row->office?->name }} · {{ $row->shift?->name }}</p>
                <p class="mt-2 text-sm">Masuk {{ $row->checkInLocal()?->format('H:i') ?? '—' }} · {{ $row->check_in_method?->label() ?? '—' }}</p>
                <p class="text-sm">Pulang {{ $row->checkOutLocal()?->format('H:i') ?? '—' }} · {{ $row->check_out_method?->label() ?? '—' }}</p>
                <p class="mt-2 text-sm">{{ $row->status?->label() }}@if ($row->late_minutes > 0) · terlambat {{ $row->late_minutes }} menit @endif</p>
                <p class="mt-1 text-sm">Kode absensi {{ $codes->get($row->date->toDateString())?->final_code ?? '—' }}</p>
            </article>
        @empty
            <p class="text-sm text-zinc-500">Belum ada riwayat absen.</p>
        @endforelse
    </div>

    {{ $attendances->links() }}
</div>
