<?php

namespace Tests\Integration;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SimulationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnalyticsAndReportingTest extends TestCase
{
    use RefreshDatabase;

    public function test_materialized_views_refresh_and_reports_export_work_with_seeded_simulation_data(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(SimulationSeeder::class);

        $analytics = app(AnalyticsService::class);
        $refreshedAt = $analytics->refreshMaterializedViews();
        $this->assertNotEmpty($refreshedAt);

        $mvRows = DB::select('SELECT count(*) as cnt FROM analytics.mv_opd_performance');
        $this->assertGreaterThanOrEqual(30, $mvRows[0]->cnt);

        $pimpinan = User::where('email', 'pimpinan1@gurindam.go.id')->firstOrFail();

        $overview = $this->actingAs($pimpinan)->getJson('/api/v1/dashboard/overview?fiscal_year=2026')->assertOk();
        $this->assertSame('SIMULATED', $overview->json('data.data_status'));
        $this->assertGreaterThan(0, (float) $overview->json('data.budget_total'));

        $this->actingAs($pimpinan)->get('/api/v1/reports/opd/export?fiscal_year=2026&format=csv')->assertOk();
        $this->actingAs($pimpinan)->get('/api/v1/reports/apbd/export?fiscal_year=2026&format=xlsx')->assertOk();

        $this->assertDatabaseHas('audit_logs', ['action' => 'REPORT_EXPORTED']);
        $this->assertTrue($pimpinan->hasRole(Role::PIMPINAN));
    }
}
