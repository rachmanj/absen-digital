<?php

use App\Http\Controllers\FingerprintPunchController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:30,1')->post('fingerprint/punch', FingerprintPunchController::class);
