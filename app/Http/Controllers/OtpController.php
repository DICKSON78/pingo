<?php

namespace App\Http\Controllers;

use App\Exceptions\TextifyException;
use App\Http\Requests\StoreOtpRequest;
use App\Http\Requests\VerifyOtpRequest;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class OtpController extends Controller
{
    public function index(Request $request, TextifyClient $client): Response
    {
        $senderNames = [];

        if (! app()->runningUnitTests() && $client->isConfigured()) {
            try {
                $senderNames = Cache::remember('textify.sender_names', now()->addMinutes(10), fn () => $client->senderNames());
            } catch (TextifyException) {
                $senderNames = [];
            }
        }

        return Inertia::render('Otp/Index', [
            'requests' => $request->user()->otpRequests()->latest()->paginate(10),
            'senderNames' => collect($senderNames)
                ->filter(fn (array $item) => ($item['status'] ?? null) === 'approved'
                    && ! ($item['is_disabled'] ?? false)
                    && ($item['name'] ?? null) !== 'Textify')
                ->map(fn (array $item) => $item['name'])
                ->values()
                ->all(),
        ]);
    }

    public function send(StoreOtpRequest $request, TextifyClient $client): RedirectResponse
    {
        $payload = [
            'phone_number' => $request->input('phone_number'),
            'channel' => $request->input('channel'),
        ];

        foreach (['brand_name', 'sender_name', 'email_address'] as $field) {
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
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()])->withInput();
        }

        $request->user()->otpRequests()->create([
            'phone_number' => $payload['phone_number'],
            'channel' => $payload['channel'],
            'brand_name' => $payload['brand_name'] ?? null,
            'sender_name' => $payload['sender_name'] ?? null,
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'OTP sent via '.$payload['channel'].'.']);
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
            ->where('phone_number', $request->input('phone_number'))
            ->where('status', 'sent')
            ->latest()
            ->first();

        if ($otpRequest !== null) {
            $otpRequest->update(['status' => 'verified', 'verified_at' => now()]);
        }

        return back()->with('flash', ['type' => 'success', 'message' => 'OTP verified successfully.']);
    }
}
