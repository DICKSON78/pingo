<?php

namespace Tests\Feature;

use App\Models\SmsPackage;
use App\Models\SmsPurchase;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CreditIsolationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_a_user_cannot_check_or_cancel_another_users_purchase(): void
    {
        $owner = User::factory()->create();
        $purchase = SmsPurchase::factory()->for($owner)->create(['status' => 'pending']);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->post(route('credits.purchases.check', $purchase))->assertNotFound();
        $this->actingAs($intruder)->post(route('credits.purchases.cancel', $purchase))->assertNotFound();

        $this->assertSame('pending', $purchase->fresh()->status->value);
    }

    public function test_a_paid_webhook_credits_only_the_buyer(): void
    {
        $buyer = User::factory()->create();
        $bystander = User::factory()->create();
        SmsPurchase::factory()->for($buyer)->create(['provider_purchase_id' => 'p-1', 'quantity' => 33, 'status' => 'pending']);

        $this->signedWebhook(['entity' => 'purchases', 'id' => 'p-1', 'status' => 'paid'])->assertOk();

        $this->assertSame(33, $buyer->fresh()->credits);
        $this->assertSame(0, $bystander->fresh()->credits);
    }

    public function test_a_webhook_without_a_purchase_id_credits_nobody(): void
    {
        $user = User::factory()->create();
        SmsPurchase::factory()->for($user)->create(['provider_purchase_id' => '', 'status' => 'pending']);

        $this->signedWebhook(['entity' => 'purchases', 'id' => '', 'status' => 'paid'])->assertOk();

        $this->assertSame(0, $user->fresh()->credits);
    }

    public function test_an_order_the_provider_did_not_confirm_is_not_saved(): void
    {
        config()->set('services.textify.api_key', 'test-key');
        $user = User::factory()->create();
        $package = SmsPackage::create(['name' => 'Starter', 'credits' => 100, 'price' => 3000, 'is_active' => true]);
        Http::fake(['*/purchases' => Http::response(['success' => true, 'data' => ['reference' => 'x']], 201)]);

        $this->actingAs($user)
            ->post(route('credits.packages.store'), ['package_id' => $package->id, 'customer_phone_number' => '0712345678'])
            ->assertSessionHas('flash', fn (array $flash) => $flash['type'] === 'error');

        $this->assertDatabaseCount('sms_purchases', 0);
    }

    public function test_the_admin_can_only_claim_credits_no_user_owns(): void
    {
        $admin = $this->admin();
        User::factory()->create()->forceFill(['credits' => 70])->save();
        $this->fakeProviderBalance(100);

        $this->actingAs($admin)->post(route('admin.capital.sync'))->assertRedirect();

        $this->assertSame(30, $admin->fresh()->credits);

        $this->actingAs($admin)->post(route('admin.capital.sync'))
            ->assertSessionHas('flash', fn (array $flash) => $flash['type'] === 'info');
        $this->assertSame(30, $admin->fresh()->credits);
    }

    public function test_a_top_up_cannot_exceed_the_credits_no_user_owns(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create();
        $customer->forceFill(['credits' => 90])->save();
        $this->fakeProviderBalance(100);

        $this->actingAs($admin)
            ->post(route('admin.users.top-up', $customer), ['amount' => 11])
            ->assertSessionHas('flash', fn (array $flash) => $flash['type'] === 'error');
        $this->assertSame(90, $customer->fresh()->credits);

        $this->actingAs($admin)->post(route('admin.users.top-up', $customer), ['amount' => 10]);
        $this->assertSame(100, $customer->fresh()->credits);
    }

    public function test_the_admin_sees_every_customers_purchases(): void
    {
        $admin = $this->admin();
        SmsPurchase::factory()->for(User::factory()->create(['name' => 'Asha']))->create(['amount' => 990, 'quantity' => 33, 'status' => 'paid']);
        SmsPurchase::factory()->for(User::factory()->create(['name' => 'Juma']))->create(['amount' => 2500, 'quantity' => 100, 'status' => 'pending']);

        $this->actingAs($admin)
            ->get(route('admin.purchases.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Purchases/Index')
                ->has('purchases.data', 2)
                ->where('totals.paidAmount', 990)
                ->where('totals.paidSms', 33)
                ->where('totals.pendingAmount', 2500));

        $this->actingAs($admin)
            ->get(route('admin.purchases.index', ['status' => 'pending']))
            ->assertInertia(fn (Assert $page) => $page->has('purchases.data', 1)->where('purchases.data.0.buyer_name', 'Juma'));
    }

    public function test_customers_cannot_see_the_purchases_page(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.purchases.index'))->assertForbidden();
    }

    public function test_purchases_stay_on_record_when_the_buyer_deletes_their_account(): void
    {
        $admin = $this->admin();
        $buyer = User::factory()->create(['name' => 'Neema', 'email' => 'neema@example.com']);
        SmsPurchase::factory()->for($buyer)->create(['buyer_name' => 'Neema', 'buyer_email' => 'neema@example.com', 'status' => 'paid']);
        $pending = SmsPurchase::factory()->for($buyer)->create(['provider_purchase_id' => 'late', 'status' => 'pending']);

        $this->actingAs($buyer)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $this->assertDatabaseCount('sms_purchases', 2);
        $this->actingAs($admin)
            ->get(route('admin.purchases.index', ['search' => 'neema']))
            ->assertInertia(fn (Assert $page) => $page->where('purchases.data', fn ($rows) => collect($rows)->contains(
                fn ($row) => $row['buyer_name'] === 'Neema' && $row['account_deleted'] === true,
            )));

        // Paid after the account is gone: recorded as paid, nobody is credited.
        $this->signedWebhook(['entity' => 'purchases', 'id' => 'late', 'status' => 'paid'])->assertOk();
        $this->assertSame('paid', $pending->fresh()->status->value);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function fakeProviderBalance(int $sms): void
    {
        config()->set('services.textify.api_key', 'test-key');
        Http::fake(['*/users/self/balance' => Http::response(['success' => true, 'data' => ['sms_balance' => $sms]])]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function signedWebhook(array $payload): TestResponse
    {
        config()->set('services.textify.webhook_secret', 'secret');
        $raw = json_encode($payload);
        $timestamp = (string) time();

        return $this->call('POST', route('webhooks.purchase'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_TEXTIFY_TIMESTAMP' => $timestamp,
            'HTTP_X_TEXTIFY_SIGNATURE' => 'v1='.hash_hmac('sha256', $timestamp.'.'.$raw, 'secret'),
            'HTTP_X_TEXTIFY_EVENT_ID' => 'evt-'.uniqid(),
        ], $raw);
    }
}
