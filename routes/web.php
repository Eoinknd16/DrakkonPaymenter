<?php

use App\Http\Controllers\Drakkon\MyStatusController;
use App\Http\Controllers\Drakkon\PublicProductController;
use App\Http\Controllers\SocialLoginController;
use App\Http\Controllers\TicketAttachmentController;
use App\Http\Middleware\MustVerfiyEmail;
use App\Livewire\Auth;
use App\Livewire\Cart;
use App\Livewire\Client;
use App\Livewire\Dashboard;
use App\Livewire\Home;
use App\Livewire\Invoices;
use App\Livewire\Products;
use App\Livewire\Services;
use App\Livewire\Tickets;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('home');

// Public, unauthenticated catalogue for the Drakkon storefront.
Route::get('/public-products', [PublicProductController::class, 'index'])->name('public-products');
Route::group(['prefix' => 'cart-data'], function () {
    Route::get('/', [\App\Http\Controllers\Drakkon\CartApiController::class, 'index'])->name('cart-data.index');
    Route::post('/remove', [\App\Http\Controllers\Drakkon\CartApiController::class, 'removeItem'])->name('cart-data.remove');
    Route::post('/quantity', [\App\Http\Controllers\Drakkon\CartApiController::class, 'updateQuantity'])->name('cart-data.quantity');
    Route::post('/coupon', [\App\Http\Controllers\Drakkon\CartApiController::class, 'applyCoupon'])->name('cart-data.apply-coupon');
    Route::post('/coupon/remove', [\App\Http\Controllers\Drakkon\CartApiController::class, 'removeCoupon'])->name('cart-data.remove-coupon');
});
Route::post('/checkout-data', [\App\Http\Controllers\Drakkon\CheckoutController::class, 'checkout'])->name('checkout-data');
Route::post('/quick-add', [\App\Http\Controllers\Drakkon\QuickAddController::class, 'add'])->name('quick-add');
// Auth gate in front of Passport's authorize endpoint: forces login first
// (correctly capturing the intended URL), then forwards on to the real
// authorize page once authenticated.
Route::get('/oauth-login', function () {
    return redirect('https://billing.drakkon-hosting.com/oauth/authorize?' . request()->getQueryString());
})->middleware(['web', 'auth'])->name('oauth-login-gate');
// Destroy the session and log out the user.
// auth()->logout();
// Authorization routes
Route::group(['middleware' => ['web', 'guest']], function () {
    Route::get('/login', Auth\Login::class)->name('login');
    Route::get('/2fa', Auth\Tfa::class)->name('2fa');
    Route::get('/register', Auth\Register::class)->name('register');
    // Todo
    Route::get('/password/request', Auth\Password\Request::class)->name('password.request');
    Route::get('/password/reset/{token}', Auth\Password\Reset::class)->name('password.reset');

    Route::get('/oauth/{provider}', [SocialLoginController::class, 'redirect'])->name('oauth.redirect');
    Route::get('/oauth/{provider}/callback', [SocialLoginController::class, 'handle'])->name('oauth.handle');
});

