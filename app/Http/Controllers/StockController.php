<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $locationFilter = $request->get('location_id');
        $categoryFilter = $request->get('category');

        $stocksQuery = Stock::with(['product', 'storageLocation'])
            ->orderByDesc('quantity_kg');

        if ($locationFilter) {
            $stocksQuery->where('storage_location_id', $locationFilter);
        }
        if ($categoryFilter) {
            $stocksQuery->whereHas('product', fn ($q) => $q->where('category', $categoryFilter));
        }

        $stocks = $stocksQuery->get();
        $locations = StorageLocation::with('stocks')->orderBy('name')->get();
        $products = Product::orderBy('name')->get();

        $movements = StockMovement::with(['product', 'storageLocation'])
            ->latest('moved_at')
            ->latest('id')
            ->take(25)
            ->get();

        return view('stages.stocks.index', compact(
            'stocks',
            'locations',
            'products',
            'movements',
            'locationFilter',
            'categoryFilter'
        ));
    }

    public function adjust(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'storage_location_id' => 'required|exists:storage_locations,id',
            'type' => 'required|in:masuk,keluar,penyesuaian',
            'quantity_kg' => 'required|numeric|min:0.1',
            'notes' => 'nullable|string|max:255',
        ]);

        $stock = Stock::firstOrCreate(
            [
                'product_id' => $validated['product_id'],
                'storage_location_id' => $validated['storage_location_id'],
            ],
            ['quantity_kg' => 0, 'min_stock_kg' => 25]
        );

        $qty = (float) $validated['quantity_kg'];

        if ($validated['type'] === 'masuk') {
            $stock->increment('quantity_kg', $qty);
        } elseif ($validated['type'] === 'keluar') {
            $stock->decrement('quantity_kg', min((float) $stock->quantity_kg, $qty));
        } else {
            $stock->update(['quantity_kg' => $qty]);
        }

        StockMovement::create([
            'product_id' => $validated['product_id'],
            'storage_location_id' => $validated['storage_location_id'],
            'type' => $validated['type'],
            'quantity_kg' => $qty,
            'reference_type' => 'ManualAdjustment',
            'notes' => $validated['notes'] ?? 'Penyesuaian / stok opname manual',
            'moved_at' => now(),
        ]);

        return $this->respondOk($request, 'Penyesuaian stok berhasil disimpan.', 'stocks.index');
    }

    public function update(Request $request, Stock $stock)
    {
        $validated = $request->validate([
            'quantity_kg' => 'required|numeric|min:0',
            'min_stock_kg' => 'required|numeric|min:0',
        ]);

        $stock->update($validated);

        StockMovement::create([
            'product_id' => $stock->product_id,
            'storage_location_id' => $stock->storage_location_id,
            'type' => 'penyesuaian',
            'quantity_kg' => (float) $validated['quantity_kg'],
            'reference_type' => 'EditStock',
            'notes' => 'Update stok langsung melalui modal edit',
            'moved_at' => now(),
        ]);

        return $this->respondOk($request, 'Data stok berhasil diperbarui.');
    }

    public function destroy(Request $request, Stock $stock)
    {
        $stock->delete();

        return $this->respondOk($request, 'Data stok berhasil dihapus.');
    }
}
