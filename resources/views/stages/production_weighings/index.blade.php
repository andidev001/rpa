@extends('layouts.app')

@section('title', 'Hasil Produksi')
@section('page_title', 'Hasil Produksi — Karkas, Jeroan, Kepala & Kaki')
@section('page_subtitle', 'Penimbangan hasil produksi per bagian ayam — otomatis menghitung rendemen dan menambah stok gudang')

@section('content')
<div class="rounded-2xl bg-[#E8F8F0] border border-emerald-100 px-5 py-4 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h2 class="text-sm font-semibold text-slate-800">Penimbangan Hasil Produksi & Sinkronisasi Stok</h2>
        <p class="text-xs text-slate-500">Sesi siap timbang hasil: <strong>{{ $pendingSessions->count() }} sesi</strong>.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('stocks.index') }}" data-spa class="btn-soft-emerald text-xs">Lihat Gudang / Stok →</a>
        <button type="button" onclick="openModal('modal-production')" class="btn-primary text-xs">+ Input Hasil Produksi</button>
    </div>
</div>

<div class="card-soft overflow-hidden">
    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.production-weighings') }}"
               data-dt-columns='[
                   {"data":"batch_info","name":"weighed_by"},
                   {"data":"breakdown","name":"breakdown","orderable":false,"searchable":false},
                   {"data":"total_output_kg","name":"total_output_kg","searchable":false},
                   {"data":"yield_percent","name":"yield_percent","searchable":false},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Batch & Petugas</th>
                    <th>Rincian Bagian Ayam</th>
                    <th>Total Bersih</th>
                    <th>Rendemen</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Input Hasil Produksi -->
<div id="modal-production" class="rpa-modal">
    <div class="rpa-modal-panel rpa-modal-panel-lg">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Input Penimbangan Hasil Produksi</h3>
                <p class="text-xs text-slate-400">Stok gudang otomatis bertambah sesuai lokasi penyimpanan</p>
            </div>
            <button type="button" onclick="closeModal('modal-production')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>

        @if($pendingSessions->isEmpty())
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-6 text-center">
                <p class="text-xs text-slate-500">Tidak ada sesi olahan yang menunggu penimbangan hasil produksi.</p>
                <a href="{{ route('cleanings.index') }}" data-spa class="mt-2 inline-block text-xs font-semibold text-emerald-600 hover:underline">← Cek Pembersihan & Pengolahan</a>
            </div>
        @else
            <form action="{{ route('production-weighings.store') }}" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
                @csrf
                <div>
                    <label class="label-soft">Pilih Sesi Produksi (Selesai Diolah)</label>
                    <select name="slaughter_process_id" id="pw_batch" required class="input-soft" onchange="calcYieldPreview()">
                        @foreach($pendingSessions as $sess)
                            @php $baseW = $sess->proportional_live_weight_kg; @endphp
                            <option value="{{ $sess->id }}" data-base="{{ $baseW }}">
                                {{ $sess->purchase->batch_code }} · Potong {{ $sess->slaughter_date->format('d M H:i') }} ({{ number_format($sess->slaughtered_count) }} ekor · Est. {{ number_format($baseW, 1) }} kg)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="label-soft">Waktu Timbang</label>
                        <input type="datetime-local" name="weighed_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="input-soft text-xs">
                    </div>
                    <div>
                        <label class="label-soft">Lokasi Utama</label>
                        <select name="storage_location_id" required class="input-soft text-xs">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->temperature_c }}°C)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label-soft">Petugas Timbang</label>
                        <input type="text" name="weighed_by" value="Rina Kartika" required class="input-soft text-xs">
                    </div>
                </div>

                <div class="rounded-xl border border-emerald-100 bg-emerald-50/40 p-3.5 space-y-2">
                    <p class="text-xs font-semibold text-emerald-800">Rincian Berat Hasil (kg)</p>
                    @foreach($products as $idx => $prod)
                        <div class="grid grid-cols-12 gap-2 items-center">
                            <input type="hidden" name="outputs[{{ $idx }}][product_id]" value="{{ $prod->id }}">
                            <div class="col-span-5">
                                <span class="text-xs font-medium text-slate-700 block truncate">{{ $prod->name }}</span>
                            </div>
                            <div class="col-span-4">
                                <select name="outputs[{{ $idx }}][storage_location_id]" class="input-soft py-1 px-2 text-[11px]">
                                    <option value="">Lokasi Utama</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-3">
                                <input type="number" step="0.01" min="0" name="outputs[{{ $idx }}][weight_kg]"
                                       placeholder="0.0" class="input-soft py-1 px-2 text-xs text-right pw-weight" oninput="calcYieldPreview()">
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="rounded-xl bg-emerald-50/80 border border-emerald-200/60 px-4 py-3 flex items-center justify-between text-xs">
                    <div>
                        <span class="text-slate-500 block">Total Berat Bersih</span>
                        <span id="pw_total_display" class="text-sm font-bold text-emerald-800">0.0 kg</span>
                    </div>
                    <div class="text-right">
                        <span class="text-slate-500 block">Estimasi Rendemen</span>
                        <span id="pw_yield_display" class="text-sm font-bold text-emerald-700">0.0%</span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('modal-production')" class="btn-soft-sky text-xs">Batal</button>
                    <button type="submit" class="btn-primary text-xs">Simpan & Masuk Stok Otomatis</button>
                </div>
            </form>
        @endif
    </div>
</div>

