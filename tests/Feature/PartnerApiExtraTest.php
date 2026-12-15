<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PartnerApiExtraTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_textify_contacts_can_be_synced_into_pingo(): void
    {
        config()->set('services.textify.api_key', 'test-key');
        $user = User::factory()->create();
        $user->forceFill(['provider_customer_id' => 'cust-123'])->save();

        Http::fake([
            '*/contacts*' => Http::response([
                'success' => true,
                'data' => ['data' => [[
                    'id' => 'textify-contact-1',
                    'user_id' => 'cust-123',
                    'first_name' => 'Asha',
                    'last_name' => 'Mwalimu',
                    'phone_number' => '255750731387',
                ]]],
            ]),
        ]);

        $this->actingAs($user)
            ->post(route('contacts.sync'))
            ->assertRedirect();

        $this->assertDatabaseHas('contacts', [
            'user_id' => $user->id,
            'provider_contact_id' => 'textify-contact-1',
            'name' => 'Asha Mwalimu',
            'phone_number' => '+255750731387',
        ]);
    }

    public function test_admin_can_request_a_sender_name(): void
    {
        config()->set('services.textify.api_key', 'test-key');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        Http::fake([
            '*/sender-names' => Http::response([
                'success' => true,
                'data' => ['id' => 'sn-1', 'name' => 'PINGO', 'status' => 'requested'],
            ], 201),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.sender-names.store'), [
                'name' => 'PINGO',
                'reason' => 'Branding for bulk campaigns',
            ])
            ->assertSessionHas('flash.type', 'success');

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_contains($request->url(), '/sender-names')
            && $request['name'] === 'PINGO');
    }

    public function test_voice_opt_out_can_be_added_and_removed(): void
    {
        config()->set('services.textify.api_key', 'test-key');
        $user = User::factory()->create();

        Http::fake([
            '*/voice/opt-outs' => Http::response(['success' => true, 'data' => []]),
            '*/voice/opt-outs/*' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->actingAs($user)
            ->post(route('voice.opt-outs.store'), ['number' => '0712345678'])
            ->assertRedirect();

        $this->actingAs($user)
            ->delete(route('voice.opt-outs.destroy', '0712345678'))
            ->assertRedirect();

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_contains($request->url(), '/voice/opt-outs'));
        Http::assertSent(fn ($request) => $request->method() === 'DELETE'
            && str_contains($request->url(), '/voice/opt-outs/0712345678'));
    }

    public function test_voice_call_log_and_opt_out_pages_render(): void
    {
        config()->set('services.textify.api_key', 'test-key');
        $user = User::factory()->create();

        Http::fake([
            '*/voice/calls*' => Http::response(['success' => true, 'data' => ['data' => []]]),
            '*/voice/opt-outs' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->actingAs($user)->get(route('voice.call-log.index'))->assertOk();
        $this->actingAs($user)->get(route('voice.opt-outs.index'))->assertOk();
    }
}
