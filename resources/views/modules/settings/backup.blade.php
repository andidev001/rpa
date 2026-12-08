@extends('layouts.app')

@section('title', 'Backup & Restore')
@section('page_title', 'Pengaturan — Backup & Restore Database')
@section('page_subtitle', 'Streaming backup & chunked restore (aman untuk database besar tanpa timeout / error Nginx)')

@section('content')
<!-- Top Summary & Actions -->
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="card-soft p-5 flex items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-medium text-slate-400">Ukuran Database Aktif ({{ $dbDriverLabel }})</span>
            <p class="mt-1 text-xl font-bold text-slate-800">{{ $dbSizeLabel }}</p>
            <p class="mt-0.5 text-[11px] text-slate-400">Mode streaming format <code>{{ $backupExt }}</code> (hemat RAM & anti timeout)</p>
        </div>
        <button type="button" onclick="createBackupStreaming()" class="btn-primary text-xs shrink-0">
            + Buat Backup
        </button>
    </div>

    <div class="card-soft p-5 flex items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-medium text-slate-400">Total File Backup Tersimpan</span>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ $backupCount }} <span class="text-xs font-normal text-slate-400">file</span></p>
            <p class="mt-0.5 text-[11px] text-slate-400">Upload otomatis dipecah per 1 MB (anti Nginx 413/504)</p>
        </div>
        <button type="button" onclick="openModal('modal-restore-upload')" class="btn-soft-amber text-xs shrink-0">
            Upload & Restore
        </button>
    </div>
</div>

<!-- Daftar Backup Yajra Table -->
<div class="card-soft overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-slate-800">Riwayat File Backup</h2>
            <p class="text-[11px] text-slate-400">Download streaming, restore instan, atau hapus file backup</p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.settings-backups') }}"
               data-dt-columns='[
                   {"data":"filename","name":"filename"},
                   {"data":"created_at","name":"created_at"},
                   {"data":"size","name":"size"},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Nama File Backup</th>
                    <th>Waktu Dibuat</th>
                    <th>Ukuran</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Static Modal Upload & Restore (Chunked 1MB) -->
<div id="modal-restore-upload" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Upload & Restore Database</h3>
                <p class="text-xs text-slate-400">Mendukung file besar (diunggah bertahap per 1 MB)</p>
            </div>
            <button type="button" id="btn-close-restore-x" onclick="closeModal('modal-restore-upload')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>

        <form id="form-chunk-restore" onsubmit="startChunkedRestore(event)" class="space-y-4">
            <div class="rounded-xl bg-amber-50/80 border border-amber-200/70 px-3.5 py-2.5 text-[11px] text-amber-800 leading-relaxed">
                <strong>Aman untuk Data Besar:</strong> File dipecah otomatis per 1 MB agar tidak memicu error Nginx (413/504) atau blank. Sistem juga membuat backup pengaman otomatis (<code>pre_restore_*{{ $backupExt }}</code>) sebelum restore.
            </div>
            <div>
                <label class="label-soft">Pilih File Backup ({{ $backupExt }} atau .zip)</label>
                <input type="file" id="restore_file_input" accept="{{ $backupExt === '.sql' ? '.sql,.zip' : '.sqlite,.db,.zip' }}" required
                       class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-slate-200 file:text-xs file:font-medium file:bg-slate-50 file:text-slate-700 hover:file:bg-slate-100 cursor-pointer">
            </div>

            <!-- Live Progress Bar -->
            <div id="restore-progress-wrap" class="hidden space-y-1.5">
                <div class="flex items-center justify-between text-[11px]">
                    <span id="restore-progress-label" class="font-medium text-slate-600">Mengunggah...</span>
                    <span id="restore-progress-pct" class="font-bold text-sky-700">0%</span>
                </div>
                <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                    <div id="restore-progress-bar" class="h-full rounded-full bg-sky-500 transition-all duration-200" style="width: 0%"></div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" id="btn-cancel-restore" onclick="closeModal('modal-restore-upload')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" id="btn-submit-restore" class="btn-primary text-xs">Restore Sekarang</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.createBackupStreaming = () => {
    Swal.fire({
        title: 'Buat Backup Sekarang?',
        text: 'Salinan database akan diproses secara streaming (aman untuk data besar).',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Buat Backup',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#1e293b',
        cancelButtonColor: '#64748b',
        customClass: { popup: 'rounded-2xl' }
    }).then(async (res) => {
        if (!res.isConfirmed) return;

        Swal.fire({
            title: 'Membuat Backup...',
            text: 'Mohon tunggu, sedang menyalin database secara streaming.',
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => Swal.showLoading(),
            customClass: { popup: 'rounded-2xl' }
        });

        try {
            const fd = new FormData();
            fd.append('_token', CSRF_TOKEN);
            const resp = await fetch('{{ route('settings.backup.create') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            });
            const data = await resp.json().catch(() => ({}));
            Swal.close();
            if (!resp.ok) {
                notifyError(data.message || 'Gagal membuat backup.');
                return;
            }
            notifySuccess(data.message || 'Backup berhasil dibuat.');
            RpaApp.navigate(window.location.href, false);
        } catch (err) {
            Swal.close();
            notifyError('Koneksi terputus saat membuat backup.');
        }
    });
};

