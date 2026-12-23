<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_laundry', function (Blueprint $table) {
            $table->id();
            $table->string('no_resi', 30)->unique('uq_transaksi_resi');
            $table->foreignId('pelanggan_id')
                ->constrained('pelanggan')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->dateTime('tanggal_terima')->useCurrent()->index('idx_transaksi_tanggal');
            $table->dateTime('estimasi_selesai');
            $table->enum('status_proses', ['antre', 'cuci', 'setrika', 'siap_diambil', 'selesai'])->default('antre');
            $table->decimal('total_biaya', 14, 2)->default(0.00);
            $table->enum('status_bayar', ['belum_lunas', 'lunas'])->default('belum_lunas');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['status_proses', 'status_bayar'], 'idx_transaksi_status');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE transaksi_laundry ADD CONSTRAINT chk_transaksi_total CHECK (total_biaya >= 0)');
            DB::statement('ALTER TABLE transaksi_laundry ADD CONSTRAINT chk_transaksi_estimasi CHECK (estimasi_selesai >= tanggal_terima)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_laundry');
    }
};
