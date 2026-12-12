<?php

use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reimbursement_claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_no', 40)->nullable()->unique();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->date('expense_date');
            $table->date('payroll_month');
            $table->string('category', 80);
            $table->string('purpose', 255);
            $table->text('description');
            $table->decimal('amount', 18, 2);
            $table->string('receipt_reference', 120)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['payroll_month', 'employee_id', 'status']);
        });

        $transactions = Menu::where('name', 'TRANSAKSI')->first();
        if ($transactions) {
            Menu::updateOrCreate(
                ['name' => 'Reimbursement', 'parent_id' => $transactions->id],
                [
                    'link' => 'reimbursements.index',
                    'icon' => 'bi bi-cash-coin',
                    'role' => 'superadmin;admin;keuangan;gudang',
                    'seq' => 23,
                ]
            );
        }
    }

    public function down(): void
    {
        $transactions = Menu::where('name', 'TRANSAKSI')->first();
        if ($transactions) {
            Menu::where('parent_id', $transactions->id)
                ->where('name', 'Reimbursement')
                ->delete();
        }

        Schema::dropIfExists('reimbursement_claims');
    }
};
