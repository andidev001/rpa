@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Operasional')
@section('page_subtitle', 'Ringkasan performa produksi, stok gudang, penjualan, dan keuangan Rumah Potong Ayam')

@section('content')
@php
    $dashRole = strtolower(auth()->user()->role ?? 'operator');
    $dashCan = fn (array $roles) => $dashRole === 'super_admin' || in_array($dashRole, $roles, true);
@endphp
<!-- Welcome & Quick Overview Strip -->
<div class="card-soft px-5 py-4 bg-gradient-to-r from-white via-[#F6FAFE] to-[#F3FBF7] flex flex-wrap items-center justify-between gap-4">
    <div>
        <p class="text-[11px] font-medium text-slate-400">{{ now()->translatedFormat('l, d F Y') }} · {{ auth()->user()->name ?? 'Admin' }} ({{ strtoupper(str_replace('_', ' ', $dashRole)) }})</p>
        <h2 class="text-sm font-bold text-slate-800 mt-0.5">
            Selamat datang di {{ $appSettings['app_name'] ?? 'RPA Nusantara' }}
        </h2>
        <p class="text-xs text-slate-500 mt-0.5">
            {{ $appSettings['app_tagline'] ?? 'Pantau antrean produksi, ketersediaan stok pendingin, serta arus kas harian secara real-time.' }}
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <button type="button"
                onclick="openPdfModal('{{ route('pdf.user-guide') }}', 'Panduan Penggunaan Aplikasi — {{ $appSettings['app_name'] ?? 'RPA Nusantara' }}')"
                class="btn-soft-amber">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/>
            </svg>
            <span>Panduan PDF</span>
        </button>
        @if($dashCan(['admin', 'operator']))
            <a href="{{ route('purchases.index') }}" data-spa class="btn-soft-sky">+ Pembelian Ayam</a>
        @endif
        @if($dashCan(['admin', 'kasir']))
            <a href="{{ route('sales.index') }}" data-spa class="btn-soft-emerald">+ Transaksi Penjualan</a>
            <a href="{{ route('reports.bulanan') }}" data-spa class="btn-primary">Laporan Bulanan</a>
        @endif
    </div>
</div>

@if($dashCan(['admin', 'kasir']) && isset($overdueUnpaidOrders) && $overdueUnpaidOrders->isNotEmpty())
<!-- Pengingat Tagihan Belum Lunas (>= 1 Hari Setelah Dikirim) -->
<div class="rounded-2xl border border-rose-200/80 bg-gradient-to-r from-[#FFF5F5] via-[#FFF9F2] to-[#FFFDF5] p-4 shadow-soft">
    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-rose-100">
        <div class="flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                </svg>
            </span>
            <div>
                <h3 class="text-xs font-bold text-rose-900">
                    Pengingat Pembayaran: {{ $overdueUnpaidOrders->count() }} Tagihan Belum Lunas (≥ 1 Hari Setelah Kirim)
                </h3>
                <p class="text-[11px] text-rose-700/80">
                    Total piutang jatuh tempo: <strong>Rp {{ number_format($overdueUnpaidOrders->sum('remaining_amount'), 0, ',', '.') }}</strong> · Notifikasi otomatis hilang setelah dilunasi di Kasir.
                </p>
            </div>
        </div>
        <a href="{{ route('cashier.index') }}" data-spa class="btn-primary text-xs shrink-0">Proses di Kasir →</a>
    </div>
    <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
        @foreach($overdueUnpaidOrders->take(6) as $ov)
            <div class="rounded-xl bg-white/90 border border-rose-100 px-3.5 py-2.5 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-800 truncate">{{ $ov->customer->name ?? '-' }}</p>
                    <p class="text-[10px] text-slate-400 font-mono">{{ $ov->order_number }} · Lewat <strong class="text-rose-600">{{ $ov->days_overdue }} hari</strong></p>
                </div>
                <div class="text-right shrink-0">
                    <p class="text-xs font-bold text-amber-800">Rp {{ number_format($ov->remaining_amount, 0, ',', '.') }}</p>
                    <button type="button"
                            onclick="openPdfModal('{{ route('pdf.invoice', $ov) }}', 'Invoice — {{ $ov->order_number }}')"
                            class="text-[10px] font-semibold text-sky-600 hover:underline">
                        Cetak Invoice
                    </button>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

