<?php

use App\Livewire\Admin\Attendances;
use App\Livewire\Admin\Employees;
use App\Livewire\Admin\Offices;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Shifts;
use App\Models\Attendance;
use App\Models\AttendanceCode;
use App\Models\Office;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\HolidayCalendarSeeder;
use Database\Seeders\MatrixRuleSeeder;
use Database\Seeders\SiteSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([
        SiteSeeder::class,
        MatrixRuleSeeder::class,
        HolidayCalendarSeeder::class,
    ]);

    $this->ho = Office::factory()->create(['name' => 'Kantor Pusat', 'site_code' => 'HO']);
    $this->bo = Office::factory()->create(['name' => 'Kantor Cabang BO', 'site_code' => 'BO']);
    $this->aps = Office::factory()->create(['name' => 'Kantor APS', 'site_code' => 'APS']);

    $this->empHo = User::factory()->employee()->create(['name' => 'Karyawan HO', 'office_id' => $this->ho->id]);
    $this->empBo = User::factory()->employee()->create(['name' => 'Karyawan BO', 'office_id' => $this->bo->id]);
    $this->empAps = User::factory()->employee()->create(['name' => 'Karyawan APS', 'office_id' => $this->aps->id]);

    $this->adminHo = User::factory()->admin()->create(['office_id' => $this->ho->id]);
    $this->adminBo = User::factory()->admin()->create(['office_id' => $this->bo->id]);
});

it('admin BO melihat hanya karyawan kantor BO', function () {
    Attendance::factory()->create([
        'user_id' => $this->empBo->id,
        'office_id' => $this->bo->id,
        'shift_id' => $this->empBo->shift_id,
        'date' => '2026-12-16',
        'check_in_at' => '2026-12-16 08:00:00',
    ]);
    Attendance::factory()->create([
        'user_id' => $this->empHo->id,
        'office_id' => $this->ho->id,
        'shift_id' => $this->empHo->shift_id,
        'date' => '2026-12-16',
        'check_in_at' => '2026-12-16 08:00:00',
    ]);
    AttendanceCode::query()->create([
        'user_id' => $this->empBo->id,
        'work_date' => '2026-12-17',
        'day_type' => 'workday',
        'auto_code' => '1901',
        'final_code' => '1901',
    ]);
    AttendanceCode::query()->create([
        'user_id' => $this->empHo->id,
        'work_date' => '2026-12-17',
        'day_type' => 'workday',
        'auto_code' => '1901',
        'final_code' => '1901',
    ]);

    Livewire::actingAs($this->adminBo)
        ->test(Employees::class)
        ->assertSee('Karyawan BO')
        ->assertDontSee('Karyawan HO')
        ->assertDontSee('Karyawan APS');

    Livewire::actingAs($this->adminBo)
        ->test(Attendances::class)
        ->set('from', '2026-12-16')
        ->set('to', '2026-12-17')
        ->assertSee('Karyawan BO')
        ->assertDontSee('Karyawan HO')
        ->assertDontSee('Karyawan APS');
});

it('admin HO melihat karyawan semua kantor', function () {
    Attendance::factory()->create([
        'user_id' => $this->empBo->id,
        'office_id' => $this->bo->id,
        'shift_id' => $this->empBo->shift_id,
        'date' => '2026-12-16',
        'check_in_at' => '2026-12-16 08:00:00',
    ]);
    Attendance::factory()->create([
        'user_id' => $this->empHo->id,
        'office_id' => $this->ho->id,
        'shift_id' => $this->empHo->shift_id,
        'date' => '2026-12-16',
        'check_in_at' => '2026-12-16 08:00:00',
    ]);
    Attendance::factory()->create([
        'user_id' => $this->empAps->id,
        'office_id' => $this->aps->id,
        'shift_id' => $this->empAps->shift_id,
        'date' => '2026-12-16',
        'check_in_at' => '2026-12-16 08:00:00',
    ]);

    Livewire::actingAs($this->adminHo)
        ->test(Employees::class)
        ->assertSee('Karyawan HO')
        ->assertSee('Karyawan BO')
        ->assertSee('Karyawan APS');

    Livewire::actingAs($this->adminHo)
        ->test(Attendances::class)
        ->set('from', '2026-12-16')
        ->set('to', '2026-12-16')
        ->assertSee('Karyawan HO')
        ->assertSee('Karyawan BO')
        ->assertSee('Karyawan APS');
});

it('admin BO ditolak membuka kiosk kantor lain', function () {
    $this->actingAs($this->adminBo)->get(route('admin.kiosk', $this->ho))->assertForbidden();
    $this->actingAs($this->adminBo)->get(route('admin.kiosk', $this->bo))->assertOk();
});

it('admin BO tidak bisa menyimpan karyawan di kantor lain', function () {
    Livewire::actingAs($this->adminBo)
        ->test(Employees::class)
        ->call('create')
        ->set('name', 'Karyawan Baru')
        ->set('email', 'baru@contoh.test')
        ->set('password', 'password123')
        ->set('employee_code', 'EMP999')
        ->set('office_id', (string) $this->ho->id)
        ->set('shift_id', (string) $this->empBo->shift_id)
        ->call('save')
        ->assertHasErrors('office_id');

    expect(User::query()->where('email', 'baru@contoh.test')->exists())->toBeFalse();

    Livewire::actingAs($this->adminBo)
        ->test(Employees::class)
        ->call('create')
        ->set('name', 'Karyawan Baru')
        ->set('email', 'baru@contoh.test')
        ->set('password', 'password123')
        ->set('employee_code', 'EMP999')
        ->set('office_id', (string) $this->bo->id)
        ->set('shift_id', (string) $this->empBo->shift_id)
        ->call('save')
        ->assertHasNoErrors();

    $new = User::query()->where('email', 'baru@contoh.test')->first();

    expect($new)->not->toBeNull()
        ->and($new->office_id)->toBe($this->bo->id);
});

