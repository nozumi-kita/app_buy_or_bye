<?php

namespace App\Enums;

enum OtpPurpose: string
{
    case Registration = 'registration';
    case EmailChange = 'email_change';

    public function label(): string
    {
        return match ($this) {
            self::Registration => '新規登録',
            self::EmailChange => 'メールアドレス変更',
        };
    }
}
