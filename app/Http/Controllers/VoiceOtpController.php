<?php

namespace App\Http\Controllers;

use App\Exceptions\TextifyException;
use App\Http\Requests\StoreVoiceOtpRequest;
use App\Models\VoiceOtp;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VoiceOtpController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Voice/Otp', [
            'otps' => $request->user()->voiceOtps()->latest()->paginate(10),
        ]);
    }

    public function send(StoreVoiceOtpRequest $request, TextifyClient $client): RedirectResponse
    {
        try {
            $result = $client->voiceOtp([
                'to' => $request->input('to'),
                'code' => $request->input('code'),
                'lang' => $request->input('lang'),
            ]);
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()])->withInput();
        }

        $request->user()->voiceOtps()->create([
            'phone_number' => $request->input('to'),
            'language' => $request->input('lang'),
            'call_id' => $result['call_id'] ?? null,
            'status' => $result['status'] ?? 'CALLING',
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Voice OTP call started.']);
    }

    public function status(Request $request, VoiceOtp $voiceOtp, TextifyClient $client): RedirectResponse
    {
        if (blank($voiceOtp->call_id)) {
            return back()->with('flash', ['type' => 'error', 'message' => 'No provider call linked.']);
        }

        try {
            $result = $client->voiceOtpStatus((string) $voiceOtp->call_id);
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        $voiceOtp->update([
            'status' => $result['status'] ?? $voiceOtp->status,
            'result' => $result['result'] ?? $voiceOtp->result,
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Voice OTP status updated.']);
    }
}
