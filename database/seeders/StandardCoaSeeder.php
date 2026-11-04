<?php

namespace Database\Seeders;

use App\Models\Coa;
use Illuminate\Database\Seeder;

class StandardCoaSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['100', 'ASET', 'asset', null],
            ['200', 'KEWAJIBAN', 'liability', null],
            ['300', 'EKUITAS', 'equity', null],
            ['400', 'PENDAPATAN', 'income', null],
            ['500', 'BEBAN DAN HARGA POKOK', 'expense', null],

            ['1000', 'Kas', 'asset', '100'],
            ['1100', 'Bank', 'asset', '100'],
            ['1200', 'Persediaan', 'asset', '100'],
            ['1300', 'Piutang Usaha', 'asset', '100'],
            ['1310', 'Cadangan Kerugian Piutang', 'asset', '100'],
            ['1400', 'Perlengkapan', 'asset', '100'],
            ['1500', 'Uang Muka dan Biaya Dibayar di Muka', 'asset', '100'],
            ['1600', 'Aset Tetap', 'asset', '100'],
            ['1610', 'Tanah', 'asset', '1600'],
            ['1620', 'Bangunan', 'asset', '1600'],
            ['1630', 'Peralatan dan Kendaraan', 'asset', '1600'],
            ['1640', 'Akumulasi Penyusutan Aset Tetap', 'asset', '1600'],

            ['2000', 'Utang Usaha', 'liability', '200'],
            ['2100', 'Utang Bank', 'liability', '200'],
            ['2200', 'Utang Pajak', 'liability', '200'],
            ['2300', 'Beban yang Masih Harus Dibayar', 'liability', '200'],
            ['2400', 'Pendapatan Diterima di Muka', 'liability', '200'],

            ['3000', 'Modal Disetor', 'equity', '300'],
            ['3100', 'Laba Ditahan', 'equity', '300'],
            ['3200', 'Laba/Rugi Tahun Berjalan', 'equity', '300'],
            ['3300', 'Prive atau Dividen', 'equity', '300'],

            ['4000', 'Pendapatan Penjualan', 'income', '400'],
            ['4100', 'Pendapatan Jasa', 'income', '400'],
            ['4200', 'Retur dan Potongan Penjualan', 'income', '400'],
            ['4300', 'Pendapatan Lain-lain', 'income', '400'],

            ['5000', 'Harga Pokok Penjualan', 'expense', '500'],
            ['5100', 'Beban Gaji dan Tunjangan', 'expense', '500'],
            ['5200', 'Beban Sewa', 'expense', '500'],
            ['5300', 'Beban Listrik, Air, dan Internet', 'expense', '500'],
            ['5400', 'Beban Penyusutan', 'expense', '500'],
            ['5500', 'Beban Administrasi dan Bank', 'expense', '500'],
            ['5600', 'Beban Pemasaran', 'expense', '500'],
            ['5700', 'Beban Perlengkapan', 'expense', '500'],
            ['5800', 'Beban Pajak', 'expense', '500'],
        ];

        foreach ($accounts as [$code, $name, $type, $parentCode]) {
            $parent = $parentCode ? Coa::query()->where('code', $parentCode)->firstOrFail() : null;
            $account = Coa::query()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'type' => $type,
                    'parent_id' => $parent?->id,
                    'level' => $parent ? $parent->level + 1 : 1,
                ],
            );

            if ($parentCode) {
                $account->forceFill([
                    'parent_id' => $parent->id,
                    'level' => $parent->level + 1,
                ])->save();
            }
        }
    }
}
