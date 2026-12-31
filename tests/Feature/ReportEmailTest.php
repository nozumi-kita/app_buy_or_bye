<?php

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Medal;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\FinancialReportNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    $this->user = User::factory()->create();
    Notification::fake();
});

test('週次・月次レポートの通知設定画面が表示されること', function () {
    /** @var TestCase $this */
    $this->actingAs($this->user)
        ->get(route('account.notifications'))
        ->assertOk()
        ->assertViewIs('account.notifications.edit');
});

test('週次・月次レポートの送信のオン・オフの設定が保存されること', function () {
    /** @var TestCase $this */
    $userProfile = $this->user->profile;

    expect($userProfile->weekly_notification_enabled)->toBe(false)
        ->and($userProfile->monthly_notification_enabled)->toBe(false);

    $this->actingAs($this->user)
        ->put(route('account.notifications'), [
            'weekly_notification_enabled' => true,
            'monthly_notification_enabled' => true,
        ])->assertRedirect(route('settings.index'));

    $userProfile->refresh();

    expect($userProfile->weekly_notification_enabled)->toBe(true)
        ->and($userProfile->monthly_notification_enabled)->toBe(true);
});

test('通知を有効にしているユーザーにはメールが届き、オフになっているユーザーには届かないこと', function (string $type) {
    /** @var TestCase $this */
    Profile::factory()
        ->for($this->user)
        ->weeklyNotificationOn()
        ->monthlyNotificationOn()
        ->create();

    $offUser = User::factory()->create();
    Profile::factory()
        ->for($offUser)
        ->create();

    $this->artisan("reports:send {$type}")->assertSuccessful();

    Notification::assertSentTo($this->user, FinancialReportNotification::class);
    Notification::assertNotSentTo($offUser, FinancialReportNotification::class);
})->with([
    '週次レポート' => ['weekly'],
    '月次レポート' => ['monthly'],
]);

test('利用停止中のユーザーには通知メールが届かないこと', function () {
    /** @var TestCase $this */
    $suspendedUser = User::factory()->suspended()->create();

    Profile::factory()
        ->for($suspendedUser)
        ->weeklyNotificationOn()
        ->create();

    $this->artisan('reports:send weekly')->assertSuccessful();

    // 通知はしないが、レポートは作成することを確認
    expect($suspendedUser->financialReports()->count())->toBe(1);

    Notification::assertNotSentTo($suspendedUser, FinancialReportNotification::class);
});

test('週次の通知のみ有効にしている場合、月次の通知メールは届かないこと', function () {
    /** @var TestCase $this */
    Profile::factory()
        ->for($this->user)
        ->weeklyNotificationOn()
        ->create();

    $this->artisan('reports:send monthly')->assertSuccessful();

    Notification::assertNotSentTo($this->user, FinancialReportNotification::class);
});

test('月次の通知のみ有効にしている場合は、週次の通知メールが届かないこと', function () {
    /** @var TestCase $this */
    Profile::factory()
        ->for($this->user)
        ->monthlyNotificationOn()
        ->create();

    $this->artisan('reports:send weekly')->assertSuccessful();

    Notification::assertNotSentTo($this->user, FinancialReportNotification::class);
});

test('一度通知を受けたユーザーは、再度コマンドが実行されても、重複して通知を受けとらないこと', function (string $type) {
    /** @var TestCase $this */
    Profile::factory()
        ->for($this->user)
        ->weeklyNotificationOn()
        ->monthlyNotificationOn()
        ->create();

    foreach (range(1, 2) as $_) {
        $this->artisan("reports:send {$type}")->assertSuccessful();
    }

    Notification::assertSentToTimes($this->user, FinancialReportNotification::class, 1);
})->with([
    '週次レポート' => ['weekly'],
    '月次レポート' => ['monthly'],
]);

