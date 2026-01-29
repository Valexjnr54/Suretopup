<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OtherServicesController extends Controller
{
    public function index()
    {
        // Validate admin authentication
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        try {
            $nins = DB::table('nin')->where('status', 'pending')->get();
            $cacs = DB::table('cac')->where('status', 'pending')->get();
            
            $prices = DB::table('service_prices')->first();
            
            if (!$prices) {
                // Create default prices if they don't exist
                $prices = (object) [
                    'nin' => 0,
                    'cac' => 0,
                ];
            }

            return response()->json([
                'success' => true,
                'message' => 'Other services data retrieved successfully',
                'data' => [
                    'pending_requests' => [
                        'nin' => $nins,
                        'cac' => $cacs,
                        'total_pending' => $nins->count() + $cacs->count()
                    ],
                    // 'prices' => [
                    //     'nin' => (float) $prices->nin,
                    //     'cac' => (float) $prices->cac,
                    //     'formatted' => [
                    //         'nin' => 'NGN ' . number_format($prices->nin, 2),
                    //         'cac' => 'NGN ' . number_format($prices->cac, 2),
                    //     ]
                    // ]
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Other services data retrieval failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve other services data',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function update(Request $request)
    {
        // Validate admin authentication
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        // Validate request data
        $validator = Validator::make($request->all(), [
            'table' => 'required|in:nin,bvn,cac',
            'id' => 'required|integer',
            'status' => 'required|in:pending,completed,rejected,processing'
        ], [
            'table.in' => 'Table must be one of: nin, bvn, cac',
            'status.in' => 'Status must be one of: pending, completed, rejected, processing'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Check if record exists
            $record = DB::table($request->table)->where('id', $request->id)->first();

            if (!$record) {
                return response()->json([
                    'success' => false,
                    'message' => 'Record not found',
                    'error' => 'No record found in ' . $request->table . ' with ID ' . $request->id
                ], 404);
            }

            // Update status
            $updated = DB::table($request->table)
                ->where('id', $request->id)
                ->update(['status' => $request->status]);

            if ($updated) {
                return response()->json([
                    'success' => true,
                    'message' => 'Status updated successfully',
                    'data' => [
                        'table' => $request->table,
                        'id' => $request->id,
                        'old_status' => $record->status,
                        'new_status' => $request->status,
                        'updated_at' => now()->toDateTimeString()
                    ]
                ], 200);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to update status',
                'error' => 'No changes were made'
            ], 400);

        } catch (\Exception $e) {
            \Log::error('Status update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update status',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function delete(Request $request)
    {
        // Validate admin authentication
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        // Validate request data
        $validator = Validator::make($request->all(), [
            'table' => 'required|in:nin,bvn,cac',
            'id' => 'required|integer'
        ], [
            'table.in' => 'Table must be one of: nin, bvn, cac'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Check if record exists
            $record = DB::table($request->table)->where('id', $request->id)->first();

            if (!$record) {
                return response()->json([
                    'success' => false,
                    'message' => 'Record not found',
                    'error' => 'No record found in ' . $request->table . ' with ID ' . $request->id
                ], 404);
            }

            // Delete the record
            $deleted = DB::table($request->table)
                ->where('id', $request->id)
                ->delete();

            if ($deleted) {
                return response()->json([
                    'success' => true,
                    'message' => 'Record deleted successfully',
                    'data' => [
                        'table' => $request->table,
                        'id' => $request->id,
                        'deleted_record' => $record,
                        'deleted_at' => now()->toDateTimeString()
                    ]
                ], 200);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete record',
                'error' => 'Record could not be deleted'
            ], 400);

        } catch (\Exception $e) {
            \Log::error('Record deletion failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete record',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function upload(Request $request)
    {
        // Validate admin authentication
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        // Validate request data
        $validator = Validator::make($request->all(), [
            'table' => 'required|in:nin,bvn,cac',
            'id' => 'required|integer',
            'userid' => 'required|integer|exists:users,id',
            'amount' => 'required|numeric|min:0',
            'file' => 'required|file|mimes:jpg,jpeg,png,pdf,doc,docx|max:10240'
        ], [
            'table.in' => 'Table must be one of: nin, bvn, cac',
            'file.max' => 'File size must not exceed 10MB'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Check if record exists
            $record = DB::table($request->table)->where('id', $request->id)->first();

            if (!$record) {
                return response()->json([
                    'success' => false,
                    'message' => 'Record not found',
                    'error' => 'No record found in ' . $request->table . ' with ID ' . $request->id
                ], 404);
            }

            // Check user exists and has sufficient balance
            $user = User::find($request->userid);
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found',
                    'error' => 'User with ID ' . $request->userid . ' does not exist'
                ], 404);
            }

            if ($user->balance < $request->amount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient balance',
                    'data' => [
                        'user_balance' => $user->balance,
                        'required_amount' => $request->amount,
                        'shortfall' => $request->amount - $user->balance
                    ]
                ], 400);
            }

            // Upload file
            $image = $request->file('file');
            $imageName = time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
            $image->move(public_path($request->table), $imageName);
            $url = url($request->table . '/' . $imageName);

            // Start database transaction
            DB::beginTransaction();

            try {
                // Deduct amount from user balance
                $user->balance -= $request->amount;
                $user->save();

                // Update record status
                DB::table($request->table)
                    ->where('id', $request->id)
                    ->update(['status' => 'Completed']);

                // Create transaction record
                $ref = time() . Str::random(5);
                $transaction = new Transaction();
                $transaction->userid = $request->userid;
                $transaction->service = 'Services';
                $transaction->type = ucfirst($request->table) . ' Slip';
                $transaction->amount = $request->amount;
                $transaction->ref = $ref;
                $transaction->date = date('Y-m-d');
                $transaction->status = 'Completed';
                $transaction->info = ucfirst($request->table) . ' Slip - File: ' . $url;
                $transaction->save();

                // Send email notification
                $date = now()->format('F jS, Y \a\t g:i A');

                try {
                    HomeController::mailer_send(
                        $user->email,
                        $user->firstname,
                        ucfirst($request->table) . ' Slip',
                        "
                        <p>This is to inform you that your " . $request->table . " slip is ready. Click the link below to download your slip.</p>
                        <br>
                        <p><strong>Info: </strong></p>
                        <p>
                        Ref: #$ref<br>
                        Link: <a href='$url'>Download Slip</a><br>
                        Date: $date
                        </p>
                        "
                    );
                } catch (\Exception $emailError) {
                    \Log::error('Email sending failed: ' . $emailError->getMessage());
                    // Continue even if email fails
                }

                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Slip processed successfully',
                    'data' => [
                        'table' => $request->table,
                        'record_id' => $request->id,
                        'user' => [
                            'id' => $user->id,
                            'name' => $user->firstname . ' ' . $user->lastname,
                            'email' => $user->email,
                            'new_balance' => $user->balance
                        ],
                        'transaction' => [
                            'id' => $transaction->id,
                            'reference' => $ref,
                            'amount' => $request->amount
                        ],
                        'file' => [
                            'name' => $imageName,
                            'url' => $url,
                            'size' => $image->getSize()
                        ],
                        'processed_at' => now()->toDateTimeString()
                    ]
                ], 200);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            \Log::error('Slip upload failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to process slip',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function priceupd(Request $request)
    {
        // Validate admin authentication
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        // Validate request data
        $validator = Validator::make($request->all(), [
            'nin_price' => 'required|numeric|min:0',
            'bvn_price' => 'required|numeric|min:0',
            'cac_price' => 'required|numeric|min:0',
            'card_print_price' => 'required|numeric|min:0'
        ], [
            '*.min' => 'Price cannot be negative'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Check if prices record exists
            $existingPrices = DB::table('service_prices')->first();
            
            if ($existingPrices) {
                // Update existing record
                DB::table('service_prices')->update([
                    'nin' => $request->nin_price,
                    'bvn' => $request->bvn_price,
                    'cac' => $request->cac_price,
                    'card_print' => $request->card_print_price,
                    'updated_at' => now()
                ]);
            } else {
                // Create new record
                DB::table('service_prices')->insert([
                    'nin' => $request->nin_price,
                    'bvn' => $request->bvn_price,
                    'cac' => $request->cac_price,
                    'card_print' => $request->card_print_price,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Prices updated successfully',
                'data' => [
                    'prices' => [
                        'nin' => (float) $request->nin_price,
                        'bvn' => (float) $request->bvn_price,
                        'cac' => (float) $request->cac_price,
                        'card_print' => (float) $request->card_print_price
                    ],
                    'formatted' => [
                        'nin' => 'NGN ' . number_format($request->nin_price, 2),
                        'bvn' => 'NGN ' . number_format($request->bvn_price, 2),
                        'cac' => 'NGN ' . number_format($request->cac_price, 2),
                        'card_print' => 'NGN ' . number_format($request->card_print_price, 2)
                    ],
                    'updated_at' => now()->toDateTimeString()
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Price update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update prices',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
}
