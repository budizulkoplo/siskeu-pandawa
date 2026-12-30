<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\HrisAttendance;
use App\Models\HrisBonus;
use App\Models\HrisLeaveRequest;
use App\Models\HrisPayroll;
use App\Models\HrisSalaryMaster;
use App\Models\ReimbursementClaim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HrisWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_hris_pages_render_for_authenticated_users(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        foreach ([
            'hris.work-hours',
            'hris.attendance',
            'hris.leave-requests',
            'hris.salary-master',
            'hris.bonuses',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }
        $this->get(route('hris.payroll'))
            ->assertOk()
            ->assertSee('payrollTable')
            ->assertDontSee('<th>Hadir</th>', false)
            ->assertDontSee('<th>Izin</th>', false);

        $payroll = HrisPayroll::create([
            'period' => '2026-01-01',
            'generated_by' => $user->id,
        ]);
        $this->get(route('hris.payroll.slip', $payroll))
            ->assertOk()
            ->assertSee('58mm')
            ->assertDontSee('Kehadiran')
            ->assertDontSee('Izin disetujui');
    }

    public function test_admin_can_update_weekly_working_hours(): void
    {
        $user = $this->createUser();
        $days = [];
        for ($day = 0; $day < 7; $day++) {
            $isWorkday = $day >= 1 && $day <= 5;
            $days[$day] = [
                'is_workday' => $isWorkday ? 1 : 0,
                'start_time' => $isWorkday ? '08:30' : '',
                'end_time' => $isWorkday ? '17:30' : '',
            ];
        }
        $days[6] = [
            'is_workday' => 1,
            'start_time' => '09:00',
            'end_time' => '13:00',
        ];

        $this->actingAs($user)
            ->put(route('hris.work-hours.save'), ['days' => $days])
            ->assertRedirect();

        $this->assertDatabaseHas('hris_work_days', [
            'day_of_week' => 6,
            'is_workday' => 1,
            'start_time' => '09:00',
            'end_time' => '13:00',
        ]);
    }

    public function test_payroll_generation_uses_verified_salary_and_is_not_destructive_on_repeat(): void
    {
        $user = $this->createUser();
        $employee = Employee::create([
            'employee_no' => 'HR-001',
            'name' => 'Pegawai HRIS',
            'status' => 'aktif',
        ]);
        HrisSalaryMaster::create([
            'employee_id' => $employee->id,
            'effective_date' => '2025-12-01',
            'base_salary' => 2500000,
            'communication_allowance' => 100000,
            'meal_allowance' => 300000,
            'expense_allowance' => 611000,
            'verified' => true,
        ]);
        HrisAttendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-01-05',
            'status' => 'present',
        ]);
        HrisLeaveRequest::create([
            'employee_id' => $employee->id,
            'start_date' => '2026-01-06',
            'end_date' => '2026-01-06',
            'leave_type' => 'cuti',
            'reason' => 'Keperluan keluarga',
            'status' => 'approved',
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);
        HrisBonus::create([
            'employee_id' => $employee->id,
            'period' => '2026-01-01',
            'description' => 'Bonus kinerja',
            'amount' => 50000,
            'created_by' => $user->id,
        ]);
        ReimbursementClaim::create([
            'employee_id' => $employee->id,
            'expense_date' => '2026-01-10',
            'payroll_month' => '2026-01-01',
            'category' => 'Transportasi',
            'purpose' => 'Perjalanan dinas',
            'description' => 'Klaim disetujui',
            'amount' => 125000,
            'status' => 'approved',
            'created_by' => $user->id,
        ]);
        ReimbursementClaim::create([
            'employee_id' => $employee->id,
            'expense_date' => '2026-01-12',
            'payroll_month' => '2026-01-01',
            'category' => 'Konsumsi',
            'purpose' => 'Konsumsi rapat',
            'description' => 'Klaim menunggu',
            'amount' => 75000,
            'status' => 'pending',
            'created_by' => $user->id,
        ]);
        ReimbursementClaim::create([
            'employee_id' => $employee->id,
            'expense_date' => '2026-02-10',
            'payroll_month' => '2026-02-01',
            'category' => 'Transportasi',
            'purpose' => 'Perjalanan dinas',
            'description' => 'Bulan berikutnya',
            'amount' => 50000,
            'status' => 'approved',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('hris.payroll.generate'), ['month' => '2026-01'])
            ->assertRedirect(route('hris.payroll', ['month' => '2026-01']));

        $payroll = HrisPayroll::where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame(0, $payroll->attendance_days);
        $this->assertSame(0, $payroll->leave_days);
        $this->assertEquals(2500000, $payroll->base_salary);
        $this->assertEquals(200000, $payroll->reimbursement_amount);
        $this->assertEquals(50000, $payroll->bonus_amount);
        $this->assertEquals(3511000, $payroll->grossTotal() - $payroll->bonus_amount - $payroll->reimbursement_amount);
        $this->assertEquals(3761000, $payroll->grossTotal());

        $payroll->update(['loan_deduction' => 25000]);

        $this->post(route('hris.payroll.generate'), ['month' => '2026-01'])
            ->assertRedirect(route('hris.payroll', ['month' => '2026-01']));

        $this->assertEquals(25000, $payroll->fresh()->loan_deduction);
        $this->assertEquals(3736000, $payroll->fresh()->netTotal());
    }

    public function test_admin_can_record_reimbursement_without_approval_and_update_existing_payroll(): void
    {
        $user = $this->createUser();
        $employee = Employee::create([
            'employee_no' => 'HR-002',
            'name' => 'Pegawai Reimbursement',
            'status' => 'aktif',
        ]);
        $payroll = HrisPayroll::create([
            'employee_id' => $employee->id,
            'period' => '2026-01-01',
            'reimbursement_amount' => 50000,
            'generated_by' => $user->id,
        ]);

        Storage::fake('private');
        $claimData = [
            'employee_id' => $employee->id,
            'expense_date' => '2026-01-12',
            'payroll_month' => '2026-01',
            'category' => 'Transportasi',
            'purpose' => 'Perjalanan dinas',
            'description' => 'Transport ke lokasi customer',
            'amount' => 125000,
            'receipt_reference' => 'TRX-001',
        ];
        $this->actingAs($user)
            ->from(route('reimbursements.index'))
            ->post(route('reimbursements.store'), $claimData)
            ->assertSessionHasErrors('receipt');
        $this->post(route('reimbursements.store'), $claimData + [
                'receipt' => UploadedFile::fake()->image('admin-receipt.jpg'),
            ])
            ->assertRedirect(route('reimbursements.index', ['month' => '2026-01']));

        $claim = ReimbursementClaim::query()->where('employee_id', $employee->id)->latest('id')->firstOrFail();
        $this->assertNotEmpty($claim->receipt_path);
        Storage::disk('private')->assertExists($claim->receipt_path);
        $this->get(route('reimbursements.receipt', $claim))->assertOk();

        $this->assertDatabaseHas('reimbursement_claims', [
            'employee_id' => $employee->id,
            'status' => 'approved',
            'amount' => 125000,
        ]);
        $this->assertEquals(175000, $payroll->fresh()->reimbursement_amount);

        $this->get(route('reimbursements.index', ['month' => '2026-01']))
            ->assertOk()
            ->assertSee('reimbursementTable')
            ->assertSee('Tercatat di Payroll')
            ->assertDontSee('Setujui')
            ->assertDontSee('Tandai Dibayar');
    }

    private function createUser(): User
    {
        $user = User::create([
            'username' => 'hris-admin',
            'name' => 'HRIS Admin',
            'password' => 'password',
            'status' => 'aktif',
        ]);
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        return $user;
    }
}
