<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

beforeEach(function () {
    $this->user = User::factory()->create([
        'name' => 'Test太郎',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);
});

test('パスワード変更画面が表示されること', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user)
        ->get(route('account.password'))
        ->assertOk()
        ->assertViewIs('account.password.edit');
});

test('正しいパスワードと有効なパスワードを入力することで更新でき、新しいパスワードでログインできること', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user)
        ->put(route('account.password'),
            [
                'current_password' => 'password',
                'password' => 'newpassword',
                'password_confirmation' => 'newpassword',
            ])
        ->assertRedirect(route('settings.index'));

    Auth::logout();

    $this->post(route('login'), [
        'email' => $this->user->email,
        'password' => 'newpassword',
    ])->assertRedirect(route('items.index'));

    $this->assertAuthenticatedAs($this->user);
});

test('「現在のパスワード」の入力に問題がある場合、変更されないこと', function (string $currentPassword, string $error) {
    /** @var TestCase $this */
    $this->actingAs($this->user)
        ->from(route('account.password'))
        ->put(route('account.password'),
            [
                'current_password' => $currentPassword,
                'password' => 'newpassword',
                'password_confirmation' => 'newpassword',
            ])->assertInvalid($error)
        ->assertRedirect(route('account.password'));

    $this->assertCredentials([
        'email' => 'test@example.com',
        'password' => 'password',
    ]);
})->with([
    '現在のパスワードが間違っている' => ['wrongpassword', 'current_password'],
    '現在のパスワードが空である' => ['', 'current_password'],
]);

test('新しいパスワードに問題がある場合、変更されないこと', function (array $passwords, string $error) {
    /** @var TestCase $this */
    $this->actingAs($this->user)
        ->from(route('account.password'))
        ->put(route('account.password'), [
            'current_password' => 'password',
            'password' => $passwords['password'],
            'password_confirmation' => $passwords['password_confirmation'],
        ])->assertInvalid($error)
        ->assertRedirect(route('account.password'));

    $this->assertCredentials([
        'email' => $this->user->email,
        'password' => 'password',
    ]);
})->with([
    '新しいパスワードと、パスワード確認が一致しない場合' => [['password' => 'newpassword', 'password_confirmation' => 'testtest'], 'password'],
    '新しいパスワードが、現在のパスワードと同じ場合' => [['password' => 'password', 'password_confirmation' => 'password'], 'password'],
    '新しいパスワードが、8文字未満' => [['password' => '1234567', 'password_confirmation' => '1234567'], 'password'],
]);

describe('未認証(ログインユーザーでも、ゲストでもない)', function () {
    test('パスワード変更画面にアクセスできないこと', function () {
        /** @var TestCase $this */
        $this->get(route('account.password'))
            ->assertRedirect(route('login'));
    });
});

describe('ゲストユーザー', function () {
    test('パスワード変更画面にアクセスできないこと', function () {
        /** @var TestCase $this */
        startGuestSession();

        $this->get(route('account.password'))
            ->assertRedirect(route('login'));
    });
});

describe('パスワード変更後のセッション', function () {
    test('現在の端末はログインしたままであること', function () {
        /** @var TestCase $this */
        $this->post(route('login'), [
            'email' => 'test@example.com',
            'password' => 'password',
        ])->assertRedirect(route('items.index'));

        $this->put(route('account.password'), [
            'current_password' => 'password',
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
        ])->assertRedirect(route('settings.index'));

        Auth::forgetUser();

        $this->get(route('settings.index'))->assertOk();

        $this->assertAuthenticatedAs($this->user);
    });

    test('別の端末でパスワード変更をすると、現在の端末ではログアウトさせられること', function () {
        /** @var TestCase $this */
        $this->post(route('login'), [
            'email' => $this->user->email,
            'password' => 'password',
        ])->assertRedirect(route('items.index'));

        $this->get(route('settings.index'))->assertOk();

        // 別の端末でパスワード変更された状態を再現
        $this->user->update(['password' => 'newpassword']);

        Auth::forgetUser();

        $this->get(route('settings.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    });
});

test('1分間に5回を超えて変更を試行できないこと', function () {
    /** @var TestCase $this */
    $this->freezeTime();

    $this->actingAs($this->user);

    foreach (range(1, 5) as $_) {
        $this->from(route('account.password'))
            ->put(route('account.password'), [
                'current_password' => 'wrongpassword',
                'password' => 'testtest',
                'password_confirmation' => 'testtest',
            ]);
    }

    $this->from(route('account.password'))
        ->put(route('account.password'), [
            'current_password' => 'password',
            'password' => 'testtest',
            'password_confirmation' => 'testtest',
        ])
        ->assertStatus(429);

    $this->assertCredentials([
        'email' => $this->user->email,
        'password' => 'password',
    ]);
});

test('パスワード変更の制限後、1分経過すると再度更新が行えること', function () {
    /** @var TestCase $this */
    $this->freezeTime();

    $this->actingAs($this->user);

    foreach (range(1, 5) as $_) {
        $this->from(route('account.password'))
            ->put(route('account.password'), [
                'current_password' => 'wrongpassword',
                'password' => 'testtest',
                'password_confirmation' => 'testtest',
            ]);
    }

    $this->from(route('account.password'))
        ->put(route('account.password'), [
            'current_password' => 'password',
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
        ])
        ->assertStatus(429);

    $this->travel(60)->seconds();

    $this->from(route('account.password'))
        ->put(route('account.password'), [
            'current_password' => 'password',
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
        ])->assertRedirect(route('settings.index'));

    $this->assertCredentials([
        'email' => $this->user->email,
        'password' => 'newpassword',
    ]);
});

test('パスワード変更の制限後、59秒経過時点ではまだ更新が行えないこと', function () {
    /** @var TestCase $this */
    $this->freezeTime();

    $this->actingAs($this->user);

    foreach (range(1, 5) as $_) {
        $this->from(route('account.password'))
            ->put(route('account.password'), [
                'current_password' => 'wrongpassword',
                'password' => 'testtest',
                'password_confirmation' => 'testtest',
            ]);
    }

    $this->from(route('account.password'))
        ->put(route('account.password'), [
            'current_password' => 'password',
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
        ])
        ->assertStatus(429);

    $this->travel(59)->seconds();

    $this->from(route('account.password'))
        ->put(route('account.password'), [
            'current_password' => 'password',
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
        ])
        ->assertStatus(429);

    // パスワードが変更されてないこと
    $this->assertCredentials([
        'email' => $this->user->email,
        'password' => 'password',
    ]);
});
