<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Admin UserController
 * 
 * Allows the admin to manage all user accounts in the application, including resetting passwords
 * and adjusting wallet balances.
 */
class UserController extends Controller
{
    /**
     * Display a paginated list of all system users.
     */
    public function index()
    {
        // withCount('rentals') executes a lightweight SQL COUNT() query instead of 
        // downloading every entire rental record just to figure out the sum.
        $users = User::withCount('rentals')->latest()->paginate(15);
        return view('admin.users.index', compact('users'));
    }

    /**
     * Show form to create a new user.
     */
    public function create()
    {
        return view('admin.users.create');
    }

    /**
     * Store a newly created User.
     */
    public function store(Request $request)
    {
        // 1. Data Validation
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users', // Ensures no duplicate emails
            'password' => 'required|string|min:8|confirmed', // Confirmed forces a matching 'password_confirmation' field
            'role' => 'required|in:user,admin',
            'wallet_balance' => 'nullable|numeric|min:0',
        ]);

        // 2. Security: Never save plaintext passwords. Hash it!
        $validated['password'] = Hash::make($validated['password']);

        // 3. Default wallet to 0 if not provided
        $validated['wallet_balance'] = $validated['wallet_balance'] ?? 0;

        // 4. Save to database
        User::create($validated);

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    /**
     * Show edit user form.
     */
    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    /**
     * Update user details.
     */
    public function update(Request $request, User $user)
    {
        // 1. Validate Request Data
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            // Advanced Validation: Check if email is unique, BUT ignore this user's current email!
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role' => 'required|in:user,admin',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        // 2. Logic to detect if admin supplied a new password or left it blank
        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            // Remove the password key from the array so it doesn't overwrite the current password with NULL
            unset($validated['password']);
        }

        // 3. Update the record
        $user->update($validated);

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    /**
     * Adjust a user's wallet balance.
     * 
     * Route: POST /admin/users/{user}/wallet
     */
    public function updateWallet(Request $request, User $user)
    {
        $request->validate([
            'adjustment' => 'required|numeric',
        ]);

        $adjustment = round((float) $request->adjustment, 2);
        $newBalance = $user->wallet_balance + $adjustment;

        // Prevent negative balances
        if ($newBalance < 0) {
            return back()->with('error', 'Cannot reduce balance below $0.00. Current balance: $' . $user->wallet_balance);
        }

        $user->update(['wallet_balance' => $newBalance]);

        $action = $adjustment >= 0 ? 'credited' : 'debited';
        return back()->with('success', "Wallet {$action} by \$" . abs($adjustment) . ". New balance: \${$newBalance}");
    }

    /**
     * Delete user account.
     */
    public function destroy(User $user)
    {
        // Crucial safety check: Prevent the admin from accidentally deleting their own account!
        if (auth()->id() === $user->id) {
            return redirect()->route('admin.users.index')->with('error', 'You cannot delete yourself.');
        }

        $user->delete();
        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }
}
