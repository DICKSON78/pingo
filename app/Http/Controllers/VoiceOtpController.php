<?php

namespace App\Http\Controllers;

use App\Actions\ApplyVoiceOtpResult;
use App\Actions\SendVoiceOtp;
use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\TextifyException;
use App\Http\Requests\StoreVoiceOtpRequest;
use App\Models\VoiceOtp;
use App\Services\Billing\Pricing;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VoiceOtpController extends Controller
{
    public function index(Request $request, Pricing $pricing): Response
    {
        return Inertia::render('Voice/Otp', [
            'otps' => $request->user()->voiceOtps()->latest()->paginate(10),
            'creditsPerCall' => $pricing->voiceOtpCredits(),
        ]);
    }

    public function send(StoreVoiceOtpRequest $request, SendVoiceOtp $sendVoiceOtp): RedirectResponse
    {
        try {
            $voiceOtp = $sendVoiceOtp->handle(
                $request->user(),
                $request->string('to')->toString(),
                $request->string('code')->toString(),
                $request->string('lang')->toString(),
            );
        } catch (InsufficientCreditsException|TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()])->withInput();
        }

        $charge = $voiceOtp->credits_charged > 0 ? " {$voiceOtp->credits_charged} credit(s) used; returned if the call is not charged." : '';

        return back()->with('flash', ['type' => 'success', 'message' => "Voice OTP call started.{$charge}"]);
    }

    public function status(Request $request, VoiceOtp $voiceOtp, TextifyClient $client, ApplyVoiceOtpResult $applyVoiceOtpResult): RedirectResponse
    {
        if (blank($voiceOtp->call_id)) {
            return back()->with('flash', ['type' => 'error', 'message' => 'No provider call linked.']);
        }

        try {
            $result = $client->voiceOtpStatus((string) $voiceOtp->call_id);
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        $applyVoiceOtpResult->handle($voiceOtp, $result);

        return back()->with('flash', ['type' => 'success', 'message' => 'Voice OTP status updated.']);
    }
}
