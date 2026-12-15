<?php

namespace Tests\Feature;

use App\Actions\CreateMessage;
use App\CreditTransactionType;
use App\Exceptions\InsufficientCreditsException;
use App\Models\ChannelRate;
use App\Models\Contact;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MeteredBillingTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('billing.metered', true);
        config()->set('services.textify.api_key', 'test-key');
        Http::fake(['*/sender-names*' => Http::response(['data' => ['data' => []]])]);
        Queue::fake();
    }

    public function test_a_160_character_sms_costs_one_credit_and_161_characters_cost_two(): void
    {
        $user = $this->userWithCredits(10);

        $this->actingAs($user)->post(route('messages.store'), $this->compose(str_repeat('a', 160)))->assertRedirect(route('messages.index'));
        $this->assertSame(9, $user->fresh()->credits);

        $this->actingAs($user)->post(route('messages.store'), $this->compose(str_repeat('a', 161)))->assertRedirect(route('messages.index'));
        $this->assertSame(7, $user->fresh()->credits);
        $this->assertDatabaseHas('messages', ['segment_count' => 2, 'credits_per_recipient' => 2, 'credits_used' => 2]);
    }

    public function test_a_71_character_unicode_sms_costs_two_credits_per_recipient(): void
    {
        $user = $this->userWithCredits(10);

        $this->actingAs($user)->post(route('messages.store'), $this->compose(str_repeat('é', 71), ['+255700000001', '+255700000002']));

        $this->assertSame(6, $user->fresh()->credits);
    }

    public function test_rates_come_from_the_rates_table(): void
    {
        ChannelRate::findOrFail('sms')->update(['credits_per_unit' => 3]);
        $user = $this->userWithCredits(10);

        $this->actingAs($user)->post(route('messages.store'), $this->compose('Short message'));

        $this->assertSame(7, $user->fresh()->credits);
    }

    public function test_with_metering_off_every_message_costs_one_credit_and_otp_is_free(): void
    {
        config()->set('billing.metered', false);
        Http::fake(['*/otps' => Http::response(['success' => true, 'data' => null])]);
        $user = $this->userWithCredits(10);

        $this->actingAs($user)->post(route('messages.store'), $this->compose(str_repeat('é', 300)));
        $this->actingAs($user)->post(route('otp.send'), ['phone_number' => '+255712345678', 'channel' => 'sms']);

        $this->assertSame(9, $user->fresh()->credits);
    }

    public function test_the_estimate_matches_what_sending_charges(): void
    {
        $user = $this->userWithCredits(10);
        Contact::factory()->for($user)->create(['phone_number' => '0712000001']);
        Contact::factory()->for($user)->create(['phone_number' => '+255712000001']);
        Contact::factory()->for($user)->create(['phone_number' => '+447700900000']);

        $this->actingAs($user)
            ->postJson(route('messages.estimate'), ['body' => str_repeat('a', 200), 'all_contacts' => true, 'phone_numbers' => ['0712000002']])
            ->assertOk()
            ->assertJson([
                'recipients' => 2,
                'skipped' => 1,
                'segments' => ['encoding' => 'text', 'segments' => 2],
                'credits_per_recipient' => 2,
                'credits_required' => 4,
                'credits_available' => 10,
            ]);
    }

    public function test_sms_otp_is_charged_and_refunded_when_the_provider_refuses_it(): void
    {
        $user = $this->userWithCredits(5);
        Http::fake(['*/otps' => Http::sequence()
            ->push(['success' => true, 'data' => null])
            ->push(['success' => false, 'message' => 'sender_name is not approved', 'error' => 'creation_error'], 400)]);

        $this->actingAs($user)->post(route('otp.send'), ['phone_number' => '+255712345678', 'channel' => 'sms'])->assertSessionHas('flash.type', 'success');
        $this->assertSame(4, $user->fresh()->credits);

        $this->actingAs($user)->post(route('otp.send'), ['phone_number' => '+255712345679', 'channel' => 'sms'])->assertSessionHas('flash.type', 'error');
        $this->assertSame(4, $user->fresh()->credits);
        $this->assertDatabaseHas('otp_requests', ['phone_number' => '255712345679', 'status' => 'failed']);
    }

    public function test_every_channel_fails_cleanly_with_402_when_credits_run_out(): void
    {
        Http::fake();
        Sanctum::actingAs($this->userWithCredits(0), ['*']);

        $this->postJson('/api/v1/messages', ['channel' => 'sms', 'body' => 'Hi', 'recipients' => ['+255712345678']])->assertStatus(402);
        $this->postJson('/api/v1/otp/send', ['phone_number' => '+255712345678'])->assertStatus(402)->assertJsonPath('required', 1);
        $this->postJson('/api/v1/voice/callouts', ['name' => 'Test', 'message' => 'Habari', 'recipients' => [['to' => '+255712345678']]])->assertStatus(402);

        Http::assertNotSent(fn ($request) => preg_match('#/(messages|otps|voice/callouts/send)$#', $request->url()) === 1);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_voice_otp_without_credits_shows_a_clear_error_and_calls_nobody(): void
    {
        Http::fake();
        $user = $this->userWithCredits(4);

        $this->actingAs($user)
            ->post(route('voice.otp.send'), ['to' => '+255712345678', 'code' => '482913', 'lang' => 'sw'])
            ->assertSessionHas('flash.message', 'Insufficient credits: 5 required, 4 available.');

        Http::assertNothingSent();
        $this->assertSame(4, $user->fresh()->credits);
    }

    public function test_two_campaigns_cannot_spend_more_than_the_balance(): void
    {
        $user = $this->userWithCredits(3);
        $recipients = [['phone_number' => '255700000001', 'contact_id' => null], ['phone_number' => '255700000002', 'contact_id' => null]];

        app(CreateMessage::class)->handle($user, ['body' => 'First', 'recipients' => $recipients]);

        try {
            app(CreateMessage::class)->handle($user, ['body' => 'Second', 'recipients' => $recipients]);
            $this->fail('The second campaign should be refused.');
        } catch (InsufficientCreditsException) {
            $this->assertSame(1, $user->fresh()->credits);
            $this->assertDatabaseCount('messages', 1);
        }
    }

    public function test_a_refund_with_the_same_key_is_applied_only_once(): void
    {
        $user = $this->userWithCredits(0);
        $credits = app(CreditService::class);

        $credits->credit($user, 5, CreditTransactionType::Refund, 'Refund', 'refund:test:1');
        $credits->credit($user, 5, CreditTransactionType::Refund, 'Refund', 'refund:test:1');

        $this->assertSame(5, $user->fresh()->credits);
        $this->assertDatabaseCount('credit_transactions', 1);
    }

    public function test_numbers_outside_east_africa_are_refused(): void
    {
        Http::fake();
        $user = $this->userWithCredits(10);

        $this->actingAs($user)->post(route('messages.store'), $this->compose('Hi', ['+447700900000']))->assertSessionHasErrors('phone_numbers.0');
        $this->actingAs($user)->post(route('otp.send'), ['phone_number' => '+2348031234567', 'channel' => 'sms'])->assertSessionHasErrors('phone_number');

        foreach (['+254712345678', '+255712345678', '+256712345678'] as $allowed) {
            $this->actingAs($user)->post(route('messages.store'), $this->compose('Hi', [$allowed]))->assertSessionHasNoErrors();
        }
    }

    public function test_voice_only_calls_tanzanian_numbers(): void
    {
        Http::fake();

        $this->actingAs($this->userWithCredits(10))
            ->post(route('voice.otp.send'), ['to' => '+254712345678', 'code' => '482913', 'lang' => 'sw'])
            ->assertSessionHasErrors('to');

        Http::assertNothingSent();
    }

    public function test_passcodes_to_one_number_are_capped(): void
    {
        Http::fake(['*/otps' => Http::response(['success' => true, 'data' => null])]);
        $user = $this->userWithCredits(20);

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->actingAs($user)->post(route('otp.send'), ['phone_number' => '+255712345678', 'channel' => 'sms'])->assertSessionHas('flash.type', 'success');
        }

        $this->actingAs($user)
            ->post(route('otp.send'), ['phone_number' => '+255712345678', 'channel' => 'sms'])
            ->assertSessionHas('flash.type', 'error');

        $this->actingAs($user)->post(route('otp.send'), ['phone_number' => '+255712345670', 'channel' => 'sms'])->assertSessionHas('flash.type', 'success');
        $this->assertSame(16, $user->fresh()->credits);
    }

    private function userWithCredits(int $credits): User
    {
        $user = User::factory()->create();
        $user->forceFill(['credits' => $credits])->save();

        return $user;
    }

    /**
     * @param  array<int, string>  $numbers
     * @return array<string, mixed>
     */
    private function compose(string $body, array $numbers = ['+255700000001']): array
    {
        return ['body' => $body, 'channel' => 'sms', 'phone_numbers' => $numbers];
    }
}
