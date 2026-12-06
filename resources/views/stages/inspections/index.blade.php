@extends('layouts.app')

@section('title', 'Penerimaan Ayam')
@section('page_title', 'Penerimaan Ayam — Penimbangan & Pemeriksaan')
@section('page_subtitle', 'Pencatatan berat awal vs timbang ulang, jumlah ayam layak, kondisi kesehatan, dan penyusutan')

@section('content')
<div class="rounded-2xl bg-[#EFF5FC] border border-sky-100 px-5 py-4 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h2 class="text-sm font-semibold text-slate-800">Penimbangan & Pemeriksaan Ante-Mortem</h2>
        <p class="text-xs text-slate-500">Batch menunggu pemeriksaan: <strong>{{ $pendingBatches->count() }} batch</strong>.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('slaughters.index') }}" data-spa class="btn-soft-sky text-xs">Ke Produksi →</a>
        <button type="button" onclick="openModal('modal-inspection')" class="btn-primary text-xs">+ Input Pemeriksaan</button>
    </div>
</div>

<div class="card-soft overflow-hidden">
    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.inspections') }}"
               data-dt-columns='[
                   {"data":"batch_info","name":"inspector_name"},
                   {"data":"weights","name":"reweighed_kg","searchable":false},
                   {"data":"shrinkage","name":"shrinkage_percent","searchable":false},
                   {"data":"birds","name":"healthy_bird_count","searchable":false},
                   {"data":"health_status","name":"health_status"},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Batch & Petugas</th>
                    <th>Berat Awal → Ulang</th>
                    <th>Penyusutan</th>
                    <th>Ayam Layak</th>
                    <th>Kesehatan</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Input Pemeriksaan -->
<div id="modal-inspection" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Input Penimbangan & Pemeriksaan</h3>
                <p class="text-xs text-slate-400">Hitung otomatis penyusutan dari berat awal pembelian</p>
            </div>
            <button type="button" onclick="closeModal('modal-inspection')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>

        @if($pendingBatches->isEmpty())
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-6 text-center">
                <p class="text-xs text-slate-500">Semua batch yang dibeli sudah diperiksa.</p>
                <a href="{{ route('purchases.index') }}" data-spa class="mt-2 inline-block text-xs font-semibold text-sky-600 hover:underline">+ Catat Pembelian Baru</a>
            </div>
        @else
            <form action="{{ route('inspections.store') }}" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
                @csrf
                <div>
                    <label class="label-soft">Pilih Batch (Menunggu Pemeriksaan)</label>
                    <select name="live_bird_purchase_id" id="insp_batch" required class="input-soft" onchange="fillBatchInfo()">
                        @foreach($pendingBatches as $batch)
                            <option value="{{ $batch->id }}"
                                    data-weight="{{ $batch->total_weight_kg }}"
                                    data-birds="{{ $batch->bird_count - $batch->doa_count }}">
                                {{ $batch->batch_code }} — {{ $batch->supplier->name }} ({{ $batch->total_weight_kg }} kg)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label-soft">Waktu Pemeriksaan</label>
                    <input type="datetime-local" name="inspected_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="input-soft">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label-soft">Berat Timbang Ulang (kg)</label>
                        <input type="number" step="0.01" name="reweighed_kg" id="insp_reweight" required class="input-soft" oninput="calcShrinkage()">
                    </div>
                    <div>
                        <label class="label-soft">Status Kesehatan</label>
                        <select name="health_status" required class="input-soft">
                            <option value="layak">Layak Potong</option>
                            <option value="observasi">Perlu Observasi</option>
                            <option value="afkir">Afkir / Ditolak</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label-soft">Ayam Sehat (ekor)</label>
                        <input type="number" name="healthy_bird_count" id="insp_healthy" min="0" required class="input-soft">
                    </div>
                    <div>
                        <label class="label-soft">Ayam Afkir / Mati</label>
                        <input type="number" name="rejected_bird_count" value="0" min="0" class="input-soft">
                    </div>
                </div>

                <div class="rounded-xl bg-sky-50/70 border border-sky-100 px-3.5 py-2.5 flex items-center justify-between text-xs">
                    <span class="text-slate-500">Estimasi Penyusutan</span>
                    <span id="shrinkage_preview" class="font-bold text-sky-800">0 kg (0%)</span>
                </div>

                <div>
                    <label class="label-soft">Petugas Pemeriksa</label>
                    <input type="text" name="inspector_name" value="drh. Budi Santoso" required class="input-soft">
                </div>

                <div>
                    <label class="label-soft">Catatan</label>
                    <textarea name="notes" rows="2" class="input-soft"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('modal-inspection')" class="btn-soft-sky text-xs">Batal</button>
                    <button type="submit" class="btn-primary text-xs">Simpan Pemeriksaan</button>
                </div>
            </form>
        @endif
    </div>
