<?php

use App\Http\Controllers\TextifyWebhookController;
use App\Http\Middleware\EnforceIdleSessionTimeout;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\NoCacheForAuthenticatedResponses;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Provider webhooks are machine-to-machine: they skip the web stack so they create no sessions.
            Route::post('/webhooks/purchase', [TextifyWebhookController::class, 'purchase'])
                ->middleware('throttle:120,1')
                ->name('webhooks.purchase');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            NoCacheForAuthenticatedResponses::class,
            EnforceIdleSessionTimeout::class,
        ]);

        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);

        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // In the browser a rate limit becomes a readable message on the same page, not a bare 429 error page.
        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            $seconds = max(1, (int) ($exception->getHeaders()['Retry-After'] ?? 60));
            $message = $seconds < 60
                ? "Too many attempts. Please try again in {$seconds} seconds."
                : 'Too many attempts. Please try again in '.(int) ceil($seconds / 60).' minute(s).';

            $response = back(fallback: $request->user() ? route('dashboard') : route('login'))->withInput($request->except([
                'password', 'password_confirmation', 'current_password', 'code',
            ]));

            // Signed-in pages show flash messages; the sign-in forms show errors under the email field.
            return $request->user()
                ? $response->with('flash', ['type' => 'error', 'message' => $message])
                : $response->withErrors(['email' => $message]);
        });
    })->create();
