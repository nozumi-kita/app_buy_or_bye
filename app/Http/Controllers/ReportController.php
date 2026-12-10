<?php

namespace App\Http\Controllers;

use App\Support\ItemOwner;
use App\Support\MonthlyReport;
use Carbon\CarbonImmutable;

class ReportController extends Controller
{
    public function index()
    {
        $thisMonth = CarbonImmutable::now(config('app.display_timezone'));
        $report = MonthlyReport::for(ItemOwner::current(), $thisMonth);

        return view('report.index', [
            'titles' => $report->titles(),
            'labels' => $report->labels(),
            'purchaseAvoidedAmounts' => $report->purchaseAvoidedAmounts(),
            'purchasedAmounts' => $report->purchasedAmounts(),
        ]);
    }
}
