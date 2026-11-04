<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_transaction_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cash_transaction_id')->constrained('cash_transactions')->cascadeOnDelete();
            $table->foreignId('coa_id')->constrained('coas');
            $table->string('description');
            $table->decimal('quantity', 18, 3);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('subtotal', 18, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_transaction_details');
    }
};