<!-- 4 Executive KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <!-- KPI 1: Ayam Hidup Masuk -->
    <div class="card-soft p-4 hover:border-sky-200/90 hover:-translate-y-0.5">
        <div class="flex items-start justify-between gap-3">
            <div class="w-9 h-9 rounded-xl bg-sky-50 border border-sky-100 text-sky-600 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272"/>
                </svg>
            </div>
            <span class="badge-soft bg-sky-50 text-sky-700">{{ $stageCounts[1] }} batch</span>
        </div>
        <div class="mt-3.5">
            <p class="text-[11px] font-medium text-slate-400">Ayam Hidup Masuk</p>
            <p class="text-xl font-bold text-slate-800 tracking-tight mt-0.5">
                {{ number_format($totalBirdsReceived, 0, ',', '.') }}
                <span class="text-xs font-normal text-slate-400">ekor</span>
            </p>
        </div>
        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px]">
            <span class="text-slate-400">Total berat hidup</span>
            <span class="font-semibold text-slate-600">{{ number_format($totalLiveWeightKg, 1, ',', '.') }} kg</span>
        </div>
    </div>

    <!-- KPI 2: Hasil Produksi & Rendemen -->
    <div class="card-soft p-4 hover:border-emerald-200/90 hover:-translate-y-0.5">
        <div class="flex items-start justify-between gap-3">
            <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <span class="badge-soft bg-emerald-50 text-emerald-700">Rendemen {{ $avgYieldPercent }}%</span>
        </div>
        <div class="mt-3.5">
            <p class="text-[11px] font-medium text-slate-400">Total Hasil Produksi</p>
            <p class="text-xl font-bold text-slate-800 tracking-tight mt-0.5">
                {{ number_format($totalProductionKg, 1, ',', '.') }}
                <span class="text-xs font-normal text-slate-400">kg</span>
            </p>
        </div>
        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px]">
            <span class="text-slate-400">Batch selesai olah</span>
            <span class="font-semibold text-emerald-700">{{ $stageCounts[5] }} batch</span>
        </div>
    </div>

    <!-- KPI 3: Stok Gudang -->
    <div class="card-soft p-4 hover:border-emerald-200/90 hover:-translate-y-0.5">
        <div class="flex items-start justify-between gap-3">
            <div class="w-9 h-9 rounded-xl bg-teal-50 border border-teal-100 text-teal-600 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25"/>
                </svg>
            </div>
            <span class="badge-soft bg-slate-100 text-slate-600">{{ $locationsCount }} ruang</span>
        </div>
        <div class="mt-3.5">
            <p class="text-[11px] font-medium text-slate-400">Stok Gudang Tersedia</p>
            <p class="text-xl font-bold text-slate-800 tracking-tight mt-0.5">
                {{ number_format($totalStockKg, 1, ',', '.') }}
                <span class="text-xs font-normal text-slate-400">kg</span>
            </p>
        </div>
        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px]">
            <span class="text-slate-400">Estimasi nilai stok</span>
            <span class="font-semibold text-slate-700">Rp {{ number_format($stockValuation, 0, ',', '.') }}</span>
        </div>
    </div>

    <!-- KPI 4: Omzet & Keuangan -->
    <div class="card-soft p-4 hover:border-amber-200/90 hover:-translate-y-0.5">
        <div class="flex items-start justify-between gap-3">
            <div class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <span class="badge-soft {{ $totalReceivables > 0 ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700' }}">
                {{ $totalReceivables > 0 ? 'Ada Piutang' : 'Lunas' }}
            </span>
        </div>
        <div class="mt-3.5">
            <p class="text-[11px] font-medium text-slate-400">Total Omzet Penjualan</p>
            <p class="text-xl font-bold text-slate-800 tracking-tight mt-0.5">
                Rp {{ number_format($totalRevenue, 0, ',', '.') }}
            </p>
        </div>
        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px]">
            <span class="text-slate-400">Piutang berjalan</span>
            <span class="font-semibold {{ $totalReceivables > 0 ? 'text-amber-700' : 'text-emerald-600' }}">
                Rp {{ number_format($totalReceivables, 0, ',', '.') }}
            </span>
        </div>
    </div>
