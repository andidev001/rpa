<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\StorageLocation;
use App\Models\Supplier;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::latest()->get();
        $customers = Customer::latest()->get();
        $products = Product::orderBy('code')->get();
        $locations = StorageLocation::with('stocks')->orderBy('code')->get();

        return view('master.index', compact('suppliers', 'customers', 'products', 'locations'));
    }

    public function storeSupplier(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);
        $validated['code'] = 'SUP-' . str_pad((string) (Supplier::count() + 1), 3, '0', STR_PAD_LEFT);
        Supplier::create($validated);

        return back()->with('success', 'Supplier baru berhasil ditambahkan.');
    }

    public function storeCustomer(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'type' => 'required|in:pasar,restoran,katering,distributor,retail',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
        ]);
        $validated['code'] = 'CUST-' . str_pad((string) (Customer::count() + 1), 3, '0', STR_PAD_LEFT);
        Customer::create($validated);

        return back()->with('success', 'Pelanggan baru berhasil ditambahkan.');
    }

    public function storeLocation(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'type' => 'required|in:chiller,freezer,cold_storage,ruang_kemas',
            'temperature_c' => 'required|numeric',
            'capacity_kg' => 'required|numeric|min:1',
            'notes' => 'nullable|string',
        ]);
        $validated['code'] = 'LOC-' . str_pad((string) (StorageLocation::count() + 1), 3, '0', STR_PAD_LEFT);
        StorageLocation::create($validated);

        return $this->respondOk($request, 'Lokasi penyimpanan baru berhasil ditambahkan.');
    }

    public function storeProduct(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'category' => 'required|in:karkas,potongan,jeroan,kepala_kaki,sampingan',
            'default_price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);
        $validated['code'] = 'PRD-' . str_pad((string) (Product::count() + 1), 3, '0', STR_PAD_LEFT);
        Product::create($validated);

        return $this->respondOk($request, 'Produk hasil potong baru berhasil ditambahkan.');
    }
}
