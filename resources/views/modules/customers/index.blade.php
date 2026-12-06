@extends('layouts.app')

@section('title', 'Data Pelanggan')
@section('page_title', 'Data Pelanggan')
@section('page_subtitle', 'Kelola data pembeli, restoran, pasar, katering, dan distributor')

@section('content')
<div class="card-soft overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-sm font-semibold text-slate-800">Daftar Pembeli & Distributor</h3>
            <p class="text-xs text-slate-400">Server-side Yajra DataTables</p>
        </div>
        <button type="button" onclick="openModal('modal-customer')" class="btn-primary text-xs">
            + Tambah Pelanggan
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.customers') }}"
               data-dt-columns='[
                   {"data":"name","name":"name"},
                   {"data":"type","name":"type"},
                   {"data":"contact","name":"phone","orderable":false},
                   {"data":"total_spent","name":"sales_orders_count","searchable":false},
                   {"data":"receivables","name":"receivables","orderable":false,"searchable":false},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>Kategori</th>
                    <th>Kontak & Alamat</th>
                    <th>Total Belanja</th>
                    <th>Sisa Piutang</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Tambah Pelanggan -->
<div id="modal-customer" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Tambah Pelanggan Baru</h3>
                <p class="text-xs text-slate-400">Isi informasi pembeli atau distributor</p>
            </div>
            <button type="button" onclick="closeModal('modal-customer')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>

        <form action="{{ route('customers.store') }}" method="POST" data-ajax-form class="space-y-4">
            @csrf
            <div>
                <label class="label-soft">Nama Pelanggan / Usaha</label>
                <input type="text" name="name" required class="input-soft" placeholder="Contoh: Resto Ayam Goreng Maju">
            </div>
            <div>
                <label class="label-soft">Kategori Pelanggan</label>
                <select name="type" required class="input-soft">
                    <option value="restoran">Restoran</option>
                    <option value="pasar">Pasar / Kios</option>
                    <option value="katering">Katering</option>
                    <option value="distributor">Distributor</option>
                    <option value="retail">Retail / Eceran</option>
                </select>
            </div>
            <div>
                <label class="label-soft">No. Telepon / WhatsApp</label>
                <input type="text" name="phone" class="input-soft" placeholder="0812-xxxx-xxxx">
            </div>
            <div>
                <label class="label-soft">Alamat Pengiriman</label>
                <textarea name="address" rows="2" class="input-soft" placeholder="Alamat lengkap pengiriman..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-customer')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Pelanggan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Pelanggan -->
<div id="modal-edit-customer" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Data Pelanggan</h3>
            <button type="button" onclick="closeModal('modal-edit-customer')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-customer" method="POST" data-ajax-form class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="label-soft">Nama Pelanggan / Usaha</label>
                <input type="text" name="name" id="ec_name" required class="input-soft">
            </div>
            <div>
                <label class="label-soft">Kategori</label>
                <select name="type" id="ec_type" required class="input-soft">
                    <option value="restoran">Restoran</option>
                    <option value="pasar">Pasar / Kios</option>
                    <option value="katering">Katering</option>
                    <option value="distributor">Distributor</option>
                    <option value="retail">Retail / Eceran</option>
                </select>
            </div>
            <div>
                <label class="label-soft">No. Telepon</label>
                <input type="text" name="phone" id="ec_phone" class="input-soft">
            </div>
            <div>
                <label class="label-soft">Alamat Pengiriman</label>
                <textarea name="address" id="ec_address" rows="2" class="input-soft"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-customer')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.editCustomer = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-customer').action = btn.dataset.url;
    document.getElementById('ec_name').value = d.name || '';
    document.getElementById('ec_type').value = d.type || 'restoran';
    document.getElementById('ec_phone').value = d.phone || '';
    document.getElementById('ec_address').value = d.address || '';
    openModal('modal-edit-customer');
};
</script>
@endpush
