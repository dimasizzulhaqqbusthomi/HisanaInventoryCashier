<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: sans-serif; }
        .header { text-align: center; border-bottom: 2px solid #dc2626; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #f8f9fa; font-size: 10px; padding: 10px; border: 1px solid #ddd; text-transform: uppercase; }
        td { padding: 8px; border: 1px solid #ddd; font-size: 10px; }
        .sku { color: #dc2626; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1 style="color: #dc2626; margin: 0;">HISANA FRIED CHICKEN</h1>
        <p style="font-size: 14px; margin: 5px 0; font-weight: bold;">LAPORAN DATA BARANG / INVENTARIS</p>
        <span style="display: inline-block; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; border-radius: 6px; padding: 4px 12px; font-size: 9px; font-weight: bold; margin-top: 6px;">
            Periode: {{ \Carbon\Carbon::parse($start)->format('d M Y') }} &mdash; {{ \Carbon\Carbon::parse($end)->format('d M Y') }}
        </span>
        <p style="font-size: 10px; color: #666; margin-top: 4px;">Dicetak pada: {{ $date }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Nama Barang</th>
                <th>Supplier</th>
                <th>Kategori</th>
                <th>Stok Tersisa</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
            <tr>
                <td class="sku">{{ $item->sku }}</td>
                <td><strong>{{ $item->name }}</strong></td>
                <td>{{ $item->supplier->name ?? '-' }}</td>
                <td>{{ $item->category->name ?? '-' }}</td>
                <td style="text-align: right;">{{ $item->stock }} {{ $item->unit }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>