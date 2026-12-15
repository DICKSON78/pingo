<?php

namespace App\Providers;

use App\Contracts\SmsGateway;
use App\Models\PersonalAccessToken;
use App\Models\User;
use App\Services\Sms\LogSmsGateway;
use App\Services\Sms\TextifySmsGateway;
use App\Services\Textify\TextifyClient;
use App\Support\PhoneNumber;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TextifyClient::class, fn () => new TextifyClient(
            (string) config('services.textify.base_url'),
            config('services.textify.api_key'),
        ));

        $this->app->singleton(SmsGateway::class, function () {
            return match (config('sms.default')) {
                'log' => new LogSmsGateway(
                    $this->app->make('log')->getLogger(),
                    (float) config('sms.gateways.log.failure_rate', 0),
                    (int) config('services.textify.batch_size', 500),
                ),
                // 'pingo' is the public name for live sending; 'textify' is kept so existing .env files still work.
                'pingo', 'textify' => new TextifySmsGateway(
                    $this->app->make(TextifyClient::class),
                    (string) config('services.textify.sender_name'),
                    (int) config('services.textify.batch_size', 500),
                ),
                default => throw new InvalidArgumentException('Unsupported SMS gateway: '.config('sms.default')),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        Vite::prefetch(concurrency: 3);

        Model::preventLazyLoading(! app()->isProduction());

        Gate::define('access-admin', fn (User $user): bool => (bool) $user->is_admin);

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip()));

        // A spam guard on top of credit charges: caps how fast anyone can trigger OTPs and voice calls.
        RateLimiter::for('provider-actions', fn (Request $request) => Limit::perMinute(10)
            ->by($request->user()?->id ?: $request->ip()));

        // Works across all email addresses, so one address cannot try passwords on many accounts (the form also limits each email to 5 tries).
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));

        // Passcodes are short, so each number gets only a few guesses before it has to wait.
        RateLimiter::for('otp-verify', function (Request $request): Limit {
            $phoneNumber = (string) $request->input('phone_number');

            return Limit::perMinutes(10, 5)->by(implode('|', [
                $request->user()?->id ?: $request->ip(),
                PhoneNumber::normalize($phoneNumber) ?? $phoneNumber,
            ]));
        });

        // Each campaign send can reach thousands of numbers, so a burst of sends is never needed from the dashboard.
        RateLimiter::for('sms-sends', fn (Request $request) => Limit::perMinute(20)
            ->by($request->user()?->id ?: $request->ip()));

        // Every purchase pushes a payment prompt to a phone, so cap them to stop anyone spamming a number with prompts.
        RateLimiter::for('payments', fn (Request $request) => Limit::perMinutes(10, 5)
            ->by($request->user()?->id ?: $request->ip()));

        // Buttons that ask a provider (Pingo, Google, mobile money) for fresh data: enough for normal use, not for hammering.
        RateLimiter::for('provider-reads', fn (Request $request) => Limit::perMinute(30)
            ->by($request->user()?->id ?: $request->ip()));

        // Shared by every queue worker, so batch sends never exceed the provider's request rate.
        RateLimiter::for('textify-sms', fn () => Limit::perMinute(max(1, (int) config('services.textify.requests_per_minute'))));

        DevCommands::artisan('schedule:work', 'scheduler');
    }
}
