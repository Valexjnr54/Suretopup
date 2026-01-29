<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\AdminAuthController;
use App\Http\Controllers\Api\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\Auth\ResetPasswordController;

Route::get('/', function () {
    // return view('welcome');
    return [
        'api' => config('app.name'),
    ];
});

Route::prefix('v1')->group(function () {
    Route::get('/', function () {
        return response()->json(["Backend Api is Running, Today`s date is ".date('Y-m-d H:i:s')]);
    });
    //Authentication Route
    Route::prefix('auth')->group(function () {
        Route::any('login', [AuthController::class, 'login'])->name('login');
        Route::any('register', [AuthController::class, 'register'])->name('register');
        Route::post('email-verification', [AuthController::class, 'email_verify']);
        Route::get('/check-token', [AuthController::class, 'checkToken']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('forgot-password', [ForgotPasswordController::class, 'sendOTP'])->middleware('throttle:3,1');
        Route::post('forgot-password-verify', [ForgotPasswordController::class, 'verifyOTP'])->middleware('throttle:3,1');
        Route::post('password-reset', [ResetPasswordController::class,'resetPassword'])->middleware('throttle:3,1')->name('password.reset');
        Route::post('change-password', [AuthController::class,'changePassword'])->middleware('throttle:3,1')->name('password.change');
        Route::post('resend-verification-code', [AuthController::class,'resend'])->name('resend.verification.code');

        Route::prefix('admin')->group(function () {
            Route::any('login', [AdminAuthController::class, 'login'])->name('admin.login');
        });
    });
    //Authentication Route Ends
});

require __DIR__.'/account/user.php';
require __DIR__.'/account/admin.php';