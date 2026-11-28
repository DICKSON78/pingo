<?php

namespace Tests\Feature;

use App\Models\SmsPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SmsPackageTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_create_a_package(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->post(route('admin.packages.store'), [
                'name' => 'Gold',
                'credits' => 2500,
                'price' => 40000,
                'is_active' => true,
                'sort_order' => 5,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sms_packages', [
            'name' => 'Gold',
            'credits' => 2500,
            'price' => 40000,
            'is_active' => 1,
        ]);
    }

    public function test_non_admin_cannot_manage_packages(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.packages.index'))
            ->assertForbidden();
    }

    public function test_only_active_packages_are_shown_to_customers(): void
    {
        $active = SmsPackage::create(['name' => 'Active', 'credits' => 100, 'price' => 2000, 'is_active' => true]);
        $hidden = SmsPackage::create(['name' => 'Hidden', 'credits' => 500, 'price' => 9000, 'is_active' => false]);

        $this->actingAs(User::factory()->create())
            ->get(route('transactions.index'))
            ->assertInertia(fn ($page) => $page
                ->where('packages', fn ($packages) => count($packages) === 1
                    && $packages[0]['id'] === $active->id));
    }
}
