<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')
                ->constrained('transaksi_laundry')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->enum('metode', ['tunai', 'transfer']);
            $table->decimal('jumlah', 14, 2);
            $table->string('bukti_transfer', 255)->nullable();
            $table->enum('status_verifikasi', ['menunggu', 'terverifikasi', 'ditolak'])->default('menunggu')->index('idx_bayar_status');
            $table->text('catatan_kasir')->nullable();
            $table->dateTime('tanggal_bayar')->useCurrent();
            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->dateTime('tanggal_verifikasi')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE pembayaran ADD CONSTRAINT chk_bayar_jumlah CHECK (jumlah > 0)');
            DB::statement("ALTER TABLE pembayaran ADD CONSTRAINT chk_bayar_bukti CHECK (metode = 'tunai' OR bukti_transfer IS NOT NULL)");
            DB::statement("ALTER TABLE pembayaran ADD CONSTRAINT chk_bayar_verifikasi CHECK ((status_verifikasi = 'menunggu' AND tanggal_verifikasi IS NULL) OR (status_verifikasi <> 'menunggu' AND tanggal_verifikasi IS NOT NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
