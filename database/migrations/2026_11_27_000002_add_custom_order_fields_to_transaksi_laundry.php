<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_laundry', function (Blueprint $table) {
            $table->string('sumber_pesanan', 20)->default('staff')->after('no_resi');
            $table->string('metode_pengiriman', 20)->default('antar_sendiri')->after('sumber_pesanan');
            $table->decimal('berat_per_item', 8, 2)->nullable()->after('catatan');
            $table->unsignedInteger('jumlah_item')->nullable()->after('berat_per_item');
            $table->decimal('berat_total', 8, 2)->nullable()->after('jumlah_item');
            $table->boolean('tambahan_setrika')->default(false)->after('berat_total');
            $table->decimal('jarak_km', 8, 2)->nullable()->after('tambahan_setrika');
            $table->decimal('tarif_cuci_per_kg', 12, 2)->nullable()->after('jarak_km');
            $table->decimal('tarif_setrika_per_kg', 12, 2)->nullable()->after('tarif_cuci_per_kg');
            $table->decimal('tarif_ongkir_per_km', 12, 2)->nullable()->after('tarif_setrika_per_kg');
            $table->decimal('biaya_cuci', 14, 2)->default(0.00)->after('biaya_tambahan');
            $table->decimal('biaya_setrika', 14, 2)->default(0.00)->after('biaya_cuci');
            $table->decimal('biaya_ongkir', 14, 2)->default(0.00)->after('biaya_setrika');

            $table->index(['sumber_pesanan', 'metode_pengiriman'], 'idx_transaksi_pesanan');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_laundry', function (Blueprint $table) {
            $table->dropIndex('idx_transaksi_pesanan');
            $table->dropColumn([
                'sumber_pesanan',
                'metode_pengiriman',
                'berat_per_item',
                'jumlah_item',
                'berat_total',
                'tambahan_setrika',
                'jarak_km',
                'tarif_cuci_per_kg',
                'tarif_setrika_per_kg',
                'tarif_ongkir_per_km',
                'biaya_cuci',
                'biaya_setrika',
                'biaya_ongkir',
            ]);
        });
    }
};
