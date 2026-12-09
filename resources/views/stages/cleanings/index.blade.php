@extends('layouts.app')

@section('title', 'Pembersihan & Pengolahan')
@section('page_title', 'Pembersihan dan Pengolahan')
@section('page_subtitle', 'Kontrol pencabutan bulu, pengeluaran jeroan, pencucian higienis, dan pemisahan bagian ayam')

@section('content')
<div class="rounded-2xl bg-[#EFF5FC] border border-sky-100 px-5 py-4 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h2 class="text-sm font-semibold text-slate-800">Pembersihan & Pengolahan Karkas</h2>
        <p class="text-xs text-slate-500">Sesi pemotongan menunggu pengolahan: <strong>{{ $pendingSlaughters->count() }} sesi</strong>.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('production-weighings.index') }}" data-spa class="btn-soft-emerald text-xs">Ke Hasil Produksi →</a>
        <button type="button" onclick="openModal('modal-cleaning')" class="btn-primary text-xs">+ Catat Pengolahan</button>
    </div>
</div>

<div class="card-soft overflow-hidden">
    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.cleanings') }}"
               data-dt-columns='[
                   {"data":"batch_info","name":"operator_name"},
                   {"data":"stages","name":"stages","orderable":false,"searchable":false},
                   {"data":"water_temp_c","name":"water_temp_c","searchable":false},
                   {"data":"hygiene_grade","name":"hygiene_grade"},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Batch & Operator</th>
                    <th>Tahapan Selesai</th>
                    <th>Suhu Air</th>
                    <th>Higienitas</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Pembersihan -->
<div id="modal-cleaning" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Catat Pembersihan & Pengolahan</h3>
                <p class="text-xs text-slate-400">Checklist kebersihan dan pemisahan bagian ayam</p>
            </div>
            <button type="button" onclick="closeModal('modal-cleaning')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>

        @if($pendingSlaughters->isEmpty())
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-6 text-center">
                <p class="text-xs text-slate-500">Tidak ada sesi pemotongan yang menunggu pengolahan.</p>
                <a href="{{ route('slaughters.index') }}" data-spa class="mt-2 inline-block text-xs font-semibold text-sky-600 hover:underline">← Cek Produksi (Pemotongan)</a>
            </div>
        @else
            <form action="{{ route('cleanings.store') }}" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
                @csrf
                <div>
                    <label class="label-soft">Pilih Sesi Pemotongan (Selesai Potong)</label>
                    <select name="slaughter_process_id" required class="input-soft">
                        @foreach($pendingSlaughters as $sl)
                            <option value="{{ $sl->id }}">
                                {{ $sl->purchase->batch_code }} · Potong {{ $sl->slaughter_date->format('d M H:i') }} ({{ number_format($sl->slaughtered_count) }} ekor)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label-soft">Waktu Selesai Pengolahan</label>
                    <input type="datetime-local" name="processed_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="input-soft">
                </div>

                <div class="space-y-2 rounded-xl bg-slate-50/80 border border-slate-200/60 p-3.5">
                    <p class="text-xs font-semibold text-slate-600 mb-2">Checklist Proses Pengolahan</p>
                    <label class="flex items-center gap-2.5 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="feather_plucking_done" value="1" checked class="rounded border-slate-300 text-sky-600">
                        <span>Pencabutan Bulu (Scalding & Plucking)</span>
                    </label>
                    <label class="flex items-center gap-2.5 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="evisceration_done" value="1" checked class="rounded border-slate-300 text-sky-600">
                        <span>Pengeluaran Jeroan (Evisceration)</span>
                    </label>
                    <label class="flex items-center gap-2.5 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="washing_done" value="1" checked class="rounded border-slate-300 text-sky-600">
                        <span>Pencucian & Sanitasi (Chilling)</span>
                    </label>
                    <label class="flex items-center gap-2.5 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="cutting_separation_done" value="1" checked class="rounded border-slate-300 text-sky-600">
                        <span>Pemisahan Bagian Ayam</span>
                    </label>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label-soft">Suhu Air Scalder (°C)</label>
                        <input type="number" step="0.1" name="water_temp_c" value="58.5" class="input-soft">
                    </div>
                    <div>
                        <label class="label-soft">Grade Kebersihan</label>
                        <select name="hygiene_grade" required class="input-soft">
                            <option value="A">Grade A (Sangat Bersih)</option>
                            <option value="B">Grade B (Baik)</option>
                            <option value="C">Grade C (Cukup)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="label-soft">Tim / Operator</label>
                    <input type="text" name="operator_name" value="Tim Produksi Shift A" required class="input-soft">
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('modal-cleaning')" class="btn-soft-sky text-xs">Batal</button>
                    <button type="submit" class="btn-primary text-xs">Simpan Pengolahan</button>
                </div>
            </form>
        @endif
    </div>
</div>

<!-- Modal Edit Pengolahan -->
<div id="modal-edit-cleaning" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Pengolahan: <span id="ecl_code" class="font-mono text-sm"></span></h3>
            <button type="button" onclick="closeModal('modal-edit-cleaning')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-cleaning" method="POST" data-ajax-form class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="label-soft">Waktu Selesai</label>
                <input type="datetime-local" name="processed_at" id="ecl_at" required class="input-soft">
            </div>
            <div class="space-y-2 rounded-xl bg-slate-50/80 border border-slate-200/60 p-3.5">
                <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="feather_plucking_done" id="ecl_feather" value="1"> Pencabutan Bulu</label>
                <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="evisceration_done" id="ecl_evis" value="1"> Pengeluaran Jeroan</label>
                <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="washing_done" id="ecl_wash" value="1"> Pencucian & Sanitasi</label>
                <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="cutting_separation_done" id="ecl_cut" value="1"> Pemisahan Bagian Ayam</label>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Suhu Air (°C)</label>
                    <input type="number" step="0.1" name="water_temp_c" id="ecl_temp" class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Grade Kebersihan</label>
                    <select name="hygiene_grade" id="ecl_grade" required class="input-soft">
                        <option value="A">Grade A</option>
                        <option value="B">Grade B</option>
                        <option value="C">Grade C</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="label-soft">Tim / Operator</label>
                <input type="text" name="operator_name" id="ecl_op" required class="input-soft">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-cleaning')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.editCleaning = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-cleaning').action = btn.dataset.url;
    document.getElementById('ecl_code').textContent = d.batch_code || '';
    document.getElementById('ecl_at').value = d.processed_at || '';
    document.getElementById('ecl_feather').checked = !!d.feather_plucking_done;
    document.getElementById('ecl_evis').checked = !!d.evisceration_done;
    document.getElementById('ecl_wash').checked = !!d.washing_done;
    document.getElementById('ecl_cut').checked = !!d.cutting_separation_done;
    document.getElementById('ecl_temp').value = d.water_temp_c || '';
    document.getElementById('ecl_grade').value = d.hygiene_grade || 'A';
    document.getElementById('ecl_op').value = d.operator_name || '';
    openModal('modal-edit-cleaning');
};
</script>
@endpush
