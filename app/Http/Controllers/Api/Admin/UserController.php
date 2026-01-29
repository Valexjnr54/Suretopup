<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Referral;
use Illuminate\Support\Facades\Mail;
use App\Mail\BulkEmail;
use Illuminate\Support\Facades\Validator;
use App\Jobs\SendBulkEmailJob;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;
use Throwable;
use App\Models\Transaction;
use App\Models\Nin;
use App\Models\Cac;

class UserController extends Controller
{
    public function index()
    {
        $admin = Auth::guard('admin')->user();
        if (!Auth::guard('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Not authenticated',
                'error' => 'Admin not logged in'
            ], 401);
        }

        try {
            $users = User::with(['transactions', 'referrals', 'nin', 'cac'])->withCount('referrals')->get();
            
            $users->transform(function ($user) {
                $user->referral_count = $user->referrals_count;
                return $user;
            });

            return response()->json([
                'success' => true,
                'message' => 'Users retrieved successfully',
                'data' => [
                    'users' => $users,
                    'total_users' => $users->count()
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve users',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send bulk email to all users (Immediate)
     */
    public function sendBulkEmail(Request $request)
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
            'subject' => 'required|string|max:255',
            'message' => 'required|string|min:10'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Get all verified users with email
            $users = User::whereNotNull('email')
                        ->whereNotNull('email_verified_at')
                        ->select('id', 'firstname', 'lastname', 'email')
                        ->get();

            if ($users->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No eligible recipients found',
                    'data' => [
                        'total_recipients' => 0,
                        'eligible_recipients' => 0
                    ]
                ], 404);
            }

            $totalUsers = $users->count();
            $successCount = 0;
            $failedCount = 0;
            $failedEmails = [];

            // Send email to each user
            foreach ($users as $user) {
                try {
                    Mail::to($user->email)->send(new BulkEmail(
                        $request->subject,
                        $request->message,
                        $user->lastname.' '.$user->firstname
                    ));
                    
                    $successCount++;
                    
                    // Small delay to avoid overwhelming mail server
                    if ($totalUsers > 50) {
                        usleep(50000); // 0.05 second delay for large lists
                    }
                    
                } catch (\Exception $e) {
                    $failedCount++;
                    $failedEmails[] = [
                        'email' => $user->email,
                        'error' => $e->getMessage()
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Bulk email sending completed',
                'data' => [
                    'total_recipients' => $totalUsers,
                    'successful' => $successCount,
                    'failed' => $failedCount,
                    'failed_emails' => $failedEmails,
                    'subject' => $request->subject,
                    'message_length' => strlen($request->message),
                    'sent_at' => now()->toDateTimeString()
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Bulk email sending failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to send bulk emails',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Queue bulk emails (Recommended for large lists)
     */
    public function queueBulkEmail(Request $request)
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
            'subject' => 'required|string|max:255',
            'message' => 'required|string|min:10',
            'batch_size' => 'sometimes|integer|min:1|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $users = User::whereNotNull('email')
                        ->whereNotNull('email_verified_at')
                        ->select('id', 'firstname', 'lastname', 'email')
                        ->get();

            if ($users->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No eligible recipients found',
                    'data' => [
                        'total_recipients' => 0,
                        'eligible_recipients' => 0
                    ]
                ], 404);
            }

            $jobs = [];
            foreach ($users as $user) {
                $jobs[] = new SendBulkEmailJob(
                    $user->email,
                    $user->lastname.' '.$user->firstname,
                    $request->subject,
                    $request->message
                );
            }

            $batch = Bus::batch($jobs)
                        ->name('Bulk Email Campaign - ' . now()->format('Y-m-d H:i:s'))
                        ->onQueue('emails')
                        ->allowFailures()
                        ->dispatch();

            return response()->json([
                'success' => true,
                'message' => 'Bulk emails have been batched for sending',
                'data' => [
                    'total_recipients' => $users->count(),
                    'batch_id' => $batch->id,
                    'batch_name' => $batch->name,
                    'queue_name' => 'emails',
                    'queued_at' => now()->toDateTimeString(),
                    'batch_status' => 'pending'
                ]
            ], 202);

        } catch (\Exception $e) {
            \Log::error('Bulk email queuing failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to queue bulk emails',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Get email statistics
     */
    public function getEmailStats()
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
            $totalUsers = User::count();
            $usersWithEmail = User::whereNotNull('email')->count();
            $verifiedUsers = User::whereNotNull('email_verified_at')->count();
            $unverifiedUsers = User::whereNull('email_verified_at')->count();

            return response()->json([
                'success' => true,
                'message' => 'Email statistics retrieved successfully',
                'data' => [
                    'total_users' => $totalUsers,
                    'users_with_email' => $usersWithEmail,
                    'verified_users' => $verifiedUsers,
                    'unverified_users' => $unverifiedUsers,
                    'eligible_recipients' => $verifiedUsers,
                    'stats_generated_at' => now()->toDateTimeString()
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Email stats retrieval failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve email statistics',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
    
    /**
     * Send email to a particular user
     */
    public function sendEmailToUser(Request $request)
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
            'email' => 'nullable|email|exists:users,email',
            'user_id' => 'nullable|integer|exists:users,id',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|min:10'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Find user by email or id
            $user = null;
            if ($request->has('email') && $request->email) {
                $user = User::where('email', $request->email)->first();
            } elseif ($request->has('user_id') && $request->user_id) {
                $user = User::find($request->user_id);
            }

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found',
                    'error' => 'Invalid user email or id'
                ], 404);
            }

            // Check if user has verified email
            if (!$user->email || !$user->email_verified_at) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot send email',
                    'error' => 'User does not have a verified email address'
                ], 400);
            }

            // Send email to the user
            Mail::to($user->email)->send(new BulkEmail(
                $request->subject,
                $request->message,
                $user->lastname . ' ' . $user->firstname
            ));

            return response()->json([
                'success' => true,
                'message' => 'Email sent successfully',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'firstname' => $user->firstname,
                        'lastname' => $user->lastname,
                        'email' => $user->email
                    ],
                    'email_details' => [
                        'subject' => $request->subject,
                        'message_length' => strlen($request->message),
                        'sent_at' => now()->toDateTimeString()
                    ]
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Email to user sending failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to send email to user',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Preview email content
     */
    public function previewEmail(Request $request)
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
            'subject' => 'required|string|max:255',
            'message' => 'required|string|min:10'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Create a sample email preview
            $previewData = [
                'subject' => $request->subject,
                'message' => $request->message,
                'preview_html' => view('emails.bulk-email', [
                    'subject' => $request->subject,
                    'content' => $request->message,
                    'name' => 'John Doe' // Sample name
                ])->render(),
                'message_length' => strlen($request->message),
                'preview_generated_at' => now()->toDateTimeString()
            ];

            return response()->json([
                'success' => true,
                'message' => 'Email preview generated successfully',
                'data' => $previewData
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Email preview failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate email preview',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function credit_debit(Request $request)
    {
        // Validate the request
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
            'action' => 'required|in:Credit,Debit',
            'amount' => 'required|numeric|min:0.01'
        ], [
            'email.exists' => 'User not found with the provided email',
            'action.in' => 'Action must be either Credit or Debit',
            'amount.min' => 'Amount must be greater than 0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Find user by email (changed from id to email based on your original code)
            $user = User::where('email', $request->email)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found',
                    'error' => 'Invalid user email'
                ], 404);
            }

            $oldBalance = $user->balance;
            $action = $request->action;
            $amount = (float) $request->amount;

            if ($action == 'Credit') {
                $user->balance += $amount;
                $transactionType = 'credit';
            } elseif ($action == 'Debit') {
                if ($amount > $user->balance) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Insufficient balance',
                        'data' => [
                            'current_balance' => $user->balance,
                            'attempted_debit' => $amount,
                            'shortfall' => $amount - $user->balance
                        ]
                    ], 400);
                }

                $user->balance -= $amount;
                $transactionType = 'debit';
            }

