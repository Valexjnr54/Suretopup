<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\User\DashboardController;
use App\Http\Controllers\Api\User\DepositController;
use App\Http\Controllers\Api\User\AirtimeController;
use App\Http\Controllers\Api\User\DataController;
use App\Http\Controllers\Api\User\PrintcardController;
use App\Http\Controllers\Api\User\NinController;
use App\Http\Controllers\Api\User\CacController;
use App\Http\Controllers\Api\User\BettingController;
use App\Http\Controllers\Api\User\CableController;
use App\Http\Controllers\Api\User\ElectricityController;
use App\Http\Controllers\Api\User\TransactionController;
use App\Http\Controllers\Api\User\UserController;

Route::prefix('v1')->group(function () {
    Route::middleware(['api'])->group(function () { 
        Route::prefix('user')->middleware(['verify-token-user'])->group(function () {
            Route::get('/', function () {
                return response()->json(["Backend User Api is Running, Today`s date is ".date('Y-m-d H:i:s')]);
            });
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('stats');
            Route::post('/deposit/initalize-deposit', [DepositController::class, 'initialize'])->name('initialize-deposit');
            Route::post('/deposit/calculate-charge', [DepositController::class, 'calculateCharge'])->name('deposit.calculate-charge');
            Route::post('/deposit/reverse-charge', [DepositController::class, 'reverseCharge'])->name('deposit.reverse-charge');
            Route::get('/deposit/payment-callback', [DepositController::class, 'callback'])->name('deposit-callback');
            Route::get('/payment/webhook', [DepositController::class, 'webhook'])->name('api.payment.webhook');
            Route::post('/buy-airtime', [AirtimeController::class, 'buyAirtimeApi'])->name('buy.airtime');
            Route::post('/buy-data', [DataController::class, 'buydata'])->name('buy.data');
            Route::get('/data-plan', [DataController::class, 'index'])->name('data.plan');
            Route::post('/buy-recharge-pins', [PrintcardController::class, 'buypin'])->name('buy.recharge-pin');
            Route::post('/printcard/calculate-discount', [PrintcardController::class, 'calculateDiscount'])->name('printcard.calculate-discount');
            Route::get('/slip-type', [NinController::class, 'index'])->name('nin.slip-type');
            Route::post('/nin', [NinController::class, 'store'])->name('user.nin');
            Route::get('/cac-price', [CacController::class, 'index'])->name('user.cac-price');
            Route::post('/cac', [CacController::class, 'store'])->name('user.cac');
            Route::get('/betting-companies', [BettingController::class, 'index'])->name('user.betting-company');
            Route::post('/verify-bet-customer', [BettingController::class, 'verifyCustomer'])->name('user.verify-bet-user');
            Route::post('/fund-account', [BettingController::class, 'fundaccount'])->name('user.fund-account');
            Route::get('/cable-companies', [CableController::class, 'index'])->name('user.cable-companies');
            Route::get('/cable-variations', [CableController::class, 'cableVariations'])->name('user.cable-variations');
            Route::post('/verify-cable-customer', [CableController::class, 'verifyCustomer'])->name('user.verify-cable-user');
            Route::post('/subscribe-cable', [CableController::class, 'subscribeCable'])->name('user.subscribe-cable');
            Route::get('/power-companies', [ElectricityController::class, 'index'])->name('user.power-companies');
            Route::post('/verify-electricity-customer', [ElectricityController::class, 'verifyCustomer'])->name('user.verify-electricity-customer');
            Route::post('/purchase-electricity', [ElectricityController::class, 'purchaseElectricity'])->name('user.purchase-electricity');
            Route::get('/transactions', [TransactionController::class, 'index'])->name('user.transactions');
            Route::get('/single-transaction', [TransactionController::class, 'single'])->name('user.single-transaction');
            Route::get('/profile', [UserController::class, 'index'])->name('user.profile');
            Route::post('/update-profile', [UserController::class, 'update'])->name('user.update-profile');
            Route::post('/change-password', [UserController::class, 'updatePassword'])->name('user.change-password');
            Route::post('/change-pin', [UserController::class, 'updatePin'])->name('user.change-pin');
        });
        
    });
});