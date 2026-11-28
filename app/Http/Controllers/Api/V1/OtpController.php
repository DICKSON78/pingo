<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\TextifyException;
use App\Http\Controllers\Controller;
use App\Http\Requests\SendOtpApiRequest;
use App\Http\Requests\VerifyOtpApiRequest;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\JsonResponse;

class OtpController extends Controller
{
    public function send(SendOtpApiRequest $request, TextifyClient $client): JsonResponse
    {
        $payload = [
            'phone_number' => $request->input('phone_number'),
            'channel' => $request->input('channel', 'sms'),
        ];

        foreach (['brand_name', 'sender_name'] as $field) {
            if (filled($request->input($field))) {
                $payload[$field] = $request->input($field);
            }
        }

        if ($payload['channel'] === 'whatsapp') {
            $payload['whatsapp_source'] = 'default';
        }

        try {
            $client->sendOtp($payload);
        } catch (TextifyException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $request->user()->otpRequests()->create([
            'phone_number' => $payload['phone_number'],
            'channel' => $payload['channel'],
            'brand_name' => $payload['brand_name'] ?? null,
            'sender_name' => $payload['sender_name'] ?? null,
        ]);

        return response()->json(['data' => ['sent' => true, 'channel' => $payload['channel']]], 201);
    }

    public function verify(VerifyOtpApiRequest $request, TextifyClient $client): JsonResponse
    {
        try {
            $client->verifyOtp([
                'code' => (int) $request->input('code'),
                'phone_number' => $request->input('phone_number'),
            ]);
        } catch (TextifyException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $otpRequest = $request->user()->otpRequests()
            ->where('phone_number', $request->input('phone_number'))
            ->where('status', 'sent')
            ->latest()
            ->first();

        if ($otpRequest !== null) {
            $otpRequest->update(['status' => 'verified', 'verified_at' => now()]);
        }

        return response()->json(['data' => ['verified' => true]]);
    }
}
