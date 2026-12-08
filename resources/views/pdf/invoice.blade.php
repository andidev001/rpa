<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice — {{ $sale->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #334155; margin: 0; padding: 10px; }
        .header-table { width: 100%; border-bottom: 2px solid #e2e8f0; padding-bottom: 14px; margin-bottom: 16px; }
        .title { font-size: 17px; font-weight: bold; color: #0f172a; margin: 0; letter-spacing: 0.5px; }
        .subtitle { font-size: 10px; color: #64748b; margin-top: 3px; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 9px; font-weight: bold; text-transform: uppercase; margin-top: 4px; }
        .badge-lunas { background: #d1fae5; color: #065f46; }
        .badge-dp { background: #fef3c7; color: #92400e; }
        .badge-belum { background: #ffe4e6; color: #9f1239; }
        .meta-box { width: 100%; margin-bottom: 14px; }
        .meta-box td { vertical-align: top; width: 50%; padding: 8px 10px; background: #f8fafc; border: 1px solid #e2e8f0; }
        .label { font-size: 9px; text-transform: uppercase; color: #94a3b8; font-weight: bold; margin-bottom: 4px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background: #f1f5f9; color: #475569; font-size: 9.5px; text-transform: uppercase; padding: 8px; border: 1px solid #e2e8f0; text-align: left; }
        table.items td { padding: 8px; border: 1px solid #e2e8f0; font-size: 10.5px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .summary-table { width: 100%; margin-top: 14px; }
        .summary-table td { vertical-align: top; }
        .bank-box { background: #fffbeb; border: 1px solid #fde68a; padding: 10px 12px; border-radius: 4px; }
        .bank-title { font-size: 9.5px; text-transform: uppercase; font-weight: bold; color: #92400e; margin-bottom: 5px; }
        .bank-acc { font-size: 13px; font-weight: bold; color: #0f172a; letter-spacing: 0.5px; margin: 2px 0; }
        .totals { width: 100%; border-collapse: collapse; }
        .totals td { padding: 5px 8px; font-size: 10.5px; border-bottom: 1px solid #f1f5f9; }
        .totals tr.grand td { background: #ecfdf5; font-weight: bold; font-size: 12px; color: #065f46; border-top: 1.5px solid #a7f3d0; border-bottom: 1.5px solid #a7f3d0; }
        .totals tr.due td { font-weight: bold; color: #b45309; }
        .signatures { width: 100%; margin-top: 42px; text-align: center; }
        .signatures td { width: 50%; padding: 0 24px; }
        .sig-space { height: 50px; }
        .sig-line { border-top: 1px solid #94a3b8; padding-top: 5px; font-weight: bold; color: #1e293b; }
        .footer-note { margin-top: 24px; padding-top: 8px; border-top: 1px dashed #cbd5e1; font-size: 9px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
    @php
        $statusClass = match ($sale->payment_status) {
            'lunas' => 'badge-lunas',
            'dp' => 'badge-dp',
            default => 'badge-belum',
        };
        $statusLabel = match ($sale->payment_status) {
            'lunas' => 'LUNAS',
            'dp' => 'DP / SEBAGIAN',
            default => 'BELUM BAYAR',
        };
    @endphp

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
                            <p class="title">INVOICE PENJUALAN</p>
                            <p class="subtitle">{{ $settings['app_name'] ?? 'RPA Nusantara' }} — {{ $settings['app_tagline'] ?? 'Rumah Potong Ayam' }}</p>
                            <p class="subtitle">{{ $settings['company_address'] ?? '-' }} {{ !empty($settings['company_phone']) ? '· ' . $settings['company_phone'] : '' }}</p>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 35%; text-align: right; vertical-align: middle;">
                <p style="font-weight: bold; font-size: 12px; color: #0f172a; margin: 0;">{{ $sale->order_number }}</p>
                <p class="subtitle">Tanggal: {{ $sale->order_date->format('d M Y') }}</p>
                @if($sale->delivery)
                    <p class="subtitle">Surat Jalan: {{ $sale->delivery->delivery_number }}</p>
                @endif
                <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
            </td>
        </tr>
    </table>

    <table class="meta-box" cellspacing="6">
        <tr>
            <td>
                <div class="label">Ditagihkan Kepada</div>
                <div style="font-weight: bold; font-size: 12px; color: #0f172a;">{{ $sale->customer->name }}</div>
                <div style="margin-top: 3px;">{{ $sale->customer->address ?? '-' }}</div>
                <div style="color: #64748b; margin-top: 2px;">Telp: {{ $sale->customer->phone ?? '-' }}</div>
            </td>
            <td>
                <div class="label">Informasi Transaksi</div>
                <div>Metode Pembayaran: <strong style="text-transform: uppercase;">{{ $sale->payment_method }}</strong></div>
                <div style="margin-top: 3px;">Total Berat: <strong>{{ number_format($sale->total_weight_kg, 1) }} kg</strong></div>
                @if($sale->notes)
                    <div style="margin-top: 3px; color: #64748b;">Catatan: {{ $sale->notes }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">No</th>
                <th>Nama Produk</th>
                <th class="text-right" style="width: 75px;">Berat (kg)</th>
                <th class="text-right" style="width: 105px;">Harga / kg</th>
                <th class="text-right" style="width: 115px;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $i => $item)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td><strong>{{ $item->product->name }}</strong></td>
                    <td class="text-right">{{ number_format($item->weight_kg, 1) }} kg</td>
                    <td class="text-right">Rp {{ number_format($item->price_per_kg, 0, ',', '.') }}</td>
                    <td class="text-right"><strong>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary-table">
        <tr>
            <td style="width: 52%; padding-right: 14px;">
                @if(!empty($settings['company_bank_account']))
                    <div class="bank-box">
                        <div class="bank-title">Informasi Pembayaran / Transfer Bank</div>
                        @if(!empty($settings['company_bank_name']))
                            <div style="font-weight: bold; color: #1e293b;">{{ $settings['company_bank_name'] }}</div>
                        @endif
                        <div class="bank-acc">{{ $settings['company_bank_account'] }}</div>
                        @if(!empty($settings['company_bank_holder']))
                            <div style="color: #475569;">a.n. <strong>{{ $settings['company_bank_holder'] }}</strong></div>
                        @endif
                        <div style="font-size: 9px; color: #92400e; margin-top: 5px;">
                            Mohon cantumkan nomor invoice <strong>{{ $sale->order_number }}</strong> pada berita transfer.
                        </div>
                    </div>
                @endif
            </td>
            <td style="width: 48%;">
                <table class="totals">
                    <tr>
                        <td>Subtotal</td>
                        <td class="text-right">Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if((float) $sale->discount > 0)
                        <tr>
                            <td>Diskon</td>
                            <td class="text-right">- Rp {{ number_format($sale->discount, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    <tr class="grand">
                        <td>Total Tagihan</td>
                        <td class="text-right">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td>Sudah Dibayar</td>
                        <td class="text-right" style="color: #047857;">Rp {{ number_format($sale->paid_amount, 0, ',', '.') }}</td>
                    </tr>
                    @if($sale->remaining_amount > 0)
                        <tr class="due">
                            <td>Sisa Tagihan</td>
                            <td class="text-right">Rp {{ number_format($sale->remaining_amount, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <table class="signatures">
        <tr>
            <td>
                <div>Hormat Kami,</div>
                <div class="sig-space"></div>
                <div class="sig-line">{{ $settings['app_name'] ?? 'RPA Nusantara' }}</div>
            </td>
            <td>
                <div>Pelanggan / Penerima,</div>
                <div class="sig-space"></div>
                <div class="sig-line">{{ $sale->customer->name }}</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Terima kasih atas kepercayaan Anda. Dokumen ini diterbitkan secara otomatis oleh sistem {{ $settings['app_name'] ?? 'RPA Nusantara' }}.
    </div>
</body>
</html>
