@extends('layouts.app')

@section('title', $isSuperAdmin ? 'Persetujuan Perubahan' : 'Status Pengajuan Saya')
@section('page_title', $isSuperAdmin ? 'Persetujuan Perubahan (Super Admin / Owner)' : 'Status Pengajuan Perubahan Saya')
@section('page_subtitle', $isSuperAdmin ? 'Kontrol penuh Owner/CEO — tinjau perbandingan Data Lama vs Data Baru sebelum menyetujui edit atau hapus dari staf' : 'Pantau status pengajuan edit atau hapus yang Anda kirim ke Super Admin (Menunggu, Disetujui, atau Ditolak)')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="card-soft p-5 border-amber-200/80 bg-amber-50/30">
        <span class="text-xs font-medium text-amber-800">Menunggu Persetujuan</span>
        <p class="mt-2 text-2xl font-bold text-amber-800">{{ number_format($pendingCount) }} <span class="text-xs font-normal text-amber-700/70">pengajuan</span></p>
        <p class="mt-1 text-xs text-amber-700/80">Perlu ditinjau Super Admin</p>
    </div>
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Telah Disetujui</span>
        <p class="mt-2 text-2xl font-bold text-emerald-700">{{ number_format($approvedCount) }} <span class="text-xs font-normal text-slate-400">pengajuan</span></p>
        <p class="mt-1 text-xs text-slate-400">Otomatis diterapkan ke database</p>
    </div>
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Ditolak</span>
        <p class="mt-2 text-2xl font-bold text-rose-700">{{ number_format($rejectedCount) }} <span class="text-xs font-normal text-slate-400">pengajuan</span></p>
        <p class="mt-1 text-xs text-slate-400">Data asli tetap aman tidak berubah</p>
    </div>
</div>

<!-- Filter Tabs -->
<div class="card-soft px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 class="text-sm font-semibold text-slate-800">Daftar Pengajuan Perubahan & Penghapusan</h2>
        <p class="text-[11px] text-slate-400">Setiap aksi Edit / Hapus oleh Admin, Kasir, Operator, atau Gudang otomatis masuk ke sini</p>
    </div>
    <div class="inline-flex rounded-xl bg-slate-100/90 p-0.5 text-xs font-medium">
        @foreach(['pending' => 'Menunggu (' . $pendingCount . ')', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'all' => 'Semua'] as $st => $lbl)
            <a href="{{ route('approvals.index', ['status' => $st]) }}" data-spa
               class="px-3 py-1.5 rounded-lg transition-all {{ $statusFilter === $st ? 'bg-white text-slate-800 shadow-xs font-semibold' : 'text-slate-500 hover:text-slate-700' }}">
                {{ $lbl }}
            </a>
        @endforeach
    </div>
</div>

