<?php

use App\Livewire\Admin\Attendances;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

afterEach(function () {
    Carbon::setTestNow();
});

it('purges old selfie photos but keeps face match data', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));

    $user = User::factory()->employee()->create();

    $attendance = Attendance::factory()->create([
        'user_id' => $user->id,
        'office_id' => $user->office_id,
        'shift_id' => $user->shift_id,
        'date' => '2026-12-20',
        'check_in_photo' => 'attendance/'.$user->id.'/in.jpg',
        'check_out_photo' => 'attendance/'.$user->id.'/out.jpg',
        'check_in_face_confidence' => 88,
        'check_out_face_confidence' => 91,
        'check_in_distance' => 12.5,
    ]);

    Storage::disk('local')->put($attendance->check_in_photo, 'in');
    Storage::disk('local')->put($attendance->check_out_photo, 'out');

    $this->artisan('attendance:purge-photos')->assertSuccessful();

    $attendance->refresh();

    expect($attendance->check_in_photo)->toBeNull()
        ->and($attendance->check_out_photo)->toBeNull()
        ->and($attendance->check_in_photo_purged_at)->not->toBeNull()
        ->and($attendance->check_out_photo_purged_at)->not->toBeNull()
        ->and($attendance->check_in_face_confidence)->toBe(88)
        ->and($attendance->check_out_face_confidence)->toBe(91)
        ->and((float) $attendance->check_in_distance)->toBe(12.5);

    Storage::disk('local')->assertMissing('attendance/'.$user->id.'/in.jpg');
    Storage::disk('local')->assertMissing('attendance/'.$user->id.'/out.jpg');
});

it('leaves recent attendance photos untouched', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));

    $user = User::factory()->employee()->create();

    $attendance = Attendance::factory()->create([
        'user_id' => $user->id,
        'office_id' => $user->office_id,
        'shift_id' => $user->shift_id,
        'date' => '2026-12-24',
        'check_in_photo' => 'attendance/'.$user->id.'/in.jpg',
    ]);

    Storage::disk('local')->put($attendance->check_in_photo, 'in');

    $this->artisan('attendance:purge-photos')->assertSuccessful();

    $attendance->refresh();

    expect($attendance->check_in_photo)->toBe('attendance/'.$user->id.'/in.jpg')
        ->and($attendance->check_in_photo_purged_at)->toBeNull()
        ->and($attendance->check_out_photo_purged_at)->toBeNull();

    Storage::disk('local')->assertExists('attendance/'.$user->id.'/in.jpg');
});

it('dry-run only counts without deleting', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));

    $user = User::factory()->employee()->create();

    $attendance = Attendance::factory()->create([
        'user_id' => $user->id,
        'office_id' => $user->office_id,
        'shift_id' => $user->shift_id,
        'date' => '2026-12-20',
        'check_in_photo' => 'attendance/'.$user->id.'/in.jpg',
    ]);

    Storage::disk('local')->put($attendance->check_in_photo, 'in');

    $this->artisan('attendance:purge-photos --dry-run')
        ->assertSuccessful()
        ->expectsOutputToContain('(dry-run)');

    $attendance->refresh();

    expect($attendance->check_in_photo)->toBe('attendance/'.$user->id.'/in.jpg')
        ->and($attendance->check_in_photo_purged_at)->toBeNull()
        ->and($attendance->check_out_photo_purged_at)->toBeNull();

    Storage::disk('local')->assertExists('attendance/'.$user->id.'/in.jpg');
});

it('is idempotent: a second run changes nothing', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));

    $user = User::factory()->employee()->create();

    $attendance = Attendance::factory()->create([
        'user_id' => $user->id,
        'office_id' => $user->office_id,
        'shift_id' => $user->shift_id,
        'date' => '2026-12-20',
        'check_in_photo' => 'attendance/'.$user->id.'/in.jpg',
    ]);

    Storage::disk('local')->put($attendance->check_in_photo, 'in');

    $this->artisan('attendance:purge-photos')->assertSuccessful();

    $first = $attendance->fresh()->check_in_photo_purged_at;

    Carbon::setTestNow(Carbon::parse('2026-12-31 12:00:00'));

    $this->artisan('attendance:purge-photos')->assertSuccessful();

    expect($attendance->fresh()->check_in_photo_purged_at->toDateTimeString())
        ->toBe($first->toDateTimeString())
        ->and($attendance->fresh()->check_out_photo_purged_at)->toBeNull();
});

