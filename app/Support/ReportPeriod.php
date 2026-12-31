<?php

namespace App\Support;

use App\Enums\ReportPeriodType;
use Carbon\CarbonImmutable;

class ReportPeriod
{
    /**
     * Create a new class instance.
     */
    private function __construct(
        public readonly ReportPeriodType $type,
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
    ) {}

    public static function previous(ReportPeriodType $type): self
    {
        $now = CarbonImmutable::now(config('app.display_timezone'));

        $end = match ($type) {
            ReportPeriodType::Weekly => $now->startOfWeek(CarbonImmutable::MONDAY),
            ReportPeriodType::Monthly => $now->startOfMonth(),
        };

        $start = match ($type) {
            ReportPeriodType::Weekly => $end->subWeek(),
            ReportPeriodType::Monthly => $end->subMonth(),
        };

        return new self($type, $start, $end);
    }
}
