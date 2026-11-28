<?php

namespace App\Http\Controllers;

use App\Exceptions\TextifyException;
use App\Http\Requests\StoreVoiceCalloutRequest;
use App\Http\Requests\VoiceControlRequest;
use App\Models\VoiceCallout;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class VoiceCalloutController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Voice/Callouts', [
            'callouts' => $request->user()->voiceCallouts()->latest()->paginate(10),
            'contacts' => $request->user()->contacts()->get(['id', 'name', 'phone_number']),
        ]);
    }

    public function quote(StoreVoiceCalloutRequest $request, TextifyClient $client): JsonResponse
    {
        $people = $this->recipients($request)->count();

        if ($people === 0) {
            return response()->json(['message' => 'Select at least one recipient.'], 422);
        }

        try {
            $estimate = $client->voiceQuote([
                'people' => $people,
                'longest_text' => min(5000, mb_strlen((string) $request->input('message')) + 60),
                'offer_opt_out' => true,
            ]);
        } catch (TextifyException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json($estimate);
    }

    public function store(StoreVoiceCalloutRequest $request, TextifyClient $client): RedirectResponse
    {
        $recipients = $this->recipients($request)->values()->all();

        if ($recipients === []) {
            return back()->with('flash', ['type' => 'error', 'message' => 'Select at least one recipient.'])->withInput();
        }

        $reference = 'pingo-'.Str::uuid();

        try {
            $result = $client->voiceSend([
                'name' => $request->input('name'),
                'language' => $request->input('language'),
                'reference' => $reference,
                'message' => $request->input('message'),
                'offer_opt_out' => true,
                'recipients' => $recipients,
            ]);
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()])->withInput();
        }

        $callOut = $result['call_out'] ?? [];

        $request->user()->voiceCallouts()->create([
            'name' => $request->input('name'),
            'language' => $request->input('language'),
            'message' => $request->input('message'),
            'reference' => $reference,
            'callout_id' => $callOut['id'] ?? null,
            'status' => $callOut['status'] ?? 'RUNNING',
            'total' => $callOut['total'] ?? count($recipients),
            'reserved' => $callOut['reserved'] ?? 0,
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Voice call-out started.']);
    }

    public function refresh(Request $request, VoiceCallout $voiceCallout, TextifyClient $client): RedirectResponse
    {
        if (blank($voiceCallout->callout_id)) {
            return back()->with('flash', ['type' => 'error', 'message' => 'No provider call-out linked.']);
        }

        try {
            $result = $client->voiceCallout((string) $voiceCallout->callout_id);
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        $voiceCallout->update([
            'status' => $result['status'] ?? $voiceCallout->status,
            'total' => $result['total'] ?? $voiceCallout->total,
            'reserved' => $result['reserved'] ?? $voiceCallout->reserved,
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Call-out status updated.']);
    }

    public function results(VoiceCallout $voiceCallout, TextifyClient $client): JsonResponse
    {
        if (blank($voiceCallout->callout_id)) {
            return response()->json(['message' => 'No provider call-out linked.'], 422);
        }

        try {
            return response()->json($client->voiceCalloutResults((string) $voiceCallout->callout_id));
        } catch (TextifyException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function control(VoiceControlRequest $request, VoiceCallout $voiceCallout, TextifyClient $client): RedirectResponse
    {
        if (blank($voiceCallout->callout_id)) {
            return back()->with('flash', ['type' => 'error', 'message' => 'No provider call-out linked.']);
        }

        try {
            $result = $client->voiceControl((string) $voiceCallout->callout_id, $request->string('action')->toString());
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        $voiceCallout->update(['status' => $result['status'] ?? $voiceCallout->status]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Call-out '.$request->string('action')->toString().' applied.']);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function recipients(StoreVoiceCalloutRequest $request): Collection
    {
        $user = $request->user();
        $recipients = collect();

        $contacts = $user->contacts()->whereKey($request->array('contacts'))->get(['id', 'name', 'phone_number']);

        foreach ($contacts as $contact) {
            $recipients->push(['to' => $contact->phone_number, 'vars' => ['name' => $contact->name]]);
        }

        foreach ($request->array('phone_numbers') as $phoneNumber) {
            if (filled($phoneNumber)) {
                $recipients->push(['to' => $phoneNumber, 'vars' => ['name' => 'Mteja']]);
            }
        }

        return $recipients->unique('to');
    }
}
