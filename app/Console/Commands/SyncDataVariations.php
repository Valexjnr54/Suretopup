<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\DataVariation;
use App\Models\ApiToken; // Make sure this model exists

class SyncDataVariations extends Command
{
    protected $signature = 'sync:data-variations';
    protected $description = 'Fetch and sync data variations from Ebills Africa';

    public function handle()
    {
        $token = ApiToken::getValid('ebills');

        if (!$token) {
            $this->error('Ebills token not found or invalid.');
            return;
        }

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . ApiToken::getValid('ebills'),
            'Host' => 'ebills.africa',
        ])->get('https://ebills.africa/wp-json/api/v2/variations/data');

        if ($response->successful() && $response['code'] === 'success') {
            // $this->info('Syncing data...');
            $message = "Syncing data...";
            $success = true;

            foreach ($response['data'] as $variation) {
                $existing = DataVariation::where('variation_id', $variation['variation_id'])->first();

                $serviceId = strtolower($variation['service_id']); // ensure lowercase for config match
                $price = (float) $variation['price'];

                // get percentage from config or fallback to 'default'
                $percentageCharge = config("data_charge.$serviceId", config("data_charge.default"));
                $paymentPrice = $price + ($percentageCharge / 100 * $price);

                if (!$existing) {
                    DataVariation::create([
                        'variation_id' => $variation['variation_id'],
                        'service_name' => $variation['service_name'],
                        'service_id' => $variation['service_id'],
                        'data_plan' => $variation['data_plan'],
                        'price' => $price,
                        'percentage_charge' => $percentageCharge,
                        'payment_price' => round($paymentPrice, 2),
                        'availability' => $variation['availability'],
                    ]);
                    // ✅ Output info after creating new record
                    // $this->info("Created plan '{$variation['data_plan']}' ({$serviceId}) at ₦{$price} with {$percentageCharge}% charge.");
                    $message = "✅ Created plan '{$variation['data_plan']}' ({$serviceId}) at ₦{$price} with {$percentageCharge}% charge.";
                    $success = true;
                } else {
                    // Do not update percentage_charge or payment_price
                    $existing->update([
                        'service_name' => $variation['service_name'],
                        'service_id' => $variation['service_id'],
                        'data_plan' => $variation['data_plan'],
                        'price' => $price,
                        'availability' => $variation['availability'],
                    ]);
                }
            }

            // $this->info('Data sync complete.');
        } else {
            // $this->error('Failed to fetch data: ' . $response->body());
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
   