<!-- Modal Edit Hasil Produksi -->
<div id="modal-edit-production" class="rpa-modal">
    <div class="rpa-modal-panel rpa-modal-panel-lg">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Edit Hasil Produksi: <span id="epw_code" class="font-mono text-sm"></span></h3>
                <p class="text-xs text-slate-400">Perubahan berat hasil akan otomatis menghitung ulang rendemen & menyinkronkan stok gudang</p>
            </div>
            <button type="button" onclick="closeModal('modal-edit-production')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-production" method="POST" data-ajax-form data-base="0" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="label-soft">Waktu Timbang</label>
                    <input type="datetime-local" name="weighed_at" id="epw_at" required class="input-soft text-xs">
                </div>
                <div>
                    <label class="label-soft">Lokasi Utama</label>
                    <select name="storage_location_id" id="epw_location" required class="input-soft text-xs">
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->temperature_c }}°C)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label-soft">Petugas Timbang</label>
                    <input type="text" name="weighed_by" id="epw_by" required class="input-soft text-xs">
                </div>
            </div>

            <div class="rounded-xl border border-emerald-100 bg-emerald-50/40 p-3.5 space-y-2">
                <p class="text-xs font-semibold text-emerald-800">Rincian Berat Hasil (kg)</p>
                @foreach($products as $idx => $prod)
                    <div class="grid grid-cols-12 gap-2 items-center">
                        <input type="hidden" name="outputs[{{ $idx }}][product_id]" value="{{ $prod->id }}">
                        <div class="col-span-5">
                            <span class="text-xs font-medium text-slate-700 block truncate">{{ $prod->name }}</span>
                        </div>
                        <div class="col-span-4">
                            <select name="outputs[{{ $idx }}][storage_location_id]" data-product-id="{{ $prod->id }}" class="input-soft py-1 px-2 text-[11px] epw-loc">
                                <option value="">Lokasi Utama</option>
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-3">
                            <input type="number" step="0.01" min="0" name="outputs[{{ $idx }}][weight_kg]"
                                   data-product-id="{{ $prod->id }}" placeholder="0.0"
                                   class="input-soft py-1 px-2 text-xs text-right epw-weight" oninput="calcEditYieldPreview()">
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="rounded-xl bg-emerald-50/80 border border-emerald-200/60 px-4 py-3 flex items-center justify-between text-xs">
                <div>
                    <span class="text-slate-500 block">Total Berat Bersih</span>
                    <span id="epw_total_display" class="text-sm font-bold text-emerald-800">0.0 kg</span>
                    <span id="epw_waste_display" class="text-[11px] text-slate-500 ml-2">Susut: 0.0 kg</span>
                </div>
                <div class="text-right">
                    <span class="text-slate-500 block">Estimasi Rendemen</span>
                    <span id="epw_yield_display" class="text-sm font-bold text-emerald-700">0.0%</span>
                </div>
            </div>

            <div>
                <label class="label-soft">Catatan</label>
                <textarea name="notes" id="epw_notes" rows="2" class="input-soft"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-production')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan & Sinkron Stok</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function calcYieldPreview() {
    const sel = document.getElementById('pw_batch');
    if (!sel) return;
    const baseW = parseFloat(sel.options[sel.selectedIndex].dataset.base || 0);
    let total = 0;
    document.querySelectorAll('.pw-weight').forEach(el => { total += parseFloat(el.value) || 0; });
    const y = baseW > 0 ? (total / baseW) * 100 : 0;
    document.getElementById('pw_total_display').innerText = total.toFixed(1) + ' kg';
    document.getElementById('pw_yield_display').innerText = y.toFixed(1) + '%';
}

function calcEditYieldPreview() {
    const form = document.getElementById('form-edit-production');
    if (!form) return;
    const baseW = parseFloat(form.dataset.base || 0);
    let total = 0;
    document.querySelectorAll('.epw-weight').forEach(el => { total += parseFloat(el.value) || 0; });
    const y = baseW > 0 ? (total / baseW) * 100 : 0;
    const waste = Math.max(0, baseW - total);
    document.getElementById('epw_total_display').innerText = total.toFixed(1) + ' kg';
    document.getElementById('epw_waste_display').innerText = 'Susut: ' + waste.toFixed(1) + ' kg';
    document.getElementById('epw_yield_display').innerText = y.toFixed(1) + '%';
}

window.editProduction = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    const form = document.getElementById('form-edit-production');
    form.action = btn.dataset.url;
    form.dataset.base = d.base_weight_kg || 0;
    document.getElementById('epw_code').textContent = d.batch_code || '';
    document.getElementById('epw_at').value = d.weighed_at || '';
    document.getElementById('epw_location').value = d.storage_location_id || '';
    document.getElementById('epw_by').value = d.weighed_by || '';
    document.getElementById('epw_notes').value = d.notes || '';

    document.querySelectorAll('.epw-weight').forEach(el => { el.value = ''; });
    document.querySelectorAll('.epw-loc').forEach(el => { el.value = ''; });

    (d.outputs || []).forEach(item => {
        const wEl = document.querySelector(`.epw-weight[data-product-id="${item.product_id}"]`);
        if (wEl) wEl.value = item.weight_kg;
        const lEl = document.querySelector(`.epw-loc[data-product-id="${item.product_id}"]`);
        if (lEl) {
            lEl.value = (item.storage_location_id && String(item.storage_location_id) !== String(d.storage_location_id))
                ? item.storage_location_id
                : '';
        }
    });

    calcEditYieldPreview();
    openModal('modal-edit-production');
};
</script>
@endpush
