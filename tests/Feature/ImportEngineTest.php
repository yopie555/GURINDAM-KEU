<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Role;
use App\Domain\Import\Models\DataSource;
use App\Domain\Import\Models\ImportBatch;
use App\Domain\Master\Models\AccountCode;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Master\Models\Region;
use App\Domain\Organization\Models\Opd;
use App\Domain\Realization\Models\RealizationDetail;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportEngineTest extends TestCase
{
    use RefreshDatabase;

    private FiscalYear $fy;

    private DataSource $source;

    private Opd $opd;

    private AccountCode $account;

    private User $operator;

    private User $verifikator;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(RbacSeeder::class);

        $region = Region::create(['code' => '21.00', 'name' => 'Pemda', 'province_name' => 'Kepri']);
        $this->fy = FiscalYear::create(['year' => 2026, 'name' => 'TA 2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'ACTIVE']);
        $this->source = DataSource::create(['name' => 'CSV Kasda', 'source_type' => 'CSV']);
        $this->opd = Opd::create(['region_id' => $region->id, 'code' => '1.01.01', 'name' => 'Disdik', 'is_active' => true]);
        $this->account = AccountCode::create(['code' => '5.1.01.01', 'name' => 'Belanja Pegawai', 'level' => 4, 'category' => 'EXPENDITURE', 'valid_from' => '2024-01-01', 'is_active' => true]);

        $opRole = Role::where('name', Role::OPERATOR_BPKAD)->firstOrFail();
        $verRole = Role::where('name', Role::VERIFIKATOR)->firstOrFail();
        $this->operator = User::factory()->create();
        $this->operator->roles()->sync([$opRole->id]);
        $this->verifikator = User::factory()->create();
        $this->verifikator->roles()->sync([$verRole->id]);
    }

    public function test_valid_import_is_idempotent_on_repeated_approval_and_blocks_operator_from_approving(): void
    {
        $csv = "opd_code,period_month,account_code,transaction_ref,transaction_date,description,amount\n"
             ."1.01.01,4,5.1.01.01,SP2D-IMP-001,2026-04-10,Gaji April,500000000.00\n"
             ."1.01.01,4,5.1.01.01,SP2D-IMP-002,2026-04-11,Tunjangan April,250000000.00\n";

        $file = UploadedFile::fake()->createWithContent('realisasi.csv', $csv);

        $uploadRes = $this->actingAs($this->operator)->post('/api/v1/imports/upload', [
            'file' => $file,
            'data_type' => ImportBatch::TYPE_REALIZATION,
            'fiscal_year_id' => $this->fy->id,
            'source_id' => $this->source->id,
        ])->assertCreated();

        $batchId = $uploadRes->json('data.id');

        $valRes = $this->actingAs($this->operator)->postJson("/api/v1/imports/{$batchId}/validate")->assertOk();
        $this->assertSame('VALIDATED', $valRes->json('data.status'));
        $this->assertSame(2, $valRes->json('data.valid_rows'));
        $this->assertSame(0, $valRes->json('data.error_rows'));

        $this->actingAs($this->operator)->postJson("/api/v1/imports/{$batchId}/submit")->assertOk();

        // Scenario 2: Operator without import.approve cannot approve
        $this->actingAs($this->operator)->postJson("/api/v1/imports/{$batchId}/approve")->assertForbidden();

        // Verifikator approves -> posts rows
        $this->actingAs($this->verifikator)->postJson("/api/v1/imports/{$batchId}/approve")->assertOk();
        $this->assertSame(2, RealizationDetail::count());

        // Scenario 4: Repeated approval call does not duplicate rows (403 by policy since status != SUBMITTED or idempotent)
        $this->actingAs($this->verifikator)->postJson("/api/v1/imports/{$batchId}/approve");
        $this->assertSame(2, RealizationDetail::count());
    }

    public function test_batch_with_critical_errors_cannot_be_submitted_or_posted(): void
    {
        $csv = "opd_code,period_month,account_code,transaction_ref,transaction_date,description,amount\n"
             ."UNKNOWN-OPD,13,9.9.99.99,SP2D-BAD-001,2026-04-10,Invalid Row,-500\n";

        $file = UploadedFile::fake()->createWithContent('bad.csv', $csv);

        $uploadRes = $this->actingAs($this->operator)->post('/api/v1/imports/upload', [
            'file' => $file,
            'data_type' => ImportBatch::TYPE_REALIZATION,
            'fiscal_year_id' => $this->fy->id,
            'source_id' => $this->source->id,
        ])->assertCreated();

        $batchId = $uploadRes->json('data.id');
        $valRes = $this->actingAs($this->operator)->postJson("/api/v1/imports/{$batchId}/validate")->assertOk();
        $this->assertSame('VALIDATION_FAILED', $valRes->json('data.status'));
        $this->assertSame(1, $valRes->json('data.error_rows'));

        // Scenario 3: Batch with errors cannot be submitted
        $this->actingAs($this->operator)->postJson("/api/v1/imports/{$batchId}/submit")->assertUnprocessable();
        $this->assertSame(0, RealizationDetail::count());
    }

    public function test_posting_failure_rolls_back_entire_transaction(): void
    {
        $csv = "opd_code,period_month,account_code,transaction_ref,transaction_date,description,amount\n"
             ."1.01.01,5,5.1.01.01,SP2D-RB-001,2026-05-01,Baris 1,1000000.00\n"
             ."1.01.01,5,5.1.01.01,SP2D-RB-002,2026-05-02,Baris 2,2000000.00\n";

        $file = UploadedFile::fake()->createWithContent('rb.csv', $csv);
        $uploadRes = $this->actingAs($this->operator)->post('/api/v1/imports/upload', [
            'file' => $file,
            'data_type' => ImportBatch::TYPE_REALIZATION,
            'fiscal_year_id' => $this->fy->id,
            'source_id' => $this->source->id,
        ])->assertCreated();

        $batchId = $uploadRes->json('data.id');
        $this->actingAs($this->operator)->postJson("/api/v1/imports/{$batchId}/validate")->assertOk();
        $this->actingAs($this->operator)->postJson("/api/v1/imports/{$batchId}/submit")->assertOk();

        // Corrupt normalized_data of row 2 to violate NOT NULL transaction_ref constraint mid-posting
        DB::table('staging.import_rows')
            ->where('import_batch_id', $batchId)
            ->where('row_number', 3)
            ->update(['normalized_data->transaction_ref' => null]);

        // Scenario 8: Posting throws mid-transaction -> full rollback (0 rows posted, batch stays SUBMITTED)
        $response = $this->actingAs($this->verifikator)->postJson("/api/v1/imports/{$batchId}/approve");
        $this->assertTrue($response->status() >= 400);
        $this->assertSame(0, RealizationDetail::count());
        $this->assertSame(ImportBatch::STATUS_SUBMITTED, ImportBatch::find($batchId)->status);
    }
}
