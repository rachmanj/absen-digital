<?php

use App\Models\Attendance;
use App\Models\User;
use App\Services\LocationAnomalyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('flags accuracy below 5 meters as too perfect', function () {
    $user = User::factory()->employee()->create();

    $flags = app(LocationAnomalyService::class)->flags($user, -6.2, 106.816666, 2);

    expect($flags)->toContain('accuracy_too_perfect');
});

it('flags repeated coordinates from the last attendance', function () {
    $user = User::factory()->employee()->create();

    Attendance::factory()->create([
        'user_id' => $user->id,
        'office_id' => $user->office_id,
        'shift_id' => $user->shift_id,
        'check_in_lat' => -6.2000000,
        'check_in_lng' => 106.8166660,
    ]);

    $flags = app(LocationAnomalyService::class)->flags($user, -6.2000000, 106.8166660, 20);

    expect($flags)->toContain('coords_repeat');
});
