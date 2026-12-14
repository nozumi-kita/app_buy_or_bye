<?php

use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    $this->user = User::factory()->admin()->create([
        'name' => '管理ユーザー',
        'email' => 'admin@example.com',
    ]);
});

describe('管理画面へのアクセス権限', function () {
    test('管理者は管理画面を表示でき、/adminからは一覧へ転送されること', function () {
        /** @var TestCase $this */
        $this->actingAs($this->user)
            ->get(route('admin.users.index'))
            ->assertOk();

        $this->get('/admin')
            ->assertRedirect(route('admin.users.index'));
    });

    test('一般ユーザーは管理画面にアクセスできず、404エラーとなること', function () {
        /** @var TestCase $this */
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.users.index'))
            ->assertNotFound();

        $this->get('/admin')
            ->assertNotFound();
    });

    test('未認証ユーザーは管理画面にアクセスできず、ログイン画面にリダイレクトされること', function () {
        /** @var TestCase $this */
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));

        $this->get('/admin')->assertRedirect(route('login'));
    });

    test('ゲストは管理画面にアクセスできず、ログイン画面にリダイレクトされること', function () {
        /** @var TestCase $this */
        startGuestSession();

        $this->get(route('admin.users.index'))->assertRedirect(route('login'));

        $this->get('/admin')->assertRedirect(route('login'));
    });

    test('管理者の設定画面には、管理者画面へのリンクが表示されること', function () {
        /** @var TestCase $this */
        $this->actingAs($this->user)
            ->get(route('settings.index'))
            ->assertSee(route('admin.users.index'));
    });

    test('一般ユーザーの設定画面には、管理者画面へのリンクが表示されていないこと', function () {
        /** @var TestCase $this */
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertDontSee(route('admin.users.index'));
    });
});

describe('ユーザー一覧', function () {
    test('各ユーザーの情報が、登録の新しい順に表示されること', function () {
        /** @var TestCase $this */
        $this->travelTo(Carbon::parse('2026-12-12 06:00:00', 'UTC'));
        User::factory()->create([
            'name' => '最初のユーザー',
            'email' => 'first_user@example.com',
        ]);

        $this->travelTo(Carbon::parse('2026-12-12 06:05:00', 'UTC'));
        User::factory()->suspended()->create([
            'name' => '2番目のユーザー',
            'email' => 'second_user@example.com',
        ]);

        $this->travelTo(Carbon::parse('2026-12-12 06:10:00', 'UTC'));
        User::factory()->create([
            'name' => '最後のユーザー',
            'email' => 'last_user@example.com',
        ]);

        $this->actingAs($this->user)
            ->get(route('admin.users.index'))
            ->assertSeeInOrder([
                // 登録日時は、日本時間で確認
                '最後のユーザー', 'last_user@example.com', '2026/12/12 15:10', '利用中', '一般',
                '2番目のユーザー', 'second_user@example.com', '2026/12/12 15:05', '利用停止中', '一般',
                '最初のユーザー', 'first_user@example.com', '2026/12/12 15:00', '利用中', '一般',
            ]);
    });

    test('1ページに20人まで表示されて、21人目は2ページ目に表示されること', function () {
        /** @var TestCase $this */
        User::factory()->count(20)->create();

        $this->actingAs($this->user)
            ->get(route('admin.users.index'))
            ->assertDontSee('admin@example.com');

        $this->get(route('admin.users.index', ['page' => 2]))
            ->assertSee('admin@example.com');
    });
});

