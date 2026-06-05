<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->tinyIncrements('id');
            $table->string('nombre', 50)->unique();
            $table->string('descripcion', 200)->nullable();
            $table->timestamps();
        });

        DB::table('roles')->insert([
            ['nombre' => 'superadmin', 'descripcion' => 'Acceso total', 'created_at' => now(), 'updated_at' => now()],
            ['nombre' => 'admin', 'descripcion' => 'Gestión de usuarios', 'created_at' => now(), 'updated_at' => now()],
            ['nombre' => 'operador', 'descripcion' => 'Monitoreo de accesos', 'created_at' => now(), 'updated_at' => now()],
            ['nombre' => 'consulta', 'descripcion' => 'Solo lectura', 'created_at' => now(), 'updated_at' => now()],
            ['nombre' => 'usuario', 'descripcion' => 'Alumno o personal registrado', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};