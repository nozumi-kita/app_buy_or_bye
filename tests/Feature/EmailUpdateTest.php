<?php

use App\Models\User;
use App\Notifications\EmailAlreadyRegisteredNotification;
use App\Notifications\EmailChangeNotification;
use App\Notifications\EmailOtpNotification;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    Notification::fake();

    keepSession();

    $this->user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => 'password',
    ]);
});

test('メールアドレス変更画面が表示されること', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user)
        ->get(route('account.email'))
        ->assertOk();
});

test('変更の手続きをすると、新しいメールアドレスに認証コードが送信され、この時点ではメールアドレスが変わらないこと', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user)
        ->put(route('account.email'), [
            'email' => 'new@example.com',
            'password' => 'password',
        ])->assertRedirect(route('account.email.verify'));

    Notification::assertSentOnDemand(
        EmailOtpNotification::class,
        function (EmailOtpNotification $notification, array $channels, object $notifiable) {
            return $notifiable->routes['mail'] === 'new@example.com';
        }
    );

    expect($this->user->refresh()->email)->toBe('test@example.com');
});

test('メールアドレスの変更が完了すると、メールアドレスが変わり、古いメールアドレスに変更の通知が届くこと', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user)
        ->put(route('account.email'), [
            'email' => 'new@example.com',
            'password' => 'password',
        ])->assertRedirect(route('account.email.verify'));

    $code = sentOtpCode('new@example.com');

    $this->post(route('account.email.verify'), ['code' => $code])
        ->assertRedirect(route('settings.index'));

    expect($this->user->refresh()->email)->toBe('new@example.com');

    Notification::assertSentOnDemand(
        EmailChangeNotification::class,
        function (EmailChangeNotification $notification, array $channels, object $notifiable) {
            return $notifiable->routes['mail'] === 'test@example.com';
        }
    );
});

test('誤った認証コードではメールアドレスが変わらないこと', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user)
        ->put(route('account.email'), [
            'email' => 'new@example.com',
            'password' => 'password',
        ])->assertRedirect(route('account.email.verify'));

    $code = sentOtpCode('new@example.com');

    $this->from(route('account.email.verify'))
        ->post(route('account.email.verify'), ['code' => wrongOtpCode($code)])
        ->assertRedirect(route('account.email.verify'))
        ->assertInvalid(['code' => '認証コードが正しくありません。']);

    expect($this->user->refresh()->email)->toBe('test@example.com');
});

test('変更先のメールアドレスが登録済みでも確認画面に進み、登録済みの案内メールが送られること', function () {
    /** @var TestCase $this */
    User::factory()->create(['email' => 'other@example.com']);

    $this->actingAs($this->user)
        ->put(route('account.email'), [
            'email' => 'other@example.com',
            'password' => 'password',
        ])->assertRedirect(route('account.email.verify'));

    Notification::assertSentOnDemand(
        EmailAlreadyRegisteredNotification::class,
        function (EmailAlreadyRegisteredNotification $notification, array $channels, object $notifiable) {
            return $notifiable->routes['mail'] === 'other@example.com';
        }
    );

    Notification::assertSentTimes(EmailOtpNotification::class, 0);
});

test('各項目が空・不正な形式なら変更手続きができないこと', function (array $overrides, array $errors) {
    /** @var TestCase $this */
    $this->actingAs($this->user)
        ->from(route('account.email'))
        ->put(route('account.email'), [
            'email' => 'test_hanako@example.com',
            'password' => 'password',
            ...$overrides,
        ])->assertRedirect(route('account.email'))
        ->assertInvalid($errors);

    Notification::assertNothingSent();

    $this->user->refresh();

    expect($this->user->email)->toBe('test@example.com');
})->with([
    'emailが現在と同じ' => [['email' => 'test@example.com'], ['email']],
    'emailが空' => [['email' => ''], ['email']],
    'emailにドメインがない' => [['email' => 'email'], ['email']],
    'emailがドットレスドメインである' => [['email' => 'test@test'], ['email']],
    'emailに引用符が入っている' => [['email' => '"test"@example.com'], ['email']],
    'emailにカッコが入っている' => [['email' => '(test)@example.com'], ['email']],
    'emailにIPアドレス(IPV4)が直書きされている' => [['email' => 'test@[192.0.2.1]'], ['email']],
    'emailにIPアドレス(IPV6)が直書きされている' => [['email' => 'test@[IPv6:2001:db8::1]'], ['email']],
    'passwordが空' => [['password' => ''], ['password']],
    'passwordが違う' => [['password' => 'wrongpassword'], ['password']],
]);

test('認証コードは一度しか使えないこと', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user)
        ->put(route('account.email'), [
            'email' => 'new@example.com',
            'password' => 'password',
        ])->assertRedirect(route('account.email.verify'));

    $code = sentOtpCode('new@example.com');

    $this->post(route('account.email.verify'), ['code' => $code])
        ->assertRedirect(route('settings.index'))
        ->assertSessionHas('success', 'メールアドレスの変更が完了しました');

    $this->post(route('account.email.verify'), ['code' => $code])
        ->assertRedirect(route('account.email'))
        ->assertInvalid(['email' => '変更手続きが行われていないか、有効期限が切れています。もう一度入力してください。']);
});

test('認証コードの入力は1分間に10回までであること', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user)
        ->put(route('account.email'), validAccountUpdateData([
            'email' => 'new@example.com',
        ]))->assertRedirect(route('account.email.verify'));

    $code = sentOtpCode('new@example.com');

    foreach (range(1, 10) as $_) {
        $this->from(route('account.email.verify'))
            ->post(route('account.email.verify'), ['code' => wrongOtpCode($code)])
            ->assertRedirect(route('account.email.verify'));
    }

    $this->post(route('account.email.verify'), ['code' => wrongOtpCode($code)])
        ->assertStatus(429);
});

describe('DNSチェック', function () {
    test('本番環境では、メールを受け取れないドメインでは変更手続きができないこと', function () {
        /** @var TestCase $this */
        $this->app->detectEnvironment(fn () => 'production');

        // 環境を production にすると、テスト中は無効なCSRFチェックが有効になるため外す
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $this->actingAs($this->user)
            ->from(route('account.email'))
            ->put(route('account.email'), validAccountUpdateData([
                'email' => 'test@example.test',
            ]))->assertRedirect(route('account.email'))
            ->assertInvalid('email');

        Notification::assertNothingSent();
    });

    test('本番環境以外では、メールを受け取れないドメインでも変更手続きができること', function () {
        /** @var TestCase $this */
        $this->actingAs($this->user)
            ->from(route('account.email'))
            ->put(route('account.email'), validAccountUpdateData([
                'email' => 'test@example.test',
            ]))->assertRedirect(route('account.email.verify'));

        Notification::assertSentOnDemand(
            EmailOtpNotification::class,
            function (EmailOtpNotification $notification, array $channels, object $notifiable) {
                return $notifiable->routes['mail'] === 'test@example.test';
            }
        );
    });
});
