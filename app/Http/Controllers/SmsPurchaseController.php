<?php

namespace App\Http\Controllers;

use App\Actions\ConfirmSmsPurchase;
use App\Actions\PurchaseSmsCredits;
use App\Exceptions\TextifyException;
use App\Http\Requests\StoreSmsPurchaseRequest;
use App\Models\SmsPackage;
use App\Models\SmsPurchase;
use App\PurchaseStatus;
use App\Services\Sms\SmsPricing;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\RedirectResponse;

class SmsPurchaseController extends Controller
{
    /**
     * Start a purchase through Textify, from a custom budget or a package.
     */
    public function store(
        StoreSmsPurchaseRequest $request,
        PurchaseSmsCredits $purchaseSmsCredits,
        SmsPricing $pricing,
    ): RedirectResponse {
        $amountInput = $request->input('amount');

        if (filled($amountInput)) {
            $resolved = $pricing->forAmount((float) $amountInput);

            if ($resolved === null) {
                return back()
                    ->with('flash', ['type' => 'error', 'message' => 'Enter an amount of at least 1,000 TZS.'])
                    ->withInput();
            }

            $quantity = $resolved['quantity'];
            $amount = $resolved['total'];
            $label = 'Custom · '.$resolved['rate'].' TZS/SMS';
        } else {
            $package = SmsPackage::findOrFail($request->integer('package_id'));
            $quantity = $package->credits;
            $amount = (float) $package->price;
            $label = $package->name;
        }

        try {
            $purchase = $purchaseSmsCredits->handle(
                $request->user(),
                $quantity,
                $amount,
                $label,
                $request->input('customer_phone_number'),
            );
        } catch (TextifyException $exception) {
            return back()
                ->with('flash', ['type' => 'error', 'message' => $exception->getMessage()])
                ->withInput();
        }

        $promptMessage = filled($purchase->customer_phone_number)
            ? " USSD prompt sent to {$purchase->customer_phone_number}."
            : '';

        return back()->with('flash', [
            'type' => 'success',
            'message' => "Package ordered: {$purchase->quantity} SMS credits.{$promptMessage} Your balance is updated once payment is confirmed.",
        ]);
    }

    /**
     * Re-check a pending purchase with Textify and settle it when paid.
     */
    public function check(
        SmsPurchase $purchase,
        TextifyClient $client,
        ConfirmSmsPurchase $confirmSmsPurchase,
    ): RedirectResponse {
        if ($purchase->status === PurchaseStatus::Paid) {
            return back()->with('flash', ['type' => 'success', 'message' => 'This purchase is already paid.']);
        }

        if ($purchase->status === PurchaseStatus::Canceled) {
            return back()->with('flash', ['type' => 'info', 'message' => 'This purchase was canceled. No payment was taken.']);
        }

        if ($purchase->status === PurchaseStatus::Failed) {
            return back()->with('flash', ['type' => 'error', 'message' => 'This payment failed at the provider. No credits were added.']);
        }

        try {
            $status = $client->purchaseStatus((string) $purchase->provider_purchase_id);
        } catch (TextifyException $exception) {
            if (str_contains(mb_strtolower($exception->getMessage()), 'pending')) {
                return back()->with('flash', [
                    'type' => 'success',
                    'message' => 'Payment is still pending on your phone. Approve the USSD prompt, then check again.',
                ]);
            }

            if ($this->isPaymentCanceled($exception)) {
                $purchase->update([
                    'status' => PurchaseStatus::Canceled,
                    'failure_reason' => $exception->getMessage(),
                ]);

                return back()->with('flash', ['type' => 'error', 'message' => 'Payment canceled. No credits were added.']);
            }

            if ($this->isPaymentFailure($exception)) {
                $purchase->update([
                    'status' => PurchaseStatus::Failed,
                    'failure_reason' => $exception->getMessage(),
                ]);

                return back()->with('flash', ['type' => 'error', 'message' => 'This payment failed at the provider. No credits were added.']);
            }

            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        if (in_array($status['status'] ?? null, ['canceled', 'cancelled'], true)) {
            $purchase->update([
                'status' => PurchaseStatus::Canceled,
                'failure_reason' => 'Payment canceled at the provider.',
            ]);

            return back()->with('flash', ['type' => 'error', 'message' => 'Payment canceled. No credits were added.']);
        }

        if (($status['status'] ?? null) === 'failed') {
            $purchase->update([
                'status' => PurchaseStatus::Failed,
                'failure_reason' => 'Payment failed at the provider.',
            ]);

            return back()->with('flash', ['type' => 'error', 'message' => 'This payment failed at the provider. No credits were added.']);
        }

        if (($status['status'] ?? null) === 'paid') {
            $confirmSmsPurchase->handle($purchase);

            return back()->with('flash', [
                'type' => 'success',
                'message' => "Payment confirmed. {$purchase->quantity} SMS credits added to your wallet.",
            ]);
        }

        return back()->with('flash', [
            'type' => 'success',
            'message' => 'Payment is still pending on your phone. Approve the USSD prompt, then check again.',
        ]);
    }

    /**
     * Cancel a pending order the customer no longer wants to pay for.
     */
    public function cancel(SmsPurchase $purchase): RedirectResponse
    {
        if ($purchase->status === PurchaseStatus::Paid) {
            return back()->with('flash', ['type' => 'success', 'message' => 'This purchase is already paid.']);
        }

        if ($purchase->status !== PurchaseStatus::Canceled) {
            $purchase->update([
                'status' => PurchaseStatus::Canceled,
                'failure_reason' => 'Canceled by customer.',
            ]);
        }

        return back()->with('flash', ['type' => 'success', 'message' => 'Order canceled. No payment was taken.']);
    }

    /**
     * Whether the customer canceled the payment at the provider.
     */
    private function isPaymentCanceled(TextifyException $exception): bool
    {
        $status = $exception->status;

        return $status !== null
            && $status >= 400
            && $status < 500
            && str_contains(mb_strtolower($exception->getMessage()), 'cancel');
    }

    /**
     * Whether the provider definitively rejected the payment (not a transient failure).
     */
    private function isPaymentFailure(TextifyException $exception): bool
    {
        $status = $exception->status;

        return $status !== null
            && $status >= 400
            && $status < 500
            && str_contains(mb_strtolower($exception->getMessage()), 'fail');
    }
}
