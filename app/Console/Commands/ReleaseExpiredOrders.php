<?php

namespace App\Console\Commands;

use App\Services\ExpiredOrderReleaser;
use Illuminate\Console\Command;

class ReleaseExpiredOrders extends Command
{
    protected $signature = 'orders:release-expired';

    protected $description = 'Expire unpaid orders past their 30-minute reservation window and release held stock.';

    public function handle(ExpiredOrderReleaser $releaser): int
    {
        $releasedCount = $releaser->release(force: true);

        $this->info("Released {$releasedCount} expired order(s).");

        return self::SUCCESS;
    }
}
