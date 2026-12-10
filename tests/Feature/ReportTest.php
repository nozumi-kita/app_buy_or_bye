<?php

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;
use Carbon\CarbonImmutable;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    $this->user = User::factory()->create();
    $this->travelTo(CarbonImmutable::parse('2026-12-05 10:00', 'Asia/Tokyo'));
});

test('レポート画面が表示されること', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user)
        ->get(route('report.index'))
        ->assertOk()
        ->assertViewIs('report.index');
});

test('「気になるもの」を登録していない場合、直近の6ヶ月分すべてが0円になること', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user)
        ->get(route('report.index'))
        ->assertViewHas('titles', ['2026年7月', '2026年8月', '2026年9月', '2026年10月', '2026年11月', '2026年12月'])
        ->assertViewHas('labels', ['7月', '8月', '9月', '10月', '11月', '12月'])
        ->assertViewHas('purchaseAvoidedAmounts', [0, 0, 0, 0, 0, 0])
        ->assertViewHas('purchasedAmounts', [0, 0, 0, 0, 0, 0]);
});

test('表示期間が年をまたぐ場合、12月の次に翌年の1月が並ぶこと', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user);

    $this->travelTo(CarbonImmutable::parse('2027-02-05 10:00', 'Asia/Tokyo'));
    Item::factory()->for($this->user)->create([
        'name' => '自分のパソコン',
        'price' => 5000,
        'status' => ItemStatus::PurchaseAvoided,
    ]);

    Item::factory()->for($this->user)->create([
        'name' => '自分のパソコン',
        'price' => 1000,
        'status' => ItemStatus::Purchased,
    ]);

    $this->get(route('report.index'))
        ->assertViewHas('titles', ['2026年9月', '2026年10月', '2026年11月', '2026年12月', '2027年1月', '2027年2月'])
        ->assertViewHas('labels', ['9月', '10月', '11月', '12月', '1月', '2月'])
        ->assertViewHas('purchaseAvoidedAmounts', [0, 0, 0, 0, 0, 5000])
        ->assertViewHas('purchasedAmounts', [0, 0, 0, 0, 0, 1000]);
});

test('「気になるもの」を最初に登録した月から、今月までの月が並ぶこと', function () {
    /** @var TestCase $this */
    // 1月〜12月までの12ヶ月分のデータが含まれていることを確認する
    $createDay = CarbonImmutable::parse('2026-01-05 10:00', 'Asia/Tokyo')->utc();
    $this->actingAs($this->user);

    Item::factory()->for($this->user)->create([
        'name' => '自分のパソコン',
        'price' => 1000,
        'created_at' => $createDay,
        'updated_at' => $createDay,
        'status_changed_at' => $createDay,
        'status' => ItemStatus::PurchaseAvoided,
    ]);

    $this->get(route('report.index'))
        ->assertViewHas('labels', fn ($labels) => count($labels) === 12)
        ->assertViewHas('purchaseAvoidedAmounts', fn ($amounts) => count($amounts) === 12)
        ->assertViewHas('purchaseAvoidedAmounts', fn ($amounts) => $amounts[0] === 1000)
        ->assertViewHas('purchasedAmounts', fn ($amounts) => count($amounts) === 12);
});

test('他のユーザーの金額は、合計に含まれないこと', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user);

    Item::factory()->create([
        'name' => '他者のパソコン',
        'price' => 100000,
        'status' => ItemStatus::PurchaseAvoided,
    ]);

    Item::factory()->for($this->user)->create([
        'name' => '自分のパソコン',
        'price' => 50000,
        'status' => ItemStatus::PurchaseAvoided,
    ]);

    // 12月の合計金額を確認
    $this->get(route('report.index'))
        ->assertViewHas('purchaseAvoidedAmounts', fn ($amounts) => $amounts[5] === 50000);
});

test('保留中の金額はどこにも含まれないこと', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user);

    Item::factory()->for($this->user)->create([
        'name' => '自分のパソコン',
        'price' => 50000,
        'status' => ItemStatus::Pending,
    ]);

    $this->get(route('report.index'))
        ->assertViewHas('purchaseAvoidedAmounts', [0, 0, 0, 0, 0, 0])
        ->assertViewHas('purchasedAmounts', [0, 0, 0, 0, 0, 0]);
});

