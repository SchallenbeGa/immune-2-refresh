<?php

namespace App\Http\Controllers\HTMX;

use App\Domains\Identity\Models\SSOProvider;
use App\Domains\Identity\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\SignInRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\MessageBag;
use Laravel\Socialite\Facades\Socialite;

class HTMXSignInController extends Controller
{
    public function index()
    {
        $html = view('components.htmx.head', [
            'page_title' => text('signin_page_title', 'Sign In —'),
        ])->render()
            . view('components.navbar', [
                'navbar_active' => 'sign-in',
            ])->render()
            . view('auth.sign-in.partials.index')->render();

        return response($html);
    }

    public function signIn(SignInRequest $request)
    {
        $validated = $request->safe()->only(['email', 'password']);

        if (RateLimiter::tooManyAttempts($request->ip(), 5)) {
            abort(429, 'Too many login attempts. Try again later.');
        }

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($request->ip(), 60);

            $errors = new MessageBag([
                'email' => text('credentials_mismatch'),
            ]);

            return response()->view('components.form-error-message', [
                'errors' => $errors,
                'oldEmail' => $request->email,
            ])->withHeaders([
                        'HX-Reswap' => 'innerHTML show:top',
                        'HX-Retarget' => '#sign-in-form-messages',
                    ]);
        }

        if (is_null($user->email_verified_at)) {
            // Optionally, you can resend verification email
            $user->sendEmailVerificationNotification();

            $errors = new MessageBag([
                'email' => 'Your email is not verified yet. We just sent you a verification link.',
            ]);

            return response()->view('components.form-error-message', [
                'errors' => $errors,
                'oldEmail' => $request->email,
            ])->withHeaders([
                        'HX-Reswap' => 'innerHTML show:top',
                        'HX-Retarget' => '#sign-in-form-messages',
                    ]);
        }

        if (Hash::needsRehash($user->password)) {
            $user->update([
                'password' => Hash::make($validated['password']),
            ]);
        }

        RateLimiter::clear($request->ip());
        auth()->login($user);

        // Check if there is an intended URL stored in session
        $intended = redirect()->intended('/')->getTargetUrl();

        if ($intended && $intended !== url('/')) {
            return response('')->withHeaders([
                'HX-Redirect' => $intended,
            ]);
        }

        return $this->renderHome();
    }

    public function logout()
    {
        auth()->logout();

        return $this->renderHome();
    }

    /**
     * Redirect to provider (Google, Microsoft, etc.)
     */
    public function redirectToProvider(string $provider)
    {
        // 1. Load provider record from DB
        $record = SSOProvider::where('key', $provider)->firstOrFail();

        // 2. Inject dynamic config for Socialite
        config([
            "services.$provider" => [
                'client_id' => $record->client_id,
                'client_secret' => $record->client_secret,
                'redirect' => url("/auth/$provider/callback"),
            ],
        ]);

        // 3. Proceed normally
        try {
            return Socialite::driver($provider)->redirect();
        } catch (\InvalidArgumentException $e) {
            return redirect('/sign-in')->withErrors(['login' => "Driver [{$provider}] not supported."]);
        }
    }

    /**
     * Handle callback from provider
     */
    public function handleProviderCallback(string $provider)
    {
        $record = SSOProvider::where('key', $provider)->firstOrFail();

        // 2. Inject config again (Socialite also needs it for callback)
        config([
            "services.$provider" => [
                'client_id' => $record->client_id,
                'client_secret' => $record->client_secret,
                'redirect' => url("/auth/$provider/callback"),
            ],
        ]);

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Exception $e) {
            return redirect('/sign-in')->withErrors(['login' => 'Login with ' . ucfirst($provider) . ' failed.']);
        }

        // Find or create the user
        $user = User::updateOrCreate(
            ['email' => $socialUser->getEmail()],
            [
                'name' => $socialUser->getName(),
                'role' => 1,
                'username' => $socialUser->getName() . uniqid() ?? 'socialuser' . uniqid(),
                'email' => $socialUser->getEmail() ?? '',
                'provider' => $provider,
                'password' => Hash::make(uniqid()), // Random password
                'provider_id' => $socialUser->getId(),
                'avatar' => $socialUser->getAvatar(),
            ]
        );

        Auth::login($user, true);
        $cookie = cookie('last_sso_provider', $provider, 60 * 24 * 365); // minutes

        return redirect('/')
            ->withCookie($cookie);
    }

    /**
     * Render home view consistently
     */
    private function renderHome()
    {
        $html = view('home.partials.index')->render()
            . view('components.navbar', ['navbar_active' => 'home'])->render()
            . view('components.htmx.head', ['page_title' => 'Home —'])->render();

        return response($html)->withHeaders([
            'HX-Push-Url' => '/',
        ]);
    }
}