Route::group(['middleware' => ['web', 'auth', MustVerfiyEmail::class]], function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    Route::get('/invoices', Invoices\Index::class)->name('invoices');
    Route::get('/invoices/{invoice}', Invoices\Show::class)->name('invoices.show')->middleware('can:view,invoice');

    Route::get('/tickets', Tickets\Index::class)->name('tickets');
    Route::get('/tickets/create', Tickets\Create::class)->name('tickets.create');
    Route::get('/tickets/{ticket}', Tickets\Show::class)->name('tickets.show')->middleware('can:view,ticket');

    Route::get('/services', Services\Index::class)->name('services');
    Route::get('/services/{service}', Services\Show::class)->name('services.show')->middleware('can:view,service');
    Route::get('/services/{service}/upgrade', Services\Upgrade::class)->name('services.upgrade')->middleware('can:view,service');
    
Route::get('/payment-intent/{invoice}', [\App\Http\Controllers\Drakkon\PaymentController::class, 'intent'])->name('payment-intent');

Route::post('/invoice-data/{invoice}/cancel', [\App\Http\Controllers\Drakkon\CheckoutController::class, 'cancel'])->name('invoice-data.cancel');
    // Own-account status endpoint for the Drakkon storefront dashboard.
    Route::get('/my-status', [MyStatusController::class, 'show'])->name('my-status');
});

	Route::group(['prefix' => 'security-data', 'middleware' => ['web', 'auth']], function () {
        Route::get('/', [\App\Http\Controllers\Drakkon\SecurityController::class, 'index'])->name('security-data.index');
        Route::post('/logout', [\App\Http\Controllers\Drakkon\SecurityController::class, 'logout'])->name('security-data.logout');
	Route::post('/change-password', [\App\Http\Controllers\Drakkon\SecurityController::class, 'changePassword'])->name('security-data.change-password');
        Route::post('/2fa/start', [\App\Http\Controllers\Drakkon\SecurityController::class, 'startTwoFactor'])->name('security-data.2fa-start');
        Route::post('/2fa/confirm', [\App\Http\Controllers\Drakkon\SecurityController::class, 'confirmTwoFactor'])->name('security-data.2fa-confirm');
        Route::post('/2fa/disable', [\App\Http\Controllers\Drakkon\SecurityController::class, 'disableTwoFactor'])->name('security-data.2fa-disable');
        Route::post('/sessions/{sessionId}/logout', [\App\Http\Controllers\Drakkon\SecurityController::class, 'logoutSession'])->name('security-data.logout-session');
    });

	Route::group(['prefix' => 'notification-data', 'middleware' => ['web', 'auth']], function () {
        Route::get('/', [\App\Http\Controllers\Drakkon\NotificationController::class, 'index'])->name('notification-data.index');
        Route::post('/save', [\App\Http\Controllers\Drakkon\NotificationController::class, 'save'])->name('notification-data.save');
    });

	Route::group(['prefix' => 'payment-method-data', 'middleware' => ['web', 'auth']], function () {
        Route::get('/', [\App\Http\Controllers\Drakkon\PaymentMethodController::class, 'index'])->name('payment-method-data.index');
        Route::post('/setup-intent', [\App\Http\Controllers\Drakkon\PaymentMethodController::class, 'setupIntent'])->name('payment-method-data.setup-intent');
        Route::post('/{ulid}/remove', [\App\Http\Controllers\Drakkon\PaymentMethodController::class, 'remove'])->name('payment-method-data.remove');
    });
	Route::group(['prefix' => 'backup-data', 'middleware' => ['web', 'auth']], function () {

    Route::get('/my-services', [\App\Http\Controllers\Drakkon\BackupController::class, 'myServices'])->name('backup-data.my-services');
    Route::post('/upload-restore', [\App\Http\Controllers\Drakkon\BackupController::class, 'uploadRestore'])->name('backup-data.upload-restore');
});
Route::get('/panel-account-data', [\App\Http\Controllers\Drakkon\PanelAccountController::class, 'credentials'])->middleware(['web', 'auth'])->name('panel-account-data');
Route::group(['prefix' => 'power-data', 'middleware' => ['web', 'auth']], function () {
    Route::get('/{service}/status', [\App\Http\Controllers\Drakkon\PowerController::class, 'status'])->name('power-data.status');
    Route::post('/{service}/start', [\App\Http\Controllers\Drakkon\PowerController::class, 'start'])->name('power-data.start');
    Route::post('/{service}/stop', [\App\Http\Controllers\Drakkon\PowerController::class, 'stop'])->name('power-data.stop');
});
Route::group(['middleware' => ['web', 'auth']], function () {
    Route::get('/account', Client\Account::class)->name('account');
    Route::get('/account/security', Client\Security::class)->name('account.security');
    Route::get('/account/credits', Client\Credits::class)->name('account.credits');
    Route::get('/account/payment-methods', Client\PaymentMethods::class)->name('account.payment-methods');
    Route::get('/account/notifications', Client\Notifications::class)->name('account.notifications');

    Route::get('/email/verify', Auth\VerifyEmail::class)->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('dashboard');
    })->middleware(['signed'])->name('verification.verify');
    Route::get('/tickets/attachments/{attachment:uuid}', [TicketAttachmentController::class, 'download'])->name('tickets.attachments.show')->middleware('can:view,attachment');
});

Route::get('cart', Cart::class)->name('cart')->middleware('checkout');

Route::group(['prefix' => 'products', 'middleware' => 'checkout'], function () {
    Route::get('/{category:slug}', Products\Index::class)->name('category.show')/* ->where('category', '[A-Za-z0-9_/-]+') */;
    Route::get('/{category:slug}/{product:slug}', Products\Show::class)->name('products.show')/* ->where('category', '[A-Za-z0-9_/-]+') */;
    Route::get('/{category:slug}/{product:slug}/checkout', Products\Checkout::class)->name('products.checkout')/* ->where('category', '[A-Za-z0-9_/-]+') */;
    // Allow for nested categories
});

Route::group([
    'as' => 'passport.',
    'prefix' => config('passport.path', 'oauth'),
    'namespace' => '\Laravel\Passport\Http\Controllers',
], function () {
    Route::get('/oauth/authorize', [
        'uses' => 'Laravel\Passport\Http\Controllers\AuthorizationController@authorize',
        'as' => 'x.authorize',
        'middleware' => ['web', 'auth'],
    ]);
});
