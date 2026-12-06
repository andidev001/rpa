@extends('layouts.app')

@section('title', 'Master Data RPA')
@section('page_title', 'Master Data RPA')
@section('page_subtitle', 'Kelola data supplier ayam hidup, pelanggan, produk hasil potong, dan lokasi penyimpanan')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Suppliers -->
    <div class="card-soft p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-800">Master Supplier ({{ $suppliers->count() }})</h2>
            <span class="badge-soft bg-sky-50 text-sky-700">Tahap 1</span>
        </div>
        <form action="{{ route('master.suppliers.store') }}" method="POST" class="grid grid-cols-2 gap-2.5 bg-slate-50/70 p-3.5 rounded-xl border border-slate-100">
            @csrf
            <input type="text" name="name" placeholder="Nama Supplier / Farm" required class="input-soft text-xs py-2">
            <input type="text" name="phone" placeholder="No. Telepon" class="input-soft text-xs py-2">
            <input type="text" name="address" placeholder="Alamat peternakan" class="input-soft text-xs py-2 col-span-2">
            <button type="submit" class="btn-soft-sky text-xs py-2 col-span-2">+ Tambah Supplier</button>
        </form>
        <div class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
            @foreach($suppliers as $s)
                <div class="py-2.5 flex items-center justify-between text-xs">
                    <div>
                        <p class="font-semibold text-slate-700">{{ $s->name }}</p>
                        <p class="text-[11px] text-slate-400">{{ $s->phone ?? '-' }} · {{ $s->address ?? '-' }}</p>
                    </div>
                    <span class="font-mono text-[11px] text-slate-400">{{ $s->code }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Customers -->
    <div class="card-soft p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-800">Master Pelanggan ({{ $customers->count() }})</h2>
            <span class="badge-soft bg-emerald-50 text-emerald-700">Tahap 7</span>
        </div>
        <form action="{{ route('master.customers.store') }}" method="POST" class="grid grid-cols-2 gap-2.5 bg-slate-50/70 p-3.5 rounded-xl border border-slate-100">
            @csrf
            <input type="text" name="name" placeholder="Nama Pelanggan / Resto" required class="input-soft text-xs py-2">
            <select name="type" class="input-soft text-xs py-2">
                <option value="restoran">Restoran</option>
                <option value="pasar">Pasar</option>
                <option value="katering">Katering</option>
                <option value="distributor">Distributor</option>
                <option value="retail">Retail</option>
            </select>
            <input type="text" name="phone" placeholder="No. Telepon" class="input-soft text-xs py-2">
            <input type="text" name="address" placeholder="Alamat pengiriman" class="input-soft text-xs py-2">
            <button type="submit" class="btn-soft-emerald text-xs py-2 col-span-2">+ Tambah Pelanggan</button>
        </form>
        <div class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
            @foreach($customers as $c)
                <div class="py-2.5 flex items-center justify-between text-xs">
                    <div>
                        <p class="font-semibold text-slate-700">{{ $c->name }} <span class="text-[10px] text-emerald-600 uppercase">({{ $c->type }})</span></p>
                        <p class="text-[11px] text-slate-400">{{ $c->phone ?? '-' }} · {{ $c->address ?? '-' }}</p>
                    </div>
                    <span class="font-mono text-[11px] text-slate-400">{{ $c->code }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Storage Locations -->
    <div class="card-soft p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-800">Lokasi Penyimpanan ({{ $locations->count() }})</h2>
            <span class="badge-soft bg-emerald-50 text-emerald-700">Tahap 6</span>
        </div>
        <form action="{{ route('master.locations.store') }}" method="POST" class="grid grid-cols-2 gap-2.5 bg-slate-50/70 p-3.5 rounded-xl border border-slate-100">
            @csrf
            <input type="text" name="name" placeholder="Nama Ruang (mis: Chiller 2)" required class="input-soft text-xs py-2">
            <select name="type" class="input-soft text-xs py-2">
                <option value="chiller">Chiller</option>
                <option value="cold_storage">Cold Storage</option>
                <option value="freezer">Freezer</option>
                <option value="ruang_kemas">Ruang Kemas</option>
            </select>
            <input type="number" step="0.1" name="temperature_c" placeholder="Suhu (°C)" value="2" required class="input-soft text-xs py-2">
            <input type="number" name="capacity_kg" placeholder="Kapasitas (kg)" value="1000" required class="input-soft text-xs py-2">
            <button type="submit" class="btn-soft-emerald text-xs py-2 col-span-2">+ Tambah Lokasi</button>
        </form>
        <div class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
            @foreach($locations as $l)
                <div class="py-2.5 flex items-center justify-between text-xs">
                    <div>
                        <p class="font-semibold text-slate-700">{{ $l->name }}</p>
                        <p class="text-[11px] text-slate-400">Suhu {{ $l->temperature_c }}°C · Kapasitas {{ number_format($l->capacity_kg) }} kg</p>
                    </div>
                    <span class="font-mono text-[11px] text-slate-400">{{ $l->code }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Products -->
    <div class="card-soft p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-800">Produk Hasil Potong ({{ $products->count() }})</h2>
            <span class="badge-soft bg-amber-50 text-amber-800">Tahap 5-7</span>
        </div>
        <form action="{{ route('master.products.store') }}" method="POST" class="grid grid-cols-2 gap-2.5 bg-slate-50/70 p-3.5 rounded-xl border border-slate-100">
            @csrf
            <input type="text" name="name" placeholder="Nama Produk (mis: Paha Fillet)" required class="input-soft text-xs py-2">
            <select name="category" class="input-soft text-xs py-2">
                <option value="karkas">Karkas Utuh</option>
                <option value="potongan">Potongan Daging</option>
                <option value="jeroan">Jeroan</option>
                <option value="kepala_kaki">Kepala & Kaki</option>
                <option value="sampingan">Produk Sampingan</option>
            </select>
            <input type="number" name="default_price" placeholder="Harga Default / kg (Rp)" required class="input-soft text-xs py-2 col-span-2">
            <button type="submit" class="btn-soft-amber text-xs py-2 col-span-2">+ Tambah Produk</button>
        </form>
        <div class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
            @foreach($products as $p)
                <div class="py-2.5 flex items-center justify-between text-xs">
                    <div>
                        <p class="font-semibold text-slate-700">{{ $p->name }}</p>
                        <p class="text-[11px] text-slate-400">{{ $p->category_label }}</p>
                    </div>
                    <span class="font-semibold text-slate-700">Rp {{ number_format($p->default_price, 0, ',', '.') }}/kg</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
