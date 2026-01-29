<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Mail\PurchaseMail;
use App\Models\ApiToken;
use App\Models\Transaction;
use App\Models\User;
use App\Services\EbillsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use App\Helpers\ServiceAvailabilityHelper;

class BettingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $bettingCompanies = [
            ['id' => '1xBet', 'name' => '1xBet'],
            ['id' => 'BangBet', 'name' => 'BangBet'],
            ['id' => 'Bet9ja', 'name' => 'Bet9ja'],
            ['id' => 'BetKing', 'name' => 'BetKing'],
            ['id' => 'BetLand', 'name' => 'BetLand'],
            ['id' => 'BetLion', 'name' => 'BetLion'],
            ['id' => 'BetWay', 'name' => 'BetWay'],
            ['id' => 'CloudBet', 'name' => 'CloudBet'],
            ['id' => 'LiveScoreBet', 'name' => 'LiveScoreBet'],
            ['id' => 'MerryBet', 'name' => 'MerryBet'],
            ['id' => 'NaijaBet', 'name' => 'NaijaBet'],
            ['id' => 'NairaBet', 'name' => 'NairaBet'],
            ['id' => 'SupaBet', 'name' => 'SupaBet'],
        ];

        return response()->json([
            'status' => 'success',
            'data' => $bettingCompanies
        ]);
    }

    public function fundaccount(Request $request, EbillsService $ebills)
    {
        // Check if betting service is available
        if (!ServiceAvailabilityHelper::isAvailable('betting')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Betting service is currently unavailable'
            ], 503);
        }
        
        $validator = Validator::make($request->all(), [
            'service_id' => 'required|string|max:255',
            'customer_id' => 'required|string',
            'amount' => 'required|numeric|min:100',
            'tpin' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $validated = $validator->validated();
        $user = Auth::user();
        $email = $user->email;

        // Email validation checks
        if (str_contains($email, 'prosperjasper') || preg_match('/prosperjasper[a-zA-Z0-9_]*@/', $email)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error buying data'
            ], 400);
        }

        if ($request->amount < 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Negative amounts are not allowed'
            ], 400);
        }

        if ($user->balance < $request->amount) {
            return response()->json([
                'status' => 'error',
                'message' => 'Insufficient balance'
            ], 400);
        }

        if ($user->tpin != $request->tpin) {
            return response()->json([
                'status' => 'error',
                'message' => 'Incorrect Transaction Pin'
            ], 400);
        }

        $reference = uniqid();

        $response = $ebills->fundaccount(
            $validated['service_id'],
            $validated['customer_id'],
            $validated['amount'],
            $reference
        );

        if ($response['status'] === 'success') {
            // Deduct the amount from user's balance
            $user->balance -= $request->amount;
            $user->save();
            
            $date = now()->format('F jS, Y');
            
            $metadata = 
            [
                'ebills_response' => $response['data'],
                'receipt_data' => [
                    'service' => 'Betting',
                    'phone' => $request->phone,
                    'reference' => $reference,
                    'date' => $date,
                    'amount' => $request->amount,
                    'rinfo' => $request->amount
                ]
            ];

            // Save transaction details to database
            $transaction = new Transaction();
            $transaction->userid = $user->id;
            $transaction->service = 'Betting';
            $transaction->type = 'Debit';
            $transaction->amount = $request->amount;
            $transaction->ref = $reference;
            $transaction->date = date('Y-m-d');
            $transaction->status = 'Completed';
            $transaction->info = $request->phone ?? '';
            $transaction->old_balance = $user->balance + $request->amount;
            $transaction->new_balance = $user->balance;
            $transaction->metadata    = json_encode($metadata);
            $transaction->save();

            // Send email (consider using queue in production)
            Mail::to($user->email)->send(
                new PurchaseMail($user, $transaction, $request->amount, $reference, $date)
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Account funded successfully',
                'data' => [
                    'transaction' => $transaction,
                    'ebills_response' => $response['data'],
                    'receipt_data' => [
                        'service' => 'Betting',
                        'phone' => $request->phone,
                        'reference' => $reference,
                        'date' => $date,
                        'amount' => $request->amount,
                        'rinfo' => $request->amount
                    ]
                ]
            ]);

        } else {
            return response()->json([
                'status' => 'error',
                'message' => $response['message'] ?? 'Funding failed',
                'ebills_response' => $response
            ], 400);
        }
    }

    public function verifyCustomer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|string',
            'service_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $customerId = $request->input('customer_id');
        $serviceId = $request->input('service_id');

        // Get the eBills token from database
        $apiToken = \App\Models\ApiToken::where(['provider' => 'ebills'])->first();
        
        if (!$apiToken) {
            return response()->json([
                'status' => 'error',
                'message' => 'eBills service not configured'
            ], 500);
        }

        $ebillsToken = $apiToken->token;

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $ebillsToken,
                'Content-Type' => 'application/json',
            ])->post('https://ebills.africa/wp-json/api/v2/verify-customer', [
                'customer_id' => $customerId,
                'service_id' => $serviceId,
            ]);

            $data = $response->json();

            if ($response->successful() && isset($data['code']) && $data['code'] === 'success') {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Customer verified successfully',
                    'data' => [
                        'customer_username' => $data['data']['customer_username'] ?? null,
                        'customer_name' => $data['data']['customer_name'] ?? null,
                        'customer_id' => $customerId,
                        'service_id' => $serviceId,
                        'raw_response' => $data // Include full response if needed
                    ]
                ]);
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => $data['message'] ?? 'Customer verification failed',
                    'ebills_response' => $data
                ], 400);
            }

        } catch (\Exception $e) {
            Log::error('eBills verification error: ' . $e->getMessage(), [
                'customer_id' => $customerId,
                'service_id' => $serviceId
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while verifying customer',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
}
