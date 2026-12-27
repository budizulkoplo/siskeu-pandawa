<?php

use App\Models\Item;
use App\Models\Location;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\User;
use App\Services\StockOpnameCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StockOpnameExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_rolls_opening_actual_forward_and_subtracts_period_invoice_usage(): void
    {
        $location = Location::create(['code' => 'WH-ROLL', 'name' => 'Gudang Roll']);
        $item = Item::create([
            'code' => 'ITEM-ROLL',
            'name' => 'Barang Roll',
            'unit' => 'pcs',
        ]);

        $this->createMovement($item->id, $location->id, 'opening_balance', 'in', 30, '2026-12-01 09:00:00');
        $this->createMovement($item->id, $location->id, 'invoice_usage', 'out', 2, '2026-11-25 09:00:00');
        $this->createMovement($item->id, $location->id, 'invoice_usage', 'out', 5, '2026-12-15 09:00:00');

        $december = StockOpname::create([
            'opname_no' => 'SO-ROLL-DEC',
            'location_id' => $location->id,
            'opname_date' => '2026-12-01',
            'status' => 'closed',
        ]);
        $decemberLine = StockOpnameItem::create([
            'stock_opname_id' => $december->id,
            'item_id' => $item->id,
            'actual_quantity' => 22,
        ]);
        app(StockOpnameCalculator::class)->refresh($december);
        $this->assertEquals(30, $decemberLine->fresh()->opening_quantity);
        $this->assertEquals(7, $decemberLine->fresh()->usage_quantity);
        $this->assertEquals(23, $decemberLine->fresh()->system_quantity);

        $this->createMovement($item->id, $location->id, 'delivery_in', 'in', 3, '2027-01-05 09:00:00');
        $this->createMovement($item->id, $location->id, 'invoice_usage', 'out', 5, '2027-01-07 09:00:00');
        $this->createMovement($item->id, $location->id, 'invoice_edit', 'in', 1, '2027-01-20 09:00:00');

        $january = StockOpname::create([
            'opname_no' => 'SO-ROLL-JAN',
            'location_id' => $location->id,
            'opname_date' => '2027-01-01',
            'status' => 'draft',
        ]);
        $januaryLine = StockOpnameItem::create([
            'stock_opname_id' => $january->id,
            'item_id' => $item->id,
        ]);
        app(StockOpnameCalculator::class)->refresh($january);

        $this->assertEquals(25, $januaryLine->fresh()->opening_quantity);
        $this->assertEquals(4, $januaryLine->fresh()->usage_quantity);
        $this->assertEquals(21, $januaryLine->fresh()->system_quantity);
    }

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
        $this->createMovement($item->id, $location->id, 'opening_balance', 'in', 8, '2026-12-01 09:00:00');
        $this->createMovement($item->id, $location->id, 'invoice_usage', 'out', 5, '2026-12-15 09:00:00');
        $opname = StockOpname::create([
            'opname_no' => 'SO-EXPORT-TEST',
            'location_id' => $location->id,
            'opname_date' => '2026-12-01',
            'status' => 'closed',
        ]);
        StockOpnameItem::create([
            'stock_opname_id' => $opname->id,
            'item_id' => $item->id,
            'opening_quantity' => 8,
            'usage_quantity' => 5,
            'system_quantity' => 3,
            'actual_quantity' => 5,
        ]);

        $this->actingAs($user)
            ->get(route('stock-opname.show', $opname))
            ->assertOk()
            ->assertSee('Stok Awal Konsi')
            ->assertSee('Pemakaian')
            ->assertSee('stockOpnameTable')
            ->assertSee('paging: false')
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
            $this->assertEquals(8, $sheet->getCell('F2')->getValue());
            $this->assertEquals(5, $sheet->getCell('G2')->getValue());
            $this->assertEquals(3, $sheet->getCell('H2')->getValue());
            $this->assertEquals(300, $sheet->getCell('I2')->getValue());
            $this->assertEquals(5, $sheet->getCell('J2')->getValue());
            $this->assertEquals(2, $sheet->getCell('K2')->getValue());
            $this->assertEquals(200, $sheet->getCell('L2')->getValue());
        } finally {
            unlink($path);
        }
    }

    private function createMovement(int $itemId, int $locationId, string $type, string $direction, float $quantity, string $createdAt): void
    {
        DB::table('inventory_movements')->insert([
            'item_id' => $itemId,
            'location_id' => $locationId,
            'movement_type' => $type,
            'direction' => $direction,
            'quantity' => $quantity,
            'unit_price' => 0,
            'balance_after' => 0,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }
}
