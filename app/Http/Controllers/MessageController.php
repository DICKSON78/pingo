<?php

namespace App\Http\Controllers;

use App\Actions\AllowedSenderNames;
use App\Actions\CreateMessage;
use App\Actions\DeleteMessage;
use App\Actions\ResolveAudience;
use App\BillableChannel;
use App\Exceptions\InsufficientCreditsException;
use App\Http\Requests\EstimateMessageRequest;
use App\Http\Requests\StoreMessageRequest;
use App\Models\ChannelRate;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\WhatsappTemplate;
use App\RecipientStatus;
use App\Services\Billing\Pricing;
use App\Services\Textify\TextifyClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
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
    public function create(Request $request, AllowedSenderNames $allowedSenderNames, TextifyClient $client, Pricing $pricing): Response
    {
        return Inertia::render('Messages/Create', [
            'contactsTotal' => $request->user()->contacts()->count(),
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
            'testMode' => config('sms.default') === 'log',
            'preselectedGroupId' => $request->integer('group') ?: null,
            'credits' => $request->user()->credits,
            'pricing' => [
                'metered' => $pricing->isMetered(),
                'smsCreditsPerPart' => $pricing->isMetered() ? ChannelRate::creditsFor(BillableChannel::Sms) : (int) config('sms.credits_per_sms'),
                'whatsappCredits' => $pricing->creditsPerRecipient('whatsapp', ''),
            ],
        ]);
    }

    /**
     * The exact recipient count and credit cost of a campaign, before it is sent.
     */
    public function estimate(EstimateMessageRequest $request, ResolveAudience $resolveAudience, Pricing $pricing): JsonResponse
    {
        $audience = $resolveAudience->handle($request->user(), $request->audience());
        $channel = $request->input('channel', 'sms');
        $body = (string) $request->input('body', '');
        $recipientCount = count($audience['recipients']);
        $creditsPerRecipient = $pricing->creditsPerRecipient($channel, $body);

        return response()->json([
            'recipients' => $recipientCount,
            'skipped' => $audience['skipped'],
            'segments' => $pricing->segments($body)->toArray(),
            'credits_per_recipient' => $creditsPerRecipient,
            'credits_required' => $recipientCount * $creditsPerRecipient,
            'credits_available' => $request->user()->credits,
        ]);
    }

    /**
     * Queue a new SMS campaign.
     */
    public function store(StoreMessageRequest $request, CreateMessage $createMessage, ResolveAudience $resolveAudience): RedirectResponse
    {
        $templateParams = array_values(array_filter(
            array_map('trim', explode(',', (string) $request->input('template_params'))),
            fn (string $value) => $value !== '',
        ));
        $audience = $resolveAudience->handle($request->user(), $request->audience());

        if ($audience['recipients'] === []) {
            return back()
                ->withErrors(['recipients' => 'None of the selected recipients has a phone number we can send to.'])
                ->withInput();
        }

        $recipients = array_map(
            fn (array $recipient) => array_merge($recipient, ['template_params' => $templateParams]),
            $audience['recipients'],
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

        $skippedNote = $audience['skipped'] > 0
            ? " {$audience['skipped']} contact(s) were skipped because their number is not in a supported country."
            : '';

        return redirect()->route('messages.index')
            ->with('flash', ['type' => 'success', 'message' => "Campaign queued for {$message->recipient_count} recipient(s).{$skippedNote}"]);
    }

    /**
     * Display delivery details for a campaign.
     */
    public function show(Request $request, Message $message): Response
    {
        Gate::authorize('view', $message);

        $status = RecipientStatus::tryFrom((string) $request->query('status'));

        $recipients = $message->recipients()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (MessageRecipient $recipient): array => [
                'id' => $recipient->id,
                'phone_number' => $recipient->phone_number,
                'status' => $recipient->status->value,
                'status_label' => $recipient->status->label(),
                'error' => $recipient->error,
                'sent_at' => $recipient->sent_at,
                'delivered_at' => $recipient->delivered_at,
                'status_updated_at' => $recipient->status_updated_at,
            ]);

        $statusCounts = $message->recipients()->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count): int => (int) $count);

        return Inertia::render('Messages/Show', [
            'message' => $message,
            'recipients' => $recipients,
            'statusFilter' => $status?->value,
            'statuses' => collect(RecipientStatus::cases())->map(fn (RecipientStatus $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
                'count' => $statusCounts[$case->value] ?? 0,
            ])->values(),
        ]);
    }

    /**
     * Delete a campaign and its delivery records.
     */
    public function destroy(Request $request, Message $message, DeleteMessage $deleteMessage): RedirectResponse
    {
        Gate::authorize('delete', $message);

        $refundedCount = $deleteMessage->handle($message);

        if ($refundedCount === null) {
            return back()->with('flash', [
                'type' => 'error',
                'message' => 'This campaign is being sent right now. Try again once sending has finished.',
            ]);
        }

        $refundNote = $refundedCount > 0 ? " {$refundedCount} unsent message(s) were refunded." : '';

        return redirect()->route('messages.index')
            ->with('flash', ['type' => 'success', 'message' => "Campaign deleted.{$refundNote}"]);
    }
}
