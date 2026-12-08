@extends('layouts.app')

@section('title', 'Kasir')
@section('page_title', 'Kasir — Pembayaran & Piutang')
@section('page_subtitle', 'Penerimaan pembayaran tunai, transfer bank/QRIS, pelunasan DP, dan pantauan piutang pelanggan')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Total Pembayaran Diterima</span>
        <p class="mt-2 text-2xl font-bold text-emerald-700">Rp {{ number_format($totalPaidOrders, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-400">Akumulasi tunai & transfer</p>
    </div>
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Pembayaran Tunai</span>
        <p class="mt-2 text-2xl font-bold text-slate-800">Rp {{ number_format($totalCash, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-400">Kas fisik diterima kasir</p>
    </div>
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Transfer / QRIS</span>
        <p class="mt-2 text-2xl font-bold text-sky-700">Rp {{ number_format($totalTransfer, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-400">Masuk rekening bank RPA</p>
    </div>
    <div class="card-soft p-5 border-amber-200/70 bg-amber-50/20">
        <span class="text-xs font-medium text-amber-800">Total Piutang Belum Lunas</span>
        <p class="mt-2 text-2xl font-bold text-amber-800">Rp {{ number_format($totalReceivables, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-amber-700">{{ $unpaidOrders->count() }} tagihan aktif</p>
    </div>
</div>

<!-- Tagihan Piutang Yajra Table -->
<div class="card-soft overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-sm font-semibold text-slate-800">Daftar Tagihan & Piutang Pelanggan</h3>
            <p class="text-xs text-slate-400">Pesanan dengan status Belum Bayar atau DP</p>
        </div>
        <button type="button" onclick="openModal('modal-payment')" class="btn-primary text-xs">+ Terima Pembayaran</button>
    </div>
    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.cashier-unpaid') }}"
               data-dt-columns='[
                   {"data":"order_number","name":"order_number"},
                   {"data":"total_amount","name":"total_amount","searchable":false},
                   {"data":"paid_amount","name":"paid_amount","searchable":false},
                   {"data":"remaining","name":"remaining","orderable":false,"searchable":false},
                   {"data":"payment_status","name":"payment_status"},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Pesanan & Pelanggan</th>
                    <th>Total Tagihan</th>
                    <th>Sudah Bayar</th>
                    <th>Sisa Piutang</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Riwayat Pembayaran Yajra Table -->
<div class="card-soft overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100">
        <h3 class="text-sm font-semibold text-slate-800">Riwayat Pembayaran Masuk</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.cashier-payments') }}"
               data-dt-columns='[
                   {"data":"payment_date","name":"payment_date"},
                   {"data":"order_info","name":"reference_no","orderable":false},
                   {"data":"method","name":"method"},
                   {"data":"amount","name":"amount","searchable":false},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Pesanan & Pelanggan</th>
                    <th>Metode</th>
                    <th>Nominal</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Terima Pembayaran -->
<div id="modal-payment" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Terima Pembayaran / Pelunasan</h3>
                <p class="text-xs text-slate-400">Catat pembayaran tunai, transfer bank, atau QRIS</p>
            </div>
            <button type="button" onclick="closeModal('modal-payment')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>

        @if($unpaidOrders->isEmpty())
            <div class="rounded-xl bg-emerald-50/70 border border-emerald-100 p-6 text-center">
                <p class="text-xs font-medium text-emerald-700">Semua pesanan penjualan sudah lunas!</p>
            </div>
        @else
            <form action="{{ route('cashier.pay') }}" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
                @csrf
                <div>
                    <label class="label-soft">Pilih Tagihan / Pesanan</label>
                    <select name="sales_order_id" id="cashier_order" required class="input-soft" onchange="fillRemaining()">
                        @foreach($unpaidOrders as $ord)
                            <option value="{{ $ord->id }}" data-remaining="{{ $ord->remaining_amount }}">
                                {{ $ord->order_number }} — {{ $ord->customer->name }} (Sisa: Rp {{ number_format($ord->remaining_amount, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label-soft">Tanggal Bayar</label>
                        <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required class="input-soft">
                    </div>
                    <div>
                        <label class="label-soft">Metode Bayar</label>
                        <select name="method" required class="input-soft">
                            <option value="tunai">Tunai (Cash)</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="label-soft">Nominal Dibayar (Rp)</label>
                    <input type="number" name="amount" id="cashier_amount" min="1" required class="input-soft font-semibold">
                </div>

                <div>
                    <label class="label-soft">No. Referensi / Bukti (Opsional)</label>
                    <input type="text" name="reference_no" class="input-soft" placeholder="Contoh: TRF-BCA-9921">
                </div>

                <div>
                    <label class="label-soft">Catatan Kasir</label>
                    <input type="text" name="notes" class="input-soft" placeholder="Pelunasan / cicilan...">
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('modal-payment')" class="btn-soft-sky text-xs">Batal</button>
                    <button type="submit" class="btn-primary text-xs">Simpan Pembayaran</button>
                </div>
            </form>
        @endif
    </div>
</div>

<!-- Modal Edit Pembayaran -->
<div id="modal-edit-payment" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Pembayaran: <span id="epay_num" class="font-mono text-sm"></span></h3>
            <button type="button" onclick="closeModal('modal-edit-payment')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-payment" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Tanggal Bayar</label>
                    <input type="date" name="payment_date" id="epay_date" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Metode</label>
                    <select name="method" id="epay_method" required class="input-soft">
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer Bank</option>
                        <option value="qris">QRIS</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="label-soft">Nominal (Rp)</label>
                <input type="number" name="amount" id="epay_amount" min="1" required class="input-soft">
            </div>
            <div>
                <label class="label-soft">No. Referensi</label>
                <input type="text" name="reference_no" id="epay_ref" class="input-soft">
            </div>
            <div>
                <label class="label-soft">Catatan</label>
                <input type="text" name="notes" id="epay_notes" class="input-soft">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-payment')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function fillRemaining() {
    const sel = document.getElementById('cashier_order');
    if (!sel) return;
    document.getElementById('cashier_amount').value = Math.round(parseFloat(sel.options[sel.selectedIndex].dataset.remaining || 0));
}
fillRemaining();

window.editPayment = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-payment').action = btn.dataset.url;
    document.getElementById('epay_num').textContent = d.order_number || '';
    document.getElementById('epay_date').value = d.payment_date || '';
    document.getElementById('epay_method').value = d.method || 'tunai';
    document.getElementById('epay_amount').value = d.amount || 0;
    document.getElementById('epay_ref').value = d.reference_no || '';
    document.getElementById('epay_notes').value = d.notes || '';
    openModal('modal-edit-payment');
};
</script>
@endpush
