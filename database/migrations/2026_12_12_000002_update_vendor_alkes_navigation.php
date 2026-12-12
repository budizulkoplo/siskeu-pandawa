<?php

use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['Pembelian', 'Penjualan', 'Penerimaan', 'Surat Jalan'] as $name) {
            Menu::where('name', $name)->delete();
        }

        $transactions = Menu::where('name', 'TRANSAKSI')->first();
        $roles = 'superadmin;admin;keuangan;gudang';
        if ($transactions) {
            $items = [
                ['Pengeluaran', 'cash.out', 'bi bi-box-arrow-up', 21],
                ['Invoice', 'invoices.index', 'bi bi-receipt', 22],
                ['Kirim Barang', 'delivery.index', 'bi bi-truck', 23],
                ['Stok Opname', 'stock-opname.index', 'bi bi-card-checklist', 24],
            ];
            foreach ($items as [$name, $link, $icon, $seq]) {
                $menu = Menu::where('name', $name)->first() ?: new Menu(['name' => $name, 'role' => $roles]);
                $menu->fill(['link' => $link, 'icon' => $icon, 'seq' => $seq, 'parent_id' => $transactions->id, 'role' => $roles]);
                $menu->save();
            }
        }

        $master = Menu::where('name', 'MASTER')->first();
        if ($master) {
            foreach ([
                ['Dokter', 'master.doctor', 'bi bi-person-badge', 18],
                ['Pegawai', 'master.pegawai', 'bi bi-person-vcard', 19],
                ['Rekening', 'master.rekening', 'bi bi-bank', 20],
            ] as [$name, $link, $icon, $seq]) {
                $menu = Menu::where('name', $name)->first() ?: new Menu(['name' => $name, 'role' => $roles]);
                $menu->fill(['link' => $link, 'icon' => $icon, 'seq' => $seq, 'parent_id' => $master->id, 'role' => $roles]);
                $menu->save();
            }
        }
    }

    public function down(): void
    {
        // Menu configuration is retained on rollback.
    }
};
