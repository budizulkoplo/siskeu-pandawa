<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Coa;
use App\Models\Customer;
use App\Models\ErpTransactionCode;
use App\Models\Item;
use App\Models\Location;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Doctor;
use App\Models\Employee;
use App\Models\FinancialAccount;
use App\Models\ItemStock;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MasterController extends Controller
{
    public function index(string $type)
    {
        $allowed = ['users', 'coa', 'kategori', 'lokasi', 'barang', 'supplier', 'customer', 'doctor', 'pegawai', 'rekening', 'erp'];
        abort_unless(in_array($type, $allowed, true), 404);

        $data = match ($type) {
            'users' => ['rows' => User::with('roles')->latest()->get(), 'roles' => \Spatie\Permission\Models\Role::orderBy('name')->get()],
            'coa' => ['rows' => Coa::with('parent')->orderBy('code')->get()],
            'kategori' => ['rows' => Category::latest()->get()],
            'lokasi' => [
                'rows' => Location::with('customer')->latest()->get(),
                'customers' => Customer::with('location')->whereIn('category', ['rumah_sakit', 'klinik'])->orderBy('name')->get(),
            ],
            'barang' => ['rows' => Item::with(['category', 'supplier'])->latest()->get(), 'categories' => Category::orderBy('name')->get(), 'suppliers' => Supplier::orderBy('name')->get()],
            'supplier' => ['rows' => Supplier::latest()->get()],
            'customer' => ['rows' => Customer::latest()->get()],
            'doctor' => ['rows' => Doctor::with('customer')->latest()->get(), 'customers' => Customer::whereIn('category', ['rumah_sakit', 'klinik'])->where('status', 'aktif')->orderBy('name')->get()],
            'pegawai' => ['rows' => Employee::latest()->get()],
            'rekening' => ['rows' => FinancialAccount::with('coa')->latest()->get(), 'coas' => Coa::orderBy('code')->get()],
            'erp' => ['rows' => ErpTransactionCode::with('coa')->latest()->get(), 'coas' => Coa::orderBy('code')->get()],
        };

        if ($type === 'users') {
            return view('master.users', [
                'users' => $data['rows'],
                'roles' => $data['roles'],
            ]);
        }

        return view('master.index', compact('type', 'data'));
    }

    public function exportBarang()
    {
        $items = Item::with(['category', 'supplier'])->latest()->get();
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Master Barang');
        $sheet->fromArray([[
            'No.',
            'Kode Barang',
            'Nama Barang',
            'Kategori',
            'Supplier',
            'Satuan',
            'Harga Beli (Rp)',
            'Harga Jual 1 (Rp)',
            'Harga Jual 2 (Rp)',
            'Stok Minimum',
            'Status',
        ]], null, 'A1');

        foreach ($items as $index => $item) {
            $row = $index + 2;
            $sheet->fromArray([[
                $index + 1,
                $item->code,
                $item->name,
                $item->category?->name ?? '-',
                $item->supplier?->name ?? '-',
                $item->unit,
                (float) $item->purchase_price,
                (float) $item->sale_price,
                (float) $item->sale_price_2,
                (float) $item->minimum_stock,
                $item->is_active ? 'Aktif' : 'Nonaktif',
            ]], null, 'A'.$row);
            foreach ([
                'B' => $item->code,
                'C' => $item->name,
                'D' => $item->category?->name ?? '-',
                'E' => $item->supplier?->name ?? '-',
                'F' => $item->unit,
                'K' => $item->is_active ? 'Aktif' : 'Nonaktif',
            ] as $column => $value) {
                $sheet->setCellValueExplicit($column.$row, (string) $value, DataType::TYPE_STRING);
            }
        }

        $lastRow = max(1, $items->count() + 1);
        $sheet->getStyle('A1:K1')->getFont()->setBold(true);
        $sheet->getStyle('G2:I'.max(2, $lastRow))->getNumberFormat()->setFormatCode('"Rp" #,##0;[Red]-"Rp" #,##0');
        $sheet->getStyle('J2:J'.max(2, $lastRow))->getNumberFormat()->setFormatCode('#,##0.###');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:K'.$lastRow);
        foreach (range('A', 'K') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'master-barang-'.now()->format('YmdHis').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function store(Request $request, string $type, AuditService $audit)
    {
        $allowed = ['users', 'coa', 'kategori', 'lokasi', 'barang', 'supplier', 'customer', 'doctor', 'pegawai', 'rekening', 'erp'];
        abort_unless(in_array($type, $allowed, true), 404);

        $payload = $request->except(['_token', 'id', 'password', 'role']);
        $id = $request->integer('id');

        if ($type === 'users') {
            $request->validate([
                'username' => ['required', 'max:80', Rule::unique('users', 'username')->ignore($id)],
                'name' => ['required', 'max:150'],
                'email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($id)],
                'password' => [$id ? 'nullable' : 'required', 'min:6'],
                'status' => ['nullable', 'in:aktif,nonaktif'],
            ]);
            if ($request->filled('password')) $payload['password'] = Hash::make($request->string('password'));
            $model = $id ? User::findOrFail($id) : User::create($payload + ['status' => 'aktif']);
            if ($id) $model->update($payload);
            if ($request->filled('role')) $model->syncRoles([$request->string('role')]);
        } else {
            [$class, $rules] = match ($type) {
                'coa' => [Coa::class, ['code' => 'required|max:50', 'name' => 'required|max:150', 'type' => 'required|in:asset,liability,equity,income,expense', 'parent_id' => 'nullable|exists:coas,id']],
                'kategori' => [Category::class, ['code' => 'required|max:50', 'name' => 'required|max:150', 'description' => 'nullable']],
                'lokasi' => [Location::class, ['code' => 'required|max:50', 'name' => 'required|max:150', 'address' => 'nullable', 'customer_id' => 'nullable|integer|exists:customers,id', 'is_active' => 'nullable|boolean']],
                'barang' => [Item::class, ['code' => 'required|max:50', 'name' => 'required|max:150', 'unit' => 'required|max:30', 'category_id' => 'nullable|exists:categories,id', 'supplier_id' => 'nullable|exists:suppliers,id', 'minimum_stock' => 'nullable|numeric|min:0', 'purchase_price' => 'nullable|numeric|min:0', 'sale_price' => 'nullable|numeric|min:0', 'sale_price_2' => 'nullable|numeric|min:0', 'is_active' => 'nullable|boolean']],
                'supplier' => [Supplier::class, ['code' => 'required|max:50', 'name' => 'required|max:150', 'email' => 'nullable|email', 'status' => 'nullable|max:30']],
                'customer' => [Customer::class, ['code' => 'nullable|max:50', 'name' => 'required|max:150', 'category' => 'required|in:rumah_sakit,klinik,pt,cv,perorangan', 'email' => 'nullable|email', 'status' => 'nullable|max:30']],
                'doctor' => [Doctor::class, ['customer_id' => 'required|exists:customers,id', 'code' => 'nullable|max:30', 'name' => 'required|max:150', 'fee_percent' => 'required|numeric|min:0|max:100', 'is_active' => 'nullable|boolean']],
                'pegawai' => [Employee::class, ['employee_no' => 'required|max:30', 'name' => 'required|max:150', 'status' => 'nullable|in:aktif,nonaktif']],
                'rekening' => [FinancialAccount::class, ['code' => 'required|max:30', 'name' => 'required|max:150', 'opening_balance' => 'nullable|numeric', 'current_balance' => 'nullable|numeric', 'coa_id' => 'nullable|exists:coas,id', 'is_active' => 'nullable|boolean']],
                'erp' => [ErpTransactionCode::class, ['code' => 'required|max:50', 'name' => 'required|max:150', 'direction' => 'required|in:in,out', 'coa_id' => 'nullable|exists:coas,id', 'is_active' => 'nullable|boolean']],
            };
            $request->validate($rules);
            $model = $id ? $class::findOrFail($id) : new $class();
            $old = $model->exists ? $model->toArray() : null;
            $oldCustomerId = $type === 'lokasi' ? $model->customer_id : null;

            if ($type === 'lokasi' && $request->integer('customer_id')) {
                $customer = Customer::findOrFail($request->integer('customer_id'));
                if (! in_array($customer->category, ['rumah_sakit', 'klinik'], true)) {
                    throw ValidationException::withMessages(['customer_id' => 'Lokasi hanya dapat dikaitkan dengan Rumah Sakit atau Klinik.']);
                }

                $assignedLocation = $customer->location_id
                    ? Location::find($customer->location_id)
                    : null;
                if ($assignedLocation && (int) $assignedLocation->id !== (int) ($model->id ?? 0)) {
                    throw ValidationException::withMessages([
                        'customer_id' => "Customer {$customer->name} sudah memiliki gudang {$assignedLocation->name}.",
                    ]);
                }
            }

            if ($type === 'customer' && ! $id) {
                $payload['code'] = $this->generateCustomerCode($payload['category']);
            } elseif ($type === 'customer' && $id && $model->category !== $payload['category']) {
                $payload['code'] = $this->generateCustomerCode($payload['category']);
            }
            if ($type === 'doctor' && ! $id) {
                $payload['code'] = $this->generateDoctorCode();
            }

            if ($type === 'lokasi') {
                DB::transaction(function () use ($model, $payload, $oldCustomerId) {
                    $model->fill($payload);
                    $model->save();

                    if ($oldCustomerId && (int) $oldCustomerId !== (int) $model->customer_id) {
                        Customer::whereKey($oldCustomerId)
                            ->where('location_id', $model->id)
                            ->update(['location_id' => null]);
                    }
                    if ($model->customer_id) {
                        Customer::whereKey($model->customer_id)->update(['location_id' => $model->id]);
                    }
                });
            } else {
                $model->fill($payload);
                $model->save();
            }

            if ($type === 'customer' && in_array($model->category, ['rumah_sakit', 'klinik'], true) && ! $model->location_id) {
                $location = Location::create([
                    'code' => 'LOC-'.$model->code,
                    'name' => 'Gudang '.$model->name,
                    'address' => $model->address,
                    'customer_id' => $model->id,
                    'is_active' => true,
                ]);
                $model->update(['location_id' => $location->id]);
            }
            if ($type === 'rekening' && ! $id) {
                $model->update(['current_balance' => $model->opening_balance]);
            }
            $audit->record($model, $id ? 'updated' : 'created', $old, $model->toArray(), "Master {$type} disimpan");
        }

        return back()->with('success', 'Data berhasil disimpan.');
    }

    public function assignUserRoles(Request $request)
    {
        $request->validate([
            'iduser' => ['required', 'integer', 'exists:users,id'],
            'name' => ['nullable', 'array'],
            'name.*' => ['string', 'exists:roles,name'],
        ]);

        User::findOrFail($request->integer('iduser'))->syncRoles($request->input('name', []));

        return response()->json(['success' => true, 'message' => 'Hak akses user berhasil diperbarui.']);
    }

    private function generateCustomerCode(string $category): string
    {
        $prefix = match ($category) {
            'rumah_sakit' => 'RS',
            'klinik' => 'KL',
            'pt' => 'PT',
            'cv' => 'CV',
            'perorangan' => 'PR',
        };

        $codes = Customer::withTrashed()
            ->where('category', $category)
            ->pluck('code');
        $next = 1;
        foreach ($codes as $code) {
            if (preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/', (string) $code, $matches)) {
                $next = max($next, ((int) $matches[1]) + 1);
            }
        }

        return $prefix.'-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function generateDoctorCode(): string
    {
        $next = 1;
        foreach (Doctor::withTrashed()->pluck('code') as $code) {
            if (preg_match('/^DOK-(\d+)$/', (string) $code, $matches)) {
                $next = max($next, ((int) $matches[1]) + 1);
            }
        }

        return 'DOK-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function resetUserPassword(Request $request)
    {
        $request->validate([
            'userid' => ['required', 'integer', 'exists:users,id'],
            'new_password' => ['required', 'min:8'],
        ]);

        $user = User::findOrFail($request->integer('userid'));
        $user->password = Hash::make($request->string('new_password'));
        $user->save();

        return back()->with('success', 'Password user berhasil diperbarui.');
    }

    public function destroy(string $id, string $type)
    {
        $validatedId = filter_var($id, FILTER_VALIDATE_INT);
        abort_if($validatedId === false, 404);

        $class = match ($type) {
            'users' => User::class, 'coa' => Coa::class, 'kategori' => Category::class,
            'lokasi' => Location::class, 'barang' => Item::class, 'supplier' => Supplier::class, 'customer' => Customer::class,
            'doctor' => Doctor::class, 'pegawai' => Employee::class, 'rekening' => FinancialAccount::class,
            'erp' => ErpTransactionCode::class, default => abort(404),
        };
        $model = $class::findOrFail($validatedId);
        if ($type === 'lokasi') {
            if (ItemStock::where('location_id', $model->id)->where('quantity', '>', 0)->exists()) {
                throw ValidationException::withMessages([
                    'location' => 'Lokasi tidak dapat dihapus karena masih memiliki stok barang.',
                ]);
            }

            if ($model->customer_id) {
                Customer::whereKey($model->customer_id)
                    ->where('location_id', $model->id)
                    ->update(['location_id' => null]);
            }
        }
        $model->delete();
        return back()->with('success', 'Data berhasil dihapus.');
    }
}
