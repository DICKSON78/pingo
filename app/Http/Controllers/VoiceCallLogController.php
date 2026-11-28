<?php

namespace App\Http\Controllers;

use App\Exceptions\TextifyException;
use App\Services\Textify\TextifyClient;
use Inertia\Inertia;
use Inertia\Response;

class VoiceCallLogController extends Controller
{
    public function index(TextifyClient $client): Response
    {
        try {
            $calls = $client->voiceCalls();
        } catch (TextifyException) {
            $calls = [];
        }

        return Inertia::render('Voice/CallLog', ['calls' => $calls]);
    }
}
