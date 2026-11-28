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
     * Start a package purchase for one of the owner's customers.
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

        $customerId = $user->provider_customer_id;

        if (blank($customerId)) {
            try {
                $customer = collect($this->client->customers($user->email))
                    ->first(fn (array $item) => strcasecmp((string) ($item['email_address'] ?? ''), $user->email) === 0);
                $customerId = is_array($customer) ? (string) $customer['id'] : null;
            } catch (TextifyException) {
                $customerId = null;
            }
        }

        $isOwnAccount = blank($customerId);

        if ($isOwnAccount && blank($customerPhoneNumber)) {
            throw new TextifyException('Enter your M-Pesa phone number so the payment prompt can be sent.');
        }

        $payload = [
            'quantity' => $quantity,
            'amount' => $amount,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
        ];

        if (! $isOwnAccount) {
            $payload['user_id'] = $customerId;
        }

        if (filled($customerPhoneNumber)) {
            $payload['customer_phone_number'] = $customerPhoneNumber;
        }

        $result = $this->client->purchase($payload);

        return $user->smsPurchases()->create([
            'provider_purchase_id' => (string) ($result['id'] ?? ''),
            'bundle_name' => $label,
            'quantity' => $quantity,
            'amount' => $amount,
            'status' => 'pending',
            'customer_phone_number' => $customerPhoneNumber,
            'reference' => $result['reference'] ?? null,
            'is_own_account' => $isOwnAccount,
        ]);
    }
}
