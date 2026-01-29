<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Transaction;
use App\Models\ServiceAvailability;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated'
                ], 401);
            }

            // Check if email is verified
            if ($user->email_verified_at === null) {
                $this->sendcode(); // Assuming this sends verification code
                return response()->json([
                    'success' => false,
                    'status' => 'email_not_verified',
                    'message' => 'Email verification required',
                    'redirect' => 'verify-email'
                ], 403);
            }

            // Handle search parameter
            $search = $request->query('search');
            
            $query = Transaction::where('userid', $user->id);
            
            if ($search && $search !== 'all') {
                $query->where('service', $search);
            }
            
            $transactions = $query->orderBy('created_at', 'desc')
                                ->get();

            // Add megabytes field for data transactions when possible
            // $transactions->transform(function ($tx) {
            //     if (strtolower($tx->service) === 'data') {
            //         $mb = null;
            //         if (!empty($tx->info)) {
            //             if (preg_match('/(\d+(?:\.\d+)?)(?:\s*)(GB|MB)/i', $tx->info, $m)) {
            //                 $num = (float) $m[1];
            //                 $unit = strtoupper($m[2]);
            //                 $mb = ($unit === 'GB') ? $num * 1024 : $num;
            //             }
            //         }

            //         $tx->megabytes = $mb !== null ? $this->formatHumanSize($mb) : null;
            //     }

            //     return $tx;
            // });
            
            // Get all service availabilities
            $serviceAvailabilities = ServiceAvailability::all();

            return response()->json([
                'success' => true,
                'message' => 'Stats retrieved successfully',
                'data' => [
                    'service_availabilities' => $serviceAvailabilities,
                    'transactions' => $transactions,
                    'user' => [
                        'id' => $user->id,
                        'fullname' => $user->firstname.'' .$user->lastname,
                        'balance' => $user->balance,
                        'email' => $user->email,
                        'email_verified' => $user->email_verified_at !== null
                    ]
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Server error',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    private function formatHumanSize($megabytes)
    {
        if ($megabytes === null) return null;
        $mb = (float) $megabytes;
        if ($mb >= 1024) {
            $gb = round($mb / 1024, 2);
            return rtrim(rtrim(number_format($gb, 2, '.', ''), '0'), '.') . 'GB';
        }
        if (fmod($mb, 1) === 0.0) {
            return intval($mb) . 'MB';
        }
        return rtrim(rtrim(number_format($mb, 2, '.', ''), '0'), '.') . 'MB';
    }
}
