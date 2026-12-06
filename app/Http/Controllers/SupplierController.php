<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::withCount('purchases')
            ->withSum('purchases', 'bird_count')
            ->withSum('purchases', 'total_cost')
            ->latest()
            ->get();

        return view('modules.suppliers.index', compact('suppliers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $validated['code'] = 'SUP-' . str_pad((string) (Supplier::max('id') + 1), 3, '0', STR_PAD_LEFT);
        $validated['is_active'] = true;

        Supplier::create($validated);

        return $this->respondOk($request, 'Data supplier ' . $validated['name'] . ' berhasil ditambahkan.', 'suppliers.index');
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $supplier->update($validated);

        return $this->respondOk($request, 'Data supplier ' . $supplier->name . ' berhasil diperbarui.');
    }

    public function toggleActive(Request $request, Supplier $supplier)
    {
        $supplier->update(['is_active' => !$supplier->is_active]);

        return $this->respondOk($request, 'Status supplier ' . $supplier->name . ' diperbarui.');
    }

    public function destroy(Request $request, Supplier $supplier)
    {
        $name = $supplier->name;
        $supplier->delete();

        return $this->respondOk($request, 'Supplier ' . $name . ' berhasil dihapus.');
    }
}
