<?php

namespace App\Http\Controllers;

use App\Actions\SettleVoiceCallout;
use App\Actions\StartVoiceCallout;
use App\BillableChannel;
use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\TextifyException;
use App\Http\Requests\StoreVoiceCalloutRequest;
use App\Http\Requests\VoiceControlRequest;
use App\Models\ChannelRate;
use App\Models\VoiceCallout;
use App\Services\Billing\Pricing;
use App\Services\Textify\TextifyClient;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class VoiceCalloutController extends Controller
{
    public function index(Request $request, Pricing $pricing): Response
    {
        return Inertia::render('Voice/Callouts', [
            'callouts' => $request->user()->voiceCallouts()->latest()->paginate(10),
            'contactsTotal' => $request->user()->contacts()->count(),
            'pricing' => [
                'metered' => $pricing->isMetered(),
                'creditsPerBlock' => ChannelRate::creditsFor(BillableChannel::VoiceCall),
                'blockSeconds' => ChannelRate::unitSecondsFor(BillableChannel::VoiceCall),
            ],
        ]);
    }

    public function quote(StoreVoiceCalloutRequest $request, Pricing $pricing): JsonResponse
    {
        $recipients = $this->recipients($request);
        $people = $recipients->count();

        if ($people === 0) {
            return response()->json(['message' => 'Select at least one recipient with a Tanzanian number.'], 422);
        }

        // Priced in the customer's credits only: the provider's wholesale price and the platform's balance stay private.
        $longestVarsLength = (int) $recipients->max(fn (array $recipient): int => array_sum(array_map('mb_strlen', $recipient['vars'] ?? [])));
        $creditsHeld = $people * $pricing->voiceCallReservePerRecipient($request->string('message')->toString().str_repeat(' ', $longestVarsLength));

        return response()->json([
            'people' => $people,
            'credits_held' => $creditsHeld,
            'credits_available' => $request->user()->credits,
            'can_afford' => $request->user()->credits >= $creditsHeld,
        ]);
    }

    public function store(StoreVoiceCalloutRequest $request, StartVoiceCallout $startVoiceCallout): RedirectResponse
    {
        $recipients = $this->recipients($request)->values()->all();

        if ($recipients === []) {
            return back()->with('flash', ['type' => 'error', 'message' => 'Select at least one recipient with a Tanzanian number.'])->withInput();
        }

        try {
            $callout = $startVoiceCallout->handle(
                $request->user(),
                $request->string('name')->toString(),
                $request->string('language')->toString(),
                $request->string('message')->toString(),
                $recipients,
            );
        } catch (InsufficientCreditsException|TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()])->withInput();
        }

        $held = $callout->credits_reserved > 0 ? " {$callout->credits_reserved} credit(s) are held; unused credits come back when it ends." : '';

        return back()->with('flash', ['type' => 'success', 'message' => "Voice call-out started.{$held}"]);
    }

    public function refresh(Request $request, VoiceCallout $voiceCallout, TextifyClient $client, SettleVoiceCallout $settleVoiceCallout): RedirectResponse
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

        if (in_array($voiceCallout->status, SettleVoiceCallout::FINAL_STATUSES, true)) {
            try {
                $settleVoiceCallout->handle($voiceCallout);
            } catch (TextifyException $exception) {
                return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
            }
        }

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
            $phoneNumber = PhoneNumber::normalizeAllowed((string) $contact->phone_number, config('billing.voice_country_codes'));

            if ($phoneNumber !== null) {
                $recipients->push(['to' => $phoneNumber, 'vars' => ['name' => $contact->name]]);
            }
        }

        foreach ($request->array('phone_numbers') as $phoneNumber) {
            if (filled($phoneNumber)) {
                $recipients->push(['to' => PhoneNumber::normalize($phoneNumber) ?? $phoneNumber, 'vars' => ['name' => 'Mteja']]);
            }
        }

        return $recipients->unique('to');
    }
}
