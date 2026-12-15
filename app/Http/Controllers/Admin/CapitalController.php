<?php

namespace App\Http\Controllers\Admin;

use App\CreditTransactionType;
use App\Exceptions\TextifyException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCapitalRequest;
use App\Models\BusinessCapital;
use App\Models\SmsPurchase;
use App\PurchaseStatus;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class CapitalController extends Controller
{
    /**
     * Display the owner's capital contributions.
     */
    public function index(Request $request, TextifyClient $client): Response
    {
        $walletBalance = null;

        if (! app()->runningUnitTests() && $client->isConfigured()) {
            try {
                $balance = Cache::remember('textify.balance', now()->addMinute(), fn () => $client->balance());
                $walletBalance = (int) ($balance['sms_balance'] ?? 0);
            } catch (TextifyException) {
                $walletBalance = null;
            }
        }

        return Inertia::render('Admin/Capital/Index', [
            'capitals' => BusinessCapital::with('user')->latest()->paginate(15),
            'totalCapital' => (float) BusinessCapital::sum('amount'),
            'totalPaidPurchases' => (float) SmsPurchase::where('status', PurchaseStatus::Paid)->sum('amount'),
            'pendingPurchasesTotal' => (float) SmsPurchase::where('status', PurchaseStatus::Pending)->sum('amount'),
            'walletBalance' => $walletBalance,
            'pingoCredits' => $request->user()->credits,
        ]);
    }

    /**
     * Sync the owner's Pingo credits with the real wallet balance.
     */
    public function syncBalance(Request $request, TextifyClient $client): RedirectResponse
    {
        try {
            $balance = $client->balance();
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        $newBalance = (int) ($balance['sms_balance'] ?? 0);
        $user = $request->user();
        $difference = $newBalance - $user->credits;

        $user->forceFill(['credits' => $newBalance])->save();

        $user->creditTransactions()->create([
            'type' => CreditTransactionType::Adjustment,
            'amount' => $difference,
            'balance_after' => $newBalance,
            'description' => 'Synced from SMS wallet',
        ]);

        Cache::forget('textify.balance');

        return back()->with('flash', [
            'type' => 'success',
            'message' => "Synced. Pingo wallet now shows {$newBalance} credits from the provider wallet.",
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