</div>

<!-- Charts Row (Balanced 8 + 4 Grid) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <!-- Left: Trend Penjualan vs Pembelian 7 Hari -->
    <div class="lg:col-span-8 card-soft p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Grafik Penjualan vs Pembelian (7 Hari Terakhir)</h2>
                <p class="text-[11px] text-slate-400">Perbandingan omzet penjualan dan belanja ayam hidup harian</p>
            </div>
            <div class="flex items-center gap-3 text-[11px] font-medium text-slate-500">
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>Penjualan</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-sky-400"></span>Pembelian</span>
            </div>
        </div>
        <div class="relative h-60 w-full">
            <canvas id="chart-sales-purchases"></canvas>
        </div>
    </div>

    <!-- Right: Komposisi Stok Gudang -->
    <div class="lg:col-span-4 card-soft p-5 flex flex-col">
        <div class="mb-3">
            <h2 class="text-sm font-semibold text-slate-800">Komposisi Stok Gudang</h2>
            <p class="text-[11px] text-slate-400">Distribusi stok tersedia per kategori (kg)</p>
        </div>
        <div class="relative flex-1 min-h-[210px] flex items-center justify-center">
            @if(count($stockChartValues) > 0)
                <canvas id="chart-stock-composition"></canvas>
            @else
                <p class="text-xs text-slate-400">Belum ada stok di gudang.</p>
            @endif
        </div>
    </div>
</div>

