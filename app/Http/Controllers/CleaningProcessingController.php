<?php

namespace App\Http\Controllers;

use App\Models\CleaningProcessing;
use App\Models\LiveBirdPurchase;
use App\Models\SlaughterProcess;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CleaningProcessingController extends Controller
{
    public function index()
    {
        $cleanings = CleaningProcessing::with(['purchase.supplier', 'slaughterProcess'])
            ->latest('processed_at')
            ->get();

        // Sesi pemotongan yang belum masuk tahap Pembersihan & Pengolahan
        $pendingSlaughters = SlaughterProcess::with(['purchase.supplier'])
            ->doesntHave('cleaningProcessing')
            ->orderBy('slaughter_date')
            ->get();

        return view('stages.cleanings.index', compact('cleanings', 'pendingSlaughters'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'slaughter_process_id' => 'nullable|exists:slaughter_processes,id',
            'live_bird_purchase_id' => 'nullable|exists:live_bird_purchases,id',
            'processed_at' => 'required|date',
            'water_temp_c' => 'nullable|numeric|min:0|max:100',
            'hygiene_grade' => 'required|in:A,B,C',
            'operator_name' => 'required|string|max:100',
            'notes' => 'nullable|string',
        ]);

        if (!empty($validated['slaughter_process_id'])) {
            $slaughter = SlaughterProcess::with('purchase', 'cleaningProcessing')
                ->findOrFail($validated['slaughter_process_id']);
        } elseif (!empty($validated['live_bird_purchase_id'])) {
            $slaughter = SlaughterProcess::with('purchase', 'cleaningProcessing')
                ->where('live_bird_purchase_id', $validated['live_bird_purchase_id'])
                ->doesntHave('cleaningProcessing')
                ->orderBy('slaughter_date')
                ->first();
            if (!$slaughter) {
                throw ValidationException::withMessages([
                    'live_bird_purchase_id' => 'Semua sesi pemotongan pada batch ini sudah selesai diolah.',
                ]);
            }
        } else {
            throw ValidationException::withMessages([
                'slaughter_process_id' => 'Pilih sesi pemotongan terlebih dahulu.',
            ]);
        }

        if ($slaughter->cleaningProcessing) {
            throw ValidationException::withMessages([
                'slaughter_process_id' => 'Sesi pemotongan ini sudah dicatat pada Pembersihan & Pengolahan.',
            ]);
        }

        $purchase = $slaughter->purchase;

        CleaningProcessing::create([
            'live_bird_purchase_id' => $purchase->id,
            'slaughter_process_id' => $slaughter->id,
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

        $purchase->syncProductionStatus();

        return $this->respondOk($request, 'Pembersihan & pengolahan batch ' . $purchase->batch_code . ' (' . number_format($slaughter->slaughtered_count) . ' ekor) selesai dicatat.', 'cleanings.index');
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
        $purchase?->syncProductionStatus();

        return $this->respondOk($request, 'Data pembersihan & pengolahan berhasil dihapus.');
    }
}
