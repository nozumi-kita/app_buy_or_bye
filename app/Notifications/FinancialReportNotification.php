<?php

namespace App\Notifications;

use App\Models\UserFinancialReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FinancialReportNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    // 失敗しても、最初の送信も含めて3回まで試行する
    public $tries = 3;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public readonly UserFinancialReport $report
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    // 失敗した場合、24時間空けてから再試行する
    public function backoff(): int
    {
        return 86400;
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $this->report->mail_sent_at === null && $notifiable->canReceiveReportMail($this->report->period_type);
    }

    public function afterSending(object $notifiable, string $channel, mixed $response): void
    {
        $this->report->mail_sent_at = now();
        $this->report->save();
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $period = $this->report->periodLabel();
        $type = $this->report->period_type->label();
        $medals = $this->report->acquiredMedals();

        return (new MailMessage)
            ->subject("{$type}レポート({$period})")
            ->greeting("{$type}レポート")
            ->line("{$period}の結果をお知らせします。")
            ->line('## 金額')
            ->line('購入を見送った金額'.': '.format_jpy($this->report->amount_purchase_avoided))
            ->line('購入した金額'.': '.format_jpy($this->report->amount_spent))
            ->line('期間終了時点の保留中金額'.': '.format_jpy($this->report->amount_pending))
            ->line('## 獲得したメダル')
            ->lineIf($medals->isEmpty(), 'この期間に獲得したメダルはありません。')
            ->lines($medals->map(fn ($medal) => "・{$medal->name}"))
            ->salutation(config('app.name'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
