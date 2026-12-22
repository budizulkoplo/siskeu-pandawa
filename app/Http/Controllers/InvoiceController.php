<?php

namespace App\Http\Controllers;

use App\Models\AccountReceivable;
use App\Models\CashTransaction;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Item;
use App\Models\Setting;
use App\Models\Doctor;
use App\Models\Employee;
use App\Models\FinancialAccount;
use App\Services\InventoryService;
use App\Services\AuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Invoice::with(['customer', 'payments'])->latest('invoice_date')->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')));
        $invoices = $query->get();
        $metrics = [
            'unpaid' => Invoice::whereIn('status', ['sent', 'unpaid', 'partially_paid'])->sum(DB::raw('grand_total - paid_total')),
            'overdue' => Invoice::where('due_date', '<', today())->whereColumn('paid_total', '<', 'grand_total')->sum(DB::raw('grand_total - paid_total')),
            'due_soon' => Invoice::whereBetween('due_date', [today(), today()->addDays(7)])->whereColumn('paid_total', '<', 'grand_total')->sum(DB::raw('grand_total - paid_total')),
            'paid_month' => Invoice::where('status', 'paid')->whereBetween('invoice_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('grand_total'),
        ];
        return view('invoice.index', compact('invoices', 'metrics'));
    }

    public function create()
    {
        return $this->formView();
    }

    public function edit(Invoice $invoice)
    {
        if ($invoice->payments()->whereNotNull('cash_transaction_id')->exists()) {
            return redirect()->route('invoices.show', $invoice)
                ->with('error', 'Invoice yang sudah menerima pembayaran bertahap tidak dapat diedit.');
        }

        $invoice->load('items');
        return $this->formView($invoice);
    }

    private function formView(?Invoice $invoice = null)
    {
        return view('invoice.form', [
            'invoice' => $invoice,
            'customers' => Customer::with(['location', 'doctors'])->where('status', 'aktif')->orderBy('name')->get(),
            'doctors' => Doctor::with('customer')->where('is_active', true)->orderBy('name')->get(),
            'employees' => Employee::where('status', 'aktif')
                ->when($invoice?->sales_employee_id, fn ($query) => $query->orWhereKey($invoice->sales_employee_id))
                ->orderBy('name')
                ->get(),
            'items' => Item::where('is_active', true)->orderBy('name')->get(),
            'accounts' => FinancialAccount::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    private function invoiceAdjustments(Request $request, float $subtotal): array
    {
        $discount = round($subtotal * $request->float('discount_percent') / 100, 2);
        $taxableSubtotal = max(0, $subtotal - $discount);
        $tax = round($taxableSubtotal * $request->float('tax_percent') / 100, 2);

        return [$discount, $tax];
    }

    public function store(Request $request, AuditService $audit)
    {
        $request->validate([
            'invoice_date' => 'required|date',
            'customer_id' => 'required|exists:customers,id',
            'patient_name' => 'nullable|string|max:150',
            'guarantor' => 'required|in:bpjs,jasaraharja,non_asuransi',
            'doctor_id' => 'nullable|exists:doctors,id',
            'sales_employee_id' => 'nullable|exists:employees,id',
            'payment_method' => 'required|in:cash,tempo',
            'due_date' => 'nullable|date|after_or_equal:invoice_date',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'items' => 'required|array|min:1',
            'items.*.description' => 'nullable|string|max:255',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.quantity' => 'required|numeric|min:.001',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);
        $invoice = DB::transaction(function () use ($request) {
            $customer = Customer::with('location')->findOrFail($request->integer('customer_id'));
            $doctor = $request->integer('doctor_id') ? Doctor::findOrFail($request->integer('doctor_id')) : null;
            if ($doctor && (int) $doctor->customer_id !== (int) $customer->id) {
                throw ValidationException::withMessages(['doctor_id' => 'Dokter tidak terdaftar pada Rumah Sakit/Klinik yang dipilih.']);
            }
            $feePercent = $doctor ? (float) $doctor->fee_percent : 0;
            $lines = collect($request->input('items'))->map(function ($line) {
                $item = ! empty($line['item_id']) ? Item::find($line['item_id']) : null;
                $base = (float) $line['quantity'] * (float) $line['unit_price'];
                return [...$line, 'description' => $line['description'] ?: ($item?->name ?? ''), 'unit' => $line['unit'] ?: ($item?->unit ?? null), 'discount' => 0, 'tax' => 0, 'total' => $base];
            });
            $subtotal = $lines->sum(fn ($line) => (float) $line['total']);
            [$discount, $tax] = $this->invoiceAdjustments($request, $subtotal);
            $grandTotal = $subtotal - $discount + $tax;
            $feeAmount = round($grandTotal * $feePercent / 100, 2);
            $paymentMethod = $request->string('payment_method')->toString();
            $paidTotal = $paymentMethod === 'cash' ? $grandTotal : 0;
            $invoice = Invoice::create([
                'invoice_no' => $this->reserveInvoiceNumber($request->date('invoice_date')),
                'invoice_date' => $request->date('invoice_date'),
                'due_date' => $request->date('due_date'),
                'customer_id' => $customer->id,
                'patient_name' => $request->string('patient_name')->toString() ?: null,
                'guarantor' => $request->input('guarantor'),
                'doctor_id' => $doctor?->id,
                'sales_employee_id' => $request->integer('sales_employee_id') ?: null,
                'location_id' => $customer->location_id,
                'financial_account_id' => $request->integer('financial_account_id') ?: null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'grand_total' => $grandTotal,
                'paid_total' => $paidTotal,
                'payment_term' => null,
                'payment_method' => $paymentMethod,
                'doctor_fee_percent' => $feePercent,
                'doctor_fee_amount' => $feeAmount,
                'status' => $paymentMethod === 'cash' ? 'paid' : 'sent',
                'notes' => $request->string('notes'),
                'terbilang' => $this->terbilang($grandTotal),
                'created_by' => auth()->id(),
            ]);
            foreach ($lines as $line) $invoice->items()->create($line + ['item_id' => $line['item_id'] ?? null, 'unit' => $line['unit'] ?? null]);
            AccountReceivable::create(['invoice_id' => $invoice->id, 'customer_id' => $invoice->customer_id, 'amount' => $grandTotal, 'paid_amount' => $paidTotal, 'due_date' => $invoice->due_date, 'status' => $paidTotal >= $grandTotal ? 'paid' : 'unpaid']);

            if ($customer->location_id) {
                $inventory = app(InventoryService::class);
                foreach ($lines as $line) {
                    if (! empty($line['item_id'])) {
                        $inventory->move([
                            'item_id' => (int) $line['item_id'],
                            'location_id' => $customer->location_id,
                            'movement_type' => 'invoice_usage',
                            'direction' => 'out',
                            'quantity' => (float) $line['quantity'],
                            'unit_price' => (float) $line['unit_price'],
                            'reference_type' => Invoice::class,
                            'reference_id' => $invoice->id,
                            'reference_no' => $invoice->invoice_no,
                            'notes' => 'Penggunaan invoice atas dokter '.($doctor->name ?? '-'),
                        ]);
                    }
                }
            }
            if ($paymentMethod === 'cash' && $invoice->financial_account_id) {
                $account = FinancialAccount::lockForUpdate()->findOrFail($invoice->financial_account_id);
                $account->increment('current_balance', $grandTotal);
                InvoicePayment::create([
                    'invoice_id' => $invoice->id,
                    'payment_date' => $request->date('invoice_date'),
                    'amount' => $grandTotal,
                    'method' => 'cash',
                    'financial_account_id' => $account->id,
                    'reference_no' => $invoice->invoice_no,
                    'created_by' => auth()->id(),
                ]);
            }
            return $invoice;
        });
        $audit->record($invoice, 'created', null, $invoice->load('items')->toArray(), 'Invoice dibuat.');
        return redirect()->route('invoices.show', $invoice)->with('success', 'Invoice berhasil disimpan.');
    }

    public function update(Request $request, Invoice $invoice, AuditService $audit)
    {
        if ($invoice->payments()->whereNotNull('cash_transaction_id')->exists()) {
            throw ValidationException::withMessages(['invoice' => 'Invoice yang sudah menerima pembayaran bertahap tidak dapat diedit.']);
        }

        $request->validate([
            'invoice_date' => 'required|date',
            'customer_id' => 'required|exists:customers,id',
            'patient_name' => 'nullable|string|max:150',
            'guarantor' => 'required|in:bpjs,jasaraharja,non_asuransi',
            'doctor_id' => 'nullable|exists:doctors,id',
            'sales_employee_id' => 'nullable|exists:employees,id',
            'payment_method' => 'required|in:cash,tempo',
            'due_date' => 'nullable|date|after_or_equal:invoice_date',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'items' => 'required|array|min:1',
            'items.*.description' => 'nullable|string|max:255',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.quantity' => 'required|numeric|min:.001',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $oldValues = $invoice->load(['items', 'payments'])->toArray();
        DB::transaction(function () use ($request, $invoice) {
            $invoice->load(['items', 'payments']);
            $customer = Customer::with('location')->findOrFail($request->integer('customer_id'));
            $doctor = $request->integer('doctor_id') ? Doctor::findOrFail($request->integer('doctor_id')) : null;
            if ($doctor && (int) $doctor->customer_id !== (int) $customer->id) {
                throw ValidationException::withMessages(['doctor_id' => 'Dokter tidak terdaftar pada Rumah Sakit/Klinik yang dipilih.']);
            }

            $lines = collect($request->input('items'))->map(function ($line) {
                $item = ! empty($line['item_id']) ? Item::find($line['item_id']) : null;
                $base = (float) $line['quantity'] * (float) $line['unit_price'];
                return [...$line, 'description' => $line['description'] ?: ($item?->name ?? ''), 'unit' => $line['unit'] ?: ($item?->unit ?? null), 'discount' => 0, 'tax' => 0, 'total' => $base];
            });
            foreach ($lines as $line) {
                if (! $line['description']) {
                    throw ValidationException::withMessages(['items' => 'Pilih barang atau isi deskripsi untuk setiap baris invoice.']);
                }
            }

            $subtotal = $lines->sum('total');
            [$discount, $tax] = $this->invoiceAdjustments($request, $subtotal);
            $grandTotal = $subtotal - $discount + $tax;
            $paymentMethod = $request->string('payment_method')->toString();
            $paidTotal = $paymentMethod === 'cash' ? $grandTotal : 0;
            $oldAccountId = $invoice->financial_account_id;
            $oldAmount = $invoice->payment_method === 'cash' ? (float) $invoice->grand_total : 0;
            $newAccountId = $request->integer('financial_account_id') ?: null;

            $this->reconcileInvoiceStock($invoice, $lines, $customer->location_id, $doctor);

            if ($oldAmount > 0 && $oldAccountId) {
                FinancialAccount::lockForUpdate()->findOrFail($oldAccountId)->decrement('current_balance', $oldAmount);
            }
            if ($paidTotal > 0 && $newAccountId) {
                FinancialAccount::lockForUpdate()->findOrFail($newAccountId)->increment('current_balance', $paidTotal);
            }

            $invoice->update([
                'invoice_date' => $request->date('invoice_date'),
                'due_date' => $request->date('due_date'),
                'customer_id' => $customer->id,
                'patient_name' => $request->string('patient_name')->toString() ?: null,
                'guarantor' => $request->input('guarantor'),
                'doctor_id' => $doctor?->id,
                'sales_employee_id' => $request->integer('sales_employee_id') ?: null,
                'location_id' => $customer->location_id,
                'financial_account_id' => $newAccountId,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'grand_total' => $grandTotal,
                'paid_total' => $paidTotal,
                'payment_term' => null,
                'payment_method' => $paymentMethod,
                'doctor_fee_percent' => $doctor ? (float) $doctor->fee_percent : 0,
                'doctor_fee_amount' => round($grandTotal * ($doctor ? (float) $doctor->fee_percent : 0) / 100, 2),
                'status' => $paymentMethod === 'cash' ? 'paid' : 'sent',
                'notes' => $request->string('notes'),
                'terbilang' => $this->terbilang($grandTotal),
                'updated_by' => auth()->id(),
            ]);

            $invoice->items()->delete();
            foreach ($lines as $line) {
                $invoice->items()->create($line + ['item_id' => $line['item_id'] ?? null]);
            }

            $invoice->receivable()->update([
                'customer_id' => $customer->id,
                'amount' => $grandTotal,
                'paid_amount' => $paidTotal,
                'due_date' => $invoice->due_date,
                'status' => $paidTotal >= $grandTotal ? 'paid' : 'unpaid',
            ]);

            $invoice->payments()->whereNull('cash_transaction_id')->delete();
            if ($paymentMethod === 'cash') {
                $invoice->payments()->create([
                    'payment_date' => $request->date('invoice_date'),
                    'amount' => $grandTotal,
                    'method' => 'cash',
                    'financial_account_id' => $newAccountId,
                    'reference_no' => $invoice->invoice_no,
                    'created_by' => auth()->id(),
                ]);
            }
        });

        $audit->record($invoice->fresh()->load('items'), 'updated', $oldValues, $invoice->fresh()->load('items')->toArray(), 'Invoice diperbarui.');
        return redirect()->route('invoices.show', $invoice)->with('success', 'Invoice berhasil diperbarui.');
    }

    private function reconcileInvoiceStock(Invoice $invoice, $newLines, ?int $newLocationId, ?Doctor $doctor): void
    {
        $oldQuantities = $invoice->items->filter(fn ($line) => $line->item_id)
            ->groupBy(fn ($line) => $invoice->location_id.':'.$line->item_id)
            ->map(fn ($rows) => $rows->sum(fn ($line) => (float) $line->quantity));
        $newQuantities = $newLines->filter(fn ($line) => ! empty($line['item_id']))
            ->groupBy(fn ($line) => $newLocationId.':'.$line['item_id'])
            ->map(fn ($rows) => $rows->sum(fn ($line) => (float) $line['quantity']));
        $keys = $oldQuantities->keys()->merge($newQuantities->keys())->unique();
        $inventory = app(InventoryService::class);
        foreach ($keys as $key) {
            [$locationId, $itemId] = array_map('intval', explode(':', $key));
            if (! $locationId) continue;
            $difference = (float) $newQuantities->get($key, 0) - (float) $oldQuantities->get($key, 0);
            if (abs($difference) < 0.0001) continue;
            $inventory->move([
                'item_id' => $itemId,
                'location_id' => $locationId,
                'movement_type' => 'invoice_edit',
                'direction' => $difference > 0 ? 'out' : 'in',
                'quantity' => abs($difference),
                'unit_price' => 0,
                'reference_type' => Invoice::class,
                'reference_id' => $invoice->id,
                'reference_no' => $invoice->invoice_no,
                'notes' => 'Penyesuaian pemakaian invoice'.($doctor ? ' dokter '.$doctor->name : ''),
            ]);
        }
    }

    private function reserveInvoiceNumber($invoiceDate): string
    {
        $date = \Illuminate\Support\Carbon::parse($invoiceDate);
        $year = (int) $date->format('Y');
        $month = (int) $date->format('n');
        $existingCount = Invoice::withTrashed()
            ->whereYear('invoice_date', $year)
            ->whereMonth('invoice_date', $month)
            ->count();

        DB::table('invoice_sequences')->insertOrIgnore([
            'year' => $year,
            'month' => $month,
            'next_number' => $existingCount + 1,
        ]);
        $sequence = DB::table('invoice_sequences')
            ->where('year', $year)
            ->where('month', $month)
            ->lockForUpdate()
            ->first();

        if (! $sequence) {
            throw new \RuntimeException('Nomor invoice tidak dapat dialokasikan.');
        }

        DB::table('invoice_sequences')
            ->where('year', $year)
            ->where('month', $month)
            ->update(['next_number' => $sequence->next_number + 1]);

        $romanMonths = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];

        return str_pad((string) $sequence->next_number, 4, '0', STR_PAD_LEFT).'/PMP-INV/'.$romanMonths[$month].'/'.$year;
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['customer', 'doctor', 'salesEmployee', 'items.item', 'payments', 'receivable', 'deliveryOrders']);
        return view('invoice.show', [
            'invoice' => $invoice,
            'accounts' => FinancialAccount::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function print(Invoice $invoice)
    {
        $invoice->load(['customer', 'doctor', 'salesEmployee', 'items.item', 'financialAccount']);
        $filename = \Illuminate\Support\Str::slug($invoice->invoice_no, '-').'.pdf';
        return Pdf::loadView('invoice.print', ['invoice' => $invoice, 'setting' => Setting::first() ?: new Setting()])->setPaper('a4')->stream($filename);
    }

    public function payment(Request $request, Invoice $invoice, AuditService $audit)
    {
        $request->validate(['amount' => 'required|numeric|min:.01', 'payment_date' => 'required|date', 'method' => 'required', 'financial_account_id' => 'required|exists:financial_accounts,id']);
        $outstanding = (float) $invoice->grand_total - (float) $invoice->paid_total;
        if ($request->float('amount') > $outstanding) throw ValidationException::withMessages(['amount' => 'Nominal pembayaran melebihi sisa piutang.']);
        DB::transaction(function () use ($request, $invoice) {
            $cash = CashTransaction::create(['transaction_no' => 'RCV-' . now()->format('YmdHis'), 'transaction_date' => $request->date('payment_date'), 'direction' => 'in', 'financial_account_id' => $request->integer('financial_account_id') ?: null, 'amount' => $request->float('amount'), 'description' => 'Pembayaran invoice ' . $invoice->invoice_no, 'reference_type' => Invoice::class, 'reference_id' => $invoice->id, 'created_by' => auth()->id()]);
            FinancialAccount::lockForUpdate()->findOrFail($request->integer('financial_account_id'))->increment('current_balance', $request->float('amount'));
            InvoicePayment::create(['invoice_id' => $invoice->id, 'payment_date' => $request->date('payment_date'), 'amount' => $request->float('amount'), 'method' => $request->string('method'), 'financial_account_id' => $request->integer('financial_account_id') ?: null, 'reference_no' => $request->string('reference_no'), 'notes' => $request->string('notes'), 'cash_transaction_id' => $cash->id, 'created_by' => auth()->id()]);
            $paid = (float) $invoice->paid_total + $request->float('amount');
            $invoice->update(['paid_total' => $paid, 'status' => $paid >= (float) $invoice->grand_total ? 'paid' : 'partially_paid', 'updated_by' => auth()->id()]);
            $invoice->receivable()->update(['paid_amount' => $paid, 'status' => $paid >= (float) $invoice->grand_total ? 'paid' : 'partially_paid']);
        });
        $audit->record($invoice->fresh(), 'payment', null, ['amount' => $request->float('amount'), 'paid_total' => $invoice->fresh()->paid_total], 'Pembayaran invoice dicatat.');
        return back()->with('success', 'Pembayaran invoice berhasil dicatat.');
    }

    private function terbilang(float $number): string
    {
        $words = ['nol', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if ($number < 12) return $words[(int) $number];
        if ($number < 20) return $this->terbilang($number - 10) . ' belas';
        if ($number < 100) return $this->terbilang(floor($number / 10)) . ' puluh ' . $this->terbilang(fmod($number, 10));
        if ($number < 200) return 'seratus ' . $this->terbilang($number - 100);
        if ($number < 1000) return $this->terbilang(floor($number / 100)) . ' ratus ' . $this->terbilang(fmod($number, 100));
        if ($number < 2000) return 'seribu ' . $this->terbilang($number - 1000);
        if ($number < 1000000) return $this->terbilang(floor($number / 1000)) . ' ribu ' . $this->terbilang(fmod($number, 1000));
        if ($number < 1000000000) return $this->terbilang(floor($number / 1000000)) . ' juta ' . $this->terbilang(fmod($number, 1000000));
        return number_format($number, 0, ',', '.') . ' rupiah';
    }
}
