<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\ServiceController;
use App\Http\Controllers\Api\Admin\TransactionController;
use App\Http\Controllers\Api\Admin\SlipTypeController;
use App\Http\Controllers\Api\Admin\OtherServicesController;
use App\Http\Controllers\Api\Admin\CacSubmissionController;
use App\Http\Controllers\Api\Admin\NinSubmissionController;
use App\Http\Controllers\Api\Admin\ServiceAvailabilityController;

Route::prefix('v1')->group(function () {
    Route::group(['middleware' => ['auth:admin']], function () {
        Route::prefix('admin')->group(function () {
            Route::get('/', function () {
                return response()->json(["Backend User Api is Running, Today`s date is ".date('Y-m-d H:i:s')]);
            });
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
            Route::get('/users', [UserController::class, 'index'])->name('admin.user-list');
            Route::post('/users/ban', [UserController::class, 'ban'])->name('admin.user-ban');
            Route::post('/users/unban', [UserController::class, 'unban'])->name('admin.user-unban');
            Route::delete('/users/delete', [UserController::class, 'destroy'])->name('admin.user-delete');
            Route::prefix('bulk-email')->group(function () {
                Route::post('/send', [UserController::class, 'sendBulkEmail']);
                Route::post('/queue', [UserController::class, 'queueBulkEmail']);
                Route::get('/stats', [UserController::class, 'getEmailStats']);
                Route::post('/preview', [UserController::class, 'previewEmail']);
            });
            Route::post('/users/send-email', [UserController::class, 'sendEmailToUser'])->name('admin.user-send-email');
            Route::post('credit-debit-user', [UserController::class, 'credit_debit']);
            Route::prefix('data-variation')->group(function () {
                Route::get('/', [ServiceController::class, 'data_variations']);
                Route::get('/single-data-variation', [ServiceController::class, 'single_data_variation']);
                Route::put('/update-data-variation', [ServiceController::class, 'update_data_variation']);
                Route::get('/data-variation-provider', [ServiceController::class, 'data_variation_by_provider']);
                Route::post('/data-variation-bulk-update', [ServiceController::class, 'bulk_update_data_variation']);
            });

            Route::prefix('cable-variation')->group(function () {
                Route::get('/', [ServiceController::class, 'cable_variations']);
                Route::get('/single-cable-variation', [ServiceController::class, 'single_cable_variation']);
                Route::put('/update-cable-variation', [ServiceController::class, 'update_cable_variation']);
                Route::get('/cable-variation-provider', [ServiceController::class, 'cable_variation_by_provider']);
                Route::post('/cable-variation-bulk-update', [ServiceController::class, 'bulk_update_cable_variation']);
            });
            Route::get('/transactions', [TransactionController::class, 'index']);
            Route::prefix('slip-types')->group(function () {
                Route::get('/', [SlipTypeController::class, 'index']);
                Route::post('/create-slip-type', [SlipTypeController::class, 'storeOrUpdate']);
                Route::put('/update-slip-type/{id}', [SlipTypeController::class, 'update']);
                Route::get('/{id}', [SlipTypeController::class, 'show']);
                Route::delete('/delete-slip-type/{id}', [SlipTypeController::class, 'destroy']);
                Route::post('/store-update', [SlipTypeController::class, 'storeOrUpdate']);
            });
            Route::prefix('/other-services')->group(function () {
                Route::get('/', [OtherServicesController::class, 'index']);
                Route::put('/update-status', [OtherServicesController::class, 'update']);
                Route::delete('/delete-record', [OtherServicesController::class, 'delete']);
                Route::post('/upload-slip', [OtherServicesController::class, 'upload']);
                Route::put('/update-prices', [OtherServicesController::class, 'priceupd']);
            });
            Route::prefix('cacs')->group(function () {
                Route::get('/', [CacSubmissionController::class, 'index'])->name('admin.cac-submissions');
                Route::get('/{id}', [CacSubmissionController::class, 'show'])->name('admin.cac-submission-show');
                Route::delete('/{id}', [CacSubmissionController::class, 'destroy'])->name('admin.cac-submission-delete');
            });
            Route::prefix('nins')->group(function () {
                Route::get('/', [NinSubmissionController::class, 'index'])->name('admin.nin-submissions');
                Route::get('/{id}', [NinSubmissionController::class, 'show'])->name('admin.nin-submission-show');
                Route::delete('/{id}', [NinSubmissionController::class, 'destroy'])->name('admin.nin-submission-delete');
            });
            Route::prefix('service-availability')->group(function () {
                Route::get('/', [ServiceAvailabilityController::class, 'index'])->name('admin.service-availability-list');
                Route::get('/show', [ServiceAvailabilityController::class, 'show'])->name('admin.service-availability-show');
                Route::post('/enable', [ServiceAvailabilityController::class, 'enable'])->name('admin.service-enable');
                Route::post('/disable', [ServiceAvailabilityController::class, 'disable'])->name('admin.service-disable');
                Route::put('/update', [ServiceAvailabilityController::class, 'update'])->name('admin.service-availability-update');
                Route::post('/bulk-update', [ServiceAvailabilityController::class, 'bulkUpdate'])->name('admin.service-availability-bulk-update');
            });
        });
    });
});