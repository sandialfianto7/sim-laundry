<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelanggan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->unique('uq_pelanggan_user')
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('nama', 100)->index('idx_pelanggan_nama');
            $table->string('no_telepon', 20)->index('idx_pelanggan_telp');
            $table->text('alamat')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelanggan');
    }
};
