<?php

namespace App\Actions;

use App\Exceptions\TextifyException;
use App\Models\SmsPurchase;
use App\Models\User;
use App\Services\Textify\TextifyClient;

final class PurchaseSmsCredits
{
    public function __construct(private readonly TextifyClient $client) {}

    /**
     * Start a mobile-money purchase of Pingo credits for one user.
     *
     * Pingo sends every message from its own provider account, so every purchase tops up
     * that account and the credits land only in this user's Pingo wallet. Buying for a
     * linked provider customer would put the SMS in their provider account, outside Pingo,
     * while Pingo still sent their messages from the shared account.
     *
     * @throws TextifyException
     */
    public function handle(
        User $user,
        int $quantity,
        float $amount,
        string $label,
        ?string $customerPhoneNumber,
    ): SmsPurchase {
        if (! $this->client->isConfigured()) {
            throw new TextifyException('SMS provider is not configured. Add your API key first.');
        }

        if (blank($customerPhoneNumber)) {
            throw new TextifyException('Enter your mobile money number so the payment prompt can be sent.');
        }

        $result = $this->client->purchase([
            'quantity' => $quantity,
            'amount' => $amount,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone_number' => $customerPhoneNumber,
        ]);

        $providerPurchaseId = trim((string) ($result['id'] ?? ''));

        // Without the provider's id the payment could never be matched back to this user.
        if ($providerPurchaseId === '') {
            throw new TextifyException('The payment provider did not confirm this order. No payment was requested; please try again.');
        }

        return $user->smsPurchases()->create([
            'buyer_name' => $user->name,
            'buyer_email' => $user->email,
            'provider_purchase_id' => $providerPurchaseId,
            'bundle_name' => $label,
            'quantity' => $quantity,
            'amount' => $amount,
            'status' => 'pending',
            'customer_phone_number' => $customerPhoneNumber,
            'reference' => $result['reference'] ?? null,
            'is_own_account' => true,
        ]);
    }
}
