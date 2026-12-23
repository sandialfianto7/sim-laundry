<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_laundry', function (Blueprint $table) {
            $table->decimal('subtotal_awal', 14, 2)->default(0.00)->after('status_proses');
            $table->decimal('diskon', 14, 2)->default(0.00)->after('subtotal_awal');
            $table->decimal('biaya_tambahan', 14, 2)->default(0.00)->after('diskon');
            $table->dateTime('ready_at')->nullable()->after('estimasi_selesai')->index('idx_transaksi_ready_at');
        });

        // Backfill subtotal_awal safely for existing rows
        DB::table('transaksi_laundry')->update([
            'subtotal_awal' => DB::raw('total_biaya'),
        ]);

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE transaksi_laundry ADD CONSTRAINT chk_transaksi_diskon CHECK (diskon >= 0)');
            DB::statement('ALTER TABLE transaksi_laundry ADD CONSTRAINT chk_transaksi_biaya_tambahan CHECK (biaya_tambahan >= 0)');
        }

        Schema::table('detail_transaksi', function (Blueprint $table) {
            $table->decimal('jumlah_asli', 8, 2)->nullable()->after('jenis_satuan');
        });

        DB::table('detail_transaksi')->update([
            'jumlah_asli' => DB::raw('jumlah_berat'),
        ]);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE transaksi_laundry DROP CHECK chk_transaksi_diskon');
            DB::statement('ALTER TABLE transaksi_laundry DROP CHECK chk_transaksi_biaya_tambahan');
        }

        Schema::table('transaksi_laundry', function (Blueprint $table) {
            $table->dropIndex('idx_transaksi_ready_at');
            $table->dropColumn(['subtotal_awal', 'diskon', 'biaya_tambahan', 'ready_at']);
        });

        Schema::table('detail_transaksi', function (Blueprint $table) {
            $table->dropColumn('jumlah_asli');
        });
    }
};
