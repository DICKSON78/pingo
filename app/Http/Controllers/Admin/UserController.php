<?php

namespace App\Http\Controllers\Admin;

use App\CreditTransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\TopUpRequest;
use App\Http\Requests\UpdateUserTextifyRequest;
use App\Models\User;
use App\Services\Billing\CreditBacking;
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
    public function topUp(TopUpRequest $request, User $user, CreditService $creditService, CreditBacking $backing): RedirectResponse
    {
        $amount = $request->integer('amount');

        // A top-up must be backed by provider SMS no one owns, or it would be paid for with other users' credits.
        $unallocated = $backing->unallocated(fresh: true);

        if ($unallocated !== null && $amount > $unallocated) {
            return back()->with('flash', [
                'type' => 'error',
                'message' => "Only {$unallocated} credit(s) in the provider account are not owned by anyone. Top up the provider account first, then add credits.",
            ]);
        }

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
