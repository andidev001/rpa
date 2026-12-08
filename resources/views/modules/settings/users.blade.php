@extends('layouts.app')

@section('title', 'Pengguna & Hak Akses')
@section('page_title', 'Pengaturan — Pengguna & Hak Akses')
@section('page_subtitle', 'Kelola akun Admin, Operator Produksi, Kasir, dan Staf Gudang')

@section('content')
<div class="card-soft overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-slate-800">Daftar Pengguna Sistem</h2>
            <p class="text-xs text-slate-400">Atur role & hak akses pengguna aplikasi</p>
        </div>
        <button type="button" onclick="openModal('modal-add-user')" class="btn-primary text-xs">+ Tambah Pengguna</button>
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
                        <option value="super_admin">Super Admin (Owner / CEO)</option>
                        <option value="admin" selected>Admin Operasional</option>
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
                        <option value="super_admin">Super Admin (Owner / CEO)</option>
                        <option value="admin">Admin Operasional</option>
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
</script>
@endpush
