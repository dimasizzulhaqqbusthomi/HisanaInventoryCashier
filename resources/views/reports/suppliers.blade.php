<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: sans-serif; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #dc2626; padding-bottom: 10px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f8f9fa; font-size: 10px; padding: 10px; border: 1px solid #ddd; text-transform: uppercase; }
        td { padding: 8px; border: 1px solid #ddd; font-size: 10px; }
        .brand { color: #dc2626; font-size: 22px; font-weight: bold; margin: 0; }
    </style>
</head>
<body>
    <div class="header">
        <h1 class="brand">HISANA FRIED CHICKEN</h1>
        <p style="font-size: 12px; margin: 5px 0; font-weight: bold;">DAFTAR MITRA SUPPLIER</p>
        <span style="display: inline-block; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; border-radius: 6px; padding: 4px 12px; font-size: 9px; font-weight: bold; margin-top: 6px;">
            Periode: {{ \Carbon\Carbon::parse($start)->format('d M Y') }} &mdash; {{ \Carbon\Carbon::parse($end)->format('d M Y') }}
        </span>
        <p style="font-size: 10px; color: #666; margin-top: 4px;">Dicetak pada: {{ $date }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="25%">Nama Supplier</th>
                <th width="20%">Nama Kontak</th>
                <th width="10%">Email</th>
                <th width="15%">Telepon</th>
                <th width="25%">Alamat</th>
            </tr>
        </thead>
        <tbody>
            @foreach($suppliers as $index => $s)
            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td><strong>{{ $s->name }}</strong></td>
                <td>{{ $s->contact_person }}</td>
                <td>{{ $s->email }}</td>
                <td>{{ $s->phone }}</td>
                <td>{{ $s->address }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>