<?php

namespace App\Http\Controllers;

use App\Models\CashTransaction;
use App\Models\Coa;
use App\Models\ErpTransactionCode;
use App\Models\FinancialAccount;
use App\Services\AuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class CashTransactionController extends Controller
{
    public function index(string $direction)
    {
        abort_unless(in_array($direction, ['in', 'out'], true), 404);
        $previewDate = request()->session()->getOldInput('transaction_date', now()->toDateString());

        if (! is_string($previewDate)
            || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $previewDate)
            || ! checkdate((int) substr($previewDate, 5, 2), (int) substr($previewDate, 8, 2), (int) substr($previewDate, 0, 4))) {
            $previewDate = now()->toDateString();
        }

        $rows = CashTransaction::with($direction === 'in'
            ? ['coa', 'erpCode', 'createdBy']
            : ['details.coa', 'createdBy'])
            ->where('direction', $direction)
            ->latest()
            ->get();
        $editingTransaction = $direction === 'out'
            ? $rows->firstWhere('id', request()->session()->getOldInput('editing_transaction_id'))
            : null;

        return view($direction === 'out' ? 'transaksi.cash-out' : 'transaksi.cash', [
            'direction' => $direction,
            'rows' => $rows,
            'editingTransaction' => $editingTransaction,
            'coas' => Coa::orderBy('code')->get(),
            'codes' => $direction === 'in'
                ? ErpTransactionCode::where('direction', $direction)
                    ->where('is_active', true)
                    ->orderBy('code')
                    ->get()
                : collect(),
            'nextTransactionNo' => $direction === 'out'
                ? $this->nextTransactionNumber('out', $previewDate)
                : null,
            'accounts' => FinancialAccount::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function number(Request $request)
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        return response()->json([
            'transaction_no' => $this->nextTransactionNumber('out', $validated['date']),
        ]);
    }

    public function store(Request $request, string $direction, AuditService $audit)
    {
        abort_unless(in_array($direction, ['in', 'out'], true), 404);

        $rules = [
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'financial_account_id' => ['nullable', 'integer', 'exists:financial_accounts,id'],
        ];

        if ($direction === 'out') {
            $rules += [
                'transaction_name' => ['required', 'string', 'max:255'],
                'payment_method' => ['required', 'in:cash,tempo'],
                'due_date' => ['nullable', 'required_if:payment_method,tempo', 'date_format:Y-m-d', 'after_or_equal:transaction_date'],
                'receipt' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:3072'],
                'details' => ['required', 'array', 'min:1'],
                'details.*.coa_id' => ['required', 'integer', 'exists:coas,id'],
                'details.*.description' => ['required', 'string', 'max:255'],
                'details.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001'],
                'details.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            ];
        } else {
            $rules += [
                'amount' => ['required', 'numeric', 'min:0.01'],
                'description' => ['required', 'string', 'max:255'],
                'coa_id' => ['required', 'integer', 'exists:coas,id'],
            ];
            $rules['erp_code_id'] = ['nullable', 'integer', 'exists:erp_transaction_codes,id'];
        }

        $validated = $request->validate($rules);
        $detailRows = $direction === 'out'
            ? collect($validated['details'])->map(function (array $detail): array {
                $subtotal = round((float) $detail['quantity'] * (float) $detail['unit_price'], 2);

                return $detail + ['subtotal' => $subtotal];
            })
            : collect();
        $grandTotal = $direction === 'out'
            ? round($detailRows->sum('subtotal'), 2)
            : (float) $validated['amount'];
        $compressedReceipt = $direction === 'out'
            ? $this->compressReceipt($request->file('receipt'))
            : null;
        $attachmentPath = null;

        try {
            $transaction = DB::transaction(function () use ($validated, $direction, $request, $compressedReceipt, $detailRows, $grandTotal, &$attachmentPath): CashTransaction {
                $transactionNo = $this->reserveTransactionNumber($direction, $validated['transaction_date']);

                if ($compressedReceipt !== null) {
                    $dateFolder = date('Y/m', strtotime($validated['transaction_date']));
                    $attachmentPath = 'cash-transactions/'.$dateFolder.'/'.str_replace('-', '', $transactionNo).'.jpg';

                    if (! Storage::disk('private')->put($attachmentPath, $compressedReceipt)) {
                        throw new RuntimeException('Bukti nota gagal disimpan.');
                    }
                }

                $transaction = CashTransaction::create([
                    'transaction_no' => $transactionNo,
                    'transaction_date' => $validated['transaction_date'],
                    'transaction_name' => $validated['transaction_name'] ?? null,
                    'direction' => $direction,
                    'payment_method' => $direction === 'out' ? $validated['payment_method'] : 'cash',
                    'due_date' => $direction === 'out' && $validated['payment_method'] === 'tempo'
                        ? $validated['due_date']
                        : null,
                    'attachment_path' => $attachmentPath,
                    'coa_id' => $direction === 'in' ? ($request->integer('coa_id') ?: null) : null,
                    'erp_code_id' => $direction === 'in' ? ($request->integer('erp_code_id') ?: null) : null,
                    'financial_account_id' => $request->integer('financial_account_id') ?: null,
                    'amount' => $grandTotal,
                    'description' => $direction === 'out' ? $validated['transaction_name'] : $validated['description'],
                    'created_by' => auth()->id(),
                ]);

                if ($direction === 'out') {
                    $transaction->details()->createMany($detailRows->map(fn (array $detail): array => [
                        'coa_id' => $detail['coa_id'],
                        'description' => $detail['description'],
                        'quantity' => $detail['quantity'],
                        'unit_price' => $detail['unit_price'],
                        'subtotal' => $detail['subtotal'],
                    ])->all());
                }
                if ($request->integer('financial_account_id')) {
                    $account = FinancialAccount::lockForUpdate()->findOrFail($request->integer('financial_account_id'));
                    $direction === 'in'
                        ? $account->increment('current_balance', $grandTotal)
                        : $account->decrement('current_balance', $grandTotal);
                }

                return $transaction;
            });
        } catch (Throwable $exception) {
            if ($attachmentPath !== null) {
                Storage::disk('private')->delete($attachmentPath);
            }

            throw $exception;
        }

        $audit->record(
            $transaction,
            'created',
            null,
            $transaction->toArray(),
            strtoupper($direction === 'in' ? 'Penerimaan' : 'Pengeluaran').' dicatat.'
        );
        $printRoute = $direction === 'in' ? 'cash.in.print' : 'cash.out.print';

        return back()->with('success', 'Transaksi kas berhasil disimpan.')
            ->with('print_url', route($printRoute, $transaction));
    }

    public function edit(CashTransaction $transaction)
    {
        abort_unless($transaction->direction === 'out', 404);
        $transaction->load('details');
        $details = $transaction->details->map(fn ($detail): array => [
            'coa_id' => $detail->coa_id,
            'description' => $detail->description,
            'quantity' => $detail->quantity,
            'unit_price' => $detail->unit_price,
        ]);

        if ($details->isEmpty()) {
            $details->push([
                'coa_id' => $transaction->coa_id,
                'description' => $transaction->description,
                'quantity' => '1',
                'unit_price' => $transaction->amount,
            ]);
        }

        return response()->json([
            'transaction_no' => $transaction->transaction_no,
            'transaction_date' => $transaction->transaction_date->format('Y-m-d'),
            'transaction_name' => $transaction->transaction_name ?: $transaction->description,
            'payment_method' => $transaction->payment_method,
            'due_date' => $transaction->due_date?->format('Y-m-d'),
            'attachment_url' => $transaction->attachment_path
                ? route('cash.out.attachment', $transaction)
                : null,
            'details' => $details,
        ]);
    }

    public function update(Request $request, CashTransaction $transaction, AuditService $audit)
    {
        abort_unless($transaction->direction === 'out', 404);

        $validated = $request->validate([
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'transaction_name' => ['required', 'string', 'max:255'],
            'payment_method' => ['required', 'in:cash,tempo'],
            'due_date' => ['nullable', 'required_if:payment_method,tempo', 'date_format:Y-m-d', 'after_or_equal:transaction_date'],
            'receipt' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:3072'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.coa_id' => ['required', 'integer', 'exists:coas,id'],
            'details.*.description' => ['required', 'string', 'max:255'],
            'details.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001'],
            'details.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
        ]);

        $detailRows = collect($validated['details'])->map(function (array $detail): array {
            $subtotal = round((float) $detail['quantity'] * (float) $detail['unit_price'], 2);

            return $detail + ['subtotal' => $subtotal];
        });
        $grandTotal = round($detailRows->sum('subtotal'), 2);
        $compressedReceipt = $request->hasFile('receipt')
            ? $this->compressReceipt($request->file('receipt'))
            : null;
        $oldValues = $transaction->load('details')->toArray();
        $oldAttachmentPath = $transaction->attachment_path;
        $newAttachmentPath = null;

        try {
            DB::transaction(function () use ($validated, $transaction, $detailRows, $grandTotal, $compressedReceipt, &$newAttachmentPath): void {
                if ($compressedReceipt !== null) {
                    $dateFolder = date('Y/m', strtotime($validated['transaction_date']));
                    $newAttachmentPath = 'cash-transactions/'.$dateFolder.'/'.Str::uuid().'.jpg';

                    if (! Storage::disk('private')->put($newAttachmentPath, $compressedReceipt)) {
                        throw new RuntimeException('Bukti nota gagal disimpan.');
                    }
                }

                $transaction->update([
                    'transaction_date' => $validated['transaction_date'],
                    'transaction_name' => $validated['transaction_name'],
                    'payment_method' => $validated['payment_method'],
                    'due_date' => $validated['payment_method'] === 'tempo' ? $validated['due_date'] : null,
                    'attachment_path' => $newAttachmentPath ?? $transaction->attachment_path,
                    'amount' => $grandTotal,
                    'description' => $validated['transaction_name'],
                    'updated_by' => auth()->id(),
                ]);
                $transaction->details()->delete();
                $transaction->details()->createMany($detailRows->map(fn (array $detail): array => [
                    'coa_id' => $detail['coa_id'],
                    'description' => $detail['description'],
                    'quantity' => $detail['quantity'],
                    'unit_price' => $detail['unit_price'],
                    'subtotal' => $detail['subtotal'],
                ])->all());
            });
        } catch (Throwable $exception) {
            if ($newAttachmentPath !== null) {
                Storage::disk('private')->delete($newAttachmentPath);
            }

            throw $exception;
        }

        $transaction->refresh()->load('details');
        $audit->record(
            $transaction,
            'updated',
            $oldValues,
            $transaction->toArray(),
            'Pengeluaran diperbarui.'
        );

        if ($newAttachmentPath !== null && $oldAttachmentPath !== null
            && Storage::disk('private')->exists($oldAttachmentPath)
            && ! Storage::disk('private')->delete($oldAttachmentPath)) {
            throw new RuntimeException('Transaksi berhasil diperbarui, tetapi bukti nota lama gagal dihapus.');
        }

        return back()->with('success', 'Transaksi pengeluaran berhasil diperbarui.');
    }

    public function destroy(CashTransaction $transaction, AuditService $audit)
    {
        abort_unless($transaction->direction === 'out', 404);

        $transaction->load('details');
        $oldValues = $transaction->toArray();

        DB::transaction(function () use ($transaction, $audit, $oldValues): void {
            $audit->record($transaction, 'deleted', $oldValues, null, 'Pengeluaran dihapus.');
            $transaction->delete();
        });

        return back()->with('success', 'Transaksi pengeluaran berhasil dihapus.');
    }

    public function attachment(CashTransaction $transaction)
    {
        abort_unless($transaction->direction === 'out' && $transaction->attachment_path, 404);
        abort_unless(Storage::disk('private')->exists($transaction->attachment_path), 404);

        return Storage::disk('private')->download(
            $transaction->attachment_path,
            $transaction->transaction_no.'.jpg'
        );
    }

    public function print(CashTransaction $transaction, string $direction)
    {
        abort_unless($transaction->direction === $direction, 404);
        $transaction->load(['coa', 'erpCode', 'details.coa']);

        return Pdf::loadView('transaksi.print', [
            'type' => 'cash',
            'transaction' => $transaction,
            'setting' => \App\Models\Setting::first(),
        ])->setPaper('a4')->stream('nota-'.$transaction->transaction_no.'.pdf');
    }

    private function nextTransactionNumber(string $direction, string $date): string
    {
        $nextNumber = DB::table('cash_transaction_sequences')
            ->where('direction', $direction)
            ->where('transaction_date', $date)
            ->value('next_number');

        if ($nextNumber === null) {
            $nextNumber = CashTransaction::withTrashed()
                ->where('direction', $direction)
                ->whereDate('transaction_date', $date)
                ->count() + 1;
        }

        return $this->formatTransactionNumber($direction, $date, (int) $nextNumber);
    }

    private function reserveTransactionNumber(string $direction, string $date): string
    {
        $existingCount = CashTransaction::withTrashed()
            ->where('direction', $direction)
            ->where('transaction_date', $date)
            ->count();

        DB::table('cash_transaction_sequences')->insertOrIgnore([
            'direction' => $direction,
            'transaction_date' => $date,
            'next_number' => $existingCount + 1,
        ]);

        $sequence = DB::table('cash_transaction_sequences')
            ->where('direction', $direction)
            ->where('transaction_date', $date)
            ->lockForUpdate()
            ->first();

        if ($sequence === null) {
            throw new RuntimeException('Nomor nota tidak dapat dialokasikan.');
        }

        DB::table('cash_transaction_sequences')
            ->where('direction', $direction)
            ->where('transaction_date', $date)
            ->update(['next_number' => $sequence->next_number + 1]);

        return $this->formatTransactionNumber($direction, $date, (int) $sequence->next_number);
    }

    private function formatTransactionNumber(string $direction, string $date, int $number): string
    {
        $prefix = $direction === 'in' ? 'RCV' : 'PAY';

        return $prefix.'-'.str_replace('-', '', $date).'-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    private function compressReceipt(UploadedFile $file): string
    {
        $imageInfo = getimagesize($file->getRealPath());

        if ($imageInfo === false) {
            throw ValidationException::withMessages([
                'receipt' => 'Bukti nota harus berupa gambar yang valid.',
            ]);
        }

        [$width, $height] = $imageInfo;

        if ($width < 1 || $height < 1 || $width * $height > 25000000) {
            throw ValidationException::withMessages([
                'receipt' => 'Dimensi gambar bukti nota tidak boleh melebihi 25 megapiksel.',
            ]);
        }

        $contents = file_get_contents($file->getRealPath());
        $source = $contents === false ? false : imagecreatefromstring($contents);

        if ($source === false) {
            throw ValidationException::withMessages([
                'receipt' => 'Bukti nota tidak dapat dibaca sebagai gambar.',
            ]);
        }

        $scale = min(1, 2000 / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        $white = imagecolorallocate($target, 255, 255, 255);
        imagefill($target, 0, 0, $white);

        if (! imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height)) {
            imagedestroy($source);
            imagedestroy($target);

            throw new RuntimeException('Bukti nota gagal diproses untuk kompresi.');
        }

        ob_start();
        $encoded = imagejpeg($target, null, 78);
        $compressed = ob_get_clean();
        imagedestroy($source);
        imagedestroy($target);

        if (! $encoded || $compressed === false) {
            throw new RuntimeException('Bukti nota gagal dikompres.');
        }

        return $compressed;
    }
}
