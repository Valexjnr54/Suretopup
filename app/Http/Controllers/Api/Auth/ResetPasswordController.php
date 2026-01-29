<?php

namespace App\Http\Controllers\Api\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;

class ResetPasswordController extends Controller
{

    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp' => 'required',
            'password' => [
                'required',
                'confirmed',
                'min:8',
            ],
        ]);
        if ($validator->fails()) {
            return response()->json(['status'=>422,'response'=>'Unprocessable Content','errors' => $validator->errors()->all()], 422);
        }
        
        $record = DB::table('otp_tokens')
                    ->where('email', $request->email)
                    ->where('otp', $request->otp)
                    ->first();

        if (!$record) {
            return response()->json(['status'=>404,'response'=>'Not Found','message' => 'OTP request not found.'], 404);
        }

        $expire = (int) config('otp.expire', 5);

        $createdAt = isset($record->created_at) ? \Carbon\Carbon::parse($record->created_at) : null;
        $isVerified = isset($record->is_verified) ? $record->is_verified : false;

        if (!$isVerified) {
            return response()->json(['status'=>422,'response'=>'Invalid OTP','message' => 'Invalid or unverified reset code.'], 422);
        }

        if ($createdAt && now()->diffInMinutes($createdAt) > $expire) {
            return response()->json(['status'=>422,'response'=>'Expired OTP','message' => 'OTP has expired.'], 422);
        }
    
        $user = User::where('email', $request->email)->firstOrFail();
        $user->password = Hash::make($request->password);
        $user->save();
    
        // Optionally delete the record from password_resets table
        DB::table('otp_tokens')->where('email', $request->email)->delete();
    
        return response()->json(['status'=>200,'response'=>'Successful','message' => 'Password has been successfully reset.'],200);
    }

}
