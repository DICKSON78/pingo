<?php

namespace Tests\Feature;

use App\Actions\AllowedSenderNames;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SenderNameCacheTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config()->set('services.textify.api_key', 'test-key');
    }

    public function test_fresh_sender_names_are_served_without_calling_the_provider(): void
    {
        Http::fake();
        $this->cacheSenderNames('CACHED', fetchedSecondsAgo: 60);

        $this->actingAs(User::factory()->create())
            ->get(route('messages.create'))
            ->assertInertia(fn ($page) => $page->where('senderNames', [['id' => 'sn-1', 'name' => 'CACHED']]));

        Http::assertNothingSent();
    }

    public function test_stale_sender_names_are_served_at_once_and_refreshed_after_the_response(): void
    {
        $this->withoutDefer();
        $this->fakeProviderSenderNames('FRESH');
        $this->cacheSenderNames('STALE', fetchedSecondsAgo: 3600);

        $this->actingAs(User::factory()->create())
            ->get(route('messages.create'))
            ->assertInertia(fn ($page) => $page->where('senderNames', [['id' => 'sn-1', 'name' => 'STALE']]));

        $this->assertSame('FRESH', Cache::get(AllowedSenderNames::CACHE_KEY)['names'][0]['name']);
    }

    public function test_sender_names_are_fetched_when_nothing_is_cached(): void
    {
        $this->fakeProviderSenderNames('PINGO');

        $this->actingAs(User::factory()->create())
            ->get(route('messages.create'))
            ->assertInertia(fn ($page) => $page->where('senderNames', [['id' => 'sn-1', 'name' => 'PINGO']]));

        Http::assertSentCount(1);
    }

    public function test_an_empty_provider_list_is_not_cached(): void
    {
        Http::fake(['*/sender-names*' => Http::response(['data' => ['data' => []]])]);

        $this->actingAs(User::factory()->create())->get(route('messages.create'))->assertOk();

        $this->assertNull(Cache::get(AllowedSenderNames::CACHE_KEY));
    }

    private function cacheSenderNames(string $name, int $fetchedSecondsAgo): void
    {
        Cache::put(AllowedSenderNames::CACHE_KEY, [
            'names' => [['id' => 'sn-1', 'name' => $name, 'status' => 'approved', 'is_disabled' => false, 'users' => []]],
            'fetched_at' => now()->getTimestamp() - $fetchedSecondsAgo,
        ], 86400);
    }

    private function fakeProviderSenderNames(string $name): void
    {
        Http::fake(['*/sender-names*' => Http::response([
            'success' => true,
            'data' => ['data' => [['id' => 'sn-1', 'name' => $name, 'status' => 'approved', 'is_disabled' => false, 'users' => []]]],
        ])]);
    }
}
