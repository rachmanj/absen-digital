<?php

use App\Livewire\Admin\Devices;
use App\Models\FingerprintDevice;
use App\Models\Office;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(SiteSeeder::class);
});

it('admin HO membuka halaman perangkat dan melihat daftar', function () {
    $admin = User::factory()->admin()->create();

    FingerprintDevice::query()->create([
        'name' => 'Reader HO',
        'office_id' => $admin->office_id,
        'serial_no' => 'SR-HO-1',
        'token_hash' => null,
    ]);

    Livewire::actingAs($admin)
        ->test(Devices::class)
        ->assertOk()
        ->assertSee('Reader HO')
        ->assertSee('SR-HO-1');

    $this->actingAs($admin)->get(route('admin.devices'))->assertOk();
});

it('membuat perangkat lewat komponen', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(Devices::class)
        ->call('create')
        ->set('name', 'Reader Baru')
        ->set('office_id', (string) $admin->office_id)
        ->set('serial_no', 'SR-BARU-1')
        ->call('save')
        ->assertHasNoErrors();

    $device = FingerprintDevice::query()->where('serial_no', 'SR-BARU-1')->first();

    expect($device)->not->toBeNull()
        ->and($device->name)->toBe('Reader Baru')
        ->and($device->office_id)->toBe($admin->office_id)
        ->and($device->token_hash)->toBeNull();
});

it('menerbitkan token sekali dan menyimpan hash', function () {
    $admin = User::factory()->admin()->create();

    $device = FingerprintDevice::query()->create([
        'name' => 'Reader Token',
        'office_id' => $admin->office_id,
        'serial_no' => 'SR-TOKEN-1',
        'token_hash' => null,
    ]);

    $component = Livewire::actingAs($admin)->test(Devices::class);
    $component->call('issueToken', $device->id);

    $issued = $component->get('issuedToken');

    expect($issued)->toBeString()
        ->and(strlen($issued))->toBeGreaterThanOrEqual(32);

    expect(FingerprintDevice::query()->find($device->id)->token_hash)
        ->toBe(hash('sha256', $issued));

    $component->call('dismissToken');

    expect($component->get('issuedToken'))->toBeNull();
});

it('admin project hanya bisa melihat dan tidak bisa menulis', function () {
    $ho = Office::factory()->create(['name' => 'Kantor Pusat', 'site_code' => 'HO']);
    $bo = Office::factory()->create(['name' => 'Kantor Cabang', 'site_code' => 'BO']);

    $adminBo = User::factory()->admin()->create(['office_id' => $bo->id]);

    FingerprintDevice::query()->create([
        'name' => 'Reader HO',
        'office_id' => $ho->id,
        'serial_no' => 'SR-HO-1',
        'token_hash' => null,
    ]);

    $this->actingAs($adminBo)->get(route('admin.devices'))
        ->assertOk()
        ->assertSee('Hanya lihat');

    Livewire::actingAs($adminBo)
        ->test(Devices::class)
        ->assertDontSee('Reader HO');

    Livewire::actingAs($adminBo)
        ->test(Devices::class)
        ->call('create')
        ->assertForbidden();
});

it('toggleActive membalik is_active', function () {
    $admin = User::factory()->admin()->create();

    $device = FingerprintDevice::query()->create([
        'name' => 'Reader Toggle',
        'office_id' => $admin->office_id,
        'serial_no' => 'SR-TOGGLE-1',
        'is_active' => true,
        'token_hash' => null,
    ]);

    Livewire::actingAs($admin)
        ->test(Devices::class)
        ->call('toggleActive', $device->id);

    expect(FingerprintDevice::query()->find($device->id)->is_active)->toBeFalse();

    Livewire::actingAs($admin)
        ->test(Devices::class)
        ->call('toggleActive', $device->id);

    expect(FingerprintDevice::query()->find($device->id)->is_active)->toBeTrue();
});
