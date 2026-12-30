<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\HrisPayroll;
use App\Models\ReimbursementClaim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReimbursementApprovalCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_cancel_approved_claim_and_reverse_its_payroll_amount(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $payroll = HrisPayroll::query()->create([
            'employee_id' => $employee->id,
            'period' => '2026-12-01',
            'reimbursement_amount' => 175000,
        ]);
        $claim = $this->createClaim($employee, [
            'payroll_month' => '2026-12-01',
            'amount' => 125000,
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->get(route('reimbursements.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('Batalkan Approval');

        $this->patch(route('reimbursements.cancel', $claim))
            ->assertRedirect(route('reimbursements.index', ['month' => '2026-12']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reimbursement_claims', [
            'id' => $claim->id,
            'status' => 'rejected',
            'reviewed_by' => $admin->id,
        ]);
        $this->assertEquals(50000, $payroll->fresh()->reimbursement_amount);

        $this->get(route('reimbursements.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('Dibatalkan')
            ->assertDontSee('Batalkan Approval');
    }

    public function test_paid_reimbursement_cannot_be_cancelled(): void
    {
        $admin = $this->createAdmin();
        $employee = $this->createEmployee();
        $payroll = HrisPayroll::query()->create([
            'employee_id' => $employee->id,
            'period' => '2026-12-01',
            'reimbursement_amount' => 125000,
        ]);
        $claim = $this->createClaim($employee, [
            'payroll_month' => '2026-12-01',
            'amount' => 125000,
            'status' => 'paid',
            'paid_by' => $admin->id,
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patch(route('reimbursements.cancel', $claim))
            ->assertSessionHasErrors('claim');

        $this->assertDatabaseHas('reimbursement_claims', [
            'id' => $claim->id,
            'status' => 'paid',
        ]);
        $this->assertEquals(125000, $payroll->fresh()->reimbursement_amount);
    }

    private function createAdmin(): User
    {
        $admin = User::query()->create([
            'username' => 'reimbursement-admin',
            'name' => 'Reimbursement Admin',
            'password' => Hash::make('admin-password'),
            'status' => 'aktif',
        ]);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        return $admin;
    }

    private function createEmployee(): Employee
    {
        return Employee::query()->create([
            'employee_no' => 'RMB-001',
            'name' => 'Pegawai Reimbursement',
            'status' => 'aktif',
        ]);
    }

    private function createClaim(Employee $employee, array $overrides = []): ReimbursementClaim
    {
        return ReimbursementClaim::query()->create(array_merge([
            'employee_id' => $employee->id,
            'expense_date' => '2026-12-10',
            'payroll_month' => '2026-12-01',
            'category' => 'Transportasi',
            'purpose' => 'Perjalanan dinas',
            'description' => 'Transport ke kantor customer',
            'amount' => 125000,
            'status' => 'approved',
        ], $overrides));
    }
}
