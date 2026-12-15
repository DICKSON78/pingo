<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeveloperApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_api_requires_a_token(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_token_can_read_account_and_balance(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['credits' => 42])->save();
        Sanctum::actingAs($user, ['*']);

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.credits', 42)
            ->assertJsonPath('data.email', $user->email);

        $this->getJson('/api/v1/balance')
            ->assertOk()
            ->assertJsonPath('data.credits', 42);
    }

    public function test_api_can_send_sms_and_deducts_credits(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['credits' => 10])->save();
        Sanctum::actingAs($user, ['*']);
        Queue::fake();

        $this->postJson('/api/v1/messages', [
            'channel' => 'sms',
            'body' => 'Habari!',
            'recipients' => ['0712345678', '0755123456'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.recipient_count', 2)
            ->assertJsonPath('data.channel', 'sms');

        $this->assertSame(8, $user->fresh()->credits);
        $this->assertDatabaseCount('messages', 1);
        $this->assertDatabaseCount('message_recipients', 2);
    }

    public function test_api_rejects_a_campaign_without_enough_credits(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['credits' => 0])->save();
        Sanctum::actingAs($user, ['*']);
        Queue::fake();

        $this->postJson('/api/v1/messages', [
            'channel' => 'sms',
            'body' => 'Habari!',
            'recipients' => ['0712345678'],
        ])->assertStatus(402);

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_api_can_create_a_contact(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $this->postJson('/api/v1/contacts', [
            'name' => 'Asha',
            'phone_number' => '0712345678',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Asha');

        $this->assertDatabaseHas('contacts', [
            'user_id' => $user->id,
            'phone_number' => '+255712345678',
        ]);
    }

    public function test_developer_page_can_create_a_token(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('developer.tokens.store'), ['name' => 'Production', 'scopes' => ['sms:send']])
            ->assertSessionHas('new_token');

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_api_charges_a_repeated_number_only_once(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['credits' => 10])->save();
        Sanctum::actingAs($user, ['*']);
        Queue::fake();

        $this->postJson('/api/v1/messages', [
            'channel' => 'sms',
            'body' => 'Habari!',
            'recipients' => ['0712345678', '0712345678', '0755123456'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.recipient_count', 2);

        $this->assertSame(8, $user->fresh()->credits);
    }
}
