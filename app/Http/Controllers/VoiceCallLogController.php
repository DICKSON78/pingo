<?php

namespace App\Http\Controllers;

use App\Exceptions\TextifyException;
use App\Models\User;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VoiceCallLogController extends Controller
{
    public function index(Request $request, TextifyClient $client): Response
    {
        $user = $request->user();

        // The provider call can take a second or more, so the page renders first and the calls follow.
        return Inertia::render('Voice/CallLog', [
            'calls' => Inertia::defer(fn (): array => $this->callsFor($user, $client)),
        ]);
    }

    /**
     * The provider's call records that belong to this user.
     *
     * @return array<int, array<string, mixed>>
     */
    private function callsFor(User $user, TextifyClient $client): array
    {
        $customerId = (string) ($user->provider_customer_id ?? '');

        try {
            $calls = $client->voiceCalls($customerId);
        } catch (TextifyException) {
            $calls = [];
        }

        $callouts = $user->voiceCallouts()->get(['reference', 'callout_id']);
        $references = $callouts->pluck('reference')->filter()->map(fn ($value) => (string) $value)->all();
        $calloutIds = $callouts->pluck('callout_id')->filter()->map(fn ($value) => (string) $value)->all();

        return collect($calls)
            ->filter(function (array $call) use ($customerId, $references, $calloutIds): bool {
                $callCustomerId = (string) (data_get($call, 'user_id')
                    ?? data_get($call, 'customer_id')
                    ?? data_get($call, 'user.id')
                    ?? data_get($call, 'customer.id')
                    ?? '');

                if ($callCustomerId !== '') {
                    return $customerId !== '' && $callCustomerId === $customerId;
                }

                $reference = (string) ($call['reference'] ?? '');
                $calloutId = (string) ($call['call_out_id'] ?? $call['callout_id'] ?? $call['id'] ?? '');

                return ($reference !== '' && in_array($reference, $references, true))
                    || ($calloutId !== '' && in_array($calloutId, $calloutIds, true));
            })
            ->values()
            ->all();
    }
}
