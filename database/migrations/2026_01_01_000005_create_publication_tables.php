<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->string('publication_type', 64)->index(); // APBD_SUMMARY, REALIZATION_REPORT, OPD_PERFORMANCE, ANNUAL_TRANSPARENCY
            $table->foreignUuid('fiscal_year_id')->constrained('fiscal_years')->restrictOnDelete();
            $table->smallInteger('period_month')->nullable();
            $table->text('summary_notes')->nullable();
            $table->text('methodology_notes')->nullable();
            $table->string('status', 32)->default('DRAFT')->index(); // DRAFT, SUBMITTED, UNDER_REVIEW, APPROVED, PUBLISHED, REJECTED, ARCHIVED
            $table->unsignedInteger('version')->default(1);
            $table->foreignUuid('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('submitted_at')->nullable();
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->foreignUuid('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('published_at')->nullable()->index();
            $table->timestampTz('archived_at')->nullable();
            $table->text('rejection_notes')->nullable();
            $table->timestampsTz();
        });

        Schema::create('publication_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('publication_id')->constrained('publications')->cascadeOnDelete();
            $table->string('item_type', 64); // OVERVIEW, REVENUE, EXPENDITURE, REALIZATION_MONTHLY, OPD_SUMMARY, FINANCING
            $table->jsonb('payload');
            $table->string('source_reference', 255)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['publication_id', 'item_type']);
        });

        Schema::create('public_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('publication_id')->constrained('publications')->cascadeOnDelete();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('file_path', 500);
            $table->string('original_filename', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_documents');
        Schema::dropIfExists('publication_items');
        Schema::dropIfExists('publications');
    }
};
