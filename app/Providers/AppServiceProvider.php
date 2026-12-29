<?php

namespace App\Providers;

use App\Domain\Budget\Models\Budget;
use App\Domain\Import\Models\ImportBatch;
use App\Domain\Publication\Models\Publication;
use App\Domain\Realization\Models\Realization;
use App\Policies\BudgetPolicy;
use App\Policies\ImportBatchPolicy;
use App\Policies\PublicationPolicy;
use App\Policies\RealizationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Budget::class, BudgetPolicy::class);
        Gate::policy(Realization::class, RealizationPolicy::class);
        Gate::policy(ImportBatch::class, ImportBatchPolicy::class);
        Gate::policy(Publication::class, PublicationPolicy::class);
    }
}