</div>

<!-- Modal Edit Pemeriksaan -->
<div id="modal-edit-inspection" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Pemeriksaan: <span id="ei_code" class="font-mono text-sm"></span></h3>
            <button type="button" onclick="closeModal('modal-edit-inspection')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-inspection" method="POST" data-ajax-form class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="label-soft">Waktu Pemeriksaan</label>
                <input type="datetime-local" name="inspected_at" id="ei_at" required class="input-soft">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Berat Timbang Ulang (kg)</label>
                    <input type="number" step="0.01" name="reweighed_kg" id="ei_weight" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Status Kesehatan</label>
                    <select name="health_status" id="ei_status" required class="input-soft">
                        <option value="layak">Layak Potong</option>
                        <option value="observasi">Perlu Observasi</option>
                        <option value="afkir">Afkir</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Ayam Sehat (ekor)</label>
                    <input type="number" name="healthy_bird_count" id="ei_healthy" min="0" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Ayam Afkir</label>
                    <input type="number" name="rejected_bird_count" id="ei_reject" min="0" class="input-soft">
                </div>
            </div>
            <div>
                <label class="label-soft">Petugas Pemeriksa</label>
                <input type="text" name="inspector_name" id="ei_inspector" required class="input-soft">
            </div>
            <div>
                <label class="label-soft">Catatan</label>
                <textarea name="notes" id="ei_notes" rows="2" class="input-soft"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-inspection')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function fillBatchInfo() {
    const sel = document.getElementById('insp_batch');
    if (!sel) return;
    const opt = sel.options[sel.selectedIndex];
    const w = parseFloat(opt.dataset.weight || 0);
    const b = parseInt(opt.dataset.birds || 0);
    document.getElementById('insp_reweight').value = (w * 0.985).toFixed(2);
    document.getElementById('insp_healthy').value = b;
    calcShrinkage();
}
function calcShrinkage() {
    const sel = document.getElementById('insp_batch');
    if (!sel) return;
    const initW = parseFloat(sel.options[sel.selectedIndex].dataset.weight || 0);
    const curW = parseFloat(document.getElementById('insp_reweight').value || 0);
    const diff = Math.max(0, initW - curW);
    const pct = initW > 0 ? (diff / initW) * 100 : 0;
    document.getElementById('shrinkage_preview').innerText = `${diff.toFixed(2)} kg (${pct.toFixed(2)}%)`;
}
fillBatchInfo();

window.editInspection = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-inspection').action = btn.dataset.url;
    document.getElementById('ei_code').textContent = d.batch_code || '';
    document.getElementById('ei_at').value = d.inspected_at || '';
    document.getElementById('ei_weight').value = d.reweighed_kg || 0;
    document.getElementById('ei_status').value = d.health_status || 'layak';
    document.getElementById('ei_healthy').value = d.healthy_bird_count || 0;
    document.getElementById('ei_reject').value = d.rejected_bird_count || 0;
    document.getElementById('ei_inspector').value = d.inspector_name || '';
    document.getElementById('ei_notes').value = d.notes || '';
    openModal('modal-edit-inspection');
};
</script>
@endpush
