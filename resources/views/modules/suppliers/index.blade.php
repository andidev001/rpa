@extends('layouts.app')

@section('title', 'Data Supplier')
@section('page_title', 'Data Supplier')
@section('page_subtitle', 'Kelola data pemasok ayam hidup, kontak peternakan, dan total riwayat pasokan')

@section('content')
<div class="card-soft overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-sm font-semibold text-slate-800">Daftar Pemasok Ayam Hidup</h3>
            <p class="text-xs text-slate-400">Server-side Yajra DataTables</p>
        </div>
        <button type="button" onclick="openModal('modal-supplier')" class="btn-primary text-xs">
            + Tambah Supplier
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.suppliers') }}"
               data-dt-columns='[
                   {"data":"name","name":"name"},
                   {"data":"contact","name":"phone","orderable":false},
                   {"data":"supply_total","name":"purchases_count","searchable":false},
                   {"data":"status_badge","name":"is_active","searchable":false},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Supplier</th>
                    <th>Kontak & Alamat</th>
                    <th>Total Pasokan</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Tambah Supplier -->
<div id="modal-supplier" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Tambah Supplier Baru</h3>
                <p class="text-xs text-slate-400">Masukkan data peternakan / pemasok ayam hidup</p>
            </div>
            <button type="button" onclick="closeModal('modal-supplier')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>

        <form action="{{ route('suppliers.store') }}" method="POST" data-ajax-form class="space-y-4">
            @csrf
            <div>
                <label class="label-soft">Nama Supplier / Peternakan</label>
                <input type="text" name="name" required class="input-soft" placeholder="Contoh: CV Broiler Sejahtera">
            </div>
            <div>
                <label class="label-soft">No. Telepon / WhatsApp</label>
                <input type="text" name="phone" class="input-soft" placeholder="0812-xxxx-xxxx">
            </div>
            <div>
                <label class="label-soft">Alamat Peternakan</label>
                <textarea name="address" rows="2" class="input-soft" placeholder="Alamat lengkap..."></textarea>
            </div>
            <div>
                <label class="label-soft">Catatan</label>
                <textarea name="notes" rows="2" class="input-soft" placeholder="Kualitas, jadwal kirim, dll..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-supplier')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Supplier</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Supplier -->
<div id="modal-edit-supplier" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Data Supplier</h3>
            <button type="button" onclick="closeModal('modal-edit-supplier')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-supplier" method="POST" data-ajax-form class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="label-soft">Nama Supplier / Peternakan</label>
                <input type="text" name="name" id="es_name" required class="input-soft">
            </div>
            <div>
                <label class="label-soft">No. Telepon / WhatsApp</label>
                <input type="text" name="phone" id="es_phone" class="input-soft">
            </div>
            <div>
                <label class="label-soft">Alamat Peternakan</label>
                <textarea name="address" id="es_address" rows="2" class="input-soft"></textarea>
            </div>
            <div>
                <label class="label-soft">Catatan</label>
                <textarea name="notes" id="es_notes" rows="2" class="input-soft"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-supplier')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.editSupplier = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-supplier').action = btn.dataset.url;
    document.getElementById('es_name').value = d.name || '';
    document.getElementById('es_phone').value = d.phone || '';
    document.getElementById('es_address').value = d.address || '';
    document.getElementById('es_notes').value = d.notes || '';
    openModal('modal-edit-supplier');
};
</script>
@endpush
