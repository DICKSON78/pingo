<?php

namespace App\Http\Controllers\Admin;

use App\CreditTransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\TopUpRequest;
use App\Http\Requests\UpdateUserTextifyRequest;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display all customers for credit management.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Users/Index', [
            'users' => User::query()
                ->withCount(['messages', 'contacts'])
                ->latest()
                ->paginate(15),
        ]);
    }

    /**
     * Add credits to a customer account.
     */
    public function topUp(TopUpRequest $request, User $user, CreditService $creditService): RedirectResponse
    {
        $amount = $request->integer('amount');

        $creditService->credit(
            $user,
            $amount,
            CreditTransactionType::Purchase,
            $request->validated('description') ?? 'Credit top-up by administrator',
        );

        return back()->with('flash', [
            'type' => 'success',
            'message' => "Added {$amount} credit(s) to {$user->name}.",
        ]);
    }

    /**
     * Link a customer to their Textify customer ID.
     */
    public function updateTextify(UpdateUserTextifyRequest $request, User $user): RedirectResponse
    {
        $user->forceFill([
            'provider_customer_id' => $request->input('provider_customer_id') ?: null,
        ])->save();

        return back()->with('flash', [
            'type' => 'success',
            'message' => "Provider customer updated for {$user->name}.",
        ]);
    }
}
