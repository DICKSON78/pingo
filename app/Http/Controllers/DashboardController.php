<?php

namespace App\Http\Controllers;

use App\MessageStatus;
use App\Models\BusinessCapital;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the dashboard with account activity.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Dashboard', [
            'stats' => [
                'credits' => $user->credits,
                'contacts' => $user->contacts()->count(),
                'contactLists' => $user->contactLists()->count(),
                'messages' => $user->messages()->count(),
                'sentMessages' => $user->messages()->where('status', MessageStatus::Sent->value)->count(),
            ],
            'recentMessages' => $user->messages()
                ->latest()
                ->take(5)
                ->get(['id', 'body', 'status', 'recipient_count', 'created_at']),
            'recentTransactions' => $user->creditTransactions()
                ->latest()
                ->take(5)
                ->get(['id', 'type', 'amount', 'balance_after', 'description', 'created_at']),
            'isAdmin' => $user->is_admin,
            'capitalInvested' => $user->is_admin ? (float) BusinessCapital::sum('amount') : null,
        ]);
    }
}
