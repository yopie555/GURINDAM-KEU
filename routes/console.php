<?php

use App\Domain\Analytics\Services\AnalyticsService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('analytics:refresh', function (AnalyticsService $analyticsService) {
    $timestamp = $analyticsService->refreshMaterializedViews();
    $this->info("Materialized views refreshed at {$timestamp}");
})->purpose('Refresh PostgreSQL analytics materialized views and invalidate cache');

Schedule::command('analytics:refresh')->hourly();
