<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Jalan — {{ $sale->delivery->delivery_number ?? $sale->order_number }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('partials.assets')
    <style>
        @media print { .no-print { display: none !important; } body { background: white !important; } }
    </style>
</head>
<body class="bg-slate-50 py-8 px-4 font-sans text-slate-800">
    <div class="max-w-3xl mx-auto">
        <div class="no-print mb-4 flex items-center justify-between">
            <a href="{{ route('sales.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-800">← Kembali ke Penjualan</a>
            <button onclick="window.print()" class="btn-primary text-xs">Cetak Surat Jalan</button>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-8 shadow-soft">
            <div class="flex items-start justify-between border-b border-slate-200 pb-6">
                <div class="flex items-start gap-3">
                    @if(!empty($appSettings['app_logo']))
                        <img src="{{ asset($appSettings['app_logo']) }}" alt="Logo" class="w-12 h-12 object-contain rounded-lg border border-slate-100 p-1">
                    @endif
                    <div>
                        <h1 class="text-xl font-bold text-slate-900">SURAT JALAN PENGIRIMAN</h1>
                        <p class="text-xs text-slate-500 mt-1">{{ $appSettings['app_name'] ?? 'RPA Nusantara' }} — {{ $appSettings['app_tagline'] ?? 'Rumah Potong Ayam Halal & Higienis' }}</p>
                        @if(!empty($appSettings['company_address']))
                            <p class="text-[11px] text-slate-400">{{ $appSettings['company_address'] }} {{ !empty($appSettings['company_phone']) ? '· ' . $appSettings['company_phone'] : '' }}</p>
                        @endif
                    </div>
                </div>
                <div class="text-right">
                    <p class="font-mono text-sm font-bold text-slate-800">{{ $sale->delivery->delivery_number ?? '-' }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">Ref Pesanan: {{ $sale->order_number }}</p>
                    <p class="text-xs text-slate-500">Tanggal Kirim: {{ $sale->delivery?->delivery_date?->format('d M Y') ?? $sale->order_date->format('d M Y') }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-6 py-5 text-xs border-b border-slate-100">
                <div>
                    <p class="text-slate-400 uppercase font-semibold text-[10px]">Kepada Pelanggan</p>
                    <p class="text-sm font-bold text-slate-800 mt-1">{{ $sale->customer->name }}</p>
                    <p class="text-slate-600 mt-0.5">{{ $sale->customer->address ?? '-' }}</p>
                    <p class="text-slate-500 mt-0.5">Telp: {{ $sale->customer->phone ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-slate-400 uppercase font-semibold text-[10px]">Informasi Pengiriman</p>
                    <p class="text-slate-700 mt-1">Supir: <strong>{{ $sale->delivery->driver_name ?? '-' }}</strong></p>
                    <p class="text-slate-700 mt-0.5">No. Kendaraan: <strong>{{ $sale->delivery->vehicle_number ?? '-' }}</strong></p>
                    <p class="text-slate-700 mt-0.5">Status: <strong class="uppercase">{{ $sale->delivery->status ?? '-' }}</strong></p>
                </div>
            </div>

            <table class="w-full text-left text-xs mt-6">
                <thead class="bg-slate-50 border-y border-slate-200 text-slate-500 uppercase text-[10px]">
                    <tr>
                        <th class="py-3 px-3">No</th>
                        <th class="py-3 px-3">Nama Produk</th>
                        <th class="py-3 px-3">Asal Penyimpanan</th>
                        <th class="py-3 px-3 text-right">Berat (kg)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($sale->items as $i => $item)
                        <tr>
                            <td class="py-3 px-3 text-slate-400">{{ $i + 1 }}</td>
                            <td class="py-3 px-3 font-semibold text-slate-800">{{ $item->product->name }}</td>
                            <td class="py-3 px-3 text-slate-600">{{ $item->storageLocation->name }}</td>
                            <td class="py-3 px-3 text-right font-bold">{{ number_format($item->weight_kg, 1) }} kg</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-slate-200 bg-slate-50/70">
                        <td colspan="3" class="py-3 px-3 font-bold text-right">Total Berat Pengiriman</td>
                        <td class="py-3 px-3 text-right font-bold text-sm">{{ number_format($sale->total_weight_kg, 1) }} kg</td>
                    </tr>
                </tfoot>
            </table>

            <div class="grid grid-cols-3 gap-6 mt-12 pt-6 text-center text-xs text-slate-500">
                <div>
                    <p>Disiapkan Oleh,</p>
                    <div class="h-16"></div>
                    <p class="border-t border-slate-300 pt-1.5 font-medium text-slate-700">Admin Gudang RPA</p>
                </div>
                <div>
                    <p>Pengirim / Supir,</p>
                    <div class="h-16"></div>
                    <p class="border-t border-slate-300 pt-1.5 font-medium text-slate-700">{{ $sale->delivery->driver_name ?? 'Supir' }}</p>
                </div>
                <div>
                    <p>Diterima Oleh,</p>
                    <div class="h-16"></div>
                    <p class="border-t border-slate-300 pt-1.5 font-medium text-slate-700">{{ $sale->customer->name }}</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
