<?php

namespace App\Http\Controllers\Admin;

use App\CreditTransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCapitalRequest;
use App\Models\BusinessCapital;
use App\Models\SmsPurchase;
use App\PurchaseStatus;
use App\Services\Billing\CreditBacking;
use App\Services\CreditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CapitalController extends Controller
{
    /**
     * Display the owner's capital contributions and how the provider balance is shared out.
     */
    public function index(Request $request, CreditBacking $backing): Response
    {
        $allocated = $backing->allocated();
        $walletBalance = fn (): ?int => app()->runningUnitTests() ? null : $backing->providerBalance();

        return Inertia::render('Admin/Capital/Index', [
            'capitals' => BusinessCapital::with('user')->latest()->paginate(15),
            'totalCapital' => (float) BusinessCapital::sum('amount'),
            'totalPaidPurchases' => (float) SmsPurchase::where('status', PurchaseStatus::Paid)->sum('amount'),
            'pendingPurchasesTotal' => (float) SmsPurchase::where('status', PurchaseStatus::Pending)->sum('amount'),
            // The provider balance is a live call, so it loads after the page renders.
            'walletBalance' => Inertia::defer($walletBalance, 'provider'),
            'allocatedCredits' => $allocated,
            'unallocatedCredits' => Inertia::defer(function () use ($walletBalance, $allocated): ?int {
                $balance = $walletBalance();

                return $balance === null ? null : max(0, $balance - $allocated);
            }, 'provider'),
            'pingoCredits' => $request->user()->credits,
        ]);
    }

    /**
     * Move provider SMS that no user owns into the admin's own wallet.
     *
     * Credits customers bought stay theirs: only the surplus over every wallet is claimed.
     */
    public function syncBalance(Request $request, CreditBacking $backing, CreditService $creditService): RedirectResponse
    {
        $unallocated = $backing->unallocated(fresh: true);

        if ($unallocated === null) {
            return back()->with('flash', ['type' => 'error', 'message' => 'The provider balance could not be read. Try again.']);
        }

        if ($unallocated === 0) {
            return back()->with('flash', [
                'type' => 'info',
                'message' => 'There are no unallocated credits: every SMS in the provider account already belongs to a user.',
            ]);
        }

        $creditService->credit(
            $request->user(),
            $unallocated,
            CreditTransactionType::Adjustment,
            'Claimed unallocated provider credits',
        );

        return back()->with('flash', [
            'type' => 'success',
            'message' => "{$unallocated} unallocated credit(s) added to your wallet. Customers' credits were not touched.",
        ]);
    }

    /**
     * Record a new capital contribution.
     */
    public function store(StoreCapitalRequest $request): RedirectResponse
    {
        $request->user()->capitals()->create($request->validated());

        return back()->with('flash', ['type' => 'success', 'message' => 'Capital contribution recorded.']);
    }

    /**
     * Remove the given contribution.
     */
    public function destroy(BusinessCapital $capital): RedirectResponse
    {
        $capital->delete();

        return back()->with('flash', ['type' => 'success', 'message' => 'Capital contribution removed.']);
    }
}
