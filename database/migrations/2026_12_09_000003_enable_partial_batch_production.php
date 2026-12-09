<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $this->migrateSqlite();
        } else {
            $this->migrateMysql();
        }

        // Backfill slaughter_process_id untuk data cleaning & production_weighing yang sudah ada
        $slaughters = DB::table('slaughter_processes')->select('id', 'live_bird_purchase_id')->get();
        foreach ($slaughters as $sl) {
            DB::table('cleaning_processings')
                ->where('live_bird_purchase_id', $sl->live_bird_purchase_id)
                ->whereNull('slaughter_process_id')
                ->update(['slaughter_process_id' => $sl->id]);

            DB::table('production_weighings')
                ->where('live_bird_purchase_id', $sl->live_bird_purchase_id)
                ->whereNull('slaughter_process_id')
                ->update(['slaughter_process_id' => $sl->id]);
        }
    }

    private function migrateMysql(): void
    {
        // 1. slaughter_processes: tambah regular index dulu (agar FK aman), lalu hapus unique index
        Schema::table('slaughter_processes', function (Blueprint $table) {
            $table->index('live_bird_purchase_id', 'sp_lbp_idx');
        });
        try {
            Schema::table('slaughter_processes', function (Blueprint $table) {
                $table->dropUnique('slaughter_processes_live_bird_purchase_id_unique');
            });
        } catch (\Throwable $e) {
            // Abaikan jika index sudah tidak ada
        }

        // 2. cleaning_processings: hapus unique pada live_bird_purchase_id + tambah slaughter_process_id
        Schema::table('cleaning_processings', function (Blueprint $table) {
            $table->index('live_bird_purchase_id', 'cp_lbp_idx');
            if (!Schema::hasColumn('cleaning_processings', 'slaughter_process_id')) {
                $table->unsignedBigInteger('slaughter_process_id')->nullable()->after('live_bird_purchase_id');
                $table->index('slaughter_process_id', 'cp_sp_idx');
            }
        });
        try {
            Schema::table('cleaning_processings', function (Blueprint $table) {
                $table->dropUnique('cleaning_processings_live_bird_purchase_id_unique');
            });
        } catch (\Throwable $e) {
            // Abaikan jika index sudah tidak ada
        }

        // 3. production_weighings: hapus unique pada live_bird_purchase_id + tambah slaughter_process_id
        Schema::table('production_weighings', function (Blueprint $table) {
            $table->index('live_bird_purchase_id', 'pw_lbp_idx');
            if (!Schema::hasColumn('production_weighings', 'slaughter_process_id')) {
                $table->unsignedBigInteger('slaughter_process_id')->nullable()->after('live_bird_purchase_id');
                $table->index('slaughter_process_id', 'pw_sp_idx');
            }
        });
        try {
            Schema::table('production_weighings', function (Blueprint $table) {
                $table->dropUnique('production_weighings_live_bird_purchase_id_unique');
            });
        } catch (\Throwable $e) {
            // Abaikan jika index sudah tidak ada
        }
    }

    private function migrateSqlite(): void
    {
        // Di SQLite, drop unique index (jika named index) dan tambah kolom slaughter_process_id
        foreach ([
            ['slaughter_processes', 'slaughter_processes_live_bird_purchase_id_unique'],
            ['cleaning_processings', 'cleaning_processings_live_bird_purchase_id_unique'],
            ['production_weighings', 'production_weighings_live_bird_purchase_id_unique'],
        ] as [$tbl, $idx]) {
            try {
                DB::statement("DROP INDEX IF EXISTS \"{$idx}\"");
            } catch (\Throwable $e) {
                // Abaikan
            }
        }

        if (!Schema::hasColumn('cleaning_processings', 'slaughter_process_id')) {
            Schema::table('cleaning_processings', function (Blueprint $table) {
                $table->unsignedBigInteger('slaughter_process_id')->nullable();
            });
        }

        if (!Schema::hasColumn('production_weighings', 'slaughter_process_id')) {
            Schema::table('production_weighings', function (Blueprint $table) {
                $table->unsignedBigInteger('slaughter_process_id')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('cleaning_processings', 'slaughter_process_id')) {
            Schema::table('cleaning_processings', function (Blueprint $table) {
                $table->dropColumn('slaughter_process_id');
            });
        }

        if (Schema::hasColumn('production_weighings', 'slaughter_process_id')) {
            Schema::table('production_weighings', function (Blueprint $table) {
                $table->dropColumn('slaughter_process_id');
            });
        }
    }
};
