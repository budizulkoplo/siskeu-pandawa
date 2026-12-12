<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrder;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\Setting;
use App\Services\InventoryService;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliveryOrderController extends Controller
{
    public function index() { return view('delivery.index', ['orders' => DeliveryOrder::with(['customer.location', 'invoice', 'sourceLocation', 'destinationLocation'])->latest()->paginate(25)]); }

    public function create(Invoice $invoice) {
        $invoice->load(['customer', 'items.item']);
        return view('delivery.form', [
            'invoice' => $invoice,
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function createFromStock(Request $request)
    {
        $validated = $request->validate([
            'source_location_id' => 'required|exists:locations,id',
            'items' => 'required|array|min:1',
            'items.*' => 'required|integer|distinct|exists:items,id',
        ]);
        $items = Item::whereIn('id', $validated['items'])->orderBy('name')->get();
        $stocks = ItemStock::where('location_id', $validated['source_location_id'])
            ->whereIn('item_id', $validated['items'])
            ->pluck('quantity', 'item_id');
        foreach ($items as $item) {
            if ((float) ($stocks[$item->id] ?? 0) <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'items' => "Stok {$item->name} di lokasi asal sudah kosong.",
                ]);
            }
        }

        return view('delivery.stock-form', [
            'source' => Location::findOrFail($validated['source_location_id']),
            'items' => $items,
            'stocks' => $stocks,
            'customers' => Customer::with('location')
                ->whereIn('category', ['rumah_sakit', 'klinik'])
                ->where('status', 'aktif')
                ->whereNotNull('location_id')
                ->where('location_id', '!=', $validated['source_location_id'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function storeFromStock(Request $request, AuditService $audit)
    {
        $validated = $request->validate([
            'delivery_date' => 'required|date',
            'source_location_id' => 'required|exists:locations,id',
            'customer_id' => 'required|exists:customers,id',
            'recipient_name' => 'required|string|max:150',
            'shipping_address' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|integer|distinct|exists:items,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
        ]);

        $order = DB::transaction(function () use ($validated) {
            $customer = Customer::with('location')->findOrFail($validated['customer_id']);
            if (! $customer->location_id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'customer_id' => 'Customer belum memiliki lokasi stok tujuan.',
                ]);
            }
            if ((int) $customer->location_id === (int) $validated['source_location_id']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'customer_id' => 'Lokasi tujuan harus berbeda dengan gudang asal.',
                ]);
            }

            $order = DeliveryOrder::create([
                'delivery_no' => 'SJ-' . now()->format('YmdHis'),
                'invoice_id' => null,
                'customer_id' => $customer->id,
                'source_location_id' => $validated['source_location_id'],
                'destination_location_id' => $customer->location_id,
                'delivery_date' => $validated['delivery_date'],
                'shipping_address' => $validated['shipping_address'] ?: $customer->address,
                'recipient_name' => $validated['recipient_name'],
                'status' => 'sent',
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $inventory = app(InventoryService::class);
            $items = Item::whereIn('id', collect($validated['items'])->pluck('item_id'))->get()->keyBy('id');
            foreach ($validated['items'] as $line) {
                $item = $items->get((int) $line['item_id']);
                $quantity = (float) $line['quantity'];
                $order->items()->create([
                    'item_id' => $item->id,
                    'description' => $item->name,
                    'quantity' => $quantity,
                    'unit' => $item->unit,
                ]);
                $inventory->move([
                    'item_id' => $item->id,
                    'location_id' => $validated['source_location_id'],
                    'movement_type' => 'delivery_out',
                    'direction' => 'out',
                    'quantity' => $quantity,
                    'unit_price' => 0,
                    'reference_type' => DeliveryOrder::class,
                    'reference_id' => $order->id,
                    'reference_no' => $order->delivery_no,
                    'notes' => 'Pengiriman ke '.$customer->name,
                ]);
                $inventory->move([
                    'item_id' => $item->id,
                    'location_id' => $customer->location_id,
                    'movement_type' => 'delivery_in',
                    'direction' => 'in',
                    'quantity' => $quantity,
                    'unit_price' => 0,
                    'reference_type' => DeliveryOrder::class,
                    'reference_id' => $order->id,
                    'reference_no' => $order->delivery_no,
                    'notes' => 'Penerimaan stok titipan dari '.$order->source_location_id,
                ]);
            }

            return $order;
        });

        $audit->record($order, 'created', null, $order->load('items')->toArray(), 'Pengiriman barang dari stok dibuat.');
        return redirect()->route('delivery.show', $order)->with('success', 'Pengiriman barang berhasil dibuat.');
    }

    public function store(Request $request, Invoice $invoice, AuditService $audit)
    {
        $request->validate([
            'delivery_date' => 'required|date',
            'recipient_name' => 'required',
            'source_location_id' => 'required|exists:locations,id',
        ]);
        $order = DB::transaction(function () use ($request, $invoice) {
            $destinationLocationId = $invoice->customer->location_id;
            if (! $destinationLocationId) {
                throw \Illuminate\Validation\ValidationException::withMessages(['customer_id' => 'Customer belum memiliki lokasi gudang.']);
            }
            $order = DeliveryOrder::create(['delivery_no' => 'SJ-' . now()->format('YmdHis'), 'invoice_id' => $invoice->id, 'customer_id' => $invoice->customer_id, 'source_location_id' => $request->integer('source_location_id'), 'destination_location_id' => $destinationLocationId, 'delivery_date' => $request->date('delivery_date'), 'shipping_address' => $request->string('shipping_address', $invoice->customer->address), 'recipient_name' => $request->string('recipient_name'), 'status' => 'draft', 'notes' => $request->string('notes'), 'created_by' => auth()->id()]);
            $inventory = app(InventoryService::class);
            foreach ($invoice->items as $item) {
                $order->items()->create(['item_id' => $item->item_id, 'description' => $item->description, 'quantity' => $item->quantity, 'unit' => $item->unit]);
                if ($item->item_id) {
                    $inventory->move(['item_id' => $item->item_id, 'location_id' => $request->integer('source_location_id'), 'movement_type' => 'delivery_out', 'direction' => 'out', 'quantity' => $item->quantity, 'unit_price' => $item->unit_price, 'reference_type' => DeliveryOrder::class, 'reference_id' => $order->id, 'reference_no' => $order->delivery_no, 'notes' => 'Pengiriman barang ke '.$invoice->customer->name]);
                    $inventory->move(['item_id' => $item->item_id, 'location_id' => $destinationLocationId, 'movement_type' => 'delivery_in', 'direction' => 'in', 'quantity' => $item->quantity, 'unit_price' => $item->unit_price, 'reference_type' => DeliveryOrder::class, 'reference_id' => $order->id, 'reference_no' => $order->delivery_no, 'notes' => 'Penerimaan stok titipan']);
                }
            }
            return $order;
        });
        $audit->record($order, 'created', null, $order->load('items')->toArray(), 'Surat jalan dibuat dari invoice.');
        return redirect()->route('delivery.show', $order)->with('success', 'Surat jalan berhasil dibuat.');
    }

    public function show(DeliveryOrder $deliveryOrder)
    {
        return view('delivery.show', [
            'order' => $deliveryOrder->load(['customer', 'invoice', 'sourceLocation', 'destinationLocation', 'items.item']),
            'setting' => Setting::first(),
        ]);
    }
}
