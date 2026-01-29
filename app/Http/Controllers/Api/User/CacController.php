<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Transaction;
use Illuminate\Support\Facades\Mail;
use App\Mail\AdminNotificationMail;
use Illuminate\Support\Facades\Validator;
use App\Helpers\ServiceAvailabilityHelper;

class CacController extends Controller
{
    public function index()
    {
        $prices = DB::table('service_prices')->first();
        $cac_price = $prices->cac;
        
        return response()->json([
            'success' => true,
            'cac_price' => $cac_price
        ]);
    }

    public function store(Request $request){
        try {
            // Check if CAC service is available
            if (!ServiceAvailabilityHelper::isAvailable('cac')) {
                return response()->json([
                    'success' => false,
                    'message' => 'CAC service is currently unavailable'
                ], 503);
            }
        
            $user = Auth::user();
            
            // Validate request
            $validator = Validator::make($request->all(), [
                'amount' => 'required|numeric',
                'certificate_type' => 'required|string',
                'business_name_1' => 'required|string',
                'business_name-2' => 'nullable|string',
                'company_address' => 'required|string',
                'residential_address' => 'required|string',
                'nature_of_business' => 'required|string',
                'share_capital' => 'required|string',
                'id_card_of_directors' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
                'passport_photograph' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
                'phone' => 'required|string',
                'email' => 'required|email',
                'fullname' => 'required|string',
                'dob' => 'required|date',
                'country' => 'required|string',
                'city' => 'required|string',
                'state' => 'required|string',
                'lga' => 'required|string',
                'sign' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation error',
                    'errors' => $validator->errors()
                ], 422);
            }

            if ($user->balance < $request->amount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient balance! Fund your account Now'
                ], 400);
            }

            // Handle file uploads
            $imagei = $request->file('id_card_of_directors');
            $imageNamei = time() . '_id.' . $imagei->getClientOriginalExtension();
            $imagei->move(public_path('id_card_of_directors'), $imageNamei);
            
            $imagep = $request->file('passport_photograph');
            $imageNamep = time() . '_passport.' . $imagep->getClientOriginalExtension();
            $imagep->move(public_path('passport_photograph'), $imageNamep);
            
            $images = $request->file('sign');
            $imageNames = time() . '_sign.' . $images->getClientOriginalExtension();
            $images->move(public_path('sign'), $imageNames);
            
            // Insert CAC data
            $cacId = DB::table('cac')->insertGetId([
                'userid' => $user->id,
                'certificate_type' => $request->certificate_type,
                'business_name_1' => $request->business_name_1,
                'business_name_2' => $request->business_name_2,
                'company_address' => $request->company_address,
                'residential_address' => $request->residential_address,
                'nature_of_business' => $request->nature_of_business,
                'share_capital' => $request->share_capital,
                'id_card_of_directors' => 'https://prod.suretopup.com.ng/suretopup/public/id_card_of_directors/'.$imageNamei,
                'passport_photograph' => 'https://prod.suretopup.com.ng/suretopup/public/passport_photograph/'.$imageNamep,
                'phone' => $request->phone,
                'email' => $request->email,
                'fullname' => $request->fullname,
                'dob' => $request->dob,
                'country' => $request->country,
                'city' => $request->city,
                'state' => $request->state,
                'lga' => $request->lga,
                'sign' => 'https://prod.suretopup.com.ng/suretopup/public/sign/'.$imageNames,
                'status' => 'pending',
            ]);

            // Update user balance
            $oldBalance = $user->balance;
            $user->balance -= $request->amount;
            $user->save();

            // Save transaction
            $transaction = new Transaction();
            $transaction->userid = $user->id;
            $transaction->service = 'CAC Print';
            $transaction->type = 'Debit';
            $transaction->amount = $request->amount;
            $transaction->ref = uniqid();
            $transaction->date = date('Y-m-d');
            $transaction->status = 'Pending';
            $transaction->info = $request->phone;
            $transaction->old_balance = $oldBalance;
            $transaction->new_balance = $user->balance;
            $transaction->save();

            // Send email notification
            $date = now()->format('F jS, Y');
            Mail::to('suretopups@gmail.com')->send(
                new AdminNotificationMail('CAC Printing request', 'A user requested for the printing of CAC slip.', $user, $date)
            );

            return response()->json([
                'success' => true,
                'message' => 'CAC info saved. Support will contact you as soon as possible.',
                'cac_id' => $cacId,
                'transaction' => $transaction
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while processing your request',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
