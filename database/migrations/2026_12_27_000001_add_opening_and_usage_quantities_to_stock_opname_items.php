<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_opname_items', function (Blueprint $table) {
            $table->decimal('opening_quantity', 18, 3)->default(0)->after('item_id');
            $table->decimal('usage_quantity', 18, 3)->default(0)->after('opening_quantity');
        });
    }

    public function down(): void
    {
        Schema::table('stock_opname_items', function (Blueprint $table) {
            $table->dropColumn(['opening_quantity', 'usage_quantity']);
        });
    }
};
