<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountEmailController;
use App\Http\Controllers\AccountEmailOtpController;
use App\Http\Controllers\AccountNotificationController;
use App\Http\Controllers\AccountPasswordController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\UserSuspensionController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GuestSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\RegisterOtpController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\MedalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Middleware\EnsureAuthenticatedOrGuestSession;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/items');

Route::controller(AuthenticatedSessionController::class)->group(function () {
    Route::get('/login', 'create')->middleware('guest')->name('login');
    Route::post('/login', 'store')->middleware('guest');
    Route::post('/logout', 'destroy')
        ->middleware([EnsureAuthenticatedOrGuestSession::class])
        ->name('logout');
});

Route::controller(RegisteredUserController::class)->middleware('guest')->group(function () {
    Route::get('/register', 'create')->name('register');
    Route::post('/register', 'store')->middleware('throttle:register');
});

Route::controller(RegisterOtpController::class)->middleware('guest')->group(function () {
    Route::get('/register/verify', 'create')->name('register.verify');
    Route::post('/register/verify', 'store')
        ->middleware('throttle:register-verify');
    Route::post('/register/resend', 'resend')
        ->middleware('throttle:register')
        ->name('register.resend');
});

Route::controller(PasswordResetLinkController::class)->middleware('guest')->group(function () {
    Route::get('/forgot-password', 'create')->name('password.request');
    Route::post('/forgot-password', 'store')
        ->middleware('throttle:password.email')
        ->name('password.email');
});

Route::controller(NewPasswordController::class)->middleware('guest')->group(function () {
    Route::get('/reset-password/{token}', 'create')->name('password.reset');
    Route::post('/reset-password', 'store')
        ->middleware('throttle:password.update')
        ->name('password.update');
});

Route::post('/guest-login', GuestSessionController::class)
    ->middleware('guest')
    ->middleware('throttle:guest-login')
    ->name('guest-login');

Route::resource('items', ItemController::class)
    ->middleware(EnsureAuthenticatedOrGuestSession::class)
    ->middlewareFor('store', 'throttle:items.store')
    ->middlewareFor('update', 'throttle:items.update')
    ->whereNumber('item');

Route::get('/medals', MedalController::class)
    ->middleware('auth')
    ->name('medals');

Route::controller(SettingController::class)->middleware('auth')->group(function () {
    Route::get('/settings', 'index')->name('settings.index');
});

Route::controller(AccountController::class)->middleware('auth')->group(function () {
    Route::get('/account/edit', 'edit')->name('account.edit');
    Route::put('/account', 'update')
        ->middleware('throttle:account.update')
        ->name('account.update');
    Route::delete('/account', 'destroy')
        ->middleware('throttle:account.destroy')
        ->name('account.destroy');
});

Route::controller(AccountNotificationController::class)->middleware('auth')->group(function () {
    Route::get('/account/notifications/', 'edit')->name('account.notifications');
    Route::put('/account/notifications/', 'update');
});

Route::controller(AccountEmailController::class)->middleware('auth')->group(function () {
    Route::get('/account/email', 'edit')->name('account.email');
    Route::put('/account/email', 'update')
        ->middleware('throttle:account.email.update');
});

Route::controller(AccountEmailOtpController::class)->middleware('auth')->group(function () {
    Route::get('/account/email/verify', 'create')->name('account.email.verify');
    Route::post('/account/email/verify', 'store')
        ->middleware('throttle:account.email.verify');
    Route::post('/account/email/resend', 'resend')
        ->middleware('throttle:account.email.update')
        ->name('account.email.resend');
});

Route::controller(AccountPasswordController::class)->middleware('auth')->group(function () {
    Route::get('/account/password', 'edit')->name('account.password');
    Route::put('/account/password', 'update')
        ->middleware('throttle:account.password.update');
});

Route::controller(ReportController::class)->middleware('auth')->group(function () {
    Route::get('/report', 'index')->name('report.index');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:access-admin'])
    ->group(function () {
        Route::redirect('/', '/admin/users');

        Route::controller(AdminUserController::class)->group(function () {
            Route::get('/users', 'index')->name('users.index');
            Route::get('/users/{user}', 'show')
                ->whereNumber('user')
                ->name('users.show');
        });

        Route::controller(UserSuspensionController::class)->group(function () {
            Route::post('/users/{user}/suspension', 'store')
                ->whereNumber('user')
                ->name('users.suspension.store');
            Route::delete('/users/{user}/suspension', 'destroy')
                ->whereNumber('user')
                ->name('users.suspension.destroy');
        });
    });