describe('ユーザー詳細', function () {
    test('管理者は、一覧のリンクから開くことが可能であり、詳細画面を表示できること', function () {
        /** @var TestCase $this */
        $this->travelTo(Carbon::parse('2026-12-14 06:00:00', 'UTC'));

        $user = User::factory()->suspended()->create([
            'name' => 'テスト太郎',
            'email' => 'suspended_user@example.com',
        ]);

        $this->actingAs($this->user)
            ->get(route('admin.users.index'))
            ->assertSee(route('admin.users.show', $user));

        $this->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertSee([
                'テスト太郎',
                'suspended_user@example.com',
                '2026/12/14 15:00',
                '利用停止中',
            ]);
    });

    test('存在しないユーザーの情報の閲覧を試みた場合、404となること', function () {
        /** @var TestCase $this */
        $this->actingAs($this->user)
            ->get(route('admin.users.show', 99999))
            ->assertNotFound();
    });

    test('ユーザー一覧の2ページ目から詳細画面を開いた場合、戻るボタンのリンク先は2ページ目になっていること', function () {
        /** @var TestCase $this */
        $user = User::factory()->create();
        $from = route('admin.users.index', ['page' => 2]);

        $this->actingAs($this->user)
            ->from($from)
            ->get(route('admin.users.show', $user))
            ->assertSee($from);
    });

    test('一般のユーザーは詳細画面にアクセスできないこと', function () {
        /** @var TestCase $this */
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.users.show', $user))
            ->assertNotFound();
    });

    test('未認証ユーザーは詳細画面にアクセスできず、ログイン画面にリダイレクトされること', function () {
        /** @var TestCase $this */
        $user = User::factory()->create();

        $this->get(route('admin.users.show', $user))->assertRedirect(route('login'));
    });

    test('ゲストは詳細画面にアクセスできず、ログイン画面にリダイレクトされること', function () {
        /** @var TestCase $this */
        $user = User::factory()->create();
        startGuestSession();

        $this->get(route('admin.users.show', $user))->assertRedirect(route('login'));
    });

});

describe('ユーザー検索', function () {
    beforeEach(function () {
        /** @var TestCase $this */
        User::factory()->create(['name' => 'テスト太郎', 'email' => 'taro@example.com']);
        User::factory()->suspended()->create(['name' => 'テスト花子', 'email' => 'hanako@example.com']);
    });

    test('ユーザー名の一部で検索できること', function () {
        /** @var TestCase $this */
        $this->actingAs($this->user)
            ->get(route('admin.users.index', ['keyword' => '太郎']))
            ->assertSee(['テスト太郎', 'taro@example.com'])
            ->assertDontSee(['テスト花子', 'hanako@example.com']);
    });

    test('メールアドレスの一部で検索できること', function () {
        /** @var TestCase $this */
        $this->actingAs($this->user)
            ->get(route('admin.users.index', ['keyword' => 'taro@example']))
            ->assertSee(['テスト太郎', 'taro@example.com'])
            ->assertDontSee(['テスト花子', 'hanako@example.com']);
    });

    test('検索時、大文字・小文字で区別しないこと', function () {
        /** @var TestCase $this */
        $this->actingAs($this->user)
            ->get(route('admin.users.index', ['keyword' => 'TaRo']))
            ->assertSee(['テスト太郎', 'taro@example.com']);
    });

    test('状態(利用停止中かどうか)で絞り込めること', function () {
        /** @var TestCase $this */
        $this->actingAs($this->user)
            ->get(route('admin.users.index', ['status' => 'suspended']))
            ->assertSee(['テスト花子', 'hanako@example.com'])
            ->assertDontSee(['テスト太郎', 'taro@example.com']);
    });

    test('権限(一般ユーザーか管理者か)で絞り込めること', function () {
        /** @var TestCase $this */
        $this->actingAs($this->user)
            ->get(route('admin.users.index', ['role' => 'admin']))
            ->assertSee(['管理ユーザー', 'admin@example.com', '管理者'])
            ->assertDontSee(['テスト太郎', 'テスト花子', 'taro@example.com']);
    });

    test('不正な値で検索を試みるとエラーとなること', function () {
        /** @var TestCase $this */
        $this->actingAs($this->user)
            ->get(route('admin.users.index', ['status' => 'delete', 'role' => 'master']))
            ->assertInvalid(['status', 'role']);
    });

    test('ページ送りのリンクに、検索条件が引き継がれること', function () {
        /** @var TestCase $this */
        User::factory()->count(21)->create(['name' => 'taro']);

        $this->actingAs($this->user)
            ->get(route('admin.users.index', ['keyword' => 'taro']))
            ->assertSee('keyword=taro');
    });
});
