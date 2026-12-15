<?php

use App\Http\Controllers\Admin\CapitalController as AdminCapitalController;
use App\Http\Controllers\Admin\ChannelRateController as AdminChannelRateController;
use App\Http\Controllers\Admin\PackageController as AdminPackageController;
use App\Http\Controllers\Admin\PurchaseController as AdminPurchaseController;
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
use App\Http\Controllers\VoiceCallLogController;
use App\Http\Controllers\VoiceCalloutController;
use App\Http\Controllers\VoiceOptOutController;
use App\Http\Controllers\VoiceOtpController;
use App\Models\SmsPackage;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'packages' => SmsPackage::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'credits', 'price']),
    ]);
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Lets the dashboard report real user activity (typing, scrolling) so the 5-minute idle timeout only ends truly idle sessions.
    Route::post('/session/keep-alive', fn () => response()->noContent())->name('session.keep-alive');

    Route::get('/developer', [DeveloperController::class, 'index'])->name('developer.index');
    Route::post('/developer/tokens', [DeveloperController::class, 'store'])->name('developer.tokens.store');
    Route::post('/developer/tokens/{token}/rotate', [DeveloperController::class, 'rotate'])->whereNumber('token')->name('developer.tokens.rotate');
    Route::delete('/developer/tokens/{token}', [DeveloperController::class, 'destroy'])->whereNumber('token')->name('developer.tokens.destroy');

    Route::get('/contacts/search', [ContactController::class, 'search'])->name('contacts.search');
    Route::resource('contacts', ContactController::class)->except(['show', 'create', 'edit']);
    Route::post('/contacts/import', [ContactController::class, 'import'])->middleware('throttle:10,1')->name('contacts.import');
    Route::post('/contacts/sync', [ContactController::class, 'sync'])->middleware('throttle:provider-reads')->name('contacts.sync');

    Route::post('/contact-lists/from-selection', [ContactListController::class, 'storeFromSelection'])->name('contact-lists.from-selection');
    Route::resource('contact-lists', ContactListController::class)->except(['show', 'create', 'edit']);
    Route::post('/contact-lists/{contact_list}/members', [ContactListController::class, 'addMembers'])->name('contact-lists.members.add');
    Route::delete('/contact-lists/{contact_list}/members', [ContactListController::class, 'removeMembers'])->name('contact-lists.members.remove');
    Route::post('/messages/estimate', [MessageController::class, 'estimate'])->name('messages.estimate');
    Route::post('/messages', [MessageController::class, 'store'])->middleware('throttle:sms-sends')->name('messages.store');
    Route::resource('messages', MessageController::class)->only(['index', 'create', 'show', 'destroy']);
    Route::resource('templates', TemplateController::class)->except(['show', 'create', 'edit']);

    Route::get('/otp', [OtpController::class, 'index'])->name('otp.index');
    Route::post('/otp/send', [OtpController::class, 'send'])->middleware('throttle:provider-actions')->name('otp.send');
    Route::post('/otp/verify', [OtpController::class, 'verify'])->middleware('throttle:otp-verify')->name('otp.verify');

    Route::get('/voice/callouts', [VoiceCalloutController::class, 'index'])->name('voice.callouts.index');
    Route::post('/voice/callouts/quote', [VoiceCalloutController::class, 'quote'])->name('voice.callouts.quote');
    Route::post('/voice/callouts', [VoiceCalloutController::class, 'store'])->middleware('throttle:provider-actions')->name('voice.callouts.store');
    Route::post('/voice/callouts/{voiceCallout}/refresh', [VoiceCalloutController::class, 'refresh'])->middleware('throttle:provider-reads')->name('voice.callouts.refresh');
    Route::post('/voice/callouts/{voiceCallout}/control', [VoiceCalloutController::class, 'control'])->middleware('throttle:provider-reads')->name('voice.callouts.control');
    Route::get('/voice/callouts/{voiceCallout}/results', [VoiceCalloutController::class, 'results'])->middleware('throttle:provider-reads')->name('voice.callouts.results');

    Route::get('/voice/opt-outs', [VoiceOptOutController::class, 'index'])->name('voice.opt-outs.index');
    Route::post('/voice/opt-outs', [VoiceOptOutController::class, 'store'])->name('voice.opt-outs.store');
    Route::delete('/voice/opt-outs/{number}', [VoiceOptOutController::class, 'destroy'])->name('voice.opt-outs.destroy');

    Route::get('/voice/call-log', [VoiceCallLogController::class, 'index'])->name('voice.call-log.index');

    Route::get('/voice/otp', [VoiceOtpController::class, 'index'])->name('voice.otp.index');
    Route::post('/voice/otp', [VoiceOtpController::class, 'send'])->middleware('throttle:provider-actions')->name('voice.otp.send');
    Route::post('/voice/otp/{voiceOtp}/status', [VoiceOtpController::class, 'status'])->middleware('throttle:provider-reads')->name('voice.otp.status');

    Route::get('/transactions', [CreditTransactionController::class, 'index'])->name('transactions.index');
    Route::post('/credits/packages', [SmsPurchaseController::class, 'store'])->middleware('throttle:payments')->name('credits.packages.store');
    Route::post('/credits/purchases/{purchase}/check', [SmsPurchaseController::class, 'check'])->middleware('throttle:provider-reads')->name('credits.purchases.check');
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
        Route::get('/pricing', [AdminChannelRateController::class, 'index'])->name('pricing.index');
        Route::put('/pricing/{channel}', [AdminChannelRateController::class, 'update'])->name('pricing.update');
        Route::get('/purchases', [AdminPurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/capital', [AdminCapitalController::class, 'index'])->name('capital.index');
        Route::post('/capital/sync', [AdminCapitalController::class, 'syncBalance'])->middleware('throttle:provider-reads')->name('capital.sync');
        Route::post('/capital', [AdminCapitalController::class, 'store'])->name('capital.store');
        Route::delete('/capital/{capital}', [AdminCapitalController::class, 'destroy'])->name('capital.destroy');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('throttle:6,1')->name('profile.destroy');
});

require __DIR__.'/auth.php';
