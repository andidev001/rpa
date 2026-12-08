<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Kas Umum — {{ $startDate }} s/d {{ $endDate }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #334155; margin: 0; padding: 10px; }
        .header { width: 100%; border-bottom: 2px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 12px; }
        .title { font-size: 15px; font-weight: bold; color: #0f172a; margin: 0; }
        .sub { font-size: 9px; color: #64748b; margin-top: 2px; }
        .kpi { width: 100%; border-collapse: separate; border-spacing: 5px; margin-bottom: 12px; }
        .kpi td { width: 25%; background: #f8fafc; border: 1px solid #e2e8f0; padding: 7px 9px; }
        .kpi-label { font-size: 8px; color: #64748b; text-transform: uppercase; }
        .kpi-val { font-size: 11.5px; font-weight: bold; color: #0f172a; margin-top: 3px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th { background: #f1f5f9; color: #475569; font-size: 8.5px; text-transform: uppercase; padding: 6px; border: 1px solid #e2e8f0; text-align: left; }
        table.data td { padding: 6px; border: 1px solid #e2e8f0; font-size: 9.5px; vertical-align: top; }
        .text-right { text-align: right; }
        .saldo-row td { background: #f8fafc; font-weight: bold; }
        .total-row td { background: #ecfdf5; font-weight: bold; color: #065f46; }
        .signatures { width: 100%; margin-top: 36px; text-align: center; }
        .signatures td { width: 50%; padding: 0 24px; }
        .sig-space { height: 48px; }
        .sig-line { border-top: 1px solid #94a3b8; padding-top: 4px; font-weight: bold; color: #1e293b; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <table>
                    <tr>
                        @if($logoBase64)
                            <td style="padding-right: 10px;"><img src="{{ $logoBase64 }}" style="width: 38px; height: 38px; object-fit: contain;"></td>
                        @endif
                        <td>
                            <p class="title">BUKU KAS UMUM (BKU)</p>
                            <p class="sub">{{ $settings['app_name'] ?? 'RPA Nusantara' }} — Periode {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</p>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="text-align: right; vertical-align: bottom;">
                <p class="sub">Dicetak: {{ now()->format('d M Y, H:i') }} WIB</p>
            </td>
        </tr>
    </table>

    <table class="kpi">
        <tr>
            <td>
                <div class="kpi-label">Saldo Awal</div>
                <div class="kpi-val">Rp {{ number_format($openingBalance, 0, ',', '.') }}</div>
            </td>
            <td style="background: #ecfdf5; border-color: #a7f3d0;">
                <div class="kpi-label" style="color: #065f46;">Total Kas Masuk (Debit)</div>
                <div class="kpi-val" style="color: #047857;">Rp {{ number_format($totalDebit, 0, ',', '.') }}</div>
            </td>
            <td style="background: #fff1f2; border-color: #fecdd3;">
                <div class="kpi-label" style="color: #9f1239;">Total Kas Keluar (Kredit)</div>
                <div class="kpi-val" style="color: #be123c;">Rp {{ number_format($totalCredit, 0, ',', '.') }}</div>
            </td>
            <td style="background: #eff6ff; border-color: #bfdbfe;">
                <div class="kpi-label" style="color: #1e40af;">Saldo Akhir Kas</div>
                <div class="kpi-val" style="color: {{ $closingBalance >= 0 ? '#1d4ed8' : '#be123c' }};">Rp {{ number_format($closingBalance, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 68px;">Tanggal</th>
                <th style="width: 82px;">No. Ref</th>
                <th>Uraian & Sumber</th>
                <th class="text-right" style="width: 86px;">Masuk (Debit)</th>
                <th class="text-right" style="width: 86px;">Keluar (Kredit)</th>
                <th class="text-right" style="width: 92px;">Saldo</th>
            </tr>
        </thead>
        <tbody>
            <tr class="saldo-row">
                <td>{{ \Carbon\Carbon::parse($startDate)->format('d M Y') }}</td>
                <td>-</td>
                <td>Saldo Awal Periode</td>
                <td class="text-right">-</td>
                <td class="text-right">-</td>
                <td class="text-right">Rp {{ number_format($openingBalance, 0, ',', '.') }}</td>
            </tr>
            @forelse($entries as $row)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($row['date'])->format('d M Y') }}</td>
                    <td style="font-family: monospace; font-size: 8.5px;">{{ $row['ref'] }}</td>
                    <td>
                        <strong>{{ $row['description'] }}</strong>
                        <div style="font-size: 8px; color: #64748b;">{{ $row['source'] }} · {{ $row['method'] }}</div>
                    </td>
                    <td class="text-right" style="color: #047857;">
                        {{ $row['debit'] > 0 ? 'Rp ' . number_format($row['debit'], 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-right" style="color: #be123c;">
                        {{ $row['credit'] > 0 ? 'Rp ' . number_format($row['credit'], 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-right"><strong>Rp {{ number_format($row['balance'], 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: #94a3b8; padding: 14px;">Belum ada mutasi kas pada periode ini.</td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="3" class="text-right">Total Mutasi & Saldo Akhir</td>
                <td class="text-right">Rp {{ number_format($totalDebit, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($totalCredit, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($closingBalance, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td>
                <div>Dibuat Oleh,</div>
                <div class="sig-space"></div>
                <div class="sig-line">Admin / Kasir</div>
            </td>
            <td>
                <div>Mengetahui,</div>
                <div class="sig-space"></div>
                <div class="sig-line">Pemilik / Pimpinan</div>
            </td>
        </tr>
    </table>
</body>
</html>