test('日本時間で月初0時以降に、見送り・購入済にした金額は、その月の合計に含まれること', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user);

    $this->travelTo(CarbonImmutable::parse('2026-12-01 00:00', 'Asia/Tokyo'));
    Item::factory()->for($this->user)->create([
        'name' => '自分のパソコン',
        'price' => 50000,
        'status' => ItemStatus::PurchaseAvoided,
    ]);
    Item::factory()->for($this->user)->create([
        'name' => '自分のパソコン',
        'price' => 100000,
        'status' => ItemStatus::Purchased,
    ]);

    $this->get(route('report.index'))
        // 11月の合計金額の確認
        ->assertViewHas('labels', fn ($labels) => $labels[4] === '11月')
        ->assertViewHas('purchaseAvoidedAmounts', fn ($amounts) => $amounts[4] === 0)
        ->assertViewHas('purchasedAmounts', fn ($amounts) => $amounts[4] === 0)
        // 12月の合計金額の確認
        ->assertViewHas('labels', fn ($labels) => $labels[5] === '12月')
        ->assertViewHas('purchaseAvoidedAmounts', fn ($amounts) => $amounts[5] === 50000)
        ->assertViewHas('purchasedAmounts', fn ($amounts) => $amounts[5] === 100000);
});

test('日本時間で月末の24時前に、見送り・購入済にした金額は、その月の合計に含まれること', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user);

    // 11月末24時前に追加
    $this->travelTo(CarbonImmutable::parse('2026-11-30 23:59:59', 'Asia/Tokyo'));
    Item::factory()->for($this->user)->create([
        'name' => '自分のパソコン',
        'price' => 50000,
        'status' => ItemStatus::PurchaseAvoided,
    ]);
    Item::factory()->for($this->user)->create([
        'name' => '自分のパソコン',
        'price' => 100000,
        'status' => ItemStatus::Purchased,
    ]);

    // 12月に入ってから結果を確認
    $this->travelTo(CarbonImmutable::parse('2026-12-01 00:00', 'Asia/Tokyo'));

    $this->get(route('report.index'))
        // 11月の合計金額の確認
        ->assertViewHas('labels', fn ($labels) => $labels[4] === '11月')
        ->assertViewHas('purchaseAvoidedAmounts', fn ($amounts) => $amounts[4] === 50000)
        ->assertViewHas('purchasedAmounts', fn ($amounts) => $amounts[4] === 100000)
        // 12月の合計金額の確認
        ->assertViewHas('labels', fn ($labels) => $labels[5] === '12月')
        ->assertViewHas('purchaseAvoidedAmounts', fn ($amounts) => $amounts[5] === 0)
        ->assertViewHas('purchasedAmounts', fn ($amounts) => $amounts[5] === 0);
});

test('同じ月の金額は合計されること', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user);

    Item::factory()->for($this->user)->create([
        'name' => '自分のパソコン',
        'price' => 100000,
        'status' => ItemStatus::PurchaseAvoided,
    ]);

    Item::factory()->for($this->user)->create([
        'name' => '自分のパソコン',
        'price' => 100000,
        'status' => ItemStatus::PurchaseAvoided,
    ]);

    Item::factory()->for($this->user)->create([
        'name' => '自分のパソコン',
        'price' => 50000,
        'status' => ItemStatus::Purchased,
    ]);

    Item::factory()->for($this->user)->create([
        'name' => '自分のパソコン',
        'price' => 30000,
        'status' => ItemStatus::Purchased,
    ]);

    // 12月の合計金額の確認
    $this->get(route('report.index'))
        ->assertViewHas('labels', fn ($labels) => $labels[5] === '12月')
        ->assertViewHas('purchaseAvoidedAmounts', fn ($amounts) => $amounts[5] === 200000)
        ->assertViewHas('purchasedAmounts', fn ($amounts) => $amounts[5] === 80000);
});

test('未認証・ゲストユーザーはログイン画面にリダイレクトされること', function () {
    /** @var TestCase $this */
    $this->get(route('report.index'))
        ->assertRedirect(route('login'));

    startGuestSession();

    $this->get(route('report.index'))
        ->assertRedirect(route('login'));
});
