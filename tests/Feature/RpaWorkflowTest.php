<?php

namespace Tests\Feature;

use App\Models\SalesOrder;
use App\Models\User;
use Tests\TestCase;

class RpaWorkflowTest extends TestCase
{
    public function test_guest_is_redirected_to_login_and_login_page_has_css(): void
    {
        $this->get('/')->assertRedirect('/login');

        $loginResponse = $this->get('/login');
        $loginResponse->assertStatus(200);
        $loginResponse->assertSee('build/assets/app-', false);
        $loginResponse->assertSee('sweetalert2', false);

        $this->get('/register')->assertStatus(404);
    }

    public function test_spa_navigation_and_all_14_rpa_modules(): void
    {
        $user = User::where('email', 'admin@rpa.test')->firstOrFail();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/');

        $routes = [
            '/',
            '/supplier',
            '/pelanggan',
            '/pembelian',
            '/penimbangan-pemeriksaan',
            '/pemotongan',
            '/pembersihan-pengolahan',
            '/penimbangan-produksi',
            '/stok-penyimpanan',
            '/penjualan-pengiriman',
            '/kasir',
            '/pengiriman',
            '/keuangan',
            '/laporan/harian',
            '/laporan/bulanan',
            '/laporan/tahunan',
            '/pengaturan/aplikasi',
            '/pengaturan/pengguna',
            '/pengaturan/produk',
            '/pengaturan/lokasi',
            '/pengaturan/backup',
        ];

        foreach ($routes as $uri) {
            // Normal load
            $this->actingAs($user)->get($uri)
                ->assertStatus(200)
                ->assertSee('build/assets/app-', false);

            // SPA partial load
            $this->actingAs($user)
                ->get($uri, ['X-SPA' => '1', 'X-Requested-With' => 'XMLHttpRequest'])
                ->assertStatus(200)
                ->assertSee('id="spa-payload"', false)
                ->assertDontSee('<!DOCTYPE html>', false);
        }

        $sale = SalesOrder::first();
        if ($sale) {
            $this->actingAs($user)
                ->get("/pdf/surat-jalan/{$sale->id}")
                ->assertStatus(200)
                ->assertHeader('content-type', 'application/pdf');
        }

        $this->actingAs($user)
            ->get('/pdf/laporan?period=bulanan')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)
            ->get('/pdf/keuangan')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)
            ->get('/pdf/panduan')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_user_guide_pdf_stream_and_download(): void
    {
        $user = User::where('email', 'admin@rpa.test')->firstOrFail();

        $this->actingAs($user)
            ->get('/pdf/panduan')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)
            ->get('/pdf/panduan?download=1')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_role_based_menu_and_route_restrictions(): void
    {
        $operator = User::where('email', 'operator@rpa.test')->first();
        $kasir = User::where('email', 'kasir@rpa.test')->first();

        if ($operator) {
            $this->actingAs($operator)->get('/pembelian')->assertStatus(200);
            $this->actingAs($operator)->getJson('/pengaturan/aplikasi')->assertStatus(403);
            $this->actingAs($operator)->getJson('/penjualan-pengiriman')->assertStatus(403);
            // Sidebar should hide Pengaturan for operator
            $this->actingAs($operator)->get('/')->assertDontSee('id="settings-submenu"', false);
        }

        if ($kasir) {
            $this->actingAs($kasir)->get('/penjualan-pengiriman')->assertStatus(200);
            $this->actingAs($kasir)->get('/kasir')->assertStatus(200);
            $this->actingAs($kasir)->getJson('/pembelian')->assertStatus(403);
            $this->actingAs($kasir)->getJson('/pengaturan/aplikasi')->assertStatus(403);
            $this->actingAs($kasir)->get('/')->assertDontSee('id="settings-submenu"', false);
        }
    }

    public function test_super_admin_approval_workflow_for_admin_edit_and_delete(): void
    {
        $superAdmin = User::where('email', 'admin@rpa.test')->firstOrFail();
        $this->assertEquals('super_admin', $superAdmin->role);

        $staffAdmin = User::updateOrCreate(
            ['email' => 'stafadmin.test@rpa.test'],
            ['name' => 'Staf Admin Test', 'role' => 'admin', 'password' => bcrypt('password')]
        );

        // Staf admin tidak bisa akses Pengguna & Hak Akses (khusus Super Admin), tapi bisa buka Pengaturan Produk & Status Pengajuan
        $this->actingAs($staffAdmin)->getJson('/pengaturan/pengguna')->assertStatus(403);
        $this->actingAs($staffAdmin)->get('/pengaturan/produk')->assertStatus(200);
        $this->actingAs($staffAdmin)->get('/persetujuan')->assertStatus(200)->assertSee('Status Pengajuan');

        // Staf admin ubah harga produk -> wajib persetujuan Super Admin
        $prod = \App\Models\Product::firstOrFail();
        $origPrice = (float) $prod->default_price;
        $prodEditResp = $this->actingAs($staffAdmin)->patchJson("/pengaturan/produk/{$prod->id}", [
            'name' => $prod->name,
            'category' => $prod->category,
            'default_price' => $origPrice + 5000,
            'unit' => $prod->unit,
        ])->assertStatus(200)->assertJson(['status' => 'pending_approval']);
        $prod->refresh();
        $this->assertEquals($origPrice, (float) $prod->default_price);
        \App\Models\ChangeApproval::where('id', $prodEditResp->json('approval_id'))->delete();

        // 1. Staf admin boleh input data baru langsung
        $this->actingAs($staffAdmin)->postJson('/buku-kas-umum', [
            'entry_date' => now()->toDateString(),
            'reference_no' => 'BKU-APP-001',
            'type' => 'masuk',
            'category' => 'modal',
            'method' => 'tunai',
            'description' => 'Kas Awal Staf Admin',
            'amount' => 500000,
        ])->assertStatus(200)->assertJson(['status' => 'ok']);

        $entry = \App\Models\CashBookEntry::where('reference_no', 'BKU-APP-001')->firstOrFail();

        // 2. Staf admin EDIT -> masuk antrean Persetujuan Super Admin (data asli belum berubah!)
        $editResp = $this->actingAs($staffAdmin)->putJson("/buku-kas-umum/{$entry->id}", [
            'entry_date' => now()->toDateString(),
            'reference_no' => 'BKU-APP-001',
            'type' => 'masuk',
            'category' => 'modal',
            'method' => 'transfer',
            'description' => 'Kas Awal Diubah Staf',
            'amount' => 999000,
        ])->assertStatus(200)->assertJson(['status' => 'pending_approval']);

        $entry->refresh();
        $this->assertEquals(500000.0, (float) $entry->amount);

        // 3. Staf admin tidak bisa menyetujui pengajuannya sendiri (403); Super Admin menyetujui -> diterapkan ke DB!
        $approvalId = $editResp->json('approval_id');
        $this->actingAs($staffAdmin)->postJson("/persetujuan/{$approvalId}/setujui")->assertStatus(403);
        $this->actingAs($superAdmin)->get('/persetujuan')->assertStatus(200)->assertSee('BKU-APP-001');
        $this->actingAs($superAdmin)->postJson("/persetujuan/{$approvalId}/setujui")->assertStatus(200);

        $entry->refresh();
        $this->assertEquals(999000.0, (float) $entry->amount);
        $this->assertEquals('Kas Awal Diubah Staf', $entry->description);

        // 4. Staf admin HAPUS -> masuk antrean Persetujuan -> Super Admin TOLAK -> data tetap aman!
        $delResp = $this->actingAs($staffAdmin)->deleteJson("/buku-kas-umum/{$entry->id}")
            ->assertStatus(200)
            ->assertJson(['status' => 'pending_approval']);
        $this->assertNotNull(\App\Models\CashBookEntry::find($entry->id));

        $delApprovalId = $delResp->json('approval_id');
        $this->actingAs($superAdmin)->postJson("/persetujuan/{$delApprovalId}/tolak")->assertStatus(200);
        $this->assertNotNull(\App\Models\CashBookEntry::find($entry->id));

        // 5. Super Admin hapus langsung -> langsung terhapus + cleanup test records
        $this->actingAs($superAdmin)->deleteJson("/buku-kas-umum/{$entry->id}")->assertStatus(200);
        $this->assertNull(\App\Models\CashBookEntry::find($entry->id));
        \App\Models\ChangeApproval::whereIn('id', [$approvalId, $delApprovalId])->delete();
        $staffAdmin->delete();
    }

    public function test_partial_batch_multi_session_slaughter_and_production(): void
    {
        $user = User::where('email', 'admin@rpa.test')->firstOrFail();
        $supplier = \App\Models\Supplier::firstOrFail();
        $product = \App\Models\Product::firstOrFail();
        $location = \App\Models\StorageLocation::firstOrFail();

        $batchCode = 'RPA-PART-' . now()->format('His');
        $this->actingAs($user)->postJson('/pembelian', [
            'batch_code' => $batchCode,
            'purchase_date' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'bird_count' => 100,
            'total_weight_kg' => 200,
            'price_per_kg' => 20000,
            'chicken_condition' => 'sehat',
            'doa_count' => 0,
        ])->assertStatus(200);

        $purchase = \App\Models\LiveBirdPurchase::where('batch_code', $batchCode)->firstOrFail();

        $this->actingAs($user)->postJson('/penimbangan-pemeriksaan', [
            'live_bird_purchase_id' => $purchase->id,
            'inspected_at' => now()->format('Y-m-d H:i:s'),
            'reweighed_kg' => 200,
            'healthy_bird_count' => 100,
            'rejected_bird_count' => 0,
            'health_status' => 'layak',
            'inspector_name' => 'QC Partial',
        ])->assertStatus(200);

        // Sesi 1: Potong 60 ekor (sisa 40 ekor)
        $this->actingAs($user)->postJson('/pemotongan', [
            'live_bird_purchase_id' => $purchase->id,
            'slaughter_date' => now()->subDay()->format('Y-m-d H:i:s'),
            'slaughtered_count' => 60,
            'failed_count' => 0,
            'slaughterer_name' => 'Juleha Sesi 1',
            'halal_verified' => 1,
        ])->assertStatus(200);

        $purchase->refresh();
        $this->assertEquals(40, $purchase->remaining_live_birds);
        $sl1 = $purchase->slaughterProcesses()->firstOrFail();

        $this->actingAs($user)->postJson('/pembersihan-pengolahan', [
            'slaughter_process_id' => $sl1->id,
            'processed_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'feather_plucking_done' => 1,
            'evisceration_done' => 1,
            'washing_done' => 1,
            'cutting_separation_done' => 1,
            'hygiene_grade' => 'A',
            'operator_name' => 'Tim 1',
        ])->assertStatus(200);

        $this->actingAs($user)->postJson('/penimbangan-produksi', [
            'slaughter_process_id' => $sl1->id,
            'weighed_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'storage_location_id' => $location->id,
            'weighed_by' => 'Timbang 1',
            'outputs' => [['product_id' => $product->id, 'storage_location_id' => $location->id, 'weight_kg' => 90]],
        ])->assertStatus(200);

        // Masih ada sisa 40 ekor -> belum selesai_produksi
        $purchase->refresh();
        $this->assertNotEquals('selesai_produksi', $purchase->status);

        // Coba potong 50 ekor (> sisa 40) -> ditolak 422
        $this->actingAs($user)->postJson('/pemotongan', [
            'live_bird_purchase_id' => $purchase->id,
            'slaughter_date' => now()->format('Y-m-d H:i:s'),
            'slaughtered_count' => 50,
            'failed_count' => 0,
            'slaughterer_name' => 'Juleha Sesi 2',
            'halal_verified' => 1,
        ])->assertStatus(422);

        // Sesi 2 (tanggal berbeda): Habiskan sisa 40 ekor
        $this->actingAs($user)->postJson('/pemotongan', [
            'live_bird_purchase_id' => $purchase->id,
            'slaughter_date' => now()->format('Y-m-d H:i:s'),
            'slaughtered_count' => 40,
            'failed_count' => 0,
            'slaughterer_name' => 'Juleha Sesi 2',
            'halal_verified' => 1,
        ])->assertStatus(200);

        $purchase->refresh();
        $this->assertEquals(0, $purchase->remaining_live_birds);
        $sl2 = $purchase->slaughterProcesses()->where('id', '!=', $sl1->id)->firstOrFail();

        $this->actingAs($user)->postJson('/pembersihan-pengolahan', [
            'slaughter_process_id' => $sl2->id,
            'processed_at' => now()->format('Y-m-d H:i:s'),
            'feather_plucking_done' => 1,
            'evisceration_done' => 1,
            'washing_done' => 1,
            'cutting_separation_done' => 1,
            'hygiene_grade' => 'A',
            'operator_name' => 'Tim 2',
        ])->assertStatus(200);

        $this->actingAs($user)->postJson('/penimbangan-produksi', [
            'slaughter_process_id' => $sl2->id,
            'weighed_at' => now()->format('Y-m-d H:i:s'),
            'storage_location_id' => $location->id,
            'weighed_by' => 'Timbang 2',
            'outputs' => [['product_id' => $product->id, 'storage_location_id' => $location->id, 'weight_kg' => 60]],
        ])->assertStatus(200);

        // Sisa = 0 & kedua sesi sudah ditimbang -> otomatis selesai_produksi
        $purchase->refresh();
        $this->assertEquals('selesai_produksi', $purchase->status);

        // Cleanup
        foreach ($purchase->productionWeighings as $pw) {
            $this->actingAs($user)->deleteJson("/penimbangan-produksi/{$pw->id}")->assertStatus(200);
        }
        $purchase->delete();
    }

    public function test_all_16_yajra_server_side_endpoints_and_ajax_modal_submit(): void
    {
        $user = User::where('email', 'admin@rpa.test')->firstOrFail();

        $dtEndpoints = [
            '/dt/suppliers',
            '/dt/customers',
            '/dt/purchases',
            '/dt/inspections',
            '/dt/slaughters',
            '/dt/cleanings',
            '/dt/production-weighings',
            '/dt/stocks',
            '/dt/stock-movements',
            '/dt/sales',
            '/dt/cashier-unpaid',
            '/dt/cashier-payments',
            '/dt/deliveries',
            '/dt/finance-costs',
            '/dt/report-sales',
            '/dt/settings-users',
            '/dt/settings-products',
            '/dt/settings-locations',
            '/dt/settings-backups',
        ];

        foreach ($dtEndpoints as $endpoint) {
            $this->actingAs($user)
                ->getJson($endpoint . '?draw=1&start=0&length=10')
                ->assertStatus(200)
                ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
        }

        // Test full CRUD (Create, Update, Delete) via AJAX JSON
        $this->actingAs($user)
            ->postJson('/supplier', [
                'name' => 'Test Farm SPA',
                'phone' => '0812-0000-1111',
                'address' => 'Bogor',
            ])
            ->assertStatus(200)
            ->assertJson(['status' => 'ok']);

        $sup = \App\Models\Supplier::where('name', 'Test Farm SPA')->firstOrFail();
        $this->actingAs($user)
            ->putJson("/supplier/{$sup->id}", ['name' => 'Test Farm Updated', 'phone' => '0813'])
            ->assertStatus(200)
            ->assertJson(['status' => 'ok']);
        $this->actingAs($user)
            ->deleteJson("/supplier/{$sup->id}")
            ->assertStatus(200)
            ->assertJson(['status' => 'ok']);

        // Customer Update & Delete
        $cust = \App\Models\Customer::create(['code' => 'CUST-TMP', 'name' => 'Temp Cust', 'type' => 'retail']);
        $this->actingAs($user)->putJson("/pelanggan/{$cust->id}", ['name' => 'Temp Cust 2', 'type' => 'pasar'])->assertStatus(200);
        $this->actingAs($user)->deleteJson("/pelanggan/{$cust->id}")->assertStatus(200);

        // Operational Cost Create, Update, Delete
        $this->actingAs($user)->postJson('/laporan-keuangan/biaya', [
            'cost_date' => now()->toDateString(),
            'category' => 'lainnya',
            'description' => 'Biaya Uji CRUD',
            'amount' => 50000,
        ])->assertStatus(200);
        $cost = \App\Models\OperationalCost::where('description', 'Biaya Uji CRUD')->firstOrFail();
        $this->actingAs($user)->putJson("/keuangan/biaya/{$cost->id}", [
            'cost_date' => now()->toDateString(),
            'category' => 'kemasan',
            'description' => 'Biaya Uji Updated',
            'amount' => 75000,
        ])->assertStatus(200);
        $this->actingAs($user)->deleteJson("/keuangan/biaya/{$cost->id}")->assertStatus(200);

        // Delivery Update
        $del = \App\Models\Delivery::first();
        if ($del) {
            $this->actingAs($user)->putJson("/pengiriman/{$del->id}", [
                'delivery_date' => now()->toDateString(),
                'driver_name' => 'Supir Test',
                'vehicle_number' => 'B 1234 XYZ',
                'status' => 'dikirim',
            ])->assertStatus(200);
        }

        // Stock Update
        $st = \App\Models\Stock::first();
        if ($st) {
            $this->actingAs($user)->putJson("/stok-penyimpanan/{$st->id}", [
                'quantity_kg' => 120.5,
                'min_stock_kg' => 20,
            ])->assertStatus(200);
        }

        // Flowchart Decision Gate: "Stok Tersedia? = Tidak" -> must return 422
        $custFirst = \App\Models\Customer::firstOrFail();
        $prodFirst = \App\Models\Product::firstOrFail();
        $locFirst = \App\Models\StorageLocation::firstOrFail();
        $this->actingAs($user)->postJson('/penjualan-pengiriman', [
            'order_number' => 'SO-OVERSTOCK-001',
            'order_date' => now()->toDateString(),
            'customer_id' => $custFirst->id,
            'payment_status' => 'lunas',
            'payment_method' => 'transfer',
            'driver_name' => 'Test Driver',
            'vehicle_number' => 'B 1111 AA',
            'delivery_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $prodFirst->id,
                    'storage_location_id' => $locFirst->id,
                    'weight_kg' => 99999,
                    'price_per_kg' => 36000,
                ],
            ],
        ])->assertStatus(422);
        // Test streaming backup creation & cleanup
        $this->actingAs($user)
            ->postJson('/pengaturan/backup/create')
            ->assertStatus(200)
            ->assertJson(['status' => 'ok']);
    }
}
