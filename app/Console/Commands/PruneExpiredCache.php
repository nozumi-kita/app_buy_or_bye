<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneExpiredCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cache:prune-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '期限切れのキャッシュを、cacheテーブルから削除する';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = DB::table('cache')
            ->where('expiration', '<=', now()->timestamp)
            ->delete();

        $this->info("期限切れのキャッシュを{$count}件削除しました。");
    }
}
