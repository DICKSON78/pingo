<?php

namespace Tests\Feature;

use App\Models\SmsPurchase;
use App\Models\User;
use App\Services\Sms\SmsPricing;
use Database\Seeders\SmsPricingTierSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomSmsPurchaseTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function customerWithTextifyId(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['provider_customer_id' => 'cust-123'])->save();

        return $user;
    }

    public function test_buys_any_amount_from_one_thousand_shillings(): void
    {
        $this->seed(SmsPricingTierSeeder::class);
        config()->set('services.textify.api_key', 'test-key');

        $user = $this->customerWithTextifyId();

        Http::fake([
            '*/purchases' => Http::response([
                'success' => true,
                'data' => ['id' => 'purchase-1', 'reference' => 'REF1'],
            ], 201),
        ]);

        $this->actingAs($user)
            ->post(route('credits.packages.store'), ['amount' => 1000, 'customer_phone_number' => '0712345678'])
            ->assertRedirect()
            ->assertSessionHas('flash', fn (array $flash) => str_contains($flash['message'], '33 SMS for TSh 990'));

        $this->assertDatabaseHas('sms_purchases', [
            'user_id' => $user->id,
            'quantity' => 33,
            'amount' => 990,
            'bundle_name' => 'Custom · 30 TZS/SMS',
            'status' => 'pending',
        ]);

        // The phone is asked for exactly what 33 SMS cost, never more than the 1,000 typed.
        Http::assertSent(fn ($request) => $request['quantity'] === 33 && $request['amount'] == 990);
    }

    public function test_larger_amounts_get_a_cheaper_volume_rate(): void
    {
        $this->seed(SmsPricingTierSeeder::class);
        config()->set('services.textify.api_key', 'test-key');

        $user = $this->customerWithTextifyId();

        Http::fake([
            '*/purchases' => Http::response([
                'success' => true,
                'data' => ['id' => 'purchase-2', 'reference' => 'REF2'],
            ], 201),
        ]);

        $this->actingAs($user)
            ->post(route('credits.packages.store'), ['amount' => 20000, 'customer_phone_number' => '0712345678'])
            ->assertRedirect();

        $purchase = SmsPurchase::first();

        $this->assertSame(1111, $purchase->quantity);
        $this->assertSame('18 TZS/SMS', str_replace('Custom · ', '', $purchase->bundle_name));
        $this->assertSame(19998.0, (float) $purchase->amount);
    }

    public function test_accepts_a_local_mobile_money_number_starting_with_zero(): void
    {
        $this->seed(SmsPricingTierSeeder::class);
        config()->set('services.textify.api_key', 'test-key');

        $user = $this->customerWithTextifyId();

        Http::fake([
            '*/purchases' => Http::response([
                'success' => true,
                'data' => ['id' => 'purchase-3', 'reference' => 'REF3'],
            ], 201),
        ]);

        $this->actingAs($user)
            ->post(route('credits.packages.store'), [
                'amount' => 1000,
                'customer_phone_number' => '0712345678',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('sms_purchases', [
            'user_id' => $user->id,
            'customer_phone_number' => '255712345678',
        ]);
    }

    /**
     * @return array<string, array{0: int, 1: int, 2: int, 3: int}>
     */
    public static function budgets(): array
    {
        return [
            'exact multiple' => [2500, 100, 25, 2500],
            'just under a cheaper tier' => [2490, 83, 30, 2490],
            'whole SMS only' => [1010, 33, 30, 990],
            'top tier' => [18000, 1000, 18, 18000],
        ];
    }

    #[DataProvider('budgets')]
    public function test_the_amount_charged_is_whole_sms_and_never_more_than_typed(int $typed, int $quantity, int $rate, int $total): void
    {
        $this->seed(SmsPricingTierSeeder::class);

        $resolved = app(SmsPricing::class)->forAmount($typed);

        $this->assertSame($quantity, $resolved['quantity']);
        $this->assertSame((float) $rate, $resolved['rate']);
        $this->assertSame((float) $total, $resolved['total']);
        $this->assertLessThanOrEqual($typed, $resolved['total']);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function walletNumbers(): array
    {
        return [
            'M-Pesa (Vodacom)' => ['0754 123 456', '255754123456'],
            'Mixx by Yas' => ['0655123456', '255655123456'],
            'Airtel Money' => ['+255 784 123 456', '255784123456'],
            'HaloPesa' => ['0621123456', '255621123456'],
        ];
    }

    #[DataProvider('walletNumbers')]
    public function test_any_tanzanian_mobile_money_network_can_pay(string $typed, string $sent): void
    {
        $this->seed(SmsPricingTierSeeder::class);
        config()->set('services.textify.api_key', 'test-key');
        Http::fake(['*/purchases' => Http::response(['success' => true, 'data' => ['id' => 'p-net']], 201)]);

        $this->actingAs(User::factory()->create())
            ->post(route('credits.packages.store'), ['amount' => 1000, 'customer_phone_number' => $typed])
            ->assertSessionHasNoErrors();

        Http::assertSent(fn ($request) => $request['customer_phone_number'] === $sent);
    }

    public function test_a_wallet_outside_tanzania_is_refused(): void
    {
        $this->seed(SmsPricingTierSeeder::class);
        config()->set('services.textify.api_key', 'test-key');
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->post(route('credits.packages.store'), ['amount' => 1000, 'customer_phone_number' => '+254712345678'])
            ->assertSessionHasErrors('customer_phone_number');

        Http::assertNothingSent();
    }

    public function test_rejects_amounts_below_the_minimum(): void
    {
        $this->seed(SmsPricingTierSeeder::class);
        config()->set('services.textify.api_key', 'test-key');

        $user = $this->customerWithTextifyId();

        $this->actingAs($user)
            ->post(route('credits.packages.store'), ['amount' => 500])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('sms_purchases', 0);
    }
}