            // Save the user
            $user->save();

            // Optional: Create a transaction record
            // Transaction::create([
            //     'user_id' => $user->id,
            //     'type' => $transactionType,
            //     'amount' => $amount,
            //     'previous_balance' => $oldBalance,
            //     'new_balance' => $user->balance,
            //     'description' => 'Admin adjustment',
            //     'reference' => 'ADJ_' . now()->timestamp
            // ]);

            return response()->json([
                'success' => true,
                'message' => 'Account balance updated successfully',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'firstname' => $user->firstname,
                        'lastname' => $user->lastname,
                        'email' => $user->email
                    ],
                    'transaction' => [
                        'action' => $action,
                        'amount' => $amount,
                        'old_balance' => $oldBalance,
                        'new_balance' => $user->balance,
                        'balance_change' => $action == 'Credit' ? $amount : -$amount
                    ],
                    'timestamp' => now()->toDateTimeString()
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Balance update failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to update account balance',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
    
    
    /**
     * Ban a user by email or id
     */
    public function ban(Request $request)
    {
        if (!auth('admin')->check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $validator = Validator::make($request->all(), [
            'email' => 'nullable|email|exists:users,email',
            'id' => 'nullable|integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        $user = null;
        if ($request->has('email')) {
            $user = User::where('email', $request->email)->first();
        } elseif ($request->has('id')) {
            $user = User::find($request->id);
        }

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        $user->is_banned = true;
        $user->save();

        return response()->json(['success' => true, 'message' => 'User banned successfully', 'data' => ['user_id' => $user->id, 'email' => $user->email]], 200);
    }

    /**
     * Unban a user by email or id
     */
    public function unban(Request $request)
    {
        if (!auth('admin')->check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $validator = Validator::make($request->all(), [
            'email' => 'nullable|email|exists:users,email',
            'id' => 'nullable|integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        $user = null;
        if ($request->has('email')) {
            $user = User::where('email', $request->email)->first();
        } elseif ($request->has('id')) {
            $user = User::find($request->id);
        }

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        $user->is_banned = false;
        $user->save();

        return response()->json(['success' => true, 'message' => 'User unbanned successfully', 'data' => ['user_id' => $user->id, 'email' => $user->email]], 200);
    }

    /**
     * Delete a user (soft delete if enabled)
     */
    public function destroy(Request $request)
    {
        if (!auth('admin')->check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $validator = Validator::make($request->all(), [
            'email' => 'nullable|email|exists:users,email',
            'id' => 'nullable|integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        $user = null;
        if ($request->has('email')) {
            $user = User::where('email', $request->email)->first();
        } elseif ($request->has('id')) {
            $user = User::find($request->id);
        }

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        try {
            $user->email = $user->email . '_deleted_' . time();
            $user->phone = $user->phone . '_deleted_' . time();
            $user->save();
            $user->delete();
            return response()->json(['success' => true, 'message' => 'User deleted successfully'], 200);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Failed to delete user', 'error' => $e->getMessage()], 500);
        }
    }
}
