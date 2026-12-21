@extends('layouts.app')
@section('content')
@php
    $editing = isset($invoice);
    $discountPercent = $editing && (float) $invoice->subtotal > 0
        ? round((float) $invoice->discount / (float) $invoice->subtotal * 100, 6)
        : 0;
    $taxableSubtotal = $editing ? max(0, (float) $invoice->subtotal - (float) $invoice->discount) : 0;
    $taxPercent = $taxableSubtotal > 0 ? round((float) $invoice->tax / $taxableSubtotal * 100, 6) : 0;
    $formLines = old('items', $editing
        ? $invoice->items->map(fn ($line) => $line->only(['item_id', 'description', 'batch_no', 'quantity', 'unit', 'unit_price', 'discount', 'tax']))->all()
        : [['item_id' => '', 'description' => '', 'batch_no' => '', 'quantity' => 1, 'unit' => 'pcs', 'unit_price' => 0, 'discount' => 0, 'tax' => 0]]);
    $formLines = array_values($formLines);
@endphp
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">{{ $editing ? 'Edit Invoice '.$invoice->invoice_no : 'Form Invoice Baru' }}</h3>
    <a href="{{ route('invoices.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
</div>
<form id="invoiceForm" method="POST" action="{{ $editing ? route('invoices.update', $invoice) : route('invoices.store') }}" class="card card-outline card-primary">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label">Tanggal Invoice *</label><input name="invoice_date" type="date" class="form-control form-control-sm" value="{{ old('invoice_date', $editing ? $invoice->invoice_date->toDateString() : now()->toDateString()) }}" required></div>
            <div class="col-md-5"><label class="form-label">Customer / Rumah Sakit *</label><select name="customer_id" id="customerId" class="form-select form-select-sm" required><option value="">Pilih customer</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected((string) old('customer_id', $editing ? $invoice->customer_id : '') === (string) $customer->id)>{{ $customer->code }} - {{ $customer->name }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Dokter</label><select name="doctor_id" id="doctorId" class="form-select form-select-sm"><option value="">Tanpa dokter</option>@foreach($doctors as $doctor)<option value="{{ $doctor->id }}" data-customer="{{ $doctor->customer_id }}" data-fee="{{ $doctor->fee_percent }}" @selected((string) old('doctor_id', $editing ? $invoice->doctor_id : '') === (string) $doctor->id)>{{ $doctor->name }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Nama Pasien</label><input name="patient_name" maxlength="150" class="form-control form-control-sm" value="{{ old('patient_name', $editing ? $invoice->patient_name : '') }}"></div>
            <div class="col-md-3"><label class="form-label">Penjamin</label><select name="guarantor" class="form-select form-select-sm" required>
                @foreach(['bpjs' => 'BPJS', 'jasaraharja' => 'Jasa Raharja', 'non_asuransi' => 'Non Asuransi'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('guarantor', $editing ? $invoice->guarantor : 'jasaraharja') === $value)>{{ $label }}</option>
                @endforeach
            </select></div>
            <div class="col-md-3"><label class="form-label">Metode Pembayaran *</label><select name="payment_method" id="paymentMethod" class="form-select form-select-sm" required><option value="cash" @selected(old('payment_method', $editing ? $invoice->payment_method : 'cash') === 'cash')>Cash</option><option value="tempo" @selected(old('payment_method', $editing ? $invoice->payment_method : 'cash') === 'tempo')>Tempo</option></select></div>
            <div class="col-md-3" id="dueDateGroup"><label class="form-label">Tanggal Jatuh Tempo *</label><input name="due_date" type="date" class="form-control form-control-sm" value="{{ old('due_date', $editing ? $invoice->due_date?->toDateString() : '') }}"></div>
            <div class="col-md-6"><label class="form-label">Rekening / Kas</label><select name="financial_account_id" class="form-select form-select-sm"><option value="">Pilih rekening</option>@foreach($accounts as $account)<option value="{{ $account->id }}" @selected((string) old('financial_account_id', $editing ? $invoice->financial_account_id : '') === (string) $account->id)>{{ $account->bank_name ?: $account->name }}{{ $account->account_number ? ' - '.$account->account_number : '' }}</option>@endforeach</select></div>
        </div>
        <div class="table-responsive mt-4">
            <table class="table table-sm table-bordered align-middle" id="invoiceLines">
                <thead><tr><th style="width:32px">No</th><th style="min-width:220px">Nama Barang</th><th style="width:150px">No. Batch</th><th>Jenis Harga</th><th style="width:80px">Qty</th><th style="width:80px">Satuan</th><th style="width:130px">Harga Satuan</th><th style="width:110px">Diskon</th><th style="width:110px">Pajak</th><th style="width:40px"></th></tr></thead>
                <tbody>
                    @foreach($formLines as $index => $line)
                    <tr>
                        <td class="line-no text-center">{{ $loop->iteration }}</td>
                        <td><select name="items[{{ $index }}][item_id]" class="form-select form-select-sm item-select" required><option value="">Pilih barang</option>@foreach($items as $item)<option value="{{ $item->id }}" data-name="{{ $item->name }}" data-unit="{{ $item->unit }}" data-price1="{{ $item->sale_price }}" data-price2="{{ $item->sale_price_2 }}" @selected((string) ($line['item_id'] ?? '') === (string) $item->id)>{{ $item->code }} - {{ $item->name }}</option>@endforeach</select><input name="items[{{ $index }}][description]" type="hidden" value="{{ $line['description'] ?? '' }}"></td>
                        <td><input name="items[{{ $index }}][batch_no]" class="form-control form-control-sm" placeholder="No. batch" value="{{ $line['batch_no'] ?? '' }}"></td>
                        <td><select class="form-select form-select-sm price-type"><option value="1">Harga Jual 1</option><option value="2">Harga Jual 2</option></select></td>
                        <td><input name="items[{{ $index }}][quantity]" type="number" inputmode="decimal" step=".001" min=".001" value="{{ format_quantity_input($line['quantity'] ?? 1) }}" class="form-control form-control-sm" required></td>
                        <td><input name="items[{{ $index }}][unit]" class="form-control form-control-sm" value="{{ $line['unit'] ?? 'pcs' }}"></td>
                        <td><input name="items[{{ $index }}][unit_price]" type="number" inputmode="decimal" step=".01" min="0" value="{{ $line['unit_price'] ?? 0 }}" class="form-control form-control-sm" required></td>
                        <td><input name="items[{{ $index }}][discount]" type="number" inputmode="decimal" step=".01" min="0" value="{{ $line['discount'] ?? 0 }}" class="form-control form-control-sm"></td>
                        <td><input name="items[{{ $index }}][tax]" type="number" inputmode="decimal" step=".01" min="0" value="{{ $line['tax'] ?? 0 }}" class="form-control form-control-sm"></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger remove-line" @disabled(count($formLines) < 2)>×</button></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" id="addInvoiceLine">Tambah Baris</button>
        <div class="row g-3 mt-3">
            <div class="col-md-3"><label class="form-label">Diskon Invoice (%)</label><div class="input-group input-group-sm"><input name="discount_percent" type="number" inputmode="decimal" step="any" min="0" max="100" value="{{ old('discount_percent', $discountPercent) }}" class="form-control"><span class="input-group-text">%</span></div><small class="text-muted">Nominal: <span id="discountAmountPreview">Rp 0</span></small></div>
            <div class="col-md-3"><label class="form-label">Pajak / PPN (%)</label><div class="input-group input-group-sm"><input name="tax_percent" type="number" inputmode="decimal" step="any" min="0" max="100" value="{{ old('tax_percent', $taxPercent) }}" class="form-control"><span class="input-group-text">%</span></div><small class="text-muted">Nominal: <span id="taxAmountPreview">Rp 0</span></small></div>
            <div class="col-md-6"><label class="form-label">Catatan</label><input name="notes" class="form-control form-control-sm" value="{{ old('notes', $editing ? $invoice->notes : '') }}"></div>
        </div>
        <div class="row justify-content-end mt-3">
            <div class="col-md-5">
                <table class="table table-sm mb-0">
                    <tr><th class="text-end">Sub Total</th><td class="text-end" id="subtotalPreview">Rp 0</td></tr>
                    <tr><th class="text-end">Diskon</th><td class="text-end" id="discountPreview">Rp 0</td></tr>
                    <tr><th class="text-end">PPN</th><td class="text-end" id="taxPreview">Rp 0</td></tr>
                    <tr class="table-primary"><th class="text-end">Total</th><td class="text-end fw-bold" id="grandTotalPreview">Rp 0</td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="card-footer"><button class="btn btn-primary">{{ $editing ? 'Simpan Perubahan' : 'Simpan Invoice' }}</button></div>
</form>
@endsection
@push('scripts')
<script>
let invoiceLine={{ count($formLines) }};
const itemOptions=`<option value="">Pilih barang</option>@foreach($items as $item)<option value="{{ $item->id }}" data-name="{{ $item->name }}" data-unit="{{ $item->unit }}" data-price1="{{ $item->sale_price }}" data-price2="{{ $item->sale_price_2 }}">{{ $item->code }} - {{ $item->name }}</option>@endforeach`;
const methodSelect=document.getElementById('paymentMethod');
const dueDateGroup=document.getElementById('dueDateGroup');
const dueDateInput=document.querySelector('[name="due_date"]');
function updatePaymentFields(){const tempo=methodSelect.value==='tempo';dueDateGroup.hidden=!tempo;dueDateInput.required=tempo}
methodSelect.addEventListener('change',updatePaymentFields);updatePaymentFields();
const customerSelect=document.getElementById('customerId'),doctorSelect=document.getElementById('doctorId');
function filterDoctors(){
 const customerId=customerSelect.value;
 [...doctorSelect.options].forEach(option=>{option.hidden=!!option.value&&!!customerId&&option.dataset.customer!==customerId;option.disabled=option.hidden});
 if(doctorSelect.selectedOptions[0]?.hidden)doctorSelect.value='';
 $(doctorSelect).trigger('change');
}
$(customerSelect).on('change',filterDoctors);filterDoctors();
document.getElementById('addInvoiceLine').onclick=()=>{
 const row=document.createElement('tr');row.innerHTML=`<td class="line-no text-center"></td><td><select name="items[${invoiceLine}][item_id]" class="form-select form-select-sm item-select" required>${itemOptions}</select><input name="items[${invoiceLine}][description]" type="hidden"></td><td><input name="items[${invoiceLine}][batch_no]" class="form-control form-control-sm" placeholder="No. batch"></td><td><select class="form-select form-select-sm price-type"><option value="1">Harga Jual 1</option><option value="2">Harga Jual 2</option></select></td><td><input name="items[${invoiceLine}][quantity]" type="number" inputmode="decimal" step=".001" min=".001" value="1" class="form-control form-control-sm" required></td><td><input name="items[${invoiceLine}][unit]" class="form-control form-control-sm" value="pcs"></td><td><input name="items[${invoiceLine}][unit_price]" type="number" inputmode="decimal" step=".01" min="0" value="0" class="form-control form-control-sm" required></td><td><input name="items[${invoiceLine}][discount]" type="number" inputmode="decimal" step=".01" min="0" value="0" class="form-control form-control-sm"></td><td><input name="items[${invoiceLine}][tax]" type="number" inputmode="decimal" step=".01" min="0" value="0" class="form-control form-control-sm"></td><td><button type="button" class="btn btn-sm btn-danger remove">×</button></td>`;
 document.querySelector('#invoiceLines tbody').append(row);row.querySelector('.remove').onclick=()=>{row.remove();renumberLines();calculateInvoice();};invoiceLine++;renumberLines();calculateInvoice();
};
document.querySelectorAll('.remove-line').forEach(button=>button.addEventListener('click',()=>{if(document.querySelectorAll('#invoiceLines tbody tr').length>1){button.closest('tr').remove();renumberLines();calculateInvoice()}}));
$(document).on('change', '#invoiceLines .item-select, #invoiceLines .price-type', function(){
 const row=this.closest('tr'),select=row.querySelector('.item-select'),option=select.selectedOptions[0];
 if(this.matches('.item-select')&&option){row.querySelector('input[name$="[description]"]').value=option.dataset.name||'';row.querySelector('input[name$="[unit]"]').value=option.dataset.unit||'pcs'}
 if(option){const type=row.querySelector('.price-type').value;row.querySelector('input[name$="[unit_price]"]').value=type==='2'?option.dataset.price2||0:option.dataset.price1||0}
 calculateInvoice();
});
function renumberLines(){document.querySelectorAll('#invoiceLines tbody tr').forEach((row,index)=>row.querySelector('.line-no').textContent=index+1)}
function formatRupiah(value){return 'Rp '+(Number(value)||0).toLocaleString('id-ID',{maximumFractionDigits:2})}
function roundMoney(value){return Math.round((value+Number.EPSILON)*100)/100}
function calculateInvoice(){
 let subtotal=0;
 document.querySelectorAll('#invoiceLines tbody tr').forEach(row=>{
  const qty=parseFloat(row.querySelector('input[name$="[quantity]"]')?.value)||0;
  const price=parseFloat(row.querySelector('input[name$="[unit_price]"]')?.value)||0;
  const discount=parseFloat(row.querySelector('input[name$="[discount]"]')?.value)||0;
  const tax=parseFloat(row.querySelector('input[name$="[tax]"]')?.value)||0;
  subtotal+=(qty*price)-discount+tax;
 });
 const discountPercent=parseFloat(document.querySelector('[name="discount_percent"]')?.value)||0;
 const invoiceDiscount=roundMoney(subtotal*discountPercent/100);
 const taxableSubtotal=Math.max(0,subtotal-invoiceDiscount);
 const taxPercent=parseFloat(document.querySelector('[name="tax_percent"]')?.value)||0;
 const invoiceTax=roundMoney(taxableSubtotal*taxPercent/100);
 document.getElementById('subtotalPreview').textContent=formatRupiah(subtotal);
 document.getElementById('discountPreview').textContent=formatRupiah(invoiceDiscount);
 document.getElementById('discountAmountPreview').textContent=formatRupiah(invoiceDiscount);
 document.getElementById('taxPreview').textContent=formatRupiah(invoiceTax);
 document.getElementById('taxAmountPreview').textContent=formatRupiah(invoiceTax);
 document.getElementById('grandTotalPreview').textContent=formatRupiah(subtotal-invoiceDiscount+invoiceTax);
}
document.addEventListener('input',e=>{if(e.target.closest('#invoiceLines')||e.target.name==='discount_percent'||e.target.name==='tax_percent')calculateInvoice()});
document.querySelectorAll('#invoiceLines tbody .item-select').forEach(select=>{
 const option=select.selectedOptions[0],row=select.closest('tr');
 if(option&&option.value){row.querySelector('input[name$="[description]"]').value=option.dataset.name||''}
});
const invoiceForm=document.getElementById('invoiceForm');
invoiceForm.addEventListener('focusin',event=>{
 const input=event.target;
 if(input.matches('input[type="number"]')){
  input.dataset.selectOnFocusType=input.type;
  input.type='text';
  input.setSelectionRange(0,input.value.length);
 }
});
invoiceForm.addEventListener('focusout',event=>{
 const input=event.target;
 if(input.dataset.selectOnFocusType){
  input.type=input.dataset.selectOnFocusType;
  delete input.dataset.selectOnFocusType;
 }
});
calculateInvoice();
</script>
@endpush
