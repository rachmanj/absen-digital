<?php

use App\Enums\Role;
use App\Livewire\Admin\Employees;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use App\Support\AdminScope;
use Livewire\Livewire;
use Livewire\Volt\Volt;

it('petugas QR bisa membuka kiosk kantornya dan halaman memuat tombol Layar Penuh', function () {
    $office = Office::factory()->create();
    $kiosk = User::factory()->kiosk()->create(['office_id' => $office->id]);

    $this->actingAs($kiosk)
        ->get(route('admin.kiosk', $office))
        ->assertOk()
        ->assertSee('Layar Penuh');
});

it('petugas QR ditolak membuka kiosk kantor lain', function () {
    $office = Office::factory()->create();
    $other = Office::factory()->create();
    $kiosk = User::factory()->kiosk()->create(['office_id' => $office->id]);

    $this->actingAs($kiosk)
        ->get(route('admin.kiosk', $other))
        ->assertForbidden();

    $this->actingAs($kiosk)
        ->get(route('admin.kiosk', $office))
        ->assertOk();
});

it('petugas QR ditolak membuka halaman admin, absen, riwayat, dan pengaturan', function () {
    $office = Office::factory()->create();
    $kiosk = User::factory()->kiosk()->create(['office_id' => $office->id]);

    $this->actingAs($kiosk)->get(route('admin.employees'))->assertForbidden();
    $this->actingAs($kiosk)->get(route('admin.attendances'))->assertForbidden();
    $this->actingAs($kiosk)->get(route('attendance.check-in'))->assertForbidden();
    $this->actingAs($kiosk)->get(route('attendance.history'))->assertForbidden();
    $this->actingAs($kiosk)->get(route('settings.profile'))->assertForbidden();
});

it('petugas QR tanpa kantor ditolak di route kiosk', function () {
    $office = Office::factory()->create();
    $kiosk = User::factory()->kiosk()->create(['office_id' => null]);

    $this->actingAs($kiosk)
        ->get(route('admin.kiosk', $office))
        ->assertForbidden();
});

it('dashboard petugas QR redirect ke kiosk kantornya dan admin tetap 200', function () {
    $office = Office::factory()->create();
    $kiosk = User::factory()->kiosk()->create(['office_id' => $office->id]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($kiosk)
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.kiosk', ['office' => $office->id]));

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk();
});

it('dashboard petugas QR tanpa kantor ditolak 403', function () {
    $kiosk = User::factory()->kiosk()->create(['office_id' => null]);

    $this->actingAs($kiosk)
        ->get(route('dashboard'))
        ->assertForbidden();
});

it('login petugas QR diarahkan ke kiosk kantornya', function () {
    $office = Office::factory()->create();
    $kiosk = User::factory()->kiosk()->create(['office_id' => $office->id]);

    Volt::test('auth.login')
        ->set('email', $kiosk->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.kiosk', ['office' => $office->id], absolute: false));

    $this->assertAuthenticated();
});

it('login petugas QR tanpa kantor logout dengan pesan', function () {
    $kiosk = User::factory()->kiosk()->create(['office_id' => null]);

    Volt::test('auth.login')
        ->set('email', $kiosk->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasErrors('email');

    $this->assertGuest();
});

it('admin bisa membuat petugas QR dengan shift_id null dan daftar memuat lencana', function () {
    $admin = User::factory()->admin()->create();
    $office = $admin->office;

    Livewire::actingAs($admin)
        ->test(Employees::class)
        ->call('create')
        ->set('role', 'kiosk')
        ->set('name', 'Petugas Kiosk')
        ->set('email', 'kiosk@contoh.test')
        ->set('password', 'password123')
        ->set('office_id', (string) $office->id)
        ->set('shift_id', '')
        ->call('save')
        ->assertHasNoErrors();

    $kiosk = User::query()->where('email', 'kiosk@contoh.test')->first();

    expect($kiosk)->not->toBeNull()
        ->and($kiosk->role)->toBe(Role::Kiosk)
        ->and($kiosk->shift_id)->toBeNull()
        ->and($kiosk->employee_code)->toBeNull();

    Livewire::actingAs($admin)
        ->test(Employees::class)
        ->assertSee('Petugas Kiosk')
        ->assertSee('Petugas QR');
});

it('membuat karyawan biasa tetap menyimpan role employee', function () {
    $admin = User::factory()->admin()->create();
    $office = $admin->office;
    $shift = Shift::factory()->create();

    Livewire::actingAs($admin)
        ->test(Employees::class)
        ->call('create')
        ->set('role', 'employee')
        ->set('name', 'Karyawan Baru')
        ->set('email', 'karyawan@contoh.test')
        ->set('password', 'password123')
        ->set('employee_code', 'EMP001')
        ->set('office_id', (string) $office->id)
        ->set('shift_id', (string) $shift->id)
        ->call('save')
        ->assertHasNoErrors();

    $employee = User::query()->where('email', 'karyawan@contoh.test')->first();

    expect($employee->role)->toBe(Role::Employee)
        ->and($employee->employee_code)->toBe('EMP001')
        ->and($employee->shift_id)->toBe($shift->id);
});

it('edit karyawan mengabaikan role kiosk yang dikirim dan tetap employee', function () {
    $admin = User::factory()->admin()->create();
    $employee = User::factory()->employee()->create();

    Livewire::actingAs($admin)
        ->test(Employees::class)
        ->call('edit', $employee->id)
        ->set('role', 'kiosk')
        ->call('save')
        ->assertHasNoErrors();

    expect($employee->fresh()->role)->toBe(Role::Employee);
});

it('edit petugas QR mengabaikan role employee yang dikirim dan tetap kiosk', function () {
    $admin = User::factory()->admin()->create();
    $kiosk = User::factory()->kiosk()->create();

    Livewire::actingAs($admin)
        ->test(Employees::class)
        ->call('edit', $kiosk->id)
        ->set('role', 'employee')
        ->call('save')
        ->assertHasNoErrors();

    expect($kiosk->fresh()->role)->toBe(Role::Kiosk);
});

it('employeeQuery tanpa argumen tetap hanya mengembalikan karyawan', function () {
    $office = Office::factory()->create();
    $employee = User::factory()->employee()->create(['office_id' => $office->id]);
    $kiosk = User::factory()->kiosk()->create(['office_id' => $office->id]);
    $admin = User::factory()->admin()->create(['office_id' => $office->id]);

    $ids = AdminScope::for($admin)->employeeQuery()->pluck('id')->all();

    expect($ids)->toContain($employee->id)
        ->and($ids)->not->toContain($kiosk->id)
        ->and($ids)->not->toContain($admin->id);

    $withKiosk = AdminScope::for($admin)->employeeQuery(includeKiosk: true)->pluck('id')->all();

    expect($withKiosk)->toContain($employee->id)
        ->and($withKiosk)->toContain($kiosk->id)
        ->and($withKiosk)->not->toContain($admin->id);
});
