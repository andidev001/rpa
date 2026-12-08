<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_book_entries', function (Blueprint $table) {
            $table->id();
            $table->date('entry_date');
            $table->string('reference_no', 50)->nullable();
            $table->string('type', 20); // masuk | keluar
            $table->string('category', 40)->default('lainnya'); // modal | prive | pinjaman | pendapatan_lain | operasional_lain | lainnya
            $table->string('method', 30)->default('tunai'); // tunai | transfer | qris
            $table->string('description', 200);
            $table->decimal('amount', 14, 2);
            $table->text('notes')->nullable();
            $table->string('created_by', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_book_entries');
    }
};
