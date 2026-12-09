<?php

namespace App\Http\Controllers;

use App\Models\LiveBirdPurchase;
use App\Models\Product;
use App\Models\ProductionOutput;
use App\Models\ProductionWeighing;
use App\Models\SlaughterProcess;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductionWeighingController extends Controller
{
    public function index()
    {
        $weighings = ProductionWeighing::with(['purchase.supplier', 'slaughterProcess', 'outputs.product', 'storageLocation'])
            ->latest('weighed_at')
            ->get();

        // Sesi pemotongan yang sudah dibersihkan/diolah namun belum ditimbang hasil produksinya
        $pendingSessions = SlaughterProcess::with(['purchase.supplier', 'purchase.weighingInspection', 'cleaningProcessing'])
            ->has('cleaningProcessing')
            ->doesntHave('productionWeighing')
            ->orderBy('slaughter_date')
            ->get();

        $products = Product::orderBy('id')->get();
        $locations = StorageLocation::orderBy('name')->get();

        return view('stages.production_weighings.index', compact('weighings', 'pendingSessions', 'products', 'locations'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'slaughter_process_id' => 'nullable|exists:slaughter_processes,id',
            'live_bird_purchase_id' => 'nullable|exists:live_bird_purchases,id',
            'weighed_at' => 'required|date',
            'storage_location_id' => 'required|exists:storage_locations,id',
            'weighed_by' => 'required|string|max:100',
            'notes' => 'nullable|string',
            'outputs' => 'required|array|min:1',
            'outputs.*.product_id' => 'required|exists:products,id',
            'outputs.*.storage_location_id' => 'nullable|exists:storage_locations,id',
            'outputs.*.weight_kg' => 'nullable|numeric|min:0',
        ]);

        $validOutputs = collect($validated['outputs'])->filter(fn ($row) => isset($row['weight_kg']) && (float) $row['weight_kg'] > 0);

        if ($validOutputs->isEmpty()) {
            throw ValidationException::withMessages([
                'outputs' => 'Masukkan minimal satu berat hasil produksi lebih dari 0 kg.',
            ]);
        }

        if (!empty($validated['slaughter_process_id'])) {
            $slaughter = SlaughterProcess::with(['purchase.weighingInspection', 'productionWeighing'])
                ->findOrFail($validated['slaughter_process_id']);
        } elseif (!empty($validated['live_bird_purchase_id'])) {
            $slaughter = SlaughterProcess::with(['purchase.weighingInspection', 'productionWeighing'])
                ->where('live_bird_purchase_id', $validated['live_bird_purchase_id'])
                ->doesntHave('productionWeighing')
                ->orderBy('slaughter_date')
                ->first();
            if (!$slaughter) {
                throw ValidationException::withMessages([
                    'live_bird_purchase_id' => 'Semua sesi pemotongan pada batch ini sudah ditimbang hasil produksinya.',
                ]);
            }
        } else {
            throw ValidationException::withMessages([
                'slaughter_process_id' => 'Pilih sesi hasil olahan terlebih dahulu.',
            ]);
        }

        if ($slaughter->productionWeighing) {
            throw ValidationException::withMessages([
                'slaughter_process_id' => 'Sesi pemotongan ini sudah ditimbang hasil produksinya.',
            ]);
        }

        DB::transaction(function () use ($validated, $validOutputs, $slaughter) {
            $purchase = $slaughter->purchase;
            $baseWeight = $slaughter->proportional_live_weight_kg ?: (float) ($purchase->weighingInspection->reweighed_kg ?? $purchase->total_weight_kg);
            $totalOutputKg = round($validOutputs->sum(fn ($r) => (float) $r['weight_kg']), 2);
            $yieldPercent = $baseWeight > 0 ? round(($totalOutputKg / $baseWeight) * 100, 2) : 0;
            $wasteWeightKg = max(0, round($baseWeight - $totalOutputKg, 2));

            $weighing = ProductionWeighing::create([
                'live_bird_purchase_id' => $purchase->id,
                'slaughter_process_id' => $slaughter->id,
                'weighed_at' => $validated['weighed_at'],
                'total_output_kg' => $totalOutputKg,
                'yield_percent' => $yieldPercent,
                'waste_weight_kg' => $wasteWeightKg,
                'storage_location_id' => $validated['storage_location_id'],
                'weighed_by' => $validated['weighed_by'],
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validOutputs as $row) {
                $locId = $row['storage_location_id'] ?: $validated['storage_location_id'];
                $qty = (float) $row['weight_kg'];

                ProductionOutput::create([
                    'production_weighing_id' => $weighing->id,
                    'product_id' => $row['product_id'],
                    'storage_location_id' => $locId,
                    'weight_kg' => $qty,
                ]);

                // Tahap 6: Stok otomatis bertambah berdasarkan hasil produksi
                $stock = Stock::firstOrCreate(
                    ['product_id' => $row['product_id'], 'storage_location_id' => $locId],
                    ['quantity_kg' => 0, 'min_stock_kg' => 25]
                );
                $stock->increment('quantity_kg', $qty);

                StockMovement::create([
                    'product_id' => $row['product_id'],
                    'storage_location_id' => $locId,
                    'type' => 'masuk',
                    'quantity_kg' => $qty,
                    'reference_type' => 'ProductionWeighing',
                    'reference_id' => $weighing->id,
                    'notes' => 'Otomatis dari produksi batch ' . $purchase->batch_code . ' (' . number_format($slaughter->slaughtered_count) . ' ekor)',
                    'moved_at' => $validated['weighed_at'],
                ]);
            }

            $purchase->syncProductionStatus();
        });

        return $this->respondOk($request, 'Penimbangan hasil produksi berhasil disimpan dan stok gudang telah diperbarui otomatis.', 'production-weighings.index');
    }

    public function update(Request $request, ProductionWeighing $weighing)
    {
        $validated = $request->validate([
            'weighed_at' => 'required|date',
            'storage_location_id' => 'nullable|exists:storage_locations,id',
            'weighed_by' => 'required|string|max:100',
            'notes' => 'nullable|string',
            'outputs' => 'nullable|array',
            'outputs.*.product_id' => 'required_with:outputs|exists:products,id',
            'outputs.*.storage_location_id' => 'nullable|exists:storage_locations,id',
            'outputs.*.weight_kg' => 'nullable|numeric|min:0',
        ]);

        if ($request->has('outputs')) {
            $validOutputs = collect($validated['outputs'] ?? [])->filter(
                fn ($row) => isset($row['weight_kg']) && (float) $row['weight_kg'] > 0
            );

            if ($validOutputs->isEmpty()) {
                throw ValidationException::withMessages([
                    'outputs' => 'Masukkan minimal satu berat hasil produksi lebih dari 0 kg.',
                ]);
            }

            DB::transaction(function () use ($weighing, $validated, $validOutputs) {
                $weighing->load('outputs', 'purchase.weighingInspection');
                $purchase = $weighing->purchase;
                $mainLocationId = $validated['storage_location_id'] ?: $weighing->storage_location_id;

                // Kembalikan stok dari rincian hasil sebelumnya
                foreach ($weighing->outputs as $oldOut) {
                    $oldStock = Stock::where('product_id', $oldOut->product_id)
                        ->where('storage_location_id', $oldOut->storage_location_id)
                        ->first();
                    if ($oldStock) {
                        $oldStock->decrement('quantity_kg', min((float) $oldStock->quantity_kg, (float) $oldOut->weight_kg));
                    }
                }

                // Hapus catatan pergerakan stok & rincian lama
                StockMovement::where('reference_type', 'ProductionWeighing')
                    ->where('reference_id', $weighing->id)
                    ->delete();
                $weighing->outputs()->delete();

                // Hitung ulang total bersih, rendemen, dan susut (proporsional terhadap sesi potong)
                $weighing->load('slaughterProcess');
                $baseWeight = $weighing->slaughterProcess
                    ? $weighing->slaughterProcess->proportional_live_weight_kg
                    : (float) ($purchase->weighingInspection->reweighed_kg ?? $purchase->total_weight_kg);
                $totalOutputKg = round($validOutputs->sum(fn ($r) => (float) $r['weight_kg']), 2);
                $yieldPercent = $baseWeight > 0 ? round(($totalOutputKg / $baseWeight) * 100, 2) : 0;
                $wasteWeightKg = max(0, round($baseWeight - $totalOutputKg, 2));

                $weighing->update([
                    'weighed_at' => $validated['weighed_at'],
                    'storage_location_id' => $mainLocationId,
                    'weighed_by' => $validated['weighed_by'],
                    'notes' => $validated['notes'] ?? null,
                    'total_output_kg' => $totalOutputKg,
                    'yield_percent' => $yieldPercent,
                    'waste_weight_kg' => $wasteWeightKg,
                ]);

                // Simpan rincian baru & sinkronisasi stok gudang
                foreach ($validOutputs as $row) {
                    $locId = !empty($row['storage_location_id']) ? $row['storage_location_id'] : $mainLocationId;
                    $qty = (float) $row['weight_kg'];

                    ProductionOutput::create([
                        'production_weighing_id' => $weighing->id,
                        'product_id' => $row['product_id'],
                        'storage_location_id' => $locId,
                        'weight_kg' => $qty,
                    ]);

                    $stock = Stock::firstOrCreate(
                        ['product_id' => $row['product_id'], 'storage_location_id' => $locId],
                        ['quantity_kg' => 0, 'min_stock_kg' => 25]
                    );
                    $stock->increment('quantity_kg', $qty);

                    StockMovement::create([
                        'product_id' => $row['product_id'],
                        'storage_location_id' => $locId,
                        'type' => 'masuk',
                        'quantity_kg' => $qty,
                        'reference_type' => 'ProductionWeighing',
                        'reference_id' => $weighing->id,
                        'notes' => 'Otomatis dari produksi batch ' . $purchase->batch_code . ' (diperbarui)',
                        'moved_at' => $validated['weighed_at'],
                    ]);
                }
            });

            return $this->respondOk($request, 'Hasil produksi berhasil diperbarui dan stok gudang telah disinkronkan otomatis.');
        }

        $weighing->update([
            'weighed_at' => $validated['weighed_at'],
            'weighed_by' => $validated['weighed_by'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return $this->respondOk($request, 'Data hasil produksi berhasil diperbarui.');
    }

    public function destroy(Request $request, ProductionWeighing $weighing)
    {
        DB::transaction(function () use ($weighing) {
            $weighing->load('outputs', 'purchase');
            foreach ($weighing->outputs as $out) {
                $stock = Stock::where('product_id', $out->product_id)
                    ->where('storage_location_id', $out->storage_location_id)
                    ->first();
                if ($stock) {
                    $stock->decrement('quantity_kg', min((float) $stock->quantity_kg, (float) $out->weight_kg));
                }
            }
            $purchase = $weighing->purchase;
            $weighing->delete();
            $purchase?->syncProductionStatus();
        });

        return $this->respondOk($request, 'Data hasil produksi dihapus dan stok telah disesuaikan kembali.');
    }
}
