<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Slip Gaji - {{ $payroll->employee?->name ?: 'Pegawai' }}</title>
    <style>
        * { box-sizing: border-box; }
        @page { size: 58mm auto; margin: 2mm; }
        body {
            width: 54mm;
            max-width: 100%;
            margin: 0 auto;
            color: #111;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9px;
            line-height: 1.35;
        }
        .receipt { width: 100%; }
        .center { text-align: center; }
        .right { text-align: right; }
        .muted { color: #555; }
        .company-logo { display: block; max-width: 24mm; max-height: 16mm; margin: 0 auto 4px; object-fit: contain; }
        .company-name { font-size: 11px; font-weight: 700; }
        .company-details { margin-top: 2px; font-size: 8px; }
        .divider { border-top: 1px dashed #333; margin: 6px 0; }
        .receipt-title { margin-top: 3px; font-size: 11px; font-weight: 700; }
        .identity { margin: 6px 0; }
        .section-title { margin: 6px 0 2px; padding: 2px 3px; background: #eee; font-weight: 700; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1px 0; vertical-align: top; }
        td:first-child { padding-right: 3px; }
        .amount { white-space: nowrap; text-align: right; }
        .total td { border-top: 1px solid #333; padding-top: 3px; font-weight: 700; }
        .net { margin: 7px 0 3px; padding: 5px 2px; border-top: 1px dashed #333; border-bottom: 1px dashed #333; font-size: 11px; font-weight: 700; }
        .note { margin-top: 8px; font-size: 8px; }
        .actions { width: min(100% - 24px, 420px); margin: 16px auto; text-align: right; }
        .print-button { border: 0; border-radius: 4px; padding: 8px 12px; background: #0d6efd; color: #fff; cursor: pointer; font-size: 14px; }
        @media screen {
            body { margin: 16px auto; padding: 4mm; background: #fff; box-shadow: 0 1px 8px #0002; }
        }
        @media print {
            html, body { width: 54mm; margin: 0; padding: 0; box-shadow: none; }
            .actions { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button class="print-button" type="button" onclick="window.print()">Cetak Slip</button>
    </div>
    <main class="receipt">
        <header class="center">
            @if($setting?->path_logo)
                <img class="company-logo" src="{{ asset($setting->path_logo) }}" alt="Logo {{ $setting->nama_perusahaan ?: 'perusahaan' }}">
            @endif
            <div class="company-name">{{ $setting?->nama_perusahaan ?: 'PT Pandawa' }}</div>
            @if($setting?->alamat || $setting?->telepon)
                <div class="company-details muted">
                    @if($setting?->alamat){{ $setting->alamat }}@endif
                    @if($setting?->alamat && $setting?->telepon)<br>@endif
                    @if($setting?->telepon){{ $setting->telepon }}@endif
                </div>
            @endif
            <div class="receipt-title">SLIP GAJI</div>
            <div>{{ $payroll->period->translatedFormat('F Y') }}</div>
        </header>

        <div class="divider"></div>
        <div class="identity">
            <div><strong>Pegawai:</strong> {{ $payroll->employee?->name ?: 'Pegawai dihapus' }}</div>
            <div><strong>ID:</strong> {{ $payroll->employee?->employee_no ?: '-' }}</div>
            @if($payroll->employee?->position)
                <div><strong>Jabatan:</strong> {{ $payroll->employee->position }}</div>
            @endif
            <div><strong>No. Slip:</strong> PAY-{{ $payroll->id }}</div>
        </div>

        <div class="section-title">Pendapatan</div>
        <table>
            <tbody>
                <tr><td>Gaji</td><td class="amount">Rp {{ number_format((float) $payroll->base_salary, 0, ',', '.') }}</td></tr>
                <tr><td>Pulsa</td><td class="amount">Rp {{ number_format((float) $payroll->communication_allowance, 0, ',', '.') }}</td></tr>
                <tr><td>Makan</td><td class="amount">Rp {{ number_format((float) $payroll->meal_allowance, 0, ',', '.') }}</td></tr>
                <tr><td>Expense</td><td class="amount">Rp {{ number_format((float) $payroll->expense_allowance, 0, ',', '.') }}</td></tr>
                <tr><td>Bonus</td><td class="amount">Rp {{ number_format((float) $payroll->bonus_amount, 0, ',', '.') }}</td></tr>
                <tr><td>Reimbursement</td><td class="amount">Rp {{ number_format((float) $payroll->reimbursement_amount, 0, ',', '.') }}</td></tr>
                <tr class="total"><td>Total Pendapatan</td><td class="amount">Rp {{ number_format($payroll->grossTotal(), 0, ',', '.') }}</td></tr>
            </tbody>
        </table>

        <div class="section-title">Potongan</div>
        <table>
            <tbody>
                <tr><td>Pinjaman</td><td class="amount">Rp {{ number_format((float) $payroll->loan_deduction, 0, ',', '.') }}</td></tr>
                <tr><td>Asuransi</td><td class="amount">Rp {{ number_format((float) $payroll->insurance_deduction, 0, ',', '.') }}</td></tr>
                <tr><td>Zakat</td><td class="amount">Rp {{ number_format((float) $payroll->zakat_deduction, 0, ',', '.') }}</td></tr>
                <tr class="total"><td>Total Potongan</td><td class="amount">Rp {{ number_format($payroll->totalDeductions(), 0, ',', '.') }}</td></tr>
            </tbody>
        </table>

        <div class="net center">
            <div>GAJI BERSIH</div>
            <div>Rp {{ number_format($payroll->netTotal(), 0, ',', '.') }}</div>
        </div>
        <div class="note center muted">Slip ini dicetak secara otomatis pada {{ now()->translatedFormat('d F Y') }}.</div>
    </main>
</body>
</html>
