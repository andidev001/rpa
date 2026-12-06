@extends('layouts.app')

@section('title', 'Gudang / Stok')
@section('page_title', 'Gudang / Stok & Penyimpanan')
@section('page_subtitle', 'Stok produk berdasarkan berat dan lokasi pendingin (Chiller/Cold Storage/Freezer) serta mutasi stok')

@section('content')
<!-- Storage Locations Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    @foreach($locations as $loc)
        @php
            $load = $loc->stocks->sum('quantity_kg');
            $pct = $loc->capacity_kg > 0 ? min(100, round(($load / $loc->capacity_kg) * 100)) : 0;
        @endphp
        <div class="card-soft p-5">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-slate-800">{{ $loc->name }}</h3>
                    <p class="text-[11px] text-slate-400">{{ strtoupper(str_replace('_', ' ', $loc->type)) }} · {{ $loc->code }}</p>
                </div>
                <span class="badge-soft bg-sky-50 text-sky-700 font-semibold">{{ $loc->temperature_c }}°C</span>
            </div>
            <div class="mt-4">
                <div class="flex items-center justify-between text-xs mb-1.5">
                    <span class="font-semibold text-slate-700">{{ number_format($load, 1) }} kg</span>
                    <span class="text-slate-400">Kapasitas {{ number_format($loc->capacity_kg, 0) }} kg ({{ $pct }}%)</span>
                </div>
                <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full bg-emerald-400 transition-all duration-500" style="width: {{ $pct }}%"></div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<!-- Stocks Yajra Table -->
<div class="card-soft overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <form id="stock-filter-form" class="flex flex-wrap items-center gap-2">
            <select name="location_id" onchange="RpaApp.reloadTables()" class="input-soft py-1.5 px-3 text-xs w-auto">
                <option value="">Semua Lokasi</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                @endforeach
            </select>
            <select name="category" onchange="RpaApp.reloadTables()" class="input-soft py-1.5 px-3 text-xs w-auto">
                <option value="">Semua Kategori</option>
                <option value="karkas">Karkas Utuh</option>
                <option value="potongan">Potongan Daging</option>
                <option value="jeroan">Jeroan</option>
                <option value="kepala_kaki">Kepala & Kaki</option>
                <option value="sampingan">Produk Sampingan</option>
            </select>
        </form>
        <button type="button" onclick="openModal('modal-stock-adjust')" class="btn-primary text-xs">+ Penyesuaian / Opname Stok</button>
    </div>

    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.stocks') }}"
               data-dt-filter="stock-filter-form"
               data-dt-columns='[
                   {"data":"product_info","name":"product.name"},
                   {"data":"location_info","name":"storageLocation.name"},
                   {"data":"quantity_kg","name":"quantity_kg","searchable":false},
                   {"data":"valuation","name":"valuation","orderable":false,"searchable":false},
                   {"data":"status_col","name":"status_col","orderable":false,"searchable":false},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Lokasi Penyimpanan</th>
                    <th>Stok Tersedia</th>
                    <th>Nilai Estimasi</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Stock Movements Yajra Table -->
<div class="card-soft overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100">
        <h3 class="text-sm font-semibold text-slate-800">Riwayat Mutasi Stok</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.stock-movements') }}"
               data-dt-columns='[
                   {"data":"moved_at","name":"moved_at"},
                   {"data":"type","name":"type"},
                   {"data":"item","name":"product.name","orderable":false},
                   {"data":"quantity_kg","name":"quantity_kg","searchable":false},
                   {"data":"notes","name":"notes"}
               ]'>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Jenis</th>
                    <th>Produk & Lokasi</th>
                    <th>Berat</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Penyesuaian Stok -->
<div id="modal-stock-adjust" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Penyesuaian / Opname Stok</h3>
                <p class="text-xs text-slate-400">Tambah, kurangi, atau set ulang saldo stok</p>
            </div>
            <button type="button" onclick="closeModal('modal-stock-adjust')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>

        <form action="{{ route('stocks.adjust') }}" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
            @csrf
            <div>
                <label class="label-soft">Produk</label>
                <select name="product_id" required class="input-soft">
                    @foreach($products as $prod)
                        <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label-soft">Lokasi Penyimpanan</label>
                <select name="storage_location_id" required class="input-soft">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Jenis Mutasi</label>
                    <select name="type" required class="input-soft">
                        <option value="masuk">Stok Masuk (+)</option>
                        <option value="keluar">Stok Keluar (-)</option>
                        <option value="penyesuaian">Set Opname (=)</option>
                    </select>
                </div>
                <div>
                    <label class="label-soft">Jumlah (kg)</label>
                    <input type="number" step="0.1" min="0.1" name="quantity_kg" required class="input-soft" placeholder="10.0">
                </div>
            </div>
            <div>
                <label class="label-soft">Keterangan</label>
                <input type="text" name="notes" class="input-soft" placeholder="Alasan penyesuaian...">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-stock-adjust')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Penyesuaian</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Stok -->
<div id="modal-edit-stock" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Stok: <span id="est_label" class="text-sm font-normal text-slate-500"></span></h3>
            <button type="button" onclick="closeModal('modal-edit-stock')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-stock" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Jumlah Stok (kg)</label>
                    <input type="number" step="0.1" min="0" name="quantity_kg" id="est_qty" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Batas Minimum (kg)</label>
                    <input type="number" step="0.1" min="0" name="min_stock_kg" id="est_min" required class="input-soft">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-stock')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.editStock = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-stock').action = btn.dataset.url;
    document.getElementById('est_label').textContent = d.label || '';
    document.getElementById('est_qty').value = d.quantity_kg ?? 0;
    document.getElementById('est_min').value = d.min_stock_kg ?? 25;
    openModal('modal-edit-stock');
};
</script>
@endpush
