@extends('layouts.app')

@section('title', 'Pembelian Ayam')
@section('page_title', 'Pembelian Ayam Hidup')
@section('page_subtitle', 'Pencatatan transaksi pembelian ayam hidup dari supplier beserta berat, harga, dan kondisi')

@section('content')
<div class="rounded-2xl bg-[#EFF5FC] border border-sky-100 px-5 py-4 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h2 class="text-sm font-semibold text-slate-800">Transaksi Pembelian Ayam Hidup</h2>
        <p class="text-xs text-slate-500">Setiap pembelian membuat kode batch baru untuk diproses di Penerimaan Ayam.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('inspections.index') }}" data-spa class="btn-soft-sky text-xs">Ke Penerimaan →</a>
        <button type="button" onclick="openModal('modal-purchase')" class="btn-primary text-xs">+ Catat Pembelian</button>
    </div>
</div>

<div class="card-soft overflow-hidden">
    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.purchases') }}"
               data-dt-columns='[
                   {"data":"batch_code","name":"batch_code"},
                   {"data":"supplier_name","name":"supplier.name","orderable":false},
                   {"data":"qty_weight","name":"bird_count","searchable":false},
                   {"data":"total_cost","name":"total_cost","searchable":false},
                   {"data":"status_col","name":"status"},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Batch & Tanggal</th>
                    <th>Supplier</th>
                    <th>Ekor / Berat</th>
                    <th>Total Harga</th>
                    <th>Kondisi & Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Catat Pembelian -->
<div id="modal-purchase" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Catat Pembelian Ayam Hidup</h3>
                <p class="text-xs text-slate-400">Input batch pembelian baru dari supplier</p>
            </div>
            <button type="button" onclick="closeModal('modal-purchase')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>

        <form action="{{ route('purchases.store') }}" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Kode Batch</label>
                    <input type="text" name="batch_code" value="{{ $suggestedBatchCode }}" required class="input-soft font-mono text-xs">
                </div>
                <div>
                    <label class="label-soft">Tanggal Terima</label>
                    <input type="date" name="purchase_date" value="{{ now()->toDateString() }}" required class="input-soft">
                </div>
            </div>

            <div>
                <label class="label-soft">Supplier / Peternakan</label>
                <select name="supplier_id" required class="input-soft">
                    <option value="">Pilih Supplier...</option>
                    @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Jumlah Ekor</label>
                    <input type="number" name="bird_count" value="300" min="1" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Berat Total (kg)</label>
                    <input type="number" step="0.01" name="total_weight_kg" id="p_weight" value="540" min="0.1" required class="input-soft" oninput="calcTotal()">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Harga / kg (Rp)</label>
                    <input type="number" name="price_per_kg" id="p_price" value="22500" min="0" required class="input-soft" oninput="calcTotal()">
                </div>
                <div>
                    <label class="label-soft">Mati di Jalan (DOA)</label>
                    <input type="number" name="doa_count" value="0" min="0" class="input-soft">
                </div>
            </div>

            <div>
                <label class="label-soft">Kondisi Ayam</label>
                <select name="chicken_condition" required class="input-soft">
                    <option value="sehat">Sehat & Aktif</option>
                    <option value="campuran">Campuran (Sebagian Lemas)</option>
                    <option value="lemas">Lemas / Stres Perjalanan</option>
                </select>
            </div>

            <div class="rounded-xl bg-sky-50/70 border border-sky-100 px-3.5 py-2.5 flex items-center justify-between">
                <span class="text-xs text-slate-500">Estimasi Total Pembelian</span>
                <span id="p_total_display" class="text-sm font-bold text-sky-800">Rp 12.150.000</span>
            </div>

            <div>
                <label class="label-soft">Catatan</label>
                <textarea name="notes" rows="2" class="input-soft" placeholder="Catatan pengiriman..."></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-purchase')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Pembelian</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Pembelian -->
<div id="modal-edit-purchase" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Pembelian: <span id="ep_code" class="font-mono text-sm"></span></h3>
            <button type="button" onclick="closeModal('modal-edit-purchase')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-purchase" method="POST" data-ajax-form class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Tanggal Terima</label>
                    <input type="date" name="purchase_date" id="ep_date" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Supplier</label>
                    <select name="supplier_id" id="ep_supplier" required class="input-soft">
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Jumlah Ekor</label>
                    <input type="number" name="bird_count" id="ep_birds" min="1" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Berat Total (kg)</label>
                    <input type="number" step="0.01" name="total_weight_kg" id="ep_weight" min="0.1" required class="input-soft">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Harga / kg (Rp)</label>
                    <input type="number" name="price_per_kg" id="ep_price" min="0" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Mati di Jalan (DOA)</label>
                    <input type="number" name="doa_count" id="ep_doa" min="0" class="input-soft">
                </div>
            </div>
            <div>
                <label class="label-soft">Kondisi Ayam</label>
                <select name="chicken_condition" id="ep_cond" required class="input-soft">
                    <option value="sehat">Sehat & Aktif</option>
                    <option value="campuran">Campuran</option>
                    <option value="lemas">Lemas</option>
                </select>
            </div>
            <div>
                <label class="label-soft">Catatan</label>
                <textarea name="notes" id="ep_notes" rows="2" class="input-soft"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-purchase')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function calcTotal() {
    const wEl = document.getElementById('p_weight');
    const pEl = document.getElementById('p_price');
    const disp = document.getElementById('p_total_display');
    if (!wEl || !pEl || !disp) return;
    const total = Math.round((parseFloat(wEl.value) || 0) * (parseFloat(pEl.value) || 0));
    disp.innerText = 'Rp ' + total.toLocaleString('id-ID');
}
calcTotal();

window.editPurchase = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-purchase').action = btn.dataset.url;
    document.getElementById('ep_code').textContent = d.batch_code || '';
    document.getElementById('ep_date').value = d.purchase_date || '';
    document.getElementById('ep_supplier').value = d.supplier_id || '';
    document.getElementById('ep_birds').value = d.bird_count || 0;
    document.getElementById('ep_weight').value = d.total_weight_kg || 0;
    document.getElementById('ep_price').value = d.price_per_kg || 0;
    document.getElementById('ep_doa').value = d.doa_count || 0;
    document.getElementById('ep_cond').value = d.chicken_condition || 'sehat';
    document.getElementById('ep_notes').value = d.notes || '';
    openModal('modal-edit-purchase');
};
</script>
@endpush
