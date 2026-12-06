<?php

namespace App\Http\Controllers;

use App\Models\LiveBirdPurchase;
use App\Models\SlaughterProcess;
use Illuminate\Http\Request;

class SlaughterProcessController extends Controller
{
    public function index()
    {
        $slaughters = SlaughterProcess::with(['purchase.supplier', 'purchase.weighingInspection'])
            ->latest('slaughter_date')
            ->get();

        // Sesuai flowchart: hanya batch yang lolos validasi (Data Valid? = Ya / Layak) yang bisa dipotong
        $pendingBatches = LiveBirdPurchase::with(['supplier', 'weighingInspection'])
            ->where('status', 'diperiksa')
            ->whereHas('weighingInspection', fn ($q) => $q->where('health_status', 'layak')->where('healthy_bird_count', '>', 0))
            ->orderBy('purchase_date')
            ->get();

        return view('stages.slaughters.index', compact('slaughters', 'pendingBatches'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'live_bird_purchase_id' => 'required|exists:live_bird_purchases,id|unique:slaughter_processes,live_bird_purchase_id',
            'slaughter_date' => 'required|date',
            'slaughtered_count' => 'required|integer|min:1',
            'failed_count' => 'nullable|integer|min:0',
            'slaughterer_name' => 'required|string|max:100',
            'halal_verified' => 'nullable|boolean',
            'estimated_yield_kg' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $purchase = LiveBirdPurchase::findOrFail($validated['live_bird_purchase_id']);

        SlaughterProcess::create([
            'live_bird_purchase_id' => $purchase->id,
            'slaughter_date' => $validated['slaughter_date'],
            'slaughtered_count' => $validated['slaughtered_count'],
            'failed_count' => $validated['failed_count'] ?? 0,
            'slaughterer_name' => $validated['slaughterer_name'],
            'halal_verified' => $request->boolean('halal_verified', true),
            'estimated_yield_kg' => $validated['estimated_yield_kg'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $purchase->update(['status' => 'dipotong']);

        return $this->respondOk($request, 'Proses pemotongan batch ' . $purchase->batch_code . ' berhasil dicatat.', 'slaughters.index');
    }

    public function update(Request $request, SlaughterProcess $slaughter)
    {
        $validated = $request->validate([
            'slaughter_date' => 'required|date',
            'slaughtered_count' => 'required|integer|min:1',
            'failed_count' => 'nullable|integer|min:0',
            'slaughterer_name' => 'required|string|max:100',
            'halal_verified' => 'nullable|boolean',
            'estimated_yield_kg' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $slaughter->update([
            'slaughter_date' => $validated['slaughter_date'],
            'slaughtered_count' => $validated['slaughtered_count'],
            'failed_count' => $validated['failed_count'] ?? 0,
            'slaughterer_name' => $validated['slaughterer_name'],
            'halal_verified' => $request->boolean('halal_verified'),
            'estimated_yield_kg' => $validated['estimated_yield_kg'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return $this->respondOk($request, 'Data pemotongan berhasil diperbarui.');
    }

    public function destroy(Request $request, SlaughterProcess $slaughter)
    {
        $purchase = $slaughter->purchase;
        $slaughter->delete();
        if ($purchase && $purchase->status === 'dipotong') {
            $purchase->update(['status' => 'diperiksa']);
        }

        return $this->respondOk($request, 'Data pemotongan berhasil dihapus.');
    }
}
