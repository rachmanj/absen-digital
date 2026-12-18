<div class="flex flex-col gap-4">
    <div>
        <p class="text-sm text-zinc-500">{{ now()->translatedFormat('l, d F Y') }}</p>
        <h1 class="text-2xl font-semibold">
            @if ($action === 'out')
                Absen pulang
            @elseif ($action === 'done' || ($action === 'again' && ! $reattending))
                Absen hari ini selesai
            @elseif ($reattending)
                Absen masuk lagi
            @else
                Absen masuk
            @endif
        </h1>
    </div>

    @if ($errorMessage)
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ $errorMessage }}</div>
    @endif

    @if ($successMessage)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ $successMessage }}</div>
    @endif

    @php
        $checkedOut = $attendance?->check_out_at !== null;
        $isLate = $attendance?->status === \App\Enums\AttendanceStatus::Late;
    @endphp

    @if (! $attendance?->check_in_at)
        <div class="rounded-2xl border border-sky-200 bg-sky-50 p-4 dark:border-sky-900 dark:bg-sky-950">
            <p class="text-sm font-medium text-sky-700 dark:text-sky-300">{{ $user->office?->name ?? 'Kantor belum diatur' }} · {{ $user->shift?->name ?? 'Shift belum diatur' }}</p>
            <p class="mt-2 text-lg font-semibold text-sky-950 dark:text-sky-50">Belum absen masuk.</p>
        </div>
    @elseif ($checkedOut)
        <div class="rounded-2xl border border-violet-200 bg-violet-50 p-4 dark:border-violet-900 dark:bg-violet-950">
            <p class="text-sm font-medium text-violet-700 dark:text-violet-300">{{ $user->office?->name ?? 'Kantor belum diatur' }} · {{ $user->shift?->name ?? 'Shift belum diatur' }}@if ($attendance->session > 1) · Sesi {{ $attendance->session }}@endif</p>
            <p class="mt-2 font-semibold text-violet-950 dark:text-violet-50">Masuk {{ $attendance->checkInLocal()?->format('H:i') }} · {{ $attendance->check_in_method?->label() }} · {{ $attendance->status?->label() }}</p>
            <p class="text-violet-900 dark:text-violet-100">Pulang {{ $attendance->checkOutLocal()?->format('H:i') }} · {{ $attendance->check_out_method?->label() }}</p>
        </div>
    @elseif ($isLate)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950">
            <p class="text-sm font-medium text-amber-700 dark:text-amber-300">{{ $user->office?->name ?? 'Kantor belum diatur' }} · {{ $user->shift?->name ?? 'Shift belum diatur' }}@if ($attendance->session > 1) · Sesi {{ $attendance->session }}@endif</p>
            <p class="mt-2 font-semibold text-amber-950 dark:text-amber-50">Masuk {{ $attendance->checkInLocal()?->format('H:i') }} · {{ $attendance->check_in_method?->label() }} · {{ $attendance->status?->label() }}</p>
            <p class="text-amber-900 dark:text-amber-100">Terlambat {{ $attendance->late_minutes }} menit. Belum absen pulang.</p>
        </div>
    @else
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-900 dark:bg-emerald-950">
            <p class="text-sm font-medium text-emerald-700 dark:text-emerald-300">{{ $user->office?->name ?? 'Kantor belum diatur' }} · {{ $user->shift?->name ?? 'Shift belum diatur' }}@if ($attendance->session > 1) · Sesi {{ $attendance->session }}@endif</p>
            <p class="mt-2 font-semibold text-emerald-950 dark:text-emerald-50">Masuk {{ $attendance->checkInLocal()?->format('H:i') }} · {{ $attendance->check_in_method?->label() }} · {{ $attendance->status?->label() }}</p>
            <p class="text-emerald-900 dark:text-emerald-100">Belum absen pulang.</p>
        </div>
    @endif

    @if ($user->face_photo_pending && ! $user->face_photo)
        <p class="text-sm text-amber-700 dark:text-amber-300">Foto wajah menunggu persetujuan admin. Selfie belum dibandingkan sampai disetujui.</p>
    @elseif (! $user->face_photo)
        <p class="text-sm text-zinc-500">Belum ada foto acuan. <a href="{{ route('attendance.face') }}" class="font-medium text-emerald-700 underline dark:text-emerald-300" wire:navigate>Unggah foto wajah</a> supaya selfie bisa dikenali.</p>
    @endif

    @if (! $user->office_id || ! $user->shift_id)
        <p class="text-sm text-zinc-500">Akun Anda belum dihubungkan ke kantor dan shift. Hubungi admin.</p>
    @elseif ($action === 'again' && ! $reattending)
        <button type="button" wire:click="startAgain" class="rounded-2xl border border-violet-300 bg-violet-600 px-5 py-4 text-left text-white shadow-sm">
            <span class="block text-lg font-semibold">Absen kembali</span>
            <span class="mt-1 block text-sm text-violet-100">Masuk lagi setelah pulang. Absen ini tercatat sebagai sesi baru.</span>
        </button>
    @elseif ($action !== 'done')
        @if ($phase === 'choose')
            <button type="button" wire:click="$set('phase', 'qr')" class="rounded-2xl border border-cyan-200 border-l-4 border-l-cyan-500 bg-cyan-50 px-5 py-4 text-left dark:border-cyan-900 dark:bg-cyan-950">
                <span class="block text-lg font-semibold text-cyan-950 dark:text-cyan-50">Scan QR Kantor</span>
                <span class="mt-1 block text-sm text-cyan-800 dark:text-cyan-200">Pindai QR yang tampil di layar kiosk kantor.</span>
            </button>
            <button type="button" wire:click="$set('phase', 'selfie')" class="rounded-2xl border border-emerald-200 border-l-4 border-l-emerald-500 bg-emerald-50 px-5 py-4 text-left dark:border-emerald-900 dark:bg-emerald-950">
                <span class="block text-lg font-semibold text-emerald-950 dark:text-emerald-50">Selfie + Lokasi</span>
                <span class="mt-1 block text-sm text-emerald-800 dark:text-emerald-200">Foto wajah dan GPS harus berada di dalam radius kantor.</span>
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
                <button type="button" class="w-full rounded-xl bg-emerald-600 px-4 py-3 font-medium text-white disabled:opacity-50" x-show="!preview" x-bind:disabled="!ready" @click="openCamera()">Buka kamera</button>
                <button type="button" class="w-full rounded-xl bg-emerald-600 px-4 py-3 font-medium text-white" x-show="cameraOn" @click="capture()">Ambil foto</button>
                <button type="button" class="w-full rounded-xl bg-emerald-600 px-4 py-3 font-medium text-white" x-show="preview" wire:loading.attr="disabled" wire:target="submitSelfie" @click="submit()">Kirim absen</button>
                <button type="button" class="text-sm underline" wire:click="$set('phase', 'choose')">Pilih cara lain</button>
            </div>
        @endif
    @endif
</div>
