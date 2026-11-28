<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminUserControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_forbids_non_admin_from_viewing_customers(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_allows_admin_to_top_up_a_customer(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $customer = User::factory()->create();
        $customer->forceFill(['credits' => 10])->save();

        $this->actingAs($admin)
            ->post(route('admin.users.top-up', $customer), [
                'amount' => 50,
                'description' => 'Invoice #12',
            ])
            ->assertRedirect();

        $this->assertSame(60, $customer->fresh()->credits);
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $customer->id,
            'type' => 'purchase',
            'amount' => 50,
            'balance_after' => 60,
            'description' => 'Invoice #12',
        ]);
    }

    public function test_forbids_non_admin_from_topping_up(): void
    {
        $customer = User::factory()->create();
        $customer->forceFill(['credits' => 10])->save();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.users.top-up', $customer), ['amount' => 50])
            ->assertForbidden();

        $this->assertSame(10, $customer->fresh()->credits);
    }
}
