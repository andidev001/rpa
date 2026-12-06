<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Jalan — {{ $sale->delivery->delivery_number ?? $sale->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #334155; margin: 0; padding: 10px; }
        .header-table { width: 100%; border-bottom: 2px solid #e2e8f0; padding-bottom: 14px; margin-bottom: 16px; }
        .title { font-size: 16px; font-weight: bold; color: #0f172a; margin: 0; }
        .subtitle { font-size: 10px; color: #64748b; margin-top: 3px; }
        .meta-box { width: 100%; margin-bottom: 16px; }
        .meta-box td { vertical-align: top; width: 50%; padding: 8px 10px; background: #f8fafc; border: 1px solid #e2e8f0; }
        .label { font-size: 9px; text-transform: uppercase; color: #94a3b8; font-weight: bold; margin-bottom: 4px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background: #f1f5f9; color: #475569; font-size: 9.5px; text-transform: uppercase; padding: 8px; border: 1px solid #e2e8f0; text-align: left; }
        table.items td { padding: 8px; border: 1px solid #e2e8f0; font-size: 10.5px; }
        .text-right { text-align: right; }
        .total-row td { background: #ecfdf5; font-weight: bold; color: #065f46; }
        .signatures { width: 100%; margin-top: 48px; text-align: center; }
        .signatures td { width: 33.3%; padding: 0 12px; }
        .sig-space { height: 55px; }
        .sig-line { border-top: 1px solid #94a3b8; padding-top: 5px; font-weight: bold; color: #1e293b; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 65%; vertical-align: middle;">
                <table>
                    <tr>
                        @if($logoBase64)
                            <td style="padding-right: 10px; vertical-align: middle;">
                                <img src="{{ $logoBase64 }}" style="width: 44px; height: 44px; object-fit: contain;">
                            </td>
                        @endif
                        <td>
                            <p class="title">SURAT JALAN PENGIRIMAN</p>
                            <p class="subtitle">{{ $settings['app_name'] }} — {{ $settings['app_tagline'] }}</p>
                            <p class="subtitle">{{ $settings['company_address'] }} {{ !empty($settings['company_phone']) ? '· ' . $settings['company_phone'] : '' }}</p>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 35%; text-align: right; vertical-align: middle;">
                <p style="font-weight: bold; font-size: 12px; color: #0f172a; margin: 0;">{{ $sale->delivery->delivery_number ?? '-' }}</p>
                <p class="subtitle">Ref Pesanan: {{ $sale->order_number }}</p>
                <p class="subtitle">Tanggal Kirim: {{ $sale->delivery?->delivery_date?->format('d M Y') ?? $sale->order_date->format('d M Y') }}</p>
            </td>
        </tr>
    </table>

    <table class="meta-box" cellspacing="6">
        <tr>
            <td>
                <div class="label">Kepada Pelanggan</div>
                <div style="font-weight: bold; font-size: 12px; color: #0f172a;">{{ $sale->customer->name }}</div>
                <div style="margin-top: 3px;">{{ $sale->customer->address ?? '-' }}</div>
                <div style="color: #64748b; margin-top: 2px;">Telp: {{ $sale->customer->phone ?? '-' }}</div>
            </td>
            <td>
                <div class="label">Informasi Pengiriman</div>
                <div>Supir: <strong>{{ $sale->delivery->driver_name ?? '-' }}</strong></div>
                <div style="margin-top: 3px;">No. Kendaraan: <strong>{{ $sale->delivery->vehicle_number ?? '-' }}</strong></div>
                <div style="margin-top: 3px;">Status: <strong style="text-transform: uppercase;">{{ $sale->delivery->status ?? '-' }}</strong></div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 35px;">No</th>
                <th>Nama Produk</th>
                <th>Asal Penyimpanan</th>
                <th class="text-right" style="width: 100px;">Berat (kg)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $item->product->name }}</strong></td>
                    <td>{{ $item->storageLocation->name }}</td>
                    <td class="text-right"><strong>{{ number_format($item->weight_kg, 1) }} kg</strong></td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="3" class="text-right">Total Berat Pengiriman</td>
                <td class="text-right">{{ number_format($sale->total_weight_kg, 1) }} kg</td>
            </tr>
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td>
                <div>Disiapkan Oleh,</div>
                <div class="sig-space"></div>
                <div class="sig-line">Admin Gudang</div>
            </td>
            <td>
                <div>Pengirim / Supir,</div>
                <div class="sig-space"></div>
                <div class="sig-line">{{ $sale->delivery->driver_name ?? 'Supir' }}</div>
            </td>
            <td>
                <div>Diterima Oleh,</div>
                <div class="sig-space"></div>
                <div class="sig-line">{{ $sale->customer->name }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
