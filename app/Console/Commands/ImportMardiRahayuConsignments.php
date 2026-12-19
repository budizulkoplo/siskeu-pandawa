<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\Item;
use App\Models\Location;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class ImportMardiRahayuConsignments extends Command
{
    protected $signature = 'pandawa:import-mardi-rahayu
        {--directory= : Folder containing the Excel delivery notes}
        {--commit : Apply the import (without this option, only preview)}';

    protected $description = 'Preview or import the RS Mardi Rahayu consignment delivery notes as opening stock.';

    public function handle(): int
    {
        $directory = $this->option('directory') ?: public_path('konsinyasi');
        $files = collect(glob(rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'*.xlsx') ?: [])
            ->reject(fn (string $file) => str_starts_with(basename($file), '~$'))
            ->sort()
            ->values();

        if ($files->isEmpty()) {
            $this->error("Tidak ada file .xlsx untuk diimpor di {$directory}.");
            return self::FAILURE;
        }

        try {
            $documents = $files->map(fn (string $file) => $this->readDocument($file));
            $this->validateDocuments($documents->all());
            $catalog = $this->loadCatalog();
            $excelNames = $documents->flatMap(fn (array $document) => collect($document['items'])->pluck('name'))
                ->unique(fn (string $name) => $this->normalizeName($name))
                ->values();
            $ambiguousNames = $excelNames->filter(fn (string $name) => ($catalog[$this->normalizeName($name)] ?? null) === false);
            if ($ambiguousNames->isNotEmpty()) {
                throw new RuntimeException('Nama barang Excel cocok ke beberapa master, perlu mapping khusus: '.$ambiguousNames->implode(', '));
            }
            $missingItems = $excelNames->reject(fn (string $name) => ($catalog[$this->normalizeName($name)] ?? null) instanceof Item);

            $this->line('File: '.$documents->count());
            $this->line('Baris barang: '.$documents->sum(fn (array $document) => count($document['items'])));
            $this->line('Total kuantitas: '.number_format($documents->sum(fn (array $document) => collect($document['items'])->sum('quantity')), 3, ',', '.'));
            $this->line('Nama barang baru: '.$missingItems->count());
            $this->line('Customer tujuan: RS MARDI RAHAYU');
            $this->line('Gudang tujuan: Gudang RS MARDI RAHAYU');
            $this->line('Asal stok: saldo awal langsung (tanpa pengurangan Gudang Utama)');

            $existingOrders = $documents->filter(fn (array $document) => DeliveryOrder::withTrashed()->where('delivery_no', $document['delivery_no'])->exists());
            if ($existingOrders->isNotEmpty()) {
                $this->warn('Nomor surat jalan yang sudah ada akan dilewati: '.$existingOrders->pluck('delivery_no')->implode(', '));
            }

            if (! $this->option('commit')) {
                $this->info('Preview saja. Jalankan kembali dengan --commit untuk menyimpan data.');
                return self::SUCCESS;
            }

            if (! DB::getSchemaBuilder()->hasColumn('delivery_order_items', 'batch') || ! DB::getSchemaBuilder()->hasColumn('delivery_order_items', 'notes')) {
                throw new RuntimeException('Kolom batch dan notes belum tersedia. Jalankan php artisan migrate terlebih dahulu.');
            }

            DB::transaction(function () use ($documents, $catalog): void {
                [$customer, $location] = $this->ensureCustomerAndLocation();
                $category = Category::where('code', 'ALKES')->first();
                $createdItems = 0;
                $nextItemCode = 1;

                foreach ($documents as $document) {
                    foreach ($document['items'] as $line) {
                        $key = $this->normalizeName($line['name']);
                        if (isset($catalog[$key])) {
                            continue;
                        }

                        $code = $this->nextItemCode($nextItemCode++);
                        $item = Item::create([
                            'code' => $code,
                            'name' => $line['name'],
                            'category_id' => $category?->id,
                            'unit' => 'pcs',
                            'purchase_price' => 0,
                            'sale_price' => 0,
                            'is_active' => true,
                        ]);
                        $catalog[$key] = $item;
                        $createdItems++;
                    }
                }

                $this->line("Barang baru dibuat: {$createdItems}");
                $inventory = app(InventoryService::class);

                foreach ($documents as $document) {
                    if (DeliveryOrder::withTrashed()->where('delivery_no', $document['delivery_no'])->exists()) {
                        continue;
                    }

                    $order = DeliveryOrder::create([
                        'delivery_no' => $document['delivery_no'],
                        'invoice_id' => null,
                        'customer_id' => $customer->id,
                        'source_location_id' => null,
                        'destination_location_id' => $location->id,
                        'delivery_date' => $document['date'],
                        'shipping_address' => $customer->address,
                        'recipient_name' => $customer->name,
                        'status' => 'sent',
                        'notes' => 'Saldo awal stok konsinyasi dari Excel: '.$document['file'],
                        'created_by' => null,
                    ]);

                    foreach ($document['items'] as $line) {
                        $item = $catalog[$this->normalizeName($line['name'])];
                        $order->items()->create([
                            'item_id' => $item->id,
                            'description' => $line['name'],
                            'quantity' => $line['quantity'],
                            'unit' => $item->unit ?: 'pcs',
                            'batch' => $line['batch'] ?: null,
                            'notes' => $line['notes'] ?: null,
                        ]);

                        $movementNotes = 'Saldo awal konsinyasi dari '.$document['file'];
                        if ($line['batch'] !== '') {
                            $movementNotes .= '; batch/lot: '.$line['batch'];
                        }
                        if ($line['notes'] !== '') {
                            $movementNotes .= '; catatan Excel: '.$line['notes'];
                        }

                        $inventory->move([
                            'item_id' => $item->id,
                            'location_id' => $location->id,
                            'movement_type' => 'opening_balance',
                            'direction' => 'in',
                            'quantity' => $line['quantity'],
                            'unit_price' => 0,
                            'reference_type' => DeliveryOrder::class,
                            'reference_id' => $order->id,
                            'reference_no' => $order->delivery_no,
                            'notes' => $movementNotes,
                        ]);
                    }
                }
            });

            $this->info('Impor saldo awal RS Mardi Rahayu berhasil disimpan.');
            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }

    private function readDocument(string $file): array
    {
        $sheet = IOFactory::load($file)->getActiveSheet();
        $deliveryNo = trim((string) $sheet->getCell('D7')->getFormattedValue());
        $dateValue = trim((string) $sheet->getCell('D6')->getFormattedValue());
        if ($deliveryNo === '' || $dateValue === '') {
            throw new RuntimeException('Nomor surat jalan atau tanggal tidak ditemukan pada '.basename($file));
        }

        $items = [];
        for ($row = 1; $row <= $sheet->getHighestRow(); $row++) {
            if (mb_strtolower(trim((string) $sheet->getCell('A'.$row)->getFormattedValue())) !== 'nama barang') {
                continue;
            }

            for ($lineRow = $row + 1; $lineRow <= $sheet->getHighestRow(); $lineRow++) {
                $name = trim((string) $sheet->getCell('A'.$lineRow)->getFormattedValue());
                $quantity = $sheet->getCell('B'.$lineRow)->getCalculatedValue();
                if ($name === '' && ($quantity === null || $quantity === '')) {
                    continue;
                }
                if ($quantity === null || $quantity === '') {
                    continue;
                }
                if ($name === '' || ! is_numeric($quantity) || (float) $quantity <= 0) {
                    throw new RuntimeException('Baris barang tidak valid pada '.basename($file).':'.$lineRow);
                }

                $items[] = [
                    'name' => $name,
                    'quantity' => (float) $quantity,
                    'batch' => trim((string) $sheet->getCell('C'.$lineRow)->getFormattedValue()),
                    'notes' => trim((string) $sheet->getCell('E'.$lineRow)->getFormattedValue()),
                ];
            }
            break;
        }

        if ($items === []) {
            throw new RuntimeException('Tidak ada baris barang yang ditemukan pada '.basename($file));
        }

        return [
            'file' => basename($file),
            'delivery_no' => $deliveryNo,
            'date' => Carbon::parse($dateValue)->toDateString(),
            'items' => $items,
        ];
    }

    private function validateDocuments(array $documents): void
    {
        $numbers = [];
        foreach ($documents as $document) {
            if (isset($numbers[$document['delivery_no']])) {
                throw new RuntimeException('Nomor surat jalan duplikat di folder: '.$document['delivery_no']);
            }
            $numbers[$document['delivery_no']] = true;
        }
    }

    private function loadCatalog(): array
    {
        $catalog = [];
        foreach (Item::query()->get() as $item) {
            $key = $this->normalizeName($item->name);
            if (isset($catalog[$key])) {
                $catalog[$key] = false;
                continue;
            }
            $catalog[$key] = $item;
        }

        return $catalog;
    }

    private function ensureCustomerAndLocation(): array
    {
        $customer = Customer::withTrashed()->whereRaw('lower(name) = ?', ['rs mardi rahayu'])->first();
        if ($customer?->trashed()) {
            $customer->restore();
        }
        if (! $customer) {
            $customer = Customer::create([
                'code' => $this->nextCustomerCode(),
                'name' => 'RS MARDI RAHAYU',
                'category' => 'rumah_sakit',
                'status' => 'aktif',
                'notes' => 'Customer untuk data konsinyasi RS Mardi Rahayu.',
            ]);
        }

        $location = Location::withTrashed()->whereRaw('lower(name) = ?', ['gudang rs mardi rahayu'])->first();
        if ($location?->trashed()) {
            $location->restore();
        }
        if (! $location) {
            $location = Location::create([
                'code' => $this->nextLocationCode(),
                'name' => 'Gudang RS MARDI RAHAYU',
                'customer_id' => $customer->id,
                'is_active' => true,
            ]);
        } elseif ($location->customer_id && (int) $location->customer_id !== (int) $customer->id) {
            throw new RuntimeException('Gudang RS Mardi Rahayu yang sudah ada terhubung ke customer lain.');
        } else {
            $location->update(['customer_id' => $customer->id, 'is_active' => true]);
        }

        if ($customer->location_id && (int) $customer->location_id !== (int) $location->id) {
            throw new RuntimeException('Customer RS Mardi Rahayu sudah terhubung ke lokasi lain.');
        }
        $customer->update(['location_id' => $location->id, 'status' => 'aktif']);

        return [$customer, $location];
    }

    private function nextCustomerCode(): string
    {
        $next = Customer::withTrashed()->where('category', 'rumah_sakit')->pluck('code')
            ->map(fn ($code) => preg_match('/^RS-(\d+)$/', (string) $code, $matches) ? (int) $matches[1] : 0)
            ->max() + 1;

        return 'RS-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function nextLocationCode(): string
    {
        $code = 'RS-MARDI-RAHAYU';
        if (! Location::withTrashed()->where('code', $code)->exists()) {
            return $code;
        }

        $suffix = 2;
        while (Location::withTrashed()->where('code', $code.'-'.$suffix)->exists()) {
            $suffix++;
        }

        return $code.'-'.$suffix;
    }

    private function nextItemCode(int $sequence): string
    {
        $code = 'MIG-MR-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
        while (Item::withTrashed()->where('code', $code)->exists()) {
            $sequence++;
            $code = 'MIG-MR-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    private function normalizeName(string $name): string
    {
        return preg_replace('/[^a-z0-9]+/', '', mb_strtolower(trim($name)));
    }
}
