<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 6. Stok dan Penyimpanan
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('storage_location_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity_kg', 10, 2)->default(0);
            $table->decimal('min_stock_kg', 10, 2)->default(25);
            $table->timestamps();

            $table->unique(['product_id', 'storage_location_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('storage_location_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // masuk, keluar, penyesuaian
            $table->decimal('quantity_kg', 10, 2);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('notes')->nullable();
            $table->dateTime('moved_at');
            $table->timestamps();
        });

        // 7. Penjualan dan Pengiriman
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->date('order_date');
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->decimal('total_weight_kg', 10, 2)->default(0);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->string('payment_status')->default('belum_bayar'); // belum_bayar, dp, lunas
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->string('payment_method')->default('transfer'); // tunai, transfer, tempo
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('sales_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('storage_location_id')->constrained();
            $table->decimal('weight_kg', 10, 2);
            $table->decimal('price_per_kg', 12, 2);
            $table->decimal('subtotal', 14, 2);
            $table->timestamps();
        });

        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('delivery_number')->unique();
            $table->date('delivery_date');
            $table->string('driver_name');
            $table->string('vehicle_number');
            $table->text('delivery_address')->nullable();
            $table->string('status')->default('disiapkan'); // disiapkan, dikirim, diterima
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 8. Laporan dan Keuangan - Biaya Operasional / Produksi
        Schema::create('operational_costs', function (Blueprint $table) {
            $table->id();
            $table->date('cost_date');
            $table->string('category'); // tenaga_kerja, listrik_air, es_pendingin, kemasan, transportasi, perawatan, lainnya
            $table->string('description');
            $table->decimal('amount', 14, 2);
            $table->foreignId('live_bird_purchase_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operational_costs');
        Schema::dropIfExists('deliveries');
        Schema::dropIfExists('sales_order_items');
        Schema::dropIfExists('sales_orders');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stocks');
    }
};
