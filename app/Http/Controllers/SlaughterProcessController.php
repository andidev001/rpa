<?php

namespace App\Http\Controllers;

use App\Models\LiveBirdPurchase;
use App\Models\SlaughterProcess;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SlaughterProcessController extends Controller
{
    public function index()
    {
        $slaughters = SlaughterProcess::with(['purchase.supplier', 'purchase.weighingInspection'])
            ->latest('slaughter_date')
            ->get();

        // Mendukung pemotongan bertahap: tampilkan semua batch layak yang masih punya sisa ayam hidup > 0 ekor
        $pendingBatches = LiveBirdPurchase::with(['supplier', 'weighingInspection', 'slaughterProcesses'])
            ->whereHas('weighingInspection', fn ($q) => $q->where('health_status', 'layak')->where('healthy_bird_count', '>', 0))
            ->orderBy('purchase_date')
            ->get()
            ->filter(fn ($b) => $b->remaining_live_birds > 0)
            ->values();

        return view('stages.slaughters.index', compact('slaughters', 'pendingBatches'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'live_bird_purchase_id' => 'required|exists:live_bird_purchases,id',
            'slaughter_date' => 'required|date',
            'slaughtered_count' => 'required|integer|min:1',
            'failed_count' => 'nullable|integer|min:0',
            'slaughterer_name' => 'required|string|max:100',
            'halal_verified' => 'nullable|boolean',
            'estimated_yield_kg' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $purchase = LiveBirdPurchase::with(['weighingInspection', 'slaughterProcesses'])
            ->findOrFail($validated['live_bird_purchase_id']);

        $remaining = $purchase->remaining_live_birds;
        if ((int) $validated['slaughtered_count'] > $remaining) {
            throw ValidationException::withMessages([
                'slaughtered_count' => 'Jumlah dipotong (' . number_format($validated['slaughtered_count']) . ' ekor) melebihi sisa ayam hidup yang belum dipotong (' . number_format($remaining) . ' ekor).',
            ]);
        }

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

        $purchase->syncProductionStatus();
        $sisaBaru = $purchase->remaining_live_birds;
        $sisaInfo = $sisaBaru > 0
            ? ' Sisa belum dipotong: ' . number_format($sisaBaru) . ' ekor (bisa dipotong lagi di sesi/tanggal berikutnya).'
            : ' Seluruh ayam di batch ini sudah selesai dipotong.';

        return $this->respondOk($request, 'Pemotongan batch ' . $purchase->batch_code . ' (' . number_format($validated['slaughtered_count']) . ' ekor) berhasil dicatat.' . $sisaInfo, 'slaughters.index');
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

        $purchase = $slaughter->purchase()->with(['weighingInspection', 'slaughterProcesses'])->first();
        if ($purchase) {
            $maxAllowed = $purchase->remaining_live_birds + (int) $slaughter->slaughtered_count;
            if ((int) $validated['slaughtered_count'] > $maxAllowed) {
                throw ValidationException::withMessages([
                    'slaughtered_count' => 'Jumlah dipotong melebihi sisa kuota batch (' . number_format($maxAllowed) . ' ekor).',
                ]);
            }
        }

        $slaughter->update([
            'slaughter_date' => $validated['slaughter_date'],
            'slaughtered_count' => $validated['slaughtered_count'],
            'failed_count' => $validated['failed_count'] ?? 0,
            'slaughterer_name' => $validated['slaughterer_name'],
            'halal_verified' => $request->boolean('halal_verified'),
            'estimated_yield_kg' => $validated['estimated_yield_kg'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $purchase?->syncProductionStatus();

        return $this->respondOk($request, 'Data pemotongan berhasil diperbarui.');
    }

    public function destroy(Request $request, SlaughterProcess $slaughter)
    {
        $purchase = $slaughter->purchase;
        $slaughter->delete();
        $purchase?->syncProductionStatus();

        return $this->respondOk($request, 'Data pemotongan berhasil dihapus dan sisa ayam hidup batch telah disesuaikan.');
    }
}
