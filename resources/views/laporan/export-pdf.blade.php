<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#222}
        h2{margin:0 0 4px}
        h3{margin:0 0 3px}
        small{color:#666}
        .company{border-bottom:1px solid #888;padding-bottom:8px;margin-bottom:12px}
        .company-details{color:#555;line-height:1.4}
        table{width:100%;border-collapse:collapse;margin-top:16px}
        th,td{border:1px solid #aaa;padding:6px;vertical-align:top}
        th{background:#e9ecef;text-align:left}
        .number{text-align:right}
        .signature{margin:32px 35px 0 0;text-align:center;float:right;min-width:220px;page-break-inside:avoid}
        .signature-line{height:55px}
        .signature-name{font-weight:bold;text-decoration:underline}
    </style>
</head>
<body>
    <div class="company">
        <h3>{{ $setting?->nama_perusahaan ?: 'PT Pandawa' }}</h3>
        <div class="company-details">
            {{ $setting?->alamat }}<br>
            {{ $setting?->telepon }}@if($setting?->npwp) | NPWP: {{ $setting->npwp }}@endif
        </div>
    </div>
    <h2>{{ $title }}</h2>
    <small>Dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name ?? 'System' }}</small>
    <table>
        <thead><tr>@foreach($headers as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($row as $index => $cell)
                        @php($isQuantity = in_array(strtolower(trim($headers[$index] ?? '')), ['qty', 'saldo', 'stok'], true))
                        <td class="{{ is_numeric($cell) ? 'number' : '' }}">{{ is_numeric($cell) ? ($isQuantity ? format_quantity($cell) : number_format($cell, 2, ',', '.')) : $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headers) }}">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="signature">
        {{ $setting?->nama_perusahaan ?: 'PT Pandawa' }}
        <div class="signature-line"></div>
        @if($setting?->nama_direktur)<div class="signature-name">{{ $setting->nama_direktur }}</div>@endif
        Direktur
    </div>
</body>
</html>
