<?php

namespace App\Http\Controllers;

use App\Models\LiveBirdPurchase;
use App\Models\WeighingInspection;
use Illuminate\Http\Request;

class WeighingInspectionController extends Controller
{
    public function index()
    {
        $inspections = WeighingInspection::with('purchase.supplier')
            ->latest('inspected_at')
            ->get();

        $pendingBatches = LiveBirdPurchase::with('supplier')
            ->where('status', 'diterima')
            ->orderBy('purchase_date')
            ->get();

        return view('stages.inspections.index', compact('inspections', 'pendingBatches'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'live_bird_purchase_id' => 'required|exists:live_bird_purchases,id|unique:weighing_inspections,live_bird_purchase_id',
            'inspected_at' => 'required|date',
            'reweighed_kg' => 'required|numeric|min:0.1',
            'healthy_bird_count' => 'required|integer|min:0',
            'rejected_bird_count' => 'nullable|integer|min:0',
            'health_status' => 'required|in:layak,observasi,afkir',
            'inspector_name' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $purchase = LiveBirdPurchase::findOrFail($validated['live_bird_purchase_id']);
        $initialWeight = (float) $purchase->total_weight_kg;
        $reweighed = (float) $validated['reweighed_kg'];
        $shrinkageKg = max(0, round($initialWeight - $reweighed, 2));
        $shrinkagePercent = $initialWeight > 0 ? round(($shrinkageKg / $initialWeight) * 100, 2) : 0;

        WeighingInspection::create([
            'live_bird_purchase_id' => $purchase->id,
            'inspected_at' => $validated['inspected_at'],
            'initial_weight_kg' => $initialWeight,
            'reweighed_kg' => $reweighed,
            'shrinkage_kg' => $shrinkageKg,
            'shrinkage_percent' => $shrinkagePercent,
            'healthy_bird_count' => $validated['healthy_bird_count'],
            'rejected_bird_count' => $validated['rejected_bird_count'] ?? 0,
            'health_status' => $validated['health_status'],
            'inspector_name' => $validated['inspector_name'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $isValid = $validated['health_status'] === 'layak' && (int) $validated['healthy_bird_count'] > 0;
        if ($isValid) {
            $purchase->update(['status' => 'diperiksa']);
            $msg = 'Data valid! Batch ' . $purchase->batch_code . ' siap masuk Proses Pemotongan (Susut: ' . $shrinkagePercent . '%).';
        } else {
            // Sesuai flowchart: Data Valid? = Tidak -> tetap di Penerimaan (tidak lanjut ke Pemotongan)
            $purchase->update(['status' => 'diterima']);
            $msg = 'Batch ' . $purchase->batch_code . ' berstatus ' . strtoupper($validated['health_status']) . ' — tidak diteruskan ke Pemotongan, silakan periksa ulang di Penerimaan Ayam.';
        }

        return $this->respondOk($request, $msg, 'inspections.index');
    }

    public function update(Request $request, WeighingInspection $inspection)
    {
        $validated = $request->validate([
            'inspected_at' => 'required|date',
            'reweighed_kg' => 'required|numeric|min:0.1',
            'healthy_bird_count' => 'required|integer|min:0',
            'rejected_bird_count' => 'nullable|integer|min:0',
            'health_status' => 'required|in:layak,observasi,afkir',
            'inspector_name' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $initialWeight = (float) $inspection->initial_weight_kg;
        $reweighed = (float) $validated['reweighed_kg'];
        $shrinkageKg = max(0, round($initialWeight - $reweighed, 2));
        $shrinkagePercent = $initialWeight > 0 ? round(($shrinkageKg / $initialWeight) * 100, 2) : 0;

        $inspection->update([
            'inspected_at' => $validated['inspected_at'],
            'reweighed_kg' => $reweighed,
            'shrinkage_kg' => $shrinkageKg,
            'shrinkage_percent' => $shrinkagePercent,
            'healthy_bird_count' => $validated['healthy_bird_count'],
            'rejected_bird_count' => $validated['rejected_bird_count'] ?? 0,
            'health_status' => $validated['health_status'],
            'inspector_name' => $validated['inspector_name'],
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($inspection->purchase && in_array($inspection->purchase->status, ['diterima', 'diperiksa'])) {
            $isValid = $validated['health_status'] === 'layak' && (int) $validated['healthy_bird_count'] > 0;
            $inspection->purchase->update(['status' => $isValid ? 'diperiksa' : 'diterima']);
        }

        return $this->respondOk($request, 'Data pemeriksaan berhasil diperbarui.');
    }

    public function destroy(Request $request, WeighingInspection $inspection)
    {
        $purchase = $inspection->purchase;
        $inspection->delete();
        if ($purchase && $purchase->status === 'diperiksa') {
            $purchase->update(['status' => 'diterima']);
        }

        return $this->respondOk($request, 'Data pemeriksaan berhasil dihapus.');
    }
}
