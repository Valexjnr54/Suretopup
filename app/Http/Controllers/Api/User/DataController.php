<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\DataVariation;
use App\Services\EbillsService;
use App\Mail\PurchaseMail;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Helpers\ServiceAvailabilityHelper;

class DataController extends Controller
{
    public function index()
    {
        try {
            $dataplans = DataVariation::where('availability', 'Available')->get();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Data plans retrieved successfully',
                'data' => [
                    'dataplans' => $dataplans
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error("Data plans retrieval error: " . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve data plans'
            ], 500);
        }
    }
    
    private function extractDataSize(string $dataplan) 
    {
        // Fallback: lookup DataVariation by variation id (dataplan)
        $variation = DataVariation::where('variation_id', $dataplan)->orWhere('data_plan', $dataplan)->first();
        if($variation){
            $string = $variation->data_plan;
            // Match patterns like "300MB", "300 GB", "300MB -", "300 GB -", etc.
            if (preg_match('/(\d+\s*(MB|GB))/i', $string, $matches)) {
                // Remove any spaces (e.g. "300 MB" -> "300MB")
                $formatted = str_replace(' ', '', strtoupper($matches[1]));
                return $formatted;
            }
        }
        
        return null; // return null if no match found
    }

    public function buydata(Request $request, EbillsService $ebills)
    {
        try {
            // Check if data service is available
            if (!ServiceAvailabilityHelper::isAvailable('data')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data service is currently unavailable'
                ], 503);
            }
            
            $validated = $request->validate([
                'network' => 'required|string',
                'service' => 'nullable|string',
                'dataplan' => 'required|string',
                'amount' => 'required|numeric|min:50',
                'phone' => 'required|string',
                'tpin' => 'required|string' // Added tpin as it's used in validation
            ]);

            $user = Auth::user();
            $email = $user->email;
            
            // Email validation checks
            if (str_contains($email, 'prosperjasper')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Error buying data'
                ], 400);
            }
            
            if (preg_match('/prosperjasper[a-zA-Z0-9_]*@/', $email)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Error in buying data'
                ], 400);
            }

            // Amount validation
            if ($request->amount < 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Do not try this again - negative amounts are not allowed!'
                ], 400);
            }

            // Balance check
            if ($user->balance < $request->amount) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Insufficient balance! Fund your account Now'
                ], 400);
            }
            
            // TPIN validation
            if ($user->tpin != $request->tpin) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Incorrect Transaction Pin'
                ], 400);
            }

            $reference = uniqid();

            $response = $ebills->buyData(
                $validated['network'],
                $validated['dataplan'],
                $validated['phone'],
                $reference
            );

            if ($response['status'] === 'success') {
                // Try to extract megabytes from the provider response or local DataVariation
                $megabytes = $this->extractDataSize($validated['dataplan']);
                // Deduct balance
                $user->balance -= $request->amount;
                $user->save();

                // Save transaction
                $transaction = new Transaction();
                $transaction->userid = $user->id;
                $transaction->service = 'Data';
                $transaction->type = 'Debit';
                $transaction->amount = $request->amount;
                $transaction->ref = $reference;
                $transaction->date = now();
                $transaction->status = 'Completed';
                $transaction->info = $request->phone;
                $transaction->network = $validated['network'];
                $transaction->old_balance = $user->balance + $validated['amount'];
                $transaction->new_balance = $user->balance;
                // persist human-readable megabytes string if available
                if (!empty($megabytes)) {
                    $transaction->megabytes = $megabytes;
                }
                $transaction->save();

                // Send email (optional - can be queued for better performance)
                $date = now()->format('F jS, Y');
                
                Mail::to($user->email)->send(
                    new PurchaseMail($user, $transaction, $request->amount, $reference, $date)
                );

                return response()->json([
                    'status' => 'success',
                    'message' => 'Data purchase successful',
                    'data' => [
                        'reference' => $reference,
                        'amount' => $request->amount,
                        'phone' => $request->phone,
                        'service' => 'Data',
                        'date' => $date,
                        'megabytes' => $megabytes,
                        'transaction' => $transaction
                    ]
                ], 200);

            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => $response['message'] ?? 'Recharge failed'
                ], 400);
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            \Log::error("Data purchase error: " . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Transaction failed. Contact support.'
            ], 500);
        }
    }
}
