<?php

// app/Services/EbillsService.php

namespace App\Services;

use App\Models\ApiToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;

class EbillsService
{
    protected string $baseUrl;
    protected string $token;

    public function __construct()
    {
        $this->baseUrl = config('services.ebills.base_url');
        $this->token = ApiToken::getValid('ebills');

        if (!$this->token) {
            throw new \RuntimeException('eBills token is missing or expired.');
        }
    }

    public function balance()
    {
        return $this->get('/api/v2/balance');
    }

    // Airtime purchase
    public function buyAirtime(string $service_id, float $amount, string $phone, string $request_id): array
    {
        return $this->post('/api/v2/airtime', [
            'service_id' => $service_id,
            'amount' => $amount,
            'phone' => $phone,
            'request_id' => $request_id,
        ]);
    }

    // Data purchase
    public function buyData(string $service_id, string $variation_id, string $phone, string $request_id): array
    {
        return $this->post('/api/v2/data', [
            'service_id' => $service_id,
            'variation_id' => $variation_id,
            'phone' => $phone,
            'request_id' => $request_id,
        ]);
    }

    public function buyRechargePin(string $service_id, string $value, string $quantity, string $request_id): array
    {
        return $this->post('/api/v2/epins', [
            'service_id' => $service_id,
            'value' => $value,
            'quantity' => $quantity,
            'request_id' => $request_id,
        ]);
    }

    public function fundaccount(string $service_id, string $customer_id, string $amount, string $request_id)
    {
        return $this->post('/api/v2/betting', [
            'service_id' => $service_id,
            'customer_id' => $customer_id,
            'amount' => $amount,
            'request_id' => $request_id,
        ]);
    }

    // Cable TV subscription
    public function payCable(string $service_id, string $customer_id, string $variation_id, string $subscription_type, float $amount, string $request_id): array
    {
        return $this->post('/api/v2/tv', [
            'service_id' => $service_id,
            'customer_id' => $customer_id,
            'variation_id' => $variation_id,
            'subscription_type' => $subscription_type,
            'amount' => $amount,
            'request_id' => $request_id,
        ]);
    }

    // Electricity token
    public function payElectricity(string $service_id, string $customer_id, string $variation_id, float $amount, string $request_id): array
    {
        return $this->post('/api/v2/electricity', [
            'service_id' => $service_id,
            'customer_id' => $customer_id,
            'variation_id' => $variation_id,
            'amount' => $amount,
            'request_id' => $request_id,
        ]);
    }

    // Generic POST method with token
    protected function post(string $endpoint, array $payload): array
    {
        try {
            $response = Http::withToken($this->token)
                ->post($this->baseUrl . $endpoint, $payload)
                ->throw();

            return [
                'status' => 'success',
                'data' => $response->json(),
            ];
        } catch (RequestException $e) {
            return [
                'status' => 'error',
                'message' => $e->response?->json()['message'] ?? $e->getMessage(),
            ];
        }
    }

    protected function get(string $endpoint): array
    {
        try {
            $response = Http::withToken($this->token)
                ->get($this->baseUrl . $endpoint)
                ->throw();

            return [
                'status' => 'success',
                'data' => $response->json(),
            ];
        } catch (RequestException $e) {
            return [
                'status' => 'error',
                'message' => $e->response?->json()['message'] ?? $e->getMessage(),
            ];
        }
    }
}