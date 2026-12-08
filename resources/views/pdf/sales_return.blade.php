<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Retur — {{ $salesReturn->return_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #334155; margin: 0; padding: 10px; }
        .header-table { width: 100%; border-bottom: 2px solid #e2e8f0; padding-bottom: 14px; margin-bottom: 16px; }
        .title { font-size: 16px; font-weight: bold; color: #0f172a; margin: 0; }
        .subtitle { font-size: 10px; color: #64748b; margin-top: 3px; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 9px; font-weight: bold; text-transform: uppercase; margin-top: 4px; background: #ffe4e6; color: #9f1239; }
        .meta-box { width: 100%; margin-bottom: 14px; }
        .meta-box td { vertical-align: top; width: 50%; padding: 8px 10px; background: #f8fafc; border: 1px solid #e2e8f0; }
        .label { font-size: 9px; text-transform: uppercase; color: #94a3b8; font-weight: bold; margin-bottom: 4px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background: #f1f5f9; color: #475569; font-size: 9.5px; text-transform: uppercase; padding: 8px; border: 1px solid #e2e8f0; text-align: left; }
        table.items td { padding: 8px; border: 1px solid #e2e8f0; font-size: 10.5px; }
        .text-right { text-align: right; }
        .total-row td { background: #fff1f2; font-weight: bold; color: #9f1239; }
        .note-box { margin-top: 14px; padding: 10px 12px; background: #f8fafc; border: 1px solid #e2e8f0; font-size: 10px; }
        .signatures { width: 100%; margin-top: 44px; text-align: center; }
        .signatures td { width: 50%; padding: 0 24px; }
        .sig-space { height: 50px; }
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
                            <p class="title">NOTA RETUR PENJUALAN</p>
                            <p class="subtitle">{{ $settings['app_name'] ?? 'RPA Nusantara' }} — {{ $settings['app_tagline'] ?? 'Rumah Potong Ayam' }}</p>
                            <p class="subtitle">{{ $settings['company_address'] ?? '-' }} {{ !empty($settings['company_phone']) ? '· ' . $settings['company_phone'] : '' }}</p>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 35%; text-align: right; vertical-align: middle;">
                <p style="font-weight: bold; font-size: 12px; color: #0f172a; margin: 0;">{{ $salesReturn->return_number }}</p>
                <p class="subtitle">Ref Invoice: {{ $salesReturn->salesOrder->order_number ?? '-' }}</p>
                <p class="subtitle">Tanggal Retur: {{ $salesReturn->return_date->format('d M Y') }}</p>
                <span class="badge">{{ $salesReturn->resolution_label }}</span>
            </td>
        </tr>
    </table>

    <table class="meta-box" cellspacing="6">
        <tr>
            <td>
                <div class="label">Pelanggan</div>
                <div style="font-weight: bold; font-size: 12px; color: #0f172a;">{{ $salesReturn->customer->name ?? '-' }}</div>
                <div style="margin-top: 3px;">{{ $salesReturn->customer->address ?? '-' }}</div>
                <div style="color: #64748b; margin-top: 2px;">Telp: {{ $salesReturn->customer->phone ?? '-' }}</div>
            </td>
            <td>
                <div class="label">Detail Penyelesaian</div>
                <div>Kondisi Barang: <strong>{{ $salesReturn->condition_label }}</strong></div>
                <div style="margin-top: 3px;">Penyelesaian: <strong>{{ $salesReturn->resolution_label }}</strong></div>
                @if($salesReturn->resolution === 'refund' && $salesReturn->refund_method)
                    <div style="margin-top: 3px;">Metode Refund: <strong style="text-transform: uppercase;">{{ $salesReturn->refund_method }}</strong></div>
                @endif
                <div style="margin-top: 3px;">Petugas: <strong>{{ $salesReturn->created_by ?? 'Admin' }}</strong></div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Produk Diretur</th>
                <th>Lokasi Gudang</th>
                <th class="text-right" style="width: 80px;">Berat (kg)</th>
                <th class="text-right" style="width: 105px;">Harga / kg</th>
                <th class="text-right" style="width: 115px;">Nilai Retur</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>{{ $salesReturn->product->name ?? '-' }}</strong></td>
                <td>{{ $salesReturn->storageLocation->name ?? '-' }}</td>
                <td class="text-right">{{ number_format($salesReturn->weight_kg, 1) }} kg</td>
                <td class="text-right">Rp {{ number_format($salesReturn->price_per_kg, 0, ',', '.') }}</td>
                <td class="text-right"><strong>Rp {{ number_format($salesReturn->total_amount, 0, ',', '.') }}</strong></td>
            </tr>
            <tr class="total-row">
                <td colspan="4" class="text-right">Total Nilai Retur</td>
                <td class="text-right">Rp {{ number_format($salesReturn->total_amount, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    @if($salesReturn->reason || $salesReturn->notes)
        <div class="note-box">
            @if($salesReturn->reason)
                <div><strong>Alasan Retur:</strong> {{ $salesReturn->reason }}</div>
            @endif
            @if($salesReturn->notes)
                <div style="margin-top: 3px;"><strong>Catatan:</strong> {{ $salesReturn->notes }}</div>
            @endif
        </div>
    @endif

    <table class="signatures">
        <tr>
            <td>
                <div>Dibuat Oleh,</div>
                <div class="sig-space"></div>
                <div class="sig-line">{{ $salesReturn->created_by ?? ($settings['app_name'] ?? 'Admin') }}</div>
            </td>
            <td>
                <div>Pelanggan,</div>
                <div class="sig-space"></div>
                <div class="sig-line">{{ $salesReturn->customer->name ?? 'Pelanggan' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
