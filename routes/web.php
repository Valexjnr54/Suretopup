<?php

use Illuminate\Support\Facades\Route;
use App\Console\Commands\RefreshEbillsToken;
use App\Console\Commands\SyncDataVariations;

Route::get('/', function () {
    // return view('welcome');
    return [
        'api' => config('app.name'),
    ];
});

Route::get('/refresh-ebill-token', function() {
    try {
        $command = new RefreshEbillsToken();
        $result = $command->handle();
        
        // $result will contain the message string when called from web
        return response($result, str_starts_with($result, '✅') ? 200 : 500);
    } catch (\Exception $e) {
        return response('❌ Error: ' . $e->getMessage(), 500);
    }
});

Route::get('/sync-data', function() {
    try {
        $command = new SyncDataVariations();
        $result = $command->handle();
        
        // $result will contain the message string when called from web
        return response($result, str_starts_with($result, '✅') ? 200 : 500);
    } catch (\Exception $e) {
        return response('❌ Error: ' . $e->getMessage(), 500);
    }
});

Route::get('/sync-cable', function() {
    try {
        $command = new SyncCableVariations();
        $result = $command->handle();
        
        // $result will contain the message string when called from web
        return response($result, str_starts_with($result, '✅') ? 200 : 500);
    } catch (\Exception $e) {
        return response('❌ Error: ' . $e->getMessage(), 500);
    }
});