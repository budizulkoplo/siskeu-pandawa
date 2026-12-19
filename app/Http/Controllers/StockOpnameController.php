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
use Illuminate\Validation\ValidationException;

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
            $items = Item::whereIn('id', $this->trackedItemIds($opname->location_id))
                ->orderBy('name')
                ->get();
            $stocks = ItemStock::where('location_id', $opname->location_id)->pluck('quantity', 'item_id');
            foreach ($items as $item) {
                StockOpnameItem::create([
                    'stock_opname_id' => $opname->id,
                    'item_id' => $item->id,
                    'system_quantity' => $stocks[$item->id] ?? 0,
                    'actual_quantity' => null,
                ]);
            }
            return $opname;
        });

        return redirect()->route('stock-opname.show', $opname)->with('success', 'Stok opname gudang untuk periode tersebut siap diinput.');
    }

    public function show(StockOpname $stockOpname)
    {
        $visibleItemIds = $this->visibleItemIds($stockOpname);
        $stockOpname->load([
            'location',
            'items' => fn ($query) => $query->whereIn('item_id', $visibleItemIds)->with('item')->orderBy('item_id'),
        ]);
        return view('stock-opname.show', compact('stockOpname'));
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

    public function addItem(Request $request, StockOpname $stockOpname)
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

            $systemQuantity = ItemStock::where('location_id', $lockedOpname->location_id)
                ->where('item_id', $item->id)
                ->value('quantity') ?? 0;
            $line = StockOpnameItem::where('stock_opname_id', $lockedOpname->id)
                ->where('item_id', $item->id)
                ->first();

            if ($line) {
                $line->update(['system_quantity' => $systemQuantity, 'is_manual' => true]);
                return;
            }

            StockOpnameItem::create([
                'stock_opname_id' => $lockedOpname->id,
                'item_id' => $item->id,
                'system_quantity' => $systemQuantity,
                'actual_quantity' => null,
                'is_manual' => true,
            ]);
        });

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
