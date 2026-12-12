<?php

use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $transactions = Menu::where('name', 'TRANSAKSI')->first();
        if (! $transactions) {
            return;
        }

        $roles = 'superadmin;admin;keuangan;gudang';
        $items = [
            ['Pengeluaran', 'cash.out', 'bi bi-box-arrow-up', 21],
            ['Invoice', 'invoices.index', 'bi bi-receipt', 22],
            ['Kirim Barang', 'delivery.index', 'bi bi-truck', 23],
            ['Stok Opname', 'stock-opname.index', 'bi bi-card-checklist', 24],
        ];
        $names = array_column($items, 0);

        Menu::where('parent_id', $transactions->id)
            ->whereNotIn('name', $names)
            ->get()
            ->each
            ->delete();

        foreach ($items as [$name, $link, $icon, $seq]) {
            $menu = Menu::where('parent_id', $transactions->id)
                ->where('name', $name)
                ->orderBy('id')
                ->first();

            if (! $menu) {
                $menu = new Menu(['name' => $name]);
            }

            $menu->fill([
                'link' => $link,
                'icon' => $icon,
                'seq' => $seq,
                'parent_id' => $transactions->id,
                'role' => $roles,
            ])->save();
        }
    }

    public function down(): void
    {
        // Keep the corrected transaction menu when rolling back.
    }
};
