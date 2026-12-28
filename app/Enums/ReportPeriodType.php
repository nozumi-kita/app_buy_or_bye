<?php

namespace App\Enums;

enum ReportPeriodType: string
{
    case Weekly = 'weekly';
    case Monthly = 'monthly';

    public function label(): string
    {
        return match ($this) {
            self::Weekly => '週次',
            self::Monthly => '月次',
        };
    }
}
