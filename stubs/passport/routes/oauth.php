<?php

use EQ\Laravel\Auth\Http\Controllers\OAuth\ApproveAuthorizationController;
use EQ\Laravel\Auth\Http\Controllers\OAuth\DenyAuthorizationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::post('/oauth/authorize', [ApproveAuthorizationController::class, 'approve'])
        ->name('passport.authorizations.approve');

    Route::delete('/oauth/authorize', [DenyAuthorizationController::class, 'deny'])
        ->name('passport.authorizations.deny');
});
