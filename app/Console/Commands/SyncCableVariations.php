<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\CableVariation;
use App\Models\ApiToken; 

class SyncCableVariations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:cable-variations';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch and sync cable variations from Ebills Africa';

    /**
     * Execute the console command.
     */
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
        ])->get('https://ebills.africa/wp-json/api/v2/variations/tv');

        if ($response->successful() && $response['code'] === 'success') {
            $this->info('Syncing data...');

            foreach ($response['data'] as $variation) {
                $existing = CableVariation::where('variation_id', $variation['variation_id'])->first();

                $serviceId = strtolower($variation['service_id']); // ensure lowercase for config match
                $price = (float) $variation['price'];

                // get percentage from config or fallback to 'default'
                $percentageCharge = config("cable_charge.$serviceId", config("cable_charge.default"));
                $paymentPrice = $price + ($percentageCharge / 100 * $price);

                if (!$existing) {
                    CableVariation::create([
                        'variation_id' => $variation['variation_id'],
                        'service_name' => $variation['service_name'],
                        'service_id' => $variation['service_id'],
                        'package_bouquet' => $variation['package_bouquet'],
                        'price' => $price,
                        'percentage_charge' => $percentageCharge,
                        'payment_price' => round($paymentPrice, 2),
                        'availability' => $variation['availability'],
                    ]);
                    // ✅ Output info after creating new record
                    $this->info("Created plan '{$variation['package_bouquet']}' ({$serviceId}) at ₦{$price} with {$percentageCharge}% charge.");
                } else {
                    // Do not update percentage_charge or payment_price
                    $existing->update([
                        'service_name' => $variation['service_name'],
                        'service_id' => $variation['service_id'],
                        'package_bouquet' => $variation['package_bouquet'],
                        'price' => $price,
                        'availability' => $variation['availability'],
                    ]);
                }
            }

            $this->info('Cable sync complete.');
        } else {
            $this->error('Failed to fetch cable: ' . $response->body());
        }
    }
}
