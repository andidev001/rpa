@extends('layouts.app')

@section('title', 'Penjualan')
@section('page_title', 'Penjualan Produk Ayam')
@section('page_subtitle', 'Transaksi penjualan produk ayam — otomatis memotong stok dan menerbitkan surat jalan')

@section('content')
<div class="rounded-2xl bg-[#E8F8F0] border border-emerald-100 px-5 py-4 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h2 class="text-sm font-semibold text-slate-800">Daftar Transaksi Penjualan</h2>
        <p class="text-xs text-slate-500">Pesanan baru otomatis memotong stok gudang dan membuat Surat Jalan.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('cashier.index') }}" data-spa class="btn-soft-emerald text-xs">Ke Kasir →</a>
        <button type="button" onclick="openModal('modal-sale')" class="btn-primary text-xs">+ Buat Penjualan</button>
    </div>
</div>

<div class="card-soft overflow-hidden">
    <div class="overflow-x-auto">
        <table class="yajra-dt w-full"
               data-dt-url="{{ route('dt.sales') }}"
               data-dt-columns='[
                   {"data":"order_number","name":"order_number"},
                   {"data":"customer_name","name":"customer.name"},
                   {"data":"total_amount","name":"total_amount","searchable":false},
                   {"data":"payment_status","name":"payment_status"},
                   {"data":"delivery_col","name":"delivery_col","orderable":false,"searchable":false},
                   {"data":"action","name":"action","orderable":false,"searchable":false}
               ]'>
            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Total Tagihan</th>
                    <th>Pembayaran</th>
                    <th>Pengiriman</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal Buat Penjualan -->