it('admin tanpa kantor melihat daftar kosong dan pesan', function () {
    $adminNone = User::factory()->admin()->create(['office_id' => null]);

    Attendance::factory()->create([
        'user_id' => $this->empBo->id,
        'office_id' => $this->bo->id,
        'shift_id' => $this->empBo->shift_id,
        'date' => '2026-12-16',
        'check_in_at' => '2026-12-16 08:00:00',
    ]);
    Attendance::factory()->create([
        'user_id' => $this->empHo->id,
        'office_id' => $this->ho->id,
        'shift_id' => $this->empHo->shift_id,
        'date' => '2026-12-16',
        'check_in_at' => '2026-12-16 08:00:00',
    ]);

    Livewire::actingAs($adminNone)
        ->test(Employees::class)
        ->assertDontSee('Karyawan HO')
        ->assertDontSee('Karyawan BO')
        ->assertDontSee('Karyawan APS')
        ->assertSee('Akun admin belum dihubungkan ke kantor');

    Livewire::actingAs($adminNone)
        ->test(Attendances::class)
        ->set('from', '2026-12-16')
        ->set('to', '2026-12-16')
        ->assertDontSee('Karyawan HO')
        ->assertDontSee('Karyawan BO')
        ->assertSee('Akun admin belum dihubungkan ke kantor');

    $this->actingAs($adminNone)->get(route('admin.kiosk', $this->ho))->assertForbidden();
    $this->actingAs($adminNone)->get(route('admin.kiosk', $this->bo))->assertForbidden();
});

it('foto absensi di luar scope ditolak', function () {
    Storage::fake('local');

    $attHo = Attendance::factory()->create([
        'user_id' => $this->empHo->id,
        'office_id' => $this->ho->id,
        'shift_id' => $this->empHo->shift_id,
        'date' => '2026-12-16',
        'check_in_photo' => 'photos/ho.jpg',
    ]);
    Storage::disk('local')->put('photos/ho.jpg', 'ho');

    $attBo = Attendance::factory()->create([
        'user_id' => $this->empBo->id,
        'office_id' => $this->bo->id,
        'shift_id' => $this->empBo->shift_id,
        'date' => '2026-12-16',
        'check_in_photo' => 'photos/bo.jpg',
    ]);
    Storage::disk('local')->put('photos/bo.jpg', 'bo');

    $this->actingAs($this->adminBo)->get(route('admin.attendances.photo', [$attHo, 'check-in']))->assertForbidden();
    $this->actingAs($this->adminBo)->get(route('admin.attendances.photo', [$attBo, 'check-in']))->assertOk();
    $this->actingAs($this->adminHo)->get(route('admin.attendances.photo', [$attHo, 'check-in']))->assertOk();
    $this->actingAs($this->adminHo)->get(route('admin.attendances.photo', [$attBo, 'check-in']))->assertOk();
});

it('admin project tidak bisa mengubah kantor, shift, atau pengaturan', function () {
    Livewire::actingAs($this->adminBo)->test(Offices::class)->call('create')->assertForbidden();
    Livewire::actingAs($this->adminBo)->test(Offices::class)->call('save')->assertForbidden();
    Livewire::actingAs($this->adminBo)->test(Offices::class)->call('delete', $this->bo->id)->assertForbidden();

    Livewire::actingAs($this->adminBo)->test(Shifts::class)->call('create')->assertForbidden();

    Livewire::actingAs($this->adminBo)->test(Settings::class)->set('allowReattendance', true)->assertForbidden();
    expect(Setting::enabled(Setting::ALLOW_REATTENDANCE))->toBeFalse();

    Livewire::actingAs($this->adminHo)->test(Settings::class)->set('allowReattendance', true);

    expect(Setting::enabled(Setting::ALLOW_REATTENDANCE))->toBeTrue();
});

it('regresi: admin HO tetap melihat semua dan rute karyawan tetap', function () {
    $this->actingAs($this->adminHo)->get(route('admin.attendances'))->assertOk();
    $this->actingAs($this->adminHo)->get(route('admin.employees'))->assertOk();

    $this->actingAs($this->empBo)->get(route('attendance.check-in'))->assertOk();

    $this->actingAs($this->adminBo)->get(route('attendance.check-in'))->assertForbidden();
});

it('menolak openOverride di luar scope', function () {
    AttendanceCode::query()->create([
        'user_id' => $this->empHo->id,
        'work_date' => '2026-12-16',
        'day_type' => 'workday',
        'auto_code' => 'HO2',
        'final_code' => 'HO2',
    ]);

    Livewire::actingAs($this->adminBo)
        ->test(Attendances::class)
        ->call('openOverride', $this->empHo->id, '2026-12-16')
        ->assertNotFound();
});
