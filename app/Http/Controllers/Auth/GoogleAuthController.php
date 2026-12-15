<?php

namespace App\Http\Controllers\Auth;

use App\Actions\ImportGoogleContacts;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    private const INTENT_KEY = 'google_oauth_intent';

    private const INTENT_CONTACTS = 'contacts';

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
     * Ask a signed-in user's permission to read their Google Contacts, once, to import them.
     */
    public function importContacts(Request $request): RedirectResponse
    {
        if (! $this->googleIsConfigured()) {
            return redirect()->route('contacts.index')->with('flash', ['type' => 'error', 'message' => 'Google is not configured yet.']);
        }

        $callbackHost = $this->callbackHost();

        if ($callbackHost !== null && $callbackHost['host'] !== $request->getHttpHost()) {
            return redirect()->away($callbackHost['root'].$request->getRequestUri());
        }

        $request->session()->put(self::INTENT_KEY, self::INTENT_CONTACTS);

        return Socialite::driver('google')
            ->scopes([ImportGoogleContacts::SCOPE])
            ->with([
                'include_granted_scopes' => 'true',
                'prompt' => 'consent',
                'login_hint' => $request->user()->email,
            ])
            ->redirect();
    }

    /**
     * Authenticate the user returned by Google, or finish a contacts import.
     */
    public function callback(Request $request, ImportGoogleContacts $importGoogleContacts): RedirectResponse
    {
        if (! $this->googleIsConfigured()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in is not configured yet.',
            ]);
        }

        if ($request->session()->pull(self::INTENT_KEY) === self::INTENT_CONTACTS && $request->user() !== null) {
            return $this->finishContactsImport($request, $importGoogleContacts);
        }

        if ($request->user() !== null) {
            return redirect()->route('dashboard');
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
        $isNewUser = ! $user instanceof User;

        if ($isNewUser) {
            $user = User::create([
                'name' => $googleUser->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
            ]);

            event(new Registered($user));
        }

        if ($user->email_verified_at === null) {
            $user->email_verified_at = now();
        }

        // Keep the profile photo in step with the Google account.
        $avatar = $googleUser->getAvatar();

        if (is_string($avatar) && str_starts_with($avatar, 'https://')) {
            $user->avatar_url = $avatar;
        }

        $user->signed_in_with_google = true;
        $user->save();

        Auth::login($user);

        $request->session()->regenerate();

        if ($isNewUser) {
            // Offer to bring their Google Contacts in, instead of typing numbers by hand.
            return redirect()->route('contacts.index')->with('googleContactsPrompt', true);
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function finishContactsImport(Request $request, ImportGoogleContacts $importGoogleContacts): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('contacts.index')->with('flash', ['type' => 'error', 'message' => 'Google did not finish the import. Please try again.']);
        }

        if (! in_array(ImportGoogleContacts::SCOPE, (array) $googleUser->approvedScopes, true)) {
            return redirect()->route('contacts.index')->with('flash', [
                'type' => 'error',
                'message' => 'Pingo needs permission to see your contacts. Tick the contacts box on the Google screen and try again.',
            ]);
        }

        try {
            $result = $importGoogleContacts->handle($request->user(), (string) $googleUser->token);
        } catch (RequestException $exception) {
            report($exception);

            return redirect()->route('contacts.index')->with('flash', ['type' => 'error', 'message' => 'Google Contacts could not be read. Please try again later.']);
        }

        $message = "{$result['imported']} contact(s) imported from Google";
        $message .= $result['skipped'] > 0 ? ", {$result['skipped']} already in Pingo" : '';
        $message .= $result['invalid'] > 0 ? ", {$result['invalid']} skipped (not a Kenyan, Tanzanian or Ugandan mobile number)" : '';
        $message .= $result['group_id'] !== null ? '. They are in the "'.ImportGoogleContacts::GROUP_NAME.'" group.' : '.';

        return redirect()->route('contacts.index')->with('flash', ['type' => 'success', 'message' => $message]);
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
