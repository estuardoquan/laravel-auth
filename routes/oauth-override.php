<?php

use EQ\Laravel\Auth\Http\Controllers\OAuth\ApproveAuthorizationController;
use EQ\Laravel\Auth\Http\Controllers\OAuth\DenyAuthorizationController;
use Illuminate\Support\Facades\Route;

$guard = config('passport.guard', null);

Route::middleware(['web', $guard ? 'auth:'.$guard : 'auth'])->group(function () {
    Route::post('/authorize', [ApproveAuthorizationController::class, 'approve'])
        ->name('authorizations.approve');

    Route::delete('/authorize', [DenyAuthorizationController::class, 'deny'])
        ->name('authorizations.deny');
});
