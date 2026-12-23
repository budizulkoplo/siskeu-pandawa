<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MasterBarangExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_barang_page_offers_excel_download_with_master_data(): void
    {
        $user = User::create([
            'username' => 'master-export-user',
            'name' => 'Master Export User',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        Item::create([
            'code' => 'ITEM-001',
            'name' => '=2+2',
            'unit' => 'pcs',
            'purchase_price' => 100,
            'sale_price' => 150,
            'sale_price_2' => 175,
            'minimum_stock' => 3,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('master.barang'))
            ->assertOk()
            ->assertSee(route('master.barang.export'));

        $response = $this->get(route('master.barang.export'))->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('content-type')
        );

        $path = tempnam(sys_get_temp_dir(), 'master-barang-export-');
        try {
            file_put_contents($path, $response->streamedContent());
            $sheet = IOFactory::load($path)->getActiveSheet();

            $this->assertSame('ITEM-001', $sheet->getCell('B2')->getValue());
            $this->assertSame('=2+2', $sheet->getCell('C2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C2')->getDataType());
            $this->assertEquals(100, $sheet->getCell('G2')->getValue());
            $this->assertEquals(150, $sheet->getCell('H2')->getValue());
            $this->assertEquals(175, $sheet->getCell('I2')->getValue());
            $this->assertEquals(3, $sheet->getCell('J2')->getValue());
            $this->assertSame('Aktif', $sheet->getCell('K2')->getValue());
        } finally {
            unlink($path);
        }
    }
}
