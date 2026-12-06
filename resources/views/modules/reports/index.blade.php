@extends('layouts.app')

@section('title', $pageTitle)
@section('page_title', $pageTitle)
@section('page_subtitle', $periodLabel . ' — Rekap data tabel server-side & cetak dokumen PDF')

@section('content')
<!-- Compact Summary Strip -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
    <div class="card-soft px-4 py-3.5">
        <span class="text-[11px] text-slate-400">Ayam Masuk</span>
        <p class="mt-1 text-base font-bold text-slate-800">{{ number_format($summary['birds_in']) }} <span class="text-[11px] font-normal text-slate-400">ekor</span></p>
    </div>
    <div class="card-soft px-4 py-3.5">
        <span class="text-[11px] text-slate-400">Produksi & Rendemen</span>
        <p class="mt-1 text-base font-bold text-emerald-700">{{ number_format($summary['production_kg'], 1) }} kg <span class="text-[11px] font-medium text-emerald-600">({{ $summary['avg_yield'] }}%)</span></p>
    </div>
    <div class="card-soft px-4 py-3.5">
        <span class="text-[11px] text-slate-400">Omzet Penjualan</span>
        <p class="mt-1 text-base font-bold text-slate-800">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</p>
    </div>
    <div class="card-soft px-4 py-3.5">
        <span class="text-[11px] text-slate-400">Laba / Rugi Periode</span>
        <p class="mt-1 text-base font-bold {{ $summary['net_profit'] >= 0 ? 'text-emerald-700' : 'text-amber-800' }}">Rp {{ number_format($summary['net_profit'], 0, ',', '.') }}</p>
    </div>
</div>

<!-- Main Report DataTable Card -->
<div class="card-soft overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-slate-800">{{ $periodLabel }}</h2>
            <p class="text-[11px] text-slate-400">Data transaksi periode terpilih · Stok gudang saat ini {{ number_format($summary['stock_kg'], 1) }} kg</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route($routeName) }}" data-spa-filter class="flex items-center gap-2">
                @if($period === 'harian')
                    <input type="date" name="date" value="{{ $date }}" class="input-soft py-1.5 px-2.5 text-xs w-auto">
                @elseif($period === 'tahunan')
                    <input type="number" name="year" value="{{ $year }}" min="2020" max="2035" class="input-soft py-1.5 px-2.5 text-xs w-20">
                @else
                    <input type="month" name="month" value="{{ $month }}" class="input-soft py-1.5 px-2.5 text-xs w-auto">
                @endif
                <button type="submit" class="btn-soft-amber py-1.5 px-3 text-xs">Tampilkan</button>
            </form>
            <button type="button"
                    onclick="openPdfModal('{{ route('pdf.report', ['period' => $period, 'date' => $date, 'month' => $month, 'year' => $year]) }}', '{{ $periodLabel }}')"
                    class="btn-primary py-1.5 px-3 text-xs">
                Cetak PDF
            </button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.report-sales', ['start_date' => $start, 'end_date' => $end]) }}"
               data-dt-columns='[
                   {"data":"order_date","name":"order_date"},
                   {"data":"order_number","name":"order_number"},
                   {"data":"customer_name","name":"customer.name"},
                   {"data":"total_weight_kg","name":"total_weight_kg","searchable":false},
                   {"data":"total_amount","name":"total_amount","searchable":false},
                   {"data":"payment_status","name":"payment_status"},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>No. Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Berat</th>
                    <th>Total Tagihan</th>
                    <th>Status Bayar</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection
