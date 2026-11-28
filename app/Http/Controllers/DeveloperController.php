<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApiTokenRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeveloperController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Developer/Index', [
            'tokens' => $request->user()->tokens()->latest()->get([
                'id', 'name', 'abilities', 'last_used_at', 'created_at',
            ]),
            'newToken' => session('new_token'),
            'baseUrl' => config('app.url').'/api/v1',
        ]);
    }

    public function store(StoreApiTokenRequest $request): RedirectResponse
    {
        $token = $request->user()->createToken($request->string('name')->toString());

        return back()->with('new_token', $token->plainTextToken)->with('flash', [
            'type' => 'success',
            'message' => 'API token created. Copy it now — it will not be shown again.',
        ]);
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->where('id', $token)->delete();

        return back()->with('flash', ['type' => 'success', 'message' => 'API token revoked.']);
    }
}
