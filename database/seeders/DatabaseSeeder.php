<?php

namespace Database\Seeders;

use App\Models\CleaningProcessing;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\LiveBirdPurchase;
use App\Models\OperationalCost;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductionOutput;
use App\Models\ProductionWeighing;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SlaughterProcess;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WeighingInspection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Default Users
        User::firstOrCreate(
            ['email' => 'admin@rpa.test'],
            [
                'name' => 'Admin RPA Nusantara',
                'role' => 'admin',
                'password' => Hash::make('password'),
            ]
        );
        User::firstOrCreate(
            ['email' => 'operator@rpa.test'],
            [
                'name' => 'Operator Produksi',
                'role' => 'operator',
                'password' => Hash::make('password'),
            ]
        );
        User::firstOrCreate(
            ['email' => 'kasir@rpa.test'],
            [
                'name' => 'Kasir RPA',
                'role' => 'kasir',
                'password' => Hash::make('password'),
            ]
        );

        // Master Suppliers
        $sup1 = Supplier::create([
            'code' => 'SUP-001',
            'name' => 'Peternakan Makmur Unggas',
            'phone' => '0812-3456-7801',
            'address' => 'Jl. Raya Cianjur KM 12, Jawa Barat',
            'notes' => 'Suplier broiler kualitas grade A, pengiriman pagi.',
        ]);
        $sup2 = Supplier::create([
            'code' => 'SUP-002',
            'name' => 'CV Berkah Broiler',
            'phone' => '0813-9876-5402',
            'address' => 'Kec. Parung, Kab. Bogor',
            'notes' => 'Kapasitas pasokan hingga 2.000 ekor/hari.',
        ]);
        $sup3 = Supplier::create([
            'code' => 'SUP-003',
            'name' => 'Farm Jaya Abadi',
            'phone' => '0857-2233-4403',
            'address' => 'Subang, Jawa Barat',
            'notes' => 'Spesialis ayam ukuran sedang 1,5 - 1,8 kg.',
        ]);

        // Master Customers
        $cust1 = Customer::create([
            'code' => 'CUST-001',
            'name' => 'Restoran Ayam Bakar Nusantara',
            'type' => 'restoran',
            'phone' => '0811-2233-1001',
            'address' => 'Jl. Sudirman No. 45, Jakarta Selatan',
        ]);
        $cust2 = Customer::create([
            'code' => 'CUST-002',
            'name' => 'Kios Segar Pasar Induk',
            'type' => 'pasar',
            'phone' => '0812-5566-1002',
            'address' => 'Blok C No. 18, Pasar Induk Kramat Jati',
        ]);
        $cust3 = Customer::create([
            'code' => 'CUST-003',
            'name' => 'Katering Sari Rasa',
            'type' => 'katering',
            'phone' => '0819-7788-1003',
            'address' => 'Jl. Ahmad Yani No. 88, Bekasi',
        ]);
        $cust4 = Customer::create([
            'code' => 'CUST-004',
            'name' => 'PT Distributor Pangan Mandiri',
            'type' => 'distributor',
            'phone' => '021-8890-1004',
            'address' => 'Kawasan Industri Cikarang',
        ]);

        // Master Storage Locations
        $chiller = StorageLocation::create([
            'code' => 'LOC-CH1',
            'name' => 'Chiller Utama 1',
            'type' => 'chiller',
            'temperature_c' => 2.0,
            'capacity_kg' => 1500,
            'notes' => 'Penyimpanan karkas segar siap kirim.',
        ]);
        $coldStorage = StorageLocation::create([
            'code' => 'LOC-CS1',
            'name' => 'Cold Storage A',
            'type' => 'cold_storage',
            'temperature_c' => -18.0,
            'capacity_kg' => 3000,
            'notes' => 'Penyimpanan beku jangka menengah.',
        ]);
        $freezer = StorageLocation::create([
            'code' => 'LOC-FR1',
            'name' => 'Freezer Produk Sampingan',
            'type' => 'freezer',
            'temperature_c' => -20.0,
            'capacity_kg' => 1000,
            'notes' => 'Khusus jeroan, kepala, kaki, dan tulang.',
        ]);

        // Master Products
        $pKarkas = Product::create(['code' => 'PRD-001', 'name' => 'Ayam Karkas Utuh', 'category' => 'karkas', 'default_price' => 36000]);
        $pDada = Product::create(['code' => 'PRD-002', 'name' => 'Dada Fillet Tanpa Tulang', 'category' => 'potongan', 'default_price' => 52000]);
        $pPaha = Product::create(['code' => 'PRD-003', 'name' => 'Paha Utuh / Drumstick', 'category' => 'potongan', 'default_price' => 42000]);
        $pSayap = Product::create(['code' => 'PRD-004', 'name' => 'Sayap Ayam (Wings)', 'category' => 'potongan', 'default_price' => 38000]);
        $pJeroan = Product::create(['code' => 'PRD-005', 'name' => 'Jeroan (Ati & Ampela)', 'category' => 'jeroan', 'default_price' => 24000]);
        $pKepala = Product::create(['code' => 'PRD-006', 'name' => 'Kepala Ayam Bersih', 'category' => 'kepala_kaki', 'default_price' => 15000]);
        $pKaki = Product::create(['code' => 'PRD-007', 'name' => 'Kaki / Ceker Ayam', 'category' => 'kepala_kaki', 'default_price' => 22000]);
        $pSampingan = Product::create(['code' => 'PRD-008', 'name' => 'Produk Sampingan (Kulit & Tulang)', 'category' => 'sampingan', 'default_price' => 12000]);

        // === BATCH 1: Selesai seluruh alur 1-5 (Masuk Stok) ===
        $b1 = LiveBirdPurchase::create([
            'batch_code' => 'RPA-' . now()->subDays(3)->format('Ymd') . '-001',
            'purchase_date' => now()->subDays(3),
            'supplier_id' => $sup1->id,
            'bird_count' => 500,
            'total_weight_kg' => 925.00,
            'price_per_kg' => 22500,
            'total_cost' => 925.00 * 22500,
            'chicken_condition' => 'sehat',
            'doa_count' => 2,
            'status' => 'selesai_produksi',
            'notes' => 'Pengiriman pagi lancar, ayam aktif.',
        ]);
        WeighingInspection::create([
            'live_bird_purchase_id' => $b1->id,
            'inspected_at' => now()->subDays(3)->setTime(6, 30),
            'initial_weight_kg' => 925.00,
            'reweighed_kg' => 908.50,
            'shrinkage_kg' => 16.50,
            'shrinkage_percent' => 1.78,
            'healthy_bird_count' => 496,
            'rejected_bird_count' => 4,
            'health_status' => 'layak',
            'inspector_name' => 'drh. Budi Santoso',
            'notes' => 'Susut perjalanan normal di bawah 2%.',
        ]);
        SlaughterProcess::create([
            'live_bird_purchase_id' => $b1->id,
            'slaughter_date' => now()->subDays(3)->setTime(7, 15),
            'slaughtered_count' => 496,
            'failed_count' => 0,
            'slaughterer_name' => 'Ust. Ahmad Fauzi (Juleha)',
            'halal_verified' => true,
            'estimated_yield_kg' => 690.00,
            'notes' => 'Proses pemotongan sesuai standar halal & higienis.',
        ]);
        CleaningProcessing::create([
            'live_bird_purchase_id' => $b1->id,
            'processed_at' => now()->subDays(3)->setTime(9, 00),
            'feather_plucking_done' => true,
            'evisceration_done' => true,
            'washing_done' => true,
            'cutting_separation_done' => true,
            'water_temp_c' => 58.5,
            'hygiene_grade' => 'A',
            'operator_name' => 'Tim Produksi Shift A',
            'notes' => 'Pencabutan bulu bersih, pencucian 3 tahap selesai.',
        ]);
        $pw1 = ProductionWeighing::create([
            'live_bird_purchase_id' => $b1->id,
            'weighed_at' => now()->subDays(3)->setTime(10, 45),
            'total_output_kg' => 708.50,
            'yield_percent' => 77.99,
            'waste_weight_kg' => 200.00,
            'storage_location_id' => $chiller->id,
            'weighed_by' => 'Rina Kartika',
            'notes' => 'Rendemen sangat baik (78%).',
        ]);
        $b1Outputs = [
            [$pKarkas, $chiller, 360.00],
            [$pDada, $chiller, 115.00],
            [$pPaha, $chiller, 95.00],
            [$pSayap, $chiller, 42.50],
            [$pJeroan, $freezer, 38.00],
            [$pKepala, $freezer, 22.00],
            [$pKaki, $freezer, 24.00],
            [$pSampingan, $freezer, 12.00],
        ];
        foreach ($b1Outputs as [$prod, $loc, $qty]) {
            ProductionOutput::create([
                'production_weighing_id' => $pw1->id,
                'product_id' => $prod->id,
                'storage_location_id' => $loc->id,
                'weight_kg' => $qty,
            ]);
            $stock = Stock::firstOrCreate(
                ['product_id' => $prod->id, 'storage_location_id' => $loc->id],
                ['quantity_kg' => 0, 'min_stock_kg' => 25]
            );
            $stock->increment('quantity_kg', $qty);
            StockMovement::create([
                'product_id' => $prod->id,
                'storage_location_id' => $loc->id,
                'type' => 'masuk',
                'quantity_kg' => $qty,
                'reference_type' => 'ProductionWeighing',
                'reference_id' => $pw1->id,
                'notes' => 'Hasil produksi batch ' . $b1->batch_code,
                'moved_at' => $pw1->weighed_at,
            ]);
        }

        // === BATCH 2: Selesai seluruh alur 1-5 (Masuk Stok) ===
        $b2 = LiveBirdPurchase::create([
            'batch_code' => 'RPA-' . now()->subDays(1)->format('Ymd') . '-001',
            'purchase_date' => now()->subDays(1),
            'supplier_id' => $sup2->id,
            'bird_count' => 400,
            'total_weight_kg' => 740.00,
            'price_per_kg' => 23000,
            'total_cost' => 740.00 * 23000,
            'chicken_condition' => 'sehat',
            'doa_count' => 1,
            'status' => 'selesai_produksi',
            'notes' => 'Ukuran ayam seragam.',
        ]);
        WeighingInspection::create([
            'live_bird_purchase_id' => $b2->id,
            'inspected_at' => now()->subDays(1)->setTime(6, 15),
            'initial_weight_kg' => 740.00,
            'reweighed_kg' => 728.00,
            'shrinkage_kg' => 12.00,
            'shrinkage_percent' => 1.62,
            'healthy_bird_count' => 399,
            'rejected_bird_count' => 1,
            'health_status' => 'layak',
            'inspector_name' => 'drh. Budi Santoso',
        ]);
        SlaughterProcess::create([
            'live_bird_purchase_id' => $b2->id,
            'slaughter_date' => now()->subDays(1)->setTime(7, 00),
            'slaughtered_count' => 399,
            'failed_count' => 0,
            'slaughterer_name' => 'Ust. Hendra Wijaya (Juleha)',
            'halal_verified' => true,
            'estimated_yield_kg' => 560.00,
        ]);
        CleaningProcessing::create([
            'live_bird_purchase_id' => $b2->id,
            'processed_at' => now()->subDays(1)->setTime(8, 45),
            'feather_plucking_done' => true,
            'evisceration_done' => true,
            'washing_done' => true,
            'cutting_separation_done' => true,
            'water_temp_c' => 59.0,
            'hygiene_grade' => 'A',
            'operator_name' => 'Tim Produksi Shift B',
        ]);
        $pw2 = ProductionWeighing::create([
            'live_bird_purchase_id' => $b2->id,
            'weighed_at' => now()->subDays(1)->setTime(10, 20),
            'total_output_kg' => 564.00,
            'yield_percent' => 77.47,
            'waste_weight_kg' => 164.00,
            'storage_location_id' => $coldStorage->id,
            'weighed_by' => 'Rina Kartika',
        ]);
        $b2Outputs = [
            [$pKarkas, $coldStorage, 290.00],
            [$pDada, $coldStorage, 92.00],
            [$pPaha, $coldStorage, 78.00],
            [$pSayap, $chiller, 34.00],
            [$pJeroan, $freezer, 28.00],
            [$pKepala, $freezer, 17.00],
            [$pKaki, $freezer, 16.00],
            [$pSampingan, $freezer, 9.00],
        ];
        foreach ($b2Outputs as [$prod, $loc, $qty]) {
            ProductionOutput::create([
                'production_weighing_id' => $pw2->id,
                'product_id' => $prod->id,
                'storage_location_id' => $loc->id,
                'weight_kg' => $qty,
            ]);
            $stock = Stock::firstOrCreate(
                ['product_id' => $prod->id, 'storage_location_id' => $loc->id],
                ['quantity_kg' => 0, 'min_stock_kg' => 25]
            );
            $stock->increment('quantity_kg', $qty);
            StockMovement::create([
                'product_id' => $prod->id,
                'storage_location_id' => $loc->id,
                'type' => 'masuk',
                'quantity_kg' => $qty,
                'reference_type' => 'ProductionWeighing',
                'reference_id' => $pw2->id,
                'notes' => 'Hasil produksi batch ' . $b2->batch_code,
                'moved_at' => $pw2->weighed_at,
            ]);
        }

        // === BATCH 3: Sedang di Tahap 4 (Diolah, siap timbang hasil di Tahap 5) ===
        $b3 = LiveBirdPurchase::create([
            'batch_code' => 'RPA-' . now()->format('Ymd') . '-001',
            'purchase_date' => now(),
            'supplier_id' => $sup3->id,
            'bird_count' => 350,
            'total_weight_kg' => 612.50,
            'price_per_kg' => 22800,
            'total_cost' => 612.50 * 22800,
            'chicken_condition' => 'sehat',
            'doa_count' => 0,
            'status' => 'diolah',
            'notes' => 'Batch pagi hari ini.',
        ]);
        WeighingInspection::create([
            'live_bird_purchase_id' => $b3->id,
            'inspected_at' => now()->setTime(6, 0),
            'initial_weight_kg' => 612.50,
            'reweighed_kg' => 604.00,
            'shrinkage_kg' => 8.50,
            'shrinkage_percent' => 1.39,
            'healthy_bird_count' => 350,
            'rejected_bird_count' => 0,
            'health_status' => 'layak',
            'inspector_name' => 'drh. Budi Santoso',
        ]);
        SlaughterProcess::create([
            'live_bird_purchase_id' => $b3->id,
            'slaughter_date' => now()->setTime(7, 0),
            'slaughtered_count' => 350,
            'failed_count' => 0,
            'slaughterer_name' => 'Ust. Ahmad Fauzi (Juleha)',
            'halal_verified' => true,
            'estimated_yield_kg' => 465.00,
        ]);
        CleaningProcessing::create([
            'live_bird_purchase_id' => $b3->id,
            'processed_at' => now()->setTime(8, 30),
            'feather_plucking_done' => true,
            'evisceration_done' => true,
            'washing_done' => true,
            'cutting_separation_done' => true,
            'water_temp_c' => 58.0,
            'hygiene_grade' => 'A',
            'operator_name' => 'Tim Produksi Shift A',
        ]);

        // === BATCH 4: Baru diterima hari ini (Tahap 1, menunggu Tahap 2) ===
        LiveBirdPurchase::create([
            'batch_code' => 'RPA-' . now()->format('Ymd') . '-002',
            'purchase_date' => now(),
            'supplier_id' => $sup1->id,
            'bird_count' => 300,
            'total_weight_kg' => 540.00,
            'price_per_kg' => 22500,
            'total_cost' => 540.00 * 22500,
            'chicken_condition' => 'sehat',
            'doa_count' => 1,
            'status' => 'diterima',
            'notes' => 'Menunggu penimbangan ulang dan pemeriksaan kesehatan.',
        ]);

        // === PENJUALAN & PENGIRIMAN (Tahap 7) ===
        $this->seedSale($cust1, 'SO-' . now()->subDays(2)->format('Ymd') . '-001', now()->subDays(2), [
            [$pKarkas, $chiller, 180.00, 36500],
            [$pDada, $chiller, 65.00, 52000],
            [$pSayap, $chiller, 25.00, 38000],
        ], 'lunas', 'transfer', 'diterima', 'Dedi Supriyadi', 'B 9124 KXA');

        $this->seedSale($cust2, 'SO-' . now()->subDays(1)->format('Ymd') . '-002', now()->subDays(1), [
            [$pKarkas, $chiller, 150.00, 35500],
            [$pPaha, $chiller, 70.00, 41500],
            [$pJeroan, $freezer, 30.00, 24000],
            [$pKaki, $freezer, 20.00, 22000],
        ], 'lunas', 'tunai', 'dikirim', 'Agus Pratama', 'B 9442 TXB');

        $this->seedSale($cust3, 'SO-' . now()->format('Ymd') . '-003', now(), [
            [$pKarkas, $coldStorage, 120.00, 36000],
            [$pDada, $coldStorage, 45.00, 52500],
            [$pPaha, $coldStorage, 40.00, 42000],
        ], 'dp', 'transfer', 'disiapkan', 'Dedi Supriyadi', 'B 9124 KXA');

        // === BIAYA PRODUKSI / OPERASIONAL (Tahap 8) ===
        OperationalCost::create([
            'cost_date' => now()->subDays(3),
            'category' => 'tenaga_kerja',
            'description' => 'Upah harian tim pemotongan & pengolahan (8 orang)',
            'amount' => 1600000,
            'live_bird_purchase_id' => $b1->id,
        ]);
        OperationalCost::create([
            'cost_date' => now()->subDays(2),
            'category' => 'es_pendingin',
            'description' => 'Es balok & operasional chiller cold storage',
            'amount' => 650000,
            'live_bird_purchase_id' => $b1->id,
        ]);
        OperationalCost::create([
            'cost_date' => now()->subDays(1),
            'category' => 'kemasan',
            'description' => 'Plastik vacuum, krat, dan label halal',
            'amount' => 480000,
            'live_bird_purchase_id' => $b2->id,
        ]);
        OperationalCost::create([
            'cost_date' => now()->subDays(1),
            'category' => 'listrik_air',
            'description' => 'Token listrik mesin plucker & pompa sanitasi',
            'amount' => 850000,
        ]);
        OperationalCost::create([
            'cost_date' => now(),
            'category' => 'transportasi',
            'description' => 'BBM mobil box pendingin pengiriman pelanggan',
            'amount' => 520000,
        ]);
    }

    private function seedSale(
        Customer $customer,
        string $orderNumber,
        $date,
        array $items,
        string $paymentStatus,
        string $paymentMethod,
        string $deliveryStatus,
        string $driver,
        string $vehicle
    ): void {
        $totalWeight = 0;
        $subtotal = 0;
        foreach ($items as [$prod, $loc, $qty, $price]) {
            $totalWeight += $qty;
            $subtotal += $qty * $price;
        }

        $paidAmount = match ($paymentStatus) {
            'lunas' => $subtotal,
            'dp' => round($subtotal * 0.5, -3),
            default => 0,
        };

        $order = SalesOrder::create([
            'order_number' => $orderNumber,
            'order_date' => $date,
            'customer_id' => $customer->id,
            'total_weight_kg' => $totalWeight,
            'subtotal' => $subtotal,
            'discount' => 0,
            'total_amount' => $subtotal,
            'payment_status' => $paymentStatus,
            'paid_amount' => $paidAmount,
            'payment_method' => $paymentMethod,
        ]);

        foreach ($items as [$prod, $loc, $qty, $price]) {
            SalesOrderItem::create([
                'sales_order_id' => $order->id,
                'product_id' => $prod->id,
                'storage_location_id' => $loc->id,
                'weight_kg' => $qty,
                'price_per_kg' => $price,
                'subtotal' => $qty * $price,
            ]);

            $stock = Stock::where('product_id', $prod->id)
                ->where('storage_location_id', $loc->id)
                ->first();
            if ($stock) {
                $stock->decrement('quantity_kg', min($stock->quantity_kg, $qty));
            }

            StockMovement::create([
                'product_id' => $prod->id,
                'storage_location_id' => $loc->id,
                'type' => 'keluar',
                'quantity_kg' => $qty,
                'reference_type' => 'SalesOrder',
                'reference_id' => $order->id,
                'notes' => 'Penjualan ' . $orderNumber . ' (' . $customer->name . ')',
                'moved_at' => $date,
            ]);
        }

        Delivery::create([
            'sales_order_id' => $order->id,
            'delivery_number' => str_replace('SO-', 'SJ-', $orderNumber),
            'delivery_date' => $date,
            'driver_name' => $driver,
            'vehicle_number' => $vehicle,
            'delivery_address' => $customer->address,
            'status' => $deliveryStatus,
            'notes' => 'Pengiriman menggunakan box berpendingin.',
        ]);

        if ($paidAmount > 0) {
            PaymentTransaction::create([
                'sales_order_id' => $order->id,
                'payment_date' => $date,
                'amount' => $paidAmount,
                'method' => $paymentMethod === 'tempo' ? 'transfer' : $paymentMethod,
                'reference_no' => 'PAY-' . str_replace('SO-', '', $orderNumber),
                'received_by' => 'Kasir RPA',
                'notes' => $paymentStatus === 'lunas' ? 'Pelunasan pesanan' : 'Pembayaran uang muka (DP)',
            ]);
        }
    }
}
