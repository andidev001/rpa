@extends('layouts.app')

@section('title', 'Harga & Satuan Produk')
@section('page_title', 'Pengaturan — Harga & Satuan Produk')
@section('page_subtitle', 'Kelola daftar produk hasil potong, kategori, harga jual default, dan satuan')

@section('content')
<div class="card-soft overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-slate-800">Daftar Produk, Harga & Satuan</h2>
            <p class="text-xs text-slate-400">Harga default otomatis dipakai saat membuat pesanan penjualan</p>
        </div>
        <button type="button" onclick="openModal('modal-add-product')" class="btn-primary text-xs">+ Tambah Produk</button>
    </div>
    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.settings-products') }}"
               data-dt-columns='[
                   {"data":"name","name":"name"},
                   {"data":"default_price","name":"default_price","searchable":false},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Harga / Satuan</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Tambah Produk -->
<div id="modal-add-product" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Tambah Produk Hasil Potong</h3>
            <button type="button" onclick="closeModal('modal-add-product')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form action="{{ route('master.products.store') }}" method="POST" data-ajax-form class="space-y-4">
            @csrf
            <div>
                <label class="label-soft">Nama Produk</label>
                <input type="text" name="name" required class="input-soft" placeholder="Contoh: Paha Fillet">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Kategori</label>
                    <select name="category" required class="input-soft">
                        <option value="karkas">Karkas Utuh</option>
                        <option value="potongan">Potongan Daging</option>
                        <option value="jeroan">Jeroan</option>
                        <option value="kepala_kaki">Kepala & Kaki</option>
                        <option value="sampingan">Produk Sampingan</option>
                    </select>
                </div>
                <div>
                    <label class="label-soft">Harga Default (Rp)</label>
                    <input type="number" name="default_price" min="0" required class="input-soft" placeholder="38000">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-add-product')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Produk</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Produk -->
<div id="modal-edit-product" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Produk, Harga & Satuan</h3>
            <button type="button" onclick="closeModal('modal-edit-product')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-product" method="POST" data-ajax-form class="space-y-4">
            @csrf
            @method('PATCH')
            <div>
                <label class="label-soft">Nama Produk</label>
                <input type="text" name="name" id="epr_name" required class="input-soft">
            </div>
            <div>
                <label class="label-soft">Kategori</label>
                <select name="category" id="epr_cat" required class="input-soft">
                    <option value="karkas">Karkas Utuh</option>
                    <option value="potongan">Potongan Daging</option>
                    <option value="jeroan">Jeroan</option>
                    <option value="kepala_kaki">Kepala & Kaki</option>
                    <option value="sampingan">Produk Sampingan</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Harga Default (Rp)</label>
                    <input type="number" name="default_price" id="epr_price" min="0" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Satuan</label>
                    <select name="unit" id="epr_unit" required class="input-soft">
                        <option value="kg">kg</option>
                        <option value="ekor">ekor</option>
                        <option value="pack">pack</option>
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-product')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Produk</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.editProduct = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-product').action = btn.dataset.url;
    document.getElementById('epr_name').value = d.name || '';
    document.getElementById('epr_cat').value = d.category || 'karkas';
    document.getElementById('epr_price').value = d.default_price || 0;
    document.getElementById('epr_unit').value = d.unit || 'kg';
    openModal('modal-edit-product');
};
</script>
@endpush
