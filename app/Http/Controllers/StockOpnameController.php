<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockOpnameController extends Controller
{
    public function index(Request $request)
    {
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);
        abort_unless($month >= 1 && $month <= 12 && $year >= 2000 && $year <= 2100, 404);
        $locationId = $request->integer('location_id') ?: null;
        $opnames = StockOpname::with('location')
            ->whereYear('opname_date', $year)
            ->whereMonth('opname_date', $month)
            ->orderBy('location_id')
            ->get();
        $active = $locationId ? $opnames->firstWhere('location_id', $locationId) : null;
        if ($active) $active->load(['items' => fn ($query) => $query->with('item')->orderBy('item_id')]);
        $existingLocationIds = $opnames->pluck('location_id')->all();
        $availableLocations = $locations->whereNotIn('id', $existingLocationIds);

        return view('stock-opname.index', compact('locations', 'availableLocations', 'opnames', 'active', 'month', 'year', 'locationId'));
    }

    public function store(Request $request)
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
            $stocks = ItemStock::with('item')->where('location_id', $opname->location_id)->get();
            foreach ($stocks as $stock) {
                if (! $stock->item || ! $stock->item->is_active) continue;
                StockOpnameItem::create([
                    'stock_opname_id' => $opname->id,
                    'item_id' => $stock->item_id,
                    'system_quantity' => $stock->quantity,
                    'actual_quantity' => null,
                ]);
            }
            foreach (Item::where('is_active', true)->orderBy('name')->get() as $item) {
                if (! $stocks->contains('item_id', $item->id)) {
                    StockOpnameItem::create([
                        'stock_opname_id' => $opname->id,
                        'item_id' => $item->id,
                        'system_quantity' => 0,
                        'actual_quantity' => null,
                    ]);
                }
            }
            return $opname;
        });

        return redirect()->route('stock-opname.index', [
            'month' => $opname->opname_date->month,
            'year' => $opname->opname_date->year,
            'location_id' => $opname->location_id,
        ])->with('success', 'Stok opname gudang untuk periode tersebut siap diinput.');
    }

    public function updateActual(Request $request, StockOpname $stockOpname)
    {
        abort_if($stockOpname->status === 'closed', 403);
        $request->validate([
            'item_id' => 'required|integer',
            'actual_quantity' => 'required|integer|min:0',
        ]);
        $line = StockOpnameItem::where('stock_opname_id', $stockOpname->id)
            ->where('item_id', $request->integer('item_id'))
            ->firstOrFail();
        $line->update(['actual_quantity' => $request->integer('actual_quantity')]);
        return response()->json(['success' => true, 'saved_at' => now()->format('H:i:s')]);
    }

    public function close(StockOpname $stockOpname)
    {
        abort_if($stockOpname->status === 'closed', 403);
        DB::transaction(function () use ($stockOpname) {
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
