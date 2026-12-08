<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\LiveBirdPurchase;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\Stock;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\User;
use Tests\TestCase;

class RpaEndToEndLifecycleTest extends TestCase
{
    public function test_complete_end_to_end_rpa_lifecycle_without_bugs(): void
    {
        $user = User::where('email', 'admin@rpa.test')->firstOrFail();
        $supplier = Supplier::firstOrFail();
        $customer = Customer::firstOrFail();
        $product = Product::firstOrFail();
        $location = StorageLocation::firstOrFail();

        // 1. Pembelian Ayam Hidup
        $batchCode = 'RPA-E2E-' . now()->format('His');
        $this->actingAs($user)->postJson('/pembelian', [
            'batch_code' => $batchCode,
            'purchase_date' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'bird_count' => 100,
            'total_weight_kg' => 200,
            'price_per_kg' => 22000,
            'chicken_condition' => 'sehat',
            'doa_count' => 0,
        ])->assertStatus(200)->assertJson(['status' => 'ok']);

        $purchase = LiveBirdPurchase::where('batch_code', $batchCode)->firstOrFail();
        $this->assertEquals('diterima', $purchase->status);
        $this->assertEquals(4400000, (float) $purchase->total_cost);

        // 2a. Penerimaan Ayam — Decision Gate "Data Valid? = Tidak (afkir)" -> must NOT advance
        $this->actingAs($user)->postJson('/penimbangan-pemeriksaan', [
            'live_bird_purchase_id' => $purchase->id,
            'inspected_at' => now()->format('Y-m-d H:i:s'),
            'reweighed_kg' => 195,
            'healthy_bird_count' => 0,
            'rejected_bird_count' => 100,
            'health_status' => 'afkir',
            'inspector_name' => 'drh. Tester',
        ])->assertStatus(200);

        $purchase->refresh();
        $this->assertEquals('diterima', $purchase->status);

        // 2b. Edit Pemeriksaan -> "Data Valid? = Ya (layak)" -> advances to diperiksa
        $inspection = $purchase->weighingInspection()->firstOrFail();
        $this->actingAs($user)->putJson("/penimbangan-pemeriksaan/{$inspection->id}", [
            'inspected_at' => now()->format('Y-m-d H:i:s'),
            'reweighed_kg' => 196,
            'healthy_bird_count' => 100,
            'rejected_bird_count' => 0,
            'health_status' => 'layak',
            'inspector_name' => 'drh. Tester',
        ])->assertStatus(200);

        $purchase->refresh();
        $this->assertEquals('diperiksa', $purchase->status);

        // 3. Proses Pemotongan
        $this->actingAs($user)->postJson('/pemotongan', [
            'live_bird_purchase_id' => $purchase->id,
            'slaughter_date' => now()->format('Y-m-d H:i:s'),
            'slaughtered_count' => 100,
            'failed_count' => 0,
            'slaughterer_name' => 'Juleha Test',
            'halal_verified' => 1,
            'estimated_yield_kg' => 150,
        ])->assertStatus(200);

        $purchase->refresh();
        $this->assertEquals('dipotong', $purchase->status);

        // 4. Pembersihan & Pengolahan
        $this->actingAs($user)->postJson('/pembersihan-pengolahan', [
            'live_bird_purchase_id' => $purchase->id,
            'processed_at' => now()->format('Y-m-d H:i:s'),
            'feather_plucking_done' => 1,
            'evisceration_done' => 1,
            'washing_done' => 1,
            'cutting_separation_done' => 1,
            'water_temp_c' => 58.5,
            'hygiene_grade' => 'A',
            'operator_name' => 'Tim Test',
        ])->assertStatus(200);

        $purchase->refresh();
        $this->assertEquals('diolah', $purchase->status);

        // 5 -> 6. Penimbangan Hasil Produksi -> Auto Update Stok Gudang
        $stockBefore = (float) (Stock::where('product_id', $product->id)
            ->where('storage_location_id', $location->id)
            ->value('quantity_kg') ?? 0);

        $this->actingAs($user)->postJson('/penimbangan-produksi', [
            'live_bird_purchase_id' => $purchase->id,
            'weighed_at' => now()->format('Y-m-d H:i:s'),
            'storage_location_id' => $location->id,
            'weighed_by' => 'Petugas Test',
            'outputs' => [
                [
                    'product_id' => $product->id,
                    'storage_location_id' => $location->id,
                    'weight_kg' => 150,
                ],
            ],
        ])->assertStatus(200);

        $purchase->refresh();
        $this->assertEquals('selesai_produksi', $purchase->status);

        $stockAfterProd = (float) Stock::where('product_id', $product->id)
            ->where('storage_location_id', $location->id)
            ->value('quantity_kg');
        $this->assertEquals(round($stockBefore + 150, 2), round($stockAfterProd, 2));

        // 5b. Edit Hasil Produksi (ubah berat 150 -> 145 kg & cek sinkronisasi stok)
        $weighing = \App\Models\ProductionWeighing::where('live_bird_purchase_id', $purchase->id)->firstOrFail();
        $this->actingAs($user)->putJson('/penimbangan-produksi/' . $weighing->id, [
            'weighed_at' => now()->format('Y-m-d H:i:s'),
            'storage_location_id' => $location->id,
            'weighed_by' => 'Petugas Test Edit',
            'notes' => 'Koreksi timbangan',
            'outputs' => [
                [
                    'product_id' => $product->id,
                    'storage_location_id' => $location->id,
                    'weight_kg' => 145,
                ],
            ],
        ])->assertStatus(200);

        $weighing->refresh();
        $this->assertEquals(145.0, (float) $weighing->total_output_kg);
        $stockAfterEdit = (float) Stock::where('product_id', $product->id)
            ->where('storage_location_id', $location->id)
            ->value('quantity_kg');
        $this->assertEquals(round($stockBefore + 145, 2), round($stockAfterEdit, 2));

        // 7. Penjualan & Pengiriman (DP -> Kasir Pelunasan -> Surat Jalan PDF)
        $orderNo = 'SO-E2E-' . now()->format('His');
        $this->actingAs($user)->postJson('/penjualan-pengiriman', [
            'order_number' => $orderNo,
            'order_date' => now()->toDateString(),
            'customer_id' => $customer->id,
            'discount' => 0,
            'payment_status' => 'dp',
            'paid_amount' => 400000,
            'payment_method' => 'transfer',
            'driver_name' => 'Supir E2E',
            'vehicle_number' => 'B 7777 RPA',
            'delivery_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'storage_location_id' => $location->id,
                    'weight_kg' => 25,
                    'price_per_kg' => 36000,
                ],
            ],
        ])->assertStatus(200);

        $order = SalesOrder::where('order_number', $orderNo)->firstOrFail();
        $this->assertEquals(900000, (float) $order->total_amount);
        $this->assertEquals(500000, (float) $order->remaining_amount);

        // Stock deducted accurately
        $stockAfterSale = (float) Stock::where('product_id', $product->id)
            ->where('storage_location_id', $location->id)
            ->value('quantity_kg');
        $this->assertEquals(round($stockAfterEdit - 25, 2), round($stockAfterSale, 2));

        // Kasir: pelunasan sisa Rp 500.000
        $this->actingAs($user)->postJson('/kasir/pembayaran', [
            'sales_order_id' => $order->id,
            'payment_date' => now()->toDateString(),
            'amount' => 500000,
            'method' => 'tunai',
            'notes' => 'Pelunasan E2E',
        ])->assertStatus(200);

        $order->refresh();
        $this->assertEquals('lunas', $order->payment_status);
        $this->assertEquals(0, (float) $order->remaining_amount);

        // Pengiriman: update status & PDF Surat Jalan
        $delivery = $order->delivery()->firstOrFail();
        $this->actingAs($user)->putJson("/pengiriman/{$delivery->id}", [
            'delivery_date' => now()->toDateString(),
            'driver_name' => 'Supir E2E',
            'vehicle_number' => 'B 7777 RPA',
            'status' => 'diterima',
        ])->assertStatus(200);

        $this->actingAs($user)->get("/pdf/surat-jalan/{$order->id}")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        // Pengaturan: Update Nama Aplikasi & No. Rekening
        $this->actingAs($user)->putJson('/pengaturan/aplikasi', [
            'app_name' => 'RPA Test Verify',
            'app_tagline' => 'Halal & Higienis',
            'company_phone' => '021-123456',
            'company_address' => 'Bekasi',
            'company_bank_name' => 'BCA',
            'company_bank_account' => '1234567890',
            'company_bank_holder' => 'PT RPA Test Verify',
        ])->assertStatus(200)->assertJsonPath('settings.app_name', 'RPA Test Verify');

        // PDF Invoice (dengan info no. rekening)
        $this->actingAs($user)->get("/pdf/invoice/{$order->id}")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        // Retur Penjualan: retur 5 kg layak_jual (refund) -> stok kembali +5 kg -> cetak Nota Retur PDF -> hapus & cek stok kembali
        $orderItem = $order->items()->firstOrFail();
        $stockBeforeRet = (float) Stock::where('product_id', $product->id)
            ->where('storage_location_id', $location->id)
            ->value('quantity_kg');
        $retNo = 'RET-E2E-' . now()->format('His');
        $this->actingAs($user)->postJson('/retur-penjualan', [
            'return_number' => $retNo,
            'return_date' => now()->toDateString(),
            'sales_order_id' => $order->id,
            'sales_order_item_id' => $orderItem->id,
            'weight_kg' => 5,
            'condition' => 'layak_jual',
            'resolution' => 'refund',
            'refund_method' => 'tunai',
            'reason' => 'Kelebihan kirim E2E',
        ])->assertStatus(200);

        $salesReturn = \App\Models\SalesReturn::where('return_number', $retNo)->firstOrFail();
        $stockAfterRet = (float) Stock::where('product_id', $product->id)
            ->where('storage_location_id', $location->id)
            ->value('quantity_kg');
        $this->assertEquals(round($stockBeforeRet + 5, 2), round($stockAfterRet, 2));

        $this->actingAs($user)->get("/pdf/retur/{$salesReturn->id}")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)->getJson('/dt/sales-returns?draw=1&start=0&length=10')
            ->assertStatus(200);

        $this->actingAs($user)->deleteJson("/retur-penjualan/{$salesReturn->id}")
            ->assertStatus(200);
        $stockAfterDelRet = (float) Stock::where('product_id', $product->id)
            ->where('storage_location_id', $location->id)
            ->value('quantity_kg');
        $this->assertEquals(round($stockBeforeRet, 2), round($stockAfterDelRet, 2));

        // Notifikasi Lonceng Tagihan Belum Lunas (>= 1 hari setelah kirim)
        $this->actingAs($user)
            ->getJson('/notifikasi/tagihan-belum-lunas')
            ->assertStatus(200)
            ->assertJsonStructure(['count', 'total_remaining', 'items']);

        // Pengaturan Pajak di Keuangan & PDF Laporan Keuangan
        $this->actingAs($user)->putJson('/keuangan/pajak', [
            'tax_mode' => 'omzet',
            'tax_rate' => 0.5,
        ])->assertStatus(200);

        $this->actingAs($user)->get('/pdf/keuangan')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        // Buku Kas Umum: catat kas manual, cek halaman, cetak PDF BKU, edit, lalu hapus
        $this->actingAs($user)->postJson('/buku-kas-umum', [
            'entry_date' => now()->toDateString(),
            'reference_no' => 'BKU-E2E-001',
            'type' => 'masuk',
            'category' => 'modal',
            'method' => 'tunai',
            'description' => 'Modal Awal E2E',
            'amount' => 10000000,
        ])->assertStatus(200);

        $cbEntry = \App\Models\CashBookEntry::where('reference_no', 'BKU-E2E-001')->firstOrFail();

        $this->actingAs($user)->get('/buku-kas-umum')
            ->assertStatus(200)
            ->assertSee('Modal Awal E2E');

        $this->actingAs($user)->get('/pdf/buku-kas-umum')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)->putJson("/buku-kas-umum/{$cbEntry->id}", [
            'entry_date' => now()->toDateString(),
            'reference_no' => 'BKU-E2E-001',
            'type' => 'masuk',
            'category' => 'modal',
            'method' => 'transfer',
            'description' => 'Modal Awal E2E Updated',
            'amount' => 12000000,
        ])->assertStatus(200);

        $this->actingAs($user)->deleteJson("/buku-kas-umum/{$cbEntry->id}")
            ->assertStatus(200);

        // Yajra Search test (ensure no SQL errors on searchable relationship columns)
        $this->actingAs($user)
            ->getJson('/dt/stocks?draw=1&start=0&length=10&search[value]=Karkas')
            ->assertStatus(200);
        $this->actingAs($user)
            ->getJson('/dt/sales?draw=1&start=0&length=10&search[value]=' . $orderNo)
            ->assertStatus(200);
        $this->actingAs($user)
            ->getJson('/dt/report-sales?draw=1&start=0&length=10&start_date=' . now()->startOfMonth()->toDateString() . '&end_date=' . now()->toDateString())
            ->assertStatus(200);
    }
}
