@extends('layouts.app')

@section('title', 'Buku Kas Umum')
@section('page_title', 'Buku Kas Umum (BKU)')
@section('page_subtitle', 'Catatan arus kas masuk-keluar otomatis dari seluruh transaksi RPA beserta kas umum manual dan saldo berjalan')

@section('content')
<div class="rounded-2xl bg-[#EFF6FF] border border-sky-200/70 px-5 py-4 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h2 class="text-sm font-semibold text-slate-800">Buku Kas Umum (Debit · Kredit · Saldo Berjalan)</h2>
        <p class="text-xs text-slate-500">Periode {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <form method="GET" action="{{ route('cashbook.index') }}" data-spa-filter class="flex flex-wrap items-center gap-2">
            <input type="date" name="start_date" value="{{ $startDate }}" class="input-soft py-1.5 px-3 text-xs w-auto bg-white">
            <span class="text-xs text-slate-400">s/d</span>
            <input type="date" name="end_date" value="{{ $endDate }}" class="input-soft py-1.5 px-3 text-xs w-auto bg-white">
            <select name="type" class="input-soft py-1.5 px-3 text-xs w-auto bg-white">
                <option value="all" {{ $typeFilter === 'all' ? 'selected' : '' }}>Semua Mutasi</option>
                <option value="masuk" {{ $typeFilter === 'masuk' ? 'selected' : '' }}>Kas Masuk (Debit)</option>
                <option value="keluar" {{ $typeFilter === 'keluar' ? 'selected' : '' }}>Kas Keluar (Kredit)</option>
            </select>
            <button type="submit" class="btn-soft-sky py-1.5 px-3 text-xs">Filter</button>
        </form>
        <button type="button"
                onclick="openPdfModal('{{ route('pdf.cashbook', ['start_date' => $startDate, 'end_date' => $endDate, 'type' => $typeFilter]) }}', 'Buku Kas Umum ({{ $startDate }} s/d {{ $endDate }})')"
                class="btn-soft-amber py-1.5 px-3 text-xs">Cetak PDF BKU</button>
        <button type="button" onclick="openModal('modal-cashbook')" class="btn-primary py-1.5 px-3 text-xs">+ Catat Kas Manual</button>
    </div>
</div>

<!-- 4 Ringkasan Saldo BKU -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="card-soft p-5">
        <span class="text-xs font-medium text-slate-400">Saldo Awal Periode</span>
        <p class="mt-2 text-2xl font-bold text-slate-800">Rp {{ number_format($openingBalance, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-400">Akumulasi sebelum {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }}</p>
    </div>
    <div class="card-soft p-5 border-emerald-200/70 bg-emerald-50/20">
        <span class="text-xs font-medium text-emerald-700">Total Kas Masuk (Debit)</span>
        <p class="mt-2 text-2xl font-bold text-emerald-700">Rp {{ number_format($totalDebit, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-400">Penjualan, kasir, modal, & kas masuk</p>
    </div>
    <div class="card-soft p-5 border-rose-200/70 bg-rose-50/20">
        <span class="text-xs font-medium text-rose-700">Total Kas Keluar (Kredit)</span>
        <p class="mt-2 text-2xl font-bold text-rose-700">Rp {{ number_format($totalCredit, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-400">Pembelian, operasional, refund, & prive</p>
    </div>
    <div class="card-soft p-5 border-sky-200/80 bg-sky-50/30">
        <span class="text-xs font-medium text-sky-800">Saldo Akhir Kas</span>
        <p class="mt-2 text-2xl font-bold {{ $closingBalance >= 0 ? 'text-sky-800' : 'text-rose-700' }}">
            Rp {{ number_format($closingBalance, 0, ',', '.') }}
        </p>
        <p class="mt-1 text-xs text-slate-500">Saldo Awal + Debit − Kredit</p>
    </div>
</div>

<!-- Tabel Kronologis Buku Kas Umum -->
<div class="card-soft overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="text-sm font-semibold text-slate-800">Mutasi Buku Kas Umum ({{ $entries->count() }} transaksi)</h3>
            <p class="text-xs text-slate-400">Transaksi dari Penjualan, Kasir, Pembelian, Operasional & Retur tercatat otomatis; transaksi manual bisa diedit/dihapus</p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50/90 text-[10px] uppercase tracking-wider text-slate-400 border-b border-slate-100">
                <tr>
                    <th class="px-4 py-3 font-semibold whitespace-nowrap">Tanggal</th>
                    <th class="px-4 py-3 font-semibold whitespace-nowrap">No. Ref</th>
                    <th class="px-4 py-3 font-semibold">Uraian & Sumber</th>
                    <th class="px-4 py-3 font-semibold text-right whitespace-nowrap">Masuk (Debit)</th>
                    <th class="px-4 py-3 font-semibold text-right whitespace-nowrap">Keluar (Kredit)</th>
                    <th class="px-4 py-3 font-semibold text-right whitespace-nowrap">Saldo Berjalan</th>
                    <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr class="bg-slate-50/70 font-semibold text-slate-700">
                    <td class="px-4 py-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($startDate)->format('d M Y') }}</td>
                    <td class="px-4 py-3 font-mono text-slate-400">—</td>
                    <td class="px-4 py-3">Saldo Awal Periode</td>
                    <td class="px-4 py-3 text-right text-slate-400">—</td>
                    <td class="px-4 py-3 text-right text-slate-400">—</td>
                    <td class="px-4 py-3 text-right font-bold text-slate-800 whitespace-nowrap">Rp {{ number_format($openingBalance, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-right"><span class="badge-soft bg-slate-100 text-slate-500 text-[10px]">Awal</span></td>
                </tr>
                @forelse($entries as $row)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ \Carbon\Carbon::parse($row['date'])->format('d M Y') }}</td>
                        <td class="px-4 py-3 font-mono font-semibold text-slate-700 whitespace-nowrap">{{ $row['ref'] }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-800">{{ $row['description'] }}</p>
                            <div class="mt-0.5 flex items-center gap-1.5">
                                <span class="badge-soft text-[10px] {{ $row['is_manual'] ? 'bg-amber-50 text-amber-800' : 'bg-sky-50 text-sky-700' }}">
                                    {{ $row['source'] }}
                                </span>
                                <span class="text-[10px] text-slate-400">{{ $row['method'] }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap font-semibold text-emerald-700">
                            {{ $row['debit'] > 0 ? 'Rp ' . number_format($row['debit'], 0, ',', '.') : '—' }}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap font-semibold text-rose-700">
                            {{ $row['credit'] > 0 ? 'Rp ' . number_format($row['credit'], 0, ',', '.') : '—' }}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap font-bold {{ $row['balance'] >= 0 ? 'text-slate-800' : 'text-rose-700' }}">
                            Rp {{ number_format($row['balance'], 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if($row['is_manual'])
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button" title="Edit Kas Manual"
                                            data-url="{{ route('cashbook.update', $row['manual_id']) }}"
                                            data-edit='@json($row["manual_payload"])'
                                            onclick="window.editCashBook(this)"
                                            class="icon-btn icon-btn-sky">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zM19.5 7.125L16.862 4.487"/></svg>
                                    </button>
                                    <button type="button" title="Hapus Kas Manual"
                                            onclick="rpaAction('{{ route('cashbook.destroy', $row['manual_id']) }}', 'DELETE', 'Hapus Transaksi Kas?', 'Transaksi kas umum ini akan dihapus dan saldo berjalan dihitung ulang.', true)"
                                            class="icon-btn icon-btn-rose">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                    </button>
                                </div>
                            @else
                                <span class="badge-soft bg-slate-100 text-slate-400 text-[10px]">Otomatis</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada mutasi kas pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot class="bg-emerald-50/70 border-t-2 border-emerald-200/70 font-bold text-xs">
                <tr>
                    <td colspan="3" class="px-4 py-3 text-right text-slate-700">Total Mutasi & Saldo Akhir</td>
                    <td class="px-4 py-3 text-right text-emerald-700 whitespace-nowrap">Rp {{ number_format($totalDebit, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-right text-rose-700 whitespace-nowrap">Rp {{ number_format($totalCredit, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-right text-sky-800 whitespace-nowrap">Rp {{ number_format($closingBalance, 0, ',', '.') }}</td>
                    <td class="px-4 py-3"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- Static Modal Catat Kas Umum Manual -->
<div id="modal-cashbook" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-semibold text-slate-800">Catat Transaksi Kas Umum Manual</h3>
                <p class="text-xs text-slate-400">Untuk modal awal, setoran/tarik pemilik (prive), pinjaman, atau kas lain-lain</p>
            </div>
            <button type="button" onclick="closeModal('modal-cashbook')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form action="{{ route('cashbook.store') }}" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Tanggal</label>
                    <input type="date" name="entry_date" value="{{ now()->toDateString() }}" required class="input-soft text-xs">
                </div>
                <div>
                    <label class="label-soft">No. Bukti / Ref</label>
                    <input type="text" name="reference_no" value="{{ $nextRef }}" class="input-soft font-mono text-xs">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Jenis Mutasi</label>
                    <select name="type" required class="input-soft text-xs">
                        <option value="masuk">Kas Masuk (Debit)</option>
                        <option value="keluar">Kas Keluar (Kredit)</option>
                    </select>
                </div>
                <div>
                    <label class="label-soft">Kategori</label>
                    <select name="category" required class="input-soft text-xs">
                        <option value="modal">Modal Awal / Setoran Pemilik</option>
                        <option value="prive">Prive / Tarik Pemilik</option>
                        <option value="pinjaman">Pinjaman / Cicilan</option>
                        <option value="pendapatan_lain">Pemasukan Lain-lain</option>
                        <option value="operasional_lain">Pengeluaran Lain-lain</option>
                        <option value="lainnya">Kas Umum Lainnya</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Nominal (Rp)</label>
                    <input type="number" name="amount" min="1" required placeholder="0" class="input-soft text-xs">
                </div>
                <div>
                    <label class="label-soft">Metode Kas</label>
                    <select name="method" required class="input-soft text-xs">
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer Bank</option>
                        <option value="qris">QRIS</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="label-soft">Uraian Transaksi</label>
                <input type="text" name="description" required placeholder="Contoh: Setoran Modal Awal Operasional RPA" class="input-soft text-xs">
            </div>
            <div>
                <label class="label-soft">Catatan (Opsional)</label>
                <input type="text" name="notes" placeholder="Keterangan tambahan" class="input-soft text-xs">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-cashbook')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan ke Buku Kas</button>
            </div>
        </form>
    </div>
</div>

<!-- Static Modal Edit Kas Umum Manual -->
<div id="modal-edit-cashbook" class="rpa-modal">
    <div class="rpa-modal-panel">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-800">Edit Transaksi Kas Umum</h3>
            <button type="button" onclick="closeModal('modal-edit-cashbook')" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
        </div>
        <form id="form-edit-cashbook" method="POST" data-ajax-form data-reload-spa="true" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Tanggal</label>
                    <input type="date" name="entry_date" id="ecb_date" required class="input-soft text-xs">
                </div>
                <div>
                    <label class="label-soft">No. Bukti / Ref</label>
                    <input type="text" name="reference_no" id="ecb_ref" class="input-soft font-mono text-xs">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Jenis Mutasi</label>
                    <select name="type" id="ecb_type" required class="input-soft text-xs">
                        <option value="masuk">Kas Masuk (Debit)</option>
                        <option value="keluar">Kas Keluar (Kredit)</option>
                    </select>
                </div>
                <div>
                    <label class="label-soft">Kategori</label>
                    <select name="category" id="ecb_cat" required class="input-soft text-xs">
                        <option value="modal">Modal Awal / Setoran Pemilik</option>
                        <option value="prive">Prive / Tarik Pemilik</option>
                        <option value="pinjaman">Pinjaman / Cicilan</option>
                        <option value="pendapatan_lain">Pemasukan Lain-lain</option>
                        <option value="operasional_lain">Pengeluaran Lain-lain</option>
                        <option value="lainnya">Kas Umum Lainnya</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label-soft">Nominal (Rp)</label>
                    <input type="number" name="amount" id="ecb_amt" min="1" required class="input-soft text-xs">
                </div>
                <div>
                    <label class="label-soft">Metode Kas</label>
                    <select name="method" id="ecb_method" required class="input-soft text-xs">
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer Bank</option>
                        <option value="qris">QRIS</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="label-soft">Uraian Transaksi</label>
                <input type="text" name="description" id="ecb_desc" required class="input-soft text-xs">
            </div>
            <div>
                <label class="label-soft">Catatan (Opsional)</label>
                <input type="text" name="notes" id="ecb_notes" class="input-soft text-xs">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit-cashbook')" class="btn-soft-sky text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.editCashBook = (btn) => {
    const d = JSON.parse(btn.dataset.edit);
    document.getElementById('form-edit-cashbook').action = btn.dataset.url;
    document.getElementById('ecb_date').value = d.entry_date || '';
    document.getElementById('ecb_ref').value = d.reference_no || '';
    document.getElementById('ecb_type').value = d.type || 'masuk';
    document.getElementById('ecb_cat').value = d.category || 'lainnya';
    document.getElementById('ecb_method').value = d.method || 'tunai';
    document.getElementById('ecb_amt').value = d.amount || 0;
    document.getElementById('ecb_desc').value = d.description || '';
    document.getElementById('ecb_notes').value = d.notes || '';
    openModal('modal-edit-cashbook');
};
</script>
@endpush
