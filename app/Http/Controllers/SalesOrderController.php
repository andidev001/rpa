<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesOrderController extends Controller
{
    public function index()
    {
        $orders = SalesOrder::with(['customer', 'items.product', 'delivery'])
            ->latest('order_date')
            ->latest('id')
            ->get();

        $customers = Customer::orderBy('name')->get();
        $products = Product::orderBy('name')->get();
        $locations = StorageLocation::orderBy('name')->get();
        $availableStocks = Stock::with(['product', 'storageLocation'])
            ->where('quantity_kg', '>', 0)
            ->get();

        $todayPrefix = 'SO-' . now()->format('Ymd') . '-';
        $nextNum = SalesOrder::where('order_number', 'like', $todayPrefix . '%')->count() + 1;
        $suggestedOrderNumber = $todayPrefix . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);

        return view('stages.sales.index', compact(
            'orders',
            'customers',
            'products',
            'locations',
            'availableStocks',
            'suggestedOrderNumber'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_number' => 'required|string|max:50|unique:sales_orders,order_number',
            'order_date' => 'required|date',
            'customer_mode' => 'nullable|in:existing,eceran,new',
            'customer_id' => 'nullable|exists:customers,id',
            'new_customer_name' => 'nullable|string|max:120',
            'new_customer_type' => 'nullable|in:pasar,restoran,katering,distributor,retail',
            'new_customer_phone' => 'nullable|string|max:30',
            'new_customer_address' => 'nullable|string',
            'discount' => 'nullable|numeric|min:0',
            'payment_status' => 'required|in:belum_bayar,dp,lunas',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:tunai,transfer,tempo',
            'driver_name' => 'nullable|string|max:100',
            'vehicle_number' => 'nullable|string|max:30',
            'delivery_date' => 'required|date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.storage_location_id' => 'required|exists:storage_locations,id',
            'items.*.weight_kg' => 'required|numeric|min:0.1',
            'items.*.price_per_kg' => 'required|numeric|min:0',
        ]);

        $mode = $validated['customer_mode'] ?? 'existing';
        if ($mode === 'existing' && empty($validated['customer_id'])) {
            return response()->json(['message' => 'Pilih pelanggan terlebih dahulu, atau gunakan mode Eceran / Pelanggan Baru.'], 422);
        }
        if ($mode === 'new' && empty($validated['new_customer_name'])) {
            return response()->json(['message' => 'Nama pelanggan baru wajib diisi.'], 422);
        }

        // Sesuai flowchart: Decision Gate "Stok Tersedia?" -> jika Tidak, tolak & arahkan ke Update Stok Gudang
        $stockErrors = [];
        foreach ($validated['items'] as $idx => $item) {
            $stock = Stock::with(['product', 'storageLocation'])
                ->where('product_id', $item['product_id'])
                ->where('storage_location_id', $item['storage_location_id'])
                ->first();

            $available = (float) ($stock->quantity_kg ?? 0);
            $requested = (float) $item['weight_kg'];

            if ($available < $requested) {
                $prodName = $stock?->product?->name ?? Product::find($item['product_id'])?->name ?? 'Produk';
                $locName = $stock?->storageLocation?->name ?? StorageLocation::find($item['storage_location_id'])?->name ?? 'Lokasi';
                $stockErrors["items.{$idx}.weight_kg"] = "Stok {$prodName} di {$locName} tidak mencukupi (tersedia {$available} kg, diminta {$requested} kg). Silakan update stok gudang terlebih dahulu.";
            }
        }

        if (!empty($stockErrors)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Stok gudang tidak mencukupi.',
                    'errors' => $stockErrors,
                ], 422);
            }

            return back()->withInput()->withErrors($stockErrors);
        }

        DB::transaction(function () use ($validated, $mode) {
            if ($mode === 'eceran') {
                $customer = Customer::firstOrCreate(
                    ['code' => 'CUST-UMUM'],
                    [
                        'name' => 'Pembeli Eceran / Umum',
                        'type' => 'retail',
                        'phone' => '-',
                        'address' => 'Pembelian Langsung / Eceran di RPA',
                    ]
                );
            } elseif ($mode === 'new') {
                $customer = Customer::create([
                    'code' => 'CUST-' . str_pad((string) (Customer::max('id') + 1), 3, '0', STR_PAD_LEFT),
                    'name' => $validated['new_customer_name'],
                    'type' => $validated['new_customer_type'] ?? 'retail',
                    'phone' => $validated['new_customer_phone'] ?? null,
                    'address' => $validated['new_customer_address'] ?? null,
                ]);
            } else {
                $customer = Customer::findOrFail($validated['customer_id']);
            }
            $totalWeight = 0;
            $subtotal = 0;

            foreach ($validated['items'] as $item) {
                $totalWeight += (float) $item['weight_kg'];
                $subtotal += (float) $item['weight_kg'] * (float) $item['price_per_kg'];
            }

            $discount = (float) ($validated['discount'] ?? 0);
            $totalAmount = max(0, $subtotal - $discount);
            $paidAmount = $validated['payment_status'] === 'lunas'
                ? $totalAmount
                : (float) ($validated['paid_amount'] ?? 0);

            $order = SalesOrder::create([
                'order_number' => $validated['order_number'],
                'order_date' => $validated['order_date'],
                'customer_id' => $customer->id,
                'total_weight_kg' => round($totalWeight, 2),
                'subtotal' => round($subtotal, 2),
                'discount' => round($discount, 2),
                'total_amount' => round($totalAmount, 2),
                'payment_status' => $validated['payment_status'],
                'paid_amount' => round($paidAmount, 2),
                'payment_method' => $validated['payment_method'],
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $qty = (float) $item['weight_kg'];
                $price = (float) $item['price_per_kg'];

                SalesOrderItem::create([
                    'sales_order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'storage_location_id' => $item['storage_location_id'],
                    'weight_kg' => $qty,
                    'price_per_kg' => $price,
                    'subtotal' => round($qty * $price, 2),
                ]);

                $stock = Stock::firstOrCreate(
                    ['product_id' => $item['product_id'], 'storage_location_id' => $item['storage_location_id']],
                    ['quantity_kg' => 0, 'min_stock_kg' => 25]
                );
                $stock->decrement('quantity_kg', min((float) $stock->quantity_kg, $qty));

                StockMovement::create([
                    'product_id' => $item['product_id'],
                    'storage_location_id' => $item['storage_location_id'],
                    'type' => 'keluar',
                    'quantity_kg' => $qty,
                    'reference_type' => 'SalesOrder',
                    'reference_id' => $order->id,
                    'notes' => 'Penjualan ' . $order->order_number . ' - ' . $customer->name,
                    'moved_at' => now(),
                ]);
            }

            Delivery::create([
                'sales_order_id' => $order->id,
                'delivery_number' => str_replace('SO-', 'SJ-', $order->order_number),
                'delivery_date' => $validated['delivery_date'],
                'driver_name' => !empty($validated['driver_name']) ? $validated['driver_name'] : 'Ambil di Tempat',
                'vehicle_number' => !empty($validated['vehicle_number']) ? $validated['vehicle_number'] : '-',
                'delivery_address' => $customer->address ?? 'Ambil di Tempat',
                'status' => $mode === 'eceran' ? 'diterima' : 'disiapkan',
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        return $this->respondOk($request, 'Pesanan penjualan & surat jalan ' . $validated['order_number'] . ' berhasil dibuat, stok otomatis terpotong.', 'sales.index');
    }

    public function updateStatus(Request $request, SalesOrder $sale)
    {
        $validated = $request->validate([
            'payment_status' => 'nullable|in:belum_bayar,dp,lunas',
            'delivery_status' => 'nullable|in:disiapkan,dikirim,diterima',
        ]);

        if (!empty($validated['payment_status'])) {
            $sale->update([
                'payment_status' => $validated['payment_status'],
                'paid_amount' => $validated['payment_status'] === 'lunas' ? $sale->total_amount : $sale->paid_amount,
            ]);
        }

        if (!empty($validated['delivery_status']) && $sale->delivery) {
            $sale->delivery->update(['status' => $validated['delivery_status']]);
        }

        return $this->respondOk($request, 'Status pesanan ' . $sale->order_number . ' diperbarui.');
    }

    public function update(Request $request, SalesOrder $sale)
    {
        $validated = $request->validate([
            'order_date' => 'required|date',
            'discount' => 'nullable|numeric|min:0',
            'payment_status' => 'required|in:belum_bayar,dp,lunas',
            'payment_method' => 'required|in:tunai,transfer,tempo',
            'notes' => 'nullable|string',
        ]);

        $discount = (float) ($validated['discount'] ?? 0);
        $totalAmount = max(0, (float) $sale->subtotal - $discount);
        $paidAmount = $validated['payment_status'] === 'lunas'
            ? $totalAmount
            : ($validated['payment_status'] === 'belum_bayar' ? 0 : min((float) $sale->paid_amount, $totalAmount));

        $sale->update([
            'order_date' => $validated['order_date'],
            'discount' => $discount,
            'total_amount' => $totalAmount,
            'payment_status' => $validated['payment_status'],
            'paid_amount' => $paidAmount,
            'payment_method' => $validated['payment_method'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return $this->respondOk($request, 'Pesanan ' . $sale->order_number . ' berhasil diperbarui.');
    }

    public function destroy(Request $request, SalesOrder $sale)
    {
        DB::transaction(function () use ($sale) {
            $sale->load('items');
            foreach ($sale->items as $item) {
                $stock = Stock::firstOrCreate(
                    ['product_id' => $item->product_id, 'storage_location_id' => $item->storage_location_id],
                    ['quantity_kg' => 0, 'min_stock_kg' => 25]
                );
                $stock->increment('quantity_kg', (float) $item->weight_kg);
            }
            $sale->delete();
        });

        return $this->respondOk($request, 'Pesanan penjualan berhasil dihapus dan stok telah dikembalikan.');
    }

    public function deliveryNote(SalesOrder $sale)
    {
        $sale->load(['customer', 'items.product', 'items.storageLocation', 'delivery']);

        return view('stages.sales.delivery_note', compact('sale'));
    }
}
