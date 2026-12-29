<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS analytics');

        DB::statement(<<<'SQL'
            CREATE MATERIALIZED VIEW analytics.mv_budget_summary AS
            SELECT
                fy.id AS fiscal_year_id,
                fy.year AS fiscal_year,
                bv.id AS budget_version_id,
                bv.version_code,
                bv.is_current,
                b.opd_id,
                o.code AS opd_code,
                o.name AS opd_name,
                ac.category,
                COALESCE(SUM(bd.amount), 0)::numeric(20,2) AS total_budget
            FROM public.budgets b
            JOIN public.budget_versions bv ON bv.id = b.budget_version_id
            JOIN public.fiscal_years fy ON fy.id = bv.fiscal_year_id
            JOIN public.opd o ON o.id = b.opd_id
            JOIN public.budget_details bd ON bd.budget_id = b.id
            JOIN public.account_codes ac ON ac.id = bd.account_code_id
            WHERE b.status = 'APPROVED'
            GROUP BY fy.id, fy.year, bv.id, bv.version_code, bv.is_current, b.opd_id, o.code, o.name, ac.category
            WITH DATA
        SQL);

        DB::statement('CREATE INDEX idx_mv_budget_summary_fy_opd ON analytics.mv_budget_summary (fiscal_year_id, opd_id)');

        DB::statement(<<<'SQL'
            CREATE MATERIALIZED VIEW analytics.mv_realization_monthly AS
            SELECT
                r.fiscal_year_id,
                fy.year AS fiscal_year,
                r.opd_id,
                r.period_year,
                r.period_month,
                ac.category,
                COALESCE(SUM(rd.amount), 0)::numeric(20,2) AS total_realization
            FROM public.realizations r
            JOIN public.fiscal_years fy ON fy.id = r.fiscal_year_id
            JOIN public.realization_details rd ON rd.realization_id = r.id
            JOIN public.account_codes ac ON ac.id = rd.account_code_id
            WHERE r.status IN ('VERIFIED', 'CORRECTED')
            GROUP BY r.fiscal_year_id, fy.year, r.opd_id, r.period_year, r.period_month, ac.category
            WITH DATA
        SQL);

        DB::statement('CREATE INDEX idx_mv_realization_monthly_fy_month ON analytics.mv_realization_monthly (fiscal_year_id, period_month, opd_id)');

        DB::statement(<<<'SQL'
            CREATE MATERIALIZED VIEW analytics.mv_opd_performance AS
            WITH approved_budget AS (
                SELECT
                    bv.fiscal_year_id,
                    b.opd_id,
                    COALESCE(SUM(bd.amount), 0)::numeric(20,2) AS budget_total
                FROM public.budgets b
                JOIN public.budget_versions bv ON bv.id = b.budget_version_id AND bv.is_current = true
                JOIN public.budget_details bd ON bd.budget_id = b.id
                WHERE b.status = 'APPROVED'
                GROUP BY bv.fiscal_year_id, b.opd_id
            ),
            verified_realization AS (
                SELECT
                    r.fiscal_year_id,
                    r.opd_id,
                    COALESCE(SUM(rd.amount), 0)::numeric(20,2) AS realization_total
                FROM public.realizations r
                JOIN public.realization_details rd ON rd.realization_id = r.id
                WHERE r.status IN ('VERIFIED', 'CORRECTED')
                GROUP BY r.fiscal_year_id, r.opd_id
            )
            SELECT
                fy.id AS fiscal_year_id,
                fy.year AS fiscal_year,
                o.id AS opd_id,
                o.code AS opd_code,
                o.name AS opd_name,
                COALESCE(ab.budget_total, 0)::numeric(20,2) AS budget_total,
                COALESCE(vr.realization_total, 0)::numeric(20,2) AS realization_total,
                (COALESCE(ab.budget_total, 0) - COALESCE(vr.realization_total, 0))::numeric(20,2) AS remaining_budget,
                CASE
                    WHEN COALESCE(ab.budget_total, 0) = 0 THEN 0
                    ELSE ROUND((COALESCE(vr.realization_total, 0) / ab.budget_total) * 100, 2)
                END AS realization_percentage
            FROM public.fiscal_years fy
            CROSS JOIN public.opd o
            LEFT JOIN approved_budget ab ON ab.fiscal_year_id = fy.id AND ab.opd_id = o.id
            LEFT JOIN verified_realization vr ON vr.fiscal_year_id = fy.id AND vr.opd_id = o.id
            WHERE o.deleted_at IS NULL
            WITH DATA
        SQL);

        DB::statement('CREATE INDEX idx_mv_opd_performance_fy_opd ON analytics.mv_opd_performance (fiscal_year_id, opd_id)');

        DB::statement(<<<'SQL'
            CREATE MATERIALIZED VIEW analytics.mv_revenue_summary AS
            WITH targets AS (
                SELECT
                    rt.fiscal_year_id,
                    rt.account_code_id,
                    COALESCE(SUM(rt.amount), 0)::numeric(20,2) AS target_amount
                FROM public.revenue_targets rt
                GROUP BY rt.fiscal_year_id, rt.account_code_id
            ),
            reals AS (
                SELECT
                    rr.fiscal_year_id,
                    rr.account_code_id,
                    COALESCE(SUM(rr.amount), 0)::numeric(20,2) AS realization_amount
                FROM public.revenue_realizations rr
                GROUP BY rr.fiscal_year_id, rr.account_code_id
            )
            SELECT
                fy.id AS fiscal_year_id,
                fy.year AS fiscal_year,
                ac.id AS account_code_id,
                ac.code AS account_code,
                ac.name AS account_name,
                COALESCE(t.target_amount, 0)::numeric(20,2) AS target_amount,
                COALESCE(r.realization_amount, 0)::numeric(20,2) AS realization_amount
            FROM public.fiscal_years fy
            CROSS JOIN public.account_codes ac
            LEFT JOIN targets t ON t.fiscal_year_id = fy.id AND t.account_code_id = ac.id
            LEFT JOIN reals r ON r.fiscal_year_id = fy.id AND r.account_code_id = ac.id
            WHERE ac.category = 'REVENUE'
              AND (t.target_amount IS NOT NULL OR r.realization_amount IS NOT NULL)
            WITH DATA
        SQL);

        DB::statement('CREATE INDEX idx_mv_revenue_summary_fy ON analytics.mv_revenue_summary (fiscal_year_id)');

        DB::statement(<<<'SQL'
            CREATE MATERIALIZED VIEW analytics.mv_expenditure_summary AS
            SELECT
                bv.fiscal_year_id,
                fy.year AS fiscal_year,
                ac.id AS account_code_id,
                ac.code AS account_code,
                ac.name AS account_name,
                ac.level AS account_level,
                COALESCE(SUM(bd.amount), 0)::numeric(20,2) AS budget_amount
            FROM public.budgets b
            JOIN public.budget_versions bv ON bv.id = b.budget_version_id AND bv.is_current = true
            JOIN public.fiscal_years fy ON fy.id = bv.fiscal_year_id
            JOIN public.budget_details bd ON bd.budget_id = b.id
            JOIN public.account_codes ac ON ac.id = bd.account_code_id
            WHERE b.status = 'APPROVED' AND ac.category = 'EXPENDITURE'
            GROUP BY bv.fiscal_year_id, fy.year, ac.id, ac.code, ac.name, ac.level
            WITH DATA
        SQL);

        DB::statement('CREATE INDEX idx_mv_expenditure_summary_fy ON analytics.mv_expenditure_summary (fiscal_year_id)');
    }

    public function down(): void
    {
        DB::statement('DROP MATERIALIZED VIEW IF EXISTS analytics.mv_expenditure_summary');
        DB::statement('DROP MATERIALIZED VIEW IF EXISTS analytics.mv_revenue_summary');
        DB::statement('DROP MATERIALIZED VIEW IF EXISTS analytics.mv_opd_performance');
        DB::statement('DROP MATERIALIZED VIEW IF EXISTS analytics.mv_realization_monthly');
        DB::statement('DROP MATERIALIZED VIEW IF EXISTS analytics.mv_budget_summary');
    }
};
