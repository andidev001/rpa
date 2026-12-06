@extends('layouts.app')

@section('title', 'Lokasi Penyimpanan')
@section('page_title', 'Pengaturan — Lokasi Penyimpanan')
@section('page_subtitle', 'Kelola ruang Chiller, Cold Storage, Freezer, suhu target, dan kapasitas penyimpanan')

@section('content')
<div class="card-soft overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-slate-800">Daftar Lokasi Penyimpanan</h2>
            <p class="text-xs text-slate-400">Digunakan untuk penempatan stok otomatis dari hasil produksi</p>
        </div>
        <button type="button" onclick="openModal('modal-add-location')" class="btn-primary text-xs">+ Tambah Lokasi</button>
    </div>
    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.settings-locations') }}"
               data-dt-columns='[
                   {"data":"name","name":"name"},
                   {"data":"type","name":"type"},
                   {"data":"temperature_c","name":"temperature_c","searchable":false},
                   {"data":"capacity","name":"capacity_kg","searchable":false},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Lokasi</th>
                    <th>Tipe</th>
                    <th>Suhu Target</th>
                    <th>Terisi / Kapasitas</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Tambah Lokasi -->
<div id="modal-add-location" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Tambah Lokasi Penyimpanan</h3>
            <button type="button" onclick="closeModal('modal-add-location')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form action="{{ route('master.locations.store') }}" method="POST" data-ajax-form class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Nama Ruang</label>
                    <input type="text" name="name" required class="input-soft" placeholder="Chiller 2">
                </div>
                <div>
                    <label class="label-soft">Tipe</label>
                    <select name="type" required class="input-soft">
                        <option value="chiller">Chiller</option>
                        <option value="cold_storage">Cold Storage</option>
                        <option value="freezer">Freezer</option>
                        <option value="ruang_kemas">Ruang Kemas</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Suhu Target (°C)</label>
                    <input type="number" step="0.1" name="temperature_c" value="2.0" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Kapasitas (kg)</label>
                    <input type="number" name="capacity_kg" value="1000" required class="input-soft">
                </div>
            </div>
            <div>
                <label class="label-soft">Catatan</label>
                <input type="text" name="notes" class="input-soft" placeholder="Keterangan lokasi...">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-add-location')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Lokasi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Lokasi -->
<div id="modal-edit-location" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Lokasi Penyimpanan</h3>
            <button type="button" onclick="closeModal('modal-edit-location')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-location" method="POST" data-ajax-form class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Nama Ruang</label>
                    <input type="text" name="name" id="eloc_name" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Tipe</label>
                    <select name="type" id="eloc_type" required class="input-soft">
                        <option value="chiller">Chiller</option>
                        <option value="cold_storage">Cold Storage</option>
                        <option value="freezer">Freezer</option>
                        <option value="ruang_kemas">Ruang Kemas</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Suhu Target (°C)</label>
                    <input type="number" step="0.1" name="temperature_c" id="eloc_temp" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Kapasitas (kg)</label>
                    <input type="number" name="capacity_kg" id="eloc_cap" required class="input-soft">
                </div>
            </div>
            <div>
                <label class="label-soft">Catatan</label>
                <input type="text" name="notes" id="eloc_notes" class="input-soft">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-location')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.editLocation = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-location').action = btn.dataset.url;
    document.getElementById('eloc_name').value = d.name || '';
    document.getElementById('eloc_type').value = d.type || 'chiller';
    document.getElementById('eloc_temp').value = d.temperature_c ?? 2;
    document.getElementById('eloc_cap').value = d.capacity_kg ?? 1000;
    document.getElementById('eloc_notes').value = d.notes || '';
    openModal('modal-edit-location');
};
</script>
@endpush
