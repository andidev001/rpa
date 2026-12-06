<?php

namespace App\Http\Controllers;

use App\Models\LiveBirdPurchase;
use App\Models\Supplier;
use Illuminate\Http\Request;

class LiveBirdPurchaseController extends Controller
{
    public function index()
    {
        $purchases = LiveBirdPurchase::with('supplier')
            ->latest('purchase_date')
            ->latest('id')
            ->get();

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        $todayPrefix = 'RPA-' . now()->format('Ymd') . '-';
        $countToday = LiveBirdPurchase::where('batch_code', 'like', $todayPrefix . '%')->count() + 1;
        $suggestedBatchCode = $todayPrefix . str_pad((string) $countToday, 3, '0', STR_PAD_LEFT);

        return view('stages.purchases.index', compact('purchases', 'suppliers', 'suggestedBatchCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'batch_code' => 'required|string|max:50|unique:live_bird_purchases,batch_code',
            'purchase_date' => 'required|date',
            'supplier_id' => 'required|exists:suppliers,id',
            'bird_count' => 'required|integer|min:1',
            'total_weight_kg' => 'required|numeric|min:0.1',
            'price_per_kg' => 'required|numeric|min:0',
            'chicken_condition' => 'required|in:sehat,lemas,campuran',
            'doa_count' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        $validated['doa_count'] = $validated['doa_count'] ?? 0;
        $validated['total_cost'] = $validated['total_weight_kg'] * $validated['price_per_kg'];
        $validated['status'] = 'diterima';

        LiveBirdPurchase::create($validated);

        return $this->respondOk($request, 'Penerimaan ayam hidup batch ' . $validated['batch_code'] . ' berhasil dicatat.', 'purchases.index');
    }

    public function update(Request $request, LiveBirdPurchase $purchase)
    {
        $validated = $request->validate([
            'purchase_date' => 'required|date',
            'supplier_id' => 'required|exists:suppliers,id',
            'bird_count' => 'required|integer|min:1',
            'total_weight_kg' => 'required|numeric|min:0.1',
            'price_per_kg' => 'required|numeric|min:0',
            'chicken_condition' => 'required|in:sehat,lemas,campuran',
            'doa_count' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        $validated['doa_count'] = $validated['doa_count'] ?? 0;
        $validated['total_cost'] = $validated['total_weight_kg'] * $validated['price_per_kg'];

        $purchase->update($validated);

        return $this->respondOk($request, 'Pembelian batch ' . $purchase->batch_code . ' berhasil diperbarui.');
    }

    public function destroy(Request $request, LiveBirdPurchase $purchase)
    {
        $code = $purchase->batch_code;
        $purchase->delete();

        return $this->respondOk($request, 'Data pembelian batch ' . $code . ' berhasil dihapus.', 'purchases.index');
    }
}
