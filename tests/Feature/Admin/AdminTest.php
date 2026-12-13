<?php

use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    $this->user = User::factory()->admin()->create([
        'name' => '管理者',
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
