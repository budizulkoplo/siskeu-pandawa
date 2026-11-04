<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_transactions', function (Blueprint $table): void {
            $table->string('payment_method', 20)->default('cash')->after('direction');
            $table->date('due_date')->nullable()->after('payment_method');
            $table->string('attachment_path')->nullable()->after('description');
        });

        Schema::create('cash_transaction_sequences', function (Blueprint $table): void {
            $table->string('direction', 3);
            $table->date('transaction_date');
            $table->unsignedInteger('next_number')->default(1);
            $table->primary(['direction', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_transaction_sequences');

        Schema::table('cash_transactions', function (Blueprint $table): void {
            $table->dropColumn(['payment_method', 'due_date', 'attachment_path']);
        });
    }
};
