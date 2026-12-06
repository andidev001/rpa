@extends('layouts.app')

@section('title', 'Pengiriman')
@section('page_title', 'Pengiriman & Surat Jalan')
@section('page_subtitle', 'Pantau daftar surat jalan, supir, armada pengiriman, dan pembaruan status kirim')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Sedang Disiapkan</span>
        <p class="mt-2 text-2xl font-bold text-amber-700">{{ $counts['disiapkan'] }} <span class="text-xs font-normal text-slate-400">surat jalan</span></p>
    </div>
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Dalam Perjalanan (Dikirim)</span>
        <p class="mt-2 text-2xl font-bold text-sky-700">{{ $counts['dikirim'] }} <span class="text-xs font-normal text-slate-400">surat jalan</span></p>
    </div>
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Sudah Diterima Pelanggan</span>
        <p class="mt-2 text-2xl font-bold text-emerald-700">{{ $counts['diterima'] }} <span class="text-xs font-normal text-slate-400">surat jalan</span></p>
    </div>
</div>

<div class="card-soft overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <form id="delivery-filter-form" class="flex items-center gap-2">
            <select name="status" onchange="RpaApp.reloadTables()" class="input-soft py-1.5 px-3 text-xs w-auto">
                <option value="">Semua Status</option>
                <option value="disiapkan">Disiapkan</option>
                <option value="dikirim">Dikirim</option>
                <option value="diterima">Diterima</option>
            </select>
        </form>
        <a href="{{ route('sales.index') }}" data-spa class="btn-soft-emerald py-1.5 px-3 text-xs">+ Buat Pesanan & Surat Jalan</a>
    </div>

    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.deliveries') }}"
               data-dt-filter="delivery-filter-form"
               data-dt-columns='[
                   {"data":"delivery_number","name":"delivery_number"},
                   {"data":"customer_info","name":"delivery_address","orderable":false},
                   {"data":"driver_info","name":"driver_name"},
                   {"data":"status","name":"status"},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>No. Surat Jalan</th>
                    <th>Pelanggan & Tujuan</th>
                    <th>Supir & Armada</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Edit Pengiriman / Surat Jalan -->
<div id="modal-edit-delivery" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Surat Jalan: <span id="edel_num" class="font-mono text-sm"></span></h3>
            <button type="button" onclick="closeModal('modal-edit-delivery')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-delivery" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Tanggal Kirim</label>
                    <input type="date" name="delivery_date" id="edel_date" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Status Pengiriman</label>
                    <select name="status" id="edel_status" required class="input-soft">
                        <option value="disiapkan">Disiapkan</option>
                        <option value="dikirim">Dikirim</option>
                        <option value="diterima">Diterima</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Nama Supir</label>
                    <input type="text" name="driver_name" id="edel_driver" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Plat Kendaraan</label>
                    <input type="text" name="vehicle_number" id="edel_vehicle" required class="input-soft">
                </div>
            </div>
            <div>
                <label class="label-soft">Alamat Tujuan</label>
                <textarea name="delivery_address" id="edel_addr" rows="2" class="input-soft"></textarea>
            </div>
            <div>
                <label class="label-soft">Catatan</label>
                <input type="text" name="notes" id="edel_notes" class="input-soft">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-delivery')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.editDelivery = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-delivery').action = btn.dataset.url;
    document.getElementById('edel_num').textContent = d.delivery_number || '';
    document.getElementById('edel_date').value = d.delivery_date || '';
    document.getElementById('edel_status').value = d.status || 'disiapkan';
    document.getElementById('edel_driver').value = d.driver_name || '';
    document.getElementById('edel_vehicle').value = d.vehicle_number || '';
    document.getElementById('edel_addr').value = d.delivery_address || '';
    document.getElementById('edel_notes').value = d.notes || '';
    openModal('modal-edit-delivery');
};
</script>
@endpush
