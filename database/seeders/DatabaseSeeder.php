<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coa;
use App\Models\Customer;
use App\Models\ErpTransactionCode;
use App\Models\Location;
use App\Models\Menu;
use App\Models\Setting;
use App\Models\User;
use App\Models\Doctor;
use App\Models\FinancialAccount;
use App\Models\Item;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(StandardCoaSeeder::class);

        $admin = User::updateOrCreate(['username' => 'admin'], ['name' => 'Administrator Pandawa', 'email' => 'admin@pandawa.local', 'password' => 'password', 'status' => 'aktif']);
        $superadmin = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $admin->assignRole($superadmin);
        foreach ([['admin', 'Administrator'], ['keuangan', 'Keuangan'], ['gudang', 'Gudang']] as [$name]) Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        Setting::firstOrCreate([], ['nama_perusahaan' => 'PT Pandawa']);
        foreach ([['1000', 'Kas', 'asset'], ['1100', 'Bank', 'asset'], ['1200', 'Persediaan', 'asset'], ['4000', 'Pendapatan Penjualan', 'income'], ['5000', 'Harga Pokok Penjualan', 'expense']] as [$code, $name, $type]) Coa::firstOrCreate(['code' => $code], ['name' => $name, 'type' => $type]);
        foreach ([['RCV', 'Penerimaan Umum', 'in'], ['PAY', 'Pengeluaran Umum', 'out']] as [$code, $name, $direction]) ErpTransactionCode::firstOrCreate(['code' => $code], ['name' => $name, 'direction' => $direction]);
        Category::firstOrCreate(['code' => 'UMUM'], ['name' => 'Umum']);
        Location::firstOrCreate(['code' => 'UTAMA'], ['name' => 'Gudang Utama']);
        Customer::firstOrCreate(['code' => 'UMUM'], ['name' => 'Customer Umum', 'status' => 'aktif']);

        $alkesCategory = Category::firstOrCreate(['code' => 'ALKES'], ['name' => 'Alat Kesehatan']);

        $items = [
            ['KOD-CORT-18', 'Cortical Screw ST 3,5 mm - 18 mm', 'pcs', 157648.00, 157648.00],
            ['KOD-CORT-20', 'Cortical Screw ST 3,5 mm - 20 mm', 'pcs', 157648.00, 157648.00],
            ['KOD-CORT-22', 'Cortical Screw ST 3,5 mm - 22 mm', 'pcs', 157648.00, 157648.00],
            ['KOD-CORT-26', 'Cortical Screw ST 3,5 mm - 26 mm', 'pcs', 157648.00, 157648.00],
            ['KOD-CORT-28', 'Cortical Screw ST 3,5 mm - 28 mm', 'pcs', 151585.00, 151585.00],
            ['KOD-CANC-22', 'Cancellous Screw FT 3,5 mm - 22 mm', 'pcs', 1152041.00, 1152041.00],
            ['KOD-DCP-6H', 'Small DCP Plate 6 H', 'pcs', 1152041.00, 1152041.00],
            ['KOD-DCP-8H', 'Small DCP Plate 8 H', 'pcs', 1189795.00, 1189795.00],
        ];
        foreach ($items as [$code, $name, $unit, $price1, $price2]) {
            Item::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'category_id' => $alkesCategory->id,
                    'unit' => $unit,
                    'purchase_price' => 0,
                    'sale_price' => $price1,
                    'sale_price_2' => $price2,
                    'minimum_stock' => 0,
                    'is_active' => true,
                ]
            );
        }

        $rsLocation = Location::updateOrCreate(
            ['code' => 'RS-DIPONEGORO'],
            ['name' => 'Gudang RS Nasional Diponegoro', 'address' => 'Jl. Prof. Moeljono S., Tembalang, Kota Semarang, Jawa Tengah 50275', 'is_active' => true]
        );
        $rs = Customer::updateOrCreate(
            ['code' => 'RS-0001'],
            [
                'name' => 'RS Nasional Diponegoro',
                'category' => 'rumah_sakit',
                'location_id' => $rsLocation->id,
                'address' => 'Jl. Prof. Moeljono S., Tembalang, Kota Semarang, Jawa Tengah 50275',
                'phone' => null,
                'email' => null,
                'pic' => null,
                'status' => 'aktif',
                'notes' => null,
            ]
        );
        $rsLocation->update(['customer_id' => $rs->id]);

        Doctor::updateOrCreate(
            ['code' => 'DOK-0001'],
            [
                'customer_id' => $rs->id,
                'name' => 'dr. Roobin Sp. Ot',
                'specialty' => 'Orthopaedi',
                'phone' => null,
                'email' => null,
                'fee_percent' => 0,
                'is_active' => true,
            ]
        );

        $bankCoa = Coa::where('code', '1100')->first();
        FinancialAccount::updateOrCreate(
            ['code' => 'CIMB-NIAGA-SYARIAH'],
            [
                'name' => 'Bank CIMB Niaga Syariah',
                'bank_name' => 'Bank CIMB Niaga Syariah',
                'account_number' => '860024324800',
                'coa_id' => $bankCoa?->id,
                'opening_balance' => 0,
                'current_balance' => 0,
                'is_active' => true,
            ]
        );
        FinancialAccount::updateOrCreate(
            ['code' => 'MANDIRI'],
            [
                'name' => 'Bank Mandiri',
                'bank_name' => 'Bank Mandiri',
                'account_number' => '1360080250050',
                'coa_id' => $bankCoa?->id,
                'opening_balance' => 0,
                'current_balance' => 0,
                'is_active' => true,
            ]
        );
        $roles = 'superadmin;admin;keuangan;gudang';
        $ensureMenu = function (string $name, ?string $link, string $icon, int $seq, ?int $parentId = null) use ($roles): Menu {
            return Menu::updateOrCreate(
                ['name' => $name],
                ['link' => $link, 'icon' => $icon, 'role' => $roles, 'seq' => $seq, 'parent_id' => $parentId]
            );
        };

        $ensureMenu('Dashboard', 'dashboard', 'bi bi-speedometer2', 1);
        $master = $ensureMenu('MASTER', null, 'bi bi-folder2-open', 10);
        foreach ([
            ['User', 'master.users', 'bi bi-people'], ['COA', 'master.coa', 'bi bi-journal-text'],
            ['Kategori', 'master.kategori', 'bi bi-tags'], ['Lokasi', 'master.lokasi', 'bi bi-geo-alt'],
            ['Barang', 'master.barang', 'bi bi-boxes'], ['Supplier', 'master.supplier', 'bi bi-truck'],
            ['Customer', 'master.customer', 'bi bi-people-fill'],
        ] as $index => [$name, $link, $icon]) $ensureMenu($name, $link, $icon, 11 + $index, $master->id);

        $transactions = $ensureMenu('TRANSAKSI', null, 'bi bi-arrow-left-right', 20);
        $transactionMenus = [
            ['Pengeluaran', 'cash.out', 'bi bi-box-arrow-up'],
            ['Invoice', 'invoices.index', 'bi bi-receipt'],
            ['Reimbursement', 'reimbursements.index', 'bi bi-cash-coin'],
            ['Stok', 'reports.stock', 'bi bi-boxes'],
            ['Kirim Barang', 'delivery.index', 'bi bi-truck'],
            ['Stok Opname', 'stock-opname.index', 'bi bi-card-checklist'],
        ];
        $transactionMenuNames = array_column($transactionMenus, 0);
        Menu::where('parent_id', $transactions->id)
            ->whereNotIn('name', $transactionMenuNames)
            ->get()
            ->each
            ->delete();
        foreach ($transactionMenus as $index => [$name, $link, $icon]) {
            if ($name === 'Stok') {
                $stockMenu = Menu::firstOrNew(['name' => $name, 'parent_id' => $transactions->id]);
                $stockMenu->fill(['link' => $link, 'icon' => $icon, 'role' => $roles, 'seq' => 21 + $index])->save();
                continue;
            }
            $ensureMenu($name, $link, $icon, 21 + $index, $transactions->id);
        }

        $reports = $ensureMenu('LAPORAN', null, 'bi bi-bar-chart', 30);
        Menu::where('parent_id', $reports->id)
            ->whereIn('name', ['Stok', 'Laporan Stok'])
            ->get()
            ->each
            ->delete();
        foreach ([
            ['Kartu Stok', 'reports.movements', 'bi bi-arrow-left-right'],
            ['Arus Kas', 'reports.cashflow', 'bi bi-journal-text'], ['Log Perubahan', 'reports.logs', 'bi bi-clock-history'],
            ['Laba Rugi', 'reports.profit-loss', 'bi bi-graph-up'], ['Neraca', 'reports.balance-sheet', 'bi bi-bank'],
            ['Piutang', 'reports.receivables', 'bi bi-person-lines-fill'], ['Hutang', 'reports.payables', 'bi bi-receipt-cutoff'],
        ] as $index => [$name, $link, $icon]) $ensureMenu($name, $link, $icon, 31 + $index, $reports->id);

        $settings = $ensureMenu('SETTING', null, 'bi bi-gear', 40);
        foreach ([
            ['Role', 'settings.roles', 'bi bi-shield-lock'], ['Menu', 'settings.menus', 'bi bi-list-nested'],
            ['ERP Master', 'master.erp', 'bi bi-gear'],
            ['Config System', 'settings.company', 'bi bi-sliders'],
        ] as $index => [$name, $link, $icon]) $ensureMenu($name, $link, $icon, 41 + $index, $settings->id);
    }
}
