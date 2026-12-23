<?php

use App\Models\Item;
use App\Models\Location;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StockOpnameExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_shows_rupiah_values_and_exports_stock_opname_to_excel(): void
    {
        $user = User::create([
            'username' => 'opname-export-user',
            'name' => 'Opname Export User',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole(Role::findOrCreate('admin', 'web'));
        $location = Location::create(['code' => 'WH-TEST', 'name' => 'Gudang Test']);
        $item = Item::create([
            'code' => 'ITEM-TEST',
            'name' => 'Barang Test',
            'unit' => 'pcs',
            'purchase_price' => 100,
        ]);
        $opname = StockOpname::create([
            'opname_no' => 'SO-EXPORT-TEST',
            'location_id' => $location->id,
            'opname_date' => '2026-12-01',
            'status' => 'draft',
        ]);
        StockOpnameItem::create([
            'stock_opname_id' => $opname->id,
            'item_id' => $item->id,
            'system_quantity' => 3,
            'actual_quantity' => 5,
        ]);

        $this->actingAs($user)
            ->get(route('stock-opname.show', $opname))
            ->assertOk()
            ->assertSee('Nilai Stok Sistem')
            ->assertSee('Rp 300')
            ->assertSee('Nilai Selisih');

        $response = $this->get(route('stock-opname.export', $opname))->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('content-type')
        );

        $path = tempnam(sys_get_temp_dir(), 'stock-opname-export-');
        try {
            file_put_contents($path, $response->streamedContent());
            $sheet = IOFactory::load($path)->getActiveSheet();

            $this->assertSame('ITEM-TEST', $sheet->getCell('B2')->getValue());
            $this->assertEquals(3, $sheet->getCell('F2')->getValue());
            $this->assertEquals(300, $sheet->getCell('G2')->getValue());
            $this->assertEquals(5, $sheet->getCell('H2')->getValue());
            $this->assertEquals(2, $sheet->getCell('I2')->getValue());
            $this->assertEquals(200, $sheet->getCell('J2')->getValue());
        } finally {
            unlink($path);
        }
    }
}
