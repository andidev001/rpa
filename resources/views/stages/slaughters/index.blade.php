@extends('layouts.app')

@section('title', 'Produksi (Pemotongan)')
@section('page_title', 'Produksi — Proses Pemotongan')
@section('page_subtitle', 'Pencatatan jumlah ayam dipotong, juru sembelih halal (Juleha), dan estimasi hasil produksi')

@section('content')
<div class="rounded-2xl bg-[#EFF5FC] border border-sky-100 px-5 py-4 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h2 class="text-sm font-semibold text-slate-800">Proses Pemotongan Halal</h2>
        <p class="text-xs text-slate-500">Batch siap potong: <strong>{{ $pendingBatches->count() }} batch</strong>.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('cleanings.index') }}" data-spa class="btn-soft-sky text-xs">Ke Pembersihan & Olah →</a>
        <button type="button" onclick="openModal('modal-slaughter')" class="btn-primary text-xs">+ Catat Pemotongan</button>
    </div>
</div>

<div class="card-soft overflow-hidden">
    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.slaughters') }}"
               data-dt-columns='[
                   {"data":"batch_info","name":"slaughter_date"},
                   {"data":"slaughterer_name","name":"slaughterer_name"},
                   {"data":"qty","name":"slaughtered_count","searchable":false},
                   {"data":"estimated_yield_kg","name":"estimated_yield_kg","searchable":false},
                   {"data":"halal_verified","name":"halal_verified","searchable":false},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Batch & Waktu</th>
                    <th>Juru Sembelih</th>
                    <th>Jumlah Dipotong</th>
                    <th>Estimasi Hasil</th>
                    <th>Status Halal</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Catat Pemotongan -->
<div id="modal-slaughter" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Catat Proses Pemotongan</h3>
                <p class="text-xs text-slate-400">Pilih batch yang sudah lulus pemeriksaan</p>
            </div>
            <button type="button" onclick="closeModal('modal-slaughter')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>

        @if($pendingBatches->isEmpty())
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-6 text-center">
                <p class="text-xs text-slate-500">Tidak ada batch yang menunggu pemotongan.</p>
                <a href="{{ route('inspections.index') }}" data-spa class="mt-2 inline-block text-xs font-semibold text-sky-600 hover:underline">← Cek Penerimaan Ayam</a>
            </div>
        @else
            <form action="{{ route('slaughters.store') }}" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
                @csrf
                <div>
                    <label class="label-soft">Pilih Batch (Siap Potong)</label>
                    <select name="live_bird_purchase_id" id="sl_batch" required class="input-soft" onchange="fillSlaughter()">
                        @foreach($pendingBatches as $batch)
                            <option value="{{ $batch->id }}"
                                    data-birds="{{ $batch->weighingInspection->healthy_bird_count ?? $batch->bird_count }}"
                                    data-est="{{ round(($batch->weighingInspection->reweighed_kg ?? $batch->total_weight_kg) * 0.76, 1) }}">
                                {{ $batch->batch_code }} — {{ $batch->weighingInspection->healthy_bird_count ?? $batch->bird_count }} ekor layak
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label-soft">Waktu Pemotongan</label>
                    <input type="datetime-local" name="slaughter_date" value="{{ now()->format('Y-m-d\TH:i') }}" required class="input-soft">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label-soft">Jumlah Dipotong (ekor)</label>
                        <input type="number" name="slaughtered_count" id="sl_count" min="1" required class="input-soft">
                    </div>
                    <div>
                        <label class="label-soft">Gagal / Reject</label>
                        <input type="number" name="failed_count" value="0" min="0" class="input-soft">
                    </div>
                </div>

                <div>
                    <label class="label-soft">Juru Sembelih (Juleha)</label>
                    <input type="text" name="slaughterer_name" value="Ust. Ahmad Fauzi (Juleha)" required class="input-soft">
                </div>

                <div>
                    <label class="label-soft">Estimasi Hasil Produksi (kg)</label>
                    <input type="number" step="0.1" name="estimated_yield_kg" id="sl_est" class="input-soft">
                </div>

                <label class="flex items-center gap-2.5 rounded-xl bg-emerald-50/70 border border-emerald-100 px-3.5 py-2.5 cursor-pointer">
                    <input type="checkbox" name="halal_verified" value="1" checked class="rounded border-emerald-300 text-emerald-600">
                    <span class="text-xs font-medium text-emerald-800">Terverifikasi Standar Penyembelihan Halal</span>
                </label>

                <div>
                    <label class="label-soft">Catatan</label>
                    <textarea name="notes" rows="2" class="input-soft"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('modal-slaughter')" class="btn-soft-sky text-xs">Batal</button>
                    <button type="submit" class="btn-primary text-xs">Simpan Pemotongan</button>
                </div>
            </form>
        @endif
    </div>
</div>

<!-- Modal Edit Pemotongan -->
<div id="modal-edit-slaughter" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Pemotongan: <span id="esl_code" class="font-mono text-sm"></span></h3>
            <button type="button" onclick="closeModal('modal-edit-slaughter')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-slaughter" method="POST" data-ajax-form class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="label-soft">Waktu Pemotongan</label>
                <input type="datetime-local" name="slaughter_date" id="esl_date" required class="input-soft">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Jumlah Dipotong</label>
                    <input type="number" name="slaughtered_count" id="esl_count" min="1" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Gagal / Reject</label>
                    <input type="number" name="failed_count" id="esl_fail" min="0" class="input-soft">
                </div>
            </div>
            <div>
                <label class="label-soft">Juru Sembelih (Juleha)</label>
                <input type="text" name="slaughterer_name" id="esl_name" required class="input-soft">
            </div>
            <div>
                <label class="label-soft">Estimasi Hasil (kg)</label>
                <input type="number" step="0.1" name="estimated_yield_kg" id="esl_est" class="input-soft">
            </div>
            <label class="flex items-center gap-2.5 rounded-xl bg-emerald-50/70 border border-emerald-100 px-3.5 py-2.5 cursor-pointer">
                <input type="checkbox" name="halal_verified" id="esl_halal" value="1" class="rounded border-emerald-300 text-emerald-600">
                <span class="text-xs font-medium text-emerald-800">Terverifikasi Standar Halal</span>
            </label>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-slaughter')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function fillSlaughter() {
    const sel = document.getElementById('sl_batch');
    if (!sel) return;
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('sl_count').value = opt.dataset.birds || '';
    document.getElementById('sl_est').value = opt.dataset.est || '';
}
fillSlaughter();

window.editSlaughter = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-slaughter').action = btn.dataset.url;
    document.getElementById('esl_code').textContent = d.batch_code || '';
    document.getElementById('esl_date').value = d.slaughter_date || '';
    document.getElementById('esl_count').value = d.slaughtered_count || 0;
    document.getElementById('esl_fail').value = d.failed_count || 0;
    document.getElementById('esl_name').value = d.slaughterer_name || '';
    document.getElementById('esl_est').value = d.estimated_yield_kg || '';
    document.getElementById('esl_halal').checked = !!d.halal_verified;
    openModal('modal-edit-slaughter');
};
</script>
@endpush
