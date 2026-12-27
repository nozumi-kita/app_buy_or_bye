<?php

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    Notification::fake();

    $this->user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => 'password',
    ]);
});

test('パスワードリセットのメール送信画面が表示されること', function () {
    /** @var TestCase $this */
    $this->get(route('password.request'))
        ->assertOk()
        ->assertViewIs('auth.forgot-password');
});

test('登録済みのメールアドレスに、パスワードの再設定メールが送られること', function (string $email) {
    /** @var TestCase $this */
    $this->post(route('password.request'), [
        'email' => $email,
    ])->assertRedirect(route('password.request'))
        ->assertSessionHas('success', 'パスワード再設定用のメールを送信しました');

    Notification::assertSentToTimes($this->user, ResetPasswordNotification::class, 1);
})->with([
    '登録と同じ入力' => ['email' => 'test@example.com'],
    '大文字を含む入力' => ['email' => 'TesT@Example.coM'],
]);

test('未登録のメールアドレスでも、登録済みの場合と同じ表示になり、メールは送られないこと', function () {
    /** @var TestCase $this */
    $this->post(route('password.request'), [
        'email' => 'test_wrong@example.com',
    ])->assertRedirect(route('password.request'))
        ->assertSessionHas('success', 'パスワード再設定用のメールを送信しました');

    Notification::assertNothingSent();
});

test('メールのリンクから再設定画面を開けること', function () {
    /** @var TestCase $this */
    $this->post(route('password.email'), [
        'email' => 'test@example.com',
    ])->assertRedirect(route('password.email'))
        ->assertSessionHas('success', 'パスワード再設定用のメールを送信しました');

    Notification::assertSentTo($this->user, function (ResetPasswordNotification $notification, array $channels) {
        $this->get($notification->toMail($this->user)->actionUrl)
            ->assertOk()
            ->assertViewIs('auth.reset-password')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee('test@example.com')
            ->assertSee($notification->token);

        return true;
    });
});

test('有効なトークンならパスワードを変更できること', function () {
    /** @var TestCase $this */
    $this->post(route('password.email'), [
        'email' => 'test@example.com',
    ])->assertRedirect(route('password.email'))
        ->assertSessionHas('success', 'パスワード再設定用のメールを送信しました');

    Notification::assertSentTo($this->user, function (ResetPasswordNotification $notification, array $channels) {
        $resetUrl = $notification->toMail($this->user)->actionUrl;

        $this->from($resetUrl)
            ->post(route('password.update'), [
                'token' => $notification->token,
                'email' => 'test@example.com',
                'password' => 'newpassword',
                'password_confirmation' => 'newpassword',
            ])->assertRedirect(route('login'))
            ->assertSessionHas('success', 'パスワードの変更が完了しました');

        return true;
    });

    $this->assertCredentials([
        'email' => 'test@example.com',
        'password' => 'newpassword',
    ]);
});

test('有効期限切れのトークンでは、パスワードを変更できないこと', function () {
    /** @var TestCase $this */
    $this->freezeTime();

    $this->post(route('password.email'), [
        'email' => 'test@example.com',
    ])->assertRedirect(route('password.email'))
        ->assertSessionHas('success', 'パスワード再設定用のメールを送信しました');

    $this->travel(61)->minutes();

    Notification::assertSentTo($this->user, function (ResetPasswordNotification $notification, array $channels) {
        $resetUrl = $notification->toMail($this->user)->actionUrl;

        $this->from($resetUrl)
            ->post(route('password.update'), [
                'token' => $notification->token,
                'email' => 'test@example.com',
                'password' => 'newpassword',
                'password_confirmation' => 'newpassword',
            ])->assertRedirect(route('password.request'))
            ->assertInvalid(['email' => 'リンクが無効か、有効期限が切れています。もう一度メールアドレスを入力してください。']);

        return true;
    });

    $this->assertCredentials([
        'email' => 'test@example.com',
        'password' => 'password',
    ]);
});

