<?php

use EQ\Laravel\Auth\Http\Controllers\Auth\AuthenticatedApiController;
use Illuminate\Support\Facades\Route;

Route::post('/logout', [AuthenticatedApiController::class, 'destroy'])
    ->middleware('auth:api')
    ->name('api.logout');
