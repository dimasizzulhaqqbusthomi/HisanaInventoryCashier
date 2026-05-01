<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: sans-serif; color: #333; line-height: 1.4; }
        .header { text-align: center; border-bottom: 2px solid #dc2626; padding-bottom: 10px; margin-bottom: 20px; }
        .brand { color: #dc2626; font-size: 24px; font-weight: bold; margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background-color: #f8f9fa; color: #444; font-size: 10px; padding: 8px; border: 1px solid #ddd; text-transform: uppercase; }
        td { padding: 6px; border: 1px solid #ddd; font-size: 10px; vertical-align: top; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        
        /* Styling untuk list produk di dalam tabel */
        .product-list { margin: 0; padding: 0; list-style: none; font-size: 9px; }
        .product-item { border-bottom: 1px dotted #eee; padding: 2px 0; }
        .product-item:last-child { border: none; }

        .summary-box { float: right; width: 250px; background: #fff5f5; padding: 15px; border: 1px solid #feb2b2; margin-top: 20px; }
        .best-seller-section { margin-top: 40px; clear: both; }
        .best-seller-title { font-size: 12px; font-weight: bold; color: #dc2626; margin-bottom: 10px; border-left: 4px solid #dc2626; padding-left: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1 class="brand">HISANA FRIED CHICKEN</h1>
        <p style="font-size: 12px; margin: 5px 0;">Cabang Telang - Laporan Transaksi Detail</p>
        <p style="font-size: 10px; color: #666;">Periode: {{ $start }} s/d {{ $end }} | Dicetak: {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    {{-- Tabel Utama Transaksi --}}
    <table>
        <thead>
            <tr>
                <th width="20%">No. Invoice</th>
                <th width="15%">Waktu</th>
                <th>Detail Produk (Qty)</th>
                <th width="12%">Kasir</th>
                <th width="15%">Total Harga</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transactions as $trx)
            <tr>
                <td><strong>{{ $trx->invoice_number }}</strong></td>
                <td>{{ $trx->created_at->format('d/m/Y H:i') }}</td>
                <td>
                    <ul class="product-list">
                        @foreach($trx->details as $detail)
                        <li class="product-item">
                            {{ $detail->product->name ?? 'Produk Terhapus' }} 
                            <strong>(x{{ $detail->quantity }})</strong>
                        </li>
                        @endforeach
                    </ul>
                </td>
                <td class="text-center">{{ $trx->user->name ?? '-' }}</td>
                <td class="text-right">Rp {{ number_format($trx->total_price, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Box Total Pendapatan --}}
    <div class="summary-box">
        <table style="margin-top: 0; border: none;">
            <tr style="border: none;">
                <td style="border: none; font-weight: bold; font-size: 12px;">TOTAL PENDAPATAN</td>
                <td style="border: none; font-weight: bold; font-size: 12px;" class="text-right">
                    Rp {{ number_format($total, 0, ',', '.') }}
                </td>
            </tr>
        </table>
    </div>

    <div style="clear: both;"></div>

    {{-- Analisis Produk Terlaris --}}
    <div class="best-seller-section">
        <div class="best-seller-title">ANALISIS PRODUK TERLARIS (REKAPITULASI)</div>
        <p style="font-size: 9px; color: #666; margin-bottom: 10px;">Daftar produk berdasarkan jumlah kuantitas yang paling banyak terjual.</p>
        <table style="width: 60%;">
            <thead>
                <tr>
                    <th class="text-center" width="10%">No</th>
                    <th>Nama Produk</th>
                    <th width="25%">Total Terjual</th>
                </tr>
            </thead>
            <tbody>
                @php
                    // Logika rekapitulasi produk terlaris
                    $productSummary = collect();
                    foreach($transactions as $trx) {
                        foreach($trx->details as $detail) {
                            $pName = $detail->product->name ?? 'Produk Terhapus';
                            if($productSummary->has($pName)) {
                                $productSummary[$pName] += $detail->quantity;
                            } else {
                                $productSummary[$pName] = $detail->quantity;
                            }
                        }
                    }
                    $sortedProducts = $productSummary->sortDesc();
                @endphp

                @foreach($sortedProducts as $name => $qty)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ $name }}</td>
                    <td class="text-right"><strong>{{ $qty }}</strong> Item</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</body>
</html>