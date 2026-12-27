<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Services\InventoryService;
use App\Services\StockOpnameCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StockOpnameController extends Controller
{
    public function index(Request $request)
    {
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);
        abort_unless($month >= 1 && $month <= 12 && $year >= 2000 && $year <= 2100, 404);
        $opnames = StockOpname::with('location')
            ->whereYear('opname_date', $year)
            ->whereMonth('opname_date', $month)
            ->orderBy('location_id')
            ->get();
        $existingLocationIds = $opnames->pluck('location_id')->all();
        $availableLocations = $locations->whereNotIn('id', $existingLocationIds);

        return view('stock-opname.index', compact('availableLocations', 'opnames', 'month', 'year'));
    }

    public function store(Request $request, StockOpnameCalculator $calculator)
    {
        $validated = $request->validate([
            'location_id' => 'required|exists:locations,id',
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer|between:2000,2100',
        ]);

        $opname = DB::transaction(function () use ($validated) {
            $periodDate = sprintf('%04d-%02d-01', $validated['year'], $validated['month']);
            $existing = StockOpname::where('location_id', $validated['location_id'])
                ->whereYear('opname_date', $validated['year'])
                ->whereMonth('opname_date', $validated['month'])
                ->first();
            if ($existing) return $existing;

            $opname = StockOpname::create([
                'opname_no' => 'SO-' . now()->format('YmdHis'),
                'location_id' => $validated['location_id'],
                'opname_date' => $periodDate,
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);
            $items = Item::whereIn('id', $this->trackedItemIds($opname->location_id))
                ->orderBy('name')
                ->get();
            foreach ($items as $item) {
                StockOpnameItem::create([
                    'stock_opname_id' => $opname->id,
                    'item_id' => $item->id,
                    'opening_quantity' => 0,
                    'usage_quantity' => 0,
                    'system_quantity' => 0,
                    'actual_quantity' => null,
                ]);
            }
            return $opname;
        });
        $this->refreshIfNeeded($opname, $calculator);

        return redirect()->route('stock-opname.show', $opname)->with('success', 'Stok opname gudang untuk periode tersebut siap diinput.');
    }

    public function show(StockOpname $stockOpname, StockOpnameCalculator $calculator)
    {
        $this->refreshIfNeeded($stockOpname, $calculator);
        $visibleItemIds = $this->visibleItemIds($stockOpname);
        $stockOpname->load([
            'location',
            'items' => fn ($query) => $query->whereIn('item_id', $visibleItemIds)->with('item')->orderBy('item_id'),
        ]);
        return view('stock-opname.show', compact('stockOpname'));
    }

    public function export(StockOpname $stockOpname, StockOpnameCalculator $calculator)
    {
        $this->refreshIfNeeded($stockOpname, $calculator);
        $visibleItemIds = $this->visibleItemIds($stockOpname);
        $stockOpname->load([
            'location',
            'items' => fn ($query) => $query->whereIn('item_id', $visibleItemIds)->with('item')->orderBy('item_id'),
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Stok Opname');
        $sheet->fromArray([
            ['No.', 'Kode Barang', 'Barang', 'Satuan', 'Harga Beli (Rp)', 'Stok Awal Konsi', 'Pemakaian', 'Stok Sistem', 'Nilai Stok Sistem (Rp)', 'Actual Stok', 'Selisih', 'Nilai Selisih (Rp)'],
        ], null, 'A1');

        $rows = [];
        foreach ($stockOpname->items as $index => $line) {
            $unitPrice = (float) ($line->item?->purchase_price ?? 0);
            $difference = $line->actual_quantity === null
                ? null
                : (float) $line->actual_quantity - (float) $line->system_quantity;
            $rows[] = [
                $index + 1,
                null,
                null,
                null,
                $unitPrice,
                (float) $line->opening_quantity,
                (float) $line->usage_quantity,
                (float) $line->system_quantity,
                (float) $line->system_quantity * $unitPrice,
                $line->actual_quantity === null ? null : (float) $line->actual_quantity,
                $difference,
                $difference === null ? null : $difference * $unitPrice,
            ];
        }
        if ($rows !== []) {
            $sheet->fromArray($rows, null, 'A2');
            foreach ($stockOpname->items as $index => $line) {
                $row = $index + 2;
                $sheet->setCellValueExplicit('B'.$row, (string) ($line->item?->code ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('C'.$row, (string) ($line->item?->name ?? 'Barang tidak tersedia'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('D'.$row, (string) ($line->item?->unit ?? '-'), DataType::TYPE_STRING);
            }
            $totalRow = count($rows) + 2;
            $sheet->setCellValue('E'.$totalRow, 'Total');
            foreach (['F', 'G', 'H', 'I', 'J', 'K', 'L'] as $column) {
                $sheet->setCellValue($column.$totalRow, '=SUM('.$column.'2:'.$column.($totalRow - 1).')');
            }
            $sheet->getStyle('E'.$totalRow.':L'.$totalRow)->getFont()->setBold(true);
        }

        $lastDataRow = count($rows) + 1;
        $formatLastRow = max(2, $lastDataRow);
        $sheet->getStyle('A1:L1')->getFont()->setBold(true);
        $sheet->getStyle('E2:E'.$formatLastRow)->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]-"Rp" #,##0');
        $sheet->getStyle('I2:I'.max($formatLastRow, count($rows) + 2))->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]-"Rp" #,##0');
        $sheet->getStyle('L2:L'.max($formatLastRow, count($rows) + 2))->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]-"Rp" #,##0');
        $sheet->getStyle('F2:H'.$formatLastRow)->getNumberFormat()->setFormatCode('#,##0.###');
        $sheet->getStyle('J2:K'.$formatLastRow)->getNumberFormat()->setFormatCode('#,##0.###');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:L'.$lastDataRow);
        foreach (range('A', 'L') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $filename = 'stok-opname-'.$stockOpname->opname_no.'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function searchItems(Request $request, StockOpname $stockOpname)
    {
        abort_if($stockOpname->status === 'closed', 403);
        $validated = $request->validate(['q' => 'required|string|min:2|max:150']);

        $items = Item::query()
            ->whereNotIn('id', $this->visibleItemIds($stockOpname))
            ->where(function ($query) use ($validated) {
                $query->where('code', 'like', '%'.$validated['q'].'%')
                    ->orWhere('name', 'like', '%'.$validated['q'].'%');
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'code', 'name', 'unit']);

        return response()->json(['items' => $items]);
    }

    public function addItem(Request $request, StockOpname $stockOpname, StockOpnameCalculator $calculator)
    {
        abort_if($stockOpname->status === 'closed', 403);
        $validated = $request->validate([
            'item_id' => 'required|integer|exists:items,id',
        ]);
        $item = Item::findOrFail($validated['item_id']);

        DB::transaction(function () use ($stockOpname, $item) {
            $lockedOpname = StockOpname::whereKey($stockOpname->id)->lockForUpdate()->firstOrFail();
            abort_if($lockedOpname->status === 'closed', 403);
            if ($this->visibleItemIds($lockedOpname)->where('item_id', $item->id)->exists()) {
                throw ValidationException::withMessages(['item_id' => 'Barang tersebut sudah ada di lembar opname.']);
            }

            $line = StockOpnameItem::where('stock_opname_id', $lockedOpname->id)
                ->where('item_id', $item->id)
                ->first();

            if ($line) {
                $line->update(['is_manual' => true]);
                return;
            }

            StockOpnameItem::create([
                'stock_opname_id' => $lockedOpname->id,
                'item_id' => $item->id,
                'opening_quantity' => 0,
                'usage_quantity' => 0,
                'system_quantity' => 0,
                'actual_quantity' => null,
                'is_manual' => true,
            ]);
        });
        $calculator->refresh($stockOpname);

        return redirect()->route('stock-opname.show', $stockOpname)
            ->with('success', "{$item->name} ditambahkan ke lembar opname.");
    }

    public function updateActual(Request $request, StockOpname $stockOpname)
    {
        abort_if($stockOpname->status === 'closed', 403);
        $request->validate([
            'item_id' => 'required|integer',
            'actual_quantity' => 'required|integer|min:0',
        ]);
        $line = StockOpnameItem::where('stock_opname_id', $stockOpname->id)
            ->whereIn('item_id', $this->visibleItemIds($stockOpname))
            ->where('item_id', $request->integer('item_id'))
            ->firstOrFail();
        $line->update(['actual_quantity' => $request->integer('actual_quantity')]);
        return response()->json(['success' => true, 'message' => 'Opname diinput']);
    }

    private function trackedItemIds(int $locationId)
    {
        return DB::table('item_stocks')
            ->select('item_id')
            ->where('location_id', $locationId)
            ->union(
                DB::table('inventory_movements')
                    ->select('item_id')
                    ->where('location_id', $locationId)
            );
    }

    private function visibleItemIds(StockOpname $stockOpname)
    {
        return StockOpnameItem::where('stock_opname_id', $stockOpname->id)
            ->where(function ($query) use ($stockOpname) {
                $query->whereIn('item_id', $this->trackedItemIds($stockOpname->location_id))
                    ->orWhere('is_manual', true)
                    ->orWhereNotNull('actual_quantity');
            })
            ->select('item_id');
    }

    private function refreshIfNeeded(StockOpname $stockOpname, StockOpnameCalculator $calculator): void
    {
        if ($stockOpname->status !== 'closed' || $stockOpname->items()->whereNull('calculated_at')->exists()) {
            $calculator->refresh($stockOpname);
        }
    }

    public function close(StockOpname $stockOpname, StockOpnameCalculator $calculator)
    {
        abort_if($stockOpname->status === 'closed', 403);
        DB::transaction(function () use ($stockOpname, $calculator) {
            $calculator->refresh($stockOpname);
            $inventory = app(InventoryService::class);
            foreach ($stockOpname->items()->get() as $line) {
                if ($line->actual_quantity === null) continue;
                $stock = ItemStock::firstOrCreate([
                    'item_id' => $line->item_id,
                    'location_id' => $stockOpname->location_id,
                ], ['quantity' => 0]);
                $difference = (float) $line->actual_quantity - (float) $stock->quantity;
                if (abs($difference) < 0.0001) continue;
                $inventory->move([
                    'item_id' => $line->item_id,
                    'location_id' => $stockOpname->location_id,
                    'movement_type' => 'stock_opname',
                    'direction' => $difference > 0 ? 'in' : 'out',
                    'quantity' => abs($difference),
                    'unit_price' => 0,
                    'reference_type' => StockOpname::class,
                    'reference_id' => $stockOpname->id,
                    'reference_no' => $stockOpname->opname_no,
                    'notes' => 'Penyesuaian closing stok opname',
                ]);
            }
            $stockOpname->update([
                'status' => 'closed',
                'closed_by' => auth()->id(),
                'closed_at' => now(),
            ]);
        });
        return back()->with('success', 'Stok opname ditutup dan stok disesuaikan.');
    }
}
