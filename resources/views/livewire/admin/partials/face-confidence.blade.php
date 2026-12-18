@if ($confidence !== null)
    <div @class([
        'text-xs font-medium',
        'text-emerald-700 dark:text-emerald-300' => $confidence >= 70,
        'text-amber-700 dark:text-amber-300' => $confidence >= 40 && $confidence < 70,
        'text-red-700 dark:text-red-300' => $confidence < 40,
    ])>Kecocokan {{ $confidence }}%</div>
@elseif ($enrolled)
    <div class="text-xs text-zinc-500">Tidak diukur</div>
@else
    <div class="text-xs text-zinc-500">Belum ada foto acuan</div>
@endif
