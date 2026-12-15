<?php

namespace App\Http\Controllers;

use App\Actions\RotateApiToken;
use App\ApiTokenScope;
use App\Http\Requests\StoreApiTokenRequest;
use App\Models\PersonalAccessToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeveloperController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Developer/Index', [
            'tokens' => $request->user()->tokens()->latest()->get()
                ->map(fn (PersonalAccessToken $token): array => [
                    'id' => $token->id,
                    'name' => $token->name,
                    'scopes' => $token->abilities,
                    'last_used_at' => $token->last_used_at?->toIso8601String(),
                    'expires_at' => $token->expires_at?->toIso8601String(),
                    'rotated_at' => $token->rotated_at?->toIso8601String(),
                    'created_at' => $token->created_at?->toIso8601String(),
                    'is_expired' => $token->isExpired(),
                ]),
            'scopes' => array_map(fn (ApiTokenScope $scope): array => [
                'value' => $scope->value,
                'description' => $scope->description(),
            ], ApiTokenScope::cases()),
            'expiryOptions' => StoreApiTokenRequest::EXPIRY_OPTIONS_IN_DAYS,
            'rotationGraceHours' => (int) config('sanctum.rotation_grace_hours'),
            'newToken' => session('new_token'),
            'baseUrl' => config('app.url').'/api/v1',
        ]);
    }

    public function store(StoreApiTokenRequest $request): RedirectResponse
    {
        $expiresInDays = $request->integer('expires_in_days');

        $token = $request->user()->createToken(
            $request->string('name')->toString(),
            $request->array('scopes'),
            $expiresInDays > 0 ? now()->addDays($expiresInDays) : null,
        );

        return back()->with('new_token', $token->plainTextToken)->with('flash', [
            'type' => 'success',
            'message' => 'API token created. Copy it now, because it will not be shown again.',
        ]);
    }

    /**
     * Replace a token with a new secret while the old one keeps working for the grace period.
     */
    public function rotate(Request $request, int $token, RotateApiToken $rotateApiToken): RedirectResponse
    {
        $existingToken = $request->user()->tokens()->whereKey($token)->usable()->whereNull('rotated_at')->first();

        if ($existingToken === null) {
            return back()->with('flash', [
                'type' => 'error',
                'message' => 'This token has already been replaced or has expired, so it cannot be rotated.',
            ]);
        }

        $replacement = $rotateApiToken->handle($request->user(), $existingToken);
        $graceHours = (int) config('sanctum.rotation_grace_hours');

        return back()->with('new_token', $replacement->plainTextToken)->with('flash', [
            'type' => 'success',
            'message' => "New token created. Copy it now. The old token keeps working for {$graceHours} hours.",
        ]);
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->whereKey($token)->delete();

        return back()->with('flash', ['type' => 'success', 'message' => 'API token revoked. It stopped working immediately.']);
    }
}
