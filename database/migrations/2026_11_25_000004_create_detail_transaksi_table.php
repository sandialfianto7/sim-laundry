<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_transaksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')
                ->constrained('transaksi_laundry')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('paket_id')
                ->constrained('paket_layanan')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('nama_paket', 100);
            $table->enum('jenis_satuan', ['kg', 'pcs']);
            $table->decimal('jumlah_berat', 8, 2);
            $table->decimal('harga_satuan', 12, 2);
            $table->decimal('subtotal', 14, 2);
            $table->text('catatan_pakaian')->nullable();
            $table->timestamps();

            $table->unique(['transaksi_id', 'paket_id'], 'uq_detail_transaksi_paket');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE detail_transaksi ADD CONSTRAINT chk_detail_jumlah CHECK (jumlah_berat > 0)');
            DB::statement('ALTER TABLE detail_transaksi ADD CONSTRAINT chk_detail_harga CHECK (harga_satuan >= 0)');
            DB::statement('ALTER TABLE detail_transaksi ADD CONSTRAINT chk_detail_subtotal CHECK (subtotal = ROUND(jumlah_berat * harga_satuan, 2))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_transaksi');
    }
};
