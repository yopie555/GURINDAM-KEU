<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_sources', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 120)->unique();
            $table->string('source_type', 32); // EXCEL, CSV, MANUAL, SIMULATION
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        Schema::create('budget_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('fiscal_year_id')->constrained('fiscal_years')->restrictOnDelete();
            $table->string('version_code', 40);
            $table->string('name', 150);
            $table->string('status', 32)->default('ACTIVE')->index(); // DRAFT, ACTIVE, ARCHIVED
            $table->date('effective_date');
            $table->boolean('is_current')->default(false)->index();
            $table->timestampsTz();

            $table->unique(['fiscal_year_id', 'version_code']);
        });

        Schema::create('budgets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('budget_version_id')->constrained('budget_versions')->restrictOnDelete();
            $table->foreignUuid('opd_id')->constrained('opd')->restrictOnDelete();
            $table->string('status', 32)->default('DRAFT')->index(); // DRAFT, SUBMITTED, APPROVED, REJECTED
            $table->decimal('total_amount', 20, 2)->default('0.00');
            $table->foreignUuid('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('submitted_at')->nullable();
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->text('rejection_notes')->nullable();
            $table->timestampsTz();

            $table->unique(['budget_version_id', 'opd_id']);
        });

        Schema::create('budget_details', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('budget_id')->constrained('budgets')->cascadeOnDelete();
            $table->foreignUuid('account_code_id')->constrained('account_codes')->restrictOnDelete();
            $table->foreignUuid('program_id')->nullable()->constrained('programs')->restrictOnDelete();
            $table->foreignUuid('activity_id')->nullable()->constrained('activities')->restrictOnDelete();
            $table->foreignUuid('sub_activity_id')->nullable()->constrained('sub_activities')->restrictOnDelete();
            $table->string('description', 255)->nullable();
            $table->decimal('amount', 20, 2);
            $table->uuid('source_batch_id')->nullable()->index();
            $table->timestampsTz();

            $table->index(['budget_id', 'account_code_id']);
            $table->index(['program_id', 'activity_id', 'sub_activity_id']);
        });

        Schema::create('budget_revisions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('budget_detail_id')->constrained('budget_details')->cascadeOnDelete();
            $table->decimal('old_amount', 20, 2);
            $table->decimal('new_amount', 20, 2);
            $table->text('reason');
            $table->date('revision_date');
            $table->foreignUuid('revised_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create('realizations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('fiscal_year_id')->constrained('fiscal_years')->restrictOnDelete();
            $table->foreignUuid('opd_id')->constrained('opd')->restrictOnDelete();
            $table->smallInteger('period_year');
            $table->smallInteger('period_month');
            $table->foreignUuid('source_id')->nullable()->constrained('data_sources')->nullOnDelete();
            $table->uuid('source_batch_id')->nullable()->index();
            $table->string('status', 32)->default('VERIFIED')->index(); // DRAFT, VERIFIED, CORRECTED
            $table->decimal('total_amount', 20, 2)->default('0.00');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['fiscal_year_id', 'opd_id', 'period_year', 'period_month'], 'idx_realizations_scope_period');
        });

        Schema::create('realization_details', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('realization_id')->constrained('realizations')->cascadeOnDelete();
            $table->foreignUuid('account_code_id')->constrained('account_codes')->restrictOnDelete();
            $table->foreignUuid('budget_detail_id')->nullable()->constrained('budget_details')->nullOnDelete();
            $table->decimal('amount', 20, 2);
            $table->string('transaction_ref', 120);
            $table->date('transaction_date')->nullable();
            $table->string('description', 255)->nullable();
            $table->boolean('is_reversal')->default(false);
            $table->uuid('reversed_detail_id')->nullable()->index();
            $table->timestampsTz();

            $table->unique(['realization_id', 'transaction_ref']);
            $table->index(['account_code_id', 'budget_detail_id']);
        });

        Schema::table('realization_details', function (Blueprint $table) {
            $table->foreign('reversed_detail_id')->references('id')->on('realization_details')->nullOnDelete();
        });

        Schema::create('realization_corrections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('realization_id')->constrained('realizations')->cascadeOnDelete();
            $table->foreignUuid('realization_detail_id')->constrained('realization_details')->cascadeOnDelete();
            $table->decimal('original_amount', 20, 2);
            $table->decimal('corrected_amount', 20, 2);
            $table->text('reason');
            $table->string('status', 32)->default('PENDING')->index(); // PENDING, APPROVED, REJECTED
            $table->foreignUuid('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('reviewed_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('revenue_targets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('fiscal_year_id')->constrained('fiscal_years')->restrictOnDelete();
            $table->foreignUuid('budget_version_id')->nullable()->constrained('budget_versions')->nullOnDelete();
            $table->foreignUuid('account_code_id')->constrained('account_codes')->restrictOnDelete();
            $table->foreignUuid('opd_id')->nullable()->constrained('opd')->nullOnDelete();
            $table->decimal('amount', 20, 2);
            $table->timestampsTz();

            $table->index(['fiscal_year_id', 'account_code_id']);
        });

        Schema::create('revenue_realizations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('fiscal_year_id')->constrained('fiscal_years')->restrictOnDelete();
            $table->foreignUuid('opd_id')->nullable()->constrained('opd')->nullOnDelete();
            $table->smallInteger('period_year');
            $table->smallInteger('period_month');
            $table->foreignUuid('account_code_id')->constrained('account_codes')->restrictOnDelete();
            $table->decimal('amount', 20, 2);
            $table->string('transaction_ref', 120);
            $table->foreignUuid('source_id')->nullable()->constrained('data_sources')->nullOnDelete();
            $table->uuid('source_batch_id')->nullable()->index();
            $table->timestampsTz();

            $table->unique(['fiscal_year_id', 'period_year', 'period_month', 'account_code_id', 'transaction_ref'], 'uq_rev_realization_key');
        });

        Schema::create('financing_details', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('fiscal_year_id')->constrained('fiscal_years')->restrictOnDelete();
            $table->foreignUuid('budget_version_id')->nullable()->constrained('budget_versions')->nullOnDelete();
            $table->foreignUuid('account_code_id')->constrained('account_codes')->restrictOnDelete();
            $table->string('direction', 32); // RECEIPT, EXPENDITURE
            $table->decimal('budget_amount', 20, 2)->default('0.00');
            $table->decimal('realization_amount', 20, 2)->default('0.00');
            $table->smallInteger('period_month')->nullable();
            $table->foreignUuid('source_id')->nullable()->constrained('data_sources')->nullOnDelete();
            $table->uuid('source_batch_id')->nullable()->index();
            $table->timestampsTz();

            $table->index(['fiscal_year_id', 'direction']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financing_details');
        Schema::dropIfExists('revenue_realizations');
        Schema::dropIfExists('revenue_targets');
        Schema::dropIfExists('realization_corrections');
        Schema::dropIfExists('realization_details');
        Schema::dropIfExists('realizations');
        Schema::dropIfExists('budget_revisions');
        Schema::dropIfExists('budget_details');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('budget_versions');
        Schema::dropIfExists('data_sources');
    }
};
