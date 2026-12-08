@extends('layouts.app')

@section('title', 'Data Pelanggan')
@section('page_title', 'Data Pelanggan')
@section('page_subtitle', 'Kelola data pembeli, restoran, pasar, katering, dan distributor')

@section('content')
<!-- Peringkat Top 3 Pelanggan -->
<div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-sm font-semibold text-slate-800">Peringkat Pelanggan Terbaik</h2>
            <p class="text-[11px] text-slate-400">Urutkan berdasarkan total belanja, frekuensi transaksi, atau berat pembelian</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-xl bg-slate-100/90 p-0.5 text-[11px] font-medium">
                @foreach(['amount' => 'Terbesar (Rp)', 'frequency' => 'Tersering Beli', 'weight' => 'Terberat (kg)'] as $k => $lbl)
                    <a href="{{ route('customers.index', ['rank_by' => $k, 'rank_period' => $rankPeriod]) }}" data-spa
                       class="px-2.5 py-1 rounded-lg transition-all {{ $rankBy === $k ? 'bg-white text-slate-800 shadow-xs font-semibold' : 'text-slate-500 hover:text-slate-700' }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>
            <div class="inline-flex rounded-xl bg-slate-100/90 p-0.5 text-[11px] font-medium">
                @foreach(['all' => 'Semua', 'month' => 'Bulan Ini', 'year' => 'Tahun Ini'] as $p => $lbl)
                    <a href="{{ route('customers.index', ['rank_by' => $rankBy, 'rank_period' => $p]) }}" data-spa
                       class="px-2.5 py-1 rounded-lg transition-all {{ $rankPeriod === $p ? 'bg-white text-emerald-700 shadow-xs font-semibold' : 'text-slate-500 hover:text-slate-700' }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    @if($topCustomers->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($topCustomers as $idx => $top)
                @php
                    $rank = $idx + 1;
                    $cardStyle = match($rank) {
                        1 => 'border-amber-200/80 bg-gradient-to-br from-[#FFFDF5] to-[#FEF7E0]',
                        2 => 'border-slate-200/90 bg-gradient-to-br from-white to-slate-50/90',
                        default => 'border-orange-200/70 bg-gradient-to-br from-[#FFFBF7] to-[#FEF2E8]',
                    };
                    $pillStyle = match($rank) {
                        1 => 'bg-amber-100 text-amber-800',
                        2 => 'bg-slate-200 text-slate-700',
                        default => 'bg-orange-100 text-orange-800',
                    };
                    $rankTitle = match($rank) {
                        1 => 'Peringkat #1 · Pelanggan Terbaik',
                        2 => 'Peringkat #2',
                        default => 'Peringkat #3',
                    };
                @endphp
                <div class="rounded-2xl border p-4 shadow-soft {{ $cardStyle }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="badge-soft font-bold {{ $pillStyle }}">{{ $rankTitle }}</span>
                        <span class="text-[10px] font-semibold uppercase text-slate-400">{{ ucfirst($top->type) }}</span>
                    </div>
                    <p class="mt-2.5 text-sm font-bold text-slate-800 truncate">{{ $top->name }}</p>
                    <p class="text-[11px] font-mono text-slate-400">{{ $top->code }}</p>
                    <div class="mt-3 pt-3 border-t border-slate-200/60 grid grid-cols-3 gap-2 text-xs">
                        <div>
                            <span class="text-[10px] text-slate-400 block">Transaksi</span>
                            <span class="font-bold {{ $rankBy === 'frequency' ? 'text-sky-700' : 'text-slate-700' }}">{{ number_format($top->rank_orders_count) }}x</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block">Berat</span>
                            <span class="font-bold {{ $rankBy === 'weight' ? 'text-emerald-700' : 'text-slate-700' }}">{{ number_format($top->rank_total_weight ?? 0, 1) }} kg</span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] text-slate-400 block">Belanja</span>
                            <span class="font-bold {{ $rankBy === 'amount' ? 'text-emerald-700' : 'text-slate-800' }}">Rp {{ number_format($top->rank_total_amount ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="card-soft px-5 py-5 text-center text-xs text-slate-400">
            Belum ada transaksi pelanggan pada periode yang dipilih.
        </div>
    @endif
</div>

<div class="card-soft overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-sm font-semibold text-slate-800">Daftar Pembeli & Distributor</h3>
            <p class="text-xs text-slate-400">Dilengkapi badge peringkat sesuai filter di atas</p>
        </div>
        <button type="button" onclick="openModal('modal-customer')" class="btn-primary text-xs">
            + Tambah Pelanggan
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.customers', ['rank_by' => $rankBy, 'rank_period' => $rankPeriod]) }}"
               data-dt-columns='[
                   {"data":"name","name":"name"},
                   {"data":"type","name":"type"},
                   {"data":"contact","name":"phone","orderable":false},
                   {"data":"total_spent","name":"sales_orders_count","searchable":false},
                   {"data":"receivables","name":"receivables","orderable":false,"searchable":false},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>Kategori</th>
                    <th>Kontak & Alamat</th>
                    <th>Total Belanja</th>
                    <th>Sisa Piutang</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Tambah Pelanggan -->
<div id="modal-customer" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Tambah Pelanggan Baru</h3>
                <p class="text-xs text-slate-400">Isi informasi pembeli atau distributor</p>
            </div>
            <button type="button" onclick="closeModal('modal-customer')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>

        <form action="{{ route('customers.store') }}" method="POST" data-ajax-form class="space-y-4">
            @csrf
            <div>
                <label class="label-soft">Nama Pelanggan / Usaha</label>
                <input type="text" name="name" required class="input-soft" placeholder="Contoh: Resto Ayam Goreng Maju">
            </div>
            <div>
                <label class="label-soft">Kategori Pelanggan</label>
                <select name="type" required class="input-soft">
                    <option value="restoran">Restoran</option>
                    <option value="pasar">Pasar / Kios</option>
                    <option value="katering">Katering</option>
                    <option value="distributor">Distributor</option>
                    <option value="retail">Retail / Eceran</option>
                </select>
            </div>
            <div>
                <label class="label-soft">No. Telepon / WhatsApp</label>
                <input type="text" name="phone" class="input-soft" placeholder="0812-xxxx-xxxx">
            </div>
            <div>
                <label class="label-soft">Alamat Pengiriman</label>
                <textarea name="address" rows="2" class="input-soft" placeholder="Alamat lengkap pengiriman..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-customer')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Pelanggan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Pelanggan -->
<div id="modal-edit-customer" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Data Pelanggan</h3>
            <button type="button" onclick="closeModal('modal-edit-customer')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-customer" method="POST" data-ajax-form class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="label-soft">Nama Pelanggan / Usaha</label>
                <input type="text" name="name" id="ec_name" required class="input-soft">
            </div>
            <div>
                <label class="label-soft">Kategori</label>
                <select name="type" id="ec_type" required class="input-soft">
                    <option value="restoran">Restoran</option>
                    <option value="pasar">Pasar / Kios</option>
                    <option value="katering">Katering</option>
                    <option value="distributor">Distributor</option>
                    <option value="retail">Retail / Eceran</option>
                </select>
            </div>
            <div>
                <label class="label-soft">No. Telepon</label>
                <input type="text" name="phone" id="ec_phone" class="input-soft">
            </div>
            <div>
                <label class="label-soft">Alamat Pengiriman</label>
                <textarea name="address" id="ec_address" rows="2" class="input-soft"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-customer')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.editCustomer = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-customer').action = btn.dataset.url;
    document.getElementById('ec_name').value = d.name || '';
    document.getElementById('ec_type').value = d.type || 'restoran';
    document.getElementById('ec_phone').value = d.phone || '';
    document.getElementById('ec_address').value = d.address || '';
    openModal('modal-edit-customer');
};
</script>
@endpush