it('does not delete photos outside the attendance folder', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));

    $user = User::factory()->employee()->create();

    $attendance = Attendance::factory()->create([
        'user_id' => $user->id,
        'office_id' => $user->office_id,
        'shift_id' => $user->shift_id,
        'date' => '2026-12-20',
        'check_in_photo' => 'faces/x.jpg',
        'check_out_photo' => 'attendance/'.$user->id.'/out.jpg',
    ]);

    Storage::disk('local')->put('faces/x.jpg', 'face');
    Storage::disk('local')->put('attendance/'.$user->id.'/out.jpg', 'out');

    $this->artisan('attendance:purge-photos')->assertSuccessful();

    $attendance->refresh();

    expect($attendance->check_in_photo)->toBe('faces/x.jpg')
        ->and($attendance->check_out_photo)->toBeNull()
        ->and($attendance->check_in_photo_purged_at)->toBeNull()
        ->and($attendance->check_out_photo_purged_at)->not->toBeNull();

    Storage::disk('local')->assertExists('faces/x.jpg');
    Storage::disk('local')->assertMissing('attendance/'.$user->id.'/out.jpg');
});

it('only purges the check-in side when check-out photo never existed', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));

    $admin = User::factory()->admin()->create();

    $user = User::factory()->employee()->create();

    $attendance = Attendance::factory()->create([
        'user_id' => $user->id,
        'office_id' => $user->office_id,
        'shift_id' => $user->shift_id,
        'date' => '2026-12-20',
        'check_in_photo' => 'attendance/'.$user->id.'/in.jpg',
        'check_out_photo' => null,
        'check_in_face_confidence' => 85,
        'check_out_face_confidence' => null,
    ]);

    Storage::disk('local')->put($attendance->check_in_photo, 'in');

    $this->artisan('attendance:purge-photos')->assertSuccessful();

    $attendance->refresh();

    expect($attendance->check_in_photo)->toBeNull()
        ->and($attendance->check_in_photo_purged_at)->not->toBeNull()
        ->and($attendance->check_out_photo_purged_at)->toBeNull();

    Storage::disk('local')->assertMissing('attendance/'.$user->id.'/in.jpg');

    Livewire::actingAs($admin)
        ->test(Attendances::class)
        ->set('from', '2026-12-20')
        ->set('to', '2026-12-20')
        ->assertSee('Foto masuk dihapus (retensi 7 hari)')
        ->assertDontSee('Foto pulang dihapus')
        ->assertSee('Kecocokan 85%');
});

it('shows the retention notice and face match on purged attendances', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));

    $admin = User::factory()->admin()->create();

    $purged = User::factory()->employee()->create();

    Attendance::factory()->create([
        'user_id' => $purged->id,
        'office_id' => $purged->office_id,
        'shift_id' => $purged->shift_id,
        'date' => '2026-12-30',
        'check_in_photo' => null,
        'check_in_face_confidence' => 85,
        'check_in_photo_purged_at' => now(),
    ]);

    $active = User::factory()->employee()->create();

    Attendance::factory()->create([
        'user_id' => $active->id,
        'office_id' => $active->office_id,
        'shift_id' => $active->shift_id,
        'date' => '2026-12-30',
        'check_in_photo' => 'attendance/'.$active->id.'/live.jpg',
        'check_in_face_confidence' => 90,
    ]);

    Livewire::actingAs($admin)
        ->test(Attendances::class)
        ->assertSee('Foto masuk dihapus (retensi 7 hari)')
        ->assertSee('Kecocokan 85%')
        ->assertSee('Kecocokan 90%')
        ->assertSeeHtml('photos/check-in');
});
