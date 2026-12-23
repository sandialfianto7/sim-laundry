<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_status_transaksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')
                ->constrained('transaksi_laundry')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('status_dari', 30)->nullable();
            $table->string('status_ke', 30);
            $table->dateTime('waktu');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->index(['transaksi_id', 'waktu'], 'idx_riwayat_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status_transaksi');
    }
};
