<?php

namespace Tests\Feature;

use App\Exceptions\TextifyException;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TextifyClientTest extends TestCase
{
    public function test_an_unreachable_provider_raises_a_friendly_error(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: timed out'));

        $client = new TextifyClient('https://provider.test/api', 'test-key');

        $this->expectException(TextifyException::class);
        $this->expectExceptionMessage('The SMS provider could not be reached. Please try again in a moment.');

        $client->balance();
    }

    public function test_contacts_follows_every_page_from_the_provider(): void
    {
        Http::fake(function (Request $request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $page = (int) ($query['page'] ?? 1);

            return Http::response([
                'success' => true,
                'data' => [
                    'data' => [['id' => "contact-{$page}"]],
                    'last_page' => 3,
                ],
            ]);
        });

        $contacts = (new TextifyClient('https://provider.test/api', 'test-key'))->contacts('cust-1');

        $this->assertSame(['contact-1', 'contact-2', 'contact-3'], array_column($contacts, 'id'));
        Http::assertSentCount(3);
    }
}
