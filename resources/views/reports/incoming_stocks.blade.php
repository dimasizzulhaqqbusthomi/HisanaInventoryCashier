<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: sans-serif; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #dc2626; padding-bottom: 10px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f8f9fa; font-size: 9px; padding: 10px; border: 1px solid #ddd; text-transform: uppercase; }
        td { padding: 8px; border: 1px solid #ddd; font-size: 9px; }
        .trx-code { color: #dc2626; font-weight: bold; }
        .qty-plus { color: #16a34a; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1 style="color: #dc2626; margin: 0;">HISANA FRIED CHICKEN</h1>
        <p style="font-size: 12px; margin: 5px 0; font-weight: bold;">LOG HISTORI STOK MASUK</p>
        <p style="font-size: 8px; color: #666;">Dicetak pada: {{ $date }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Waktu & Ref</th>
                <th>Informasi Barang</th>
                <th>Supplier</th>
                <th>Qty Masuk</th>
                <th>Total Biaya</th>
            </tr>
        </thead>
        <tbody>
            @foreach($logs as $log)
            <tr>
                <td>
                    <span class="trx-code">{{ $log->reference_code }}</span><br>
                    <small>{{ $log->created_at?->format('d M Y') ?? '-' }}</small>
                </td>
                <td>
                    <strong>{{ $log->item->name }}</strong><br>
                    <small>{{ $log->item->sku }}</small>
                </td>
                <td>{{ $log->supplier->name ?? '-' }}</td>
                <td class="qty-plus" style="text-align: right;">+{{ $log->quantity }} {{ $log->item->unit }}</td>
                <td style="text-align: right;">
                    Rp {{ number_format($log->total_cost, 0, ',', '.') }}<br>
                    <small style="color: #999;">Rata-rata: Rp {{ number_format($log->total_cost / $log->quantity, 0, ',', '.') }}</small>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>