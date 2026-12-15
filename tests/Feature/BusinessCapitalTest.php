<?php

namespace Tests\Feature;

use App\Models\SmsPurchase;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class BusinessCapitalTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_record_capital_and_see_the_total(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->post(route('admin.capital.store'), [
                'amount' => 150000,
                'note' => 'Bought Textify credits',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('business_capitals', [
            'user_id' => $admin->id,
            'amount' => 150000,
            'note' => 'Bought Textify credits',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.capital.index'))
            ->assertInertia(fn ($page) => $page->where('totalCapital', 150000));
    }

    public function test_capital_page_counts_only_paid_purchases_as_collected_revenue(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $customer = User::factory()->create();

        SmsPurchase::factory()->for($customer)->create(['amount' => 3000, 'status' => 'paid']);
        SmsPurchase::factory()->for($customer)->create(['amount' => 12500, 'status' => 'pending']);
        SmsPurchase::factory()->for($customer)->create(['amount' => 22000, 'status' => 'failed']);

        $this->actingAs($admin)
            ->get(route('admin.capital.index'))
            ->assertInertia(fn ($page) => $page
                ->where('totalPaidPurchases', 3000)
                ->where('pendingPurchasesTotal', 12500));
    }

    public function test_non_admin_cannot_access_capital(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.capital.index'))
            ->assertForbidden();
    }
}
