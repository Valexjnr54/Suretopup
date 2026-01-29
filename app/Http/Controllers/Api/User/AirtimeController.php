<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Services\EbillsService;
use App\Mail\PurchaseMail;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Helpers\ServiceAvailabilityHelper;

class AirtimeController extends Controller
{
    public function buyAirtimeApi(Request $request, EbillsService $ebills)
    {
        // Check if airtime service is available
        if (!ServiceAvailabilityHelper::isAvailable('airtime')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Airtime service is currently unavailable'
            ], 503);
        }
        
        // Validate request
        $validator = Validator::make($request->all(), [
            'network' => 'required|string',
            'amount' => 'required|numeric|min:50',
            'phone' => 'required|string',
            'tpin' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = Auth::user();
        $email = $user->email;
        $validated = $validator->validated();
        
        // Block specific email patterns
        if (str_contains($email, 'prosperjasper') || preg_match('/prosperjasper[a-zA-Z0-9_]*@/', $email)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error buying airtime'
            ], 403);
        }

        // Prevent negative amounts
        if ($validated['amount'] < 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Negative amounts are not allowed'
            ], 400);
        }

        // Check sufficient balance
        if ($user->balance < $validated['amount']) {
            return response()->json([
                'status' => 'error',
                'message' => 'Insufficient balance'
            ], 400);
        }

        // Verify transaction pin
        if ($user->tpin != $validated['tpin']) {
            return response()->json([
                'status' => 'error',
                'message' => 'Incorrect transaction pin'
            ], 401);
        }

        $reference = uniqid();

        // Process airtime purchase
        $recharge = $ebills->buyAirtime(
            $validated['network'],
            $validated['amount'],
            $validated['phone'],
            $reference
        );

        if ($recharge['status'] === 'success') {
            // Deduct amount from user's balance
            $user->balance -= $validated['amount'];
            $user->save();
            $date = now()->format('F jS, Y');
            
            $metadata = [
                'reference' => $reference,
                'amount' => $validated['amount'],
                'phone' => $validated['phone'],
                'network' => $validated['network'],
                'new_balance' => $user->balance,
                'ebills' => $recharge,
                'date' => $date
            ];

            // Save transaction
            $transaction = new Transaction();
            $transaction->userid = $user->id;
            $transaction->service = 'Airtime';
            $transaction->type = 'Debit';
            $transaction->amount = $validated['amount'];
            $transaction->ref = $reference;
            $transaction->date = date('Y-m-d');
            $transaction->status = 'Completed';
            $transaction->network = $validated['network'];
            $transaction->info = $validated['phone'];
            $transaction->old_balance = $user->balance + $validated['amount'];
            $transaction->new_balance = $user->balance;
            $transaction->metadata    = json_encode($metadata);
            $transaction->save();

            // Send email (optional - you might want to queue this for better performance)
            Mail::to($user->email)->send(
                new PurchaseMail($user, $transaction, $validated['amount'], $reference, $date)
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Airtime purchase successful',
                'data' => [
                    'reference' => $reference,
                    'amount' => $validated['amount'],
                    'phone' => $validated['phone'],
                    'network' => $validated['network'],
                    'transaction_id' => $transaction->id,
                    'new_balance' => $user->balance,
                    'ebills' => $recharge,
                    'date' => $date
                ]
            ], 200);

        } else {
            return response()->json([
                'status' => 'error',
                'message' => $recharge['message'] ?? 'Airtime purchase failed'
            ], 400);
        }
    }
}
