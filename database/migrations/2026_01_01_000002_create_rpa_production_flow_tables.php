<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pembelian / Penerimaan Ayam Hidup
        Schema::create('live_bird_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('batch_code')->unique();
            $table->date('purchase_date');
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('bird_count');
            $table->decimal('total_weight_kg', 10, 2);
            $table->decimal('price_per_kg', 12, 2);
            $table->decimal('total_cost', 14, 2);
            $table->string('chicken_condition')->default('sehat'); // sehat, lemas, campuran
            $table->unsignedInteger('doa_count')->default(0); // mati di jalan
            $table->string('status')->default('diterima'); // diterima, diperiksa, dipotong, diolah, selesai_produksi
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 2. Penimbangan dan Pemeriksaan
        Schema::create('weighing_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_bird_purchase_id')->unique()->constrained()->cascadeOnDelete();
            $table->dateTime('inspected_at');
            $table->decimal('initial_weight_kg', 10, 2);
            $table->decimal('reweighed_kg', 10, 2);
            $table->decimal('shrinkage_kg', 10, 2)->default(0);
            $table->decimal('shrinkage_percent', 5, 2)->default(0);
            $table->unsignedInteger('healthy_bird_count');
            $table->unsignedInteger('rejected_bird_count')->default(0);
            $table->string('health_status')->default('layak'); // layak, observasi, afkir
            $table->string('inspector_name');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 3. Proses Pemotongan
        Schema::create('slaughter_processes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_bird_purchase_id')->unique()->constrained()->cascadeOnDelete();
            $table->dateTime('slaughter_date');
            $table->unsignedInteger('slaughtered_count');
            $table->unsignedInteger('failed_count')->default(0);
            $table->string('slaughterer_name'); // Juru sembelih (Juleha)
            $table->boolean('halal_verified')->default(true);
            $table->decimal('estimated_yield_kg', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 4. Pembersihan dan Pengolahan
        Schema::create('cleaning_processings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_bird_purchase_id')->unique()->constrained()->cascadeOnDelete();
            $table->dateTime('processed_at');
            $table->boolean('feather_plucking_done')->default(true);
            $table->boolean('evisceration_done')->default(true);
            $table->boolean('washing_done')->default(true);
            $table->boolean('cutting_separation_done')->default(true);
            $table->decimal('water_temp_c', 5, 1)->nullable();
            $table->string('hygiene_grade', 5)->default('A');
            $table->string('operator_name');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 5. Penimbangan Hasil Produksi
        Schema::create('production_weighings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_bird_purchase_id')->unique()->constrained()->cascadeOnDelete();
            $table->dateTime('weighed_at');
            $table->decimal('total_output_kg', 10, 2)->default(0);
            $table->decimal('yield_percent', 5, 2)->default(0);
            $table->decimal('waste_weight_kg', 10, 2)->default(0);
            $table->foreignId('storage_location_id')->constrained();
            $table->string('weighed_by');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('production_outputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_weighing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('storage_location_id')->constrained();
            $table->decimal('weight_kg', 10, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_outputs');
        Schema::dropIfExists('production_weighings');
        Schema::dropIfExists('cleaning_processings');
        Schema::dropIfExists('slaughter_processes');
        Schema::dropIfExists('weighing_inspections');
        Schema::dropIfExists('live_bird_purchases');
    }
};
