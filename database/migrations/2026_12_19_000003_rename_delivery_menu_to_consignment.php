<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('menus')->where('link', 'delivery.index')->where('name', 'Kirim Barang')->update(['name' => 'Konsinyasi']);
    }

    public function down(): void
    {
        DB::table('menus')->where('link', 'delivery.index')->where('name', 'Konsinyasi')->update(['name' => 'Kirim Barang']);
    }
};
