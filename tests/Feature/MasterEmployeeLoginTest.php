<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterEmployeeLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_revoke_an_employee_mobile_login(): void
    {
        $admin = User::query()->create([
            'username' => 'master-admin',
            'name' => 'Master Admin',
            'password' => Hash::make('admin-password'),
            'status' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->post(route('master.pegawai.store'), [
                'employee_no' => 'EMP-001',
                'name' => 'Pegawai Satu',
                'status' => 'aktif',
                'position' => 'Staff',
                'login_username' => 'pegawai.satu',
                'login_password' => 'pegawai-pass-1',
                'login_status' => 'aktif',
            ])
            ->assertRedirect();

        $employee = Employee::query()->where('employee_no', 'EMP-001')->firstOrFail();
        $account = $employee->user;
        $this->assertNotNull($account);
        $this->assertSame('pegawai.satu', $account->username);
        $this->assertTrue(Hash::check('pegawai-pass-1', $account->password));

        $this->post(route('master.pegawai.store'), [
            'id' => $employee->id,
            'employee_no' => 'EMP-001',
            'name' => 'Pegawai Satu',
            'status' => 'aktif',
            'position' => 'Staff',
            'login_username' => 'satu.pegawai',
            'login_password' => '',
            'login_status' => 'aktif',
        ])->assertRedirect();

        $account->refresh();
        $this->assertSame('satu.pegawai', $account->username);
        $this->assertTrue(Hash::check('pegawai-pass-1', $account->password));

        $this->post(route('master.pegawai.store'), [
            'id' => $employee->id,
            'employee_no' => 'EMP-001',
            'name' => 'Pegawai Satu',
            'status' => 'aktif',
            'login_username' => 'satu.pegawai',
            'login_password' => 'pegawai-pass-2',
            'login_status' => 'aktif',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('pegawai-pass-2', $account->fresh()->password));

        $this->post(route('master.pegawai.store'), [
            'id' => $employee->id,
            'employee_no' => 'EMP-001',
            'name' => 'Pegawai Satu',
            'status' => 'aktif',
            'login_username' => '',
            'login_password' => '',
            'login_status' => 'aktif',
            'remove_login_access' => '1',
        ])->assertRedirect();

        $this->assertNull($employee->fresh()->user_id);
        $this->assertDatabaseHas('users', [
            'id' => $account->id,
            'username' => 'satu.pegawai',
        ]);
    }

    public function test_creating_an_employee_login_requires_a_password_and_unique_username(): void
    {
        $admin = User::query()->create([
            'username' => 'master-admin',
            'name' => 'Master Admin',
            'password' => Hash::make('admin-password'),
            'status' => 'aktif',
        ]);
        User::query()->create([
            'username' => 'already-used',
            'name' => 'Existing User',
            'password' => Hash::make('existing-password'),
            'status' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->from(route('master.pegawai'))
            ->post(route('master.pegawai.store'), [
                'employee_no' => 'EMP-002',
                'name' => 'Pegawai Dua',
                'status' => 'aktif',
                'login_username' => 'new.employee',
            ])
            ->assertRedirect(route('master.pegawai'))
            ->assertSessionHasErrors('login_password');
        $this->assertDatabaseMissing('employees', ['employee_no' => 'EMP-002']);

        $this->post(route('master.pegawai.store'), [
            'employee_no' => 'EMP-002',
            'name' => 'Pegawai Dua',
            'status' => 'aktif',
            'login_username' => 'already-used',
            'login_password' => 'new-pass-123',
        ])->assertSessionHasErrors('login_username');
        $this->assertDatabaseMissing('employees', ['employee_no' => 'EMP-002']);
    }
}
