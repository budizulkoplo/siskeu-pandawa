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
        $locationId = $request->integer('location_id');
        $opnames = StockOpname::with('location')->latest('opname_date')->paginate(25);
        $active = $locationId ? StockOpname::with(['location', 'items.item'])->where('location_id', $locationId)->latest('opname_date')->first() : null;

        return view('stock-opname.index', compact('locations', 'opnames', 'active'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'location_id' => 'required|exists:locations,id',
            'opname_date' => 'required|date',
        ]);

        $opname = DB::transaction(function () use ($request) {
            $opname = StockOpname::create([
                'opname_no' => 'SO-' . now()->format('YmdHis'),
                'location_id' => $request->integer('location_id'),
                'opname_date' => $request->date('opname_date'),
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

        return redirect()->route('stock-opname.index', ['location_id' => $opname->location_id])->with('success', 'Stok opname berhasil dibuat.');
    }

    public function updateActual(Request $request, StockOpname $stockOpname)
    {
        abort_if($stockOpname->status === 'closed', 403);
        $request->validate([
            'items' => 'required|array',
            'items.*.actual_quantity' => 'required|numeric|min:0',
        ]);
        foreach ($request->input('items') as $itemId => $row) {
            StockOpnameItem::where('stock_opname_id', $stockOpname->id)
                ->where('item_id', (int) $itemId)
                ->update(['actual_quantity' => (float) $row['actual_quantity']]);
        }
        return response()->json(['success' => true]);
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