describe('見送り金額', function () {
    test('日本時間で、前の週の金額だけが、週次レポートに反映されること', function () {
        /** @var TestCase $this */
        // 対象の週より前
        $this->travelTo(CarbonImmutable::parse('2026-12-20 23:59:59', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 2500,
            'status' => ItemStatus::PurchaseAvoided,
            'status_changed_at' => now(),
        ]);

        // 対象の週
        $this->travelTo(CarbonImmutable::parse('2026-12-27 23:59:59', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 5000,
            'status' => ItemStatus::PurchaseAvoided,
            'status_changed_at' => now(),
        ]);

        // 対象の週の翌週
        $this->travelTo(CarbonImmutable::parse('2026-12-28 00:00:00', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 10000,
            'status' => ItemStatus::PurchaseAvoided,
            'status_changed_at' => now(),
        ]);

        $this->artisan('reports:send weekly');

        $report = $this->user->financialReports()->sole();

        // 対象の週の分だけ反映されていること
        expect($report->amount_purchase_avoided)->toBe(5000);
    });

    test('日本時間で、前月の金額だけが、月次レポートに反映されること', function () {
        /** @var TestCase $this */
        // 対象の月より前
        $this->travelTo(CarbonImmutable::parse('2026-10-31 23:59:59', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 2500,
            'status' => ItemStatus::PurchaseAvoided,
            'status_changed_at' => now(),
        ]);

        // 対象の月
        $this->travelTo(CarbonImmutable::parse('2026-11-30 23:59:59', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 5000,
            'status' => ItemStatus::PurchaseAvoided,
            'status_changed_at' => now(),
        ]);

        // 対象の月の翌月
        $this->travelTo(CarbonImmutable::parse('2026-12-01 00:00:00', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 10000,
            'status' => ItemStatus::PurchaseAvoided,
            'status_changed_at' => now(),
        ]);

        $this->artisan('reports:send monthly');

        $report = $this->user->financialReports()->sole();

        // 対象の月のみ反映されていること
        expect($report->amount_purchase_avoided)->toBe(5000);
    });
});

describe('保留中金額', function () {
    test('日本時間で、保留中の金額が週次レポートに反映されること', function () {
        /** @var TestCase $this */
        // 対象の週より前
        $this->travelTo(CarbonImmutable::parse('2026-12-20 23:59:59', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 2500,
            'status' => ItemStatus::Pending,
            'status_changed_at' => now(),
        ]);

        // 対象の週
        $this->travelTo(CarbonImmutable::parse('2026-12-27 23:59:59', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 5000,
            'status' => ItemStatus::Pending,
            'status_changed_at' => now(),
        ]);

        // 対象の週の翌週
        $this->travelTo(CarbonImmutable::parse('2026-12-28 00:00:00', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 10000,
            'status' => ItemStatus::Pending,
            'status_changed_at' => now(),
        ]);

        $this->artisan('reports:send weekly');

        $report = $this->user->financialReports()->sole();

        // 対象週までの金額が反映されていること
        expect($report->amount_pending)->toBe(7500);
    });

    test('日本時間で、保留中の金額が、月次レポートに反映されること', function () {
        /** @var TestCase $this */
        // 対象の月より前
        $this->travelTo(CarbonImmutable::parse('2026-10-31 23:59:59', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 2500,
            'status' => ItemStatus::Pending,
            'status_changed_at' => now(),
        ]);

        // 対象の月
        $this->travelTo(CarbonImmutable::parse('2026-11-30 23:59:59', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 5000,
            'status' => ItemStatus::Pending,
            'status_changed_at' => now(),
        ]);

        // 対象の月の翌月
        $this->travelTo(CarbonImmutable::parse('2026-12-01 00:00:00', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 10000,
            'status' => ItemStatus::Pending,
            'status_changed_at' => now(),
        ]);

        $this->artisan('reports:send monthly');

        $report = $this->user->financialReports()->sole();

        // 対象の月までの金額が反映されていること
        expect($report->amount_pending)->toBe(7500);
    });
});

describe('購入済金額', function () {
    test('日本時間で、前の週の金額だけが、週次レポートに反映されること', function () {
        /** @var TestCase $this */
        // 対象の週より前
        $this->travelTo(CarbonImmutable::parse('2026-12-20 23:59:59', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 2500,
            'status' => ItemStatus::Purchased,
            'status_changed_at' => now(),
        ]);

        // 対象の週
        $this->travelTo(CarbonImmutable::parse('2026-12-27 23:59:59', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 5000,
            'status' => ItemStatus::Purchased,
            'status_changed_at' => now(),
        ]);

        // 対象の週の翌週
        $this->travelTo(CarbonImmutable::parse('2026-12-28 00:00:00', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 10000,
            'status' => ItemStatus::Purchased,
            'status_changed_at' => now(),
        ]);

        $this->artisan('reports:send weekly');

        $report = $this->user->financialReports()->sole();

        // 対象の週の分だけ反映されていること
        expect($report->amount_spent)->toBe(5000);
    });

    test('日本時間で、前月の金額だけが、月次レポートに反映されること', function () {
        /** @var TestCase $this */
        // 対象の月より前
        $this->travelTo(CarbonImmutable::parse('2026-10-31 23:59:59', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 2500,
            'status' => ItemStatus::Purchased,
            'status_changed_at' => now(),
        ]);

        // 対象の月
        $this->travelTo(CarbonImmutable::parse('2026-11-30 23:59:59', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 5000,
            'status' => ItemStatus::Purchased,
            'status_changed_at' => now(),
        ]);

        // 対象の月の翌月
        $this->travelTo(CarbonImmutable::parse('2026-12-01 00:00:00', 'Asia/Tokyo'));

        Item::factory()->for($this->user)->create([
            'price' => 10000,
            'status' => ItemStatus::Purchased,
            'status_changed_at' => now(),
        ]);

        $this->artisan('reports:send monthly');

        $report = $this->user->financialReports()->sole();

        // 対象の月のみ反映されていること
        expect($report->amount_spent)->toBe(5000);
    });
});

