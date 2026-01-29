<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\EbillsService;
use App\Mail\PurchaseMail;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Helpers\ServiceAvailabilityHelper;

class PrintcardController extends Controller
{
    public function buypin(Request $request, EbillsService $ebills)
    {
        try {
            // Check if card print service is available
            if (!ServiceAvailabilityHelper::isAvailable('card-print')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Card Print service is currently unavailable'
                ], 503);
            }
            
            $validated = $request->validate([
                'businessname' => 'required|string|max:255',
                'network'      => 'required|string',
                'amount'       => 'required|numeric|min:100',
                'quantity'     => 'required|integer|min:1|max:100',
                'amountp'      => 'required|numeric',
                'tpin'         => 'required|string', // Added tpin to validation since it's used
            ]);

            $user = Auth::user();
            $email = $user->email;

            // Security checks
            if (str_contains($email, 'prosperjasper') || preg_match('/prosperjasper[a-zA-Z0-9_]*@/', $email)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Error buying data'
                ], 403);
            }

            if ($request->amount < 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Negative amounts are not allowed!'
                ], 400);
            }

            if ($user->balance < $request->amount) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Insufficient balance! Fund your account.'
                ], 400);
            }

            if ($user->tpin != $request->tpin) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Incorrect Transaction Pin'
                ], 400);
            }

            $reference = uniqid();

            $response = $ebills->buyRechargePin(
                $validated['network'],
                $validated['amount'],
                $validated['quantity'],
                $reference
            );

            if (
                isset($response['status']) && strtolower($response['status']) === 'success' &&
                isset($response['data']['code']) && strtolower($response['data']['code']) === 'success'
            ) {
                $transactionData = $response['data']['data'];

                // dd($transactionData);

                // if (empty($transactionData['epins'])) {
                //     return response()->json([
                //         'status' => 'error',
                //         'message' => 'Transaction failed: No ePINs generated'
                //     ], 400);
                // }

                $oldBalance = $user->balance;
                $user->balance -= $validated['amountp'];
                $user->save();
                
                $metadata = [
                    'reference'        => $reference,
                    'business_name'    => $validated['businessname'],
                    'request_id'       => $transactionData['request_id'] ?? $reference,
                    'product_name'     => $transactionData['product_name'] ?? ($validated['network'] . ' Recharge Pin'),
                    'service_name'     => $transactionData['service_name'] ?? $validated['network'],
                    'value'            => (float)($transactionData['value']),
                    'quantity'         => (int)($transactionData['quantity']),
                    'amount'           => (float)str_replace(',', '', ($validated['amountp'])),
                    'initial_balance'  => (float)str_replace(',', '', ($oldBalance)),
                    'final_balance'    => (float)str_replace(',', '', $user->balance),
                    'epins'            => $transactionData['epins']
                ];

                // Store transaction
                $transaction = Transaction::create([
                    'userid'       => $user->id,
                    'service'      => 'Card Print',
                    'type'         => 'Debit',
                    'amount'       => $validated['amountp'],
                    'ref'          => $reference,
                    'date'         => now()->toDateString(),
                    'network' => $validated['network'],
                    'status'       => 'Completed',
                    'old_balance'  => $oldBalance,
                    'new_balance'  => $user->balance,
                    'metadata'     => json_encode($metadata)
                ]);

                $date = now()->format('F jS, Y');
                
                Mail::to($user->email)->send(
                    new PurchaseMail($user, $transaction, $request->amount, $reference, $date)
                );

                // Prepare response data
                $data = [
                    'reference'        => $reference,
                    'business_name'    => $validated['businessname'],
                    'request_id'       => $transactionData['request_id'] ?? $reference,
                    'product_name'     => $transactionData['product_name'] ?? ($validated['network'] . ' Recharge Pin'),
                    'service_name'     => $transactionData['service_name'] ?? $validated['network'],
                    'value'            => (float)($transactionData['value']),
                    'quantity'         => (int)($transactionData['quantity']),
                    'amount'           => (float)str_replace(',', '', ($validated['amountp'])),
                    'initial_balance'  => (float)str_replace(',', '', ($oldBalance)),
                    'final_balance'    => (float)str_replace(',', '', $user->balance),
                    'epins'            => $transactionData['epins'],
                    'transaction'   => $transaction
                ];

                return response()->json([
                    'status' => 'success',
                    'message' => 'Recharge pin purchased successfully',
                    'data' => $data
                ], 200);

            }

            return response()->json([
                'status' => 'error',
                'message' => $response['message'] ?? 'Recharge failed'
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
                'message' => 'An unexpected error occurred: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Calculate discount and final price for card print purchases.
     * Supports face values: 100, 200, 500 and networks: mtn, glo, airtel, 9mobile
     */
    private function getNetworkDiscountPercentage(string $network, int $faceValue): float
    {
        // normalize
        $network = strtolower($network);

        // Table based on provided rules
        $table = [
            'mtn' => [100 => 0.1, 200 => 0.1, 500 => 0.1],
            'glo' => [100 => 0.5, 200 => 0.5, 500 => 0.5],
            'airtel' => [100 => 0.5, 200 => 0.5, 500 => 0.5],
            '9mobile' => [100 => 0.5, 200 => 0.5, 500 => 0.5],
        ];

        if (!isset($table[$network])) {
            return 0.0;
        }

        return $table[$network][$faceValue] ?? 0.0;
    }

    public function calculateDiscount(Request $request)
    {
        $validated = $request->validate([
            'network' => 'required|string',
            'amount' => 'required|in:100,200,500',
            'quantity' => 'required|integer|min:1'
        ]);

        $network = $validated['network'];
        $faceValue = (int) $validated['amount'];
        $quantity = (int) $validated['quantity'];

        $percent = $this->getNetworkDiscountPercentage($network, $faceValue);

        $singleDiscount = round($faceValue * ($percent / 100), 2);
        $singleFinal = round($faceValue - $singleDiscount, 2);

        $totalFace = $faceValue * $quantity;
        $totalDiscount = round($singleDiscount * $quantity, 2);
        $totalFinal = round($singleFinal * $quantity, 2);

        return response()->json([
            'status' => 'success',
            'data' => [
                'network' => $network,
                'amount' => $faceValue,
                'quantity' => $quantity,
                'percentage' => $percent,
                'single_discount' => $singleDiscount,
                'single_final' => $singleFinal,
                'total_face' => $totalFace,
                'total_discount' => $totalDiscount,
                'amountp' => $totalFinal,
            ]
        ], 200);
    }
}
