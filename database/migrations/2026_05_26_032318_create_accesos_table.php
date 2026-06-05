<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accesos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_usuario')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->enum('tipo', ['entrada', 'salida']);
            $table->enum('resultado', ['autorizado', 'rechazado', 'suplantacion']);
            $table->decimal('confianza', 5, 4)->nullable();
            $table->string('foto_evidencia', 500)->nullable();
            $table->decimal('anti_spoofing', 5, 4)->nullable();
            $table->string('ip_origen', 45)->nullable();
            $table->string('dispositivo', 200)->nullable();
            $table->string('motivo_rechazo', 300)->nullable();
            $table->unsignedSmallInteger('tiempo_proceso_ms')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['id_usuario', 'created_at']);
            $table->index('resultado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accesos');
    }
};