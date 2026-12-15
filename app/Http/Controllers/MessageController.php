<?php

namespace App\Http\Controllers;

use App\Actions\AllowedSenderNames;
use App\Actions\CreateMessage;
use App\Exceptions\InsufficientCreditsException;
use App\Http\Requests\StoreMessageRequest;
use App\Models\Message;
use App\Models\WhatsappTemplate;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    /**
     * Display the message history.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('Messages/Index', [
            'messages' => $request->user()->messages()
                ->latest()
                ->paginate(10),
        ]);
    }

    /**
     * Show the compose form and its recipient options.
     */
    public function create(Request $request, AllowedSenderNames $allowedSenderNames, TextifyClient $client): Response
    {
        return Inertia::render('Messages/Create', [
            'contacts' => $request->user()->contacts()
                ->get(['id', 'name', 'phone_number']),
            'contactLists' => $request->user()->contactLists()
                ->withCount('contacts')
                ->get(['id', 'name']),
            'templates' => $request->user()->templates()
                ->get(['id', 'name', 'body']),
            'whatsappTemplates' => WhatsappTemplate::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'template_id', 'params_count', 'preview']),
            'senderNames' => $allowedSenderNames->for($request->user()),
            'gatewayConfigured' => $client->isConfigured(),
            'credits' => $request->user()->credits,
        ]);
    }

    /**
     * Queue a new SMS campaign.
     */
    public function store(StoreMessageRequest $request, CreateMessage $createMessage): RedirectResponse
    {
        $templateParams = array_values(array_filter(
            array_map('trim', explode(',', (string) $request->input('template_params'))),
            fn (string $value) => $value !== '',
        ));
        $recipients = array_map(
            fn (array $recipient) => array_merge($recipient, ['template_params' => $templateParams]),
            $this->resolveRecipients($request),
        );

        try {
            $message = $createMessage->handle($request->user(), [
                'body' => $request->validated('body'),
                'sender_name' => $request->input('sender_name'),
                'channel' => $request->input('channel', 'sms'),
                'whatsapp_template_id' => $request->input('whatsapp_template_id')
                    ? WhatsappTemplate::findOrFail($request->input('whatsapp_template_id'))->template_id
                    : null,
                'recipients' => $recipients,
                'scheduled_at' => $request->input('scheduled_at')
                    ? Carbon::parse($request->input('scheduled_at'))
                    : null,
            ]);
        } catch (InsufficientCreditsException $exception) {
            return back()
                ->with('flash', ['type' => 'error', 'message' => $exception->getMessage()])
                ->withInput();
        }

        return redirect()->route('messages.index')
            ->with('flash', ['type' => 'success', 'message' => "Campaign queued for {$message->recipient_count} recipient(s)."]);
    }

    /**
     * Display delivery details for a campaign.
     */
    public function show(Request $request, Message $message): Response
    {
        $this->authorize('view', $message);

        return Inertia::render('Messages/Show', [
            'message' => $message,
            'recipients' => $message->recipients()->latest()->paginate(20),
        ]);
    }

    /**
     * Delete a campaign and its delivery records.
     */
    public function destroy(Request $request, Message $message): RedirectResponse
    {
        $this->authorize('delete', $message);

        $message->delete();

        return redirect()->route('messages.index')
            ->with('flash', ['type' => 'success', 'message' => 'Campaign deleted successfully.']);
    }

    /**
     * Resolve all selected contacts, lists and manual numbers into recipients.
     *
     * @return array<int, array{phone_number: string, contact_id: int|null}>
     */
    private function resolveRecipients(StoreMessageRequest $request): array
    {
        $user = $request->user();
        $recipients = new Collection;

        $contactIds = $request->array('contacts');

        if ($contactIds !== []) {
            $contacts = $user->contacts()->whereKey($contactIds)->get(['id', 'phone_number']);

            foreach ($contacts as $contact) {
                $recipients->push([
                    'phone_number' => $contact->phone_number,
                    'contact_id' => $contact->id,
                ]);
            }
        }

        $contactListIds = $request->array('contact_lists');

        if ($contactListIds !== []) {
            $contactLists = $user->contactLists()
                ->whereKey($contactListIds)
                ->with('contacts:id,phone_number')
                ->get();

            foreach ($contactLists as $contactList) {
                foreach ($contactList->contacts as $contact) {
                    $recipients->push([
                        'phone_number' => $contact->phone_number,
                        'contact_id' => $contact->id,
                    ]);
                }
            }
        }

        foreach ($request->array('phone_numbers') as $phoneNumber) {
            if (is_string($phoneNumber) && trim($phoneNumber) !== '') {
                $recipients->push([
                    'phone_number' => trim($phoneNumber),
                    'contact_id' => null,
                ]);
            }
        }

        return $recipients->unique('phone_number')->values()->all();
    }
}
