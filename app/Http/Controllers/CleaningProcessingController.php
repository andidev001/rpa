<?php

namespace App\Http\Controllers;

use App\Models\CleaningProcessing;
use App\Models\LiveBirdPurchase;
use Illuminate\Http\Request;

class CleaningProcessingController extends Controller
{
    public function index()
    {
        $cleanings = CleaningProcessing::with(['purchase.supplier', 'purchase.slaughterProcess'])
            ->latest('processed_at')
            ->get();

        $pendingBatches = LiveBirdPurchase::with(['supplier', 'slaughterProcess'])
            ->where('status', 'dipotong')
            ->orderBy('purchase_date')
            ->get();

        return view('stages.cleanings.index', compact('cleanings', 'pendingBatches'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'live_bird_purchase_id' => 'required|exists:live_bird_purchases,id|unique:cleaning_processings,live_bird_purchase_id',
            'processed_at' => 'required|date',
            'water_temp_c' => 'nullable|numeric|min:0|max:100',
            'hygiene_grade' => 'required|in:A,B,C',
            'operator_name' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $purchase = LiveBirdPurchase::findOrFail($validated['live_bird_purchase_id']);

        CleaningProcessing::create([
            'live_bird_purchase_id' => $purchase->id,
            'processed_at' => $validated['processed_at'],
            'feather_plucking_done' => $request->boolean('feather_plucking_done'),
            'evisceration_done' => $request->boolean('evisceration_done'),
            'washing_done' => $request->boolean('washing_done'),
            'cutting_separation_done' => $request->boolean('cutting_separation_done'),
            'water_temp_c' => $validated['water_temp_c'] ?? null,
            'hygiene_grade' => $validated['hygiene_grade'],
            'operator_name' => $validated['operator_name'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $purchase->update(['status' => 'diolah']);

        return $this->respondOk($request, 'Pembersihan & pengolahan batch ' . $purchase->batch_code . ' selesai dicatat.', 'cleanings.index');
    }

    public function update(Request $request, CleaningProcessing $cleaning)
    {
        $validated = $request->validate([
            'processed_at' => 'required|date',
            'water_temp_c' => 'nullable|numeric|min:0|max:100',
            'hygiene_grade' => 'required|in:A,B,C',
            'operator_name' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $cleaning->update([
            'processed_at' => $validated['processed_at'],
            'feather_plucking_done' => $request->boolean('feather_plucking_done'),
            'evisceration_done' => $request->boolean('evisceration_done'),
            'washing_done' => $request->boolean('washing_done'),
            'cutting_separation_done' => $request->boolean('cutting_separation_done'),
            'water_temp_c' => $validated['water_temp_c'] ?? null,
            'hygiene_grade' => $validated['hygiene_grade'],
            'operator_name' => $validated['operator_name'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return $this->respondOk($request, 'Data pembersihan & pengolahan berhasil diperbarui.');
    }

    public function destroy(Request $request, CleaningProcessing $cleaning)
    {
        $purchase = $cleaning->purchase;
        $cleaning->delete();
        if ($purchase && $purchase->status === 'diolah') {
            $purchase->update(['status' => 'dipotong']);
        }

        return $this->respondOk($request, 'Data pembersihan & pengolahan berhasil dihapus.');
    }
}
