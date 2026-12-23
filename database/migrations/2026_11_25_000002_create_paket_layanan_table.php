<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket_layanan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_paket', 100)->unique('uq_paket_nama');
            $table->enum('jenis_satuan', ['kg', 'pcs'])->default('kg');
            $table->decimal('tarif', 12, 2);
            $table->unsignedSmallInteger('estimasi_waktu');
            $table->boolean('is_aktif')->default(true)->index('idx_paket_aktif');
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE paket_layanan ADD CONSTRAINT chk_paket_tarif CHECK (tarif >= 0)');
            DB::statement('ALTER TABLE paket_layanan ADD CONSTRAINT chk_paket_estimasi CHECK (estimasi_waktu > 0)');
            DB::statement('ALTER TABLE paket_layanan ADD CONSTRAINT chk_paket_aktif CHECK (is_aktif IN (0, 1))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('paket_layanan');
    }
};
