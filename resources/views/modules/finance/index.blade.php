@extends('layouts.app')

@section('title', 'Keuangan')
@section('page_title', 'Keuangan — Pemasukan, Pengeluaran & Laba Rugi')
@section('page_subtitle', 'Pantau arus kas pemasukan penjualan, pengeluaran pembelian & operasional, serta perhitungan laba rugi')

@section('content')
<div class="rounded-2xl bg-[#FCF6E3] border border-amber-200/70 px-5 py-4 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h2 class="text-sm font-semibold text-slate-800">Ringkasan Keuangan & Laba Rugi</h2>
        <p class="text-xs text-slate-500">Periode {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <form method="GET" action="{{ route('finance.index') }}" data-spa-filter class="flex flex-wrap items-center gap-2">
            <input type="date" name="start_date" value="{{ $startDate }}" class="input-soft py-1.5 px-3 text-xs w-auto bg-white">
            <span class="text-xs text-slate-400">s/d</span>
            <input type="date" name="end_date" value="{{ $endDate }}" class="input-soft py-1.5 px-3 text-xs w-auto bg-white">
            <button type="submit" class="btn-soft-amber py-1.5 px-3 text-xs">Filter</button>
        </form>
        <button type="button"
                onclick="openPdfModal('{{ route('pdf.finance', ['start_date' => $startDate, 'end_date' => $endDate]) }}', 'Laporan Keuangan & Laba Rugi')"
                class="btn-soft-sky py-1.5 px-3 text-xs">Cetak PDF</button>
        <button type="button" onclick="openModal('modal-cost')" class="btn-primary py-1.5 px-3 text-xs">+ Catat Pengeluaran</button>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Total Pemasukan (Penjualan)</span>
        <p class="mt-2 text-2xl font-bold text-emerald-700">Rp {{ number_format($totalIncome, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-400">Kas masuk: Rp {{ number_format($totalCashIn, 0, ',', '.') }}</p>
    </div>
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Pengeluaran Pembelian Ayam</span>
        <p class="mt-2 text-2xl font-bold text-slate-800">Rp {{ number_format($totalPurchaseOut, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-400">{{ $purchases->count() }} transaksi pembelian</p>
    </div>
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Biaya Operasional / Produksi</span>
        <p class="mt-2 text-2xl font-bold text-amber-800">Rp {{ number_format($totalOpsOut, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-400">{{ $operationalCosts->count() }} catatan biaya</p>
    </div>
    <div class="card-soft p-5 {{ $netProfit >= 0 ? 'border-emerald-200/80 bg-emerald-50/30' : 'border-rose-200/80 bg-rose-50/30' }}">
        <span class="text-xs font-medium text-slate-500">Laba / Rugi (Sebelum Pajak)</span>
        <p class="mt-2 text-2xl font-bold {{ $netProfit >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
            Rp {{ number_format($netProfit, 0, ',', '.') }}
        </p>
        <p class="mt-1 text-xs text-slate-500">Margin {{ $marginPercent }}%</p>
    </div>
</div>

<!-- Ringkasan Estimasi Pajak & Laba Setelah Pajak -->
<div class="card-soft px-5 py-4 bg-gradient-to-r from-[#F8FAFC] via-white to-[#F2FAF6] flex flex-wrap items-center justify-between gap-4">
    <div class="flex flex-wrap items-center gap-6">
        <div>
            <span class="text-[11px] font-medium text-slate-400 block">Skema & Tarif Pajak</span>
            <p class="text-xs font-semibold text-slate-800 mt-0.5">
                {{ $taxModeLabel }} · <span class="badge-soft bg-sky-50 text-sky-700 font-bold">{{ $taxRate }}%</span>
            </p>
            <p class="text-[10px] text-slate-400 mt-0.5">Dasar: Rp {{ number_format($taxBase, 0, ',', '.') }}</p>
        </div>
        <div class="border-l border-slate-200/70 pl-5">
            <span class="text-[11px] font-medium text-slate-400 block">Estimasi Pajak Periode Ini</span>
            <p class="text-base font-bold text-amber-800 mt-0.5">Rp {{ number_format($estimatedTax, 0, ',', '.') }}</p>
            <p class="text-[10px] text-slate-400">{{ $taxRate > 0 ? 'Otomatis ikut tercetak di PDF' : 'Nonaktif (tarif 0%)' }}</p>
        </div>
        <div class="border-l border-slate-200/70 pl-5">
            <span class="text-[11px] font-medium text-slate-500 block">Laba Bersih Setelah Pajak</span>
            <p class="text-base font-bold {{ $netProfitAfterTax >= 0 ? 'text-emerald-700' : 'text-rose-700' }} mt-0.5">
                Rp {{ number_format($netProfitAfterTax, 0, ',', '.') }}
            </p>
            <p class="text-[10px] text-slate-400">Laba sebelum pajak − estimasi pajak</p>
        </div>
    </div>
    <button type="button" onclick="openModal('modal-tax-setting')" class="btn-soft-sky text-xs shrink-0">
        Atur Pajak ({{ $taxRate }}%)
    </button>
</div>

<!-- Biaya Operasional Yajra Table -->
<div class="card-soft overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
        <h3 class="text-sm font-semibold text-slate-800">Rincian Biaya Produksi & Operasional</h3>
        <span class="text-xs font-semibold text-amber-800">Total: Rp {{ number_format($totalOpsOut, 0, ',', '.') }}</span>
    </div>
    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.finance-costs', ['start_date' => $startDate, 'end_date' => $endDate]) }}"
               data-dt-columns='[
                   {"data":"cost_date","name":"cost_date"},
                   {"data":"category","name":"category"},
                   {"data":"description","name":"description"},
                   {"data":"amount","name":"amount","searchable":false},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kategori</th>
                    <th>Keterangan</th>
                    <th>Nominal</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Catat Pengeluaran -->
<div id="modal-cost" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Catat Biaya Produksi / Operasional</h3>
                <p class="text-xs text-slate-400">Catat pengeluaran upah, listrik, es, kemasan, atau transportasi</p>
            </div>
            <button type="button" onclick="closeModal('modal-cost')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>

        <form action="{{ route('reports.store-cost') }}" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Tanggal</label>
                    <input type="date" name="cost_date" value="{{ now()->toDateString() }}" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Kategori</label>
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
            </div>
            <div>
                <label class="label-soft">Terkait Batch (Opsional)</label>
                <select name="live_bird_purchase_id" class="input-soft">
                    <option value="">Umum</option>
                    @foreach($allBatches as $b)
                        <option value="{{ $b->id }}">{{ $b->batch_code }}</option>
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
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-cost')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Pengeluaran</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Pengeluaran -->
<div id="modal-edit-cost" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Biaya Operasional</h3>
            <button type="button" onclick="closeModal('modal-edit-cost')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-cost" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Tanggal</label>
                    <input type="date" name="cost_date" id="ecost_date" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Kategori</label>
                    <select name="category" id="ecost_cat" required class="input-soft">
                        <option value="tenaga_kerja">Tenaga Kerja</option>
                        <option value="listrik_air">Listrik & Air</option>
                        <option value="es_pendingin">Es & Pendingin</option>
                        <option value="kemasan">Kemasan & Plastik</option>
                        <option value="transportasi">Transportasi & BBM</option>
                        <option value="perawatan">Perawatan Alat</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="label-soft">Keterangan</label>
                <input type="text" name="description" id="ecost_desc" required class="input-soft">
            </div>
            <div>
                <label class="label-soft">Nominal (Rp)</label>
                <input type="number" name="amount" id="ecost_amt" min="1" required class="input-soft">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-cost')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Pengaturan Estimasi Pajak -->
<div id="modal-tax-setting" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Pengaturan Estimasi Pajak</h3>
                <p class="text-xs text-slate-400">Hanya tampil di Keuangan & PDF Laporan Keuangan (tidak mengubah nota pelanggan)</p>
            </div>
            <button type="button" onclick="closeModal('modal-tax-setting')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form action="{{ route('finance.tax.update') }}" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="label-soft">Dasar Perhitungan Pajak</label>
                <select name="tax_mode" required class="input-soft text-xs">
                    <option value="omzet" {{ $taxMode === 'omzet' ? 'selected' : '' }}>PPh Final UMKM (% dari Total Omzet Penjualan)</option>
                    <option value="laba" {{ $taxMode === 'laba' ? 'selected' : '' }}>PPh Badan / Pembukuan (% dari Laba Bersih)</option>
                </select>
            </div>
            <div>
                <label class="label-soft">Tarif Pajak (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="tax_rate" value="{{ $taxRate }}" required class="input-soft text-xs">
                <p class="text-[11px] text-slate-400 mt-1">Contoh: <strong>0.5</strong> untuk PPh Final UMKM 0,5%. Isi <strong>0</strong> jika ingin menonaktifkan estimasi pajak.</p>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-tax-setting')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Pengaturan Pajak</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.editCost = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-cost').action = btn.dataset.url;
    document.getElementById('ecost_date').value = d.cost_date || '';
    document.getElementById('ecost_cat').value = d.category || 'lainnya';
    document.getElementById('ecost_desc').value = d.description || '';
    document.getElementById('ecost_amt').value = d.amount || 0;
    openModal('modal-edit-cost');
};
</script>
@endpush
