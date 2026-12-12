<?php

use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $reports = Menu::where('name', 'LAPORAN')->first();
        if ($reports) {
            Menu::where('parent_id', $reports->id)
                ->whereIn('name', ['Stok', 'Laporan Stok'])
                ->get()
                ->each
                ->delete();
        }
    }

    public function down(): void
    {
        // Stock remains accessible from TRANSAKSI.
    }
};
