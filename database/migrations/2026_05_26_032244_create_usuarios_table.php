<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('apellido', 100);
            $table->string('correo', 191)->unique();
            $table->string('password')->nullable();
            $table->string('matricula', 20)->unique()->nullable();
            $table->string('carrera', 150)->nullable();
            $table->string('area', 150)->nullable();
            $table->unsignedTinyInteger('id_rol')->default(5);
            $table->enum('estado', ['activo', 'suspendido', 'pendiente', 'inactivo'])->default('pendiente');
            $table->string('foto_perfil', 500)->nullable();
            $table->string('token_registro', 100)->unique()->nullable();
            $table->timestamp('token_expira_en')->nullable();
            $table->unsignedTinyInteger('intentos_fallidos')->default(0);
            $table->timestamp('bloqueado_hasta')->nullable();
            $table->timestamp('ultimo_acceso')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('id_rol')->references('id')->on('roles');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};