<?php

namespace App\Http\Controllers;

use App\Actions\AllowedSenderNames;
use App\Actions\SendOtp;
use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\OtpDestinationLimitException;
use App\Exceptions\TextifyException;
use App\Http\Requests\StoreOtpRequest;
use App\Http\Requests\VerifyOtpRequest;
use App\Services\Billing\Pricing;
use App\Services\Textify\TextifyClient;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OtpController extends Controller
{
    public function index(Request $request, AllowedSenderNames $allowedSenderNames, TextifyClient $client, Pricing $pricing): Response
    {
        return Inertia::render('Otp/Index', [
            'requests' => $request->user()->otpRequests()->latest()->paginate(10),
            'senderNames' => $allowedSenderNames->names($request->user()),
            'gatewayConfigured' => $client->isConfigured(),
            'creditsPerOtp' => $pricing->otpCredits(),
        ]);
    }

    public function send(StoreOtpRequest $request, SendOtp $sendOtp): RedirectResponse
    {
        try {
            $otpRequest = $sendOtp->handle($request->user(), $request->validated());
        } catch (OtpDestinationLimitException|InsufficientCreditsException|TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()])->withInput();
        }

        $charge = $otpRequest->credits_charged > 0 ? " {$otpRequest->credits_charged} credit(s) used." : '';

        return back()->with('flash', ['type' => 'success', 'message' => "OTP sent via {$otpRequest->channel}.{$charge}"]);
    }

    public function verify(VerifyOtpRequest $request, TextifyClient $client): RedirectResponse
    {
        try {
            $client->verifyOtp([
                'code' => (int) $request->input('code'),
                'phone_number' => $request->input('phone_number'),
            ]);
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()])->withInput();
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

        return back()->with('flash', ['type' => 'success', 'message' => 'OTP verified successfully.']);
    }
}
