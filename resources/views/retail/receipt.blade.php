<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $sale->number }}</title>
    <style>
        @page { margin: 4mm; }
        body { font-family: ui-monospace, monospace; font-size: 11px; color: #1e293b; max-width: 80mm; margin: 0 auto; padding: 8px; }
        h1 { font-size: 13px; text-align: center; margin: 0 0 2px; }
        .muted { color: #64748b; }
        .center { text-align: center; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1px 0; vertical-align: top; }
        .right { text-align: right; }
        hr { border: none; border-top: 1px dashed #94a3b8; margin: 6px 0; }
        @media print { body { padding: 0; } }
    </style>
</head>
<body onload="window.print()">
    <h1>KDMP DIGITAL</h1>
    <div class="center muted">Minimarket Koperasi Desa Merah Putih</div>
    <div class="center muted">Mangunrekso</div>
    <hr>
    <table>
        <tr><td>No.</td><td class="right">{{ $sale->number }}</td></tr>
        <tr><td>Waktu</td><td class="right">{{ $sale->sold_at->format('d/m/Y H:i') }}</td></tr>
        <tr><td>Kasir</td><td class="right">{{ $sale->cashier?->name }}</td></tr>
    </table>
    <hr>
    <table>
        @foreach ($sale->items as $item)
            <tr><td colspan="2">{{ $item->product?->name }}</td></tr>
            <tr>
                <td class="muted">{{ rtrim(rtrim($item->quantity, '0'), '.') }} x Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                <td class="right">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
    </table>
    <hr>
    <table>
        <tr><td>Subtotal</td><td class="right">Rp {{ number_format((float) $sale->subtotal, 0, ',', '.') }}</td></tr>
        <tr><td>Diskon</td><td class="right">Rp {{ number_format((float) $sale->discount_total, 0, ',', '.') }}</td></tr>
        <tr><td><strong>Total</strong></td><td class="right"><strong>Rp {{ number_format((float) $sale->total, 0, ',', '.') }}</strong></td></tr>
        @foreach ($sale->payments as $payment)
            <tr>
                <td>{{ $payment->method === 'tunai' ? 'Tunai' : 'Non-tunai' }}</td>
                <td class="right">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        <tr><td>Kembalian</td><td class="right">Rp {{ number_format((float) $sale->change_total, 0, ',', '.') }}</td></tr>
    </table>
    <hr>
    <div class="center muted">Terima kasih telah berbelanja.<br>Struk ini dicetak oleh sistem KDMP DIGITAL.</div>
</body>
</html>
