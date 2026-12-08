<?php

namespace App\Http\Controllers;

use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesReturn;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesReturnController extends Controller
{
    public function index()
    {
        $nextNumber = 'RET-' . now()->format('Ymd') . '-' . str_pad((string) (SalesReturn::whereDate('created_at', today())->count() + 1), 3, '0', STR_PAD_LEFT);

        $salesOrders = SalesOrder::with(['customer', 'items.product', 'items.storageLocation', 'returns'])
            ->latest('order_date')
            ->latest('id')
            ->take(100)
            ->get();

        // Map item list per sales order untuk form modal dinamis
        $orderItemsMap = [];
        foreach ($salesOrders as $order) {
            $returnedByProductLoc = $order->returns
                ->groupBy(fn ($r) => $r->product_id . ':' . $r->storage_location_id)
                ->map(fn ($grp) => (float) $grp->sum('weight_kg'));

            $orderItemsMap[$order->id] = [
                'order_number' => $order->order_number,
                'customer_name' => $order->customer->name ?? '-',
                'payment_status' => $order->payment_status,
                'remaining_amount' => (float) $order->remaining_amount,
                'items' => $order->items->map(function ($item) use ($returnedByProductLoc) {
                    $key = $item->product_id . ':' . $item->storage_location_id;
                    $alreadyReturned = (float) ($returnedByProductLoc[$key] ?? 0);
                    $maxReturnable = max(0, round((float) $item->weight_kg - $alreadyReturned, 2));

                    return [
                        'id' => $item->id,
                        'product_name' => $item->product->name ?? '-',
                        'location_name' => $item->storageLocation->name ?? '-',
                        'sold_weight_kg' => (float) $item->weight_kg,
                        'already_returned_kg' => $alreadyReturned,
                        'max_returnable_kg' => $maxReturnable,
                        'price_per_kg' => (float) $item->price_per_kg,
                    ];
                })->values()->all(),
            ];
        }

        $totalReturns = SalesReturn::count();
        $totalWeightKg = (float) SalesReturn::sum('weight_kg');
        $totalRefundAmount = (float) SalesReturn::where('resolution', 'refund')->sum('total_amount');
        $totalBillCutAmount = (float) SalesReturn::where('resolution', 'potong_tagihan')->sum('total_amount');

        return view('modules.returns.index', compact(
            'nextNumber',
            'salesOrders',
            'orderItemsMap',
            'totalReturns',
            'totalWeightKg',
            'totalRefundAmount',
            'totalBillCutAmount'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'return_number' => 'required|string|max:50|unique:sales_returns,return_number',
            'return_date' => 'required|date',
            'sales_order_id' => 'required|exists:sales_orders,id',
            'sales_order_item_id' => 'required|exists:sales_order_items,id',
            'weight_kg' => 'required|numeric|min:0.1',
            'condition' => 'required|in:layak_jual,rusak',
            'resolution' => 'required|in:potong_tagihan,refund,tukar_barang',
            'refund_method' => 'nullable|in:tunai,transfer,qris',
            'reason' => 'nullable|string|max:160',
            'notes' => 'nullable|string',
        ]);

        $order = SalesOrder::with('customer')->findOrFail($validated['sales_order_id']);
        $item = SalesOrderItem::with(['product', 'storageLocation'])
            ->where('id', $validated['sales_order_item_id'])
            ->where('sales_order_id', $order->id)
            ->firstOrFail();

        $alreadyReturned = (float) SalesReturn::where('sales_order_id', $order->id)
            ->where('product_id', $item->product_id)
            ->where('storage_location_id', $item->storage_location_id)
            ->sum('weight_kg');

        $maxReturnable = round((float) $item->weight_kg - $alreadyReturned, 2);
        $returnWeight = (float) $validated['weight_kg'];

        if ($returnWeight > $maxReturnable + 0.001) {
            throw ValidationException::withMessages([
                'weight_kg' => 'Berat retur (' . number_format($returnWeight, 1) . ' kg) melebihi sisa berat yang bisa diretur (' . number_format(max(0, $maxReturnable), 1) . ' kg).',
            ]);
        }

        // Validasi stok gudang jika Tukar Barang Baru untuk produk rusak
        if ($validated['resolution'] === 'tukar_barang' && $validated['condition'] === 'rusak') {
            $availableStock = (float) (Stock::where('product_id', $item->product_id)
                ->where('storage_location_id', $item->storage_location_id)
                ->value('quantity_kg') ?? 0);

            if ($availableStock < $returnWeight) {
                throw ValidationException::withMessages([
                    'weight_kg' => 'Stok pengganti untuk ' . $item->product->name . ' di ' . $item->storageLocation->name . ' tidak mencukupi (tersedia ' . number_format($availableStock, 1) . ' kg).',
                ]);
            }
        }

        $pricePerKg = (float) $item->price_per_kg;
        $totalAmount = round($returnWeight * $pricePerKg, 2);

        DB::transaction(function () use ($validated, $order, $item, $returnWeight, $pricePerKg, $totalAmount) {
            $salesReturn = SalesReturn::create([
                'return_number' => $validated['return_number'],
                'return_date' => $validated['return_date'],
                'sales_order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'product_id' => $item->product_id,
                'storage_location_id' => $item->storage_location_id,
                'weight_kg' => $returnWeight,
                'price_per_kg' => $pricePerKg,
                'total_amount' => $totalAmount,
                'condition' => $validated['condition'],
                'resolution' => $validated['resolution'],
                'refund_method' => $validated['resolution'] === 'refund' ? ($validated['refund_method'] ?? 'tunai') : null,
                'reason' => $validated['reason'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->user()->name ?? 'Admin',
            ]);

            // 1. Sinkronisasi Stok Gudang
            if ($validated['resolution'] === 'tukar_barang') {
                if ($validated['condition'] === 'rusak') {
                    // Barang rusak dibuang, stok dikurangi untuk kirim barang pengganti
                    $stock = Stock::firstOrCreate(
                        ['product_id' => $item->product_id, 'storage_location_id' => $item->storage_location_id],
                        ['quantity_kg' => 0, 'min_stock_kg' => 25]
                    );
                    $stock->decrement('quantity_kg', min((float) $stock->quantity_kg, $returnWeight));

                    StockMovement::create([
                        'product_id' => $item->product_id,
                        'storage_location_id' => $item->storage_location_id,
                        'type' => 'keluar',
                        'quantity_kg' => $returnWeight,
                        'reference_type' => 'SalesReturn',
                        'reference_id' => $salesReturn->id,
                        'notes' => 'Pengganti retur ' . $salesReturn->return_number . ' (' . $order->customer->name . ')',
                        'moved_at' => now(),
                    ]);
                }
            } elseif ($validated['condition'] === 'layak_jual') {
                // Barang masih layak jual -> stok otomatis bertambah kembali
                $stock = Stock::firstOrCreate(
                    ['product_id' => $item->product_id, 'storage_location_id' => $item->storage_location_id],
                    ['quantity_kg' => 0, 'min_stock_kg' => 25]
                );
                $stock->increment('quantity_kg', $returnWeight);

                StockMovement::create([
                    'product_id' => $item->product_id,
                    'storage_location_id' => $item->storage_location_id,
                    'type' => 'masuk',
                    'quantity_kg' => $returnWeight,
                    'reference_type' => 'SalesReturn',
                    'reference_id' => $salesReturn->id,
                    'notes' => 'Retur layak jual ' . $salesReturn->return_number . ' (' . $order->customer->name . ')',
                    'moved_at' => now(),
                ]);
            }

            // 2. Sinkronisasi Tagihan / Piutang jika Potong Tagihan
            if ($validated['resolution'] === 'potong_tagihan') {
                $newDiscount = round((float) $order->discount + $totalAmount, 2);
                $newTotal = max(0, round((float) $order->subtotal - $newDiscount, 2));
                $paid = (float) $order->paid_amount;

                $newStatus = $paid >= $newTotal
                    ? 'lunas'
                    : ($paid > 0 ? 'dp' : 'belum_bayar');

                $order->update([
                    'discount' => $newDiscount,
                    'total_amount' => $newTotal,
                    'payment_status' => $newStatus,
                ]);
            }
        });

        return $this->respondOk($request, 'Retur penjualan ' . $validated['return_number'] . ' berhasil dicatat dan stok/tagihan telah disinkronkan.', 'returns.index');
    }

    public function destroy(Request $request, SalesReturn $salesReturn)
    {
        DB::transaction(function () use ($salesReturn) {
            $salesReturn->load('salesOrder');
            $weight = (float) $salesReturn->weight_kg;

            // 1. Kembalikan efek stok
            if ($salesReturn->resolution === 'tukar_barang') {
                if ($salesReturn->condition === 'rusak') {
                    $stock = Stock::firstOrCreate(
                        ['product_id' => $salesReturn->product_id, 'storage_location_id' => $salesReturn->storage_location_id],
                        ['quantity_kg' => 0, 'min_stock_kg' => 25]
                    );
                    $stock->increment('quantity_kg', $weight);
                }
            } elseif ($salesReturn->condition === 'layak_jual') {
                $stock = Stock::where('product_id', $salesReturn->product_id)
                    ->where('storage_location_id', $salesReturn->storage_location_id)
                    ->first();
                if ($stock) {
                    $stock->decrement('quantity_kg', min((float) $stock->quantity_kg, $weight));
                }
            }

            StockMovement::where('reference_type', 'SalesReturn')
                ->where('reference_id', $salesReturn->id)
                ->delete();

            // 2. Kembalikan efek potong tagihan pada pesanan
            if ($salesReturn->resolution === 'potong_tagihan' && $salesReturn->salesOrder) {
                $order = $salesReturn->salesOrder;
                $newDiscount = max(0, round((float) $order->discount - (float) $salesReturn->total_amount, 2));
                $newTotal = max(0, round((float) $order->subtotal - $newDiscount, 2));
                $paid = (float) $order->paid_amount;

                $newStatus = $paid >= $newTotal
                    ? 'lunas'
                    : ($paid > 0 ? 'dp' : 'belum_bayar');

                $order->update([
                    'discount' => $newDiscount,
                    'total_amount' => $newTotal,
                    'payment_status' => $newStatus,
                ]);
            }

            $salesReturn->delete();
        });

        return $this->respondOk($request, 'Data retur penjualan dihapus dan stok/tagihan telah dikembalikan.');
    }
}
