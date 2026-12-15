<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\StartVoiceCallout;
use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\TextifyException;
use App\Http\Controllers\Controller;
use App\Http\Requests\VoiceCalloutApiRequest;
use Illuminate\Http\JsonResponse;

class VoiceController extends Controller
{
    public function store(VoiceCalloutApiRequest $request, StartVoiceCallout $startVoiceCallout): JsonResponse
    {
        try {
            $callout = $startVoiceCallout->handle(
                $request->user(),
                $request->string('name')->toString(),
                $request->input('language', 'sw'),
                $request->string('message')->toString(),
                $request->input('recipients'),
                'pingo-api',
            );
        } catch (InsufficientCreditsException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'required' => $exception->required,
                'available' => $exception->available,
            ], 402);
        } catch (TextifyException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'data' => [
                'id' => $callout->id,
                'reference' => $callout->reference,
                'callout_id' => $callout->callout_id,
                'status' => $callout->status,
                'credits_held' => $callout->credits_reserved,
            ],
        ], 201);
    }
}
