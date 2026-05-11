<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * WalletController
 * 
 * Handles user self-service wallet deposits.
 * This is a simulated system — no real payment gateway.
 */
class WalletController extends Controller
{
    /**
     * Deposit funds into the authenticated user's wallet.
     * 
     * Route: POST /wallet/deposit
     */
    public function deposit(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1|max:500',
        ]);

        $user = Auth::user();
        $amount = round((float) $request->amount, 2);

        $user->increment('wallet_balance', $amount);

        return back()->with('success', "Successfully deposited \${$amount} into your wallet.");
    }
}
