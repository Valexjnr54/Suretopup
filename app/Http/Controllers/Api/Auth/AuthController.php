<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rules;
use App\Models\Referral;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Mail;
use App\Mail\VerifyEmail;
use Carbon\Carbon;

class AuthController extends Controller
{
    /**
     * Handle an incoming registration request via API.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function register(Request $request)
    {
        try {
            // Validate request data
            $validator = Validator::make($request->all(), [
                'firstname' => ['required', 'string', 'max:255'],
                'lastname' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
                'phone' => ['required', 'string', 'max:20', 'unique:users'],
                'tpin' => ['required', 'string', 'max:255'],
                'state' => ['required', 'string', 'max:255'],
                'password' => ['required', 'confirmed', Rules\Password::defaults()],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Check for disposable email domains
            // $allowedDomains = ['gmail.com', 'icloud.com', 'outlook.com', 'yahoo.com'];
            // $domain = substr(strrchr($request->email, "@"), 1);
        
            // if (!in_array($domain, $allowedDomains)) {
            //     return response()->json([
            //         'success' => false,
            //         'message' => 'Disposable emails blocked. Use a valid email'
            //     ], 422);
            // }

            $userByEmail = User::where('email', $request->email)->first();
            if ($userByEmail) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email already exists'
                ], 409);
            }

            $userByPhone = User::where('phone', $request->phone)->first();
            if ($userByPhone) {
                return response()->json([
                    'success' => false,
                    'message' => 'Phone number already exists'
                ], 409);
            }

            $otp = rand(10000, 99999);

            // Create user
            $user = User::create([
                'firstname' => $request->firstname,
                'lastname' => $request->lastname,
                'email' => $request->email,
                'phone' => $request->phone,
                'tpin' => $request->tpin,
                'state' => $request->state,
                'password' => Hash::make($request->password),
                'ipaddress' => $request->ip(),
                'verification_code' => $otp
            ]);

            // Handle referral system
            if ($request->has('referral_code') || Session::has('referral')) {
                $referrerUsername = $request->referral_code ?? Session::get('referral');
                $referrer = User::where('phone', $referrerUsername)->first();
                
                if ($referrer) {
                    Referral::create([
                        'userid' => $referrer->id,
                        'username' => $user->email,
                    ]);
                }
            }

            // Fire registered event
            event(new Registered($user));

            // Generate JWT token
            $token = JWTAuth::fromUser($user);

            $sender = "no-reply@suretopup.com.ng";
            Mail::to($user->email)->send(new VerifyEmail($user, $otp, $sender));

            return response()->json([
                'success' => true,
                'message' => 'User registered successfully',
                'data' => [
                    'user' => $user,
                    'token' => $token,
                    'token_type' => 'bearer',
                    'expires_in' => config('jwt.ttl') * 3600
                ]
            ], 201);

        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'An error occurred. Please try again later.',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Server error'
            ], 500);
        }
    }

    /**
     * Login user and return JWT token
     */
    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        $validator = Validator::make($credentials, [
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            if (!$token = JWTAuth::attempt($credentials)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid credentials'
                ], 401);
            }

            $user = auth()->user();