<!-- Compact 8-Stage Alur Utama Grid (2x4 Desktop) -->
<div class="card-soft p-5">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-sm font-semibold text-slate-800">Alur Operasional Rumah Potong Ayam</h2>
            <p class="text-[11px] text-slate-400">Akses cepat seluruh 8 tahapan alur produksi hingga pelaporan</p>
        </div>
        <div class="flex items-center gap-3 text-[10px] font-medium text-slate-400">
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-sky-400"></span>Hulu & Potong</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-400"></span>Stok & Jual</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-400"></span>Keuangan</span>
        </div>
    </div>

    @php
        $pipelineSteps = [
            ['num' => '01', 'title' => 'Pembelian Ayam', 'sub' => 'Supplier & ayam hidup', 'route' => 'purchases.index', 'theme' => 'sky', 'metric' => $stageCounts[1] . ' batch', 'pending' => $pendingQueue['menunggu_periksa']],
            ['num' => '02', 'title' => 'Penerimaan & Cek', 'sub' => 'Timbang & susut awal', 'route' => 'inspections.index', 'theme' => 'sky', 'metric' => $stageCounts[2] . ' cek', 'pending' => $pendingQueue['menunggu_potong']],
            ['num' => '03', 'title' => 'Proses Pemotongan', 'sub' => 'Juleha & verifikasi halal', 'route' => 'slaughters.index', 'theme' => 'sky', 'metric' => $stageCounts[3] . ' potong', 'pending' => $pendingQueue['menunggu_olah']],
            ['num' => '04', 'title' => 'Pembersihan & Olah', 'sub' => 'Bulu, jeroan, potong', 'route' => 'cleanings.index', 'theme' => 'sky', 'metric' => $stageCounts[4] . ' olah', 'pending' => $pendingQueue['menunggu_timbang']],
            ['num' => '05', 'title' => 'Hasil Produksi', 'sub' => 'Timbang karkas & bagian', 'route' => 'production-weighings.index', 'theme' => 'emerald', 'metric' => $stageCounts[5] . ' selesai', 'pending' => 0],
            ['num' => '06', 'title' => 'Gudang / Stok', 'sub' => 'Chiller & cold storage', 'route' => 'stocks.index', 'theme' => 'emerald', 'metric' => $stageCounts[6] . ' item', 'pending' => 0],
            ['num' => '07', 'title' => 'Penjualan & Kirim', 'sub' => 'Order, kasir, surat jalan', 'route' => 'sales.index', 'theme' => 'emerald', 'metric' => $stageCounts[7] . ' order', 'pending' => $pendingQueue['menunggu_kirim']],
            ['num' => '08', 'title' => 'Keuangan & Laporan', 'sub' => 'Laba rugi & evaluasi', 'route' => 'finance.index', 'theme' => 'amber', 'metric' => $stageCounts[8] . ' biaya', 'pending' => 0],
        ];
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach($pipelineSteps as $st)
            @php
                $cardTone = match($st['theme']) {
                    'sky' => 'border-sky-100 bg-[#F5F9FE] hover:border-sky-300/80 hover:bg-[#EDF5FD]',
                    'emerald' => 'border-emerald-100 bg-[#F2FBF6] hover:border-emerald-300/80 hover:bg-[#E7F7EE]',
                    'amber' => 'border-amber-100 bg-[#FDF9EC] hover:border-amber-300/80 hover:bg-[#FAF2DB]',
                };
                $numTone = match($st['theme']) {
                    'sky' => 'bg-white text-sky-700 border-sky-200/70',
                    'emerald' => 'bg-white text-emerald-700 border-emerald-200/70',
                    'amber' => 'bg-white text-amber-800 border-amber-200/70',
                };
            @endphp
            <a href="{{ route($st['route']) }}" data-spa
               class="group rounded-xl border p-3.5 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-soft {{ $cardTone }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $numTone }}">{{ $st['num'] }}</span>
                    <div class="flex items-center gap-1.5">
                        @if($st['pending'] > 0)
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-500/15 text-amber-800 px-2 py-0.5 text-[10px] font-semibold">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>{{ $st['pending'] }} antre
                            </span>
                        @endif
                        <span class="text-[11px] font-semibold text-slate-600">{{ $st['metric'] }}</span>
                    </div>
                </div>
                <p class="mt-2.5 text-xs font-semibold text-slate-800 group-hover:text-slate-950 truncate">{{ $st['title'] }}</p>
                <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $st['sub'] }}</p>
            </a>
        @endforeach
    </div>
</div>

