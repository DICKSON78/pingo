<?php

use App\Http\Controllers\Admin\CapitalController as AdminCapitalController;
use App\Http\Controllers\Admin\PackageController as AdminPackageController;
use App\Http\Controllers\Admin\SenderNameController as AdminSenderNameController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\WhatsappTemplateController as AdminWhatsappTemplateController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContactListController;
use App\Http\Controllers\CreditTransactionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeveloperController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SmsPurchaseController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\TextifyWebhookController;
use App\Http\Controllers\VoiceCallLogController;
use App\Http\Controllers\VoiceCalloutController;
use App\Http\Controllers\VoiceOptOutController;
use App\Http\Controllers\VoiceOtpController;
use App\Models\SmsPackage;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
        'packages' => Schema::hasTable('sms_packages')
            ? SmsPackage::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'credits', 'price'])
            : [],
    ]);
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/developer', [DeveloperController::class, 'index'])->name('developer.index');
    Route::post('/developer/tokens', [DeveloperController::class, 'store'])->name('developer.tokens.store');
    Route::delete('/developer/tokens/{token}', [DeveloperController::class, 'destroy'])->name('developer.tokens.destroy');

    Route::resource('contacts', ContactController::class)->except(['show', 'create', 'edit']);
    Route::post('/contacts/import', [ContactController::class, 'import'])->name('contacts.import');
    Route::post('/contacts/sync', [ContactController::class, 'sync'])->name('contacts.sync');

    Route::resource('contact-lists', ContactListController::class)->except(['show', 'create', 'edit']);
    Route::resource('messages', MessageController::class)->only(['index', 'create', 'store', 'show', 'destroy']);
    Route::resource('templates', TemplateController::class)->except(['show', 'create', 'edit']);

    Route::get('/otp', [OtpController::class, 'index'])->name('otp.index');
    Route::post('/otp/send', [OtpController::class, 'send'])->name('otp.send');
    Route::post('/otp/verify', [OtpController::class, 'verify'])->name('otp.verify');

    Route::get('/voice/callouts', [VoiceCalloutController::class, 'index'])->name('voice.callouts.index');
    Route::post('/voice/callouts/quote', [VoiceCalloutController::class, 'quote'])->name('voice.callouts.quote');
    Route::post('/voice/callouts', [VoiceCalloutController::class, 'store'])->name('voice.callouts.store');
    Route::post('/voice/callouts/{voiceCallout}/refresh', [VoiceCalloutController::class, 'refresh'])->name('voice.callouts.refresh');
    Route::post('/voice/callouts/{voiceCallout}/control', [VoiceCalloutController::class, 'control'])->name('voice.callouts.control');
    Route::get('/voice/callouts/{voiceCallout}/results', [VoiceCalloutController::class, 'results'])->name('voice.callouts.results');

    Route::get('/voice/opt-outs', [VoiceOptOutController::class, 'index'])->name('voice.opt-outs.index');
    Route::post('/voice/opt-outs', [VoiceOptOutController::class, 'store'])->name('voice.opt-outs.store');
    Route::delete('/voice/opt-outs/{number}', [VoiceOptOutController::class, 'destroy'])->name('voice.opt-outs.destroy');

    Route::get('/voice/call-log', [VoiceCallLogController::class, 'index'])->name('voice.call-log.index');

    Route::get('/voice/otp', [VoiceOtpController::class, 'index'])->name('voice.otp.index');
    Route::post('/voice/otp', [VoiceOtpController::class, 'send'])->name('voice.otp.send');
    Route::post('/voice/otp/{voiceOtp}/status', [VoiceOtpController::class, 'status'])->name('voice.otp.status');

    Route::get('/transactions', [CreditTransactionController::class, 'index'])->name('transactions.index');
    Route::post('/credits/packages', [SmsPurchaseController::class, 'store'])->name('credits.packages.store');
    Route::post('/credits/purchases/{purchase}/check', [SmsPurchaseController::class, 'check'])->name('credits.purchases.check');
    Route::post('/credits/purchases/{purchase}/cancel', [SmsPurchaseController::class, 'cancel'])->name('credits.purchases.cancel');

    Route::middleware('can:access-admin')->prefix('/admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users/{user}/credits', [AdminUserController::class, 'topUp'])->name('users.top-up');
        Route::patch('/users/{user}/provider', [AdminUserController::class, 'updateTextify'])->name('users.provider');

        Route::get('/sender-names', [AdminSenderNameController::class, 'index'])->name('sender-names.index');
        Route::post('/sender-names', [AdminSenderNameController::class, 'store'])->name('sender-names.store');
        Route::put('/sender-names/{id}', [AdminSenderNameController::class, 'update'])->name('sender-names.update');
        Route::patch('/sender-names/{id}/assign', [AdminSenderNameController::class, 'assign'])->name('sender-names.assign');
        Route::delete('/sender-names/{id}', [AdminSenderNameController::class, 'destroy'])->name('sender-names.destroy');

        Route::resource('whatsapp-templates', AdminWhatsappTemplateController::class)->except(['show', 'create', 'edit']);
        Route::resource('packages', AdminPackageController::class)->except(['show', 'create', 'edit']);
        Route::patch('/tiers/{tier}', [AdminPackageController::class, 'updateTier'])->name('tiers.update');
        Route::get('/capital', [AdminCapitalController::class, 'index'])->name('capital.index');
        Route::post('/capital/sync', [AdminCapitalController::class, 'syncBalance'])->name('capital.sync');
        Route::post('/capital', [AdminCapitalController::class, 'store'])->name('capital.store');
        Route::delete('/capital/{capital}', [AdminCapitalController::class, 'destroy'])->name('capital.destroy');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::post('/webhooks/purchase', [TextifyWebhookController::class, 'purchase'])
    ->withoutMiddleware(ValidateCsrfToken::class)
    ->name('webhooks.purchase');