<div id="modal-sale" class="rpa-modal">
    <div class="rpa-modal-panel rpa-modal-panel-lg">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Buat Pesanan Penjualan & Surat Jalan</h3>
                <p class="text-xs text-slate-400">Stok akan terpotong otomatis saat pesanan disimpan</p>
            </div>
            <button type="button" onclick="closeModal('modal-sale')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>

        <form action="{{ route('sales.store') }}" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">No. Pesanan</label>
                    <input type="text" name="order_number" value="{{ $suggestedOrderNumber }}" required class="input-soft font-mono text-xs">
                </div>
                <div>
                    <label class="label-soft">Tanggal Pesanan</label>
                    <input type="date" name="order_date" value="{{ now()->toDateString() }}" required class="input-soft">
                </div>
            </div>

            <!-- Mode Pelanggan: Terdaftar / Eceran / Baru -->
            <div class="space-y-2.5">
                <label class="label-soft">Tipe Pembeli</label>
                <input type="hidden" name="customer_mode" id="sale_customer_mode" value="existing">
                <div class="grid grid-cols-3 gap-1.5 p-1 rounded-xl bg-slate-100/80 border border-slate-200/70">
                    <button type="button" onclick="setCustomerMode('existing')" id="tab-cust-existing"
                            class="py-1.5 px-2 rounded-lg text-[11px] font-semibold transition-all bg-white text-slate-800 shadow-sm">
                        Pelanggan Terdaftar
                    </button>
                    <button type="button" onclick="setCustomerMode('eceran')" id="tab-cust-eceran"
                            class="py-1.5 px-2 rounded-lg text-[11px] font-medium transition-all text-slate-500 hover:text-slate-800">
                        Eceran / Umum
                    </button>
                    <button type="button" onclick="setCustomerMode('new')" id="tab-cust-new"
                            class="py-1.5 px-2 rounded-lg text-[11px] font-medium transition-all text-slate-500 hover:text-slate-800">
                        + Pelanggan Baru
                    </button>
                </div>

                <!-- Mode 1: Pelanggan Terdaftar (Searchable Combobox) -->
                <div id="box-cust-existing" class="relative">
                    <input type="hidden" name="customer_id" id="sale_customer_id" value="">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                            </svg>
                        </span>
                        <input type="text" id="sale_customer_search" autocomplete="off"
                               placeholder="Ketik nama / kategori / no. HP pelanggan..."
                               onfocus="openCustomerDropdown()"
                               oninput="filterCustomerList(this.value)"
                               class="input-soft pl-8 pr-8 text-xs">
                        <button type="button" id="sale_customer_clear" onclick="clearSelectedCustomer()" title="Hapus pilihan"
                                class="hidden absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-rose-500 text-xs">
                            ✕
                        </button>
                    </div>

                    <div id="sale_customer_dropdown"
                         class="hidden absolute left-0 right-0 mt-1.5 z-30 max-h-48 overflow-y-auto rounded-xl bg-white border border-slate-200/90 shadow-soft-lg divide-y divide-slate-100">
                        @foreach($customers as $cust)
                            <button type="button"
                                    class="cust-option w-full text-left px-3.5 py-2.5 hover:bg-sky-50/70 transition-colors flex items-center justify-between gap-2"
                                    data-id="{{ $cust->id }}"
                                    data-name="{{ $cust->name }}"
                                    data-search="{{ strtolower($cust->name . ' ' . $cust->type . ' ' . ($cust->phone ?? '')) }}"
                                    onclick="selectCustomerOption(this)">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-slate-800 truncate">{{ $cust->name }}</p>
                                    <p class="text-[10px] text-slate-400 truncate">{{ $cust->phone ?? '-' }} · {{ $cust->address ?? '-' }}</p>
                                </div>
                                <span class="badge-soft bg-emerald-50 text-emerald-700 shrink-0">{{ ucfirst($cust->type) }}</span>
                            </button>
                        @endforeach
                        <div id="cust-no-result" class="hidden px-3.5 py-3 text-center space-y-2">
                            <p class="text-[11px] text-slate-400">Pelanggan tidak ditemukan.</p>
                            <button type="button" onclick="quickCreateFromSearch()" class="btn-soft-sky py-1 px-2.5 text-[11px]">
                                + Tambah sebagai Pelanggan Baru
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Mode 2: Eceran / Umum -->
                <div id="box-cust-eceran" class="hidden rounded-xl bg-emerald-50/70 border border-emerald-200/60 px-3.5 py-2.5 text-[11px] text-emerald-800">
                    Transaksi langsung dicatat atas nama <strong>Pembeli Eceran / Umum</strong> (tanpa perlu tambah data pelanggan).
                </div>

                <!-- Mode 3: Pelanggan Baru langsung di sini -->
                <div id="box-cust-new" class="hidden grid grid-cols-2 gap-2.5 rounded-xl bg-sky-50/60 border border-sky-200/60 p-3">
                    <div class="col-span-2 sm:col-span-1">
                        <label class="text-[10px] text-slate-500">Nama Pembeli Baru *</label>
                        <input type="text" name="new_customer_name" id="sale_new_cust_name" class="input-soft py-1.5 text-xs bg-white" placeholder="Contoh: Ibu Siti / Warung Maju">
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <label class="text-[10px] text-slate-500">Kategori</label>
                        <select name="new_customer_type" class="input-soft py-1.5 text-xs bg-white">
                            <option value="retail">Retail / Eceran</option>
                            <option value="restoran">Restoran</option>
                            <option value="pasar">Pasar</option>
                            <option value="katering">Katering</option>
                            <option value="distributor">Distributor</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] text-slate-500">No. HP (Opsional)</label>
                        <input type="text" name="new_customer_phone" class="input-soft py-1.5 text-xs bg-white" placeholder="0812-xxxx">
                    </div>
                    <div>
                        <label class="text-[10px] text-slate-500">Alamat (Opsional)</label>
                        <input type="text" name="new_customer_address" class="input-soft py-1.5 text-xs bg-white" placeholder="Alamat...">
                    </div>
                </div>
            </div>

            <!-- Dynamic Items -->
            <div class="rounded-xl border border-emerald-100 bg-emerald-50/40 p-3.5 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-emerald-800">Item Pesanan</span>
                    <button type="button" onclick="addSaleRow()" class="text-xs font-semibold text-emerald-700 hover:underline">+ Tambah Item</button>
                </div>
                <div id="sale-items-container" class="space-y-2">
                    <div class="sale-row grid grid-cols-12 gap-2 items-end bg-white p-2.5 rounded-xl border border-slate-100">
                        <div class="col-span-6">
                            <label class="text-[10px] text-slate-400">Produk</label>
                            <select name="items[0][product_id]" required class="input-soft py-1.5 px-2 text-xs item-prod" onchange="syncPrice(this)">
                                @foreach($products as $prod)
                                    <option value="{{ $prod->id }}" data-price="{{ $prod->default_price }}">{{ $prod->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-6">
                            <label class="text-[10px] text-slate-400">Ambil dari Lokasi</label>
                            <select name="items[0][storage_location_id]" required class="input-soft py-1.5 px-2 text-xs">
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-5">
                            <label class="text-[10px] text-slate-400">Berat (kg)</label>
                            <input type="number" step="0.1" min="0.1" name="items[0][weight_kg]" value="50" required class="input-soft py-1.5 px-2 text-xs item-qty" oninput="calcSaleTotal()">
                        </div>
                        <div class="col-span-6">
                            <label class="text-[10px] text-slate-400">Harga / kg (Rp)</label>
                            <input type="number" min="0" name="items[0][price_per_kg]" value="{{ $products->first()->default_price ?? 36000 }}" required class="input-soft py-1.5 px-2 text-xs item-price" oninput="calcSaleTotal()">
                        </div>
                        <div class="col-span-1 text-right">
                            <button type="button" onclick="removeSaleRow(this)" class="text-slate-300 hover:text-rose-500 text-sm px-1">×</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2.5">
                <div>
                    <label class="label-soft">Diskon (Rp)</label>
                    <input type="number" name="discount" id="sale_discount" value="0" min="0" class="input-soft text-xs" oninput="calcSaleTotal()">
                </div>
                <div>
                    <label class="label-soft">Pembayaran</label>
                    <select name="payment_status" required class="input-soft text-xs">
                        <option value="lunas">Lunas</option>
                        <option value="dp">DP / Sebagian</option>
                        <option value="belum_bayar">Belum Bayar</option>
                    </select>
                </div>
                <div>
                    <label class="label-soft">Metode</label>
                    <select name="payment_method" required class="input-soft text-xs">
                        <option value="transfer">Transfer</option>
                        <option value="tunai">Tunai</option>
                        <option value="tempo">Tempo</option>
                    </select>
                </div>
            </div>

            <div class="rounded-xl bg-emerald-50/80 border border-emerald-200/60 px-4 py-2.5 flex items-center justify-between">
                <span class="text-xs text-slate-600">Total Tagihan</span>
                <span id="sale_total_display" class="text-base font-bold text-emerald-800">Rp 0</span>
            </div>

            <div class="grid grid-cols-3 gap-2.5 pt-2 border-t border-slate-100">
                <div>
                    <label class="label-soft">Tgl Kirim / Ambil</label>
                    <input type="date" name="delivery_date" value="{{ now()->toDateString() }}" required class="input-soft text-xs">
                </div>
                <div>
                    <label class="label-soft">Supir (Opsional u/ Eceran)</label>
                    <input type="text" name="driver_name" id="sale_driver" value="Dedi Supriyadi" class="input-soft text-xs" placeholder="Ambil di Tempat">
                </div>
                <div>
                    <label class="label-soft">Plat Kendaraan (Opsional)</label>
                    <input type="text" name="vehicle_number" id="sale_vehicle" value="B 9124 KXA" class="input-soft text-xs" placeholder="-">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-sale')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Pesanan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Penjualan -->
<div id="modal-edit-sale" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Pesanan: <span id="eso_num" class="font-mono text-sm"></span></h3>
            <button type="button" onclick="closeModal('modal-edit-sale')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-sale" method="POST" data-ajax-form class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Tanggal Pesanan</label>
                    <input type="date" name="order_date" id="eso_date" required class="input-soft">
                </div>
                <div>
                    <label class="label-soft">Diskon (Rp)</label>
                    <input type="number" name="discount" id="eso_disc" min="0" class="input-soft">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Status Pembayaran</label>
                    <select name="payment_status" id="eso_status" required class="input-soft">
                        <option value="belum_bayar">Belum Bayar</option>
                        <option value="dp">DP</option>
                        <option value="lunas">Lunas</option>
                    </select>
                </div>
                <div>
                    <label class="label-soft">Metode Bayar</label>
                    <select name="payment_method" id="eso_method" required class="input-soft">
                        <option value="transfer">Transfer</option>
                        <option value="tunai">Tunai</option>
                        <option value="tempo">Tempo</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="label-soft">Catatan</label>
                <textarea name="notes" id="eso_notes" rows="2" class="input-soft"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-sale')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.openCustomerDropdown = () => {
    const dd = document.getElementById('sale_customer_dropdown');
    if (dd) dd.classList.remove('hidden');
};

window.filterCustomerList = (keyword) => {
    const q = (keyword || '').toLowerCase().trim();
    const dd = document.getElementById('sale_customer_dropdown');
    const idInput = document.getElementById('sale_customer_id');
    const clearBtn = document.getElementById('sale_customer_clear');
    if (idInput) idInput.value = '';
    if (clearBtn) clearBtn.classList.toggle('hidden', q.length === 0);
    if (dd) dd.classList.remove('hidden');

    let visible = 0;
    document.querySelectorAll('#sale_customer_dropdown .cust-option').forEach(opt => {
        const match = !q || opt.dataset.search.includes(q);
        opt.classList.toggle('hidden', !match);
        if (match) visible++;
    });

    const noRes = document.getElementById('cust-no-result');
    if (noRes) noRes.classList.toggle('hidden', visible > 0);
};

window.selectCustomerOption = (btn) => {
    document.getElementById('sale_customer_id').value = btn.dataset.id;
    document.getElementById('sale_customer_search').value = btn.dataset.name;
    document.getElementById('sale_customer_clear').classList.remove('hidden');
    document.getElementById('sale_customer_dropdown').classList.add('hidden');
};

window.clearSelectedCustomer = () => {
    document.getElementById('sale_customer_id').value = '';
    document.getElementById('sale_customer_search').value = '';
    document.getElementById('sale_customer_clear').classList.add('hidden');
    filterCustomerList('');
    document.getElementById('sale_customer_search').focus();
};

window.quickCreateFromSearch = () => {
    const typed = document.getElementById('sale_customer_search').value.trim();
    document.getElementById('sale_customer_dropdown').classList.add('hidden');
    setCustomerMode('new');
    const newInput = document.getElementById('sale_new_cust_name');
    if (newInput) {
        newInput.value = typed;
        newInput.focus();
    }
};

document.addEventListener('click', (e) => {
    const box = document.getElementById('box-cust-existing');
    const dd = document.getElementById('sale_customer_dropdown');
    if (box && dd && !box.contains(e.target)) {
        dd.classList.add('hidden');
    }
});

window.setCustomerMode = (mode) => {
    document.getElementById('sale_customer_mode').value = mode;
    ['existing', 'eceran', 'new'].forEach(m => {
        const tab = document.getElementById('tab-cust-' + m);
        const box = document.getElementById('box-cust-' + m);
        if (m === mode) {
            tab.classList.add('bg-white', 'text-slate-800', 'shadow-sm', 'font-semibold');
            tab.classList.remove('text-slate-500', 'font-medium');
            box.classList.remove('hidden');
        } else {
            tab.classList.remove('bg-white', 'text-slate-800', 'shadow-sm', 'font-semibold');
            tab.classList.add('text-slate-500', 'font-medium');
            box.classList.add('hidden');
        }
    });
    const drv = document.getElementById('sale_driver');
    const veh = document.getElementById('sale_vehicle');
    if (mode === 'eceran') {
        if (drv) drv.value = 'Ambil di Tempat';
        if (veh) veh.value = '-';
    }
};

window.saleRowIdx = 1;
function addSaleRow() {
    const container = document.getElementById('sale-items-container');
    const first = container.querySelector('.sale-row');
    const clone = first.cloneNode(true);
    clone.querySelectorAll('select, input').forEach(el => {
        el.name = el.name.replace(/\[\d+\]/, `[${window.saleRowIdx}]`);
    });
    window.saleRowIdx++;
    container.appendChild(clone);
    calcSaleTotal();
}
function removeSaleRow(btn) {
    if (document.querySelectorAll('.sale-row').length > 1) {
        btn.closest('.sale-row').remove();
        calcSaleTotal();
    }
}
function syncPrice(sel) {
    sel.closest('.sale-row').querySelector('.item-price').value = sel.options[sel.selectedIndex].dataset.price || 0;
    calcSaleTotal();
}
function calcSaleTotal() {
    let sub = 0;
    document.querySelectorAll('.sale-row').forEach(row => {
        sub += (parseFloat(row.querySelector('.item-qty').value) || 0) * (parseFloat(row.querySelector('.item-price').value) || 0);
    });
    const disc = parseFloat(document.getElementById('sale_discount')?.value) || 0;
    const disp = document.getElementById('sale_total_display');
    if (disp) disp.innerText = 'Rp ' + Math.max(0, Math.round(sub - disc)).toLocaleString('id-ID');
}
calcSaleTotal();

window.editSale = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-sale').action = btn.dataset.url;
    document.getElementById('eso_num').textContent = d.order_number || '';
    document.getElementById('eso_date').value = d.order_date || '';
    document.getElementById('eso_disc').value = d.discount || 0;
    document.getElementById('eso_status').value = d.payment_status || 'lunas';
    document.getElementById('eso_method').value = d.payment_method || 'transfer';
    document.getElementById('eso_notes').value = d.notes || '';
    openModal('modal-edit-sale');
};
</script>
@endpush
