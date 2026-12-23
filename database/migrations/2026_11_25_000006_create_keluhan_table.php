<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keluhan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')
                ->constrained('transaksi_laundry')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->text('isi_keluhan');
            $table->enum('status', ['diajukan', 'diproses', 'selesai'])->default('diajukan')->index('idx_keluhan_status');
            $table->text('tindak_lanjut')->nullable();
            $table->foreignId('ditangani_oleh')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->dateTime('tanggal_keluhan')->useCurrent();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE keluhan ADD CONSTRAINT chk_keluhan_selesai CHECK (status <> 'selesai' OR tindak_lanjut IS NOT NULL)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('keluhan');
    }
};
