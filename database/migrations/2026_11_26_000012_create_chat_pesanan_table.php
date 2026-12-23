<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_pesanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')
                ->constrained('transaksi_laundry')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('pengirim_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->enum('peran', ['admin', 'kasir', 'pelanggan']);
            $table->text('pesan');
            $table->timestamp('dibaca_pelanggan_at')->nullable();
            $table->timestamp('dibaca_petugas_at')->nullable();
            $table->timestamps();

            $table->index(['transaksi_id', 'id'], 'idx_chat_pesanan_trx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_pesanan');
    }
};
