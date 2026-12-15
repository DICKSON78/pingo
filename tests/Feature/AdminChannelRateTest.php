<?php

namespace Tests\Feature;

use App\BillableChannel;
use App\Models\ChannelRate;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminChannelRateTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_customers_cannot_see_or_change_prices(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get(route('admin.pricing.index'))->assertForbidden();
        $this->actingAs($customer)->put(route('admin.pricing.update', 'sms'), ['credits_per_unit' => 0])->assertForbidden();

        $this->assertSame(1, ChannelRate::creditsFor(BillableChannel::Sms));
    }

    public function test_admin_sees_every_channel_price(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.pricing.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Pricing/Index')
                ->has('rates', count(BillableChannel::cases()))
                ->where('rates.4.channel', 'voice_call')
                ->where('rates.4.credits_per_unit', 5)
                ->where('rates.4.unit_seconds', 30));
    }

    public function test_a_price_change_applies_to_the_next_charge(): void
    {
        $this->assertSame(5, ChannelRate::creditsFor(BillableChannel::VoiceOtp));

        $this->actingAs($this->admin())
            ->put(route('admin.pricing.update', 'voice_otp'), ['credits_per_unit' => 7])
            ->assertRedirect();

        $this->assertSame(7, ChannelRate::creditsFor(BillableChannel::VoiceOtp));
    }

    public function test_voice_call_blocks_need_a_length_and_unknown_channels_are_not_found(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.pricing.update', 'voice_call'), ['credits_per_unit' => 5])
            ->assertSessionHasErrors('unit_seconds');

        $this->actingAs($admin)
            ->put(route('admin.pricing.update', 'voice_call'), ['credits_per_unit' => 6, 'unit_seconds' => 60])
            ->assertSessionHasNoErrors();

        $this->assertSame(6, ChannelRate::creditsFor(BillableChannel::VoiceCall));
        $this->assertSame(60, ChannelRate::unitSecondsFor(BillableChannel::VoiceCall));

        $this->actingAs($admin)
            ->put('/admin/pricing/fax', ['credits_per_unit' => 1])
            ->assertNotFound();
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }
}
