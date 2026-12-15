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

        $messageStats = $user->messages()
            ->toBase()
            ->selectRaw('count(*) as total, sum(case when status = ? then 1 else 0 end) as sent', [MessageStatus::Sent->value])
            ->first();

        return Inertia::render('Dashboard', [
            'stats' => [
                'credits' => $user->credits,
                'contacts' => $user->contacts()->count(),
                'contactLists' => $user->contactLists()->count(),
                'messages' => (int) $messageStats->total,
                'sentMessages' => (int) $messageStats->sent,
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
