<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\SendOtp;
use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\OtpDestinationLimitException;
use App\Exceptions\TextifyException;
use App\Http\Controllers\Controller;
use App\Http\Requests\SendOtpApiRequest;
use App\Http\Requests\VerifyOtpApiRequest;
use App\Services\Textify\TextifyClient;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;

class OtpController extends Controller
{
    public function send(SendOtpApiRequest $request, SendOtp $sendOtp): JsonResponse
    {
        try {
            $otpRequest = $sendOtp->handle($request->user(), $request->validated());
        } catch (InsufficientCreditsException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'required' => $exception->required,
                'available' => $exception->available,
            ], 402);
        } catch (OtpDestinationLimitException $exception) {
            return response()->json(['message' => $exception->getMessage()], 429, ['Retry-After' => $exception->retryAfterSeconds]);
        } catch (TextifyException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['data' => [
            'sent' => true,
            'channel' => $otpRequest->channel,
            'credits_charged' => $otpRequest->credits_charged,
        ]], 201);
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
            ->whereIn('phone_number', array_unique(array_filter([
                $request->input('phone_number'),
                PhoneNumber::normalize((string) $request->input('phone_number')),
            ])))
            ->where('status', 'sent')
            ->latest()
            ->first();

        if ($otpRequest !== null) {
            $otpRequest->update(['status' => 'verified', 'verified_at' => now()]);
        }

        return response()->json(['data' => ['verified' => true]]);
    }
}