describe('メダル獲得の表示', function () {
    test('期間内に獲得したメダルだけがメールに載ること', function () {
        /** @var TestCase $this */
        $this->travelTo(CarbonImmutable::parse('2026-12-27 23:59:59', 'Asia/Tokyo'));
        $medal = Medal::factory()->create([
            'name' => '獲得メダル',
        ]);
        $this->user->medals()->attach($medal->id, ['acquired_at' => now()]);

        $this->travelTo(CarbonImmutable::parse('2026-12-28 00:00:00', 'Asia/Tokyo'));
        $otherMedal = Medal::factory()->create([
            'name' => '期間外獲得メダル',
        ]);
        $this->user->medals()->attach($otherMedal->id, ['acquired_at' => now()]);

        $this->artisan('reports:send weekly')->assertSuccessful();

        $report = $this->user->financialReports()->sole();

        $mail = new FinancialReportNotification($report)->toMail($this->user);

        expect($mail->introLines)
            ->toContain('・獲得メダル')
            ->not->toContain('・期間外獲得メダル')
            ->not->toContain('この期間に獲得したメダルはありません。');
    });

    test('獲得したメダルがない場合、「獲得したメダルはありません。」と表示されること', function () {
        /** @var TestCase $this */
        $this->travelTo(CarbonImmutable::parse('2026-12-27 23:59:59', 'Asia/Tokyo'));

        $medal = Medal::factory()->create([
            'name' => '未獲得メダル',
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-12-28 00:00:00', 'Asia/Tokyo'));
        $this->artisan('reports:send weekly')->assertSuccessful();

        $report = $this->user->financialReports()->sole();
        $mail = new FinancialReportNotification($report)->toMail($this->user);

        expect($mail->introLines)
            ->toContain('この期間に獲得したメダルはありません。')
            ->not->toContain('・未獲得メダル');
    });
});

test('レポートのメール送信時間は、日本時間8時で予約されること', function () {
    /** @var TestCase $this */
    $this->travelTo(CarbonImmutable::parse('2026-12-28 00:00:00', 'Asia/Tokyo'));

    Profile::factory()
        ->for($this->user)
        ->weeklyNotificationOn()
        ->create();

    $this->artisan('reports:send weekly')->assertSuccessful();

    Notification::assertSentTo($this->user, function (FinancialReportNotification $notification) {
        return $notification->delay->equalTo(CarbonImmutable::parse('2026-12-28 08:00:00', 'Asia/Tokyo'));
    });
});

test('レポートのメール送信後は、user_financial_reportsテーブルの該当するレコードのmail_sent_atカラムに日時が入ること', function () {
    /** @var TestCase $this */
    $this->travelTo(CarbonImmutable::parse('2026-12-28 00:00:00', 'Asia/Tokyo'));

    Profile::factory()
        ->for($this->user)
        ->weeklyNotificationOn()
        ->create();

    $this->artisan('reports:send weekly')->assertSuccessful();

    $report = $this->user->financialReports()->sole();

    // 未送信なのでnull
    expect($report->mail_sent_at)->toBeNull();

    $this->travelTo(CarbonImmutable::parse('2026-12-28 08:00:00', 'Asia/Tokyo'));

    Notification::assertSentTo($this->user, function (FinancialReportNotification $notification) {
        $notification->afterSending($this->user, 'mail', null);

        return true;
    });
    $report->refresh();

    expect($report->mail_sent_at->equalTo(CarbonImmutable::parse('2026-12-28 08:00:00', 'Asia/Tokyo')))->toBeTrue();
});
