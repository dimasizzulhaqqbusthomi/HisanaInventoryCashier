<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: sans-serif; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #dc2626; padding-bottom: 10px; margin-bottom: 20px; }
        .period-badge { display: inline-block; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; border-radius: 6px; padding: 4px 12px; font-size: 9px; font-weight: bold; margin-top: 6px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f8f9fa; font-size: 9px; padding: 10px; border: 1px solid #ddd; text-transform: uppercase; }
        td { padding: 8px; border: 1px solid #ddd; font-size: 9px; }
        .trx-code { color: #dc2626; font-weight: bold; }
        .qty-plus { color: #16a34a; font-weight: bold; }
        .footer-total { margin-top: 16px; text-align: right; font-size: 11px; font-weight: bold; color: #333; }
    </style>
</head>
<body>
    <div class="header">
        <h1 style="color: #dc2626; margin: 0;">HISANA FRIED CHICKEN</h1>
        <p style="font-size: 12px; margin: 5px 0; font-weight: bold;">LOG HISTORI STOK MASUK</p>
        <span class="period-badge">Periode: {{ \Carbon\Carbon::parse($start)->format('d M Y') }} &mdash; {{ \Carbon\Carbon::parse($end)->format('d M Y') }}</span>
        <p style="font-size: 8px; color: #666; margin-top: 4px;">Dicetak pada: {{ $date }}</p>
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
            @forelse($logs as $log)
            <tr>
                <td>
                    <span class="trx-code">{{ $log->reference_code }}</span><br>
                    <small>{{ $log->entry_date?->format('d M Y H:i') ?? '-' }}</small>
                </td>
                <td>
                    <strong>{{ $log->item->name }}</strong><br>
                    <small>{{ $log->item->sku }}</small>
                </td>
                <td>{{ $log->supplier->name ?? '-' }}</td>
                <td class="qty-plus" style="text-align: right;">+{{ $log->quantity }} {{ $log->item->unit }}</td>
                <td style="text-align: right;">
                    Rp {{ number_format($log->total_cost, 0, ',', '.') }}<br>
                    <small style="color: #999;">Rata-rata: Rp {{ number_format($log->quantity > 0 ? $log->total_cost / $log->quantity : 0, 0, ',', '.') }}</small>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="text-align: center; color: #999; padding: 20px;">Tidak ada data pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-total">
        Total Pengeluaran: Rp {{ number_format($totalCost, 0, ',', '.') }}
        &nbsp;|&nbsp; {{ $logs->count() }} Transaksi
    </div>
</body>
</html>