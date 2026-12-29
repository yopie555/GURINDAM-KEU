<?php

namespace App\Jobs;

use App\Domain\Analytics\Services\AnalyticsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RefreshAnalyticsViewsJob implements ShouldQueue
{
    use Queueable;

    public function handle(AnalyticsService $analyticsService): void
    {
        $analyticsService->refreshMaterializedViews();
    }
}
