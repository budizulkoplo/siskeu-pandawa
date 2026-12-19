<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('guarantor', 30)->default('jasaraharja')->after('patient_name');
        });

        DB::table('invoices')
            ->where('is_bpjs', true)
            ->update(['guarantor' => 'bpjs']);

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('is_bpjs');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->boolean('is_bpjs')->default(false)->after('patient_name');
        });

        DB::table('invoices')
            ->where('guarantor', 'bpjs')
            ->update(['is_bpjs' => true]);

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('guarantor');
        });
    }
};
