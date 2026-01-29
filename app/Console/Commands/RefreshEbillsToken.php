<?php

namespace App\Console\Commands;

use App\Models\ApiToken;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class RefreshEbillsToken extends Command
{
    protected $signature = 'make:refresh-token';
    protected $description = 'Refresh the eBills API token every 7 days';

    public function handle()
    {
        $response = Http::post(config('services.ebills.auth_url'), [
            'username' => config('services.ebills.username'),
            'password' => config('services.ebills.password'),
        ]);

        $message = '';
        $success = false;

        if ($response->successful() && isset($response['token'])) {
            ApiToken::updateToken('ebills', $response['token'], 7);
            $message = '✅ eBills token refreshed successfully.';
            $success = true;
        } else {
            $message = '❌ Failed to refresh eBills token: ' . $response->body();
            $success = false;
        }

        // Handle output based on context
        if ($this->output) {
            // Running in console
            $success ? $this->info($message) : $this->error($message);
        } else {
            // Running in web context
            return $message;
        }

        return $success ? 0 : 1;
    }
}