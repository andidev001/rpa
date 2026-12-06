@extends('layouts.app')

@section('title', '8. Laporan & Keuangan')
@section('page_title', '8. Laporan dan Keuangan')
@section('page_subtitle', 'Laba rugi, biaya produksi, valuasi stok, penjualan, dan evaluasi hasil pemotongan (rendemen & susut)')

@section('content')
<!-- Banner -->
<div class="rounded-2xl bg-[#FCF6E3] border border-amber-200/70 px-5 py-4 flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-3.5">
        <span class="w-10 h-10 rounded-xl bg-white text-amber-700 font-bold flex items-center justify-center shadow-2xs">8</span>
        <div>
            <h2 class="text-sm font-semibold text-slate-800">Tahap 8 — Laporan Keuangan & Evaluasi Produksi</h2>
            <p class="text-xs text-slate-500">Analisis laba rugi bersih, rincian biaya operasional, nilai aset stok, dan efisiensi pemotongan.</p>
        </div>
    </div>
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <input type="date" name="start_date" value="{{ $startDate }}" class="input-soft py-1.5 px-3 text-xs w-auto bg-white">
        <span class="text-xs text-slate-400">s/d</span>
        <input type="date" name="end_date" value="{{ $endDate }}" class="input-soft py-1.5 px-3 text-xs w-auto bg-white">
        <button type="submit" class="btn-soft-amber py-1.5 px-3.5 text-xs">Filter Periode</button>
    </form>
</div>

<!-- Profit & Loss Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Total Penjualan (Omzet)</span>
        <p class="mt-2 text-2xl font-bold text-slate-800">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-emerald-600">Terbayar: Rp {{ number_format($totalPaidRevenue, 0, ',', '.') }}</p>
    </div>

    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Total Pembelian + Biaya</span>
        <p class="mt-2 text-2xl font-bold text-slate-800">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-400">
            Ayam: Rp {{ number_format($totalPurchaseCost, 0, ',', '.') }} · Ops: Rp {{ number_format($totalOperationalCost, 0, ',', '.') }}
        </p>
    </div>

    <div class="card-soft p-5 {{ $netProfit >= 0 ? 'border-emerald-200/80 bg-emerald-50/20' : 'border-amber-200/80 bg-amber-50/20' }}">
        <span class="text-xs font-medium text-slate-500">Arus Kas / Laba Periode</span>
        <p class="mt-2 text-2xl font-bold {{ $netProfit >= 0 ? 'text-emerald-700' : 'text-amber-800' }}">
            Rp {{ number_format($netProfit, 0, ',', '.') }}
        </p>
        <p class="mt-1 text-xs text-slate-500">Margin {{ $profitMargin }}% (belum termasuk nilai stok)</p>
    </div>

    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Nilai Aset Stok Gudang</span>
        <p class="mt-2 text-2xl font-bold text-slate-800">Rp {{ number_format($stockValuation, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-400">{{ number_format($totalStockKg, 1) }} kg siap jual · Rendemen {{ $avgYield }}%</p>
    </div>
</div>

<!-- Evaluation + Operational Cost Form -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Evaluasi Hasil Pemotongan -->
    <div class="lg:col-span-8 space-y-6">
        <div class="card-soft overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-slate-800">Evaluasi Hasil Pemotongan per Batch</h3>
                    <p class="text-xs text-slate-400">Rata-rata susut awal: {{ $avgShrinkage }}% · Rata-rata rendemen bersih: {{ $avgYield }}%</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-[11px] uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Batch & Supplier</th>
                            <th class="px-5 py-3 font-semibold text-right">Berat Hidup</th>
                            <th class="px-5 py-3 font-semibold text-right">Susut Timbang</th>
                            <th class="px-5 py-3 font-semibold text-right">Hasil Bersih</th>
                            <th class="px-5 py-3 font-semibold text-right">Rendemen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($completedWeighings as $pw)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5">
                                    <span class="font-mono font-semibold text-slate-800">{{ $pw->purchase->batch_code }}</span>
                                    <span class="block text-[11px] text-slate-400">{{ $pw->purchase->supplier->name }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right text-slate-600">{{ number_format($pw->purchase->total_weight_kg, 1) }} kg</td>
                                <td class="px-5 py-3.5 text-right text-sky-700">
                                    {{ $pw->purchase->weighingInspection ? $pw->purchase->weighingInspection->shrinkage_percent . '%' : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-semibold text-slate-800">{{ number_format($pw->total_output_kg, 1) }} kg</td>
                                <td class="px-5 py-3.5 text-right">
                                    <span class="badge-soft {{ $pw->yield_percent >= 75 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }} font-bold">
                                        {{ $pw->yield_percent }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-slate-400">Belum ada batch selesai produksi pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Operational Costs Table -->
        <div class="card-soft overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-800">Rincian Biaya Produksi & Operasional</h3>
                <span class="text-xs font-semibold text-amber-800">Total: Rp {{ number_format($totalOperationalCost, 0, ',', '.') }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-[11px] uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Tanggal</th>
                            <th class="px-5 py-3 font-semibold">Kategori</th>
                            <th class="px-5 py-3 font-semibold">Keterangan</th>
                            <th class="px-5 py-3 font-semibold text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($operationalCosts as $cost)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3 text-slate-400 whitespace-nowrap">{{ $cost->cost_date->format('d M Y') }}</td>
                                <td class="px-5 py-3">
                                    <span class="badge-soft bg-amber-50 text-amber-800">{{ $cost->category_label }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-700">
                                    {{ $cost->description }}
                                    @if($cost->purchase)
                                        <span class="block text-[10px] text-slate-400 font-mono">Batch: {{ $cost->purchase->batch_code }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right font-semibold text-slate-800 whitespace-nowrap">
                                    Rp {{ number_format($cost->amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-slate-400">Belum ada biaya operasional tercatat pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Form Add Operational Cost -->
    <div class="lg:col-span-4 card-soft p-6 h-fit">
        <h3 class="text-sm font-semibold text-slate-800 mb-4">Catat Biaya Produksi / Operasional</h3>
        <form action="{{ route('reports.store-cost') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="label-soft">Tanggal Biaya</label>
                <input type="date" name="cost_date" value="{{ now()->toDateString() }}" required class="input-soft">
            </div>
            <div>
                <label class="label-soft">Kategori Biaya</label>
                <select name="category" required class="input-soft">
                    <option value="tenaga_kerja">Tenaga Kerja</option>
                    <option value="listrik_air">Listrik & Air</option>
                    <option value="es_pendingin">Es & Pendingin</option>
                    <option value="kemasan">Kemasan & Plastik</option>
                    <option value="transportasi">Transportasi & BBM</option>
                    <option value="perawatan">Perawatan Alat</option>
                    <option value="lainnya">Lainnya</option>
                </select>
            </div>
            <div>
                <label class="label-soft">Terkait Batch (Opsional)</label>
                <select name="live_bird_purchase_id" class="input-soft">
                    <option value="">Umum / Tidak spesifik batch</option>
                    @foreach($allBatches as $b)
                        <option value="{{ $b->id }}">{{ $b->batch_code }} ({{ $b->purchase_date->format('d/m') }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label-soft">Keterangan</label>
                <input type="text" name="description" required class="input-soft" placeholder="Contoh: Es balok & plastik kemasan">
            </div>
            <div>
                <label class="label-soft">Nominal (Rp)</label>
                <input type="number" name="amount" min="1" required class="input-soft" placeholder="500000">
            </div>
            <button type="submit" class="btn-primary w-full">Simpan Biaya Operasional</button>
        </form>
    </div>
</div>
@endsection
