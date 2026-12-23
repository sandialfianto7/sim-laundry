<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement(
            "ALTER TABLE transaksi_laundry MODIFY COLUMN status_proses "
            . "ENUM('antre', 'cuci', 'setrika', 'siap_diambil', 'diantar', 'selesai') "
            . "NOT NULL DEFAULT 'antre'"
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::table('transaksi_laundry')->where('status_proses', 'diantar')
            ->update(['status_proses' => 'siap_diambil']);

        DB::statement(
            "ALTER TABLE transaksi_laundry MODIFY COLUMN status_proses "
            . "ENUM('antre', 'cuci', 'setrika', 'siap_diambil', 'selesai') "
            . "NOT NULL DEFAULT 'antre'"
        );
    }
};
