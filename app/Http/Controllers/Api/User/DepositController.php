<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Transaction;
use Illuminate\Support\Facades\Mail;
use App\Mail\DepositSuccessful;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DepositController extends Controller
{
    public function initialize(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'amount' => 'required|numeric|min:100', // Minimum amount validation
                'percentage' => 'required|numeric',
                'percentage_charge' => 'required|numeric',
                'flat_fee' => 'required|numeric',
                'service_charge' =>'required|numeric',
                'total_to_pay' => 'required|numeric',
            ]);

            $response = Http::withToken(config('services.paystack.secretKey'))->post(
                config('services.paystack.paymentUrl') . '/transaction/initialize',
                [
                    'email' => $request->email,
                    'amount' => $request->total_to_pay * 100,
                    'callback_url' => config('services.paystack.callbackUrl'),
                    'metadata' => [
                        'user_id' => Auth::id(),
                        'custom_data' => $request->custom_data ?? null,
                        'amount' => $request->amount,
                        'percentage' => $request->percentage,
                        'percentage_charge' => $request->percentage_charge,
                        'flat_fee' => $request->flat_fee,
                        'service_charge' => $request->service_charge,
                        'total_to_pay' => $request->total_to_pay,
                    ]
                ]
            );

            if ($response->successful()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Payment initialized successfully',
                    'data' => [
                        'authorization_url' => $response['data']['authorization_url'],
                        'access_code' => $response['data']['access_code'],
                        'reference' => $response['data']['reference']
                    ]
                ], 200);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Unable to initiate payment',
                'error' => $response->json()
            ], 400);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Server error',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Calculate service charges for a given amount.
     *
     * @param float $amount
     * @return array
     */
    private function calculateServiceCharge(float $amount): array
    {
        $percentage = (float) env('DEPOSIT_PERCENTAGE', 1.5);
        $flatFee = (float) env('DEPOSIT_FLAT_FEE', 35);

        $percentageCharge = round($amount * ($percentage / 100), 2);
        $serviceCharge = round($percentageCharge + $flatFee, 2);
        $totalToPay = round($amount + $serviceCharge, 2);

        return [
            'amount' => $amount,
            'percentage' => $percentage,
            'percentage_charge' => $percentageCharge,
            'flat_fee' => $flatFee,
            'service_charge' => $serviceCharge,
            'total_to_pay' => $totalToPay,
        ];
    }
    
    private function reverseServiceCharge(float $amount): array
    {
        $percentage = (float) env('DEPOSIT_PERCENTAGE', 1.5);
        $flatFee = (float) env('DEPOSIT_FLAT_FEE', 35);

        $percentageCharge = round($amount * ($percentage / 100), 2);
        $serviceCharge = round($percentageCharge + $flatFee, 2);
        $totalPaid = round($amount - $serviceCharge, 2);

        return [
            'amount' => $amount,
            'percentage' => $percentage,
            'percentage_charge' => $percentageCharge,
            'flat_fee' => $flatFee,
            'service_charge' => $serviceCharge,
            'total_paid' => $totalPaid,
        ];
    }

    /**
     * Public endpoint to calculate deposit service charges.
     */
    public function calculateCharge(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1'
        ]);

        $amount = (float) $request->amount;
        $result = $this->calculateServiceCharge($amount);

        return response()->json(['status' => 'success', 'data' => $result], 200);
    }

    public function callback(Request $request)
    {
        try {
            $request->validate([
                'reference' => 'required|string'
            ]);

            $reference = $request->query('reference');

            $verify = Http::withToken(config('services.paystack.secretKey'))->get(
                config('services.paystack.paymentUrl') . '/transaction/verify/' . $reference
            );

            if (!$verify->successful()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unable to verify payment',
                    'error' => $verify->json()
                ], 400);
            }

            $verificationData = $verify->json();
            
            // dd($verificationData);

            if ($verificationData['data']['status'] === 'success') {
                $amount = $verificationData['data']['metadata']['amount'] ;
                $email = $verificationData['data']['customer']['email'];
                $ref = $verificationData['data']['reference'];

                // Find user
                $user = User::where('email', $email)->first();

                if (!$user) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'User not found'
                    ], 404);
                }

                // Prevent duplicate processing: check if a transaction with same userid+ref exists
                $existing = Transaction::where('userid', $user->id)->where('ref', $ref)->first();
                if ($existing) {
                    Log::info("Duplicate deposit callback ignored for user {$user->id} ref {$ref}");
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Transaction already processed',
                        'data' => ['transaction' => $existing]
                    ], 200);
                }
                
                // dd($amount);
                
                // Perform balance update and transaction creation atomically with row locking
                $result = DB::transaction(function () use ($user, $amount, $ref) {
                    // lock user row to avoid race conditions
                    $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();

                    // Double-check transaction uniqueness inside transaction
                    $existsInside = Transaction::where('userid', $lockedUser->id)->where('ref', $ref)->exists();
                    if ($existsInside) {
                        return ['existing' => Transaction::where('userid', $lockedUser->id)->where('ref', $ref)->first(), 'user' => $lockedUser];
                    }

                    $lockedUser->balance += $amount;
                    $lockedUser->save();

                    $transaction = Transaction::create([
                        'userid' => $lockedUser->id,
                        'service' => 'Deposit',
                        'type' => 'Credit',
                        'amount' => $amount,
                        'ref' => $ref,
                        'date' => now()->format('Y-m-d'),
                        'status' => 'Completed',
                        'info' => 'Wallet account - Paystack deposit'
                    ]);

                    return ['transaction' => $transaction, 'user' => $lockedUser];
                });

                if (isset($result['existing'])) {
                    Log::info("Duplicate deposit handled inside transaction for user {$user->id} ref {$ref}");
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Transaction already processed',
                        'data' => ['transaction' => $result['existing']]
                    ], 200);
                }

                $transaction = $result['transaction'];
                $lockedUser = $result['user'];

                // Send email notification
                $date = now()->format('F jS, Y'); // Format date properly
                Mail::to($lockedUser->email)->send(new DepositSuccessful($lockedUser, $transaction, $amount, $ref, $date));

                return response()->json([
                    'status' => 'success',
                    'message' => 'Payment successful',
                    'data' => [
                        'transaction' => $transaction,
                        'user' => [
                            'id' => $lockedUser->id,
                            'fullname' => $lockedUser->firstname .' '. $lockedUser->lastname,
                            'email' => $lockedUser->email,
                            'new_balance' => $lockedUser->balance
                        ]
                    ]
                ], 200);
            }

            return response()->json([
                'status' => 'failed',
                'message' => 'Payment failed or pending',
                'data' => $verificationData['data']
            ], 400);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Server error during payment processing',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    // public function webhook(Request $request)
    // {
    //     // Verify this is a legitimate Paystack webhook
    //     $input = $request->all();
    //     $paystackSignature = $request->header('x-paystack-signature');
        
    //     dd([$paystackSignature, config('services.paystack.secretKey')]);
        
    //     // Verify signature (important for security)
    //     $computedSignature = hash_hmac('sha512', json_encode($input), config('services.paystack.secretKey'));
        
    //     if ($paystackSignature !== $computedSignature) {
    //         return response()->json(['status' => 'error', 'message' => 'Invalid signature'], 403);
    //     }

    //     $event = $input['event'];
    //     $data = $input['data'];

    //     if ($event === 'charge.success') {
    //         return $this->handleSuccessfulPayment($data);
    //     }

    //     return response()->json(['status' => 'success', 'message' => 'Webhook received']);
    // }
    
    // public function webhook(Request $request)
    // {
    //     // Get raw body (IMPORTANT)
    //     $payload = $request->getContent();
    
    //     // Get Paystack signature
    //     $signature = $request->header('x-paystack-signature');
    
    //     // Compute hash
    //     $computed = hash_hmac(
    //         'sha512',
    //         $payload,
    //         config('services.paystack.secretKey') // ensure correct key name
    //     );
    
    //     // Compare signatures
    //     if (!hash_equals($computed, $signature)) {
    //         return response()->json(['message' => 'Invalid signature'], 403);
    //     }
        
    //     dd("Good to Go");
    
    //     // Now it is safe to parse JSON
    //     $event = json_decode($payload, true);
    
    //     if ($event['event'] === 'charge.success') {
    //         return $this->handleSuccessfulPayment($event['data']);
    //     }
    
    //     return response()->json(['message' => 'Webhook received'], 200);
    // }
    
    public function webhook(Request $request)
{
    $payload = $request->getContent(); // RAW BODY
    $signature = $request->header('x-paystack-signature');

    if (!$signature) {
        return response()->json(['error' => 'No signature header'], 400);
    }

    $computed = hash_hmac(
        'sha512',
        $payload,
        env('PAYSTACK_SECRET_KEY')
    );

    if (!hash_equals($computed, $signature)) {
        return response()->json(['error' => 'Invalid signature'], 403);
    }

    $event = json_decode($payload, true);

    // process event...
    return response()->json(['status' => 'ok']);
}



    private function handleSuccessfulPayment($paymentData)
    {
        $amount = $paymentData['amount'] / 100;
        $email = $paymentData['customer']['email'];
        $ref = $paymentData['reference'];

        $user = User::where('email', $email)->first();
        
        if (!$user) {
            Log::error("User not found for email: $email");
            return response()->json(['status' => 'error', 'message' => 'User not found'], 404);
        }

        // Prevent duplicate processing
        $existing = Transaction::where('userid', $user->id)->where('ref', $ref)->first();
        if ($existing) {
            Log::info("Duplicate webhook ignored for user {$user->id} ref {$ref}");
            return response()->json(['status' => 'success', 'message' => 'Transaction already processed']);
        }

        $result = DB::transaction(function () use ($user, $amount, $ref) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();

            $existsInside = Transaction::where('userid', $lockedUser->id)->where('ref', $ref)->exists();
            if ($existsInside) {
                return ['existing' => Transaction::where('userid', $lockedUser->id)->where('ref', $ref)->first(), 'user' => $lockedUser];
            }

            $lockedUser->balance += $amount;
            $lockedUser->save();

            $transaction = Transaction::create([
                'userid' => $lockedUser->id,
                'service' => 'Deposit',
                'type' => 'Credit',
                'amount' => $amount,
                'ref' => $ref,
                'date' => now()->format('Y-m-d'),
                'status' => 'Completed',
                'info' => 'Wallet account - Paystack deposit'
            ]);

            return ['transaction' => $transaction, 'user' => $lockedUser];
        });

        if (isset($result['existing'])) {
            Log::info("Duplicate webhook handled inside transaction for user {$user->id} ref {$ref}");
            return response()->json(['status' => 'success', 'message' => 'Transaction already processed']);
        }

        $transaction = $result['transaction'];
        $lockedUser = $result['user'];

        // Send email
        Mail::to($lockedUser->email)->send(new DepositSuccessful($lockedUser, $transaction, $amount, $ref, now()->format('F jS, Y')));

        return response()->json(['status' => 'success', 'message' => 'Payment processed']);
    }
}
