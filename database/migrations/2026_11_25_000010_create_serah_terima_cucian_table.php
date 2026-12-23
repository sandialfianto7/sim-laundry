<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('serah_terima_cucian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')
                ->constrained('transaksi_laundry')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->enum('jenis', ['penyerahan', 'pengambilan']);
            $table->foreignId('petugas_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->dateTime('waktu_catat')->useCurrent();
            $table->string('status_saat_catat', 30);
            $table->string('nama_penerima', 100)->nullable();
            $table->text('catatan')->nullable();
            $table->string('bukti_foto', 255)->nullable();
            $table->timestamps();

            $table->index(['transaksi_id', 'jenis'], 'idx_serah_terima_trx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('serah_terima_cucian');
    }
};
