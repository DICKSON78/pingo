<?php

namespace App\Http\Controllers;

use App\Models\SmsPackage;
use App\Models\SmsPricingTier;
use App\Services\Sms\SmsPricing;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CreditTransactionController extends Controller
{
    /**
     * Display the credit transaction history and the owner's own packages.
     */
    public function index(Request $request, TextifyClient $client): Response
    {
        return Inertia::render('Transactions/Index', [
            'transactions' => $request->user()->creditTransactions()->latest()->paginate(15),
            'credits' => $request->user()->credits,
            'packages' => SmsPackage::where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'credits', 'price', 'is_active']),
            'purchases' => $request->user()->smsPurchases()->latest()->take(5)->get(),
            'tiers' => SmsPricingTier::orderBy('sort_order')->get(['id', 'min_quantity', 'max_quantity', 'price_per_sms']),
            'minAmount' => SmsPricing::MIN_AMOUNT,
            'gatewayConfigured' => $client->isConfigured(),
        ]);
    }
}
