<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 32)->unique();
            $table->string('name', 200);
            $table->string('province_name', 150);
            $table->text('address')->nullable();
            $table->string('website', 200)->nullable();
            $table->timestampsTz();
        });

        Schema::create('fiscal_years', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->smallInteger('year')->unique();
            $table->string('name', 100);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 32)->default('ACTIVE')->index(); // PLANNING, ACTIVE, CLOSED
            $table->timestampsTz();
        });

        Schema::create('opd', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('region_id')->constrained('regions')->restrictOnDelete();
            $table->string('code', 50)->unique();
            $table->string('name', 255);
            $table->string('short_name', 80)->nullable();
            $table->uuid('parent_id')->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        Schema::table('opd', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('opd')->nullOnDelete();
        });

        Schema::create('user_opd_access', function (Blueprint $table) {
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('opd_id')->constrained('opd')->cascadeOnDelete();
            $table->primary(['user_id', 'opd_id']);
        });

        Schema::create('account_codes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 64)->index();
            $table->string('name', 255);
            $table->smallInteger('level')->default(1);
            $table->uuid('parent_id')->nullable()->index();
            $table->string('category', 32)->index(); // REVENUE, EXPENDITURE, FINANCING_RECEIPT, FINANCING_EXPENDITURE
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['code', 'valid_from']);
        });

        Schema::table('account_codes', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('account_codes')->nullOnDelete();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('fiscal_year_id')->constrained('fiscal_years')->restrictOnDelete();
            $table->foreignUuid('opd_id')->nullable()->constrained('opd')->nullOnDelete();
            $table->string('code', 64);
            $table->string('name', 255);
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['fiscal_year_id', 'code']);
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('program_id')->constrained('programs')->restrictOnDelete();
            $table->string('code', 64);
            $table->string('name', 255);
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['program_id', 'code']);
        });

        Schema::create('sub_activities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('activity_id')->constrained('activities')->restrictOnDelete();
            $table->string('code', 64);
            $table->string('name', 255);
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['activity_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_activities');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('account_codes');
        Schema::dropIfExists('user_opd_access');
        Schema::dropIfExists('opd');
        Schema::dropIfExists('fiscal_years');
        Schema::dropIfExists('regions');
    }
};
