<?php

namespace Tests\Feature;

use App\Contracts\SmsGateway;
use App\Exceptions\RetryableSendException;
use App\Jobs\SendMessage;
use App\Jobs\SendMessageBatch;
use App\MessageStatus;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\User;
use App\RecipientStatus;
use App\Services\Messaging\CampaignProgress;
use App\Services\Sms\LogSmsGateway;
use App\Services\Sms\SmsBatch;
use App\Services\Sms\SmsBatchResult;
use App\Services\Sms\TextifySmsGateway;
use App\Services\Textify\TextifyClient;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fakes\FakeSmsGateway;
use Tests\TestCase;

class SendMessageTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.textify.requests_per_minute', 1000);
    }

    /**
     * @return array<string, array{0: string, 1: class-string}>
     */
    public static function gatewaySettings(): array
    {
        return [
            'pingo sends real SMS' => ['pingo', TextifySmsGateway::class],
            'textify still sends real SMS' => ['textify', TextifySmsGateway::class],
            'log is test mode' => ['log', LogSmsGateway::class],
        ];
    }

    #[DataProvider('gatewaySettings')]
    public function test_the_sms_gateway_setting_picks_the_right_gateway(string $setting, string $gateway): void
    {
        config()->set('sms.default', $setting);
        $this->app->forgetInstance(SmsGateway::class);

        $this->assertInstanceOf($gateway, app(SmsGateway::class));
    }

    public function test_five_hundred_recipients_are_sent_in_provider_batches_not_one_request_each(): void
    {
        $gateway = $this->fakeGateway(batchSize: 200);
        $message = $this->campaign(recipients: 500);

        $this->runCampaign($message);

        $this->assertCount(3, $gateway->calls);
        $this->assertSame([200, 200, 100], array_map(fn (array $call) => count($call['phones']), $gateway->calls));
        $this->assertSame(['batch', 'batch', 'batch'], array_column($gateway->calls, 'method'));
        $this->assertSame(MessageStatus::Sent, $message->fresh()->status);
        $this->assertSame(500, $message->fresh()->sent_count);
        $this->assertSame(500, $message->recipients()->where('status', RecipientStatus::Sent->value)->count());
    }

    public function test_the_real_gateway_sends_one_http_request_per_batch_with_an_idempotency_key(): void
    {
        config()->set('services.textify.api_key', 'test-key');
        Http::fake(['*/messages' => Http::response(['success' => true, 'status_code' => 201, 'data' => null], 201)]);
        $this->app->instance(SmsGateway::class, new TextifySmsGateway(app(TextifyClient::class), 'PINGO', 200));

        $message = $this->campaign(recipients: 500);

        $this->runCampaign($message);

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Idempotency-Key')
            && str_starts_with($request->header('Idempotency-Key')[0], "pingo-{$message->id}-")
            && count($request['messages']) <= 200
            && $request['messages'][0]['content'] === $message->body);
        $this->assertSame(500, $message->fresh()->sent_count);
    }

    public function test_a_single_recipient_uses_the_single_send(): void
    {
        $gateway = $this->fakeGateway();
        $message = $this->campaign(recipients: 1);

        $this->runCampaign($message);

        $this->assertSame(['one'], array_column($gateway->calls, 'method'));
        $this->assertSame(MessageStatus::Sent, $message->fresh()->status);
    }

    public function test_a_refused_batch_is_failed_and_refunded(): void
    {
        $this->fakeGateway()->respondWith(fn () => SmsBatchResult::rejected('Sender name is not approved.', 'creation_error'));
        $message = $this->campaign(recipients: 3, creditsPerRecipient: 2);
        $message->user->forceFill(['credits' => 0])->save();

        $this->runCampaign($message);

        $this->assertSame(MessageStatus::Failed, $message->fresh()->status);
        $this->assertSame(6, $message->user->fresh()->credits);
        $this->assertDatabaseHas('message_recipients', ['message_id' => $message->id, 'status' => 'failed', 'error_code' => 'creation_error']);
    }

    public function test_a_batch_refused_for_a_bad_number_is_retried_one_by_one_and_only_the_bad_number_is_refunded(): void
    {
        $gateway = $this->fakeGateway()->respondWith(function (SmsBatch $batch) {
            $hasBadNumber = collect($batch->messages)->contains(fn ($message) => $message->phoneNumber === '255700000002');

            return $hasBadNumber ? SmsBatchResult::rejected('Invalid receiver.', 'validation_error') : SmsBatchResult::accepted();
        });
        $message = $this->campaign(recipients: 3);
        $message->user->forceFill(['credits' => 0])->save();

        $this->runCampaign($message);

        $this->assertSame(['batch', 'one', 'one', 'one'], array_column($gateway->calls, 'method'));
        $this->assertSame(MessageStatus::PartiallyFailed, $message->fresh()->status);
        $this->assertSame(2, $message->fresh()->sent_count);
        $this->assertSame(1, $message->fresh()->failed_count);
        $this->assertSame(1, $message->user->fresh()->credits);
        $this->assertDatabaseHas('message_recipients', ['phone_number' => '255700000002', 'status' => 'failed']);
    }

    public function test_provider_errors_are_retried_with_the_same_idempotency_key(): void
    {
        $attempt = 0;
        $gateway = $this->fakeGateway()->respondWith(function () use (&$attempt) {
            $attempt++;

            return $attempt === 1 ? SmsBatchResult::retryable('Provider busy.', 'rate_limited') : SmsBatchResult::accepted();
        });
        $message = $this->campaign(recipients: 2, status: MessageStatus::Processing, recipientStatus: RecipientStatus::Sending);
        $job = new SendMessageBatch($message->id, $message->recipients()->pluck('id')->all());

        try {
            $job->handle($gateway, app(CampaignProgress::class));
            $this->fail('A retryable provider error should be thrown so the queue retries the batch.');
        } catch (RetryableSendException) {
            $this->assertSame(2, $message->recipients()->where('status', RecipientStatus::Sending->value)->count());
        }

        $job->handle($gateway, app(CampaignProgress::class));

        $this->assertCount(2, $gateway->calls);
        $this->assertSame($gateway->calls[0]['key'], $gateway->calls[1]['key']);
        $this->assertSame(MessageStatus::Sent, $message->fresh()->status);
    }

    public function test_a_batch_that_never_got_an_answer_is_left_unconfirmed_and_refunded_only_after_three_days(): void
    {
        $message = $this->campaign(recipients: 2, status: MessageStatus::Processing, recipientStatus: RecipientStatus::Sending);
        $message->user->forceFill(['credits' => 0])->save();

        (new SendMessageBatch($message->id, $message->recipients()->pluck('id')->all()))->failed(new RetryableSendException('Timed out.'));

        $this->assertSame(2, $message->recipients()->where('status', RecipientStatus::Unknown->value)->count());
        $this->assertSame(0, $message->user->fresh()->credits);

        $this->travel(73)->hours();
        $this->artisan('messages:reconcile-unconfirmed')->assertSuccessful();

        $this->assertSame(2, $message->recipients()->where('status', RecipientStatus::Failed->value)->count());
        $this->assertSame(2, $message->user->fresh()->credits);
    }

    public function test_a_failed_split_refunds_recipients_that_were_never_sent(): void
    {
        $message = $this->campaign(recipients: 2, status: MessageStatus::Processing);
        $message->user->forceFill(['credits' => 0])->save();

        (new SendMessage($message->id))->failed(new \RuntimeException('Database went away.'));

        $this->assertSame(2, $message->user->fresh()->credits);
        $this->assertSame(MessageStatus::Failed, $message->fresh()->status);
    }

    public function test_a_deleted_campaign_is_ignored_by_the_jobs(): void
    {
        $gateway = $this->fakeGateway();

        (new SendMessage(999999))->handle($gateway, app(CampaignProgress::class));
        (new SendMessageBatch(999999, [1, 2]))->handle($gateway, app(CampaignProgress::class));

        $this->assertSame([], $gateway->calls);
    }

    private function fakeGateway(int $batchSize = 100): FakeSmsGateway
    {
        $gateway = new FakeSmsGateway($batchSize);
        $this->app->instance(SmsGateway::class, $gateway);

        return $gateway;
    }

    private function campaign(int $recipients, int $creditsPerRecipient = 1, MessageStatus $status = MessageStatus::Queued, RecipientStatus $recipientStatus = RecipientStatus::Pending): Message
    {
        $message = Message::factory()->for(User::factory())->create([
            'status' => $status,
            'recipient_count' => $recipients,
            'credits_per_recipient' => $creditsPerRecipient,
            'credits_used' => $recipients * $creditsPerRecipient,
            'sent_count' => 0,
            'failed_count' => 0,
        ]);

        $now = now();
        MessageRecipient::insert(array_map(fn (int $index) => [
            'message_id' => $message->id,
            'phone_number' => sprintf('2557%08d', $index),
            'status' => $recipientStatus->value,
            'created_at' => $now,
            'updated_at' => $now,
        ], range(1, $recipients)));

        return $message;
    }

    private function runCampaign(Message $message): void
    {
        (new SendMessage($message->id))->handle(app(SmsGateway::class), app(CampaignProgress::class));
    }
}
