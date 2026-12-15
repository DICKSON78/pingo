<?php

namespace App\Services\Textify;

use App\Exceptions\TextifyException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Thin client for the Textify Africa reseller API.
 */
final class TextifyClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly ?string $apiKey,
    ) {}

    /**
     * Whether an API key has been configured.
     */
    public function isConfigured(): bool
    {
        return filled($this->apiKey);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function send(array $payload): array
    {
        return $this->request('post', 'messages', $payload);
    }

    /**
     * Create one or many messages in a single request. Repeating a request with the same
     * idempotency key never sends or charges the messages twice (the provider remembers keys for 48 hours).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function sendMessages(array $payload, string $idempotencyKey): array
    {
        return $this->request('post', 'messages', $payload, ['Idempotency-Key' => $idempotencyKey]);
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @throws TextifyException
     */
    public function bundles(): array
    {
        return data_get($this->request('get', 'bundles/all?condition=buy'), 'data', []);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function balance(): array
    {
        return data_get($this->request('get', 'users/self/balance'), 'data', []);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function sendOtp(array $payload): array
    {
        return $this->request('post', 'otps', $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function verifyOtp(array $payload): array
    {
        return $this->request('post', 'otps/verify', $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function voiceQuote(array $payload): array
    {
        return data_get($this->request('post', 'voice/callouts/quote', $payload), 'data', []);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function voiceSend(array $payload): array
    {
        return data_get($this->request('post', 'voice/callouts/send', $payload), 'data', []);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function voiceCallout(string $id): array
    {
        return data_get($this->request('get', 'voice/callouts/'.rawurlencode($id)), 'data', []);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function voiceOtp(array $payload): array
    {
        return data_get($this->request('post', 'voice/otp', $payload), 'data', []);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function voiceOtpStatus(string $callId): array
    {
        return data_get($this->request('get', 'voice/otp/'.rawurlencode($callId)), 'data', []);
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @throws TextifyException
     */
    public function contacts(?string $customerId = null): array
    {
        $query = ['limit' => 100];

        if (filled($customerId)) {
            $query['user_id'] = $customerId;
        }

        $contacts = [];
        $page = 1;

        // Follow the provider's pages (capped) so customers with more than 100 contacts get all of them.
        do {
            $response = $this->request('get', 'contacts', [...$query, 'page' => $page]);
            $contacts = [...$contacts, ...data_get($response, 'data.data', [])];
            $lastPage = (int) data_get($response, 'data.last_page', 1);
            $page++;
        } while ($page <= $lastPage && $page <= 50);

        return $contacts;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function createSenderName(array $payload): array
    {
        return data_get($this->request('post', 'sender-names', $payload), 'data', []);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function updateSenderName(string $id, array $payload): array
    {
        return data_get($this->request('put', 'sender-names/'.rawurlencode($id), $payload), 'data', []);
    }

    /**
     * @param  array<int, string>  $users
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function assignSenderName(string $id, array $users): array
    {
        return data_get($this->request('patch', 'sender-names/'.rawurlencode($id).'/assign', ['users' => $users]), 'data', []);
    }

    /** @throws TextifyException */
    public function deleteSenderName(string $id): void
    {
        $this->request('delete', 'sender-names/'.rawurlencode($id));
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @throws TextifyException
     */
    public function voiceOptOuts(): array
    {
        return data_get($this->request('get', 'voice/opt-outs'), 'data', []);
    }

    /** @throws TextifyException */
    public function addVoiceOptOut(string $number): void
    {
        $this->request('post', 'voice/opt-outs', ['number' => $number]);
    }

    /** @throws TextifyException */
    public function removeVoiceOptOut(string $number): void
    {
        $this->request('delete', 'voice/opt-outs/'.rawurlencode($number));
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @throws TextifyException
     */
    public function voiceCalls(?string $customerId = null): array
    {
        $query = ['limit' => 20];

        if (filled($customerId)) {
            $query['user_id'] = $customerId;
        }

        return data_get($this->request('get', 'voice/calls', $query), 'data.data', []);
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @throws TextifyException
     */
    public function voiceCalloutResults(string $id): array
    {
        return data_get($this->request('get', 'voice/callouts/'.rawurlencode($id).'/recipients?limit=100'), 'data.data', []);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    /**
     * One page of a call-out's per-person results, with pagination fields.
     *
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function voiceCalloutRecipientsPage(string $id, int $page): array
    {
        return data_get($this->request('get', 'voice/callouts/'.rawurlencode($id).'/recipients?limit=1000&page='.$page), 'data', []);
    }

    /**
     * A single SMS as the provider stores it, including the recipient, content and status.
     *
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function message(string $id): array
    {
        return data_get($this->request('get', 'messages/'.rawurlencode($id)), 'data', []);
    }

    public function voiceControl(string $id, string $action): array
    {
        return data_get($this->request('post', 'voice/callouts/'.rawurlencode($id).'/'.$action), 'data', []);
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @throws TextifyException
     */
    public function senderNames(): array
    {
        return data_get($this->request('get', 'sender-names?limit=100'), 'data.data', []);
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @throws TextifyException
     */
    public function customers(string $search): array
    {
        return data_get($this->request('get', 'purchases/customers?search='.urlencode($search)), 'data.data', []);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function purchase(array $payload): array
    {
        return data_get($this->request('post', 'purchases', $payload), 'data', []);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    public function purchaseStatus(string $id): array
    {
        return data_get($this->request('post', 'purchases/status', ['id' => $id]), 'data', []);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     *
     * @throws TextifyException
     */
    private function request(string $method, string $path, array $payload = [], array $headers = []): array
    {
        if (! $this->isConfigured()) {
            throw new TextifyException('Provider API key is not configured.');
        }

        $http = Http::withToken($this->apiKey)
            ->withHeaders($headers)
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(20);
        $url = $this->baseUrl.'/'.ltrim($path, '/');

        try {
            // Laravel treats the second argument of get() as query parameters.
            // Passing an empty array there strips query strings already in the URL.
            $response = $method === 'get' && $payload === []
                ? $http->get($url)
                : $http->{$method}($url, $payload);
        } catch (ConnectionException) {
            throw new TextifyException('The SMS provider could not be reached. Please try again in a moment.', connectionFailed: true);
        }

        $this->ensureSuccessful($response);

        $json = $response->json();

        if (! is_array($json) || ($json['success'] ?? true) !== true) {
            throw new TextifyException(
                is_array($json) ? (string) ($json['message'] ?? 'Unexpected provider response.') : 'Unexpected provider response.',
                $response->status(),
                is_array($json) && is_string($json['error'] ?? null) ? $json['error'] : null,
            );
        }

        return $json;
    }

    /**
     * @throws TextifyException
     */
    private function ensureSuccessful(Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        $message = (string) ($response->json('message') ?? $response->json('error') ?? 'Provider request failed.');
        $errorCode = $response->json('error');

        throw new TextifyException($message, $response->status(), is_string($errorCode) ? $errorCode : null);
    }
}
