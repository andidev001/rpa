@extends('layouts.app')

@section('title', 'Identitas Aplikasi')
@section('page_title', 'Identitas Aplikasi')
@section('page_subtitle', 'Kelola nama aplikasi, tagline, serta informasi perusahaan yang tampil di sistem dan dokumen')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
    <!-- Left: Detail Identitas -->
    <div class="lg:col-span-7 card-soft overflow-hidden">
        <!-- Soft Pastel Header Banner -->
        <div class="px-6 py-5 bg-gradient-to-r from-[#EFF5FC] via-[#F2FAF6] to-[#FCF6E3] border-b border-slate-100 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-11 h-11 rounded-xl bg-white border border-slate-200/80 shadow-sm flex items-center justify-center shrink-0 overflow-hidden p-1">
                    @if(!empty($settings['app_logo']))
                        <img src="{{ asset($settings['app_logo']) }}" alt="Logo" class="w-full h-full object-contain">
                    @else
                        <svg class="w-5 h-5 text-slate-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                        </svg>
                    @endif
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm font-bold text-slate-800 truncate">{{ $settings['app_name'] }}</h2>
                    <p class="text-[11px] text-slate-500 truncate">{{ $settings['app_tagline'] ?: 'Sistem Operasional Rumah Potong Ayam' }}</p>
                </div>
            </div>
            <button type="button" onclick="openModal('modal-edit-app')" class="btn-primary text-xs shrink-0">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/>
                </svg>
                <span>Edit Identitas</span>
            </button>
        </div>

        <!-- Structured List -->
        <div class="divide-y divide-slate-100">
            <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                <span class="text-xs text-slate-400 font-medium">Nama Aplikasi</span>
                <span class="text-xs font-semibold text-slate-800">{{ $settings['app_name'] }}</span>
            </div>
            <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                <span class="text-xs text-slate-400 font-medium">Subjudul / Tagline</span>
                <span class="text-xs font-medium text-slate-700">{{ $settings['app_tagline'] ?: '-' }}</span>
            </div>
            <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                <span class="text-xs text-slate-400 font-medium">No. Telepon Perusahaan</span>
                <span class="text-xs font-medium text-slate-700">{{ $settings['company_phone'] ?: '-' }}</span>
            </div>
            <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                <span class="text-xs text-slate-400 font-medium shrink-0">Alamat Perusahaan</span>
                <span class="text-xs font-medium text-slate-700 sm:text-right max-w-sm leading-relaxed">{{ $settings['company_address'] ?: '-' }}</span>
            </div>
            <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                <span class="text-xs text-slate-400 font-medium shrink-0">Rekening Pembayaran (Invoice)</span>
                <div class="text-xs font-medium text-slate-700 sm:text-right">
                    @if(!empty($settings['company_bank_account']))
                        <p class="font-semibold text-slate-800">{{ $settings['company_bank_name'] ?: 'Bank' }} · <span class="font-mono">{{ $settings['company_bank_account'] }}</span></p>
                        @if(!empty($settings['company_bank_holder']))
                            <p class="text-[11px] text-slate-400">a.n. {{ $settings['company_bank_holder'] }}</p>
                        @endif
                    @else
                        <span class="text-slate-400">Belum diatur</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Right: Live Preview Card -->
    <div class="lg:col-span-5 card-soft p-5 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-xs font-semibold text-slate-800">Pratinjau Tampilan</h3>
                <p class="text-[11px] text-slate-400">Tampilan identitas pada sistem & dokumen cetak</p>
            </div>
            <span class="badge-soft bg-emerald-50 text-emerald-700">Aktif</span>
        </div>

        <!-- Preview 1: Sidebar Brand -->
        <div class="rounded-xl border border-slate-200/70 bg-slate-50/70 p-3.5 space-y-2">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Header Sidebar & Login</p>
            <div class="rounded-lg bg-white border border-slate-200/70 px-3.5 py-2.5 flex items-center gap-2.5">
                <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-sky-100 via-emerald-50 to-amber-50 border border-slate-200/70 flex items-center justify-center shrink-0 overflow-hidden p-0.5">
                    @if(!empty($settings['app_logo']))
                        <img src="{{ asset($settings['app_logo']) }}" alt="Logo" class="w-full h-full object-contain">
                    @else
                        <svg class="w-3.5 h-3.5 text-slate-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18"/>
                        </svg>
                    @endif
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-800 truncate">{{ $settings['app_name'] }}</p>
                    <p class="text-[10px] text-slate-400 truncate">{{ $settings['app_tagline'] ?: 'Rumah Potong Ayam' }}</p>
                </div>
            </div>
        </div>

        <!-- Preview 2: Kop Surat Jalan & Invoice -->
        <div class="rounded-xl border border-slate-200/70 bg-slate-50/70 p-3.5 space-y-2">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Kop Invoice & Surat Jalan</p>
            <div class="rounded-lg bg-white border border-slate-200/70 p-3.5 space-y-2">
                <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-slate-100">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold text-slate-800 tracking-tight">INVOICE / SURAT JALAN</p>
                        <p class="text-[10px] text-slate-600 mt-0.5">{{ $settings['app_name'] }} — {{ $settings['app_tagline'] ?: 'Rumah Potong Ayam' }}</p>
                        <p class="text-[10px] text-slate-400 mt-0.5 truncate">
                            {{ $settings['company_address'] ?: '-' }} {{ !empty($settings['company_phone']) ? '· ' . $settings['company_phone'] : '' }}
                        </p>
                    </div>
                    <span class="text-[10px] font-mono text-slate-400 shrink-0">INV-XXXX</span>
                </div>
                <div class="rounded-md bg-amber-50/60 border border-amber-100 px-2.5 py-1.5 text-[10px] text-slate-600">
                    <span class="font-semibold text-amber-800">Transfer Pembayaran:</span>
                    @if(!empty($settings['company_bank_account']))
                        {{ $settings['company_bank_name'] ?: 'Bank' }} <span class="font-mono font-semibold">{{ $settings['company_bank_account'] }}</span>
                        {{ !empty($settings['company_bank_holder']) ? 'a.n. ' . $settings['company_bank_holder'] : '' }}
                    @else
                        <span class="text-slate-400 italic">Isi no. rekening di Edit Identitas</span>
                    @endif
                </div>
            </div>
        </div>

        <p class="text-[11px] text-slate-400 leading-relaxed">
            Setiap perubahan yang disimpan melalui modal <strong>Edit Identitas</strong> akan langsung diterapkan pada sidebar, judul tab browser, halaman login, cetakan <strong>Invoice</strong>, dan <strong>Surat Jalan</strong>.
        </p>
    </div>
