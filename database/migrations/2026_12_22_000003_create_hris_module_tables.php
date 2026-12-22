<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hris_work_days', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('day_of_week')->unique();
            $table->string('day_name', 20);
            $table->boolean('is_workday')->default(true);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->timestamps();
        });

        Schema::create('hris_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('attendance_date');
            $table->time('time_in')->nullable();
            $table->time('time_out')->nullable();
            $table->string('status', 20)->default('present');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'attendance_date']);
            $table->index(['attendance_date', 'status']);
        });

        Schema::create('hris_leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('leave_type', 20);
            $table->text('reason');
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'start_date']);
        });

        Schema::create('hris_salary_masters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('effective_date');
            $table->decimal('base_salary', 18, 2)->default(0);
            $table->decimal('additional_work_allowance', 18, 2)->default(0);
            $table->decimal('tenure_allowance', 18, 2)->default(0);
            $table->decimal('communication_allowance', 18, 2)->default(0);
            $table->decimal('transportation_allowance', 18, 2)->default(0);
            $table->decimal('meal_allowance', 18, 2)->default(0);
            $table->decimal('insurance_allowance', 18, 2)->default(0);
            $table->decimal('position_allowance', 18, 2)->default(0);
            $table->decimal('insurance_deduction', 18, 2)->default(0);
            $table->boolean('verified')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['employee_id', 'effective_date']);
        });

        Schema::create('hris_bonuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('period');
            $table->string('description', 255);
            $table->decimal('amount', 18, 2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['period', 'employee_id']);
        });

        Schema::create('hris_payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('period');
            $table->unsignedSmallInteger('attendance_days')->default(0);
            $table->unsignedSmallInteger('leave_days')->default(0);
            $table->decimal('base_salary', 18, 2)->default(0);
            $table->decimal('additional_work_allowance', 18, 2)->default(0);
            $table->decimal('tenure_allowance', 18, 2)->default(0);
            $table->decimal('communication_allowance', 18, 2)->default(0);
            $table->decimal('transportation_allowance', 18, 2)->default(0);
            $table->decimal('meal_allowance', 18, 2)->default(0);
            $table->decimal('insurance_allowance', 18, 2)->default(0);
            $table->decimal('position_allowance', 18, 2)->default(0);
            $table->decimal('overtime_amount', 18, 2)->default(0);
            $table->decimal('bonus_amount', 18, 2)->default(0);
            $table->decimal('loan_deduction', 18, 2)->default(0);
            $table->decimal('insurance_deduction', 18, 2)->default(0);
            $table->decimal('zakat_deduction', 18, 2)->default(0);
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['employee_id', 'period']);
        });

        $now = now();
        $dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        foreach ($dayNames as $day => $name) {
            $isWorkday = $day >= 1 && $day <= 5;
            DB::table('hris_work_days')->insert([
                'day_of_week' => $day,
                'day_name' => $name,
                'is_workday' => $isWorkday,
                'start_time' => $isWorkday ? '08:00:00' : null,
                'end_time' => $isWorkday ? '17:00:00' : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hris_payrolls');
        Schema::dropIfExists('hris_bonuses');
        Schema::dropIfExists('hris_salary_masters');
        Schema::dropIfExists('hris_leave_requests');
        Schema::dropIfExists('hris_attendances');
        Schema::dropIfExists('hris_work_days');
    }
};
