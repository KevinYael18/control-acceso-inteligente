<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('datos_faciales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_usuario')->unique()->constrained('usuarios')->cascadeOnDelete();
            $table->json('embedding');
            $table->json('embedding_backup')->nullable();
            $table->string('foto_referencia', 500);
            $table->decimal('calidad_imagen', 5, 2)->nullable();
            $table->string('modelo_usado', 50)->default('DeepFace-ArcFace');
            $table->decimal('anti_spoofing_score', 5, 4)->nullable();
            $table->timestamp('registrado_en')->useCurrent();
            $table->timestamp('actualizado_en')->nullable();
            $table->boolean('activo')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('datos_faciales');
    }
};