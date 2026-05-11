<?php
 
namespace App\Http\Controllers\Auth;
 
use App\Http\Controllers\Controller;
use App\Models\EmailVerification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Auth\Events\Registered;
 
class EmailVerificationController extends Controller
{
    /**
     * Show the verification code input form.
     */
    public function show(Request $request)
    {
        $email = $request->email;
        return view('auth.verify-code', compact('email'));
    }
 
    /**
     * Verify the code and finalize registration.
     */
    public function verify(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:email_verifications,email',
            'code' => 'required|string|size:6',
        ]);
 
        $verification = EmailVerification::where('email', $request->email)
            ->where('code', $request->code)
            ->where('expires_at', '>', now())
            ->first();
 
        if (!$verification) {
            return back()->withErrors(['code' => 'Invalid or expired verification code.']);
        }
 
        // Create the user
        $user = User::create([
            'name' => $verification->name,
            'email' => $verification->email,
            'password' => $verification->password, // Already hashed
            'email_verified_at' => now(),
        ]);
 
        // Delete verification record
        $verification->delete();
 
        event(new Registered($user));
 
        Auth::login($user);
 
        return redirect()->route('dashboard')->with('success', 'Email verified and registration complete!');
    }
}
