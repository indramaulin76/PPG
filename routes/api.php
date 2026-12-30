<?php

use App\Http\Controllers\RfidDeviceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['rfid.device', 'throttle:120,1'])
    ->post('/rfid/scan', [RfidDeviceController::class, 'scan'])
    ->name('api.rfid.scan');
