<?php

use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $transactions = Menu::where('name', 'TRANSAKSI')->first();
        $reports = Menu::where('name', 'LAPORAN')->first();
        if ($reports) {
            Menu::where('parent_id', $reports->id)
                ->where('name', 'Stok')
                ->update(['name' => 'Laporan Stok']);
        }

        if (! $transactions) {
            return;
        }

        $roles = 'superadmin;admin;keuangan;gudang';
        foreach ([
            ['Pengeluaran', 'cash.out', 'bi bi-box-arrow-up', 21],
            ['Invoice', 'invoices.index', 'bi bi-receipt', 22],
            ['Stok', 'reports.stock', 'bi bi-boxes', 23],
            ['Kirim Barang', 'delivery.index', 'bi bi-truck', 24],
            ['Stok Opname', 'stock-opname.index', 'bi bi-card-checklist', 25],
        ] as [$name, $link, $icon, $seq]) {
            $menu = Menu::where('parent_id', $transactions->id)
                ->where('name', $name)
                ->orderBy('id')
                ->first();

            if (! $menu) {
                $menu = new Menu(['name' => $name, 'parent_id' => $transactions->id]);
            }

            $menu->fill([
                'link' => $link,
                'icon' => $icon,
                'seq' => $seq,
                'role' => $roles,
            ])->save();
        }
    }

    public function down(): void
    {
        // Keep the stock page available if this migration is rolled back.
    }
};
