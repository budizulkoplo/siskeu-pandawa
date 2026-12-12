<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('category', 30)->default('perorangan')->after('name');
            $table->foreignId('location_id')->nullable()->after('category')->constrained('locations')->nullOnDelete();
        });

        Schema::table('items', function (Blueprint $table) {
            $table->decimal('sale_price_2', 18, 2)->default(0)->after('sale_price');
        });

        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('code', 30)->nullable();
            $table->string('name');
            $table->string('specialty', 100)->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->decimal('fee_percent', 8, 3)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_no', 30)->unique();
            $table->string('name');
            $table->string('position')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('status', 20)->default('aktif');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('financial_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            $table->foreignId('coa_id')->nullable()->constrained('coas')->nullOnDelete();
            $table->decimal('opening_balance', 18, 2)->default(0);
            $table->decimal('current_balance', 18, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('financial_accounts')->insert([
            'code' => 'KAS',
            'name' => 'Kas Utama',
            'opening_balance' => 0,
            'current_balance' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('cash_transactions', function (Blueprint $table) {
            $table->foreignId('financial_account_id')->nullable()->after('erp_code_id')->constrained('financial_accounts')->nullOnDelete();
        });

        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->foreignId('financial_account_id')->nullable()->after('method')->constrained('financial_accounts')->nullOnDelete();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('doctor_id')->nullable()->after('customer_id')->constrained('doctors')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->after('doctor_id')->constrained('locations')->nullOnDelete();
            $table->foreignId('financial_account_id')->nullable()->after('payment_term')->constrained('financial_accounts')->nullOnDelete();
            $table->string('payment_method', 20)->default('cash')->after('payment_term');
            $table->decimal('doctor_fee_percent', 8, 3)->default(0)->after('grand_total');
            $table->decimal('doctor_fee_amount', 18, 2)->default(0)->after('doctor_fee_percent');
        });

        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->foreignId('source_location_id')->nullable()->after('customer_id')->constrained('locations')->nullOnDelete();
            $table->foreignId('destination_location_id')->nullable()->after('source_location_id')->constrained('locations')->nullOnDelete();
        });

        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->string('opname_no', 60)->unique();
            $table->foreignId('location_id')->constrained('locations');
            $table->date('opname_date');
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_opname_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained('stock_opnames')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items');
            $table->decimal('system_quantity', 18, 3)->default(0);
            $table->decimal('actual_quantity', 18, 3)->nullable();
            $table->timestamps();
            $table->unique(['stock_opname_id', 'item_id']);
        });

        Schema::table('locations', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('address')->constrained('customers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_items');
        Schema::dropIfExists('stock_opnames');
        Schema::table('locations', fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_id'));
        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_location_id');
            $table->dropConstrainedForeignId('destination_location_id');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('doctor_id');
            $table->dropConstrainedForeignId('location_id');
            $table->dropConstrainedForeignId('financial_account_id');
            $table->dropColumn(['payment_method', 'doctor_fee_percent', 'doctor_fee_amount']);
        });
        Schema::table('invoice_payments', fn (Blueprint $table) => $table->dropConstrainedForeignId('financial_account_id'));
        Schema::table('cash_transactions', fn (Blueprint $table) => $table->dropConstrainedForeignId('financial_account_id'));
        Schema::dropIfExists('financial_accounts');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('doctors');
        Schema::table('items', fn (Blueprint $table) => $table->dropColumn('sale_price_2'));
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
            $table->dropColumn('category');
        });
    }
};
