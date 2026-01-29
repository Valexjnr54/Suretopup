<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\EbillsService;
use App\Models\User;
use App\Models\Nin;
use App\Models\Cac;
use App\Models\Transaction;
use App\Models\Referral;

class DashboardController extends Controller
{
    public function index(EbillsService $ebills) 
    {
        $response = $ebills->balance();
        $result = $response['data']['data'];

        $users = User::count();
        $nin = Nin::count();
        $cac = Cac::count();
        $transactions = Transaction::count();
        $referral = Referral::count();
        $wallet_balance = $result['balance'];
        $users_balance = User::sum('balance');
        $transactions_amount = Transaction::sum('amount');
        $total_credit = Transaction::where('type', 'Credit')->sum('amount');
        $total_debit = Transaction::where('type', 'Debit')->sum('amount');
        $total_credit_amount_today = Transaction::where('type', 'Credit')
                    ->whereDate('created_at', now()->toDateString())
                    ->sum('amount');
                    
        $total_debit_amount_today = Transaction::where('type', 'Debit')
                    ->whereDate('created_at', now()->toDateString())
                    ->sum('amount');

        return response()->json([
            'success' => true,
            'data' => [
                'users' => $users,
                'transactions' => $transactions,
                'referral' => $referral,
                'ebills_wallet_balance' => $wallet_balance,
                'total_users_balance' => $users_balance,
                'total_transaction_amount' => $transactions_amount,
                'total_credited_amount' => $total_credit,
                'total_debited_amount' => $total_debit,
                'total_credited_amount_today' => $total_credit_amount_today,
                'total_debited_amount_today' => $total_debit_amount_today,
                'total_nin' => $nin,
                'total_cac' => $cac
            ]

        ]);
    }
}
