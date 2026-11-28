<?php

namespace Tests\Feature;

use App\Models\SmsPurchase;
use App\Models\User;
use Database\Seeders\SmsPricingTierSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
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
            ->post(route('credits.packages.store'), ['amount' => 1000])
            ->assertRedirect();

        $this->assertDatabaseHas('sms_purchases', [
            'user_id' => $user->id,
            'quantity' => 34,
            'amount' => 1020,
            'bundle_name' => 'Custom · 30 TZS/SMS',
            'status' => 'pending',
        ]);

        Http::assertSent(fn ($request) => $request['quantity'] === 34 && $request['amount'] == 1020);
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
            ->post(route('credits.packages.store'), ['amount' => 20000])
            ->assertRedirect();

        $purchase = SmsPurchase::first();

        $this->assertSame(1112, $purchase->quantity);
        $this->assertSame('18 TZS/SMS', str_replace('Custom · ', '', $purchase->bundle_name));
        $this->assertSame(20016.0, (float) $purchase->amount);
    }

    public function test_accepts_a_local_m_pesa_number_starting_with_zero(): void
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
            'customer_phone_number' => '0712345678',
        ]);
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
