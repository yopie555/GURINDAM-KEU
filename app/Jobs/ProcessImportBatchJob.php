<?php

namespace App\Jobs;

use App\Domain\Import\Models\ImportBatch;
use App\Domain\Import\Services\ImportService;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessImportBatchJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $batchId,
        public readonly string $userId,
    ) {}

    public function handle(ImportService $importService): void
    {
        $batch = ImportBatch::find($this->batchId);
        $user = User::find($this->userId);

        if (! $batch || ! $user) {
            return;
        }

        $importService->parseToStaging($batch);
        $importService->validateBatch($batch->fresh(), $user);
    }
}
