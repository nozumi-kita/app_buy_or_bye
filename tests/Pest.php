<?php

use App\Enums\ItemStatus;
use App\Notifications\EmailOtpNotification;
use App\Support\GuestSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

function validRegistrationData(array $overrides = []): array
{
    return array_merge([
        'name' => 'test',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ], $overrides);
}

function validItemData(array $overrides = []): array
{
    return array_merge([
        'name' => 'テスト',
        'price' => '10000',
        'memo' => 'テストメモ',
    ], $overrides);
}

function validItemDataUpdate(array $overrides = []): array
{
    return validItemData(array_merge([
        'status' => ItemStatus::Pending->value,
    ], $overrides));
}

function startGuestSession(): string
{
    test()->from(route('login'))
        ->post(route('guest-login'))
        ->assertRedirect(route('items.index'));

    keepSession();

    return GuestSession::hashedSessionId();
}

function validAccountUpdateData(array $overrides = []): array
{
    return array_merge([
        'name' => 'Test太郎',
        'email' => 'test@example.com',
        'password' => 'password',
    ], $overrides);
}

function keepSession(): void
{
    test()->withCookie(config('session.cookie'), Session::getId());
}

function sentOtpCode(string $email): ?string
{
    $code = null;

    Notification::assertSentOnDemand(
        EmailOtpNotification::class,
        function (EmailOtpNotification $notification, array $channels, object $notifiable) use ($email, &$code) {
            $matches = $notifiable->routes['mail'] === $email;

            if ($matches) {
                $code = $notification->code;
            }

            return $matches;
        });

    return $code;
}

function wrongOtpCode(string $code): string
{
    return $code === '000000' ? '111111' : '000000';
}

function registerWithOtp(array $overrides = []): TestResponse
{
    keepSession();

    $data = validRegistrationData($overrides);

    test()->post(route('register'), $data)
        ->assertRedirect(route('register.verify'));

    return test()->post(route('register.verify'), ['code' => sentOtpCode(Str::lower($data['email']))]);
}
