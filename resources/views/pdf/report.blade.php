<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $periodLabel }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #334155; margin: 0; padding: 10px; }
        .header { width: 100%; border-bottom: 2px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 14px; }
        .title { font-size: 15px; font-weight: bold; color: #0f172a; margin: 0; }
        .sub { font-size: 9.5px; color: #64748b; margin-top: 2px; }
        .kpi { width: 100%; border-collapse: separate; border-spacing: 6px; margin-bottom: 14px; }
        .kpi td { width: 25%; background: #f8fafc; border: 1px solid #e2e8f0; padding: 8px 10px; }
        .kpi-label { font-size: 8.5px; color: #64748b; text-transform: uppercase; }
        .kpi-val { font-size: 13px; font-weight: bold; color: #0f172a; margin-top: 4px; }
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
                            <p class="title">{{ $periodLabel }}</p>
                            <p class="sub">{{ $settings['app_name'] }} — {{ $settings['app_tagline'] }}</p>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="text-align: right; vertical-align: bottom;">
                <p class="sub">Dicetak: {{ now()->format('d M Y, H:i') }}</p>
                <p class="sub">Stok Gudang: <strong>{{ number_format($summary['stock_kg'], 1) }} kg</strong></p>
            </td>
        </tr>
    </table>

    <table class="kpi">
        <tr>
            <td>
                <div class="kpi-label">Ayam Masuk</div>
                <div class="kpi-val">{{ number_format($summary['birds_in']) }} ekor</div>
                <div class="sub">{{ number_format($summary['live_weight_kg'], 1) }} kg hidup</div>
            </td>
            <td>
                <div class="kpi-label">Hasil Produksi</div>
                <div class="kpi-val">{{ number_format($summary['production_kg'], 1) }} kg</div>
                <div class="sub">Rendemen {{ $summary['avg_yield'] }}%</div>
            </td>
            <td>
                <div class="kpi-label">Total Penjualan</div>
                <div class="kpi-val">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</div>
                <div class="sub">{{ number_format($summary['sales_kg'], 1) }} kg terjual</div>
            </td>
            <td>
                <div class="kpi-label">Laba / Rugi</div>
                <div class="kpi-val" style="color: {{ $summary['net_profit'] >= 0 ? '#047857' : '#b45309' }};">Rp {{ number_format($summary['net_profit'], 0, ',', '.') }}</div>
                <div class="sub">Biaya Rp {{ number_format($summary['purchase_cost'] + $summary['ops_cost'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <h3>Evaluasi Hasil Pemotongan</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Kode Batch</th>
                <th>Supplier</th>
                <th class="text-right">Berat Hidup</th>
                <th class="text-right">Hasil Bersih</th>
                <th class="text-right">Rendemen</th>
            </tr>
        </thead>
        <tbody>
            @forelse($weighings as $pw)
                <tr>
                    <td><strong>{{ $pw->purchase->batch_code }}</strong></td>
                    <td>{{ $pw->purchase->supplier->name }}</td>
                    <td class="text-right">{{ number_format($pw->purchase->total_weight_kg, 1) }} kg</td>
                    <td class="text-right">{{ number_format($pw->total_output_kg, 1) }} kg</td>
                    <td class="text-right"><strong>{{ $pw->yield_percent }}%</strong></td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align: center; color: #94a3b8;">Tidak ada data produksi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>Rekap Penjualan</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>No. Pesanan</th>
                <th>Pelanggan</th>
                <th class="text-right">Berat</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sales as $s)
                <tr>
                    <td>{{ $s->order_date->format('d M Y') }}</td>
                    <td><strong>{{ $s->order_number }}</strong></td>
                    <td>{{ $s->customer->name }}</td>
                    <td class="text-right">{{ number_format($s->total_weight_kg, 1) }} kg</td>
                    <td class="text-right"><strong>Rp {{ number_format($s->total_amount, 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align: center; color: #94a3b8;">Tidak ada data penjualan pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
