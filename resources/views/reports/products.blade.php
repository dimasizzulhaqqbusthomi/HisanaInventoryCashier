<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: sans-serif; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #dc2626; padding-bottom: 10px; }
        .brand { color: #dc2626; font-size: 24px; font-weight: bold; margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background-color: #f8f9fa; color: #444; font-size: 11px; padding: 10px; border: 1px solid #ddd; text-transform: uppercase; }
        td { padding: 8px; border: 1px solid #ddd; font-size: 11px; }
        .text-right { text-align: right; }
        .badge-low { color: #dc2626; font-weight: bold; }
        .summary { margin-top: 20px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h1 class="brand">HISANA FRIED CHICKEN</h1>
        <p style="font-size: 14px; margin: 5px 0; font-weight: bold;">LAPORAN PRODUK PENJUALAN</p>
        <span style="display: inline-block; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; border-radius: 6px; padding: 4px 12px; font-size: 9px; font-weight: bold; margin-top: 6px;">
            Periode: {{ \Carbon\Carbon::parse($start)->format('d M Y') }} &mdash; {{ \Carbon\Carbon::parse($end)->format('d M Y') }}
        </span>
        <p style="font-size: 10px; color: #666; margin-top: 4px;">Dicetak pada: {{ $date }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th width="8%">No</th>
                <th>Nama Produk</th>
                <th>Kategori</th>
                <th>Harga Jual</th>
                <th>Stok</th>
                <th>Total Nilai</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $index => $product)
            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td><strong>{{ $product->name }}</strong></td>
                <td>{{ $product->category->name }}</td>
                <td class="text-right">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                <td class="text-right {{ $product->stock <= 5 ? 'badge-low' : '' }}">
                    {{ $product->stock }}
                </td>
                <td class="text-right">Rp {{ number_format($product->price * $product->stock, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #fef2f2; font-weight: bold;">
                <td colspan="4" class="text-right">TOTAL KESELURUHAN</td>
                <td class="text-right">{{ $totalStock }}</td>
                <td class="text-right">Rp {{ number_format($totalValue, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="summary">
        <p>* Stok berwarna merah menandakan stok kritis (<= 5 item).</p>
    </div>
</body>
</html>