@extends('layouts.app')

@section('title', 'Retur Penjualan')
@section('page_title', 'Retur Penjualan Pelanggan')
@section('page_subtitle', 'Pencatatan pengembalian produk dari pembeli — otomatis menyinkronkan stok gudang, piutang kasir, dan keuangan')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Total Transaksi Retur</span>
        <p class="mt-2 text-2xl font-bold text-slate-800">{{ number_format($totalReturns) }} <span class="text-xs font-normal text-slate-400">nota</span></p>
        <p class="mt-1 text-xs text-slate-400">Akumulasi retur tercatat</p>
    </div>
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Total Berat Diretur</span>
        <p class="mt-2 text-2xl font-bold text-rose-700">{{ number_format($totalWeightKg, 1) }} <span class="text-xs font-normal text-slate-400">kg</span></p>
        <p class="mt-1 text-xs text-slate-400">Layak jual maupun rusak</p>
    </div>
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Total Potong Tagihan</span>
        <p class="mt-2 text-2xl font-bold text-sky-700">Rp {{ number_format($totalBillCutAmount, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-400">Otomatis mengurangi piutang</p>
    </div>
    <div class="card-soft p-5 border-amber-200/70 bg-amber-50/20">
        <span class="text-xs font-medium text-amber-800">Total Refund Dana</span>
        <p class="mt-2 text-2xl font-bold text-amber-800">Rp {{ number_format($totalRefundAmount, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-amber-700">Pengembalian tunai / transfer</p>
    </div>
</div>

<!-- Retur Penjualan Yajra Table -->
<div class="card-soft overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-slate-800">Riwayat Retur Penjualan</h2>
            <p class="text-xs text-slate-400">Klik ikon dokumen untuk cetak Nota Retur PDF, atau hapus untuk membatalkan efek stok & tagihan</p>
        </div>
        <button type="button" onclick="openReturnModal()" class="btn-primary text-xs">+ Catat Retur Penjualan</button>
    </div>
    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.sales-returns') }}"
               data-dt-columns='[
                   {"data":"return_number","name":"return_number"},
                   {"data":"customer_item","name":"reason","orderable":false},
                   {"data":"condition","name":"condition"},
                   {"data":"resolution","name":"resolution"},
                   {"data":"total_amount","name":"total_amount","searchable":false},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>No. Retur & Invoice</th>
                    <th>Pelanggan & Produk</th>
                    <th>Kondisi Barang</th>
                    <th>Penyelesaian</th>
                    <th>Nilai Retur</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Static Modal Catat Retur Penjualan -->
<div id="modal-return" class="rpa-modal">
    <div class="rpa-modal-panel rpa-modal-panel-lg">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Catat Retur Penjualan Pelanggan</h3>
                <p class="text-xs text-slate-400">Stok gudang, tagihan/piutang, dan keuangan akan otomatis disesuaikan</p>
            </div>
            <button type="button" onclick="closeModal('modal-return')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>

        @if($salesOrders->isEmpty())
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-6 text-center">
                <p class="text-xs text-slate-500">Belum ada transaksi penjualan yang bisa diretur.</p>
                <a href="{{ route('sales.index') }}" data-spa class="mt-2 inline-block text-xs font-semibold text-emerald-600 hover:underline">← Buka Menu Penjualan</a>
            </div>
        @else
            <form action="{{ route('returns.store') }}" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="label-soft">Nomor Retur</label>
                        <input type="text" name="return_number" value="{{ $nextNumber }}" required class="input-soft font-mono text-xs">
                    </div>
                    <div>
                        <label class="label-soft">Tanggal Retur</label>
                        <input type="date" name="return_date" value="{{ now()->toDateString() }}" required class="input-soft text-xs">
                    </div>
                </div>

                <div>
                    <label class="label-soft">Pilih Pesanan / Invoice Penjualan</label>
                    <select name="sales_order_id" id="ret_order_id" required class="input-soft text-xs" onchange="onReturnOrderChange()">
                        @foreach($salesOrders as $ord)
                            <option value="{{ $ord->id }}">
                                {{ $ord->order_number }} — {{ $ord->customer->name ?? '-' }} ({{ $ord->order_date->format('d M Y') }} · {{ strtoupper(str_replace('_', ' ', $ord->payment_status)) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <div class="sm:col-span-8">
                        <label class="label-soft">Produk yang Diretur</label>
                        <select name="sales_order_item_id" id="ret_item_id" required class="input-soft text-xs" onchange="onReturnItemChange()"></select>
                        <p id="ret_item_hint" class="text-[11px] text-slate-400 mt-1"></p>
                    </div>
                    <div class="sm:col-span-4">
                        <label class="label-soft">Berat Retur (kg)</label>
                        <input type="number" step="0.01" min="0.1" name="weight_kg" id="ret_weight" required placeholder="0.0" class="input-soft text-xs text-right" oninput="calcReturnValue()">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="label-soft">Kondisi Barang Retur</label>
                        <select name="condition" id="ret_condition" required class="input-soft text-xs" onchange="updateReturnHint()">
                            <option value="layak_jual">Layak Jual (Otomatis Kembali ke Stok)</option>
                            <option value="rusak">Rusak / Afkir (Tidak Masuk Stok)</option>
                        </select>
                    </div>
                    <div>
                        <label class="label-soft">Penyelesaian Retur</label>
                        <select name="resolution" id="ret_resolution" required class="input-soft text-xs" onchange="updateReturnHint()">
                            <option value="potong_tagihan">Potong Tagihan / Piutang</option>
                            <option value="refund">Refund Dana (Sudah Lunas)</option>
                            <option value="tukar_barang">Tukar Barang Baru</option>
                        </select>
                    </div>
                </div>

                <div id="ret_refund_wrap" class="hidden">
                    <label class="label-soft">Metode Pengembalian Dana (Refund)</label>
                    <select name="refund_method" class="input-soft text-xs">
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer Bank</option>
                        <option value="qris">QRIS</option>
                    </select>
                </div>

                <div class="rounded-xl bg-rose-50/70 border border-rose-200/60 px-4 py-3 flex items-center justify-between gap-3 text-xs">
                    <div class="min-w-0">
                        <span class="text-slate-500 block">Dampak Otomatis Sistem</span>
                        <span id="ret_effect_hint" class="text-[11px] font-medium text-rose-800">Stok gudang bertambah & tagihan pelanggan berkurang.</span>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="text-slate-500 block">Estimasi Nilai Retur</span>
                        <span id="ret_total_display" class="text-sm font-bold text-rose-700">Rp 0</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="label-soft">Alasan Retur</label>
                        <input type="text" name="reason" placeholder="Contoh: Berat kurang / kurang segar / salah kirim" class="input-soft text-xs">
                    </div>
                    <div>
                        <label class="label-soft">Catatan Tambahan</label>
                        <input type="text" name="notes" placeholder="Opsional" class="input-soft text-xs">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('modal-return')" class="btn-soft-sky text-xs">Batal</button>
                    <button type="submit" class="btn-primary text-xs">Simpan Retur & Sinkronkan</button>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
window.RETURN_ORDERS_MAP = @json($orderItemsMap);

window.openReturnModal = () => {
    onReturnOrderChange();
    openModal('modal-return');
};

window.onReturnOrderChange = () => {
    const orderSel = document.getElementById('ret_order_id');
    const itemSel = document.getElementById('ret_item_id');
    if (!orderSel || !itemSel) return;

    const orderData = window.RETURN_ORDERS_MAP[orderSel.value];
    itemSel.innerHTML = '';

    if (orderData && orderData.items.length > 0) {
        orderData.items.forEach(it => {
            const opt = document.createElement('option');
            opt.value = it.id;
            opt.dataset.price = it.price_per_kg;
            opt.dataset.max = it.max_returnable_kg;
            opt.dataset.sold = it.sold_weight_kg;
            opt.dataset.loc = it.location_name;
            opt.textContent = `${it.product_name} — ${it.location_name} (Sisa bisa retur: ${it.max_returnable_kg} kg)`;
            itemSel.appendChild(opt);
        });

        // Otomatis sarankan penyelesaian sesuai status bayar pesanan
        const resSel = document.getElementById('ret_resolution');
        if (resSel) {
            resSel.value = orderData.payment_status === 'lunas' ? 'refund' : 'potong_tagihan';
        }
    }

    onReturnItemChange();
    updateReturnHint();
};

window.onReturnItemChange = () => {
    const itemSel = document.getElementById('ret_item_id');
    const hint = document.getElementById('ret_item_hint');
    const weightInput = document.getElementById('ret_weight');
    if (!itemSel || !itemSel.options.length) return;

    const opt = itemSel.options[itemSel.selectedIndex];
    const maxW = parseFloat(opt.dataset.max || 0);
    const price = parseFloat(opt.dataset.price || 0);

    if (weightInput) {
        weightInput.max = maxW > 0 ? maxW : '';
        if (!weightInput.value || parseFloat(weightInput.value) > maxW) {
            weightInput.value = maxW > 0 ? Math.min(maxW, 1).toFixed(1) : '';
        }
    }
    if (hint) {
        hint.textContent = `Harga nota: Rp ${Math.round(price).toLocaleString('id-ID')}/kg · Maksimal retur: ${maxW.toFixed(1)} kg`;
    }
    calcReturnValue();
};

window.calcReturnValue = () => {
    const itemSel = document.getElementById('ret_item_id');
    const weightInput = document.getElementById('ret_weight');
    const display = document.getElementById('ret_total_display');
    if (!itemSel || !itemSel.options.length || !display) return;

    const opt = itemSel.options[itemSel.selectedIndex];
    const price = parseFloat(opt.dataset.price || 0);
    const qty = parseFloat(weightInput?.value || 0);
    const total = Math.round(price * qty);
    display.textContent = 'Rp ' + total.toLocaleString('id-ID');
};

window.updateReturnHint = () => {
    const cond = document.getElementById('ret_condition')?.value;
    const res = document.getElementById('ret_resolution')?.value;
    const refundWrap = document.getElementById('ret_refund_wrap');
    const effect = document.getElementById('ret_effect_hint');

    if (refundWrap) {
        refundWrap.classList.toggle('hidden', res !== 'refund');
    }

    if (effect) {
        if (res === 'tukar_barang') {
            effect.textContent = cond === 'rusak'
                ? 'Tagihan tetap. Barang rusak dibuang & stok gudang otomatis terpotong untuk kirim pengganti.'
                : 'Tagihan tetap. Barang ditukar tanpa perubahan stok bersih.';
        } else if (res === 'refund') {
            effect.textContent = cond === 'layak_jual'
                ? 'Stok gudang otomatis bertambah & dana refund tercatat mengurangi laba di Keuangan.'
                : 'Barang rusak (stok tidak ditambah) & dana refund tercatat mengurangi laba di Keuangan.';
        } else {
            effect.textContent = cond === 'layak_jual'
                ? 'Stok gudang otomatis bertambah & tagihan/piutang pelanggan otomatis berkurang.'
                : 'Barang rusak (stok tidak ditambah) & tagihan/piutang pelanggan otomatis berkurang.';
        }
    }
};

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('ret_order_id')) {
        onReturnOrderChange();
    }
});
</script>
@endpush