test('新しいパスワードが8文字未満の場合、更新できないこと', function () {
    /** @var TestCase $this */
    $this->post(route('password.email'), [
        'email' => 'test@example.com',
    ])->assertRedirect(route('password.email'))
        ->assertSessionHas('success', 'パスワード再設定用のメールを送信しました');

    Notification::assertSentTo($this->user, function (ResetPasswordNotification $notification, array $channels) {
        $resetUrl = $notification->toMail($this->user)->actionUrl;

        $this->from($resetUrl)
            ->post(route('password.update'), [
                'token' => $notification->token,
                'email' => 'test@example.com',
                'password' => 'passwor',
                'password_confirmation' => 'passwor',
            ])->assertRedirect($resetUrl)
            ->assertInvalid(['password' => 'パスワードの文字数は、8文字以上である必要があります。']);

        return true;
    });

    $this->assertCredentials([
        'email' => 'test@example.com',
        'password' => 'password',
    ]);
});

test('同じメールアドレスに実際に送信される回数は1分間に1回まで', function () {
    /** @var TestCase $this */
    $this->freezeTime();

    $this->post(route('password.request'), [
        'email' => 'test@example.com',
    ])->assertValid();

    $this->post(route('password.request'), [
        'email' => 'test@example.com',
    ])->assertValid();

    Notification::assertSentToTimes($this->user, ResetPasswordNotification::class, 1);

    $this->travel(1)->minutes();

    $this->post(route('password.request'), [
        'email' => 'test@example.com',
    ])->assertValid();

    Notification::assertSentToTimes($this->user, ResetPasswordNotification::class, 2);
});

test('異なるメールアドレスを指定しても、同一IPアドレスからの送信回数は1分間に5回まで・1時間に10回までであること', function () {
    /** @var TestCase $this */
    $this->freezeTime();

    foreach (range(1, 5) as $i) {
        $this->post(route('password.request'), [
            'email' => "test_{$i}@example.com",
        ])->assertValid();
    }

    $this->post(route('password.request'), [
        'email' => 'test_6@example.com',
    ])->assertStatus(429);

    $this->travel(1)->minutes();

    foreach (range(7, 11) as $i) {
        $this->post(route('password.request'), [
            'email' => "test_{$i}@example.com",
        ])->assertValid();
    }

    $this->travel(1)->minutes();

    $this->post(route('password.request'), [
        'email' => 'test_12@example.com',
    ])->assertStatus(429);
});

test('IPアドレスを変更しても、同じメールアドレスへの送信回数は1時間に5回までであること', function () {
    /** @var TestCase $this */
    $this->freezeTime();

    foreach (range(1, 5) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "192.168.1.{$i}"])
            ->post(route('password.request'), [
                'email' => 'test@example.com',
            ])->assertValid();

        $this->travel(1)->minutes();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.6'])
        ->post(route('password.request'), [
            'email' => 'test@example.com',
        ])->assertStatus(429);

    $this->travel(61)->minutes();

    $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.7'])
        ->post(route('password.request'), [
            'email' => 'test@example.com',
        ])->assertValid();

    Notification::assertSentTimes(ResetPasswordNotification::class, 6);
});

test('パスワードの再設定の入力は1分間に5回までであること', function () {
    /** @var TestCase $this */
    $this->freezeTime();

    $this->post(route('password.email'), [
        'email' => 'test@example.com',
    ])->assertRedirect(route('password.email'))
        ->assertSessionHas('success', 'パスワード再設定用のメールを送信しました');

    $token = '';
    $resetUrl = '';

    Notification::assertSentTo($this->user, function (ResetPasswordNotification $notification, array $channels) use (&$resetUrl, &$token) {
        $token = $notification->token;
        $resetUrl = $notification->toMail($this->user)->actionUrl;

        return true;
    });

    foreach (range(1, 5) as $_) {
        $this->from($resetUrl)
            ->post(route('password.update'), [
                'token' => $token,
                'email' => 'test@example.com',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])->assertRedirect($resetUrl);
    }

    $this->from($resetUrl)
        ->post(route('password.update'), [
            'token' => $token,
            'email' => 'test@example.com',
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
        ])->assertStatus(429);

    $this->travel(1)->minutes();

    $this->from($resetUrl)
        ->post(route('password.update'), [
            'token' => $token,
            'email' => 'test@example.com',
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
        ])->assertRedirect(route('login'));

    $this->assertCredentials([
        'email' => 'test@example.com',
        'password' => 'newpassword',
    ]);
});
