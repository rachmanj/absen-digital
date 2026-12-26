<?php

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;

new #[Layout('components.layouts.login')] class extends Component {
    #[Validate('required|string|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->email = trim($this->email);
        $this->password = trim($this->password);

        $this->validate();

        $this->ensureIsNotRateLimited();

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        if (! Auth::user()->is_active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Akun tidak aktif. Hubungi admin.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        Session::regenerate();

        if (Auth::user()->isKiosk()) {
            if (Auth::user()->office_id === null) {
                Auth::logout();

                throw ValidationException::withMessages([
                    'email' => 'Akun Petugas QR belum dihubungkan ke kantor.',
                ]);
            }

            $this->redirectIntended(
                default: route('admin.kiosk', ['office' => Auth::user()->office_id], absolute: false),
                navigate: true,
            );

            return;
        }

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }
}; ?>

<div>
    <div class="absen-login-topbar">
        <div class="absen-login-brand">
            <span class="absen-login-brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </span>
            <span class="absen-login-brand-text">
                <span class="absen-login-brand-name">Absen Digital</span>
                <span class="absen-login-sub">Presensi karyawan ARKA</span>
            </span>
        </div>
        <x-theme-toggle />
    </div>

    <div class="absen-login-card">
        <h1 class="absen-login-title">Masuk</h1>
        <p class="absen-login-desc">Gunakan email dan kata sandi dari admin.</p>

        <form wire:submit="login" class="absen-login-form">
            <div>
                <label for="email" class="absen-login-label">{{ __('Email') }}</label>
                <div class="absen-login-field">
                    <span class="absen-login-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                        </svg>
                    </span>
                    <input
                        wire:model="email"
                        class="absen-login-input"
                        type="email"
                        name="email"
                        id="email"
                        autocomplete="email"
                        placeholder="nama@arka.co.id"
                        required
                        autofocus
                    >
                </div>
                @error('email')
                    <p class="absen-login-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="absen-login-label">{{ __('Kata sandi') }}</label>
                <div class="absen-login-field" x-data="{ show: false }">
                    <span class="absen-login-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 1 2.25 2.25Z" />
                        </svg>
                    </span>
                    <input
                        wire:model="password"
                        class="absen-login-input"
                        :type="show ? 'text' : 'password'"
                        name="password"
                        id="password"
                        autocomplete="current-password"
                        placeholder="Kata sandi"
                        required
                    >
                    <button
                        type="button"
                        class="absen-login-toggle"
                        x-on:click="show = ! show"
                        aria-label="Toggle password visibility"
                    >
                        <template x-if="! show">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                        </template>
                        <template x-if="show">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </template>
                    </button>
                </div>
                @error('password')
                    <p class="absen-login-error">{{ $message }}</p>
                @enderror
            </div>

            <label class="absen-login-remember">
                <input type="checkbox" wire:model="remember">
                <span>Ingat sesi di perangkat ini</span>
            </label>

            <button type="submit" class="absen-login-submit">{{ __('Masuk') }}</button>
        </form>
    </div>

    <p class="absen-login-footer">&copy; {{ date('Y') }} ARKA · Absen Digital</p>
</div>
