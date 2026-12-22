<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hris_salary_masters', function (Blueprint $table) {
            $table->decimal('expense_allowance', 18, 2)->default(0)->after('meal_allowance');
        });

        Schema::table('hris_payrolls', function (Blueprint $table) {
            $table->decimal('expense_allowance', 18, 2)->default(0)->after('meal_allowance');
            $table->decimal('reimbursement_amount', 18, 2)->default(0)->after('bonus_amount');
        });
    }

    public function down(): void
    {
        Schema::table('hris_payrolls', function (Blueprint $table) {
            $table->dropColumn(['expense_allowance', 'reimbursement_amount']);
        });

        Schema::table('hris_salary_masters', function (Blueprint $table) {
            $table->dropColumn('expense_allowance');
        });
    }
};
