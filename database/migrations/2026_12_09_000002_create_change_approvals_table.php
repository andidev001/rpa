<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('change_approvals', function (Blueprint $table) {
            $table->id();
            $table->string('module_label', 80);
            $table->string('action_type', 20); // update | delete
            $table->string('http_method', 10); // PUT | PATCH | DELETE
            $table->string('target_url', 255);
            $table->string('route_name', 100)->nullable();
            $table->string('record_label', 160)->nullable();
            $table->longText('old_data')->nullable();
            $table->longText('new_data')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('requested_by_name', 100);
            $table->string('requested_by_role', 30);
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reviewed_by_name', 100)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });

        // Naikkan akun admin yang sudah ada menjadi super_admin (Owner / CEO)
        if (Schema::hasTable('users')) {
            DB::table('users')
                ->where('role', 'admin')
                ->update(['role' => 'super_admin']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            DB::table('users')
                ->where('role', 'super_admin')
                ->update(['role' => 'admin']);
        }

        Schema::dropIfExists('change_approvals');
    }
};
