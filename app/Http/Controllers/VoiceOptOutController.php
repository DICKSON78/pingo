<?php

namespace App\Http\Controllers;

use App\Exceptions\TextifyException;
use App\Http\Requests\StoreVoiceOptOutRequest;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VoiceOptOutController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Voice/OptOuts', [
            'numbers' => $request->user()->voiceOptOuts()->orderBy('number')->pluck('number')->all(),
        ]);
    }

    public function store(StoreVoiceOptOutRequest $request, TextifyClient $client): RedirectResponse
    {
        $number = $request->string('number')->toString();

        try {
            $client->addVoiceOptOut($number);
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        $request->user()->voiceOptOuts()->firstOrCreate(['number' => $number]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Number added to the do-not-call list.']);
    }

    public function destroy(Request $request, string $number, TextifyClient $client): RedirectResponse
    {
        $optOut = $request->user()->voiceOptOuts()->where('number', $number)->firstOrFail();

        try {
            $client->removeVoiceOptOut($number);
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        $optOut->delete();

        return back()->with('flash', ['type' => 'success', 'message' => 'Number removed from the do-not-call list.']);
    }
}
