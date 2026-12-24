<?php

use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    Notification::fake();
});

describe('未認証(ログインユーザーでもゲストユーザーでもない)', function () {
    test('登録画面が表示されること', function () {
        /** @var TestCase $this */
        $this->get(route('register'))->assertOk()->assertViewIs('auth.register');
    });

    test('登録画面にログイン画面へのリンクが表示され、「ホームに戻る」は表示されないこと', function () {
        /** @var TestCase $this */
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('アカウントをお持ちの方')
            ->assertDontSee('ホームに戻る');
    });

    test('各項目で登録できること', function (array $overrides) {
        /** @var TestCase $this */
        registerWithOtp($overrides)
            ->assertRedirect(route('items.index'));

        $this->assertDatabaseCount('users', 1);
        $this->assertAuthenticated();
    })->with([
        'nameが1文字' => [['name' => 'a']],
        'nameが50文字' => [['name' => str_repeat('a', 50)]],
    ]);

    test('メールアドレスは小文字で保存されること', function () {
        /** @var TestCase $this */
        registerWithOtp(['email' => 'TesT@Example.coM']);

        $user = User::sole();

        expect($user->email)->toBe('test@example.com');
    });

    test('各項目が空・不正な形式なら登録できないこと', function (array $overrides, array $errors) {
        /** @var TestCase $this */
        $this->post(route('register'), validRegistrationData($overrides))
            ->assertInvalid($errors);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    })->with([
        'nameが空' => [['name' => ''], ['name']],
        'nameが50文字を超える' => [['name' => str_repeat('a', 51)], ['name']],
        'emailが空' => [['email' => ''], ['email']],
        'emailにドメインがない' => [['email' => 'email'], ['email']],
        'emailがドットレスドメインである' => [['email' => 'test@test'], ['email']],
        'emailに引用符が入っている' => [['email' => '"test"@example.com'], ['email']],
        'emailにカッコが入っている' => [['email' => '(test)@example.com'], ['email']],
        'emailにIPアドレス(IPV4)が直書きされている' => [['email' => 'test@[192.0.2.1]'], ['email']],
        'emailにIPアドレス(IPV6)が直書きされている' => [['email' => 'test@[IPv6:2001:db8::1]'], ['email']],
        'passwordが空' => [['password' => '', 'password_confirmation' => ''], ['password']],
        'passwordが8文字未満' => [['password' => 'pass', 'password_confirmation' => 'pass'], ['password']],
        'password確認が不一致' => [['password_confirmation' => 'different'], ['password']],
    ]);

    test('1分間に10回を超えて登録を試みることができないこと', function () {
        /** @var TestCase $this */
        foreach (range(1, 10) as $i) {
            $this->post(route('register'), validRegistrationData([
                'email' => "test{$i}@example.com",
            ]));
        }

        $this->post(route('register'), validRegistrationData())
            ->assertStatus(429);
    });
});

describe('認証済みユーザー', function () {
    test('登録画面に入れないこと', function () {
        /** @var TestCase $this */
        $this->actingAs(User::factory()->create())->get(route('register'))->assertRedirect(route('items.index'));
    });
});

describe('DNSチェック', function () {
    test('本番環境では、メールを受け取れないドメインでは登録できないこと', function () {
        /** @var TestCase $this */
        $this->app->detectEnvironment(fn () => 'production');

        // 環境をproductionにすると、テスト中には無効であるCSRFチェックが有効になるため、外している
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $this->from(route('register'))
            ->post(route('register'), validRegistrationData([
                'email' => 'test@example.test',
            ]))->assertRedirect(route('register'))
            ->assertInvalid('email');

        $this->assertDatabaseCount(User::class, 0);
    });

    test('本番環境以外では、メールを受け取れないドメインでも登録手続きを進められ、認証コードが届くこと', function () {
        /** @var TestCase $this */
        $this->from(route('register'))
            ->post(route('register'), validRegistrationData([
                'email' => 'test@example.test',
            ]))->assertRedirect(route('register.verify'));

        Notification::assertSentOnDemand(
            EmailOtpNotification::class,
            function (EmailOtpNotification $notification, array $channels, object $notifiable) {
                return $notifiable->routes['mail'] === 'test@example.test';
            }
        );
    });
});

describe('パスワードのバリデーションの強化', function () {
    beforeEach(function () {
        /** @var TestCase $this */
        $this->app->detectEnvironment(fn () => 'production');

        // 環境をproductionにすると、テスト中には無効であるCSRFチェックが有効になるため、外している
        $this->withoutMiddleware(ValidateCsrfToken::class);
    });

    test('本番環境では、大文字・小文字・記号・数字いずれかが足りない場合バリデーションで弾かれること', function (string $password) {
        /** @var TestCase $this */
        $this->from(route('register'))
            ->post(route('register'), validRegistrationData([
                'email' => 'test@example.test',
                'password' => $password,
                'password_confirmation' => $password,
            ]))->assertRedirect(route('register'))
            ->assertInvalid('password');
    })->with([
        '小文字なし' => ['PASSWORD1@'],
        '大文字なし' => ['password1@'],
        '記号なし' => ['PASSword1'],
        '数字なし' => ['PASSword@'],
    ]);

    test('本番環境では、条件を満たす場合パスワードは通ること', function () {
        /** @var TestCase $this */
        // メールアドレスはDNSチェックで弾かれて登録自体は失敗するが、ここではパスワードのバリデーションだけを確認する
        $this->from(route('register'))
            ->post(route('register'), validRegistrationData([
                'email' => 'test@example.test',
                'password' => 'Tdsfdd@1',
                'password_confirmation' => 'Tdsfdd@1',
            ]))->assertValid('password');
    });

    // ネット環境のない場所では、漏洩の確認がされずバリデーションで弾かれないのでテストが失敗します。
    test('本番環境では、情報漏洩した可能性のあるパスワードではバリデーションで弾かれること', function () {
        /** @var TestCase $this */
        $this->from(route('register'))
            ->post(route('register'), validRegistrationData([
                'email' => 'test@example.test',
                'password' => 'PASSword@1',
                'password_confirmation' => 'PASSword@1',
            ]))->assertRedirect(route('register'))
            ->assertInvalid('password');
    });
});
