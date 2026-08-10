<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    // 1. Redirect to Google's OAuth page
    public function redirect()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    // 2. Handle the callback from Google
    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
            $frontendUrl = env('FRONTEND_URL', 'https://freshmarkdrycleaners.co.ke');

            // Find existing customer or create a new one
            $customer = Customer::updateOrCreate(
                ['email' => $googleUser->getEmail()],
                [
                    'name' => $googleUser->getName(),
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'password' => null, // No password needed for Google auth
                    // Generate a random referral code if they are a new user
                    'referral_code' => Customer::where('email', $googleUser->getEmail())->exists() 
                        ? Customer::where('email', $googleUser->getEmail())->value('referral_code') 
                        : strtoupper(Str::random(6)),
                ]
            );

            // Mark email as verified if it isn't already (Google already verified it)
            if (!$customer->hasVerifiedEmail()) {
                $customer->markEmailAsVerified();
            }

            // Log the customer in using the web/sanctum guard
            Auth::guard('web')->login($customer, true);

            // Redirect back to the Next.js dashboard. 
            // Sanctum's stateful cookie is automatically attached to this redirect!
            return redirect()->to($frontendUrl . '/customer/dashboard');

        } catch (\Exception $e) {
            $frontendUrl = env('FRONTEND_URL', 'https://freshmarkdrycleaners.co.ke');
            return redirect()->to($frontendUrl . '/login?error=google_auth_failed');
        }
    }
}