window.startChunkedRestore = async (e) => {
    e.preventDefault();
    const input = document.getElementById('restore_file_input');
    const file = input?.files?.[0];
    if (!file) {
        notifyError('Pilih file backup ({{ $backupExt }}) terlebih dahulu.');
        return;
    }

    const chunkSize = 1024 * 1024; // 1 MB per chunk (aman dari Nginx 413 & timeout)
    const totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
    const uploadId = 'up_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8);

    const wrap = document.getElementById('restore-progress-wrap');
    const bar = document.getElementById('restore-progress-bar');
    const pctEl = document.getElementById('restore-progress-pct');
    const lblEl = document.getElementById('restore-progress-label');
    const btnSubmit = document.getElementById('btn-submit-restore');
    const btnCancel = document.getElementById('btn-cancel-restore');
    const btnCloseX = document.getElementById('btn-close-restore-x');

    wrap.classList.remove('hidden');
    btnSubmit.disabled = true;
    btnCancel.disabled = true;
    btnCloseX.disabled = true;
    btnSubmit.textContent = 'Memproses...';

    try {
        let finalMessage = 'Database berhasil di-restore.';

        for (let i = 0; i < totalChunks; i++) {
            const start = i * chunkSize;
            const end = Math.min(file.size, start + chunkSize);
            const blob = file.slice(start, end);

            lblEl.textContent = i + 1 === totalChunks
                ? `Memvalidasi & memulihkan database (${i + 1}/${totalChunks})...`
                : `Mengunggah bagian ${i + 1} dari ${totalChunks}...`;

            const fd = new FormData();
            fd.append('_token', CSRF_TOKEN);
            fd.append('upload_id', uploadId);
            fd.append('chunk_index', i);
            fd.append('total_chunks', totalChunks);
            fd.append('original_name', file.name);
            fd.append('chunk', blob, file.name + '.part');

            const resp = await fetch('{{ route('settings.backup.restore-chunk') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            });

            const data = await resp.json().catch(() => ({}));
            if (!resp.ok) {
                throw new Error(data.message || 'Gagal mengunggah potongan file ke-' + (i + 1));
            }

            const pct = Math.round(((i + 1) / totalChunks) * 100);
            bar.style.width = pct + '%';
            pctEl.textContent = pct + '%';
            if (data.message) finalMessage = data.message;
        }

        closeModal('modal-restore-upload');
        notifySuccess(finalMessage);
        RpaApp.navigate(window.location.href, false);
    } catch (err) {
        notifyError(err.message || 'Proses restore gagal.');
    } finally {
        btnSubmit.disabled = false;
        btnCancel.disabled = false;
        btnCloseX.disabled = false;
        btnSubmit.textContent = 'Restore Sekarang';
        bar.style.width = '0%';
        pctEl.textContent = '0%';
        wrap.classList.add('hidden');
        input.value = '';
    }
};
</script>
@endpush
