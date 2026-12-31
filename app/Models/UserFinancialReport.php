<?php

namespace App\Models;

use App\Enums\ReportPeriodType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserFinancialReport extends Model
{
    protected $fillable = [
        'period_type',
        'period_start',
        'period_end',
        'amount_purchase_avoided',
        'amount_spent',
        'amount_pending',
    ];

    protected function casts(): array
    {
        return [
            'period_type' => ReportPeriodType::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'mail_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function periodLabel(): string
    {
        return match ($this->period_type) {
            ReportPeriodType::Weekly => $this->period_start->format('Y年n月j日').'〜'.$this->period_end->format('Y年n月j日'),
            ReportPeriodType::Monthly => $this->period_start->format('Y年n月')
        };
    }

    public function acquiredMedals(): Collection
    {
        $timezone = config('app.display_timezone');

        $start = CarbonImmutable::parse($this->period_start->toDateString(), $timezone);
        $end = CarbonImmutable::parse($this->period_end->toDateString(), $timezone)->addDay();

        return $this->user->medals()
            ->wherePivot('acquired_at', '>=', $start->utc())
            ->wherePivot('acquired_at', '<', $end->utc())
            ->orderBy('display_order')
            ->get();
    }
}
