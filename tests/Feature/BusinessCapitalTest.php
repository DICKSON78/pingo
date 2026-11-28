<?php

namespace Tests\Feature;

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

    public function test_non_admin_cannot_access_capital(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.capital.index'))
            ->assertForbidden();
    }
}
