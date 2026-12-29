<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Role;
use App\Domain\Master\Models\AccountCode;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Master\Models\Region;
use App\Domain\Organization\Models\Opd;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetAndRealizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_realization_prevents_duplicate_transaction_ref_and_tracks_correction_audit(): void
    {
        $region = Region::create(['code' => '21.00', 'name' => 'Pemda', 'province_name' => 'Kepri']);
        $fy = FiscalYear::create(['year' => 2026, 'name' => 'TA 2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'ACTIVE']);
        $opd = Opd::create(['region_id' => $region->id, 'code' => '1.01.01', 'name' => 'Dinas Pendidikan', 'is_active' => true]);
        $ac = AccountCode::create(['code' => '5.1.02.01', 'name' => 'Belanja Barang', 'level' => 4, 'category' => 'EXPENDITURE', 'valid_from' => '2024-01-01', 'is_active' => true]);

        $opRole = Role::where('name', Role::OPERATOR_BPKAD)->firstOrFail();
        $verRole = Role::where('name', Role::VERIFIKATOR)->firstOrFail();
        $operator = User::factory()->create();
        $operator->roles()->sync([$opRole->id]);
        $verifikator = User::factory()->create();
        $verifikator->roles()->sync([$verRole->id]);

        $res = $this->actingAs($operator)->postJson('/api/v1/realizations', [
            'fiscal_year_id' => $fy->id,
            'opd_id' => $opd->id,
            'period_month' => 3,
            'details' => [[
                'account_code_id' => $ac->id,
                'amount' => '150000000.00',
                'transaction_ref' => 'SP2D-TEST-001',
            ]],
        ])->assertCreated();

        $realizationId = $res->json('data.id');
        $detailId = $res->json('data.details.0.id');

        // Duplicate business key rejected
        $this->actingAs($operator)->postJson('/api/v1/realizations', [
            'fiscal_year_id' => $fy->id,
            'opd_id' => $opd->id,
            'period_month' => 3,
            'details' => [[
                'account_code_id' => $ac->id,
                'amount' => '150000000.00',
                'transaction_ref' => 'SP2D-TEST-001',
            ]],
        ])->assertUnprocessable();

        // Request correction & approve -> creates reversal + corrected entry
        $corRes = $this->actingAs($operator)->postJson("/api/v1/realizations/{$realizationId}/corrections", [
            'realization_detail_id' => $detailId,
            'corrected_amount' => '125000000.00',
            'reason' => 'Penyesuaian nilai SP2D sesuai rekening koran',
        ])->assertCreated();

        $corId = $corRes->json('data.id');
        $this->actingAs($verifikator)->postJson("/api/v1/realization-corrections/{$corId}/review", [
            'approved' => true,
        ])->assertOk();

        $updated = $this->actingAs($verifikator)->getJson("/api/v1/realizations/{$realizationId}")->assertOk();
        $this->assertSame('125000000.00', $updated->json('data.total_amount'));
        $this->assertSame('CORRECTED', $updated->json('data.status'));
        $this->assertCount(3, $updated->json('data.details')); // original + reversal + corrected

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'REALIZATION_CORRECTION_APPROVED',
            'entity_id' => $realizationId,
        ]);
    }
}
