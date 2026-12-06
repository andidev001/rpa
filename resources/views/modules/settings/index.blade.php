@extends('layouts.app')

@section('title', 'Pengaturan')
@section('page_title', 'Pengaturan Sistem')
@section('page_subtitle', 'Kelola pengguna, hak akses (role), harga jual default, satuan produk, dan lokasi penyimpanan')

@section('content')
<!-- Identitas & Nama Aplikasi -->
<div class="card-soft p-5 flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-3.5 min-w-0">
        <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-sky-100 via-emerald-50 to-amber-50 border border-slate-200/70 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-slate-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
            </svg>
        </div>
        <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <h2 class="text-sm font-bold text-slate-800">{{ $settings['app_name'] }}</h2>
                <span class="badge-soft bg-sky-50 text-sky-700">{{ $settings['app_tagline'] }}</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-0.5 truncate">
                Telp: {{ $settings['company_phone'] ?: '-' }} · Alamat: {{ $settings['company_address'] ?: '-' }}
            </p>
        </div>
    </div>
    <button type="button" onclick="openModal('modal-edit-app')" class="btn-primary text-xs">
        Ubah Nama Aplikasi
    </button>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Pengguna & Hak Akses -->
    <div class="card-soft overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Pengguna & Hak Akses</h2>
                <p class="text-xs text-slate-400">Admin, Operator, Kasir & Gudang</p>
            </div>
            <button type="button" onclick="openModal('modal-add-user')" class="btn-primary py-1.5 px-3 text-xs">+ Pengguna</button>
        </div>
        <div class="overflow-x-auto">
            <table class="yajra-dt w-full"
                   data-dt-url="{{ route('dt.settings-users') }}"
                   data-dt-columns='[
                       {"data":"name","name":"name"},
                       {"data":"role","name":"role"},
                       {"data":"action","name":"action","orderable":false,"searchable":false}
                   ]'>
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Hak Akses</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <!-- Harga & Satuan Produk -->
    <div class="card-soft overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Harga & Satuan Produk</h2>
                <p class="text-xs text-slate-400">Harga default & satuan (kg/ekor/pack)</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="openModal('modal-add-location')" class="btn-soft-emerald py-1.5 px-3 text-xs">+ Lokasi</button>
                <button type="button" onclick="openModal('modal-add-product')" class="btn-soft-amber py-1.5 px-3 text-xs">+ Produk</button>
            </div>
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
</div>

<!-- Modal Pengaturan Nama Aplikasi -->
<div id="modal-edit-app" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Pengaturan Nama & Identitas Aplikasi</h3>
                <p class="text-xs text-slate-400">Otomatis diterapkan di sidebar, tab browser, login, dan surat jalan</p>
            </div>
            <button type="button" onclick="closeModal('modal-edit-app')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form action="{{ route('settings.app.update') }}" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="label-soft">Nama Aplikasi</label>
                <input type="text" name="app_name" value="{{ $settings['app_name'] }}" required class="input-soft" placeholder="Contoh: RPA Berkah Jaya">
            </div>
            <div>
                <label class="label-soft">Subjudul / Tagline</label>
                <input type="text" name="app_tagline" value="{{ $settings['app_tagline'] }}" class="input-soft" placeholder="Contoh: Rumah Potong Ayam Halal">
            </div>
            <div>
                <label class="label-soft">No. Telepon Perusahaan (Surat Jalan)</label>
                <input type="text" name="company_phone" value="{{ $settings['company_phone'] }}" class="input-soft" placeholder="021-xxxx-xxxx">
            </div>
            <div>
                <label class="label-soft">Alamat Perusahaan (Surat Jalan)</label>
                <textarea name="company_address" rows="2" class="input-soft" placeholder="Alamat lengkap RPA...">{{ $settings['company_address'] }}</textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-app')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Pengaturan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Pengguna -->
<div id="modal-add-user" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Tambah Pengguna Baru</h3>
            <button type="button" onclick="closeModal('modal-add-user')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form action="{{ route('settings.users.store') }}" method="POST" data-ajax-form class="space-y-4">
            @csrf
            <div>
                <label class="label-soft">Nama Lengkap</label>
                <input type="text" name="name" required class="input-soft" placeholder="Nama lengkap">
            </div>
            <div>
                <label class="label-soft">Email</label>
                <input type="email" name="email" required class="input-soft" placeholder="nama@rpa.test">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Hak Akses (Role)</label>
                    <select name="role" required class="input-soft">
                        <option value="admin">Admin</option>
                        <option value="operator">Operator Produksi</option>
                        <option value="kasir">Kasir</option>
                        <option value="gudang">Staf Gudang</option>
                    </select>
                </div>
                <div>
                    <label class="label-soft">Password</label>
                    <input type="password" name="password" required class="input-soft" placeholder="Min 6 karakter">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-add-user')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Pengguna -->
<div id="modal-edit-user" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Pengguna</h3>
            <button type="button" onclick="closeModal('modal-edit-user')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-user" method="POST" data-ajax-form class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="label-soft">Nama Lengkap</label>
                <input type="text" name="name" id="eu_name" required class="input-soft">
            </div>
            <div>
                <label class="label-soft">Email</label>
                <input type="email" name="email" id="eu_email" required class="input-soft">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Hak Akses</label>
                    <select name="role" id="eu_role" required class="input-soft">
                        <option value="admin">Admin</option>
                        <option value="operator">Operator Produksi</option>
                        <option value="kasir">Kasir</option>
                        <option value="gudang">Staf Gudang</option>
                    </select>
                </div>
                <div>
                    <label class="label-soft">Password Baru (Opsional)</label>
                    <input type="password" name="password" id="eu_pass" class="input-soft" placeholder="Kosongkan jika tetap">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-user')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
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
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-add-location')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Lokasi</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.editUser = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-user').action = btn.dataset.url;
    document.getElementById('eu_name').value = d.name || '';
    document.getElementById('eu_email').value = d.email || '';
    document.getElementById('eu_role').value = d.role || 'operator';
    document.getElementById('eu_pass').value = '';
    openModal('modal-edit-user');
};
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