<!-- Bottom 2-Column Analytical Section -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
    <!-- Left: Recent Batches Table -->
    <div class="lg:col-span-7 card-soft overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Batch Produksi Terbaru</h2>
                <p class="text-[11px] text-slate-400">Status terkini dari 6 batch ayam terakhir</p>
            </div>
            <a href="{{ route('purchases.index') }}" data-spa class="text-xs font-medium text-sky-600 hover:text-sky-700 hover:underline">Lihat semua →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-[10px] uppercase tracking-wider text-slate-400 border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-2.5 font-semibold">Batch & Supplier</th>
                        <th class="px-4 py-2.5 font-semibold text-right">Volume</th>
                        <th class="px-4 py-2.5 font-semibold">Tahap</th>
                        <th class="px-4 py-2.5 font-semibold text-right">Rendemen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentBatches as $batch)
                        @php
                            $statusBadge = match($batch->status) {
                                'diterima' => 'bg-sky-50 text-sky-700',
                                'diperiksa' => 'bg-indigo-50 text-indigo-700',
                                'dipotong' => 'bg-violet-50 text-violet-700',
                                'diolah' => 'bg-amber-50 text-amber-800',
                                'selesai_produksi' => 'bg-emerald-50 text-emerald-700',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3">
                                <p class="font-mono font-semibold text-slate-800">{{ $batch->batch_code }}</p>
                                <p class="text-[11px] text-slate-400 truncate max-w-[180px]">{{ $batch->supplier->name }}</p>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <p class="font-semibold text-slate-700">{{ number_format($batch->bird_count) }} ekor</p>
                                <p class="text-[11px] text-slate-400">{{ number_format($batch->total_weight_kg, 1) }} kg</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge-soft {{ $statusBadge }}">{{ $batch->status_label }}</span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($batch->productionWeighing)
                                    <span class="font-bold text-emerald-700">{{ $batch->productionWeighing->yield_percent }}%</span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada data batch ayam masuk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Right: Financial Snapshot + Stock Watch -->
    <div class="lg:col-span-5 space-y-5">
        <!-- Ringkasan Keuangan -->
        <div class="card-soft overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-800">Ringkasan Keuangan</h2>
                <a href="{{ route('finance.index') }}" data-spa class="text-xs font-medium text-amber-700 hover:underline">Detail →</a>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                <div class="px-5 py-2.5 flex items-center justify-between">
                    <span class="text-slate-500">Pemasukan Penjualan</span>
                    <span class="font-semibold text-emerald-700">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</span>
                </div>
                <div class="px-5 py-2.5 flex items-center justify-between">
                    <span class="text-slate-500">Pembelian Ayam Hidup</span>
                    <span class="font-semibold text-slate-700">Rp {{ number_format($totalPurchaseCost, 0, ',', '.') }}</span>
                </div>
                <div class="px-5 py-2.5 flex items-center justify-between">
                    <span class="text-slate-500">Biaya Operasional</span>
                    <span class="font-semibold text-slate-700">Rp {{ number_format($totalOperationalCost, 0, ',', '.') }}</span>
                </div>
                <div class="px-5 py-3 bg-slate-50/70 flex items-center justify-between">
                    <span class="font-semibold text-slate-700">Saldo Kas Operasional</span>
                    <span class="font-bold {{ $netProfit >= 0 ? 'text-emerald-700' : 'text-amber-800' }}">
                        Rp {{ number_format($netProfit, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Pantauan Stok Minimum -->
        <div class="card-soft p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold text-slate-800">Pantauan Stok Minimum</h2>
                <a href="{{ route('stocks.index') }}" data-spa class="text-xs font-medium text-emerald-600 hover:underline">Gudang →</a>
            </div>
            <div class="space-y-2">
                @forelse($lowStocks as $st)
                    <div class="flex items-center justify-between rounded-lg border border-amber-200/60 bg-amber-50/40 px-3 py-2">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-700 truncate">{{ $st->product->name }}</p>
                            <p class="text-[10px] text-slate-400">{{ $st->storageLocation->name }} · min {{ number_format($st->min_stock_kg, 0) }} kg</p>
                        </div>
                        <span class="badge-soft bg-amber-100/80 text-amber-800 font-bold shrink-0">{{ number_format($st->quantity_kg, 1) }} kg</span>
                    </div>
                @empty
                    <div class="rounded-lg bg-emerald-50/60 border border-emerald-100 px-4 py-3 text-center">
                        <p class="text-xs font-medium text-emerald-700">Seluruh stok produk dalam kondisi aman.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Top 5 Pelanggan Terbaik -->
@php
    $canSeeCustomers = in_array(strtolower(auth()->user()->role ?? ''), ['super_admin', 'admin', 'kasir'], true);
    $maxMetric = 1;
    if ($topCustomers->isNotEmpty()) {
        $first = $topCustomers->first();
        $maxMetric = match($rankBy) {
            'frequency' => max(1, (int) $first->rank_orders_count),
            'weight' => max(1, (float) $first->rank_total_weight),
            default => max(1, (float) $first->rank_total_amount),
        };
    }
@endphp
<div class="card-soft overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-slate-800">Peringkat Top 5 Pelanggan</h2>
            <p class="text-[11px] text-slate-400">Pelanggan dengan pembelian tertinggi atau paling sering bertransaksi</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <!-- Filter Dasar Ranking -->
            <div class="inline-flex rounded-xl bg-slate-100/90 p-0.5 text-[11px] font-medium">
                @foreach(['amount' => 'Terbesar (Rp)', 'frequency' => 'Tersering Beli', 'weight' => 'Terberat (kg)'] as $k => $lbl)
                    <a href="{{ route('dashboard', ['rank_by' => $k, 'rank_period' => $rankPeriod]) }}" data-spa
                       class="px-2.5 py-1 rounded-lg transition-all {{ $rankBy === $k ? 'bg-white text-slate-800 shadow-xs font-semibold' : 'text-slate-500 hover:text-slate-700' }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>
            <!-- Filter Periode -->
            <div class="inline-flex rounded-xl bg-slate-100/90 p-0.5 text-[11px] font-medium">
                @foreach(['all' => 'Semua', 'month' => 'Bulan Ini', 'year' => 'Tahun Ini'] as $p => $lbl)
                    <a href="{{ route('dashboard', ['rank_by' => $rankBy, 'rank_period' => $p]) }}" data-spa
                       class="px-2.5 py-1 rounded-lg transition-all {{ $rankPeriod === $p ? 'bg-white text-emerald-700 shadow-xs font-semibold' : 'text-slate-500 hover:text-slate-700' }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>
            @if($canSeeCustomers)
                <a href="{{ route('customers.index', ['rank_by' => $rankBy, 'rank_period' => $rankPeriod]) }}" data-spa
                   class="text-xs font-medium text-emerald-600 hover:text-emerald-700 hover:underline ml-1">Semua →</a>
            @endif
        </div>
    </div>

    @if($topCustomers->isEmpty())
        <div class="px-5 py-8 text-center text-xs text-slate-400">
            Belum ada transaksi pelanggan pada periode yang dipilih.
        </div>
    @else
        <div class="divide-y divide-slate-100">
            @foreach($topCustomers as $idx => $cust)
                @php
                    $rank = $idx + 1;
                    $badgeCls = match($rank) {
                        1 => 'bg-amber-100 text-amber-800 border-amber-200',
                        2 => 'bg-slate-200 text-slate-700 border-slate-300',
                        3 => 'bg-orange-100 text-orange-800 border-orange-200',
                        default => 'bg-sky-50 text-sky-700 border-sky-100',
                    };
                    $val = match($rankBy) {
                        'frequency' => (int) $cust->rank_orders_count,
                        'weight' => (float) $cust->rank_total_weight,
                        default => (float) $cust->rank_total_amount,
                    };
                    $pct = min(100, max(8, round(($val / $maxMetric) * 100)));
                @endphp
                <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-3 hover:bg-slate-50/70 transition-colors">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        <span class="w-7 h-7 rounded-lg border flex items-center justify-center text-xs font-bold shrink-0 {{ $badgeCls }}">
                            #{{ $rank }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <p class="text-xs font-semibold text-slate-800 truncate">{{ $cust->name }}</p>
                                <span class="badge-soft bg-emerald-50 text-emerald-700 text-[10px]">{{ ucfirst($cust->type) }}</span>
                            </div>
                            <div class="mt-1.5 w-full max-w-xs h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full {{ $rank === 1 ? 'bg-amber-400' : 'bg-emerald-400' }}" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-5 text-right shrink-0">
                        <div>
                            <p class="text-xs font-bold {{ $rankBy === 'frequency' ? 'text-sky-700' : 'text-slate-700' }}">{{ number_format($cust->rank_orders_count) }}x</p>
                            <p class="text-[10px] text-slate-400">Transaksi</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold {{ $rankBy === 'weight' ? 'text-emerald-700' : 'text-slate-700' }}">{{ number_format($cust->rank_total_weight ?? 0, 1) }} kg</p>
                            <p class="text-[10px] text-slate-400">Total Berat</p>
                        </div>
                        <div class="min-w-[105px]">
                            <p class="text-xs font-bold {{ $rankBy === 'amount' ? 'text-emerald-700' : 'text-slate-800' }}">Rp {{ number_format($cust->rank_total_amount ?? 0, 0, ',', '.') }}</p>
                            <p class="text-[10px] text-slate-400">Total Belanja</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function initDashboardCharts() {
    if (typeof Chart === 'undefined') return;

    window.RpaCharts = window.RpaCharts || [];
    window.RpaCharts.forEach(c => { try { c.destroy(); } catch (_) {} });
    window.RpaCharts = [];

    const fmtRp = (v) => 'Rp ' + Number(v || 0).toLocaleString('id-ID');

    // 1. Line/Area Chart: Penjualan vs Pembelian 7 Hari
    const spCanvas = document.getElementById('chart-sales-purchases');
    if (spCanvas) {
        const ctx = spCanvas.getContext('2d');
        const salesGrad = ctx.createLinearGradient(0, 0, 0, 220);
        salesGrad.addColorStop(0, 'rgba(16, 185, 129, 0.20)');
        salesGrad.addColorStop(1, 'rgba(16, 185, 129, 0.0)');

        const buyGrad = ctx.createLinearGradient(0, 0, 0, 220);
        buyGrad.addColorStop(0, 'rgba(14, 165, 233, 0.16)');
        buyGrad.addColorStop(1, 'rgba(14, 165, 233, 0.0)');

        const c1 = new Chart(ctx, {
            type: 'line',
            data: {
                labels: @json($chartLabels),
                datasets: [
                    {
                        label: 'Penjualan',
                        data: @json($chartSales),
                        borderColor: '#10b981',
                        backgroundColor: salesGrad,
                        borderWidth: 2,
                        fill: true,
                        tension: 0.38,
                        pointRadius: 3,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#10b981',
                        pointBorderWidth: 2,
                    },
                    {
                        label: 'Pembelian Ayam',
                        data: @json($chartPurchases),
                        borderColor: '#38bdf8',
                        backgroundColor: buyGrad,
                        borderWidth: 2,
                        fill: true,
                        tension: 0.38,
                        pointRadius: 3,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#38bdf8',
                        pointBorderWidth: 2,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        padding: 10,
                        cornerRadius: 10,
                        callbacks: {
                            label: (ctx) => `${ctx.dataset.label}: ${fmtRp(ctx.parsed.y)}`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#94a3b8', font: { size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        ticks: {
                            color: '#94a3b8',
                            font: { size: 10 },
                            callback: (v) => v >= 1000000 ? 'Rp ' + (v / 1000000).toFixed(1) + 'jt' : 'Rp ' + (v / 1000) + 'rb'
                        }
                    }
                }
            }
        });
        window.RpaCharts.push(c1);
    }

    // 2. Doughnut Chart: Komposisi Stok Gudang
    const stCanvas = document.getElementById('chart-stock-composition');
    if (stCanvas) {
        const c2 = new Chart(stCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: @json($stockChartLabels),
                datasets: [{
                    data: @json($stockChartValues),
                    backgroundColor: ['#34d399', '#38bdf8', '#fbbf24', '#a78bfa', '#fb7185'],
                    borderColor: '#ffffff',
                    borderWidth: 2,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 10,
                            boxHeight: 10,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 12,
                            color: '#64748b',
                            font: { size: 11 }
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        padding: 10,
                        cornerRadius: 10,
                        callbacks: {
                            label: (ctx) => `${ctx.label}: ${ctx.parsed} kg`
                        }
                    }
                }
            }
        });
        window.RpaCharts.push(c2);
    }
})();
</script>
@endpush
