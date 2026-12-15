<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    /**
     * Send the user to Google for authentication.
     */
    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->googleIsConfigured()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in is not configured yet.',
            ]);
        }

        $callbackHost = $this->callbackHost();

        if ($callbackHost !== null && $callbackHost['host'] !== $request->getHttpHost()) {
            return redirect()->away($callbackHost['root'].$request->getRequestUri());
        }

        return Socialite::driver('google')->redirect();
    }

    /**
     * Authenticate the user returned by Google.
     */
    public function callback(Request $request): RedirectResponse
    {
        if (! $this->googleIsConfigured()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in is not configured yet.',
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in failed. Please try again.',
            ]);
        }

        $email = mb_strtolower(trim((string) $googleUser->getEmail()));

        if ($email === '') {
            return redirect()->route('login')->withErrors([
                'email' => 'Google did not return an email address. Please try again.',
            ]);
        }

        if (in_array(data_get($googleUser->getRaw(), 'email_verified'), [false, 'false'], true)) {
            return redirect()->route('login')->withErrors([
                'email' => 'Your Google email address is not verified. Please verify it with Google and try again.',
            ]);
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user instanceof User) {
            $user = User::create([
                'name' => $googleUser->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
            ]);

            event(new Registered($user));
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * The host Google sends users back to, when the callback is an absolute URL.
     *
     * Sign-in must start on this same host, otherwise the session cookie that
     * holds the OAuth state is not sent with the callback and sign-in fails.
     *
     * @return array{host: string, root: string}|null
     */
    private function callbackHost(): ?array
    {
        $parts = parse_url((string) config('services.google.redirect'));

        if (! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $host = $parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        return ['host' => $host, 'root' => $parts['scheme'].'://'.$host];
    }

    /**
     * Determine whether Google OAuth credentials are available.
     */
    private function googleIsConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }
}
