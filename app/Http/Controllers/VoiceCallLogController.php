<?php

namespace App\Http\Controllers;

use App\Exceptions\TextifyException;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VoiceCallLogController extends Controller
{
    public function index(Request $request, TextifyClient $client): Response
    {
        $user = $request->user();
        $customerId = (string) ($user->provider_customer_id ?? '');

        try {
            $calls = $client->voiceCalls($customerId);
        } catch (TextifyException) {
            $calls = [];
        }

        $callouts = $user->voiceCallouts()->get(['reference', 'callout_id']);
        $references = $callouts->pluck('reference')->filter()->map(fn ($value) => (string) $value)->all();
        $calloutIds = $callouts->pluck('callout_id')->filter()->map(fn ($value) => (string) $value)->all();

        $calls = collect($calls)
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

        return Inertia::render('Voice/CallLog', ['calls' => $calls]);
    }
}
