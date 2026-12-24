<div>
    <p class="absen-date">{{ $officeNow->translatedFormat('l, d F Y') }}</p>
    <div class="absen-clock-row">
        <div
            class="absen-clock"
            x-data="{ tz: '{{ $timezone }}', hhmm: '{{ $officeNow->format('H:i') }}', ss: '{{ $officeNow->format('s') }}' }"
            x-init="
                const tick = () => {
                    const parts = new Intl.DateTimeFormat('id-ID', { timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' }).formatToParts(new Date());
                    const get = (t) => parts.find(p => p.type === t)?.value ?? '00';
                    hhmm = get('hour') + ':' + get('minute');
                    ss = get('second');
                };
                tick();
                setInterval(tick, 1000);
            "
        >
            <span x-text="hhmm"></span><small x-text="ss"></small>
        </div>
        <span class="absen-tz">{{ $zoneLabel }}</span>
    </div>

    @if ($errorMessage)
        <div class="absen-alert absen-alert--error">{{ $errorMessage }}</div>
    @endif

    @if ($successMessage)
        <div class="absen-alert absen-alert--success">{{ $successMessage }}</div>
    @endif

    @php
        $checkedOut = $attendance?->check_out_at !== null;
        $isLate = $attendance?->status === \App\Enums\AttendanceStatus::Late;
    @endphp

    @if (! $attendance?->check_in_at)
        <div class="absen-status">
            <div class="absen-status-row"><span class="absen-dot" aria-hidden="true"></span> Belum absen masuk</div>
            <p class="absen-status-meta">{{ $placeName ?? 'Kantor belum diatur' }} · {{ $user->shift?->name ?? 'Shift belum diatur' }}</p>
        </div>
    @elseif ($checkedOut)
        <div class="absen-status">
            <div class="absen-status-row"><span class="absen-dot absen-dot--neutral" aria-hidden="true"></span> Sudah pulang</div>
            <p class="absen-status-meta">{{ $placeName ?? 'Kantor belum diatur' }} · {{ $user->shift?->name ?? 'Shift belum diatur' }}@if ($attendance->session > 1) · Sesi {{ $attendance->session }}@endif</p>
            <p class="absen-status-meta">Masuk {{ $attendance->checkInLocal()?->format('H:i') }} · {{ $attendance->check_in_method?->label() }} · {{ $attendance->status?->label() }}</p>
            <p class="absen-status-meta">Pulang {{ $attendance->checkOutLocal()?->format('H:i') }} · {{ $attendance->check_out_method?->label() }}</p>
        </div>
    @elseif ($isLate)
        <div class="absen-status">
            <div class="absen-status-row"><span class="absen-dot" aria-hidden="true"></span> Terlambat {{ $attendance->late_minutes }} menit</div>
            <p class="absen-status-meta">{{ $placeName ?? 'Kantor belum diatur' }} · {{ $user->shift?->name ?? 'Shift belum diatur' }}@if ($attendance->session > 1) · Sesi {{ $attendance->session }}@endif</p>
            <p class="absen-status-meta">Masuk {{ $attendance->checkInLocal()?->format('H:i') }} · {{ $attendance->check_in_method?->label() }} · {{ $attendance->status?->label() }}</p>
            <p class="absen-status-meta">Belum absen pulang.</p>
        </div>
    @else
        <div class="absen-status">
            <div class="absen-status-row"><span class="absen-dot absen-dot--accent" aria-hidden="true"></span> Masuk normal</div>
            <p class="absen-status-meta">{{ $placeName ?? 'Kantor belum diatur' }} · {{ $user->shift?->name ?? 'Shift belum diatur' }}@if ($attendance->session > 1) · Sesi {{ $attendance->session }}@endif</p>
            <p class="absen-status-meta">Masuk {{ $attendance->checkInLocal()?->format('H:i') }} · {{ $attendance->check_in_method?->label() }} · {{ $attendance->status?->label() }}</p>
            <p class="absen-status-meta">Belum absen pulang.</p>
        </div>
    @endif

    @if ($user->face_photo_pending && ! $user->face_photo)
        <p class="absen-note">Foto wajah menunggu persetujuan admin. Selfie belum dibandingkan sampai disetujui.</p>
    @elseif (! $user->face_photo)
        <p class="absen-note">Belum ada foto acuan. <a href="{{ route('attendance.face') }}" wire:navigate>Unggah foto wajah</a> supaya selfie bisa dikenali.</p>
    @endif

    @if (! $user->office_id || ! $user->shift_id)
        <p class="absen-note">Akun Anda belum dihubungkan ke kantor dan shift. Hubungi admin.</p>
    @elseif ($action === 'again' && ! $reattending)
        <div class="absen-actions">
            <button type="button" wire:click="startAgain" class="absen-btn absen-btn-primary">Absen kembali</button>
        </div>
        <p class="absen-note">Masuk lagi setelah pulang. Absen ini tercatat sebagai sesi baru.</p>
    @elseif ($action !== 'done')
        @if ($phase === 'choose')
            <div class="absen-actions">
                <button type="button" wire:click="$set('phase', 'selfie')" class="absen-btn absen-btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path d="M4 8h3l1.5-2h7L17 8h3v11H4z" />
                        <circle cx="12" cy="13" r="3.2" />
                    </svg>
                    Selfie + Lokasi
                </button>
                <button type="button" wire:click="$set('phase', 'qr')" class="absen-btn absen-btn-ghost">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <rect x="4" y="4" width="6" height="6" />
                        <rect x="14" y="4" width="6" height="6" />
                        <rect x="4" y="14" width="6" height="6" />
                        <path d="M14 14h2v2h-2zM18 18h2v2h-2zM14 18h2v2h-2zM18 14h2v2h-2z" />
                    </svg>
                    Scan QR Kantor
                </button>
            </div>
        @endif

        @if ($phase === 'qr')
            <div class="absen-panel absen-stack" x-data="qrScanner()" x-init="start()" wire:key="qr-phase">
                <div id="qr-reader" class="overflow-hidden rounded-2xl"></div>
                <p class="absen-panel-hint" x-text="message"></p>
                <button type="button" class="absen-link" wire:click="$set('phase', 'choose')">Pilih cara lain</button>
            </div>
        @endif

        @if ($phase === 'selfie')
            <div class="absen-panel absen-stack" x-data="selfieCapture()" x-init="locate()" wire:key="selfie-phase">
                <p class="absen-panel-hint" x-text="status"></p>
                <div x-show="offices.length > 1" class="absen-stack">
                    <label class="absen-note" for="selfie-office">Kantor terdeteksi</label>
                    <select id="selfie-office" x-model="officeId" class="absen-select">
                        <template x-for="o in offices" :key="o.id">
                            <option :value="o.id" x-text="o.name + ' · ' + Math.round(o.distance) + ' m'"></option>
                        </template>
                    </select>
                </div>
                <video x-ref="video" class="hidden w-full rounded-2xl bg-black" autoplay playsinline></video>
                <canvas x-ref="canvas" class="hidden"></canvas>
                <img x-show="preview" :src="preview" alt="Pratinjau selfie" class="w-full rounded-2xl" />
                <button type="button" class="absen-btn absen-btn-primary" x-show="!preview" x-bind:disabled="!ready" @click="openCamera()">Buka kamera</button>
                <button type="button" class="absen-btn absen-btn-primary" x-show="cameraOn" @click="capture()">Ambil foto</button>
                <button type="button" class="absen-btn absen-btn-primary" x-show="preview" wire:loading.attr="disabled" wire:target="submitSelfie" @click="submit()">Kirim absen</button>
                <button type="button" class="absen-link" wire:click="$set('phase', 'choose')">Pilih cara lain</button>
            </div>
        @endif
    @endif

    <p class="absen-sec-title">Riwayat terakhir</p>
    @if ($history->isNotEmpty())
        <ul class="absen-hist">
            @foreach ($history as $row)
                <li>
                    <span class="absen-hist-date">{{ $row->date->translatedFormat('l, d M Y') }}</span>
                    <span class="absen-hist-value">Masuk {{ $row->checkInLocal()?->format('H:i') }} · Pulang {{ $row->checkOutLocal() ? $row->checkOutLocal()->format('H:i') : '—' }}</span>
                </li>
            @endforeach
        </ul>
    @else
        <p class="absen-hist-empty">Belum ada riwayat. Absen dulu untuk melihat catatan.</p>
    @endif
</div>
