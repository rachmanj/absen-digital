<div class="flex flex-col gap-4">
    <div>
        <p class="text-sm text-zinc-500">{{ now()->translatedFormat('l, d F Y') }}</p>
        <h1 class="text-2xl font-semibold">
            @if ($action === 'out')
                Absen pulang
            @elseif ($action === 'done')
                Absen hari ini selesai
            @else
                Absen masuk
            @endif
        </h1>
    </div>

    @if ($errorMessage)
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errorMessage }}</div>
    @endif

    @if ($successMessage)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $successMessage }}</div>
    @endif

    <div class="rounded-2xl border border-zinc-200 p-4 dark:border-zinc-700">
        <p class="text-sm text-zinc-500">{{ $user->office?->name ?? 'Kantor belum diatur' }} · {{ $user->shift?->name ?? 'Shift belum diatur' }}</p>
        @if ($attendance?->check_in_at)
            <p class="mt-2">Masuk {{ $attendance->checkInLocal()?->format('H:i') }} · {{ $attendance->check_in_method?->label() }} · {{ $attendance->status?->label() }}</p>
        @else
            <p class="mt-2">Belum absen masuk.</p>
        @endif
        @if ($attendance?->check_out_at)
            <p>Pulang {{ $attendance->checkOutLocal()?->format('H:i') }} · {{ $attendance->check_out_method?->label() }}</p>
        @endif
    </div>

    @if (! $user->office_id || ! $user->shift_id)
        <p class="text-sm text-zinc-500">Akun Anda belum dihubungkan ke kantor dan shift. Hubungi admin.</p>
    @elseif ($action !== 'done')
        @if ($phase === 'choose')
            <button type="button" wire:click="$set('phase', 'qr')" class="rounded-2xl border border-zinc-200 px-5 py-4 text-left dark:border-zinc-700">
                <span class="block text-lg font-semibold">Scan QR Kantor</span>
                <span class="mt-1 block text-sm text-zinc-500">Pindai QR yang tampil di layar kiosk kantor.</span>
            </button>
            <button type="button" wire:click="$set('phase', 'selfie')" class="rounded-2xl border border-zinc-200 px-5 py-4 text-left dark:border-zinc-700">
                <span class="block text-lg font-semibold">Selfie + Lokasi</span>
                <span class="mt-1 block text-sm text-zinc-500">Foto wajah dan GPS harus berada di dalam radius kantor.</span>
            </button>
        @endif

        @if ($phase === 'qr')
            <div class="space-y-3" x-data="qrScanner()" x-init="start()" wire:key="qr-phase">
                <div id="qr-reader" class="overflow-hidden rounded-2xl"></div>
                <p class="text-sm text-zinc-500" x-text="message"></p>
                <button type="button" class="text-sm underline" wire:click="$set('phase', 'choose')">Pilih cara lain</button>
            </div>
        @endif

        @if ($phase === 'selfie')
            <div class="space-y-3" x-data="selfieCapture()" x-init="locate()" wire:key="selfie-phase">
                <p class="text-sm" x-text="status"></p>
                <video x-ref="video" class="hidden w-full rounded-2xl bg-black" autoplay playsinline></video>
                <canvas x-ref="canvas" class="hidden"></canvas>
                <img x-show="preview" :src="preview" alt="Pratinjau selfie" class="w-full rounded-2xl" />
                <button type="button" class="w-full rounded-xl bg-zinc-900 px-4 py-3 font-medium text-white disabled:opacity-50" x-show="!preview" x-bind:disabled="!ready" @click="openCamera()">Buka kamera</button>
                <button type="button" class="w-full rounded-xl bg-zinc-900 px-4 py-3 font-medium text-white" x-show="cameraOn" @click="capture()">Ambil foto</button>
                <button type="button" class="w-full rounded-xl bg-zinc-900 px-4 py-3 font-medium text-white" x-show="preview" wire:loading.attr="disabled" wire:target="submitSelfie" @click="submit()">Kirim absen</button>
                <button type="button" class="text-sm underline" wire:click="$set('phase', 'choose')">Pilih cara lain</button>
            </div>
        @endif
    @endif
</div>