            // Prevent banned users from logging in
            if (isset($user->is_banned) && $user->is_banned) {
                // Invalidate token if created
                try { JWTAuth::invalidate($token); } catch (\Exception $e) { /* ignore */ }
                return response()->json([
                    'success' => false,
                    'message' => 'Your account has been banned. Contact support.'
                ], 403);
            }

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'firstname' => $user->firstname,
                        'lastname' => $user->lastname,
                        'email' => $user->email,
                        'phone' => $user->phone,
                    ],
                    'token' => $token,
                    'token_type' => 'bearer',
                    'expires_in' => config('jwt.ttl') * 3600
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Could not create token'
            ], 500);
        }
    }

    /**
     * Get authenticated user profile
     */
    public function profile()
    {
        try {
            $user = auth()->user();

            return response()->json([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'firstname' => $user->firstname,
                        'lastname' => $user->lastname,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'state' => $user->state,
                        'created_at' => $user->created_at,
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }
    }

    /**
     * Logout user (invalidate token)
     */
    public function logout()
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());

            return response()->json([
                'success' => true,
                'message' => 'Successfully logged out'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to logout'
            ], 500);
        }
    }

    /**
     * Refresh JWT token
     */
    public function refresh()
    {
        try {
            $token = JWTAuth::refresh(JWTAuth::getToken());

            return response()->json([
                'success' => true,
                'data' => [
                    'token' => $token,
                    'token_type' => 'bearer',
                    'expires_in' => config('jwt.ttl') * 3600
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Could not refresh token'
            ], 401);
        }
    }

    public function email_verify(Request $request)
    {
        $request->validate([
            'verification_code' => 'required',
        ]);

        try {
            $user = User::where('email', auth()->user()->email)->firstOrFail();
    
            if ($user->email_verified_at) {
                return response()->json([
                    'status' => 400,
                    'response' => 'Bad Request',
                    'message' => 'Email already verified',
                ], 400);
            }
    
            if ($user->verification_code != $request->verification_code) {
                return response()->json([
                    'status' => 400,
                    'response' => 'Bad Request',
                    'message' => 'Invalid verification code',
                ], 400);
            }
    
            $user->email_verified_at = Carbon::now();
            $user->verification_code = null; // Clear the code after successful verification
            $user->save();
    
            return response()->json([
                'status' => 200,
                'response' => 'Successful',
                'message' => 'E-mail address has been verified',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred. Please try again later.',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Server error'
            ], 500);
        }
    }

    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'old_password' => 'required', // Added min length for old password
            'password' => [
                'required',
                'confirmed',
                'min:8',
                'regex:/[a-z]/',
                'regex:/[A-Z]/',
                'regex:/[0-9]/',
                'regex:/[@$!%*#?&]/',
            ],
        ]);
    
        if ($validator->fails()) {
            return response()->json(['status' => 422, 'response' => 'Unprocessable Content', 'message' => $validator->errors()->all()], 422);
        }
    
        $user = User::find(auth()->user()->id);
        if (!Hash::check($request->old_password, $user->password)) {
            return response()->json(['status' => 422, 'response' => 'Incorrect Current Password', 'message' => ['Your current password is incorrect.']], 422);
        }
    
        if (Hash::check($request->password, $user->password)) {
            return response()->json(['status' => 422, 'response' => 'Password Same As Old Password', 'message' => ['Password already used, choose a different password.']], 422);
        }
    
        // Consider a lock mechanism here if needed
    
        $user->password = Hash::make($request->password);
        $user->save();
    
        $token = $request->bearerToken();
        
        return $this->userResponse($token,'Password has been successfully updated');
    }

    public function resend(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'exists:users,email'],
        ]);
    
        if ($validator->fails()) {
            $errors = $validator->errors()->all();
            return response()->json(['status' => 422, 'response' => 'Unprocessable Content', 'message' => $errors], 422);
        }
        
        // Get the authenticated user
        $user = User::where(['email' => $request->email])->first();
        
        if (!$user) {
            return response()->json([
                'status' => 404,
                'response' => 'Not Found',
                'message' => 'User not found',
            ], 404);
        }

        // Check if user is already verified
        if ($user->email_verified_at != null) {
            return response()->json([
                'status' => 400,
                'response' => 'Bad Request',
                'message' => 'Email already verified',
            ], 400);
        }
        
        $sender = "no-reply@suretopup.com.ng";

        // Generate a new verification code (if using a custom code)
        $otp = rand(10000, 99999); // Random 6-character code
        $user->verification_code = $otp;
        $user->save();

        // Send the verification code via email
        Mail::to($user->email)->send(new VerifyEmail($user, $otp, $sender));

        return response()->json(['message' => 'Verification code resent successfully.'], 200);
    }
}