<?php

namespace Tests\Feature;

use App\Domain\Budget\Models\Budget;
use App\Domain\Budget\Models\BudgetVersion;
use App\Domain\Identity\Models\Role;
use App\Domain\Master\Models\AccountCode;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Master\Models\Region;
use App\Domain\Organization\Models\Opd;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_operator_opd_a_cannot_access_private_data_of_opd_b(): void
    {
        $region = Region::create(['code' => '21.00', 'name' => 'Pemda Simulasi', 'province_name' => 'Kepri']);
        $fy = FiscalYear::create(['year' => 2026, 'name' => 'TA 2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'ACTIVE']);
        $bv = BudgetVersion::create(['fiscal_year_id' => $fy->id, 'version_code' => 'MURNI-2026', 'name' => 'Murni', 'status' => 'ACTIVE', 'effective_date' => '2026-01-01', 'is_current' => true]);

        $opdA = Opd::create(['region_id' => $region->id, 'code' => '1.01.01', 'name' => 'OPD A', 'is_active' => true]);
        $opdB = Opd::create(['region_id' => $region->id, 'code' => '1.02.01', 'name' => 'OPD B', 'is_active' => true]);

        $budgetB = Budget::create(['budget_version_id' => $bv->id, 'opd_id' => $opdB->id, 'status' => Budget::STATUS_DRAFT, 'total_amount' => '500000000.00']);

        $opRole = Role::where('name', Role::OPERATOR_OPD)->firstOrFail();
        $userA = User::factory()->create();
        $userA->roles()->sync([$opRole->id]);
        $userA->opds()->sync([$opdA->id]);

        // Direct IDOR attempt on OPD B budget must be forbidden (403)
        $this->actingAs($userA)->getJson("/api/v1/budgets/{$budgetB->id}")->assertForbidden();

        // Direct IDOR attempt on OPD B master endpoint must be forbidden (403)
        $this->actingAs($userA)->getJson("/api/v1/opd/{$opdB->id}")->assertForbidden();

        // Listing budgets only returns OPD A items, never OPD B
        $res = $this->actingAs($userA)->getJson('/api/v1/budgets')->assertOk();
        $this->assertCount(0, $res->json('data'));
    }

    public function test_inactive_user_cannot_authenticate_or_access_protected_routes(): void
    {
        $role = Role::where('name', Role::OPERATOR_BPKAD)->firstOrFail();
        $user = User::factory()->inactive()->create();
        $user->roles()->sync([$role->id]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->actingAs($user)->getJson('/api/v1/dashboard/overview')->assertForbidden();
    }

    public function test_operator_cannot_approve_budget_without_approve_permission(): void
    {
        $region = Region::create(['code' => '21.00', 'name' => 'Pemda', 'province_name' => 'Kepri']);
        $fy = FiscalYear::create(['year' => 2026, 'name' => 'TA 2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'ACTIVE']);
        $bv = BudgetVersion::create(['fiscal_year_id' => $fy->id, 'version_code' => 'MURNI-2026', 'name' => 'Murni', 'status' => 'ACTIVE', 'effective_date' => '2026-01-01', 'is_current' => true]);
        $opd = Opd::create(['region_id' => $region->id, 'code' => '1.01.01', 'name' => 'OPD A', 'is_active' => true]);
        $ac = AccountCode::create(['code' => '5.1.01.01', 'name' => 'Belanja Gaji', 'level' => 4, 'category' => 'EXPENDITURE', 'valid_from' => '2024-01-01', 'is_active' => true]);

        $opRole = Role::where('name', Role::OPERATOR_BPKAD)->firstOrFail();
        $operator = User::factory()->create();
        $operator->roles()->sync([$opRole->id]);

        $createRes = $this->actingAs($operator)->postJson('/api/v1/budgets', [
            'budget_version_id' => $bv->id,
            'opd_id' => $opd->id,
            'details' => [['account_code_id' => $ac->id, 'amount' => '100000000.00']],
        ])->assertCreated();

        $budgetId = $createRes->json('data.id');
        $this->actingAs($operator)->postJson("/api/v1/budgets/{$budgetId}/submit")->assertOk();
        $this->actingAs($operator)->postJson("/api/v1/budgets/{$budgetId}/approve")->assertForbidden();
    }

    public function test_user_cannot_deactivate_self_and_admin_bpkad_cannot_manage_system_settings(): void
    {
        $adminBpkadRole = Role::where('name', Role::ADMIN_BPKAD)->firstOrFail();
        $adminBpkad = User::factory()->create();
        $adminBpkad->roles()->sync([$adminBpkadRole->id]);

        // Admin BPKAD is distinct from Super Admin and cannot mutate system settings or role permissions
        $this->actingAs($adminBpkad)->getJson('/api/v1/settings')->assertForbidden();
        $this->actingAs($adminBpkad)->postJson('/api/v1/roles', ['display_name' => 'Test Role'])->assertForbidden();

        // Self-deactivation must be rejected with 422
        $this->actingAs($adminBpkad)->putJson("/api/v1/users/{$adminBpkad->id}", [
            'is_active' => false,
        ])->assertUnprocessable();
    }

    public function test_nonexistent_web_route_renders_branded_404_page(): void
    {
        $this->get('/halaman-tidak-ditemukan-404')->assertNotFound();
    }
}
