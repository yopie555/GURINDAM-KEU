<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('source_id')->constrained('data_sources')->restrictOnDelete();
            $table->foreignUuid('fiscal_year_id')->constrained('fiscal_years')->restrictOnDelete();
            $table->foreignUuid('opd_id')->nullable()->constrained('opd')->nullOnDelete();
            $table->foreignUuid('budget_version_id')->nullable()->constrained('budget_versions')->nullOnDelete();
            $table->string('data_type', 40)->index(); // BUDGET, REALIZATION, REVENUE, FINANCING
            $table->string('original_filename', 255);
            $table->string('file_path', 500);
            $table->string('file_hash', 64);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->jsonb('column_mapping')->nullable();
            $table->string('status', 32)->default('UPLOADED')->index();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('valid_rows')->default(0);
            $table->unsignedInteger('warning_rows')->default(0);
            $table->unsignedInteger('error_rows')->default(0);
            $table->foreignUuid('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('validated_at')->nullable();
            $table->timestampTz('posted_at')->nullable();
            $table->text('error_summary')->nullable();
            $table->timestampsTz();

            $table->index(['file_hash', 'fiscal_year_id', 'data_type', 'source_id'], 'idx_import_file_dedup');
        });

        DB::statement('CREATE SCHEMA IF NOT EXISTS staging');

        Schema::create('staging.import_rows', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('import_batch_id')->index();
            $table->unsignedInteger('row_number');
            $table->string('row_hash', 64)->nullable()->index();
            $table->jsonb('raw_data');
            $table->jsonb('normalized_data')->nullable();
            $table->string('validation_status', 24)->default('PENDING')->index(); // PENDING, VALID, WARNING, ERROR
            $table->jsonb('errors')->nullable();
            $table->jsonb('warnings')->nullable();
            $table->boolean('is_duplicate')->default(false);
            $table->timestampTz('created_at')->useCurrent();

            $table->foreign('import_batch_id')
                ->references('id')
                ->on('public.import_batches')
                ->cascadeOnDelete();
        });

        Schema::create('import_approvals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('import_batch_id')->constrained('import_batches')->cascadeOnDelete();
            $table->foreignUuid('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 24); // APPROVED, REJECTED
            $table->text('notes')->nullable();
            $table->timestampTz('decided_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_approvals');
        Schema::dropIfExists('staging.import_rows');
        Schema::dropIfExists('import_batches');
    }
};
