<?php

use App\Models\User;
use App\Notifications\EmailAlreadyRegisteredNotification;
use App\Notifications\EmailOtpNotification;
use App\Support\EmailOtp;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    Notification::fake();

    keepSession();
});

test('登録画面で必要事項を入力して送信すると、入力したメールアドレスに認証コードが送られ、確認画面に進むこと', function () {
    /** @var TestCase $this */
    $data = validRegistrationData();

    $this->post(route('register'), $data)
        ->assertRedirect(route('register.verify'));

    sentOtpCode($data['email']);

    $this->assertDatabaseCount(User::class, 0);
    $this->assertGuest();
});

test('正しい認証コードを入力すると、ユーザーが登録されてログイン状態になること', function () {
    /** @var TestCase $this */
    registerWithOtp()
        ->assertRedirect(route('items.index'))
        ->assertSessionHas('success', 'ユーザー登録が完了しました');

    $user = User::sole();

    expect($user->name)->toBe('test')
        ->and($user->email)->toBe('test@example.com')
        ->and($user->email_verified_at)->not->toBeNull();

    $this->assertAuthenticatedAs($user);
});

test('登録したパスワードが正しく保存されていること', function () {
    /** @var TestCase $this */
    registerWithOtp();

    expect(Hash::check('password', User::sole()->password))->toBeTrue();
});

test('誤った認証コードでは登録されないこと', function () {
    /** @var TestCase $this */
    $data = validRegistrationData();

    $this->post(route('register'), $data)
        ->assertRedirect(route('register.verify'));

    $code = sentOtpCode($data['email']);

    $this->from(route('register.verify'))
        ->post(route('register.verify'), ['code' => wrongOtpCode($code)])
        ->assertRedirect(route('register.verify'))
        ->assertInvalid(['code' => '認証コードが正しくありません。']);

    $this->assertDatabaseCount(User::class, 0);
    $this->assertGuest();
});

test('有効期限を過ぎた認証コードでは登録できず、登録画面に戻されること', function () {
    /** @var TestCase $this */
    $this->freezeTime();

    $data = validRegistrationData();
    $this->post(route('register'), $data);
    $code = sentOtpCode($data['email']);

    $this->travel(EmailOtp::EXPIRE_MINUTES)->minutes();

    $this->post(route('register.verify'), ['code' => $code])
        ->assertRedirect(route('register'))
        ->assertInvalid(['email' => '登録手続きがされていないか、有効期限が切れています。もう一度入力してください。']);

    $this->assertGuest();
    $this->assertDatabaseCount(User::class, 0);
});

test('上限回数まで間違えると、正しい認証コードでも登録できなくなること', function () {
    /** @var TestCase $this */
    $this->freezeTime();

    $data = validRegistrationData();

    $this->post(route('register'), $data)
        ->assertRedirect(route('register.verify'));

    $code = sentOtpCode($data['email']);

    foreach (range(1, EmailOtp::MAX_ATTEMPTS - 1) as $_) {
        $this->post(route('register.verify'), ['code' => wrongOtpCode($code)])
            ->assertInvalid(['code' => '認証コードが正しくありません。']);
    }

    $this->post(route('register.verify'), ['code' => wrongOtpCode($code)])
        ->assertInvalid(['code' => '入力回数の上限に達しました。メールを再送信してください。']);

    $this->post(route('register.verify'), ['code' => $code])
        ->assertInvalid(['code' => '入力回数の上限に達しました。メールを再送信してください。']);

    $this->assertGuest();
    $this->assertDatabaseCount(User::class, 0);
});

test('再送信すると、古い認証コードは使えず、新しい認証コードで登録できること', function () {
    /** @var TestCase $this */
    $data = validRegistrationData();

    $this->post(route('register'), $data)
        ->assertRedirect(route('register.verify'));

    $oldCode = sentOtpCode($data['email']);

    // 送信記録のリセット
    Notification::fake();

    $this->from(route('register.verify'))
        ->post(route('register.resend'))
        ->assertRedirect(route('register.verify'));

    $newCode = sentOtpCode($data['email']);

    $this->post(route('register.verify'), ['code' => $oldCode])
        ->assertInvalid(['code' => '認証コードが正しくありません。']);

    $this->post(route('register.verify'), ['code' => $newCode])
        ->assertRedirect(route('items.index'))
        ->assertSessionHas('success', 'ユーザー登録が完了しました');

    $user = User::sole();

    $this->assertAuthenticatedAs($user);
});

test('登録済みのメールアドレスでも、エラーを出さずに確認画面に進み、登録済みであることを知らせるメールだけが送られること', function (string $email) {
    /** @var TestCase $this */
    $user = User::factory()->create(['email' => 'test@example.com']);

    $this->post(route('register'), validRegistrationData(['email' => $email]))
        ->assertRedirect(route('register.verify'));

    Notification::assertSentOnDemand(
        EmailAlreadyRegisteredNotification::class,
        function (EmailAlreadyRegisteredNotification $notification, array $channels, object $notifiable) use ($user) {
            return $notifiable->routes['mail'] === $user->email;
        }
    );

    Notification::assertSentTimes(EmailOtpNotification::class, 0);

    $this->assertDatabaseCount(User::class, 1);
})->with([
    '同じメールアドレス' => ['test@example.com'],
    '大文字・小文字だけ異なるメールアドレス' => ['TesT@Example.coM'],
]);

