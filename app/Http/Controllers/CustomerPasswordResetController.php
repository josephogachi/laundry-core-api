<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use App\Models\Customer;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Str;

class CustomerPasswordResetController extends Controller
{
    // 1. Verify Email Endpoint (Hit when customer clicks email link)
    public function verifyEmail(Request $request, $id, $hash)
    {
        $customer = Customer::findOrFail($id);

        if (!hash_equals((string) $hash, sha1($customer->getEmailForVerification()))) {
            return response()->json(['message' => 'Invalid verification link.'], 403);
        }

        if ($customer->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.']);
        }

        if ($customer->markEmailAsVerified()) {
            event(new Verified($customer));
        }

        return response()->json(['message' => 'Email verified successfully!']);
    }

    // 2. Resend Verification Email
    public function resendVerification(Request $request)
    {
        $customer = $request->user();

        if ($customer->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.'], 400);
        }

        $customer->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification link sent!']);
    }

    // 3. Send Password Reset Link
    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $customer = Customer::where('email', $request->email)->first();
        if (!$customer) {
            return response()->json(['message' => 'We cannot find a customer with that email address.'], 404);
        }

        // Using the customers password broker
        $status = Password::broker('customers')->sendResetLink(
            $request->only('email')
        );

        return $status == Password::RESET_LINK_SENT
            ? response()->json(['message' => 'Password reset link sent to your email!'])
            : response()->json(['message' => 'Unable to send reset link.'], 500);
    }

    // 4. Process Password Reset
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:6|confirmed',
        ]);

        $status = Password::broker('customers')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($customer, $password) {
                $customer->password = Hash::make($password);
                $customer->setRememberToken(Str::random(60));
                $customer->save();
            }
        );

        return $status == Password::PASSWORD_RESET
            ? response()->json(['message' => 'Password has been reset successfully!'])
            : response()->json(['message' => 'Invalid or expired reset token.'], 400);
    }
}