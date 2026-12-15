<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\OtpRequest;
use App\Models\User;
use App\Models\WhatsappTemplate;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MultiChannelTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_otp_can_be_sent_and_verified(): void
    {
        config()->set('services.textify.api_key', 'test-key');
        $user = User::factory()->create();

        Http::fake([
            '*/sender-names*' => Http::response(['data' => ['data' => []]]),
            '*/otps' => Http::response(['success' => true, 'data' => null]),
            '*/otps/verify' => Http::response(['success' => true, 'data' => null]),
        ]);

        $this->actingAs($user)
            ->post(route('otp.send'), [
                'phone_number' => '0712345678',
                'channel' => 'sms',
                'brand_name' => 'Pingo',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('otp_requests', [
            'user_id' => $user->id,
            'phone_number' => '255712345678',
            'channel' => 'sms',
        ]);

        $this->actingAs($user)
            ->post(route('otp.verify'), [
                'code' => 123456,
                'phone_number' => '0712345678',
            ])
            ->assertRedirect();

        $this->assertSame('verified', OtpRequest::first()->status);
    }

    public function test_voice_callout_can_be_quoted_and_started(): void
    {
        config()->set('services.textify.api_key', 'test-key');
        $user = User::factory()->create();
        $contact = Contact::factory()->for($user)->create(['phone_number' => '+255712345678']);

        Http::fake([
            '*/voice/callouts/quote' => Http::response([
                'success' => true,
                'data' => ['people' => 1, 'estimated_cost' => '30.00', 'available' => '5000.00', 'can_afford' => true],
            ]),
            '*/voice/callouts/send' => Http::response([
                'success' => true,
                'data' => ['call_out' => [
                    'id' => 'callout-1',
                    'status' => 'RUNNING',
                    'total' => 1,
                    'reserved' => '30.00',
                ]],
            ], 201),
        ]);

        $payload = [
            'name' => 'Eid greeting',
            'language' => 'sw',
            'message' => 'Habari {name}, tunakutakia Eid njema.',
            'contacts' => [$contact->id],
        ];

        $this->actingAs($user)
            ->postJson(route('voice.callouts.quote'), $payload)
            ->assertOk()
            ->assertJsonPath('people', 1)
            ->assertJsonMissingPath('estimated_cost')
            ->assertJsonMissingPath('available');

        $this->actingAs($user)
            ->post(route('voice.callouts.store'), $payload)
            ->assertRedirect();

        $this->assertDatabaseHas('voice_callouts', [
            'user_id' => $user->id,
            'callout_id' => 'callout-1',
            'status' => 'RUNNING',
            'total' => 1,
        ]);
    }

    public function test_voice_otp_can_be_started(): void
    {
        config()->set('services.textify.api_key', 'test-key');
        $user = User::factory()->create();

        Http::fake([
            '*/voice/otp' => Http::response([
                'success' => true,
                'data' => ['call_id' => 'call-1', 'status' => 'CALLING'],
            ], 201),
        ]);

        $this->actingAs($user)
            ->post(route('voice.otp.send'), [
                'to' => '0712345678',
                'code' => '482913',
                'lang' => 'sw',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('voice_otps', [
            'user_id' => $user->id,
            'call_id' => 'call-1',
            'status' => 'CALLING',
        ]);
    }

    public function test_admin_can_register_a_whatsapp_template_and_it_appears_on_compose(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $template = WhatsappTemplate::create([
            'name' => 'Order update',
            'template_id' => '7c1a2e2a-4b0e-4e9a-9a2e-1a2b3c4d5e6f',
            'params_count' => 2,
            'is_active' => true,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('messages.create'))
            ->assertInertia(fn ($page) => $page->where('whatsappTemplates', fn ($items) => count($items) === 1
                && $items[0]['id'] === $template->id));
    }

    public function test_compose_warns_when_messages_only_go_to_the_log(): void
    {
        $user = User::factory()->create();

        config()->set('sms.default', 'log');
        $this->actingAs($user)->get(route('messages.create'))
            ->assertInertia(fn ($page) => $page->where('testMode', true));

        config()->set('sms.default', 'textify');
        $this->actingAs($user)->get(route('messages.create'))
            ->assertInertia(fn ($page) => $page->where('testMode', false));
    }
}
