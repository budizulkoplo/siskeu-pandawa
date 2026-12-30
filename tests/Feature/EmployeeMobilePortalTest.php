<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\HrisAttendance;
use App\Models\ReimbursementClaim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeMobilePortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_mobile_login(): void
    {
        $this->get(route('mobile.dashboard'))
            ->assertRedirect(route('mobile.login'));
    }

    public function test_linked_employee_can_use_mobile_features_for_their_own_records(): void
    {
        [$user, $employee] = $this->createEmployeeAccount('mobile-ayu', 'MOB-001');
        [, $otherEmployee] = $this->createEmployeeAccount('mobile-budi', 'MOB-002');

        $this->get(route('mobile.login'))
            ->assertOk()
            ->assertSee('Pandawa Mobile')
            ->assertSee('Username');

        $this->post(route('mobile.authenticate'), [
            'username' => $user->username,
            'password' => 'employee-password',
        ])->assertRedirect(route('mobile.dashboard'));

        $this->get(route('mobile.dashboard'))
            ->assertOk()
            ->assertSee($employee->name)
            ->assertSee('Reimbursement');

        $this->post(route('mobile.attendance.check-in'))
            ->assertRedirect(route('mobile.attendance'));
        $this->assertSame(
            1,
            HrisAttendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', today()->toDateString())
                ->where('status', 'present')
                ->count()
        );
        $this->post(route('mobile.attendance.check-out'))
            ->assertRedirect(route('mobile.attendance'));
        $this->assertNotNull(HrisAttendance::query()->where('employee_id', $employee->id)->firstOrFail()->time_out);
        $this->get(route('mobile.attendance'))->assertOk()->assertSee('Riwayat presensi');

        $this->post(route('mobile.leave-requests.store'), [
            'employee_id' => $otherEmployee->id,
            'leave_type' => 'izin',
            'start_date' => today()->addDay()->toDateString(),
            'end_date' => today()->addDay()->toDateString(),
            'reason' => 'Keperluan keluarga',
        ])->assertRedirect(route('mobile.leave-requests'));
        $this->assertDatabaseHas('hris_leave_requests', [
            'employee_id' => $employee->id,
            'reason' => 'Keperluan keluarga',
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('hris_leave_requests', [
            'employee_id' => $otherEmployee->id,
            'reason' => 'Keperluan keluarga',
        ]);
        $this->get(route('mobile.leave-requests'))->assertOk()->assertSee('Keperluan keluarga');

        $this->post(route('mobile.reimbursements.store'), [
            'employee_id' => $otherEmployee->id,
            'expense_date' => today()->toDateString(),
            'payroll_month' => now()->format('Y-m'),
            'category' => 'Transportasi',
            'purpose' => 'Transport ke kantor',
            'description' => 'Perjalanan dinas',
            'amount' => '25000',
        ])->assertRedirect(route('mobile.reimbursements'));
        $this->assertDatabaseHas('reimbursement_claims', [
            'employee_id' => $employee->id,
            'purpose' => 'Transport ke kantor',
            'status' => 'pending',
            'created_by' => $user->id,
        ]);
        $this->assertDatabaseMissing('reimbursement_claims', [
            'employee_id' => $otherEmployee->id,
            'purpose' => 'Transport ke kantor',
        ]);
    }

    public function test_user_without_an_active_employee_link_cannot_log_in(): void
    {
        $user = User::query()->create([
            'username' => 'mobile-unlinked',
            'name' => 'Unlinked User',
            'password' => Hash::make('employee-password'),
            'status' => 'aktif',
        ]);

        $this->post(route('mobile.authenticate'), [
            'username' => $user->username,
            'password' => 'employee-password',
        ])->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_mobile_pages_do_not_show_another_employees_reimbursement_claims(): void
    {
        [$user, $employee] = $this->createEmployeeAccount('mobile-owner', 'MOB-OWNER');
        [, $otherEmployee] = $this->createEmployeeAccount('mobile-other', 'MOB-OTHER');
        ReimbursementClaim::query()->create([
            'employee_id' => $employee->id,
            'expense_date' => today()->toDateString(),
            'payroll_month' => now()->startOfMonth()->toDateString(),
            'category' => 'Konsumsi',
            'purpose' => 'Klaim milik saya',
            'description' => 'Makan rapat',
            'amount' => 10000,
            'status' => 'pending',
        ]);
        ReimbursementClaim::query()->create([
            'employee_id' => $otherEmployee->id,
            'expense_date' => today()->toDateString(),
            'payroll_month' => now()->startOfMonth()->toDateString(),
            'category' => 'Lainnya',
            'purpose' => 'Klaim rahasia pegawai lain',
            'description' => 'Tidak boleh muncul',
            'amount' => 99999,
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('mobile.reimbursements'))
            ->assertOk()
            ->assertSee('Klaim milik saya')
            ->assertDontSee('Klaim rahasia pegawai lain');
    }

    private function createEmployeeAccount(string $username, string $employeeNo): array
    {
        $user = User::query()->create([
            'username' => $username,
            'name' => ucfirst($username),
            'password' => Hash::make('employee-password'),
            'status' => 'aktif',
        ]);
        $employee = Employee::query()->create([
            'user_id' => $user->id,
            'employee_no' => $employeeNo,
            'name' => ucfirst($username),
            'status' => 'aktif',
        ]);

        return [$user, $employee];
    }
}
