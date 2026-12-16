<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h1 { font-size: 16px; margin: 0 0 2px; color: #123B70; }
        .muted { color: #64748b; font-size: 10px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border-bottom: 1px solid #cbd5e1; padding: 4px; text-align: left; }
        th { background: #f1f5f9; }
        .right { text-align: right; }
        .totals { margin-top: 12px; width: 60%; }
        .totals td { border: none; }
    </style>
</head>
<body>
    <h1>KDMP DIGITAL — {{ $title }}</h1>
    <div class="muted">Koperasi Desa Merah Putih Mangunrekso · Periode {{ $from }} s.d. {{ $to }}</div>

    <table>
        <thead><tr>@foreach ($headings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>@foreach ($row as $cell)<td class="{{ is_numeric($cell) ? 'right' : '' }}">{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($headings) }}">Belum ada data pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($totals !== [])
        <table class="totals">
            @foreach ($totals as $label => $value)
                <tr><td>{{ $label }}</td><td class="right"><strong>{{ $value }}</strong></td></tr>
            @endforeach
        </table>
    @endif

    <p class="muted" style="margin-top:16px">
        Dicetak dari sistem KDMP DIGITAL. Angka berasal dari jurnal posted; koreksi dilakukan melalui jurnal balik.
    </p>
</body>
</html>
