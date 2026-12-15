<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VoiceCallout;
use App\Models\VoiceOptOut;
use App\Models\VoiceOtp;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_user_cannot_refresh_results_or_control_another_users_voice_callout(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $callout = VoiceCallout::factory()->for($owner)->create(['callout_id' => 'callout-1']);

        $this->actingAs($other)
            ->post(route('voice.callouts.refresh', $callout))
            ->assertNotFound();

        $this->actingAs($other)
            ->get(route('voice.callouts.results', $callout))
            ->assertNotFound();

        $this->actingAs($other)
            ->post(route('voice.callouts.control', $callout), ['action' => 'pause'])
            ->assertNotFound();
    }

    public function test_user_cannot_update_another_users_voice_otp_status(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $voiceOtp = VoiceOtp::factory()->for($owner)->create(['call_id' => 'call-1']);

        $this->actingAs($other)
            ->post(route('voice.otp.status', $voiceOtp))
            ->assertNotFound();
    }

    public function test_user_sees_and_removes_only_their_own_voice_opt_outs(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        VoiceOptOut::factory()->for($owner)->create(['number' => '0711111111']);
        VoiceOptOut::factory()->for($other)->create(['number' => '0722222222']);

        $this->actingAs($other)
            ->get(route('voice.opt-outs.index'))
            ->assertInertia(fn ($page) => $page->where('numbers', ['0722222222']));

        $this->actingAs($other)
            ->delete(route('voice.opt-outs.destroy', '0711111111'))
            ->assertNotFound();

        $this->assertDatabaseHas('voice_opt_outs', ['user_id' => $owner->id, 'number' => '0711111111']);
    }

    public function test_voice_call_log_excludes_calls_from_other_accounts(): void
    {
        config()->set('services.textify.api_key', 'test-key');
        Http::fake([
            '*/voice/calls*' => Http::response([
                'success' => true,
                'data' => ['data' => [
                    ['id' => 'other-call', 'reference' => 'pingo-other'],
                    ['id' => 'own-call', 'reference' => 'pingo-own'],
                ]],
            ]),
        ]);

        $user = User::factory()->create();
        VoiceCallout::factory()->for($user)->create(['reference' => 'pingo-own']);

        $this->actingAs($user)
            ->get(route('voice.call-log.index'))
            ->assertInertia(fn ($page) => $page
                ->missing('calls')
                ->loadDeferredProps(fn ($reload) => $reload->where('calls', fn ($calls): bool => count($calls) === 1
                    && $calls[0]['id'] === 'own-call')));
    }

    public function test_user_only_sees_sender_names_assigned_to_their_customer_id(): void
    {
        Cache::flush();
        config()->set('services.textify.api_key', 'test-key');
        $this->fakeSenderNames();
        $user = User::factory()->create();
        $user->forceFill(['provider_customer_id' => 'cust-owner'])->save();

        $this->actingAs($user)
            ->get(route('messages.create'))
            ->assertInertia(fn ($page) => $page->where('senderNames', [
                ['id' => 'sn-1', 'name' => 'PINGO'],
            ]));
    }

    public function test_api_rejects_sender_names_assigned_to_another_customer(): void
    {
        Cache::flush();
        config()->set('services.textify.api_key', 'test-key');
        Queue::fake();
        $this->fakeSenderNames();

        $user = User::factory()->create();
        $user->forceFill([
            'credits' => 10,
            'provider_customer_id' => 'cust-owner',
        ])->save();
        Sanctum::actingAs($user, ['*']);

        $this->postJson('/api/v1/messages', [
            'channel' => 'sms',
            'sender_name' => 'OTHER',
            'body' => 'Habari!',
            'recipients' => ['0712345678'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sender_name');

        $this->postJson('/api/v1/messages', [
            'channel' => 'sms',
            'sender_name' => 'PINGO',
            'body' => 'Habari!',
            'recipients' => ['0712345678'],
        ])->assertCreated();
    }

    public function test_api_rejects_another_customers_sender_name_for_otp(): void
    {
        Cache::flush();
        config()->set('services.textify.api_key', 'test-key');
        $this->fakeSenderNames();

        $user = User::factory()->create();
        $user->forceFill(['provider_customer_id' => 'cust-owner'])->save();
        Sanctum::actingAs($user, ['*']);

        $this->postJson('/api/v1/otp/send', [
            'phone_number' => '0712345678',
            'channel' => 'sms',
            'sender_name' => 'OTHER',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sender_name');
    }

    public function test_contact_sync_does_not_import_another_customers_contacts(): void
    {
        config()->set('services.textify.api_key', 'test-key');

        Http::fake([
            '*/contacts*' => Http::response([
                'success' => true,
                'data' => ['data' => [
                    [
                        'id' => 'contact-own',
                        'user_id' => 'cust-owner',
                        'first_name' => 'Asha',
                        'phone_number' => '255711111111',
                    ],
                    [
                        'id' => 'contact-other',
                        'user_id' => 'cust-other',
                        'first_name' => 'John',
                        'phone_number' => '255722222222',
                    ],
                ]],
            ]),
        ]);

        $user = User::factory()->create();
        $user->forceFill(['provider_customer_id' => 'cust-owner'])->save();

        $this->actingAs($user)
            ->post(route('contacts.sync'))
            ->assertRedirect();

        $this->assertDatabaseHas('contacts', ['user_id' => $user->id, 'phone_number' => '+255711111111']);
        $this->assertDatabaseMissing('contacts', ['user_id' => $user->id, 'phone_number' => '255722222222']);
    }

    public function test_empty_cached_sender_names_are_refetched_from_the_provider(): void
    {
        Cache::flush();
        config()->set('services.textify.api_key', 'test-key');
        $this->fakeSenderNames();
        Cache::put('textify.sender_names', [], now()->addMinutes(10));

        $user = User::factory()->create();
        $user->forceFill(['provider_customer_id' => 'cust-owner'])->save();

        $this->actingAs($user)
            ->get(route('messages.create'))
            ->assertInertia(fn ($page) => $page->where('senderNames', [
                ['id' => 'sn-1', 'name' => 'PINGO'],
            ]));
    }

    public function test_compose_page_reports_when_the_gateway_is_not_configured(): void
    {
        config()->set('services.textify.api_key', null);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('messages.create'))
            ->assertInertia(fn ($page) => $page->where('gatewayConfigured', false)->where('senderNames', []));
    }

    private function fakeSenderNames(): void
    {
        Http::fake([
            '*/sender-names*' => Http::response([
                'success' => true,
                'data' => ['data' => [
                    [
                        'id' => 'sn-1',
                        'name' => 'PINGO',
                        'status' => 'approved',
                        'is_disabled' => false,
                        'users' => ['cust-owner'],
                    ],
                    [
                        'id' => 'sn-2',
                        'name' => 'OTHER',
                        'status' => 'approved',
                        'is_disabled' => false,
                        'users' => ['cust-other'],
                    ],
                    [
                        'id' => 'sn-3',
                        'name' => 'Mauzo Plus',
                        'status' => 'approved',
                        'is_disabled' => false,
                        'users' => [],
                    ],
                ]],
            ]),
        ]);
    }
}
