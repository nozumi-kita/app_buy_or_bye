<?php

namespace App\Support;

use App\Enums\ItemStatus;
use Carbon\CarbonImmutable;

final class MonthlyReport
{
    private function __construct(
        private readonly array $rows,
    ) {}

    public static function for(ItemOwner $itemOwner, CarbonImmutable $endMonth): self
    {
        $defaultFrom = $endMonth->startOfMonth()->subMonths(5);
        $firstCreatedAt = $itemOwner->items()->min('created_at');
        $from = $firstCreatedAt === null
            ? $defaultFrom
            : CarbonImmutable::parse($firstCreatedAt)->setTimezone(config('app.display_timezone'))->startOfMonth()->min($defaultFrom);

        $end = $endMonth->startOfMonth()->addMonth();

        $totals = $itemOwner->items()
            ->toBase()
            ->selectRaw("to_char(status_changed_at AT TIME ZONE ?, 'YYYY-MM') AS month", [config('app.display_timezone')])
            ->selectRaw('COALESCE(SUM(price) FILTER(WHERE status = ?), 0) AS purchase_avoided', [ItemStatus::PurchaseAvoided->value])
            ->selectRaw('COALESCE(SUM(price) FILTER(WHERE status = ?), 0) AS purchased', [ItemStatus::Purchased->value])
            ->where('status_changed_at', '>=', $from->utc())
            ->where('status_changed_at', '<', $end->utc())
            ->groupBy('month')
            ->get()
            ->keyBy('month');

        $rows = [];
        for ($month = $from; $month->lt($end); $month = $month->addMonth()) {
            $total = $totals->get($month->format('Y-m'));

            $rows[] = [
                'title' => $month->format('Y年n月'),
                'label' => $month->format('n月'),
                'purchase_avoided' => (int) ($total?->purchase_avoided ?? 0),
                'purchased' => (int) ($total?->purchased ?? 0),
            ];
        }

        return new self($rows);
    }

    public function titles(): array
    {
        return array_column($this->rows, 'title');
    }

    public function labels(): array
    {
        return array_column($this->rows, 'label');
    }

    public function purchaseAvoidedAmounts(): array
    {
        return array_column($this->rows, 'purchase_avoided');
    }

    public function purchasedAmounts(): array
    {
        return array_column($this->rows, 'purchased');
    }
}
