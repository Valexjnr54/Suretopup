<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Models\SlipType;
use App\Models\User;
use App\Models\Transaction;
use App\Mail\AdminNotificationMail;
use App\Helpers\ServiceAvailabilityHelper;

class NinController extends Controller
{
    public function index(Request $request)
    {
        try {
            $slipTypes = SlipType::where('status', 'active')->get();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'slip_types' => $slipTypes
                ]
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch slip types',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            // Check if NIN service is available
            if (!ServiceAvailabilityHelper::isAvailable('nin')) {
                return response()->json([
                    'success' => false,
                    'message' => 'NIN service is currently unavailable'
                ], 503);
            }
            
            $request->validate([
                'slip_type' => 'required|string',
                'nin_number' => 'required|string',
                'amount' => 'required|string',
            ]);

            $user = Auth::user();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 401);
            }

            $amount = (float) str_replace([',', '₦'], '', $request->amount);
            
            if ($user->balance < $amount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient balance! Fund your account now'
                ], 400);
            }
            
            $slip_type_image_url = null;
            
            if($request->slip_type == "regular"){
                $slip_type_image_url = "https://account.suretopup.com.ng/assets/assets/images/regular.feabaf9aade28a8f79f7bf1ad88f897b.png";
            }elseif($request->slip_type == "standard"){
                $slip_type_image_url = "https://account.suretopup.com.ng/assets/assets/images/standard.44218f2a56e703a336409b8f0f4eddc8.png";
            }elseif($request->slip_type == "premium"){
                $slip_type_image_url = "https://account.suretopup.com.ng/assets/assets/images/premium.6c8743c23c638a52094f9e1ab7ddf394.png";
            }else{
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid Slip Type'
                ], 400);
            }

            DB::beginTransaction();

            // Insert NIN record
            $ninId = DB::table('nin')->insertGetId([
                'userid' => $user->id,
                'slip_type' => $request->slip_type,
                'nin_number' => $request->nin_number,
                'amount' => $amount,
                'status' => 'pending',
                'slip_type_image_url' => $slip_type_image_url
            ]);

            // Update user balance
            $user->balance -= $amount;
            $user->save();

            // Create transaction record
            $transaction = new Transaction();
            $transaction->userid = $user->id;
            $transaction->service = 'NIN Print';
            $transaction->type = 'Debit';
            $transaction->amount = $amount;
            $transaction->ref = uniqid();
            $transaction->date = date('Y-m-d');
            $transaction->status = 'Pending';
            $transaction->info = $request->phone ?? '';
            $transaction->old_balance = $user->balance + $amount;
            $transaction->new_balance = $user->balance;
            $transaction->save();

            // Send email notification
            $date = now()->format('F jS, Y');
            Mail::to('suretopups@gmail.com')->send(
                new AdminNotificationMail('NIN Printing request', 'A user requested for the printing of NIN slip.', $user, $date)
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'NIN info saved. Support will contact you as soon as possible.',
                'data' => [
                    'nin_id' => $ninId,
                    'transaction' => $transaction
                ]
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to process NIN request',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
