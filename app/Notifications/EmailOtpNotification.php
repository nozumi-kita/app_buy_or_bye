<?php

namespace App\Notifications;

use App\Enums\OtpPurpose;
use App\Support\EmailOtp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

class EmailOtpNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        private readonly OtpPurpose $purpose,
        #[SensitiveParameter] public readonly string $code,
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

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $label = $this->purpose->label();

        return (new MailMessage)
            ->subject("{$label}の認証コード")
            ->greeting("{$label}の認証コード")
            ->line("{$label}を完了するには、次の6桁の認証コードを画面に入力してください。")
            ->line("# {$this->code}")
            ->line('有効期限は'.EmailOtp::EXPIRE_MINUTES.'分です。')
            ->line('この認証コードは、他の人には教えないでください。')
            ->line('心当たりがない場合は、このメールを破棄してください。')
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
