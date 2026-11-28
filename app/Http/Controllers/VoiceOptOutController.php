<?php

namespace App\Http\Controllers;

use App\Exceptions\TextifyException;
use App\Http\Requests\StoreVoiceOptOutRequest;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class VoiceOptOutController extends Controller
{
    public function index(TextifyClient $client): Response
    {
        try {
            $numbers = $client->voiceOptOuts();
        } catch (TextifyException) {
            $numbers = [];
        }

        return Inertia::render('Voice/OptOuts', ['numbers' => $numbers]);
    }

    public function store(StoreVoiceOptOutRequest $request, TextifyClient $client): RedirectResponse
    {
        try {
            $client->addVoiceOptOut($request->string('number')->toString());
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        return back()->with('flash', ['type' => 'success', 'message' => 'Number added to the do-not-call list.']);
    }

    public function destroy(string $number, TextifyClient $client): RedirectResponse
    {
        try {
            $client->removeVoiceOptOut($number);
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        return back()->with('flash', ['type' => 'success', 'message' => 'Number removed from the do-not-call list.']);
    }
}
