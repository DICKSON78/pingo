<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmsPurchase;
use App\PurchaseStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseController extends Controller
{
    /**
     * Every customer's credit purchases, newest first, with sales totals.
     */
    public function index(Request $request): Response
    {
        $status = PurchaseStatus::tryFrom((string) $request->query('status'));
        $search = trim((string) $request->query('search'));

        $purchases = SmsPurchase::query()
            ->with('user:id,name,email')
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';

                $query->where(fn (Builder $query) => $query
                    ->where('buyer_name', 'like', $term)
                    ->orWhere('buyer_email', 'like', $term)
                    ->orWhere('customer_phone_number', 'like', $term)
                    ->orWhere('reference', 'like', $term));
            })
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (SmsPurchase $purchase): array => [
                'id' => $purchase->id,
                'buyer_name' => $purchase->user?->name ?? $purchase->buyer_name ?? 'Deleted account',
                'buyer_email' => $purchase->user?->email ?? $purchase->buyer_email,
                'account_deleted' => $purchase->user === null,
                'bundle_name' => $purchase->bundle_name,
                'quantity' => $purchase->quantity,
                'amount' => (float) $purchase->amount,
                'status' => $purchase->status->value,
                'phone_number' => $purchase->customer_phone_number,
                'reference' => $purchase->reference,
                'failure_reason' => $purchase->failure_reason,
                'created_at' => $purchase->created_at,
            ]);

        $byStatus = SmsPurchase::query()
            ->selectRaw('status, count(*) as purchases, coalesce(sum(amount), 0) as amount, coalesce(sum(quantity), 0) as quantity')
            ->groupBy('status')
            ->get()
            ->keyBy(fn (SmsPurchase $row): string => $row->status->value);
        $paid = $byStatus->get(PurchaseStatus::Paid->value);
        $pending = $byStatus->get(PurchaseStatus::Pending->value);
        $paidPurchases = SmsPurchase::where('status', PurchaseStatus::Paid);

        return Inertia::render('Admin/Purchases/Index', [
            'purchases' => $purchases,
            'filters' => ['status' => $status?->value, 'search' => $search],
            'totals' => [
                'paidAmount' => (float) ($paid->amount ?? 0),
                'paidSms' => (int) ($paid->quantity ?? 0),
                'paidCount' => (int) ($paid->purchases ?? 0),
                'paidThisMonth' => (float) (clone $paidPurchases)->where('created_at', '>=', Carbon::now()->startOfMonth())->sum('amount'),
                'pendingAmount' => (float) ($pending->amount ?? 0),
                'pendingCount' => (int) ($pending->purchases ?? 0),
                'buyers' => (clone $paidPurchases)->distinct()->count('buyer_email'),
            ],
            'statusCounts' => collect(PurchaseStatus::cases())->mapWithKeys(fn (PurchaseStatus $case): array => [
                $case->value => (int) ($byStatus->get($case->value)->purchases ?? 0),
            ]),
        ]);
    }
}
