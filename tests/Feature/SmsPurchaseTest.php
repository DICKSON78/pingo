<?php

namespace Tests\Feature;

use App\Models\SmsPackage;
use App\Models\SmsPurchase;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsPurchaseTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_a_linked_customer_still_buys_into_the_pingo_account(): void
    {
        config()->set('services.textify.api_key', 'test-key');

        $user = User::factory()->create();
        $user->forceFill([
            'credits' => 10,
            'provider_customer_id' => 'cust-123',
        ])->save();

        $package = SmsPackage::create([
            'name' => 'Starter',
            'credits' => 100,
            'price' => 2000,
            'is_active' => true,
        ]);

        Http::fake([
            '*/purchases' => Http::response([
                'success' => true,
                'data' => ['id' => 'purchase-123', 'reference' => '104822'],
            ], 201),
        ]);

        $this->actingAs($user)
            ->post(route('credits.packages.store'), [
                'package_id' => $package->id,
                'customer_phone_number' => '+255712345678',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sms_purchases', [
            'user_id' => $user->id,
            'provider_purchase_id' => 'purchase-123',
            'bundle_name' => 'Starter',
            'quantity' => 100,
            'amount' => 2000,
            'status' => 'pending',
        ]);
        $this->assertSame(10, $user->fresh()->credits);

        Http::assertSent(fn ($request) => $request->url() === 'https://portal.textify.africa/api/v1/purchases'
            && $request['quantity'] === 100
            && $request['amount'] == 2000
            && ! isset($request['user_id']));
        $this->assertDatabaseHas('sms_purchases', ['provider_purchase_id' => 'purchase-123', 'is_own_account' => true, 'buyer_email' => $user->email]);
    }

    public function test_falls_back_to_the_owners_account_and_sends_ussd_to_the_phone(): void
    {
        config()->set('services.textify.api_key', 'test-key');

        $user = User::factory()->create();

        $package = SmsPackage::create([
            'name' => 'Starter',
            'credits' => 100,
            'price' => 2000,
            'is_active' => true,
        ]);

        Http::fake([
            '*/purchases/customers*' => Http::response([
                'success' => true,
                'data' => ['data' => []],
            ]),
            '*/purchases' => Http::response([
                'success' => true,
                'data' => ['id' => 'purchase-own', 'reference' => 'REF-OWN'],
            ], 201),
        ]);

        $this->actingAs($user)
            ->post(route('credits.packages.store'), [
                'package_id' => $package->id,
                'customer_phone_number' => '0712345678',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sms_purchases', [
            'user_id' => $user->id,
            'provider_purchase_id' => 'purchase-own',
            'is_own_account' => 1,
            'customer_phone_number' => '255712345678',
        ]);

        Http::assertSent(fn ($request) => $request->url() === 'https://portal.textify.africa/api/v1/purchases'
            && ! isset($request['user_id'])
            && $request['customer_phone_number'] === '255712345678');
    }

    public function test_checking_a_paid_purchase_credits_the_wallet(): void
    {
        config()->set('services.textify.api_key', 'test-key');

        $user = User::factory()->create();
        $user->forceFill(['credits' => 0])->save();

        $purchase = SmsPurchase::factory()->for($user)->create([
            'provider_purchase_id' => 'purchase-check',
            'quantity' => 100,
            'status' => 'pending',
        ]);

        Http::fake([
            '*/purchases/status' => Http::response([
                'success' => true,
                'data' => ['status' => 'paid'],
            ]),
        ]);

        $this->actingAs($user)
            ->post(route('credits.purchases.check', $purchase))
            ->assertRedirect();

        $this->assertSame(100, $user->fresh()->credits);
        $this->assertSame('paid', $purchase->fresh()->status->value);
    }

    public function test_checking_a_paid_purchase_twice_credits_the_wallet_only_once(): void
    {
        config()->set('services.textify.api_key', 'test-key');

        $user = User::factory()->create();
        $user->forceFill(['credits' => 0])->save();

        $purchase = SmsPurchase::factory()->for($user)->create([
            'provider_purchase_id' => 'purchase-twice',
            'quantity' => 100,
            'status' => 'pending',
        ]);

        Http::fake([
            '*/purchases/status' => Http::response([
                'success' => true,
                'data' => ['status' => 'paid'],
            ]),
        ]);

        $this->actingAs($user)->post(route('credits.purchases.check', $purchase))->assertRedirect();
        $this->actingAs($user)->post(route('credits.purchases.check', $purchase))->assertRedirect();

        $this->assertSame(100, $user->fresh()->credits);
    }

    public function test_user_can_cancel_a_pending_purchase(): void
    {
        config()->set('services.textify.api_key', 'test-key');

        $user = User::factory()->create();
        $user->forceFill(['credits' => 0])->save();

        $purchase = SmsPurchase::factory()->for($user)->create([
            'provider_purchase_id' => 'purchase-cancel',
            'quantity' => 100,
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->post(route('credits.purchases.cancel', $purchase))
            ->assertRedirect()
            ->assertSessionHas('flash', ['type' => 'success', 'message' => 'Order canceled. No payment was taken.']);

        $this->assertSame(0, $user->fresh()->credits);
        $this->assertDatabaseHas('sms_purchases', [
            'id' => $purchase->id,
            'status' => 'canceled',
            'failure_reason' => 'Canceled by customer.',
        ]);

        $this->actingAs($user)
            ->post(route('credits.purchases.cancel', $purchase))
            ->assertRedirect();

        $this->assertSame('canceled', $purchase->fresh()->status->value);
    }

    public function test_checking_a_canceled_payment_marks_it_canceled(): void
    {
        config()->set('services.textify.api_key', 'test-key');

        $user = User::factory()->create();
        $user->forceFill(['credits' => 0])->save();

        $purchase = SmsPurchase::factory()->for($user)->create([
            'provider_purchase_id' => 'purchase-provider-cancel',
            'quantity' => 100,
            'status' => 'pending',
        ]);

        Http::fake([
            '*/purchases/status' => Http::response([
                'success' => false,
                'message' => 'payment canceled',
            ], 400),
        ]);

        $this->actingAs($user)
            ->post(route('credits.purchases.check', $purchase))
            ->assertRedirect()
            ->assertSessionHas('flash', ['type' => 'error', 'message' => 'Payment canceled. No credits were added.']);

        $this->assertSame(0, $user->fresh()->credits);
        $this->assertDatabaseHas('sms_purchases', [
            'id' => $purchase->id,
            'status' => 'canceled',
            'failure_reason' => 'payment canceled',
        ]);
    }

    public function test_checking_a_still_pending_payment_tells_the_user_to_approve_the_prompt(): void
    {
        config()->set('services.textify.api_key', 'test-key');

        $user = User::factory()->create();
        $user->forceFill(['credits' => 0])->save();

        $purchase = SmsPurchase::factory()->for($user)->create([
            'provider_purchase_id' => 'purchase-pending',
            'quantity' => 100,
            'status' => 'pending',
        ]);

        Http::fake([
            '*/purchases/status' => Http::response([
                'success' => false,
                'message' => 'purchase status is still pending',
            ], 400),
        ]);

        $this->actingAs($user)
            ->post(route('credits.purchases.check', $purchase))
            ->assertRedirect()
            ->assertSessionHas('flash', [
                'type' => 'success',
                'message' => 'Payment is still pending on your phone. Approve the USSD prompt, then check again.',
            ]);

        $this->assertSame(0, $user->fresh()->credits);
        $this->assertSame('pending', $purchase->fresh()->status->value);
    }

    public function test_checking_a_failed_payment_marks_the_purchase_failed_without_crediting(): void
    {
        config()->set('services.textify.api_key', 'test-key');

        $user = User::factory()->create();
        $user->forceFill(['credits' => 0])->save();

        $purchase = SmsPurchase::factory()->for($user)->create([
            'provider_purchase_id' => 'purchase-failed',
            'quantity' => 100,
            'status' => 'pending',
        ]);

        Http::fake([
            '*/purchases/status' => Http::response([
                'success' => false,
                'message' => 'payment failed',
            ], 422),
        ]);

        $this->actingAs($user)
            ->post(route('credits.purchases.check', $purchase))
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'error');

        $this->assertSame(0, $user->fresh()->credits);
        $this->assertDatabaseHas('sms_purchases', [
            'id' => $purchase->id,
            'status' => 'failed',
            'failure_reason' => 'payment failed',
        ]);
    }

    public function test_requires_a_phone_number_when_buying_for_the_owners_account(): void
    {
        config()->set('services.textify.api_key', 'test-key');

        $user = User::factory()->create();

        $package = SmsPackage::create([
            'name' => 'Starter',
            'credits' => 100,
            'price' => 2000,
            'is_active' => true,
        ]);

        Http::fake([
            '*/purchases/customers*' => Http::response([
                'success' => true,
                'data' => ['data' => []],
            ]),
        ]);

        $this->actingAs($user)
            ->post(route('credits.packages.store'), ['package_id' => $package->id])
            ->assertSessionHasErrors('customer_phone_number');

        $this->assertDatabaseCount('sms_purchases', 0);
    }

    public function test_an_inactive_package_cannot_be_bought(): void
    {
        $user = User::factory()->create();
        $package = SmsPackage::create([
            'name' => 'Retired',
            'credits' => 100,
            'price' => 2000,
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->post(route('credits.packages.store'), ['package_id' => $package->id])
            ->assertSessionHasErrors('package_id');

        $this->assertDatabaseCount('sms_purchases', 0);
    }

    public function test_a_custom_amount_has_an_upper_limit(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('credits.packages.store'), ['amount' => 1000000000])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('sms_purchases', 0);
    }
}
