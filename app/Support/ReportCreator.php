<?php

namespace App\Support;

use App\Enums\ItemStatus;
use App\Models\User;
use App\Models\UserFinancialReport;

class ReportCreator
{
    public static function createFor(User $user, ReportPeriod $period): UserFinancialReport
    {
        $report = $user->financialReports()->firstOrCreate([
            'period_type' => $period->type,
            'period_start' => $period->start,
        ], [
            'period_end' => $period->end->subDay(),
            ...self::amountsFor($user, $period),
        ],
        );

        return $report;
    }

    private static function amountsFor(User $user, ReportPeriod $period): array
    {
        $start = $period->start->utc();
        $end = $period->end->utc();

        $totals = $user->items()
            ->toBase()
            ->selectRaw('COALESCE(SUM(price) FILTER(WHERE status = ? AND status_changed_at >= ? AND status_changed_at < ?), 0) AS purchase_avoided', [ItemStatus::PurchaseAvoided->value, $start, $end])
            ->selectRaw('COALESCE(SUM(price) FILTER(WHERE status = ? AND status_changed_at >= ? AND status_changed_at < ?), 0) AS purchased', [ItemStatus::Purchased->value, $start, $end])
            ->selectRaw('COALESCE(SUM(price) FILTER(WHERE status = ? AND status_changed_at < ?), 0) AS pending', [ItemStatus::Pending->value, $end])
            ->first();

        return [
            'amount_purchase_avoided' => (int) $totals->purchase_avoided,
            'amount_spent' => (int) $totals->purchased,
            'amount_pending' => (int) $totals->pending,
        ];
    }
}
