<?php

namespace App\Console\Commands;

use App\Enums\ReportPeriodType;
use App\Models\User;
use App\Notifications\FinancialReportNotification;
use App\Support\ReportCreator;
use App\Support\ReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendReports extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reports:send {type}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'ユーザーへの、週次・月次のメール通知を行う';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type = ReportPeriodType::tryFrom($this->argument('type'));
        $period = ReportPeriod::previous($type);
        $users = User::query()->with('profile')->lazyById();
        $sendAt = CarbonImmutable::today(config('app.display_timezone'))->setTime(8, 0);

        foreach ($users as $user) {
            DB::transaction(function () use ($type, $user, $sendAt, $period) {
                $report = ReportCreator::createFor($user, $period);

                if ($report->wasRecentlyCreated && $user->canReceiveReportMail($type)) {
                    $user->notify(new FinancialReportNotification($report)->delay($sendAt));
                }
            });
        }
    }
}
