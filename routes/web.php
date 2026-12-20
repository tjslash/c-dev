<?php

use App\Http\Controllers\Auth\CrmAuthenticationController;
use Illuminate\Support\Facades\Route;

Route::get('auth/crm', [CrmAuthenticationController::class, 'start'])
    ->name('auth.crm.start');

Route::post('auth/crm/callback', [CrmAuthenticationController::class, 'callback'])
    ->middleware('throttle:10,1')
    ->name('auth.crm.callback');
