<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VoiceCallout;
use App\Models\VoiceOtp;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VoiceBillingTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('billing.metered', true);
        config()->set('services.textify.api_key', 'test-key');
    }

    public function test_a_call_out_holds_credits_then_charges_five_per_started_30_seconds_and_returns_the_rest(): void
    {
        $user = $this->userWithCredits(100);
        Http::fake([
            '*/voice/callouts/send' => Http::response(['success' => true, 'data' => [
                'call_out' => ['id' => 'co-1', 'status' => 'RUNNING', 'total' => 3, 'reserved' => '90.00'],
                'added' => 3,
                'skipped' => [],
            ]], 201),
            '*/voice/callouts/co-1/recipients*' => Http::response(['success' => true, 'data' => [
                'data' => [
                    ['number' => '+255712000001', 'status' => 'DONE', 'result' => 'ANSWERED', 'answered_seconds' => 28],
                    ['number' => '+255712000002', 'status' => 'DONE', 'result' => 'ANSWERED', 'answered_seconds' => 31],
                    ['number' => '+255712000003', 'status' => 'DONE', 'result' => 'NO_ANSWER', 'answered_seconds' => 0],
                ],
                'has_next_page' => false,
            ]]),
            '*/voice/callouts/co-1' => Http::response(['success' => true, 'data' => ['id' => 'co-1', 'status' => 'COMPLETED', 'total' => 3]]),
        ]);

        $this->actingAs($user)->post(route('voice.callouts.store'), [
            'name' => 'Reminder',
            'language' => 'sw',
            'message' => 'Habari, kikao ni kesho saa nne.',
            'phone_numbers' => ['+255712000001', '+255712000002', '0712000003'],
        ])->assertSessionHas('flash.type', 'success');

        $callout = VoiceCallout::firstOrFail();
        $this->assertSame(30, $callout->credits_reserved);
        $this->assertSame(70, $user->fresh()->credits);

        $this->artisan('voice:settle-callouts')->assertSuccessful();
        $this->travel(3)->minutes();
        $this->artisan('voice:settle-callouts')->assertSuccessful();

        $callout->refresh();
        $this->assertNotNull($callout->settled_at);
        $this->assertSame(15, $callout->credits_charged);
        $this->assertSame(85, $user->fresh()->credits);

        $this->artisan('voice:settle-callouts')->assertSuccessful();
        $this->assertSame(85, $user->fresh()->credits);
    }

    public function test_people_the_provider_skips_are_returned_straight_away(): void
    {
        $user = $this->userWithCredits(100);
        Http::fake(['*/voice/callouts/send' => Http::response(['success' => true, 'data' => [
            'call_out' => ['id' => 'co-2', 'status' => 'RUNNING', 'total' => 1],
            'added' => 1,
            'skipped' => [['number' => '0712000002', 'reason' => 'OPTED_OUT']],
        ]], 201)]);

        $this->actingAs($user)->post(route('voice.callouts.store'), [
            'name' => 'Reminder',
            'language' => 'sw',
            'message' => 'Habari',
            'phone_numbers' => ['+255712000001', '+255712000002'],
        ]);

        $this->assertSame(90, $user->fresh()->credits);
        $this->assertSame(10, VoiceCallout::firstOrFail()->credits_reserved);
    }

    public function test_a_refused_call_out_returns_every_credit(): void
    {
        $user = $this->userWithCredits(100);
        Http::fake(['*/voice/callouts/send' => Http::response(['success' => false, 'error' => 'too_many_running', 'message' => 'You already have 5 call-outs in progress.'], 409)]);

        $this->actingAs($user)->post(route('voice.callouts.store'), [
            'name' => 'Reminder',
            'language' => 'sw',
            'message' => 'Habari',
            'phone_numbers' => ['+255712000001'],
        ])->assertSessionHas('flash.message', 'You already have 5 call-outs in progress.');

        $this->assertSame(100, $user->fresh()->credits);
        $this->assertSame('FAILED', VoiceCallout::firstOrFail()->status);
    }

    public function test_a_voice_otp_costs_five_credits_and_is_refunded_when_the_provider_does_not_charge(): void
    {
        $user = $this->userWithCredits(10);
        Http::fake([
            '*/voice/otp' => Http::response(['success' => true, 'data' => ['call_id' => 'call-1', 'status' => 'CALLING']], 201),
            '*/voice/otp/call-1' => Http::response(['success' => true, 'data' => ['call_id' => 'call-1', 'result' => 'NO_ANSWER', 'finished' => true, 'free' => true]]),
        ]);

        $this->actingAs($user)->post(route('voice.otp.send'), ['to' => '0712345678', 'code' => '482913', 'lang' => 'sw']);
        $this->assertSame(5, $user->fresh()->credits);

        $voiceOtp = VoiceOtp::firstOrFail();
        $this->actingAs($user)->post(route('voice.otp.status', $voiceOtp));
        $this->actingAs($user)->post(route('voice.otp.status', $voiceOtp));

        $this->assertSame(10, $user->fresh()->credits);
        $this->assertSame('NO_ANSWER', $voiceOtp->fresh()->result);
    }

    public function test_an_answered_voice_otp_keeps_its_charge(): void
    {
        $user = $this->userWithCredits(10);
        Http::fake([
            '*/voice/otp' => Http::response(['success' => true, 'data' => ['call_id' => 'call-2', 'status' => 'CALLING']], 201),
            '*/voice/otp/call-2' => Http::response(['success' => true, 'data' => ['call_id' => 'call-2', 'result' => 'ANSWERED', 'finished' => true, 'free' => false]]),
        ]);

        $this->actingAs($user)->post(route('voice.otp.send'), ['to' => '0712345678', 'code' => '482913', 'lang' => 'sw']);
        $this->actingAs($user)->post(route('voice.otp.status', VoiceOtp::firstOrFail()));

        $this->assertSame(5, $user->fresh()->credits);
    }

    private function userWithCredits(int $credits): User
    {
        $user = User::factory()->create();
        $user->forceFill(['credits' => $credits])->save();

        return $user;
    }
}
