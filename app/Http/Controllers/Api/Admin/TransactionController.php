<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Transaction;

class TransactionController extends Controller
{
    public function index(Request $request)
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
            // Get pagination parameters with defaults
            $perPage = $request->get('per_page', 15);
            $page = $request->get('page', 1);
            
            // Get sorting parameters
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            
            // Validate sort parameters
            $validSortFields = ['created_at', 'updated_at', 'amount', 'type', 'status'];
            $sortBy = in_array($sortBy, $validSortFields) ? $sortBy : 'created_at';
            $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc']) ? $sortOrder : 'desc';

            // Get filter parameters
            $type = $request->get('type');
            $status = $request->get('status');
            $search = $request->get('search');

            // Build query with filters
            $transactionsQuery = Transaction::query();
            
            if ($type) {
                $transactionsQuery->where('type', $type);
            }
            
            if ($status) {
                $transactionsQuery->where('status', $status);
            }
            
            if ($search) {
                $transactionsQuery->where(function ($query) use ($search) {
                    $query->where('description', 'like', '%' . $search . '%')
                        ->orWhere('reference', 'like', '%' . $search . '%')
                        ->orWhere('service', 'like', '%' . $search . '%');
                });
            }

            // Get transactions with pagination and sorting
            $transactions = $transactionsQuery->orderBy($sortBy, $sortOrder)
                ->paginate($perPage, ['*'], 'page', $page);

            // Eager load user relationships to avoid N+1 queries
            $transactions->load(['user' => function ($query) {
                $query->select('id', 'email', 'firstname', 'lastname');
            }]);

            // Transform transactions to include user data
            $transformedTransactions = $transactions->getCollection()->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'user_id' => $transaction->userid,
                    'user_email' => $transaction->user ? $transaction->user->email : null,
                    'user_firstname' => $transaction->user ? $transaction->user->firstname : null,
                    'user_lastname' => $transaction->user ? $transaction->user->lastname : null,
                    'type' => $transaction->type,
                    'amount' => (float) $transaction->amount,
                    'description' => $transaction->description,
                    'reference' => $transaction->reference,
                    'status' => $transaction->status,
                    'service' => $transaction->service,
                    'previous_balance' => $transaction->previous_balance ? (float) $transaction->previous_balance : null,
                    'new_balance' => $transaction->new_balance ? (float) $transaction->new_balance : null,
                    'created_at' => $transaction->created_at,
                    'updated_at' => $transaction->updated_at,
                    'formatted_amount' => 'NGN ' . number_format($transaction->amount, 2),
                    'formatted_previous_balance' => $transaction->previous_balance ? 'NGN ' . number_format($transaction->previous_balance, 2) : null,
                    'formatted_new_balance' => $transaction->new_balance ? 'NGN ' . number_format($transaction->new_balance, 2) : null,
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Transactions retrieved successfully',
                'data' => [
                    'transactions' => $transformedTransactions,
                    'pagination' => [
                        'current_page' => $transactions->currentPage(),
                        'per_page' => $transactions->perPage(),
                        'total' => $transactions->total(),
                        'last_page' => $transactions->lastPage(),
                        'from' => $transactions->firstItem(),
                        'to' => $transactions->lastItem(),
                    ],
                    'filters' => [
                        'type' => $type,
                        'status' => $status,
                        'search' => $search,
                        'sort_by' => $sortBy,
                        'sort_order' => $sortOrder,
                    ],
                    'summary' => [
                        'total_transactions' => $transactions->total(),
                        'credit_transactions' => $type ? null : Transaction::where('type', 'credit')->count(),
                        'debit_transactions' => $type ? null : Transaction::where('type', 'debit')->count(),
                        'successful_transactions' => $status ? null : Transaction::where('status', 'successful')->count(),
                        'failed_transactions' => $status ? null : Transaction::where('status', 'failed')->count(),
                    ]
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Transactions retrieval failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve transactions',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
}
