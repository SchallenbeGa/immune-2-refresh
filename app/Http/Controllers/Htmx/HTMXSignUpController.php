<?php

namespace App\Http\Controllers\HTMX;

use App\Domains\Identity\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\SignUpRequest;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class HTMXSignUpController extends Controller
{
    // Show the signup page
    public function index()
    {
        return view('auth.sign-up.partials.index')
            .view('components.navbar', ['navbar_active' => 'sign-up'])
            .view('components.htmx.head', [
                'page_title' => text('signup_page_title', 'Sign Up —'),
            ]);
    }

    // Handle signup
    public function signUp(SignUpRequest $request)
    {
        $validated = $request->safe()->only(['username', 'email', 'password']);

        $user = User::create([
            'role' => 1,
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        // Send email verification
        event(new Registered($user));

        // Log the user in
        auth()->login($user);

        // Return HTMX notice
        return response()->view('auth.verify-email-notice', [
            'message' => 'A verification link has been sent to your email. Please check your inbox.',
        ])->withHeaders([
            'HX-Replace-Url' => '/',
            'HX-Reswap' => 'innerHTML',
        ]);
    }

    // HTMX email verification notice page
    public function verifyEmailNotice()
    {
        return view('auth.verify-email-notice', [
            'message' => 'Please verify your email to continue.',
        ]);
    }

    // Resend verification email (HTMX-friendly)
    public function resendVerification(Request $request)
    {
        $request->user()->sendEmailVerificationNotification();

        return response()->view('auth.verify-email-notice', [
            'message' => 'Verification link resent. Please check your email.',
        ])->withHeaders([
            'HX-Reswap' => 'innerHTML',
        ]);
    }

    // HTMX live verification check
    public function verificationStatus(Request $request)
    {
        $user = $request->user();
        if ($user && $user->hasVerifiedEmail()) {
            return response('', 200)
                ->withHeaders([
                    'HX-Redirect' => '/htmx/home',
                ]);
        }

        return response('', 200); // Do nothing if not verified
    }
}
