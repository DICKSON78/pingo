<?php

namespace App\Providers;

use App\Contracts\SmsGateway;
use App\Models\User;
use App\Services\Sms\LogSmsGateway;
use App\Services\Sms\TextifySmsGateway;
use App\Services\Textify\TextifyClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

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
                ),
                'textify' => new TextifySmsGateway(
                    $this->app->make(TextifyClient::class),
                    (string) config('services.textify.sender_name'),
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
        Vite::prefetch(concurrency: 3);

        Model::preventLazyLoading(! app()->isProduction());

        Gate::define('access-admin', fn (User $user): bool => (bool) $user->is_admin);

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip()));

        DevCommands::artisan('schedule:work', 'scheduler');
    }
}
