<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
            // Google accounts never chose a password, so they confirm with their email address instead.
            'deleteConfirmation' => $request->user()->signed_in_with_google ? 'email' : 'password',
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->signed_in_with_google) {
            $request->validate([
                'email_confirmation' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    if (mb_strtolower(trim((string) $value)) !== mb_strtolower($user->email)) {
                        $fail('Type your email address exactly as shown to confirm.');
                    }
                }],
            ]);
        } else {
            $request->validate([
                'password' => ['required', 'current_password'],
            ]);
        }

        if ($user->is_admin && User::where('is_admin', true)->count() === 1) {
            throw ValidationException::withMessages([
                $user->signed_in_with_google ? 'email_confirmation' : 'password' => 'You are the only admin. Make another user an admin before deleting this account.',
            ]);
        }

        Auth::logout();

        DB::transaction(function () use ($user): void {
            // API tokens are not linked by a foreign key, so remove them with the account.
            $user->tokens()->delete();
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