test('同じメールアドレスへの認証コードの送信は1分間に2回までであること', function () {
    /** @var TestCase $this */
    $this->freezeTime();

    $this->post(route('register'), validRegistrationData())
        ->assertRedirect(route('register.verify'));

    $this->post(route('register.resend'))
        ->assertRedirect(route('register.verify'));

    $this->from(route('register.verify'))
        ->post(route('register.resend'))
        ->assertRedirect(route('register.verify'))
        ->assertInvalid(['email' => 'メールの送信回数が上限に達しました。']);

    Notification::assertSentTimes(EmailOtpNotification::class, 2);

    $this->travel(1)->minutes();

    $this->post(route('register.resend'))
        ->assertRedirect(route('register.verify'))
        ->assertValid();

    Notification::assertSentTimes(EmailOtpNotification::class, 3);
});

test('IPアドレスを変更しても、同じメールアドレスへの送信回数は1時間に5回まで・1日に10回までであること', function () {
    /** @var TestCase $this */
    $this->freezeTime();

    foreach (range(1, 5) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "192.168.1.{$i}"])
            ->post(route('register'), validRegistrationData())
            ->assertValid();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.6'])
        ->post(route('register'), validRegistrationData())
        ->assertInvalid(['email' => 'メールの送信回数が上限に達しました。']);

    $this->travel(61)->minutes();

    foreach (range(7, 11) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "192.168.1.{$i}"])
            ->post(route('register'), validRegistrationData())
            ->assertValid();
    }

    $this->travel(61)->minutes();

    $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.12'])
        ->post(route('register'), validRegistrationData())
        ->assertInvalid(['email' => 'メールの送信回数が上限に達しました。']);

    Notification::assertSentTimes(EmailOtpNotification::class, 10);
});

test('認証コードの入力は1分間に10回までであること', function () {
    /** @var TestCase $this */
    $this->post(route('register'), validRegistrationData())
        ->assertRedirect(route('register.verify'));

    $code = sentOtpCode('test@example.com');

    foreach (range(1, 10) as $_) {
        $this->from(route('register.verify'))
            ->post(route('register.verify'), ['code' => wrongOtpCode($code)])
            ->assertRedirect(route('register.verify'));
    }

    $this->post(route('register.verify'), ['code' => wrongOtpCode($code)])
        ->assertStatus(429);
});

test('別のセッションからは認証コードが使えないこと', function () {
    /** @var TestCase $this */
    $data = validRegistrationData();

    $this->post(route('register'), $data)
        ->assertRedirect(route('register.verify'));

    $code = sentOtpCode($data['email']);

    $this->withCookie(config('session.cookie'), Str::random(40));

    $this->post(route('register.verify'), ['code' => $code])
        ->assertRedirect(route('register'))
        ->assertInvalid(['email' => '登録手続きがされていないか、有効期限が切れています。']);

    $this->assertDatabaseCount(User::class, 0);
    $this->assertGuest();
});

test('同じIPアドレスの場合、メールの送信回数は1時間に10回まで・1日に20回までであること', function () {
    /** @var TestCase $this */
    // IPアドレスだけでの上限をみるためミドルウェアとして働くthrottleを止める
    $this->withoutMiddleware(ThrottleRequests::class);

    $this->freezeTime();

    foreach (range(1, 10) as $i) {
        $this->post(route('register'), validRegistrationData([
            'email' => "test_{$i}@example.com",
        ]))->assertValid();
    }

    $this->post(route('register'), validRegistrationData([
        'email' => 'test_11@example.com',
    ]))->assertInvalid(['email' => 'メールの送信回数が上限に達しました。']);

    Notification::assertSentTimes(EmailOtpNotification::class, 10);

    $this->travel(61)->minutes();

    foreach (range(12, 21) as $i) {
        $this->post(route('register'), validRegistrationData([
            'email' => "test_{$i}@example.com",
        ]))->assertValid();
    }

    $this->post(route('register'), validRegistrationData([
        'email' => 'test_22@example.com',
    ]))->assertInvalid(['email' => 'メールの送信回数が上限に達しました。']);

    Notification::assertSentTimes(EmailOtpNotification::class, 20);

    $this->travel(61)->minutes();

    $this->post(route('register'), validRegistrationData([
        'email' => 'test_23@example.com',
    ]))->assertInvalid(['email' => 'メールの送信回数が上限に達しました。']);

    Notification::assertSentTimes(EmailOtpNotification::class, 20);
});

test('メールの再送信の上限に達している人がメールの再送信を行っても、同じIPアドレスを使用する他の人の登録に影響がないこと', function () {
    /** @var TestCase $this */
    $this->freezeTime();

    $this->post(route('register'), validRegistrationData());

    foreach (range(1, 9) as $_) {
        $this->post(route('register.resend'));
    }

    Notification::assertSentTimes(EmailOtpNotification::class, 2);

    $this->travel(1)->minutes();

    $this->post(route('register'), validRegistrationData([
        'email' => 'other@example.com',
    ]))->assertRedirect(route('register.verify'))
        ->assertValid();

    Notification::assertSentTimes(EmailOtpNotification::class, 3);
});
