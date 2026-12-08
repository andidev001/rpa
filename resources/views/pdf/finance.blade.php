<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan & Laba Rugi</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #334155; margin: 0; padding: 10px; }
        .header { width: 100%; border-bottom: 2px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 14px; }
        .title { font-size: 15px; font-weight: bold; color: #0f172a; margin: 0; }
        .sub { font-size: 9.5px; color: #64748b; margin-top: 2px; }
        .kpi { width: 100%; border-collapse: separate; border-spacing: 6px; margin-bottom: 14px; }
        .kpi td { width: 25%; background: #f8fafc; border: 1px solid #e2e8f0; padding: 8px 10px; }
        .kpi-label { font-size: 8.5px; color: #64748b; text-transform: uppercase; }
        .kpi-val { font-size: 12.5px; font-weight: bold; color: #0f172a; margin-top: 4px; }
        h3 { font-size: 11.5px; color: #0f172a; margin: 14px 0 6px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #f1f5f9; color: #475569; font-size: 9px; text-transform: uppercase; padding: 7px; border: 1px solid #e2e8f0; text-align: left; }
        table.data td { padding: 7px; border: 1px solid #e2e8f0; font-size: 10px; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <table>
                    <tr>
                        @if($logoBase64)
                            <td style="padding-right: 10px;"><img src="{{ $logoBase64 }}" style="width: 40px; height: 40px; object-fit: contain;"></td>
                        @endif
                        <td>
                            <p class="title">LAPORAN KEUANGAN & LABA RUGI</p>
                            <p class="sub">{{ $settings['app_name'] }} — Periode {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</p>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="text-align: right; vertical-align: bottom;">
                <p class="sub">Dicetak: {{ now()->format('d M Y, H:i') }}</p>
            </td>
        </tr>
    </table>

    <table class="kpi">
        <tr>
            <td>
                <div class="kpi-label">Pemasukan Penjualan</div>
                <div class="kpi-val" style="color: #047857;">Rp {{ number_format($totalIncome, 0, ',', '.') }}</div>
                <div class="sub">Kas masuk Rp {{ number_format($totalCashIn, 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="kpi-label">Pembelian Ayam</div>
                <div class="kpi-val">Rp {{ number_format($totalPurchaseOut, 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="kpi-label">Biaya Operasional</div>
                <div class="kpi-val" style="color: #92400e;">Rp {{ number_format($totalOpsOut, 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="kpi-label">Laba / Rugi (Sebelum Pajak)</div>
                <div class="kpi-val" style="color: {{ $netProfit >= 0 ? '#047857' : '#be123c' }};">Rp {{ number_format($netProfit, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    @if(($taxRate ?? 0) > 0)
        <table class="kpi" style="margin-top: -6px;">
            <tr>
                <td style="width: 34%; background: #fffbeb; border-color: #fde68a;">
                    <div class="kpi-label" style="color: #92400e;">Skema Pajak ({{ $taxRate }}%)</div>
                    <div class="kpi-val" style="font-size: 11px; color: #1e293b;">{{ $taxModeLabel }}</div>
                    <div class="sub">Dasar: Rp {{ number_format($taxBase, 0, ',', '.') }}</div>
                </td>
                <td style="width: 33%; background: #fffbeb; border-color: #fde68a;">
                    <div class="kpi-label" style="color: #92400e;">Estimasi Pajak</div>
                    <div class="kpi-val" style="color: #b45309;">Rp {{ number_format($estimatedTax, 0, ',', '.') }}</div>
                </td>
                <td style="width: 33%; background: #ecfdf5; border-color: #a7f3d0;">
                    <div class="kpi-label" style="color: #065f46;">Laba Bersih Setelah Pajak</div>
                    <div class="kpi-val" style="color: {{ $netProfitAfterTax >= 0 ? '#047857' : '#be123c' }};">Rp {{ number_format($netProfitAfterTax, 0, ',', '.') }}</div>
                </td>
            </tr>
        </table>
    @endif

    <h3>Rincian Biaya Produksi & Operasional</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Kategori</th>
                <th>Keterangan</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($operationalCosts as $c)
                <tr>
                    <td>{{ $c->cost_date->format('d M Y') }}</td>
                    <td>{{ $c->category_label }}</td>
                    <td>{{ $c->description }}</td>
                    <td class="text-right"><strong>Rp {{ number_format($c->amount, 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="4" style="text-align: center; color: #94a3b8;">Belum ada biaya operasional pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>Pemasukan Penjualan</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>No. Pesanan</th>
                <th>Pelanggan</th>
                <th>Status</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sales as $s)
                <tr>
                    <td>{{ $s->order_date->format('d M Y') }}</td>
                    <td><strong>{{ $s->order_number }}</strong></td>
                    <td>{{ $s->customer->name }}</td>
                    <td>{{ strtoupper(str_replace('_', ' ', $s->payment_status)) }}</td>
                    <td class="text-right"><strong>Rp {{ number_format($s->total_amount, 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align: center; color: #94a3b8;">Belum ada penjualan pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
