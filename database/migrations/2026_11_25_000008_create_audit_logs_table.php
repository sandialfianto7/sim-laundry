<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('aksi', 60)->index('idx_audit_aksi');
            $table->string('model_type', 80);
            $table->unsignedBigInteger('model_id')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->json('nilai_sebelum')->nullable();
            $table->json('nilai_sesudah')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index('idx_audit_created');

            $table->index(['model_type', 'model_id'], 'idx_audit_model');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
