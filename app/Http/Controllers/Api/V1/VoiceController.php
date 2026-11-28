<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\TextifyException;
use App\Http\Controllers\Controller;
use App\Http\Requests\VoiceCalloutApiRequest;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class VoiceController extends Controller
{
    public function store(VoiceCalloutApiRequest $request, TextifyClient $client): JsonResponse
    {
        $reference = 'pingo-api-'.Str::uuid();

        try {
            $result = $client->voiceSend([
                'name' => $request->input('name'),
                'language' => $request->input('language', 'sw'),
                'reference' => $reference,
                'message' => $request->input('message'),
                'offer_opt_out' => true,
                'recipients' => $request->input('recipients'),
            ]);
        } catch (TextifyException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $callOut = $result['call_out'] ?? [];
        $callout = $request->user()->voiceCallouts()->create([
            'name' => $request->input('name'),
            'language' => $request->input('language', 'sw'),
            'message' => $request->input('message'),
            'reference' => $reference,
            'callout_id' => $callOut['id'] ?? null,
            'status' => $callOut['status'] ?? 'RUNNING',
            'total' => $callOut['total'] ?? count($request->input('recipients')),
            'reserved' => $callOut['reserved'] ?? 0,
        ]);

        return response()->json([
            'data' => [
                'id' => $callout->id,
                'reference' => $callout->reference,
                'callout_id' => $callout->callout_id,
                'status' => $callout->status,
            ],
        ], 201);
    }
}