</div>

<!-- Modal Edit Identitas Aplikasi (Static) -->
<div id="modal-edit-app" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Edit Identitas Aplikasi</h3>
                <p class="text-xs text-slate-400">Perubahan langsung tampil di sidebar, login, dan surat jalan</p>
            </div>
            <button type="button" onclick="closeModal('modal-edit-app')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form action="{{ route('settings.app.update') }}" method="POST" enctype="multipart/form-data" data-ajax-form data-reload-spa="true" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="label-soft">Logo Aplikasi (PNG / JPG / WEBP, maks 2MB)</label>
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-center overflow-hidden p-1 shrink-0">
                        <img id="logo-preview-img"
                             src="{{ !empty($settings['app_logo']) ? asset($settings['app_logo']) : '' }}"
                             class="w-full h-full object-contain {{ !empty($settings['app_logo']) ? '' : 'hidden' }}" alt="Preview">
                        <span id="logo-preview-placeholder" class="text-[10px] text-slate-400 {{ !empty($settings['app_logo']) ? 'hidden' : '' }}">Logo</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <input type="file" name="app_logo" accept="image/png,image/jpeg,image/webp" onchange="previewAppLogo(this)"
                               class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-slate-200 file:text-xs file:font-medium file:bg-slate-50 file:text-slate-700 hover:file:bg-slate-100 cursor-pointer">
                        @if(!empty($settings['app_logo']))
                            <label class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] text-rose-600 cursor-pointer">
                                <input type="checkbox" name="remove_logo" value="1" class="rounded border-rose-300 text-rose-600">
                                <span>Hapus logo saat ini</span>
                            </label>
                        @endif
                    </div>
                </div>
            </div>
            <div>
                <label class="label-soft">Nama Aplikasi</label>
                <input type="text" name="app_name" value="{{ $settings['app_name'] }}" required class="input-soft">
            </div>
            <div>
                <label class="label-soft">Subjudul / Tagline</label>
                <input type="text" name="app_tagline" value="{{ $settings['app_tagline'] }}" class="input-soft">
            </div>
            <div>
                <label class="label-soft">No. Telepon Perusahaan</label>
                <input type="text" name="company_phone" value="{{ $settings['company_phone'] }}" class="input-soft">
            </div>
            <div>
                <label class="label-soft">Alamat Perusahaan</label>
                <textarea name="company_address" rows="2" class="input-soft">{{ $settings['company_address'] }}</textarea>
            </div>
            <div class="rounded-xl border border-amber-100 bg-amber-50/40 p-3.5 space-y-3">
                <p class="text-xs font-semibold text-amber-800">Rekening Pembayaran (Tampil di Invoice)</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="label-soft">Nama Bank</label>
                        <input type="text" name="company_bank_name" value="{{ $settings['company_bank_name'] ?? '' }}" placeholder="Contoh: BCA / BRI / Mandiri" class="input-soft text-xs">
                    </div>
                    <div>
                        <label class="label-soft">No. Rekening</label>
                        <input type="text" name="company_bank_account" value="{{ $settings['company_bank_account'] ?? '' }}" placeholder="Contoh: 1234567890" class="input-soft text-xs font-mono">
                    </div>
                </div>
                <div>
                    <label class="label-soft">Atas Nama Rekening</label>
                    <input type="text" name="company_bank_holder" value="{{ $settings['company_bank_holder'] ?? '' }}" placeholder="Contoh: PT. Ratu Ayam Nusantara" class="input-soft text-xs">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-app')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.previewAppLogo = (input) => {
    const img = document.getElementById('logo-preview-img');
    const ph = document.getElementById('logo-preview-placeholder');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = (e) => {
            img.src = e.target.result;
            img.classList.remove('hidden');
            ph.classList.add('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
};
</script>
@endpush
