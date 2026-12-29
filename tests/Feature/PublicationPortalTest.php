<?php

namespace Tests\Feature;

use App\Domain\Budget\Models\Budget;
use App\Domain\Budget\Models\BudgetDetail;
use App\Domain\Budget\Models\BudgetVersion;
use App\Domain\Identity\Models\Role;
use App\Domain\Master\Models\AccountCode;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Master\Models\Region;
use App\Domain\Organization\Models\Opd;
use App\Domain\Publication\Models\Publication;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicationPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_draft_publications_never_leak_and_published_snapshot_stays_immutable(): void
    {
        $region = Region::create(['code' => '21.00', 'name' => 'Pemda', 'province_name' => 'Kepri']);
        $fy = FiscalYear::create(['year' => 2026, 'name' => 'TA 2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'ACTIVE']);
        $bv = BudgetVersion::create(['fiscal_year_id' => $fy->id, 'version_code' => 'APBD-2026', 'name' => 'APBD 2026', 'status' => 'ACTIVE', 'effective_date' => '2026-01-01', 'is_current' => true]);
        $opd = Opd::create(['region_id' => $region->id, 'code' => '1.01.01', 'name' => 'Disdik', 'is_active' => true]);
        $ac = AccountCode::create(['code' => '5.1.01.01', 'name' => 'Belanja Gaji', 'level' => 4, 'category' => 'EXPENDITURE', 'valid_from' => '2024-01-01', 'is_active' => true]);

        $budget = Budget::create(['budget_version_id' => $bv->id, 'opd_id' => $opd->id, 'status' => Budget::STATUS_APPROVED, 'total_amount' => '1000000000.00']);
        $bd = BudgetDetail::create(['budget_id' => $budget->id, 'account_code_id' => $ac->id, 'amount' => '1000000000.00']);

        $opRole = Role::where('name', Role::OPERATOR_BPKAD)->firstOrFail();
        $verRole = Role::where('name', Role::VERIFIKATOR)->firstOrFail();
        $operator = User::factory()->create();
        $operator->roles()->sync([$opRole->id]);
        $verifikator = User::factory()->create();
        $verifikator->roles()->sync([$verRole->id]);

        // Create DRAFT publication
        $pubRes = $this->actingAs($operator)->postJson('/api/v1/publications', [
            'title' => 'Publikasi APBD 2026 v1',
            'publication_type' => 'ANNUAL_TRANSPARENCY',
            'fiscal_year_id' => $fy->id,
        ])->assertCreated();
        $pubId = $pubRes->json('data.id');

        // Scenario 5: Draft must NOT appear on public endpoints
        $publicBefore = $this->getJson('/api/v1/public/overview?fiscal_year=2026')->assertOk();
        $this->assertNull($publicBefore->json('data.publication'));
        $reportsBefore = $this->getJson('/api/v1/public/reports')->assertOk();
        $this->assertCount(0, $reportsBefore->json('data'));

        // Transition: SUBMITTED -> APPROVED -> PUBLISHED
        $this->actingAs($operator)->postJson("/api/v1/publications/{$pubId}/transition", ['status' => Publication::STATUS_SUBMITTED])->assertOk();
        $this->actingAs($verifikator)->postJson("/api/v1/publications/{$pubId}/transition", ['status' => Publication::STATUS_APPROVED])->assertOk();
        $this->actingAs($verifikator)->postJson("/api/v1/publications/{$pubId}/transition", ['status' => Publication::STATUS_PUBLISHED])->assertOk();

        $publicAfter = $this->getJson('/api/v1/public/overview?fiscal_year=2026')->assertOk();
        $this->assertSame('1000000000.00', $publicAfter->json('data.data.budget_total'));

        // Scenario 6: Update internal budget -> published snapshot MUST remain 1,000,000,000.00!
        $bd->update(['amount' => '2500000000.00']);
        $budget->update(['total_amount' => '2500000000.00']);

        $publicFrozen = $this->getJson('/api/v1/public/overview?fiscal_year=2026')->assertOk();
        $this->assertSame('1000000000.00', $publicFrozen->json('data.data.budget_total'));

        // Refreshing snapshot on published publication must fail
        $this->actingAs($operator)->postJson("/api/v1/publications/{$pubId}/refresh-snapshot")->assertUnprocessable();
    }
}
