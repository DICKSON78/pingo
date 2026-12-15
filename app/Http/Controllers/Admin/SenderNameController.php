<?php

namespace App\Http\Controllers\Admin;

use App\Actions\AllowedSenderNames;
use App\Exceptions\TextifyException;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignSenderNameRequest;
use App\Http\Requests\StoreSenderNameRequest;
use App\Http\Requests\UpdateSenderNameRequest;
use App\Models\User;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class SenderNameController extends Controller
{
    public function index(Request $request, AllowedSenderNames $allowedSenderNames): Response
    {
        $senderNames = [];

        if (! app()->runningUnitTests()) {
            try {
                $senderNames = $allowedSenderNames->all();
            } catch (TextifyException) {
                $senderNames = [];
            }
        }

        $senderNames = collect($senderNames)->map(function (array $item) {
            if (($item['name'] ?? null) === 'Textify') {
                $item['name'] = 'System sender';
            }

            return $item;
        })->all();

        return Inertia::render('Admin/SenderNames/Index', [
            'senderNames' => $senderNames,
            'customers' => User::whereNotNull('provider_customer_id')
                ->get(['id', 'name', 'provider_customer_id']),
        ]);
    }

    public function store(StoreSenderNameRequest $request, TextifyClient $client): RedirectResponse
    {
        try {
            $client->createSenderName($request->validated());
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()])->withInput();
        }

        Cache::forget(AllowedSenderNames::CACHE_KEY);

        return back()->with('flash', ['type' => 'success', 'message' => 'Sender name requested. Await provider approval.']);
    }

    public function update(UpdateSenderNameRequest $request, string $id, TextifyClient $client): RedirectResponse
    {
        try {
            $client->updateSenderName($id, $request->validated());
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        Cache::forget(AllowedSenderNames::CACHE_KEY);

        return back()->with('flash', ['type' => 'success', 'message' => 'Sender name updated.']);
    }

    public function assign(AssignSenderNameRequest $request, string $id, TextifyClient $client): RedirectResponse
    {
        try {
            $client->assignSenderName($id, $request->array('users'));
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        Cache::forget(AllowedSenderNames::CACHE_KEY);

        return back()->with('flash', ['type' => 'success', 'message' => 'Assigned users updated.']);
    }

    public function destroy(string $id, TextifyClient $client): RedirectResponse
    {
        try {
            $client->deleteSenderName($id);
        } catch (TextifyException $exception) {
            return back()->with('flash', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        Cache::forget(AllowedSenderNames::CACHE_KEY);

        return back()->with('flash', ['type' => 'success', 'message' => 'Sender name deleted.']);
    }
}