<!-- List of Approval Cards -->
<div class="space-y-4">
    @forelse($approvals as $ap)
        @php
            $statusBadge = match($ap->status) {
                'pending' => 'bg-amber-100 text-amber-800',
                'approved' => 'bg-emerald-50 text-emerald-700',
                default => 'bg-rose-50 text-rose-700',
            };
            $statusText = match($ap->status) {
                'pending' => 'MENUNGGU PERSETUJUAN',
                'approved' => 'DISETUJUI',
                default => 'DITOLAK',
            };
            $actionBadge = $ap->action_type === 'delete'
                ? 'bg-rose-50 text-rose-700'
                : 'bg-sky-50 text-sky-700';
        @endphp
        <div class="card-soft overflow-hidden {{ $ap->status === 'pending' ? 'border-amber-200/80' : '' }}">
            <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge-soft font-bold {{ $actionBadge }}">{{ $ap->action_label }}</span>
                    <span class="badge-soft bg-white border border-slate-200 text-slate-700 font-semibold">{{ $ap->module_label }}</span>
                    @if($ap->record_label)
                        <span class="text-xs font-mono font-bold text-slate-800">{{ $ap->record_label }}</span>
                    @endif
                    <span class="badge-soft text-[10px] font-bold {{ $statusBadge }}">{{ $statusText }}</span>
                </div>
                <div class="text-[11px] text-slate-500">
                    Diajukan oleh <strong class="text-slate-700">{{ $ap->requested_by_name }}</strong>
                    ({{ strtoupper(str_replace('_', ' ', $ap->requested_by_role)) }}) · {{ $ap->created_at->format('d M Y, H:i') }} WIB
                </div>
            </div>

            <div class="p-5 grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs">
                <!-- Data Lama -->
                <div class="rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">
                        {{ $ap->action_type === 'delete' ? 'Data yang Akan Dihapus' : 'Data Lama (Saat Ini di Database)' }}
                    </p>
                    @if(is_array($ap->old_data) && count($ap->old_data) > 0)
                        <div class="space-y-1 max-h-48 overflow-y-auto">
                            @foreach($ap->old_data as $k => $v)
                                <div class="flex items-start justify-between gap-2 py-0.5 border-b border-slate-100 last:border-0">
                                    <span class="text-slate-400 font-mono text-[11px]">{{ $k }}</span>
                                    <span class="text-slate-700 font-medium text-right break-all">
                                        {{ is_array($v) ? json_encode($v) : ($v === null || $v === '' ? '—' : $v) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-slate-400 italic">Snapshot data lama tidak tersedia (pengaturan umum).</p>
                    @endif
                </div>

                <!-- Data Baru / Aksi Hapus -->
                <div class="rounded-xl border {{ $ap->action_type === 'delete' ? 'border-rose-200/70 bg-rose-50/40' : 'border-sky-200/70 bg-sky-50/30' }} p-3.5">
                    <p class="text-[10px] font-bold uppercase tracking-wider {{ $ap->action_type === 'delete' ? 'text-rose-600' : 'text-sky-700' }} mb-2">
                        {{ $ap->action_type === 'delete' ? 'Konfirmasi Penghapusan' : 'Data Baru (Diajukan)' }}
                    </p>
                    @if($ap->action_type === 'delete')
                        <p class="text-xs text-rose-800 leading-relaxed">
                            Staf mengajukan <strong>penghapusan permanen</strong> data <strong>{{ $ap->record_label ?: $ap->module_label }}</strong>.
                            Jika disetujui, sistem akan menghapus data beserta menyinkronkan ulang stok/piutang terkait secara otomatis.
                        </p>
                    @elseif(is_array($ap->new_data) && count($ap->new_data) > 0)
                        <div class="space-y-1 max-h-48 overflow-y-auto">
                            @foreach($ap->new_data as $k => $v)
                                @php
                                    $oldVal = is_array($ap->old_data) ? ($ap->old_data[$k] ?? null) : null;
                                    $changed = is_scalar($v) && (string) $oldVal !== (string) $v;
                                @endphp
                                <div class="flex items-start justify-between gap-2 py-0.5 border-b border-sky-100/70 last:border-0">
                                    <span class="text-slate-500 font-mono text-[11px]">{{ $k }}</span>
                                    <span class="text-right break-all {{ $changed ? 'font-bold text-sky-800 bg-sky-100/70 px-1.5 rounded' : 'text-slate-700' }}">
                                        {{ is_array($v) ? json_encode($v) : ($v === null || $v === '' ? '—' : $v) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-slate-500">Perubahan status / toggle data.</p>
                    @endif
                </div>
            </div>

            <div class="px-5 py-3 bg-slate-50/50 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                @if($ap->status === 'pending')
                    @if($isSuperAdmin)
                        <span class="text-[11px] text-amber-800">Menunggu keputusan Anda sebagai Super Admin.</span>
                        <div class="flex items-center gap-2">
                            <button type="button"
                                    onclick="rpaAction('{{ route('approvals.reject', $ap) }}', 'POST', 'Tolak Pengajuan?', 'Perubahan dari {{ e($ap->requested_by_name) }} akan ditolak dan data asli tetap aman.', true)"
                                    class="btn-soft-sky !bg-rose-50 !text-rose-700 !border-rose-200 hover:!bg-rose-100 text-xs">
                                ✕ Tolak
                            </button>
                            <button type="button"
                                    onclick="rpaAction('{{ route('approvals.approve', $ap) }}', 'POST', 'Setujui & Terapkan?', 'Perubahan ini akan langsung dieksekusi ke database beserta sinkronisasi stok/kas.', true)"
                                    class="btn-primary !bg-emerald-600 hover:!bg-emerald-700 text-xs">
                                ✓ Setujui & Terapkan
                            </button>
                        </div>
                    @else
                        <span class="text-[11px] font-medium text-amber-800">⏳ Sedang menunggu persetujuan dari Super Admin (Owner).</span>
                    @endif
                @else
                    <span class="text-[11px] text-slate-500">
                        Diputuskan oleh <strong>{{ $ap->reviewed_by_name ?? 'Super Admin' }}</strong>
                        pada {{ $ap->reviewed_at?->format('d M Y, H:i') ?? '-' }} WIB
                        @if($ap->review_note)
                            · <em>{{ $ap->review_note }}</em>
                        @endif
                    </span>
                @endif
            </div>
        </div>
    @empty
        <div class="card-soft px-6 py-10 text-center">
            <p class="text-sm font-semibold text-emerald-700">Tidak ada pengajuan pada kategori ini.</p>
            <p class="text-xs text-slate-400 mt-1">Setiap aksi edit atau hapus dari staf akan muncul otomatis di sini untuk persetujuan Anda.</p>
        </div>
    @endforelse
</div>
@endsection
