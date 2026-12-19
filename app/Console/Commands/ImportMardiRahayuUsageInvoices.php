<?php

namespace App\Console\Commands;

use App\Models\AccountReceivable;
use App\Models\Customer;
use App\Models\Doctor;
use App\Models\FinancialAccount;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\ItemStock;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class ImportMardiRahayuUsageInvoices extends Command
{
    protected $signature = 'pandawa:import-mardi-usage-invoices
        {--file= : Excel file to import}
        {--date= : Invoice date override (YYYY-MM-DD)}
        {--commit : Apply the migration}';

    protected $description = 'Preview or import patient usage invoices from Pemakaian.xlsx for RS Mardi Rahayu.';

    public function handle(): int
    {
        $file = $this->option('file') ?: public_path('Pemakaian.xlsx');
        if (! is_file($file)) {
            $this->error("File tidak ditemukan: {$file}");
            return self::FAILURE;
        }

        try {
            $workbook = IOFactory::load($file);
            $sheet = $workbook->getSheetByName('MARDI RAHAYU') ?: $workbook->getActiveSheet();
            $date = $this->option('date')
                ? Carbon::parse($this->option('date'))->toDateString()
                : Carbon::createFromTimestampUTC((int) $workbook->getProperties()->getCreated())
                    ->setTimezone(config('app.timezone'))
                    ->toDateString();

            $groups = $this->readGroups($sheet);
            $customer = Customer::whereRaw('lower(name) = ?', ['rs mardi rahayu'])->first();
            if (! $customer || ! $customer->location_id) {
                throw new RuntimeException('Customer atau gudang RS Mardi Rahayu belum tersedia.');
            }

            $catalog = Item::query()->get()->groupBy(fn (Item $item) => $this->normalize($item->name));
            $stocks = ItemStock::where('location_id', $customer->location_id)->get()->keyBy('item_id');
            $known = [];
            foreach ($groups as &$group) {
                $group['import_key'] = $this->importKey($group['row']);
                $group['already_imported'] = Invoice::withTrashed()->where('notes', 'like', $group['import_key'].'%')->exists();
                foreach ($group['items'] as &$line) {
                    $item = $this->resolveItem($line['name'], $catalog, $stocks);
                    if (! $item) {
                        throw new RuntimeException('Barang belum dapat dipetakan dengan aman: '.$line['name'].' (baris '.$line['row'].')');
                    }
                    $line['item_id'] = $item->id;
                    $line['item_name'] = $item->name;
                    $line['unit'] = $item->unit ?: 'pcs';
                    if (! $group['already_imported']) {
                        $known[$item->id] ??= ['item' => $item, 'quantity' => 0.0];
                        $known[$item->id]['quantity'] += $line['quantity'];
                    }
                }
                unset($line);
            }
            unset($group);

            $openingAdjustments = [];
            foreach ($known as $itemId => $demand) {
                $available = (float) ($stocks[$itemId]->quantity ?? 0);
                if ($available < $demand['quantity']) {
                    $openingAdjustments[] = [
                        'item' => $demand['item'],
                        'quantity' => round($demand['quantity'] - $available, 3),
                        'available' => $available,
                        'needed' => $demand['quantity'],
                    ];
                }
            }

            $newGroups = collect($groups)->reject(fn (array $group) => $group['already_imported']);
            $this->line('Pasien/invoice: '.$newGroups->count().' baru, '.($groups ? count($groups) - $newGroups->count() : 0).' sudah diimpor');
            $this->line('Baris barang baru: '.$newGroups->sum(fn (array $group) => count($group['items'])));
            $this->line('Jumlah barang baru: '.number_format($newGroups->sum(fn (array $group) => collect($group['items'])->sum('quantity')), 3, ',', '.'));
            $this->line('Tanggal invoice: '.$date);
            $this->line('Status: lunas; saldo rekening tidak diubah');
            $this->line('BPJS: '.collect($groups)->where('is_bpjs', true)->count().' invoice');
            $this->line('Baris saldo awal yang perlu ditambahkan: '.count($openingAdjustments));
            $this->line('Jumlah saldo awal tambahan: '.number_format(array_sum(array_column($openingAdjustments, 'quantity')), 3, ',', '.'));
            foreach ($openingAdjustments as $adjustment) {
                $this->line('  '.$adjustment['item']->name.': stok '.$adjustment['available'].' → kebutuhan '.$adjustment['needed'].' (tambah '.$adjustment['quantity'].')');
            }

            if (! $this->option('commit')) {
                $this->info('Preview saja. Jalankan kembali dengan --commit untuk menyimpan invoice dan mutasi stok.');
                return self::SUCCESS;
            }

            DB::transaction(function () use ($groups, $openingAdjustments, $customer, $date): void {
                $inventory = app(InventoryService::class);
                $doctors = $this->ensureDoctors($groups, $customer);
                foreach ($openingAdjustments as $adjustment) {
                    $inventory->move([
                        'item_id' => $adjustment['item']->id,
                        'location_id' => $customer->location_id,
                        'movement_type' => 'opening_balance',
                        'direction' => 'in',
                        'quantity' => $adjustment['quantity'],
                        'unit_price' => 0,
                        'reference_type' => null,
                        'reference_id' => null,
                        'reference_no' => 'OPEN-MR-'.str_replace('-', '', $date),
                        'notes' => 'Saldo awal tambahan untuk migrasi invoice Pemakaian.xlsx, sesuai arahan pengguna.',
                    ]);
                }

                foreach ($groups as $group) {
                    if ($group['already_imported']) {
                        $invoice = Invoice::withTrashed()->where('notes', 'like', $group['import_key'].'%')->first();
                        if ($invoice && ! $invoice->trashed()) {
                            $doctor = $doctors[$group['doctor_name']];
                            $invoice->update([
                                'doctor_id' => $doctor->id,
                                'doctor_fee_percent' => 10,
                                'doctor_fee_amount' => $group['doctor_fee_amount'],
                                'terbilang' => $this->terbilang((float) $invoice->grand_total),
                            ]);
                        }
                        continue;
                    }

                    $subtotal = round(array_sum(array_column($group['items'], 'net_total')), 2);
                    $invoiceTax = round($group['gross_invoice'] - $subtotal, 2);
                    $grandTotal = round($subtotal + $invoiceTax, 2);
                    $notes = $group['import_key'];
                    if ($group['doctor'] !== '') {
                        $notes .= ' | Dokter dari Excel: '.$group['doctor'];
                    }
                    if ($group['source_note'] !== '') {
                        $notes .= ' | Keterangan Excel: '.$group['source_note'];
                    }
                    if (collect($group['items'])->contains(fn (array $line) => mb_strtolower(trim($line['name'])) === 'schanz screw')) {
                        $notes .= ' | Pemetaan SCHANZ SCREW ke ukuran 150 mm mengikuti surat jalan konsinyasi 19 Mei yang mencatat 4 unit dipakai.';
                    }

                    $invoice = Invoice::create([
                        'invoice_no' => $this->reserveInvoiceNumber($date),
                        'invoice_date' => $date,
                        'due_date' => null,
                        'customer_id' => $customer->id,
                        'patient_name' => $group['patient_name'],
                        'guarantor' => $group['is_bpjs'] ? 'bpjs' : 'jasaraharja',
                        'doctor_id' => $doctors[$group['doctor_name']]->id,
                        'location_id' => $customer->location_id,
                        'financial_account_id' => null,
                        'subtotal' => $subtotal,
                        'discount' => 0,
                        'tax' => $invoiceTax,
                        'grand_total' => $grandTotal,
                        'paid_total' => $grandTotal,
                        'payment_term' => null,
                        'payment_method' => 'cash',
                        'doctor_fee_percent' => 10,
                        'doctor_fee_amount' => $group['doctor_fee_amount'],
                        'status' => 'paid',
                        'notes' => $notes,
                        'terbilang' => $this->terbilang($grandTotal),
                        'created_by' => null,
                    ]);

                    foreach ($group['items'] as $line) {
                        $discount = round($line['gross_total'] - $line['net_total'], 2);
                        $description = mb_strtolower(trim($line['name'])) === 'schanz screw'
                            ? $line['item_name'].' (nama di Excel: '.$line['name'].')'
                            : $line['name'];
                        $invoice->items()->create([
                            'item_id' => $line['item_id'],
                            'description' => $description,
                            'batch_no' => null,
                            'quantity' => $line['quantity'],
                            'unit' => $line['unit'],
                            'unit_price' => $line['unit_price'],
                            'discount' => max(0, $discount),
                            'tax' => 0,
                            'total' => $line['net_total'],
                        ]);

                        $inventory->move([
                            'item_id' => $line['item_id'],
                            'location_id' => $customer->location_id,
                            'movement_type' => 'invoice_usage',
                            'direction' => 'out',
                            'quantity' => $line['quantity'],
                            'unit_price' => $line['unit_price'],
                            'reference_type' => Invoice::class,
                            'reference_id' => $invoice->id,
                            'reference_no' => $invoice->invoice_no,
                            'notes' => 'Pemakaian invoice dari Pemakaian.xlsx, baris '.$line['row'].'.',
                        ]);
                    }

                    AccountReceivable::create([
                        'invoice_id' => $invoice->id,
                        'customer_id' => $customer->id,
                        'amount' => $grandTotal,
                        'paid_amount' => $grandTotal,
                        'due_date' => null,
                        'status' => 'paid',
                    ]);

                    InvoicePayment::create([
                        'invoice_id' => $invoice->id,
                        'payment_date' => $date,
                        'amount' => $grandTotal,
                        'method' => 'cash',
                        'financial_account_id' => null,
                        'reference_no' => $invoice->invoice_no,
                        'notes' => 'Migrasi awal: invoice dianggap lunas; saldo rekening tidak disesuaikan sesuai arahan pengguna.',
                        'created_by' => null,
                    ]);
                }
            });

            $this->info('Impor invoice Pemakaian.xlsx selesai.');
            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }

    private function readGroups($sheet): array
    {
        $groups = [];
        $current = null;
        for ($row = 1; $row <= $sheet->getHighestRow(); $row++) {
            $patientLabel = trim((string) $sheet->getCell('B'.$row)->getFormattedValue());
            if ($patientLabel !== '') {
                $parts = preg_split('/\s*-\s*(?=dr\.?)/i', $patientLabel, 2);
                $patient = trim($parts[0] ?? $patientLabel);
                $patient = preg_replace('/^\d+\s*[.)]\s*/u', '', $patient);
                preg_match('/\(\s*BPJS[^)]*\)/i', $patient, $bpjsNote);
                $sourceNote = trim($bpjsNote[0] ?? '');
                $patient = trim(preg_replace('/\s*\(\s*BPJS[^)]*\)/i', '', $patient));
                $doctor = trim($parts[1] ?? '');
                $doctorName = $this->canonicalDoctorName($doctor);
                $color = strtoupper((string) $sheet->getStyle('B'.$row)->getFill()->getStartColor()->getARGB());
                $current = count($groups);
                $groups[$current] = [
                    'row' => $row,
                    'patient_name' => mb_substr($patient, 0, 150),
                    'doctor' => $doctor,
                    'doctor_name' => $doctorName,
                    'doctor_fee_amount' => $this->number($sheet->getCell('N'.$row)->getCalculatedValue()),
                    'source_note' => $sourceNote,
                    'is_bpjs' => str_contains(strtoupper($patientLabel), 'BPJS') || in_array($color, ['FFFFFF00', 'FFFF00'], true),
                    'gross_invoice' => $this->number($sheet->getCell('I'.$row)->getCalculatedValue()),
                    'items' => [],
                ];
            }

            $name = trim((string) $sheet->getCell('C'.$row)->getFormattedValue());
            $quantity = $sheet->getCell('D'.$row)->getCalculatedValue();
            if ($current === null || $name === '' || ! is_numeric($quantity) || (float) $quantity <= 0) {
                continue;
            }

            $unitPrice = $this->number($sheet->getCell('E'.$row)->getCalculatedValue());
            $grossTotal = $this->number($sheet->getCell('F'.$row)->getCalculatedValue());
            $netValue = $sheet->getCell('G'.$row)->getCalculatedValue();
            $netTotal = is_numeric($netValue) ? $this->number($netValue) : $grossTotal;
            if ($unitPrice < 0 || $grossTotal < 0 || $netTotal < 0) {
                throw new RuntimeException('Harga/total barang tidak valid di baris '.$row.'.');
            }

            $groups[$current]['items'][] = [
                'row' => $row,
                'name' => $name,
                'quantity' => (float) $quantity,
                'unit_price' => $unitPrice,
                'gross_total' => $grossTotal,
                'net_total' => $netTotal,
            ];
        }

        $groups = array_values(array_filter($groups, fn (array $group) => $group['items'] !== []));
        if ($groups === []) {
            throw new RuntimeException('Tidak ditemukan kelompok invoice dan baris barang di worksheet.');
        }

        foreach ($groups as $group) {
            if ($group['gross_invoice'] <= 0) {
                throw new RuntimeException('Total invoice tidak ditemukan di baris '.$group['row'].'.');
            }
            if ($group['doctor_name'] === '') {
                throw new RuntimeException('Nama dokter tidak ditemukan di baris '.$group['row'].'.');
            }
        }

        return $groups;
    }

    private function resolveItem(string $name, $catalog, $stocks): ?Item
    {
        $rawKey = $this->normalize($name);
        $aliases = [];
        $canonical = mb_strtolower(trim($name));
        $genericSchanz = preg_match('/^schanz\s+screw$/i', $canonical) === 1;

        $canonical = preg_replace('/^indotek\s+/i', '', $canonical);
        $canonical = str_ireplace(['i/3', 'calvicula', 'ccortical', 'kirshner wire', 'kirschner wire', 'small t-plate'], ['1/3', 'clavicle', 'cortical', 'k wire', 'k wire', 'small t plate'], $canonical);
        $canonical = str_replace(',', '.', $canonical);
        $canonical = preg_replace('/^cortical screw\s*(\d+\.\d+)\s*(?:mm\s*)?(?:st|self\s*tapping)\s*(\d+)\s*(?:mm)?\s*l?$/i', 'Cortical Screw $1mm Self Tapping - $2 mm', $canonical);
        $canonical = preg_replace('/^cancellous screw\s*(\d+\.\d+)\s*(?:mm\s*)?(?:ft|full\s*thread)\s*(?:l\s*)?(\d+)\s*(?:mm)?\s*l?$/i', 'Cancellous Screw $1mm (Full Thread) - $2 mm', $canonical);
        $canonical = preg_replace('/^cancellous screw\s*4\.0\s*(?:mm\s*)?full thread\s*5\.0$/i', 'Cancellous Screw 4.0mm (Full Thread) - 50 mm', $canonical);
        $canonical = preg_replace('/^1\/3 tubular plate\s*(\d+)\s*h$/i', '1/3 TUBULAR PLATE $1 H', $canonical);
        $canonical = preg_replace('/^small dcp\s*(\d+)\s*h$/i', 'SMALL DCP PLATE $1 H', $canonical);
        $canonical = preg_replace('/^plate broad dcp\s*(\d+)\s*h$/i', 'BROAD DCP PLATE $1 H', $canonical);
        $canonical = preg_replace('/^acetabular reconstruction plat\s*(\d+)\s*h$/i', 'ACETABULAR RECONSTRUCTION PLATE 3.5mm $1 H', $canonical);
        $canonical = preg_replace('/^external fixator$/i', 'EXTERNAL FIXATOR 6 PIN', $canonical);
        $canonical = preg_replace('/^clavicle s plate\s*8\s*h right$/i', 'CLAVICLE S PLATE Right 8 H', $canonical);
        $canonical = preg_replace('/^k wire\s*(\d+\.\d+)\s*x\s*\d+\s*mm$/i', 'K WIRE $1 mm', $canonical);
        $canonical = preg_replace('/^k wire\s*(\d+\.\d+)$/i', 'K WIRE $1 mm', $canonical);
        $canonical = preg_replace('/\s+/u', ' ', trim($canonical));
        $canonicalKey = $this->normalize($canonical);
        $aliases = $genericSchanz
            ? [$this->normalize('SCHANZ SCREW 5.0mm - 150 mm'), $rawKey]
            : (preg_match('/^indotek\s+clavicle s plate left\/right/i', $name)
                ? [$rawKey, $canonicalKey]
                : [$canonicalKey, $rawKey]);

        foreach (array_unique($aliases) as $key) {
            $candidates = $catalog->get($key, collect());
            if ($candidates->isEmpty()) {
                continue;
            }

            return $candidates->sortByDesc(fn (Item $item) => (float) ($stocks[$item->id]->quantity ?? 0))->first();
        }

        return null;
    }

    private function reserveInvoiceNumber(string $invoiceDate): string
    {
        $date = Carbon::parse($invoiceDate);
        $year = (int) $date->format('Y');
        $month = (int) $date->format('n');
        $existingCount = Invoice::withTrashed()->whereYear('invoice_date', $year)->whereMonth('invoice_date', $month)->count();

        DB::table('invoice_sequences')->insertOrIgnore([
            'year' => $year,
            'month' => $month,
            'next_number' => $existingCount + 1,
        ]);
        $sequence = DB::table('invoice_sequences')->where('year', $year)->where('month', $month)->lockForUpdate()->first();
        if (! $sequence) {
            throw new RuntimeException('Nomor invoice tidak dapat dialokasikan.');
        }

        DB::table('invoice_sequences')->where('year', $year)->where('month', $month)->update(['next_number' => $sequence->next_number + 1]);
        $romanMonths = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];

        return str_pad((string) $sequence->next_number, 4, '0', STR_PAD_LEFT).'/PMP-INV/'.$romanMonths[$month].'/'.$year;
    }

    private function ensureDoctors(array $groups, Customer $customer): array
    {
        $doctors = [];
        $names = collect($groups)->pluck('doctor_name')->filter()->unique()->values();
        foreach ($names as $name) {
            $doctor = Doctor::withTrashed()
                ->where('customer_id', $customer->id)
                ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
                ->first();

            if ($doctor?->trashed()) {
                $doctor->restore();
            }
            if (! $doctor) {
                $doctor = Doctor::create([
                    'customer_id' => $customer->id,
                    'code' => $this->nextDoctorCode(),
                    'name' => $name,
                    'fee_percent' => 10,
                    'is_active' => true,
                ]);
            } else {
                $doctor->update(['fee_percent' => 10, 'is_active' => true]);
            }

            $doctors[$name] = $doctor;
        }

        return $doctors;
    }

    private function canonicalDoctorName(string $name): string
    {
        $name = trim(preg_replace('/^dr\.?\s*/i', '', $name));
        $name = preg_replace('/\s+\d+\s*$/', '', $name);
        if (stripos($name, 'radinal') !== false) return 'dr. Radinal';
        if (stripos($name, 'kristina') !== false) return 'dr. Kristina';
        if (stripos($name, 'i gedhe') !== false) return 'dr. I Gedhe';

        return $name !== '' ? 'dr. '.mb_convert_case($name, MB_CASE_TITLE, 'UTF-8') : '';
    }

    private function nextDoctorCode(): string
    {
        $next = 1;
        foreach (Doctor::withTrashed()->pluck('code') as $code) {
            if (preg_match('/^DOK-(\d+)$/', (string) $code, $matches)) {
                $next = max($next, (int) $matches[1] + 1);
            }
        }

        return 'DOK-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function importKey(int $row): string
    {
        return 'Migrasi Pemakaian.xlsx baris-pasien:'.$row;
    }

    private function normalize(string $value): string
    {
        return preg_replace('/[^a-z0-9]+/', '', mb_strtolower(trim($value)));
    }

    private function number(mixed $value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }

        $cleaned = preg_replace('/[^0-9,.-]/u', '', (string) $value);
        if (str_contains($cleaned, ',') && ! str_contains($cleaned, '.')) {
            $cleaned = str_replace(',', '.', $cleaned);
        } else {
            $cleaned = str_replace(',', '', $cleaned);
        }

        return is_numeric($cleaned) ? (float) $cleaned : 0.0;
    }

    private function terbilang(float $number): string
    {
        $words = ['nol', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if ($number < 12) return $words[(int) $number];
        if ($number < 20) return $this->terbilang($number - 10).' belas';
        if ($number < 100) return $this->terbilang(floor($number / 10)).' puluh '.$this->terbilang(fmod($number, 10));
        if ($number < 200) return 'seratus '.$this->terbilang($number - 100);
        if ($number < 1000) return $this->terbilang(floor($number / 100)).' ratus '.$this->terbilang(fmod($number, 100));
        if ($number < 2000) return 'seribu '.$this->terbilang($number - 1000);
        if ($number < 1000000) return $this->terbilang(floor($number / 1000)).' ribu '.$this->terbilang(fmod($number, 1000));
        if ($number < 1000000000) return $this->terbilang(floor($number / 1000000)).' juta '.$this->terbilang(fmod($number, 1000000));

        return number_format($number, 0, ',', '.').' rupiah';
    }
}
